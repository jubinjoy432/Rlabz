/**
 * Shared Form Validation, Custom "Other" Dropdowns, Image/PDF Upload & URL Preview,
 * Gallery Multi-Image Queueing, and Scheduled Publishing Controls for Add & Edit Internship Forms.
 */
(function () {
    'use strict';

    function setupCustomDropdown(selectId, wrapId, inputId) {
        const sel = document.getElementById(selectId);
        const wrap = document.getElementById(wrapId);
        const inp = document.getElementById(inputId);
        if (!sel || !wrap || !inp) return;

        function sync(shouldFocus) {
            if (sel.value === 'Other') {
                wrap.style.display = 'block';
                inp.required = true;
                if (shouldFocus) inp.focus();
            } else {
                wrap.style.display = 'none';
                inp.required = false;
                clearFieldError(inp);
            }
        }

        sel.addEventListener('change', () => {
            clearFieldError(sel);
            sync(true);
        });
        sync(false);
    }

    function normalizePreviewUrl(url) {
        if (!url) return '';
        const trimmed = url.trim();
        const driveMatch = trimmed.match(/drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?id=)([a-zA-Z0-9_-]+)/i);
        if (driveMatch) {
            return 'https://lh3.googleusercontent.com/d/' + driveMatch[1];
        }
        return trimmed;
    }

    function isPdfUrl(url) {
        if (!url) return false;
        return /\.pdf(\?.*)?$/i.test(url.trim());
    }

    function isValidHttpUrl(val) {
        if (!val) return true;
        const trimmed = val.trim();
        if (!/^https?:\/\/.+/i.test(trimmed)) return false;
        try {
            const u = new URL(trimmed);
            return (u.protocol === 'http:' || u.protocol === 'https:') &&
                   (u.hostname.includes('.') || u.hostname.toLowerCase() === 'localhost');
        } catch (e) {
            return false;
        }
    }

    function isValidEmail(val) {
        if (!val) return true;
        return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val.trim());
    }

    function isValidPhone(val) {
        if (!val) return true;
        const trimmed = val.trim();
        const digits = trimmed.replace(/\D/g, '');
        return /^[+\d\s().-]{7,25}$/.test(trimmed) && digits.length >= 7 && digits.length <= 15;
    }

    function getErrorEl(field) {
        const group = field.closest('.form-group') || field.parentElement;
        if (!group) return null;
        let el = group.querySelector(`.field-validation-msg[data-for="${field.id}"]`);
        if (!el) {
            el = document.createElement('div');
            el.className = 'field-validation-msg';
            el.setAttribute('data-for', field.id);
            el.style.cssText = 'display:none;color:#ef4444;font-size:0.78rem;font-weight:600;margin-top:0.35rem;align-items:center;gap:0.35rem;';
            const anchor = field.parentElement.classList.contains('dual-media-inputs')
                ? field.parentElement
                : field;
            anchor.insertAdjacentElement('afterend', el);
        }
        return el;
    }

    function setFieldError(field, message) {
        if (!field) return false;
        field.classList.add('input-invalid');
        field.style.borderColor = '#ef4444';
        const el = getErrorEl(field);
        if (el) {
            el.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> <span>${message}</span>`;
            el.style.display = 'flex';
        }
        return false;
    }

    function clearFieldError(field) {
        if (!field) return true;
        field.classList.remove('input-invalid');
        field.style.borderColor = '';
        const group = field.closest('.form-group') || field.parentElement;
        if (group) {
            const el = group.querySelector(`.field-validation-msg[data-for="${field.id}"]`);
            if (el) {
                el.style.display = 'none';
                el.textContent = '';
            }
        }
        return true;
    }

    function setupMediaDualPreview(options) {
        const {
            fileInputId, urlInputId, previewWrapId, previewImgId,
            pdfPreviewId, pdfNameId, maxMb, labelName, allowPdf
        } = options;

        const fileInp = document.getElementById(fileInputId);
        const urlInp = document.getElementById(urlInputId);
        const wrap = document.getElementById(previewWrapId);
        const img = document.getElementById(previewImgId);
        const pdfBox = pdfPreviewId ? document.getElementById(pdfPreviewId) : null;
        const pdfNameEl = pdfNameId ? document.getElementById(pdfNameId) : null;

        const allowedExts = allowPdf
            ? ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf']
            : ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        function showImagePreview(src) {
            if (!wrap) return;
            if (pdfBox) pdfBox.style.display = 'none';
            if (img) {
                img.src = src;
                img.style.display = 'block';
            }
            wrap.style.display = 'block';
        }

        function showPdfPreview(name) {
            if (!wrap) return;
            if (img) img.style.display = 'none';
            if (pdfBox) {
                if (pdfNameEl) pdfNameEl.textContent = name || 'PDF Brochure Selected';
                pdfBox.style.display = 'flex';
            }
            wrap.style.display = 'block';
        }

        function hidePreview() {
            if (wrap) wrap.style.display = 'none';
            if (pdfBox) pdfBox.style.display = 'none';
        }

        if (fileInp) {
            fileInp.addEventListener('change', () => {
                clearFieldError(fileInp);
                const file = fileInp.files && fileInp.files[0];
                if (!file) {
                    if (urlInp && urlInp.value.trim() && isValidHttpUrl(urlInp.value)) {
                        if (allowPdf && isPdfUrl(urlInp.value)) {
                            showPdfPreview(urlInp.value.trim());
                        } else {
                            showImagePreview(normalizePreviewUrl(urlInp.value));
                        }
                    } else {
                        hidePreview();
                    }
                    return;
                }
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                if (!allowedExts.includes(ext)) {
                    const fmtList = allowPdf ? 'JPG, PNG, WEBP, GIF, PDF' : 'JPG, PNG, WEBP, GIF';
                    setFieldError(fileInp, `Invalid ${labelName} file format. Allowed: ${fmtList}.`);
                    fileInp.value = '';
                    hidePreview();
                    return;
                }
                if (file.size > maxMb * 1024 * 1024) {
                    setFieldError(fileInp, `${labelName} file size exceeds the ${maxMb}MB limit.`);
                    fileInp.value = '';
                    hidePreview();
                    return;
                }
                if (urlInp) clearFieldError(urlInp);
                if (ext === 'pdf') {
                    showPdfPreview(`${file.name} (${(file.size / (1024 * 1024)).toFixed(2)} MB)`);
                } else {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        showImagePreview(e.target.result);
                    };
                    reader.readAsDataURL(file);
                }
            });
        }

        if (urlInp) {
            const handleUrlPreview = () => {
                const val = urlInp.value.trim();
                if (!val) {
                    clearFieldError(urlInp);
                    if (!fileInp || !fileInp.files || !fileInp.files.length) {
                        hidePreview();
                    }
                    return true;
                }
                if (!isValidHttpUrl(val)) {
                    hidePreview();
                    return setFieldError(urlInp, `Please enter a valid ${labelName} URL starting with http:// or https://.`);
                }
                clearFieldError(urlInp);
                if (!fileInp || !fileInp.files || !fileInp.files.length) {
                    if (allowPdf && isPdfUrl(val)) {
                        showPdfPreview(val);
                    } else {
                        showImagePreview(normalizePreviewUrl(val));
                    }
                }
                return true;
            };
            urlInp.addEventListener('blur', handleUrlPreview);
            urlInp.addEventListener('input', () => {
                if (urlInp.classList.contains('input-invalid') || isValidHttpUrl(urlInp.value.trim())) {
                    handleUrlPreview();
                }
            });
        }
    }

    function setupGalleryMultiUpload() {
        const triggerBtn = document.getElementById('btnAddGalleryRows');
        const container = document.getElementById('newGalleryRowsContainer');
        if (!triggerBtn || !container) return;

        function createGalleryRow() {
            const row = document.createElement('div');
            row.className = 'admin-gallery-item new-gallery-row';
            row.innerHTML = `
                <div class="admin-gallery-thumb" style="display:flex;align-items:center;justify-content:center;color:#94a3b8;">
                    <i class="fa-solid fa-image" style="font-size:2rem;"></i>
                </div>
                <div class="admin-gallery-body">
                    <input type="file" name="gallery_images[]" accept="image/jpeg,image/png,image/webp,image/gif" class="gallery-file-input" style="font-size:0.78rem;padding:0.4rem;">
                    <input type="url" name="gallery_image_urls[]" placeholder="Or paste Image URL / Google Drive link" class="gallery-url-input" style="font-size:0.78rem;padding:0.42rem 0.6rem;">
                    <select name="gallery_categories[]" style="font-size:0.8rem;padding:0.45rem 0.65rem;">
                        <option value="Group Photograph">Group Photograph</option>
                        <option value="Internship Activities">Internship Activities</option>
                        <option value="Training Session">Training Session</option>
                        <option value="Project Demonstration">Project Demonstration</option>
                        <option value="Closing Event">Closing Event</option>
                        <option value="Certificate Distribution">Certificate Distribution</option>
                        <option value="Other">Other</option>
                    </select>
                    <input type="text" name="gallery_captions[]" placeholder="Optional caption..." style="font-size:0.8rem;padding:0.45rem 0.65rem;">
                    <button type="button" class="btn-remove-media gallery-remove-queued-btn" style="width:100%;">
                        <i class="fa-solid fa-trash-can"></i> Remove Photo
                    </button>
                </div>
            `;

            const fileInp = row.querySelector('.gallery-file-input');
            const urlInp  = row.querySelector('.gallery-url-input');
            const thumb = row.querySelector('.admin-gallery-thumb');
            const removeBtn = row.querySelector('.gallery-remove-queued-btn');

            function updateGalleryThumbFromUrl() {
                if (fileInp.files && fileInp.files[0]) return;
                const val = (urlInp.value || '').trim();
                if (!val) {
                    clearFieldError(urlInp);
                    thumb.innerHTML = '<i class="fa-solid fa-image" style="font-size:2rem;"></i>';
                    return;
                }
                if (!isValidHttpUrl(val)) {
                    setFieldError(urlInp, 'Enter a valid http(s) Image / Drive link.');
                    return;
                }
                clearFieldError(urlInp);
                thumb.innerHTML = `<img src="${normalizePreviewUrl(val)}" alt="Preview">`;
            }

            if (urlInp) {
                urlInp.addEventListener('blur', updateGalleryThumbFromUrl);
                urlInp.addEventListener('input', () => {
                    if (urlInp.classList.contains('input-invalid') || isValidHttpUrl(urlInp.value.trim())) {
                        updateGalleryThumbFromUrl();
                    }
                });
            }

            fileInp.addEventListener('change', () => {
                const f = fileInp.files && fileInp.files[0];
                if (!f) {
                    updateGalleryThumbFromUrl();
                    return;
                }
                const ext = (f.name.split('.').pop() || '').toLowerCase();
                if (!['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext)) {
                    if (typeof showAdminToast === 'function') {
                        showAdminToast('error', 'Invalid Format', 'Allowed image formats: JPG, PNG, WEBP, GIF.');
                    }
                    fileInp.value = '';
                    return;
                }
                if (f.size > 8 * 1024 * 1024) {
                    if (typeof showAdminToast === 'function') {
                        showAdminToast('error', 'File Too Large', 'Gallery photo size must not exceed 8MB.');
                    }
                    fileInp.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = (e) => {
                    thumb.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                };
                reader.readAsDataURL(f);
            });

            removeBtn.addEventListener('click', () => {
                const fileName = (fileInp.files && fileInp.files[0]) ? fileInp.files[0].name : 'Queued Photo Slot';
                if (typeof window.rlabzConfirmDelete === 'function') {
                    window.rlabzConfirmDelete({
                        title: 'Remove Queued Photograph',
                        recordName: fileName,
                        message: 'Remove this queued photograph from the upload list?',
                        permanent: false,
                        warningNote: 'This photo has not been uploaded yet and will be discarded.',
                        onConfirm: function () {
                            row.remove();
                            if (typeof window.rlabzCloseConfirmDelete === 'function') window.rlabzCloseConfirmDelete();
                            else document.getElementById('rlabzConfirmDeleteModal')?.classList.remove('active');
                        }
                    });
                } else {
                    row.remove();
                }
            });

            container.appendChild(row);
        }

        triggerBtn.addEventListener('click', createGalleryRow);
    }

    // Global helper for deleting existing uploaded gallery photos in edit_internship.php
    window.confirmDeleteExistingGalleryPhoto = function (photoId, internshipId, captionLabel) {
        const card = document.getElementById('existing-gallery-item-' + photoId);
        const displayName = captionLabel || ('Gallery Photo #' + photoId);

        const execDelete = async () => {
            const fd = new FormData();
            fd.append('photo_id', photoId);
            fd.append('internship_id', internshipId);
            const res = await fetch('../api/delete_internship_photo.php', {
                method: 'POST',
                body: fd
            });
            const data = await res.json();
            if (typeof window.rlabzCloseConfirmDelete === 'function') window.rlabzCloseConfirmDelete();
            else document.getElementById('rlabzConfirmDeleteModal')?.classList.remove('active');

            if (data.success) {
                if (card) card.remove();
                if (typeof showAdminToast === 'function') {
                    showAdminToast('success', 'Photograph Deleted', data.message || 'Photograph deleted successfully.');
                }
            } else {
                if (typeof showAdminToast === 'function') {
                    showAdminToast('error', 'Delete Failed', data.message || 'Could not delete photograph.');
                }
            }
        };

        if (typeof window.rlabzConfirmDelete === 'function') {
            window.rlabzConfirmDelete({
                title: 'Delete Internship Photograph',
                recordName: displayName,
                message: 'Are you sure you want to delete this uploaded internship photograph?',
                permanent: true,
                onConfirm: execDelete
            });
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('addInternshipForm') || document.getElementById('editInternshipForm');
        if (!form) return;

        const isEdit = (form.id === 'editInternshipForm');

        // 1. Custom "Other" dropdowns
        setupCustomDropdown('category', 'categoryCustomWrap', 'category_custom');
        setupCustomDropdown('work_mode', 'workModeCustomWrap', 'work_mode_custom');
        setupCustomDropdown('stipend_type', 'stipendTypeCustomWrap', 'stipend_type_custom');

        // 2. Logo & Poster/Brochure upload + URL previews
        setupMediaDualPreview({
            fileInputId: 'company_logo',
            urlInputId: 'company_logo_url',
            previewWrapId: 'logoPreviewContainer',
            previewImgId: 'logoPreviewImg',
            maxMb: 5,
            labelName: 'logo',
            allowPdf: false
        });
        setupMediaDualPreview({
            fileInputId: 'poster',
            urlInputId: 'poster_url',
            previewWrapId: 'posterPreviewContainer',
            previewImgId: 'posterPreviewImg',
            pdfPreviewId: 'posterPdfPreview',
            pdfNameId: 'posterPdfName',
            maxMb: 10,
            labelName: 'brochure/poster',
            allowPdf: true
        });

        // 3. Multi-image Gallery builder
        setupGalleryMultiUpload();

        // 4. Scheduled Publishing toggle
        const statusSel = document.getElementById('status');
        const scheduleWrap = document.getElementById('schedulePublishWrap');
        const scheduleInput = document.getElementById('scheduled_at');
        const submitBtn = document.getElementById('submitBtn');

        function syncScheduleVisibility() {
            if (!statusSel || !scheduleWrap || !scheduleInput) return;
            const isSched = (statusSel.value === 'Scheduled');
            scheduleWrap.style.display = isSched ? 'block' : 'none';
            scheduleInput.required = isSched;
            if (!isSched) {
                clearFieldError(scheduleInput);
            }
            if (submitBtn && !isEdit) {
                if (isSched) {
                    submitBtn.innerHTML = '<i class="fa-solid fa-clock"></i> Schedule &amp; Save Opportunity';
                } else if (statusSel.value === 'Draft') {
                    submitBtn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save as Draft';
                } else if (statusSel.value === 'Closed') {
                    submitBtn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save as Closed';
                } else {
                    submitBtn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save &amp; Publish Opportunity';
                }
            }
        }

        if (statusSel) {
            statusSel.addEventListener('change', syncScheduleVisibility);
            syncScheduleVisibility();
        }

        // 5. Short description live counter
        const shortDesc = document.getElementById('short_description');
        const shortCounter = document.getElementById('shortDescCounter');
        if (shortDesc && shortCounter) {
            const updateCounter = () => {
                const len = shortDesc.value.length;
                shortCounter.textContent = `${len} / 300 characters`;
                shortCounter.style.color = len > 280 ? '#f59e0b' : '';
            };
            shortDesc.addEventListener('input', updateCounter);
            updateCounter();
        }

        // 6. Individual field validators
        const companyName = document.getElementById('company_name');
        const companyWebsite = document.getElementById('company_website');
        const companyLogoUrl = document.getElementById('company_logo_url');
        const posterUrl = document.getElementById('poster_url');
        const projectUrl = document.getElementById('project_url');
        const internshipTitle = document.getElementById('internship_title');
        const categorySel = document.getElementById('category');
        const categoryCustom = document.getElementById('category_custom');
        const workModeSel = document.getElementById('work_mode');
        const workModeCustom = document.getElementById('work_mode_custom');
        const stipendTypeSel = document.getElementById('stipend_type');
        const stipendTypeCustom = document.getElementById('stipend_type_custom');
        const fullDesc = document.getElementById('description');
        const openingsInp = document.getElementById('openings');
        const deadlineInp = document.getElementById('application_deadline');
        const appEmail = document.getElementById('application_email');
        const appUrl = document.getElementById('application_url');
        const contactPhone = document.getElementById('contact_phone');
        const contactWarnBox = document.getElementById('contactWarningNotice');

        function validateUrlField(field, label) {
            if (!field) return true;
            const val = field.value.trim();
            if (val && !isValidHttpUrl(val)) {
                return setFieldError(field, `Please enter a valid ${label} starting with http:// or https:// (e.g. https://example.com).`);
            }
            return clearFieldError(field);
        }

        function validateEmailField() {
            if (!appEmail) return true;
            const val = appEmail.value.trim();
            if (val && !isValidEmail(val)) {
                return setFieldError(appEmail, 'Please enter a valid email address (e.g. careers@company.com).');
            }
            return clearFieldError(appEmail);
        }

        function validatePhoneField() {
            if (!contactPhone) return true;
            const val = contactPhone.value.trim();
            if (val && !isValidPhone(val)) {
                return setFieldError(contactPhone, 'Please enter a valid phone number (7 to 15 digits, e.g. +91 98765 43210).');
            }
            return clearFieldError(contactPhone);
        }

        function validateOpeningsField() {
            if (!openingsInp) return true;
            const val = openingsInp.value.trim();
            if (val !== '' && (!/^\d+$/.test(val) || parseInt(val, 10) < 1)) {
                return setFieldError(openingsInp, 'Number of openings must be 1 or greater.');
            }
            return clearFieldError(openingsInp);
        }

        function validateDates() {
            let ok = true;
            const todayStr = new Date().toISOString().split('T')[0];

            if (deadlineInp) {
                const dlVal = deadlineInp.value.trim();
                if (!dlVal) {
                    ok = setFieldError(deadlineInp, 'Application Deadline is required.');
                } else if (!isEdit && dlVal < todayStr) {
                    ok = setFieldError(deadlineInp, 'Application Deadline cannot be in the past.');
                } else {
                    clearFieldError(deadlineInp);
                }
            }

            if (statusSel && statusSel.value === 'Scheduled' && scheduleInput) {
                const schedVal = scheduleInput.value.trim();
                if (!schedVal) {
                    ok = setFieldError(scheduleInput, 'Please choose a scheduled publish date and time.');
                } else {
                    const schedDate = new Date(schedVal);
                    if (isNaN(schedDate.getTime())) {
                        ok = setFieldError(scheduleInput, 'Please enter a valid scheduled date and time.');
                    } else if (schedDate.getTime() <= Date.now()) {
                        ok = setFieldError(scheduleInput, 'Scheduled publish date & time must be in the future.');
                    } else if (deadlineInp && deadlineInp.value) {
                        const dlEnd = new Date(deadlineInp.value + 'T23:59:59');
                        if (schedDate.getTime() > dlEnd.getTime()) {
                            ok = setFieldError(scheduleInput, 'Scheduled publish time cannot be after the Application Deadline.');
                        } else {
                            clearFieldError(scheduleInput);
                        }
                    } else {
                        clearFieldError(scheduleInput);
                    }
                }
            }
            return ok;
        }

        function updateContactWarning() {
            if (!contactWarnBox || !appEmail || !appUrl) return;
            const hasEmail = appEmail.value.trim() !== '' && isValidEmail(appEmail.value.trim());
            const hasUrl = appUrl.value.trim() !== '' && isValidHttpUrl(appUrl.value.trim());
            if (hasEmail || hasUrl) {
                contactWarnBox.style.borderColor = 'rgba(16, 185, 129, 0.35)';
                contactWarnBox.style.background = 'rgba(16, 185, 129, 0.08)';
                contactWarnBox.style.color = '#059669';
                contactWarnBox.innerHTML = '<i class="fa-solid fa-circle-check"></i> <strong>Verified:</strong> Valid application contact information provided.';
            } else {
                contactWarnBox.style.borderColor = 'rgba(249,68,13,0.25)';
                contactWarnBox.style.background = 'rgba(249,68,13,0.08)';
                contactWarnBox.style.color = '#c2410c';
                contactWarnBox.innerHTML = '<i class="fa-solid fa-circle-info"></i> <strong>Notice:</strong> At least one valid contact method (Email or Application URL) recommended.';
            }
        }

        // Attach live blur/input handlers
        [
            [companyWebsite, 'Company Website URL'],
            [appUrl, 'External Application URL'],
            [companyLogoUrl, 'Company Logo URL'],
            [posterUrl, 'Brochure / Poster URL'],
            [projectUrl, 'Project URL']
        ].forEach(([field, label]) => {
            if (!field) return;
            field.addEventListener('blur', () => {
                validateUrlField(field, label);
                updateContactWarning();
            });
            field.addEventListener('input', () => {
                if (field.classList.contains('input-invalid')) validateUrlField(field, label);
                updateContactWarning();
            });
        });

        if (appEmail) {
            appEmail.addEventListener('blur', () => { validateEmailField(); updateContactWarning(); });
            appEmail.addEventListener('input', () => {
                if (appEmail.classList.contains('input-invalid')) validateEmailField();
                updateContactWarning();
            });
        }
        if (contactPhone) {
            contactPhone.addEventListener('blur', validatePhoneField);
            contactPhone.addEventListener('input', () => {
                if (contactPhone.classList.contains('input-invalid')) validatePhoneField();
            });
        }
        if (openingsInp) {
            openingsInp.addEventListener('blur', validateOpeningsField);
            openingsInp.addEventListener('input', validateOpeningsField);
        }
        if (deadlineInp) {
            deadlineInp.addEventListener('change', validateDates);
        }
        if (scheduleInput) {
            scheduleInput.addEventListener('change', validateDates);
        }

        [
            [companyName, 'Company Name is required.'],
            [internshipTitle, 'Internship Title is required.'],
            [shortDesc, 'Short Description is required.'],
            [fullDesc, 'Full Description is required.']
        ].forEach(([f, msg]) => {
            if (!f) return;
            f.addEventListener('blur', () => {
                if (!f.value.trim()) setFieldError(f, msg);
                else clearFieldError(f);
            });
            f.addEventListener('input', () => {
                if (f.value.trim()) clearFieldError(f);
            });
        });

        updateContactWarning();

        // 7. Full validation on Submit
        form.setAttribute('novalidate', 'novalidate');
        form.addEventListener('submit', (e) => {
            let firstInvalid = null;
            const markFirst = (ok, el) => {
                if (!ok && !firstInvalid) firstInvalid = el;
                return ok;
            };

            let allValid = true;

            if (companyName && !companyName.value.trim()) {
                allValid = markFirst(setFieldError(companyName, 'Company Name is required.'), companyName) && allValid;
            }
            allValid = markFirst(validateUrlField(companyLogoUrl, 'Company Logo URL'), companyLogoUrl) && allValid;
            allValid = markFirst(validateUrlField(companyWebsite, 'Company Website URL'), companyWebsite) && allValid;

            if (internshipTitle && !internshipTitle.value.trim()) {
                allValid = markFirst(setFieldError(internshipTitle, 'Internship Title is required.'), internshipTitle) && allValid;
            }
            if (categorySel && !categorySel.value) {
                allValid = markFirst(setFieldError(categorySel, 'Please select a Category / Domain.'), categorySel) && allValid;
            }
            if (categorySel && categorySel.value === 'Other' && categoryCustom && !categoryCustom.value.trim()) {
                allValid = markFirst(setFieldError(categoryCustom, 'Please enter a custom Category / Domain.'), categoryCustom) && allValid;
            }
            if (shortDesc && !shortDesc.value.trim()) {
                allValid = markFirst(setFieldError(shortDesc, 'Short Description is required.'), shortDesc) && allValid;
            }
            if (fullDesc && !fullDesc.value.trim()) {
                allValid = markFirst(setFieldError(fullDesc, 'Full Description is required.'), fullDesc) && allValid;
            }
            if (workModeSel && workModeSel.value === 'Other' && workModeCustom && !workModeCustom.value.trim()) {
                allValid = markFirst(setFieldError(workModeCustom, 'Please specify the Work Mode.'), workModeCustom) && allValid;
            }
            if (stipendTypeSel && stipendTypeSel.value === 'Other' && stipendTypeCustom && !stipendTypeCustom.value.trim()) {
                allValid = markFirst(setFieldError(stipendTypeCustom, 'Please specify the Stipend Type.'), stipendTypeCustom) && allValid;
            }

            allValid = markFirst(validateOpeningsField(), openingsInp) && allValid;
            if (!validateDates()) {
                allValid = false;
                if (!firstInvalid) {
                    firstInvalid = (deadlineInp && deadlineInp.classList.contains('input-invalid')) ? deadlineInp : scheduleInput;
                }
            }

            allValid = markFirst(validateEmailField(), appEmail) && allValid;
            allValid = markFirst(validateUrlField(appUrl, 'External Application URL'), appUrl) && allValid;
            allValid = markFirst(validatePhoneField(), contactPhone) && allValid;
            allValid = markFirst(validateUrlField(posterUrl, 'Brochure / Poster URL'), posterUrl) && allValid;
            allValid = markFirst(validateUrlField(projectUrl, 'Project URL'), projectUrl) && allValid;
            document.querySelectorAll('.gallery-url-input').forEach((gUrlInp) => {
                allValid = markFirst(validateUrlField(gUrlInp, 'Gallery Image URL'), gUrlInp) && allValid;
            });

            if (!allValid) {
                e.preventDefault();
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstInvalid.focus({ preventScroll: true });
                }
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Please Check Your Inputs',
                        text: 'Some fields contain invalid links, emails, dates, or missing required information. Highlighted fields need attention.',
                        confirmButtonColor: '#0b5394',
                        background: document.body.classList.contains('dark-mode') ? '#1e293b' : '#ffffff',
                        color: document.body.classList.contains('dark-mode') ? '#f8fafc' : '#1e293b'
                    });
                }
            }
        });

        // 7. Confirm removal checkboxes for existing logo & brochure/poster
        [
            { id: 'remove_logo_cb', title: 'Remove Company Logo', name: 'Current Company Logo' },
            { id: 'remove_poster_cb', title: 'Remove Brochure / Poster', name: 'Current Official Brochure / Poster' }
        ].forEach((cfg) => {
            const cb = document.getElementById(cfg.id);
            if (!cb) return;
            cb.addEventListener('change', () => {
                if (!cb.checked || typeof window.rlabzConfirmDelete !== 'function') return;
                // Temporarily revert until confirmed
                cb.checked = false;
                window.rlabzConfirmDelete({
                    title: cfg.title,
                    recordName: cfg.name,
                    message: 'Are you sure you want to mark this media file for deletion when saving?',
                    permanent: true,
                    warningNote: 'The existing file will be permanently removed once you click Update Internship Opportunity.',
                    confirmLabel: 'Confirm Remove',
                    onConfirm: function () {
                        cb.checked = true;
                        if (typeof window.rlabzCloseConfirmDelete === 'function') window.rlabzCloseConfirmDelete();
                        else document.getElementById('rlabzConfirmDeleteModal')?.classList.remove('active');
                    }
                });
            });
        });
    });
})();
