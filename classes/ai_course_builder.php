<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Moodle Core AI integration for designing complete courses from a syllabus.
 *
 * @package    local_coursedesignmauri
 * @copyright  2026 Mauri Course Design
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_coursedesignmauri;

use context_course;
use context_user;
use core_component;
use core_text;
use moodle_exception;
use stdClass;

/**
 * Detects active Moodle AI engines (Core AI or YachAI) and builds courses from uploaded syllabi.
 */
class ai_course_builder {
    /** @var int Maximum syllabus characters sent to the AI model. */
    public const MAX_SYLLABUS_CHARS = 18000;

    /** @var string CSS marker class for the AI verification warning notice. */
    public const AI_NOTICE_MARKER = 'local-cdm-ai-verify-notice';

    /**
     * Checks whether Moodle Core AI has at least one enabled and configured provider
     * capable of running the generate_text action.
     *
     * @return bool
     */
    public static function is_core_ai_available(): bool {
        global $DB;

        if (!class_exists('\core_ai\manager') || !class_exists('\core_ai\aiactions\generate_text')) {
            return false;
        }

        try {
            $manager = class_exists('\core\di')
                ? \core\di::get(\core_ai\manager::class)
                : new \core_ai\manager($DB);
            $providers = $manager->get_providers_for_actions([\core_ai\aiactions\generate_text::class], true);
            return !empty($providers[\core_ai\aiactions\generate_text::class]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Checks whether YachAI (local_yachai) is installed and configured on the Moodle site.
     *
     * @param stdClass|null $course Optional course record to verify course-level block list.
     * @return bool
     */
    public static function is_yachai_available(?stdClass $course = null): bool {
        $dir = core_component::get_plugin_directory('local', 'yachai');
        if ($dir === null || !is_dir($dir)) {
            return false;
        }

        $apiurl = trim((string) get_config('local_yachai', 'apiurl'));
        $apikey = trim((string) get_config('local_yachai', 'apikey'));
        if ($apiurl === '' || $apikey === '') {
            return false;
        }

        if ($course !== null && !empty($course->id)) {
            $blockedraw = trim((string) get_config('local_yachai', 'visibility_blockedcourses'));
            if ($blockedraw !== '') {
                $blockedids = array_filter(array_map('trim', explode(',', $blockedraw)));
                if (in_array((string) $course->id, $blockedids, true)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Returns the active AI engine identifier ('core_ai', 'yachai', or 'none').
     *
     * @param stdClass|null $course Optional course record.
     * @return string
     */
    public static function get_active_ai_engine(?stdClass $course = null): string {
        if (self::is_core_ai_available()) {
            return 'core_ai';
        }
        if (self::is_yachai_available($course)) {
            return 'yachai';
        }
        return 'none';
    }

    /**
     * Returns true when either Moodle Core AI or YachAI (local_yachai) is active.
     *
     * @param stdClass|null $course Optional course record.
     * @return bool
     */
    public static function is_ai_available(?stdClass $course = null): bool {
        return self::get_active_ai_engine($course) !== 'none';
    }

    /**
     * Extracts readable text from the first syllabus file stored in a draft area.
     *
     * @param int $draftitemid User draft item ID for the syllabus filemanager.
     * @return array{text: string, filename: string}
     */
    public static function extract_syllabus_text_from_draft(int $draftitemid): array {
        global $USER;

        if ($draftitemid <= 0 || empty($USER->id)) {
            throw new moodle_exception('errorsyllabusrequired', 'local_coursedesignmauri');
        }

        $fs = get_file_storage();
        $usercontext = context_user::instance($USER->id);
        $files = $fs->get_area_files($usercontext->id, 'user', 'draft', $draftitemid, 'id', false);
        if (empty($files)) {
            throw new moodle_exception('errorsyllabusrequired', 'local_coursedesignmauri');
        }

        $file = reset($files);
        $filename = (string) $file->get_filename();
        $ext = core_text::strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
        $tmpfile = $file->copy_content_to_temp('local_cdm_ai_');

        try {
            $text = self::extract_text_from_file($tmpfile, $ext);
        } finally {
            if ($tmpfile && file_exists($tmpfile)) {
                @unlink($tmpfile);
            }
        }

        $text = trim((string) preg_replace("/\r\n|\r/", "\n", $text));
        $text = trim((string) preg_replace("/[ \t]{2,}/", ' ', $text));
        $text = trim((string) preg_replace("/\n{3,}/", "\n\n", $text));

        if (core_text::strlen($text) < 40) {
            throw new moodle_exception('erroraisyllabustextempty', 'local_coursedesignmauri');
        }

        if (core_text::strlen($text) > self::MAX_SYLLABUS_CHARS) {
            $text = core_text::substr($text, 0, self::MAX_SYLLABUS_CHARS);
        }

        return [
            'text' => $text,
            'filename' => $filename,
        ];
    }

    /**
     * Extracts plain text from an uploaded syllabus temp file based on extension.
     *
     * @param string $filepath Temporary local file path.
     * @param string $ext Lowercase file extension.
     * @return string
     */
    protected static function extract_text_from_file(string $filepath, string $ext): string {
        if ($filepath === '' || !is_readable($filepath)) {
            return '';
        }

        if ($ext === 'docx') {
            return self::extract_docx_text($filepath);
        }

        if ($ext === 'pdf') {
            return self::extract_pdf_text($filepath);
        }

        $raw = (string) file_get_contents($filepath);
        if ($ext === 'html' || $ext === 'htm' || $ext === 'xml') {
            return html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (!mb_check_encoding($raw, 'UTF-8')) {
            $converted = @mb_convert_encoding($raw, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
            if ($converted !== false) {
                $raw = $converted;
            }
        }

        return $raw;
    }

    /**
     * Extracts text from a .docx Word file using ZipArchive and DOMDocument.
     *
     * @param string $filepath Local .docx path.
     * @return string
     */
    protected static function extract_docx_text(string $filepath): string {
        if (!class_exists('\ZipArchive')) {
            return '';
        }

        $zip = new \ZipArchive();
        if ($zip->open($filepath) !== true) {
            return '';
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false || $xml === '') {
            return '';
        }

        if (!class_exists('\DOMDocument')) {
            return strip_tags(str_replace('</w:p>', "\n", $xml));
        }

        $dom = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$loaded) {
            return strip_tags(str_replace('</w:p>', "\n", $xml));
        }

        $lines = [];
        $paragraphs = $dom->getElementsByTagName('p');
        foreach ($paragraphs as $p) {
            $buf = '';
            foreach ($p->getElementsByTagName('t') as $t) {
                $buf .= $t->textContent;
            }
            $buf = trim($buf);
            if ($buf !== '') {
                $lines[] = $buf;
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Extracts text from a PDF using pdftotext when configured, or pure-PHP stream parsing.
     *
     * @param string $filepath Local .pdf path.
     * @return string
     */
    protected static function extract_pdf_text(string $filepath): string {
        global $CFG;

        if (!empty($CFG->pathtopdftotext) && is_executable($CFG->pathtopdftotext) && function_exists('proc_open')) {
            $cmd = escapeshellarg($CFG->pathtopdftotext) . ' -enc UTF-8 ' . escapeshellarg($filepath) . ' -';
            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];
            $proc = @proc_open($cmd, $descriptors, $pipes);
            if (is_resource($proc)) {
                fclose($pipes[0]);
                $stdout = stream_get_contents($pipes[1]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                $exit = proc_close($proc);
                if ($exit === 0 && is_string($stdout) && trim($stdout) !== '') {
                    return $stdout;
                }
            }
        }

        $raw = (string) file_get_contents($filepath);
        if ($raw === '') {
            return '';
        }

        $chunks = [];
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $matches)) {
            foreach ($matches[1] as $streamdata) {
                $decoded = @gzuncompress($streamdata);
                if ($decoded === false) {
                    $decoded = @gzinflate($streamdata);
                }
                if ($decoded === false) {
                    $decoded = $streamdata;
                }
                $extracted = self::parse_pdf_text_operators($decoded);
                if ($extracted !== '') {
                    $chunks[] = $extracted;
                }
            }
        }

        return implode("\n", $chunks);
    }

    /**
     * Extracts literal strings from PDF BT..ET text blocks and Tj/TJ operators.
     *
     * @param string $content Uncompressed PDF content stream.
     * @return string
     */
    protected static function parse_pdf_text_operators(string $content): string {
        if (strpos($content, 'Tj') === false && strpos($content, 'TJ') === false) {
            return '';
        }

        $out = [];
        if (!preg_match_all('/BT(.*?)ET/s', $content, $blocks)) {
            return '';
        }

        foreach ($blocks[1] as $block) {
            $line = '';
            if (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)\s*Tj|\[(.*?)\]\s*TJ/s', $block, $ops, PREG_SET_ORDER)) {
                foreach ($ops as $op) {
                    if (isset($op[1]) && $op[1] !== '') {
                        $line .= self::unescape_pdf_string($op[1]) . ' ';
                    } else if (isset($op[2]) && $op[2] !== '') {
                        if (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)/s', $op[2], $parts)) {
                            foreach ($parts[1] as $part) {
                                $line .= self::unescape_pdf_string($part);
                            }
                            $line .= ' ';
                        }
                    }
                }
            }
            $line = trim($line);
            if ($line !== '') {
                $out[] = $line;
            }
        }

        return implode("\n", $out);
    }

    /**
     * Decodes basic escape sequences and UTF-16BE markers inside PDF literal strings.
     *
     * @param string $str Raw PDF literal contents.
     * @return string
     */
    protected static function unescape_pdf_string(string $str): string {
        $str = strtr($str, [
            '\\n' => "\n",
            '\\r' => "\r",
            '\\t' => "\t",
            '\\(' => '(',
            '\\)' => ')',
            '\\\\' => '\\',
        ]);
        if (strncmp($str, "\xFE\xFF", 2) === 0) {
            $utf = @mb_convert_encoding(substr($str, 2), 'UTF-8', 'UTF-16BE');
            return $utf !== false ? $utf : '';
        }
        if (!mb_check_encoding($str, 'UTF-8')) {
            $utf = @mb_convert_encoding($str, 'UTF-8', 'Windows-1252');
            return $utf !== false ? $utf : '';
        }
        return $str;
    }

    /**
     * Queries Moodle Core AI to produce a complete course blueprint from the syllabus text.
     *
     * @param stdClass $course Course record.
     * @param string $syllabustext Extracted syllabus text.
     * @param string $preferredformat Fallback structure ('weeks' or 'units').
     * @return array Normalized course blueprint.
     */
    public static function generate_course_plan_from_syllabus(
        stdClass $course,
        string $syllabustext,
        string $preferredformat = template_manager::STRUCTURE_WEEKS
    ): array {
        global $DB, $USER;

        if (!self::is_core_ai_available()) {
            throw new moodle_exception('erroraiunavailable', 'local_coursedesignmauri');
        }

        $context = context_course::instance($course->id);
        $coursename = format_string($course->fullname);
        $defaultfmt = ($preferredformat === template_manager::STRUCTURE_UNITS) ? 'topics' : 'weeks';

        $prompt = "You are an expert Moodle instructional designer.\n"
            . "Analyze the attached course syllabus for the course \"{$coursename}\" and design the complete Moodle course.\n"
            . "Return ONLY valid raw JSON (no markdown fences, no commentary outside JSON) matching this schema:\n"
            . "{\n"
            . "  \"format\": \"weeks\" or \"topics\" (use \"topics\" if the syllabus is organized in units/modules, "
            . "otherwise \"{$defaultfmt}\"),\n"
            . "  \"welcome_title\": \"Short welcome title in the syllabus language\",\n"
            . "  \"welcome_html\": \"<p>Rich HTML welcome paragraph with course purpose, competencies, and study guidance.</p>\",\n"
            . "  \"sections\": [\n"
            . "    {\n"
            . "      \"name\": \"Section title matching the syllabus week or unit (e.g. Semana 1: ... or Unidad 1: ...)\",\n"
            . "      \"summary\": \"<p>Learning outcomes and syllabus topics for this section.</p>\",\n"
            . "      \"activities\": [\n"
            . "        {\n"
            . "          \"type\": \"page\" | \"forum\" | \"assign\" | \"label\",\n"
            . "          \"name\": \"Activity or resource title\",\n"
            . "          \"intro\": \"<p>Clear student instructions grounded in the syllabus.</p>\",\n"
            . "          \"content\": \"<h3>Topic overview</h3><p>Detailed study guide/content when type is page.</p>\"\n"
            . "        }\n"
            . "      ]\n"
            . "    }\n"
            . "  ]\n"
            . "}\n"
            . "Rules:\n"
            . "- Write everything in the same language as the syllabus.\n"
            . "- Include between 2 and 20 sections faithfully following the syllabus units or weeks.\n"
            . "- Include 2 to 3 relevant activities/resources per section (at least one \"page\" study guide with structured "
            . "syllabus concepts, plus \"forum\" or \"assign\" where appropriate).\n"
            . "- Ensure every JSON string is properly escaped.\n\n"
            . "SYLLABUS CONTENT:\n"
            . $syllabustext;

        $manager = class_exists('\core\di')
            ? \core\di::get(\core_ai\manager::class)
            : new \core_ai\manager($DB);

        $action = new \core_ai\aiactions\generate_text(
            $context->id,
            (int) $USER->id,
            $prompt
        );
        $response = $manager->process_action($action);

        if (!$response->get_success()) {
            throw new moodle_exception('erroraigenerationfailed', 'local_coursedesignmauri', '', $response->get_errormessage());
        }

        $responsedata = $response->get_response_data();
        $rawtext = trim((string) ($responsedata['generatedcontent'] ?? ''));

        return self::parse_and_normalize_plan($rawtext, $defaultfmt);
    }

    /**
     * Parses raw AI output into a validated and normalized course structure plan.
     *
     * @param string $rawtext Raw text returned by the AI provider.
     * @param string $fallbackformat 'weeks' or 'topics'.
     * @return array
     */
    protected static function parse_and_normalize_plan(string $rawtext, string $fallbackformat = 'weeks'): array {
        $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/im', '', trim($rawtext));
        $decoded = json_decode((string) $cleaned, true);

        if (!is_array($decoded)) {
            $start = strpos((string) $cleaned, '{');
            $end = strrpos((string) $cleaned, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $decoded = json_decode(substr((string) $cleaned, $start, $end - $start + 1), true);
            }
        }

        if (!is_array($decoded) || empty($decoded['sections']) || !is_array($decoded['sections'])) {
            throw new moodle_exception('erroraiinvalidplan', 'local_coursedesignmauri');
        }

        $format = (($decoded['format'] ?? $fallbackformat) === 'topics') ? 'topics' : 'weeks';
        $welcometitle = trim((string) ($decoded['welcome_title'] ?? get_string('defaultwelcometitle', 'local_coursedesignmauri')));
        if ($welcometitle === '') {
            $welcometitle = get_string('defaultwelcometitle', 'local_coursedesignmauri');
        }
        $welcomehtml = trim((string) ($decoded['welcome_html'] ?? template_manager::get_default_welcome_html()));
        if ($welcomehtml === '') {
            $welcomehtml = template_manager::get_default_welcome_html();
        }

        $sections = [];
        $allowedtypes = ['page', 'forum', 'assign', 'label'];
        foreach ($decoded['sections'] as $sec) {
            if (!is_array($sec)) {
                continue;
            }
            $secname = trim((string) ($sec['name'] ?? ''));
            if ($secname === '') {
                continue;
            }
            $acts = [];
            if (!empty($sec['activities']) && is_array($sec['activities'])) {
                foreach ($sec['activities'] as $act) {
                    if (!is_array($act)) {
                        continue;
                    }
                    $type = core_text::strtolower(trim((string) ($act['type'] ?? 'page')));
                    if (!in_array($type, $allowedtypes, true)) {
                        $type = 'page';
                    }
                    $actname = trim((string) ($act['name'] ?? ''));
                    if ($actname === '') {
                        continue;
                    }
                    $acts[] = [
                        'type' => $type,
                        'name' => core_text::substr($actname, 0, 250),
                        'intro' => (string) ($act['intro'] ?? '<p>' . s($actname) . '</p>'),
                        'content' => (string) ($act['content'] ?? '<p>' . s($actname) . '</p>'),
                    ];
                    if (count($acts) >= 5) {
                        break;
                    }
                }
            }
            $sections[] = [
                'name' => core_text::substr($secname, 0, 250),
                'summary' => (string) ($sec['summary'] ?? ''),
                'activities' => $acts,
            ];
            if (count($sections) >= 30) {
                break;
            }
        }

        if (empty($sections)) {
            throw new moodle_exception('erroraiinvalidplan', 'local_coursedesignmauri');
        }

        return [
            'format' => $format,
            'welcome_title' => $welcometitle,
            'welcome_html' => $welcomehtml,
            'sections' => $sections,
        ];
    }

    /**
     * Builds the mandatory teacher verification banner HTML displayed at the top of the course.
     *
     * @return string
     */
    public static function build_verification_notice_html(): string {
        $text = s(get_string('aiverificationnotice', 'local_coursedesignmauri'));
        return '<div class="' . self::AI_NOTICE_MARKER . ' alert alert-warning p-3 mb-2" role="alert">'
            . '<strong>' . $text . '</strong>'
            . '</div>';
    }

    /**
     * Creates a core Moodle module (page, forum, assign, label) inside the target section.
     *
     * @param stdClass $course Course record.
     * @param int $sectionnum Section number.
     * @param array $act Normalized activity definition.
     * @param array $modules Map of module name -> module ID.
     * @return int|null Created course module ID, or null if module unavailable.
     */
    public static function create_section_activity(stdClass $course, int $sectionnum, array $act, array $modules): ?int {
        $type = $act['type'];
        if (empty($modules[$type])) {
            return null;
        }

        $moduleinfo = new stdClass();
        $moduleinfo->modulename = $type;
        $moduleinfo->module = (int) $modules[$type];
        $moduleinfo->course = $course->id;
        $moduleinfo->section = $sectionnum;
        $moduleinfo->visible = 1;
        $moduleinfo->visibleoncoursepage = 1;
        $moduleinfo->name = $act['name'];
        $moduleinfo->introeditor = [
            'text' => $act['intro'] !== '' ? $act['intro'] : '<p>' . s($act['name']) . '</p>',
            'format' => FORMAT_HTML,
            'itemid' => 0,
        ];
        $moduleinfo->showdescription = ($type === 'label') ? 1 : 0;
        $moduleinfo->cmidnumber = '';
        $moduleinfo->groupmode = 0;
        $moduleinfo->groupingid = 0;
        $moduleinfo->completion = 0;

        if ($type === 'page') {
            $moduleinfo->page = [
                'text' => $act['content'] !== '' ? $act['content'] : $moduleinfo->introeditor['text'],
                'format' => FORMAT_HTML,
                'itemid' => 0,
            ];
            $moduleinfo->display = defined('RESOURCELIB_DISPLAY_OPEN') ? RESOURCELIB_DISPLAY_OPEN : 5;
            $moduleinfo->printintro = 1;
            $moduleinfo->printlastmodified = 1;
        } else if ($type === 'forum') {
            $moduleinfo->type = 'general';
            $moduleinfo->assessed = 0;
            $moduleinfo->scale = 100;
            $moduleinfo->forcesubscribe = 0;
            $moduleinfo->trackingtype = 1;
            $moduleinfo->maxbytes = $course->maxbytes ?? 0;
            $moduleinfo->maxattachments = 9;
            $moduleinfo->blockperiod = 0;
            $moduleinfo->blockafter = 0;
            $moduleinfo->warnafter = 0;
            $moduleinfo->displaywordcount = 0;
            $moduleinfo->lockdiscussionafter = 0;
        } else if ($type === 'assign') {
            $moduleinfo->alwaysshowdescription = 1;
            $moduleinfo->submissiondrafts = 0;
            $moduleinfo->requiresubmissionstatement = 0;
            $moduleinfo->sendnotifications = 0;
            $moduleinfo->sendlatenotifications = 0;
            $moduleinfo->duedate = 0;
            $moduleinfo->allowsubmissionsfromdate = 0;
            $moduleinfo->cutoffdate = 0;
            $moduleinfo->gradingduedate = 0;
            $moduleinfo->grade = 20;
            $moduleinfo->teamsubmission = 0;
            $moduleinfo->blindmarking = 0;
            $moduleinfo->attemptreopenmethod = 'none';
            $moduleinfo->maxattempts = -1;
            $moduleinfo->markingworkflow = 0;
            $moduleinfo->markingallocation = 0;
            $moduleinfo->assignsubmission_onlinetext_enabled = 1;
            $moduleinfo->assignsubmission_file_enabled = 1;
            $moduleinfo->assignsubmission_file_maxfiles = 2;
            $moduleinfo->assignsubmission_file_maxsizebytes = $course->maxbytes ?? 0;
            $moduleinfo->assignfeedback_comments_enabled = 1;
        }

        $created = null;
        try {
            $created = add_moduleinfo($moduleinfo, $course);
            return (int) $created->coursemodule;
        } catch (\Throwable $e) {
            if ($type !== 'page' && !empty($modules['page'])) {
                $act['type'] = 'page';
                $act['content'] = $act['intro'];
                return self::create_section_activity($course, $sectionnum, $act, $modules);
            }
            return null;
        }
    }

    /**
     * Parses syllabus text locally into a complete structured course blueprint and YachAI
     * section generation prompts.
     *
     * @param stdClass $course Course record.
     * @param string $syllabustext Extracted syllabus plain text.
     * @param string $preferredformat Preferred fallback format ('weeks' or 'units').
     * @return array{format: string, welcome_title: string, welcome_html: string, sections: array}
     */
    public static function parse_syllabus_to_yachai_plan(
        stdClass $course,
        string $syllabustext,
        string $preferredformat = template_manager::STRUCTURE_WEEKS
    ): array {
        $coursename = format_string($course->fullname);
        $lines = preg_split("/\r\n|\r|\n/", $syllabustext) ?: [];

        $unitpattern = '/^(?:UNIDAD(?:\s+DID[AÁ]CTICA|\s+DE\s+APRENDIZAJE)?\s*'
            . '(?:[IVXLCDM]+|\d+)|[IVXLCDM]+\.\s*UNIDAD\b|(?:PRIMERA|SEGUNDA|TERCERA|CUARTA|QUINTA|SEXTA)\s+UNIDAD|'
            . 'M[OÓ]DULO\s+(?:[IVXLCDM]+|\d+)|UNIT\s+\d+)\b[:.\-\s]*(.*)$/iu';
        $weekpattern = '/^(?:SEMANA\s*\d+|SESI[OÓ]N\s*\d+|WEEK\s*\d+)\b[:.\-\s]*(.*)$/iu';

        $unitblocks = self::collect_syllabus_blocks($lines, $unitpattern);
        $weekblocks = self::collect_syllabus_blocks($lines, $weekpattern);

        $useweeks = false;
        if ($preferredformat === template_manager::STRUCTURE_WEEKS && count($weekblocks) >= 2) {
            $chosen = $weekblocks;
            $useweeks = true;
        } else if (count($unitblocks) >= 2) {
            $chosen = $unitblocks;
            $useweeks = false;
        } else if (count($weekblocks) >= 2) {
            $chosen = $weekblocks;
            $useweeks = true;
        } else {
            $chosen = self::build_fallback_syllabus_blocks($lines, $preferredformat);
            $useweeks = ($preferredformat === template_manager::STRUCTURE_WEEKS);
        }

        if (count($chosen) > 17) {
            $chosen = array_slice($chosen, 0, 17);
        }

        $welcomehtml = self::extract_syllabus_welcome_html($syllabustext, $coursename);
        $sections = [];
        foreach (array_values($chosen) as $idx => $block) {
            $num = $idx + 1;
            $rawtitle = trim((string) $block['title']);
            $bodylines = array_slice($block['lines'], 0, 18);
            $topicsplain = implode("\n", $bodylines);
            $summaryhtml = self::format_topics_summary_html($bodylines);

            $prefix = $useweeks
                ? get_string('weeklabel', 'local_coursedesignmauri', $num)
                : get_string('unitlabel', 'local_coursedesignmauri', $num);
            $secname = $rawtitle !== '' ? $rawtitle : $prefix;
            if (core_text::strlen($secname) > 200) {
                $secname = core_text::substr($secname, 0, 200);
            }

            $topicexcerpt = core_text::substr($topicsplain !== '' ? $topicsplain : $secname, 0, 900);
            $prompt = "Para el curso \"{$coursename}\", diseña un recurso educativo completo y bien estructurado "
                . "correspondiente a \"{$secname}\" basado en este contenido del sílabo:\n{$topicexcerpt}\n"
                . "Incluye propósito de aprendizaje, explicación conceptual clara, ejemplos aplicados y una actividad práctica.";

            $sections[] = [
                'name' => $secname,
                'summary' => $summaryhtml,
                'prompt' => $prompt,
                'fallbackname' => get_string('aifallbackpagetitle', 'local_coursedesignmauri', $secname),
                'fallbackintro' => $summaryhtml !== '' ? $summaryhtml : '<p>' . s($secname) . '</p>',
                'fallbackcontent' => '<h3>' . s($secname) . '</h3>' . $summaryhtml,
            ];
        }

        return [
            'format' => $useweeks ? 'weeks' : 'topics',
            'welcome_title' => get_string('defaultwelcometitle', 'local_coursedesignmauri'),
            'welcome_html' => $welcomehtml,
            'sections' => $sections,
        ];
    }

    /**
     * Groups syllabus lines starting at each matching section heading.
     *
     * @param string[] $lines Syllabus lines.
     * @param string $pattern Regex matching a unit/week heading.
     * @return array<int, array{title: string, lines: string[]}>
     */
    protected static function collect_syllabus_blocks(array $lines, string $pattern): array {
        $blocks = [];
        $current = null;
        $stoppattern = '/^(?:V+|VI+|VII+|VIII+|IX|X)?\.?\s*'
            . '(?:ESTRATEGIAS\s+METODOL|SISTEMA\s+DE\s+EVALUACI|REFERENCIAS\s+BIBLIOGR|BIBLIOGRAF[IÍ]A|ANEXOS)\b/iu';

        foreach ($lines as $rawline) {
            $line = trim((string) $rawline);
            if ($line === '') {
                continue;
            }
            if ($current !== null && preg_match($stoppattern, $line)) {
                $blocks[] = $current;
                $current = null;
                break;
            }
            if (preg_match($pattern, $line, $m)) {
                if ($current !== null) {
                    $blocks[] = $current;
                }
                $cleanhead = trim((string) preg_replace('/\s{2,}/', ' ', $line));
                if (core_text::strlen($cleanhead) < 4 && !empty($m[1])) {
                    $cleanhead = trim((string) $m[1]);
                }
                $current = [
                    'title' => $cleanhead,
                    'lines' => [],
                ];
                continue;
            }
            if ($current !== null) {
                $current['lines'][] = $line;
            }
        }

        if ($current !== null) {
            $blocks[] = $current;
        }

        return $blocks;
    }

    /**
     * Builds fallback section blocks evenly from syllabus lines when explicit Unit/Week headers are absent.
     *
     * @param string[] $lines Syllabus lines.
     * @param string $preferredformat Preferred format ('weeks' or 'units').
     * @return array<int, array{title: string, lines: string[]}>
     */
    protected static function build_fallback_syllabus_blocks(array $lines, string $preferredformat): array {
        $nonempty = array_values(array_filter(array_map('trim', $lines), static function ($l) {
            return core_text::strlen($l) > 3;
        }));
        $count = ($preferredformat === template_manager::STRUCTURE_UNITS) ? template_manager::DEFAULT_UNITS : 4;
        $chunksize = max(1, (int) ceil(count($nonempty) / $count));
        $chunks = array_chunk($nonempty, $chunksize);
        $blocks = [];

        for ($i = 0; $i < $count; $i++) {
            $chunk = $chunks[$i] ?? [];
            $prefix = ($preferredformat === template_manager::STRUCTURE_WEEKS)
                ? get_string('weeklabel', 'local_coursedesignmauri', $i + 1)
                : get_string('unitlabel', 'local_coursedesignmauri', $i + 1);
            $blocks[] = [
                'title' => $prefix,
                'lines' => array_slice($chunk, 0, 12),
            ];
        }

        return $blocks;
    }

    /**
     * Formats extracted topic lines into an HTML list/paragraph summary for a course section.
     *
     * @param string[] $lines Topic lines.
     * @return string
     */
    protected static function format_topics_summary_html(array $lines): string {
        $clean = array_values(array_filter(array_map('trim', $lines), static function ($l) {
            return core_text::strlen($l) > 3;
        }));
        if (empty($clean)) {
            return '';
        }

        $items = '';
        foreach (array_slice($clean, 0, 8) as $line) {
            $items .= '<li>' . s(core_text::substr($line, 0, 220)) . '</li>';
        }
        return '<ul>' . $items . '</ul>';
    }

    /**
     * Builds an introductory welcome message using Sumilla / Objetivo / Competencia if present in the syllabus.
     *
     * @param string $syllabustext Syllabus plain text.
     * @param string $coursename Course full name.
     * @return string
     */
    protected static function extract_syllabus_welcome_html(string $syllabustext, string $coursename): string {
        $pattern = '/(?:SUMILLA|DESCRIPCI[OÓ]N\s+GENERAL|COMPETENCIA\s+GENERAL)\s*[:.]?\s*'
            . '(.{40,900}?)(?:\n[IVX]+\.\s|\nCOMPETENCI|\nUNIDAD\b|$)/is';
        if (preg_match($pattern, $syllabustext, $m)) {
            $excerpt = trim((string) preg_replace('/\s+/', ' ', $m[1]));
            if ($excerpt !== '') {
                return '<p><strong>' . s($coursename) . ':</strong> ' . s($excerpt) . '</p>'
                    . '<p class="mb-0"><em>' . get_string('defaultwelcomehint', 'local_coursedesignmauri') . '</em></p>';
            }
        }
        return template_manager::get_default_welcome_html();
    }
}
