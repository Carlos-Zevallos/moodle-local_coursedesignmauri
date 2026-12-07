# Changelog

## 1.6.0 (2026-12-07)
- Renamed plugin component to unique Frankenstyle identifier `local_coursedesignmauri` (`coursedesignmauri/`) for Moodle Marketplace compliance.
- Shortened secondary database table name to `local_coursedesignmauri_crs` (27 chars) to comply with Moodle XMLDB 28-character limit.
- Replaced `window.alert()` in AMD module with `core/notification` and updated JS syntax (`const`/`let`) for Moodle ESLint compliance.
- Removed unreachable dead placeholder helper and updated capability language keys (`coursedesignmauri:apply`, `coursedesignmauri:manage`).
- Added separate clean Marketplace ZIP (`local_coursedesignmauri_marketplace.zip`, English-only `lang/en/`) alongside bilingual ZIP (`local_coursedesignmauri.zip`).
