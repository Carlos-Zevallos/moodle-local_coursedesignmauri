# Changelog

## 1.7.5 (2026-12-18)
- Fixed PowerPoint (`.pptx`) OOXML structure in `pptx_generator` so generated slides open cleanly in Microsoft 365 PowerPoint without content-repair warnings or open failures (`<p:txStyles>`, `<p:defaultTextStyle>`, 3-entry `<a:fmtScheme>`, `ppt/presProps.xml`, `ppt/viewProps.xml`, `ppt/tableStyles.xml`, `<a:endParaRPr>`, UTF-8 / control-char sanitization, and `ZipArchive::close()` validation).
- Enforced `sortorder = 1` and sanitized filenames when storing or updating `.pptx` `mod_resource` files.
- Added `template_manager::repair_existing_pptx_resources()` (`db/upgrade.php` `2026121800`) to automatically repair existing `.pptx` resources across courses during upgrade.

## 1.7.4 (2026-12-17)
- Moodle Plugin Submission Guidelines compliance release:
  - Replaced all remaining hardcoded UI strings in `classes/ai_course_builder.php` and `amd/src/course_button.js` with `get_string()` language keys in `lang/en/` and `lang/es/`, and updated English strings to follow Moodle sentence-case style.
  - Removed `proc_open()` usage from `ai_course_builder::extract_pdf_text()` (pure-PHP PDF stream/coordinate extraction handles all syllabus PDFs directly).
  - Updated `pptx_generator::create_pptx_temp_file()` to use Moodle's `make_request_directory()`.
  - Updated `README.md` with accurate Moodle 4.0–5.3, MySQL/PostgreSQL, AI course generation, and GitHub issue tracker links; excluded `TERMS_OF_SALE.md` from free Marketplace distribution packages.

## 1.7.3 (2026-12-17)
- Removed bundled predetermined institutional logo so both logo boxes (`institutional` and `school`, `240px × 120px` symmetric) are open drag-and-drop / upload areas for any institution.
- Added `template_manager::convert_fixed_logos_to_editable()` in `db/upgrade.php` (`2026121710`) to convert any legacy fixed institutional logo slots into editable drag-and-drop dropzones.

## 1.7.2 (2026-12-17)
- Automatically populate the Welcome banner body with the justified Syllabus Sumilla extract (when using the default template welcome) and append an auto-detected teacher footer listing all enrolled course teachers (`Docente:` for 1, `Docentes:` for multi-teacher courses such as 3+ teachers) across both single-teacher and multi-teacher (`Pestañas` / `Mosaico`) template modes.
- Enlarged logo containers (`210px` left / `240px` right, `box-sizing: border-box`) and switched logo image CSS to `max-width: 100%; max-height: 100%; width: auto; height: auto; object-fit: contain;` so wide school logos scale cleanly inside the box without ever clipping.
- Filtered unit bibliography bullets (`• ...`) out of Week 17 and section summaries, fixed trailing `y se` pronoun trimming in Semana 3, and expanded Week 16 topic phrase boundaries.

## 1.7.1 (2026-12-17)
- Added `safe_truncate_words()` and complete-clause truncation across weekly titles, section summaries, topic clauses, and activity names so words are never chopped mid-syllable.
- Filtered `BIBLIOGRAFÍA DE LA UNIDAD`, `PARCIAL` fragments, and `(EVIDENCIAS):` prefixes cleanly out of weekly titles and product labels, and contracted `"a el ámbito"` to `"al ámbito"`.
- Included closing reflection/case forums on unit-end sections (`$isunitend`) so legacy unit-end forums update in place with complete instructions.

## 1.7.0 (2026-12-17)
- Rebuilt PDF coordinate text extraction in `ai_course_builder::parse_pdf_text_operators()` using advance-width gap calculation, `-450` `TJ` kerning threshold, same-column cell wrapping merge, and Spanish word-split cleanup (`identificación`, `organización`, `muestreo`, `redacción`).
- Fixed Welcome banner (`Bienvenidos al curso`) so only the justified Sumilla extract (with zero trailing `III.` / `COMPETENCIAS` leak and no extra course title line inside the body) plus the auto-detected `Docente:` footer are shown.
- Upgraded `extract_syllabus_weeks()` and `build_section_activities_plan()` to separate syllabus strategies from core concepts, trim dangling stopwords, strictly classify `Evaluación práctica`, `Taller práctico`, or `Práctica aplicada`, and prevent redundant prefixes.
- Upgraded `template_manager::apply_ai_course_from_syllabus()` with in-place updates (`update_existing_ai_activity()`) so existing AI-generated modules update cleanly without creating duplicates.

## 1.6.9 (2026-12-17)
- Converted the teacher verification notice (`"Estimado docente debe verificar el contenido del curso y actualizar la información"`) into a dismissible popup modal (`initAiNoticeModal`) restricted strictly to users with teacher/editor roles (never displayed to students and no longer inserted as a static Section 0 label).
- Refined AI Welcome banner (`Bienvenidos al curso`) to display only a clean, reflowed, and justified Sumilla extract (eliminating PDF line breaks and trailing headings like `III. COMPETENCIAS`), plus an automatically detected course teacher footer (`Docente: ...`).
- Upgraded AI Forum (`Foro de análisis de casos` / `Foro de debate`) and Assignment (`Taller práctico` / `Evaluación práctica`) builders to craft topic-specific titles and actionable student instructions grounded in each week's syllabus topics, strategy, and expected deliverable.

## 1.6.8 (2026-12-17)
- Fixed `mod_assign` creation in `ai_course_builder::create_section_activity()` by supplying all required Moodle 4.x–5.3 fields (including `requireallteammemberssubmit`, preventing `dml_write_exception` during assignment creation) and fixing `mod_page` content persistence when `add_moduleinfo()` runs with `$mform = null`.
- Added delegated transaction rollback protection around `add_moduleinfo()` failures so a single failed module never leaves an uncommitted transaction blocking subsequent syllabus activities or corrupting MUC `coursemodinfo` caches.
- Added `template_manager::repair_course_integrity()` (and `db/upgrade.php` automatic course sequence/modinfo cache repair) to prune orphaned `course_sections.sequence` references, ensure module contexts exist, and purge stale `core/coursemodinfo` MUC entries causing `invalidcoursemodule` (`dml_missing_record_exception`).
- Prevented duplicate module creation and backfilled blank `mod_page` study guide contents when re-running AI course generation with `existingaction = update`.

## 1.6.7 (2026-12-17)
- Restored `ai_course_builder::build_verification_notice_html()` and added cross-file static method call verification across all plugin classes.

## 1.6.6 (2026-12-17)
- Upgraded PDF syllabus extraction (`ToUnicode` CMap + hex/TJ decoding + baseline Y-coordinate line reconstruction, up to 120,000 chars) so 17-week / multi-unit university syllabi parse completely without cutting off sections.
- Added pure-PHP PowerPoint `.pptx` generator (`pptx_generator`) creating downloadable slide decks (`Presentación PPT`) for every week/unit.
- Automatically creates complete syllabus-grounded resources and activities in every section: Study Guides (`mod_page`), Academic Forums (`mod_forum`), Assignments/Workshops/Exams (`mod_assign`), and Methodology/Evaluation/Bibliography in General.

## 1.6.5 (2026-12-17)
- Added native integration and detection for **YachAI (`local_yachai`)** alongside Moodle Core AI (`\core_ai\manager`), automatically respecting site configuration (`apiurl`, `apikey`, course blocklist) and the single-teacher (`<= 1`) visibility rule.
- Added section-by-section YachAI activity orchestration with live progress UI (`runYachaiCourseJobs`), syllabus-based fallback (`ai_fallback.php`), and the mandatory teacher verification banner.

## 1.6.4 (2026-12-17)
- Added automatic detection of Moodle Core AI (`\core_ai\manager` + `\core_ai\aiactions\generate_text`) for single-teacher courses (`<= 1` active teacher).
- Dynamically displays the **"Create course with AI" (`Crear curso con IA`)** button when an integrated Moodle AI provider is enabled and a Syllabus file is uploaded (automatically hidden when > 1 teacher or no AI provider is active).
- Generates sections, summaries, study guides (`mod_page`), forums (`mod_forum`), assignments (`mod_assign`), welcome banner, and Syllabus directly from PDF/DOCX/TXT syllabus content, prepending the teacher verification notice in Section 0.

## 1.6.3 (2026-12-14)
- Enabled all plugin features (Welcome banner with drag-and-drop logo boxes and Multi-teacher Tabs/Tiles layouts) in the Free Moodle Marketplace release (`local_coursedesignmauri`).
- Removed external license server configuration and feature gating while retaining all Moodle Marketplace compliance fixes from `1.6.1`.

## 1.6.2 (2026-12-14)
- Added remote HTTPS subscription license verification (`licenseapiurl` and `licensekey` settings + 24-hour cached server validation) for Free vs Monthly/Premium Annual plans.
- Conditioned Welcome announcement (including logo boxes) and Multi-teacher Tabs/Tiles layouts on an active verified license, keeping 17-week / unit single-teacher layouts and mandatory Syllabus available in the Free tier.
- Declared the remote license verification endpoint in Privacy API (`\local_coursedesignmauri\privacy\provider`).
- Added `TERMS_OF_SALE.md` covering Free, Monthly ($5/month), and Premium Annual ($50/year) plans.

## 1.6.1 (2026-12-07)
- Fixed `get_role_users()` in `template_manager::get_course_teachers()` by prefixing fields with `ra.id` so `apply.php` loads cleanly with developer debugging enabled.
- Preserved all existing course activities, student submissions, and grades when applying templates (removed destructive `clear_sections_modules()` / deprecated `course_delete_module()` calls).
- Built properly minified AMD bundles and `.min.js.map` source maps under `amd/build/`.
- Removed the 60-day trial lock, local license toggle, and pricing strings from the Marketplace release.
- Added GitHub Actions `moodle-plugin-ci` workflow in `.github/workflows/ci.yml`.

## 1.6.0 (2026-12-07)
- Renamed plugin component to unique Frankenstyle identifier `local_coursedesignmauri` (`coursedesignmauri/`) for Moodle Marketplace compliance.
- Shortened secondary database table name to `local_coursedesignmauri_crs` (27 chars) to comply with Moodle XMLDB 28-character limit.
- Replaced `window.alert()` in AMD module with `core/notification` and updated JS syntax (`const`/`let`) for Moodle ESLint compliance.
- Removed unreachable dead placeholder helper and updated capability language keys (`coursedesignmauri:apply`, `coursedesignmauri:manage`).
- Added separate clean Marketplace ZIP (`local_coursedesignmauri_marketplace.zip`, English-only `lang/en/`) alongside bilingual ZIP (`local_coursedesignmauri.zip`).
