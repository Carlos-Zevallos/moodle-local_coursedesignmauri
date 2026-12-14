# Changelog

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
