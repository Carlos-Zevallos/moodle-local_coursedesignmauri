# Course Design Mauri (`local_coursedesignmauri`)

A Moodle local plugin (`local_coursedesignmauri`) that enables teachers, course creators, and administrators to build reusable course templates and apply them directly from any course via the **Use template** button.

## Requirements

- **Moodle**: 4.0 to 5.2 (`$plugin->requires = 2022041900`, `$plugin->supported = [400, 502]`)
- **PHP**: 8.0 or higher with `dom` extension enabled
- **Optional**: `format_onetopic` (OneTopic course format) if you prefer native OneTopic tabs for multi-teacher courses; otherwise the built-in tabbed and tiled layouts work out of the box with core `topics` format.

## Features

1. **In-course "Use template" button & navigation link**
   - Displayed on course pages for users with the `local/coursedesignmauri:apply` capability (`editingteacher`, `coursecreator`, `manager`).
   - Registered under the Course secondary navigation menu.

2. **Flexible Course Structure (Single-teacher & Multi-teacher)**
   - **Single teacher (0 or 1 active teacher)**:
     - **By weeks**: switches course format to `weeks` and creates **17 weeks of classes** automatically (`Week 1` to `Week 17`, or automatic calendar dates).
     - **By units**: switches course format to `topics` and creates the configured number of units (4 by default, 1 to 30).
   - **Multiple teachers (> 1 active `editingteacher` / `teacher` enrolled)**:
     - Displays only **Tabs by teacher** and **Tiles by teacher** structure options.
     - Inside each teacher tab/tile, lets you choose **By weeks** (17 automatic weeks) or **By units** (4 units by default).
     - Displays only the teacher's full name on each main tab/tile and ensures all week/unit sections start clean of Announcements (`Avisos`) and leftover resources.

3. **Editable Welcome Banner with Optional Drag-and-Drop Logo Slots**
   - Placed first in **General (Section 0)**.
   - When enabled by the site administrator, displays two side-by-side logo slots at the top (**Institutional logo** on the left, **School logo** on the right) and the editable welcome message underneath.
   - Teachers can drag and drop logo images directly onto the boxes inside the course (or upload them in the template form); images scale proportionally (`object-fit: contain`) without distortion.
   - Administrators can enable or disable logo slots during installation (via **New settings**) or globally under **Site administration → Plugins → Local plugins → Course Design Mauri** and **Site administration → Courses → Manage course templates**.

4. **Mandatory Syllabus Resource**
   - Placed second in **General (Section 0)** across all formats.
   - Requires uploading the official Syllabus file before applying the template.

5. **Evaluation Period & Commercial Licensing Disclosure**
   - Includes a 60-day (2-month) evaluation period tracked from installation date.
   - Within configuration pages (`apply.php` and `manage.php`), displays remaining free days on Day 1 along with approximate renewal date, hides the notice during intermediate days, warns during the final 5 days, and locks configuration changes after 60 days until a one-time license (cost: 20) is activated under **Site administration → Courses → Manage course templates**.
   - **Reviewer testing note**: Site administrators can test both evaluation and licensed states directly from **Site administration → Courses → Manage course templates** (`local/coursedesignmauri/manage.php`).

## Installation

### Option 1: Install from ZIP in Moodle
1. Upload `local_coursedesignmauri.zip` (or `local_coursedesignmauri_marketplace.zip`) under **Site administration → Plugins → Install plugins**.
2. Follow the database upgrade wizard and configure the optional welcome logos setting if desired.

### Option 2: Manual Installation
1. Copy the `coursedesignmauri` directory to `<moodle_root>/local/coursedesignmauri`.
2. Visit **Site administration → Notifications** to complete installation.
3. Purge caches if needed (**Site administration → Development → Purge all caches**).

## Privacy API

Implements Moodle's Privacy API (`\local_coursedesignmauri\privacy\provider`) covering both `local_coursedesignmauri` and `local_coursedesignmauri_crs` database tables.

## License

This plugin is licensed under the **GNU General Public License v3.0 or later** (`GPL-3.0-or-later`). See [LICENSE](LICENSE).
