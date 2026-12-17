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
 * AMD module to render the "USAR PLANTILLA" button and enable drag-and-drop
 * logo boxes inside the welcome banner.
 *
 * @module     local_coursedesignmauri/course_button
 * @copyright  2026 Mauri Course Design
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/ajax', 'core/notification'], function(Ajax, Notification) {
    /**
     * Ensures both logo boxes sit side-by-side on top and the welcome text sits below them
     * when logos are enabled, or hides the logo row when disabled.
     *
     * @param {Boolean} logosEnabled Whether institutional/school logos are enabled
     */
    function normalizeWelcomeRowLayout(logosEnabled) {
        const welcomes = document.querySelectorAll('.local-coursedesignmauri-welcome');
        for (let w = 0; w < welcomes.length; w++) {
            const welcome = welcomes[w];
            const row = welcome.querySelector('.local-cdm-welcome-row');
            if (!row) {
                continue;
            }

            const center = welcome.querySelector('.local-cdm-welcome-center');
            const leftBox = row.querySelector('.local-cdm-logo-left');
            const rightBox = row.querySelector('.local-cdm-logo-right');

            if (center) {
                center.classList.remove('col-12', 'col-md');
                center.style.flex = '';
                center.style.width = '100%';
                if (center.parentNode === row) {
                    row.parentNode.insertBefore(center, row.nextSibling);
                }
            }

            if (logosEnabled === false) {
                row.style.display = 'none';
                continue;
            }

            if (leftBox && rightBox) {
                if (leftBox.parentNode !== row) {
                    row.appendChild(leftBox);
                }
                if (rightBox.parentNode !== row) {
                    row.appendChild(rightBox);
                }
                const leftovers = row.querySelectorAll('.col-12, .col-md-auto');
                for (let k = 0; k < leftovers.length; k++) {
                    if (leftovers[k] !== center && leftovers[k].parentNode === row) {
                        row.removeChild(leftovers[k]);
                    }
                }
            }

            row.classList.remove('row');
            row.style.display = 'flex';
            row.style.flexWrap = 'wrap';
            row.style.alignItems = 'center';
            row.style.justifyContent = 'space-between';
            row.style.gap = '1rem';
            row.style.marginBottom = '1rem';

            const boxes = row.querySelectorAll('.local-cdm-logo-box');
            for (let j = 0; j < boxes.length; j++) {
                const isRight = boxes[j].classList.contains('local-cdm-logo-right')
                    || boxes[j].getAttribute('data-slot') === 'school';
                boxes[j].style.boxSizing = 'border-box';
                boxes[j].style.width = isRight ? '240px' : '210px';
                boxes[j].style.maxWidth = isRight ? '48%' : '46%';
                boxes[j].style.height = '120px';
                boxes[j].style.display = 'flex';
                boxes[j].style.alignItems = 'center';
                boxes[j].style.justifyContent = 'center';
                boxes[j].style.flex = '0 0 auto';
                boxes[j].style.overflow = 'hidden';
                boxes[j].style.backgroundColor = '#ffffff';
                const img = boxes[j].querySelector('img');
                if (img) {
                    img.style.maxWidth = '100%';
                    img.style.maxHeight = '100%';
                    img.style.width = 'auto';
                    img.style.height = 'auto';
                    img.style.objectFit = 'contain';
                    img.style.display = 'block';
                    img.style.margin = 'auto';
                }
            }
        }
    }

    /**
     * Renders a centered teacher-only verification popup modal after AI course creation.
     *
     * @param {Number} courseId Course ID
     * @param {Object} noticeCfg Verification modal payload
     */
    function showAiTeacherNoticeModal(courseId, noticeCfg) {
        if (!noticeCfg || !noticeCfg.message || !noticeCfg.token) {
            return;
        }
        if (document.getElementById('local-cdm-ainotice-modal')) {
            return;
        }
        const storageKey = 'local_cdm_ainotice_' + String(courseId || 0) + '_' + String(noticeCfg.token);
        try {
            if (window.localStorage && window.localStorage.getItem(storageKey) === '1') {
                return;
            }
        } catch (ignore) {
            // Continue when localStorage is unavailable.
        }

        const overlay = document.createElement('div');
        overlay.id = 'local-cdm-ainotice-modal';
        overlay.className = 'local-cdm-modal-backdrop';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-labelledby', 'local-cdm-ainotice-title');

        const dialog = document.createElement('div');
        dialog.className = 'local-cdm-modal-dialog card shadow-lg';

        const header = document.createElement('div');
        header.className = 'local-cdm-modal-header d-flex justify-content-between align-items-center';
        const title = document.createElement('h5');
        title.id = 'local-cdm-ainotice-title';
        title.className = 'mb-0 font-weight-bold fw-bold text-warning';
        const icon = document.createElement('i');
        icon.className = 'icon fa fa-exclamation-triangle mr-2 me-2';
        icon.setAttribute('aria-hidden', 'true');
        title.appendChild(icon);
        title.appendChild(document.createTextNode(noticeCfg.title || 'Aviso'));

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'local-cdm-modal-close';
        closeBtn.setAttribute('aria-label', noticeCfg.ackLabel || 'OK');
        closeBtn.textContent = '\u00d7';

        header.appendChild(title);
        header.appendChild(closeBtn);

        const body = document.createElement('div');
        body.className = 'local-cdm-modal-body';
        const msg = document.createElement('p');
        msg.className = 'mb-0 font-weight-bold fw-semibold';
        msg.textContent = noticeCfg.message;
        body.appendChild(msg);

        const footer = document.createElement('div');
        footer.className = 'local-cdm-modal-footer text-right text-end';
        const ackBtn = document.createElement('button');
        ackBtn.type = 'button';
        ackBtn.className = 'btn btn-primary';
        ackBtn.textContent = noticeCfg.ackLabel || 'Entendido';
        footer.appendChild(ackBtn);

        dialog.appendChild(header);
        dialog.appendChild(body);
        dialog.appendChild(footer);
        overlay.appendChild(dialog);

        const dismiss = function() {
            try {
                if (window.localStorage) {
                    window.localStorage.setItem(storageKey, '1');
                }
            } catch (ignore) {
                // Ignore storage errors.
            }
            if (overlay.parentNode) {
                overlay.parentNode.removeChild(overlay);
            }
        };

        closeBtn.addEventListener('click', dismiss);
        ackBtn.addEventListener('click', dismiss);
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) {
                dismiss();
            }
        });

        document.body.appendChild(overlay);
        ackBtn.focus();
    }

    /**
     * Shows a Moodle notification error dialog.
     *
     * @param {String} message Error message
     */
    function showError(message) {
        Notification.alert('', message, '');
    }

    /**
     * Attaches drag-and-drop and click-to-upload handlers to welcome logo boxes.
     *
     * @param {Object} cfg Configuration object
     */
    function initLogoBoxes(cfg) {
        if (!cfg || !cfg.canEditLogos || !cfg.uploadUrl) {
            return;
        }
        const boxes = document.querySelectorAll('.local-coursedesignmauri-welcome .local-cdm-logo-box[data-slot]');
        for (let i = 0; i < boxes.length; i++) {
            (function(box) {
                if (box.getAttribute('data-cdm-bound') === '1') {
                    return;
                }
                box.setAttribute('data-cdm-bound', '1');
                box.classList.add('local-cdm-logo-editable');
                box.setAttribute('title', cfg.dropHint || '');

                const activityEl = box.closest('li.activity[id^="module-"], li[data-id]');
                let cmid = null;
                if (activityEl) {
                    const dataId = activityEl.getAttribute('data-id');
                    if (dataId) {
                        cmid = parseInt(dataId, 10);
                    } else if (activityEl.id && activityEl.id.indexOf('module-') === 0) {
                        cmid = parseInt(activityEl.id.replace('module-', ''), 10);
                    }
                }
                if (!cmid || isNaN(cmid)) {
                    return;
                }

                const fileInput = document.createElement('input');
                fileInput.type = 'file';
                fileInput.accept = 'image/png,image/jpeg,image/gif,image/webp';
                fileInput.style.display = 'none';
                box.parentNode.appendChild(fileInput);

                const uploadFile = function(file) {
                    if (!file || !file.type || file.type.indexOf('image/') !== 0) {
                        showError(cfg.invalidImage || 'Please select a valid image file.');
                        return;
                    }
                    box.classList.add('local-cdm-logo-uploading');
                    const fd = new FormData();
                    fd.append('courseid', String(cfg.courseId));
                    fd.append('cmid', String(cmid));
                    fd.append('slot', box.getAttribute('data-slot'));
                    fd.append('sesskey', cfg.sesskey);
                    fd.append('logo', file);

                    window.fetch(cfg.uploadUrl, {
                        method: 'POST',
                        body: fd,
                        credentials: 'same-origin'
                    }).then(function(resp) {
                        return resp.json();
                    }).then(function(data) {
                        box.classList.remove('local-cdm-logo-uploading');
                        if (!data || !data.ok || !data.url) {
                            showError((data && data.error) ? data.error : (cfg.invalidImage || 'Error uploading logo.'));
                            return;
                        }
                        while (box.firstChild) {
                            box.removeChild(box.firstChild);
                        }
                        const img = document.createElement('img');
                        img.src = data.url;
                        img.className = 'local-cdm-logo-img';
                        img.style.maxWidth = '100%';
                        img.style.maxHeight = '100%';
                        img.style.width = 'auto';
                        img.style.height = 'auto';
                        img.style.objectFit = 'contain';
                        img.style.display = 'block';
                        img.style.margin = 'auto';
                        box.appendChild(img);
                    }).catch(function() {
                        box.classList.remove('local-cdm-logo-uploading');
                        showError(cfg.invalidImage || 'Error uploading logo.');
                    });
                };

                box.addEventListener('click', function(ev) {
                    ev.preventDefault();
                    fileInput.click();
                });

                fileInput.addEventListener('change', function() {
                    if (fileInput.files && fileInput.files[0]) {
                        uploadFile(fileInput.files[0]);
                    }
                });

                box.addEventListener('dragover', function(ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    box.classList.add('local-cdm-logo-dragover');
                });

                box.addEventListener('dragleave', function(ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    box.classList.remove('local-cdm-logo-dragover');
                });

                box.addEventListener('drop', function(ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    box.classList.remove('local-cdm-logo-dragover');
                    if (ev.dataTransfer && ev.dataTransfer.files && ev.dataTransfer.files[0]) {
                        uploadFile(ev.dataTransfer.files[0]);
                    }
                });
            })(boxes[i]);
        }
    }

    return {
        /**
         * Injects the "USAR PLANTILLA" action button and binds welcome logo boxes.
         *
         * @param {String} applyUrl URL to local/coursedesignmauri/apply.php
         * @param {String} buttonLabel Label for the button
         * @param {Object} extraCfg Optional logo upload config
         */
        init: function(applyUrl, buttonLabel, extraCfg) {
            const logosEnabled = !(extraCfg && extraCfg.logosEnabled === false);
            normalizeWelcomeRowLayout(logosEnabled);
            initLogoBoxes(extraCfg);
            if (extraCfg && extraCfg.aiNotice) {
                showAiTeacherNoticeModal(extraCfg.courseId, extraCfg.aiNotice);
            }

            if (!applyUrl || document.getElementById('local-coursedesignmauri-btn')) {
                return;
            }

            const btn = document.createElement('a');
            btn.id = 'local-coursedesignmauri-btn';
            btn.href = applyUrl;
            btn.className = 'btn btn-primary local-coursedesignmauri-btn ml-2 ms-2 text-nowrap';
            btn.setAttribute('role', 'button');

            const icon = document.createElement('i');
            icon.className = 'icon fa fa-magic fa-fw';
            icon.setAttribute('aria-hidden', 'true');
            btn.appendChild(icon);
            btn.appendChild(document.createTextNode(' ' + buttonLabel));

            const target = document.querySelector('#page-header .header-actions-container')
                || document.querySelector('#page-header [data-region="header-actions"]')
                || document.querySelector('#page-header .d-flex');

            if (target) {
                const wrapper = document.createElement('div');
                wrapper.className = 'header-action ml-2 ms-2 local-coursedesignmauri-action';
                wrapper.appendChild(btn);
                target.appendChild(wrapper);
                return;
            }

            const courseContent = document.querySelector('#region-main .course-content')
                || document.querySelector('#region-main');
            if (courseContent) {
                const bar = document.createElement('div');
                bar.className = 'local-coursedesignmauri-bar mb-3 text-right text-end';
                bar.appendChild(btn);
                courseContent.insertBefore(bar, courseContent.firstChild);
            }
        },

        /**
         * Normalizes the welcome banner layout for all course viewers.
         *
         * @param {Boolean} logosEnabled Whether logos are enabled
         */
        initWelcomeLayout: function(logosEnabled) {
            normalizeWelcomeRowLayout(logosEnabled !== false);
        },

        /**
         * Displays the AI verification popup modal for course teachers.
         *
         * @param {Number} courseId Course ID
         * @param {Object} noticeCfg Verification modal payload
         */
        initAiNoticeModal: function(courseId, noticeCfg) {
            showAiTeacherNoticeModal(courseId, noticeCfg);
        },

        /**
         * Reloads the apply page when the user picks a different saved template.
         *
         * @param {String} baseUrl Base URL without templateid
         */
        initTemplateSwitcher: function(baseUrl) {
            const select = document.querySelector('select[data-coursedesignmauri-selector="1"]');
            if (!select) {
                return;
            }
            select.addEventListener('change', function() {
                const sep = baseUrl.indexOf('?') === -1 ? '?' : '&';
                window.location.href = baseUrl + sep + 'templateid=' + encodeURIComponent(select.value);
            });
        },

        /**
         * Shows the "Crear curso con IA" button once a syllabus file is uploaded.
         *
         * @param {String} progressLabel Optional text shown while AI is generating the course
         */
        initAiSyllabusButton: function(progressLabel) {
            const btnRow = document.getElementById('fitem_id_createwithai');
            const hintRow = document.getElementById('fitem_id_aicoursehint');
            const syllabusRow = document.getElementById('fitem_id_syllabusfile');
            if (!btnRow || !syllabusRow) {
                return;
            }

            const hasUploadedSyllabus = function() {
                const files = syllabusRow.querySelectorAll('.fp-file, .fp-filename-field');
                if (files && files.length > 0) {
                    return true;
                }
                const fm = syllabusRow.querySelector('.filemanager');
                if (fm && !fm.classList.contains('fm-empty') && !fm.classList.contains('fm-updating')) {
                    const content = fm.querySelector('.fp-content');
                    return Boolean(content && content.querySelector('.fp-filename, a'));
                }
                return false;
            };

            const syncVisibility = function() {
                const visible = hasUploadedSyllabus();
                btnRow.style.display = visible ? '' : 'none';
                if (hintRow) {
                    hintRow.style.display = visible ? '' : 'none';
                }
            };

            syncVisibility();

            if (typeof window.MutationObserver !== 'undefined') {
                const observer = new window.MutationObserver(function() {
                    syncVisibility();
                });
                observer.observe(syllabusRow, {
                    childList: true,
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['class']
                });
            }

            syllabusRow.addEventListener('change', syncVisibility);

            const submitBtn = document.getElementById('id_createwithai');
            if (submitBtn && submitBtn.form && progressLabel) {
                const parentForm = submitBtn.form;
                let aiClicked = false;
                submitBtn.addEventListener('click', function() {
                    aiClicked = true;
                });
                const regularBtn = document.getElementById('id_submitbutton');
                if (regularBtn) {
                    regularBtn.addEventListener('click', function() {
                        aiClicked = false;
                    });
                }
                parentForm.addEventListener('submit', function() {
                    if (!aiClicked) {
                        return;
                    }
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'createwithai';
                    hidden.value = '1';
                    parentForm.appendChild(hidden);
                    submitBtn.value = progressLabel;
                    submitBtn.disabled = true;
                });
            }
        },

        /**
         * Orchestrates YachAI (local_yachai) course generation section-by-section with fallback.
         *
         * @param {Object} cfg Progress configuration and YachAI job list
         */
        runYachaiCourseJobs: async function(cfg) {
            if (!cfg || !Array.isArray(cfg.jobs)) {
                return;
            }
            const statusEl = document.getElementById('local-cdm-yachai-status');
            const barEl = document.getElementById('local-cdm-yachai-bar');
            const stepsEl = document.getElementById('local-cdm-yachai-steps');
            const doneBtn = document.getElementById('local-cdm-yachai-done-btn');
            const total = cfg.jobs.length;
            let createdCount = Number(cfg.initialActivities || 0);

            const waitMs = function(ms) {
                return new Promise(function(resolve) {
                    window.setTimeout(resolve, ms);
                });
            };

            for (let i = 0; i < total; i++) {
                const job = cfg.jobs[i];
                let li = null;
                if (stepsEl) {
                    li = document.createElement('li');
                    li.className = 'list-group-item d-flex justify-content-between align-items-center';
                    li.textContent = job.sectionname;
                    const badge = document.createElement('span');
                    badge.className = 'badge badge-info bg-info text-white';
                    badge.textContent = cfg.workingLabel || '...';
                    li.appendChild(badge);
                    stepsEl.appendChild(li);
                }

                let ok = false;
                let errmsg = '';
                try {
                    const start = await Ajax.call([{
                        methodname: 'local_yachai_start_activity_job',
                        args: {
                            courseid: cfg.courseId,
                            sectionnum: job.sectionnum,
                            prompt: job.prompt,
                            beforemod: 0,
                            generateimages: false
                        }
                    }])[0];

                    if (!start || !start.ok || !start.job_id) {
                        throw new Error((start && start.message) ? start.message : 'start failed');
                    }

                    let status = 'queued';
                    for (let p = 0; p < 45 && status !== 'completed' && status !== 'failed'; p++) {
                        await waitMs(p === 0 ? 800 : 1200);
                        const poll = await Ajax.call([{
                            methodname: 'local_yachai_get_activity_job',
                            args: {
                                courseid: cfg.courseId,
                                jobid: start.job_id
                            }
                        }])[0];
                        status = poll && poll.status ? poll.status : 'failed';
                        if (status === 'failed') {
                            throw new Error((poll && poll.error) ? poll.error : 'yachai failed');
                        }
                    }

                    if (status !== 'completed') {
                        throw new Error('timeout');
                    }

                    const committed = await Ajax.call([{
                        methodname: 'local_yachai_commit_activity',
                        args: {
                            courseid: cfg.courseId,
                            sectionnum: job.sectionnum,
                            jobid: start.job_id,
                            beforemod: 0
                        }
                    }])[0];

                    if (!committed || !committed.ok) {
                        throw new Error('commit failed');
                    }
                    ok = true;
                } catch (err) {
                    errmsg = (err && err.message) ? String(err.message) : '';
                    if (createdCount === 0 && cfg.fallbackUrl && job.fallbackname) {
                        const fd = new FormData();
                        fd.append('courseid', String(cfg.courseId));
                        fd.append('sectionnum', String(job.sectionnum));
                        fd.append('name', job.fallbackname);
                        fd.append('intro', job.fallbackintro || '');
                        fd.append('content', job.fallbackcontent || '');
                        fd.append('sesskey', cfg.sesskey);
                        try {
                            await window.fetch(cfg.fallbackUrl, {
                                method: 'POST',
                                body: fd,
                                credentials: 'same-origin'
                            });
                        } catch (ignore) {
                            // Keep going smoothly.
                        }
                    }
                }

                if (ok) {
                    createdCount++;
                }

                if (li && li.lastChild) {
                    li.lastChild.className = ok
                        ? 'badge badge-success bg-success text-white'
                        : 'badge badge-secondary bg-secondary text-white';
                    li.lastChild.textContent = ok
                        ? (cfg.doneLabel || 'OK')
                        : (cfg.fallbackLabel || 'OK') + (errmsg ? ' (' + errmsg.slice(0, 60) + ')' : '');
                }

                const pct = Math.round(((i + 1) / Math.max(1, total)) * 100);
                if (barEl) {
                    barEl.style.width = pct + '%';
                    barEl.textContent = pct + '%';
                }
            }

            if (statusEl && cfg.noticeText) {
                statusEl.textContent = cfg.noticeText;
            }
            if (doneBtn) {
                doneBtn.classList.remove('d-none');
            }
            const sep = cfg.doneBaseUrl.indexOf('?') === -1 ? '?' : '&';
            window.location.href = cfg.doneBaseUrl + sep + 'activities=' + encodeURIComponent(String(createdCount));
        }
    };
});
