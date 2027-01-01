<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}
require_once '../api/db.php';

$pageTitle = "RLabZ Intro & Branches";
require_once '../includes/layout_header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>RLabZ Introduction &amp; Branches</h1>
        <p>Manage the RLabZ introduction (<code>site_overview</code>) and the three branch cards (<code>rlabz_branches</code>: Development, Design, Training).</p>
    </div>
    <div class="page-header-actions">
        <a href="../../index.html#aboutUsSection" target="_blank" class="btn-header"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Live Section</a>
    </div>
</div>

<!-- Section A: RLabZ Introduction -->
<div class="card" style="margin-bottom: 1.75rem;">
    <h2 style="margin-top: 0;"><i class="fa-solid fa-landmark"></i> A. RLabZ Introduction &amp; Establishment</h2>
    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem;">
        Update the heading, establishment details, background story, and structure introduction shown in the RLabZ Introduction section on the homepage.
    </p>
    <form id="introForm">
        <div class="form-row">
            <div class="form-group">
                <label for="intro_year">Establishment Year</label>
                <input type="text" id="intro_year" name="establishment_year" maxlength="32" placeholder="e.g. 2013">
            </div>
            <div class="form-group">
                <label for="intro_milestone">Establishment / Background Label</label>
                <input type="text" id="intro_milestone" name="milestone_label" maxlength="160" placeholder="e.g. Active Since July 2013 — Rajagiri Centre for Incubation">
            </div>
        </div>

        <div class="form-group">
            <label for="intro_heading">Introduction Heading <span class="required">*</span></label>
            <input type="text" id="intro_heading" name="headline" maxlength="255" required placeholder="e.g. From a Campus Live-Lab to Rajagiri's Software & Innovation Hub">
        </div>

        <div class="form-group">
            <label for="intro_summary">Introductory Summary <span class="required">*</span></label>
            <textarea id="intro_summary" name="intro_summary" rows="3" required placeholder="Brief introduction to RLabZ and its purpose..."></textarea>
        </div>

        <div class="form-group">
            <label for="intro_history">Establishment &amp; Origin Story <span class="required">*</span></label>
            <textarea id="intro_history" name="history_content" rows="3" required placeholder="When RLabZ started and how it was established..."></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="intro_evolution">Growth &amp; Innovation Ecosystem</label>
                <textarea id="intro_evolution" name="evolution_content" rows="3" placeholder="How RLabZ evolved into its multidisciplinary structure..."></textarea>
            </div>
            <div class="form-group">
                <label for="intro_role">Role at Rajagiri Today</label>
                <textarea id="intro_role" name="rajagiri_role" rows="3" placeholder="Campus & institutional software solutions delivered today..."></textarea>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="intro_pillars_heading">Branches Subheading</label>
                <input type="text" id="intro_pillars_heading" name="pillars_heading" maxlength="160" placeholder="e.g. Three Pillars of RLabZ">
            </div>
            <div class="form-group">
                <label for="intro_pillars_intro">Branches Short Intro</label>
                <input type="text" id="intro_pillars_intro" name="pillars_intro" maxlength="500" placeholder="Summary introducing Development, Design, and Training...">
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end; margin-top: 0.75rem;">
            <button type="submit" class="btn-submit" id="btnSaveIntro">
                <i class="fa-solid fa-floppy-disk"></i> Save Introduction
            </button>
        </div>
    </form>
</div>

<!-- Section B: Branches & Phases (4+ Phases Supported) -->
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.25rem;">
        <div>
            <h2 style="margin: 0; border: none; padding: 0;">
                <i class="fa-solid fa-code-branch"></i> B. RLabZ Phases &amp; Branches
            </h2>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0.35rem 0 0;">
                Manage the showcase cards (Origin, Development, Design, Training, and any extra phases). Images are optional.
            </p>
        </div>
        <button type="button" class="btn-header primary" id="btnToggleAddBranch">
            <i class="fa-solid fa-plus"></i> Add Phase / Branch
        </button>
    </div>

    <form id="addBranchForm" enctype="multipart/form-data" style="display: none; border: 1px dashed var(--primary); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.5rem; background: var(--bg-body);">
        <h3 style="margin: 0 0 1rem; font-size: 1rem;"><i class="fa-solid fa-plus-circle"></i> New Phase / Branch Card</h3>
        <div class="form-row">
            <div class="form-group">
                <label for="new_branch_title">Phase / Branch Title <span class="required">*</span></label>
                <input type="text" id="new_branch_title" name="title" maxlength="100" required placeholder="e.g. Research &amp; Consultancy">
            </div>
            <div class="form-group">
                <label for="new_branch_order">Display Order</label>
                <input type="number" id="new_branch_order" name="display_order" value="4" min="0" step="1">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="new_branch_tagline">Tagline / Subtitle</label>
                <input type="text" id="new_branch_tagline" name="tagline" maxlength="180" placeholder="e.g. Applied Solutions &amp; Client Partnerships">
            </div>
            <div class="form-group">
                <label for="new_branch_highlights">Focus Tags (Comma-separated)</label>
                <input type="text" id="new_branch_highlights" name="highlights" maxlength="500" placeholder="e.g. Campus Apps, Analytics, Industry Projects">
            </div>
        </div>
        <div class="form-group">
            <label for="new_branch_desc">Description <span class="required">*</span></label>
            <textarea id="new_branch_desc" name="description" rows="3" required placeholder="Describe what this phase or branch covers..."></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="new_branch_images">Upload Images (Optional &mdash; Multiple Allowed)</label>
                <input type="file" id="new_branch_images" name="branch_images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif">
                <span class="form-help">Select 1, 2, or more images (JPG, PNG, WEBP, GIF, max 8MB each).</span>
            </div>
            <div class="form-group">
                <label for="new_branch_urls">Or Image URLs / Google Drive Links (One per line)</label>
                <textarea id="new_branch_urls" name="image_urls" rows="2" placeholder="https://example.com/photo1.jpg&#10;https://example.com/photo2.jpg"></textarea>
            </div>
        </div>
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-top: 0.5rem;">
            <label class="visibility-toggle-card" style="margin: 0; padding: 0.45rem 0.85rem; width: auto;">
                <div class="visibility-toggle-text"><strong style="font-size: 0.85rem;">Active on Homepage</strong></div>
                <span class="admin-switch">
                    <input type="checkbox" name="is_active" value="1" checked>
                    <span class="admin-switch-slider"></span>
                </span>
            </label>
            <div style="display: flex; gap: 0.65rem;">
                <button type="button" class="btn-header" id="btnCancelAddBranch">Cancel</button>
                <button type="submit" class="btn-submit" id="btnAddBranchSubmit"><i class="fa-solid fa-check"></i> Add Phase</button>
            </div>
        </div>
    </form>

    <div id="branchesLoading" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
        <i class="fa-solid fa-circle-notch fa-spin fa-2x"></i>
        <p style="margin-top: 0.75rem;">Loading RLabZ branches...</p>
    </div>

    <div id="branchesList" style="display: none; grid-template-columns: 1fr; gap: 1.5rem;"></div>
</div>

<script>
const OB_API = '../api/overview_branches.php';

function escHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

function normalizeUrlPreview(raw) {
    const url = (raw || '').trim();
    const match = url.match(/drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:[^#]*&)?id=)([a-zA-Z0-9_-]+)/i);
    if (match && match[1]) {
        return `https://lh3.googleusercontent.com/d/${match[1]}`;
    }
    return url;
}

async function loadIntroAndBranches() {
    try {
        const res = await fetch(`${OB_API}?action=admin_get`);
        const data = await res.json();
        if (!data.success) {
            throw new Error(data.message || 'Failed to load data.');
        }

        if (data.introduction) {
            document.getElementById('intro_year').value = data.introduction.establishment_year || '';
            document.getElementById('intro_milestone').value = data.introduction.milestone_label || '';
            document.getElementById('intro_heading').value = data.introduction.headline || '';
            document.getElementById('intro_summary').value = data.introduction.intro_summary || '';
            document.getElementById('intro_history').value = data.introduction.history_content || '';
            document.getElementById('intro_evolution').value = data.introduction.evolution_content || '';
            document.getElementById('intro_role').value = data.introduction.rajagiri_role || '';
            document.getElementById('intro_pillars_heading').value = data.introduction.pillars_heading || '';
            document.getElementById('intro_pillars_intro').value = data.introduction.pillars_intro || '';
        }

        renderBranches(data.branches || []);
    } catch (err) {
        document.getElementById('branchesLoading').innerHTML = `<div class="alert alert-error">${escHtml(err.message)}</div>`;
    }
}

function renderBranches(branches) {
    const loading = document.getElementById('branchesLoading');
    const list = document.getElementById('branchesList');
    loading.style.display = 'none';
    list.style.display = 'grid';

    if (!branches.length) {
        list.innerHTML = `<p style="color: var(--text-muted); text-align: center; padding: 1.5rem;">No branches found in database.</p>`;
        return;
    }

    list.innerHTML = branches.map((b) => {
        const activeChecked = Number(b.is_active) === 1 ? 'checked' : '';
        const imgs = Array.isArray(b.images) ? b.images : [];
        const thumbsHtml = imgs.map((im, idx) => `
            <div class="branch-img-tile" style="position: relative; border: 1px solid var(--border); border-radius: 10px; overflow: hidden; width: 150px; background: var(--bg-elevated, #ffffff);">
                <img src="${escHtml(im.preview_url)}" alt="${escHtml(b.title)} photo ${idx + 1}" style="width: 100%; height: 96px; object-fit: cover; display: block;">
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.3rem 0.5rem; font-size: 0.74rem; color: var(--text-muted);">
                    <span>Photo ${idx + 1}</span>
                    <button type="button" class="btn-delete btn-remove-single-img" data-image-id="${im.id}" data-branch-id="${b.id}" data-name="${escHtml(b.title)} (Photo ${idx + 1})" style="padding: 0.18rem 0.45rem; font-size: 0.72rem;" title="Remove this image">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
            </div>
        `).join('');

        return `
            <form class="branch-admin-card" data-branch-id="${b.id}" enctype="multipart/form-data" style="border: 1px solid var(--border); border-radius: 12px; padding: 1.35rem; background: var(--bg-body);">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; border-bottom: 1px solid var(--border); padding-bottom: 0.9rem; margin-bottom: 1.15rem;">
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <span style="width: 34px; height: 34px; border-radius: 9px; background: rgba(39, 163, 255, 0.14); color: var(--primary); display: inline-flex; align-items: center; justify-content: center; font-weight: 700;">#${escHtml(String(b.display_order))}</span>
                        <div>
                            <h3 style="margin: 0; font-size: 1.1rem;">${escHtml(b.title)}</h3>
                            <span style="font-size: 0.76rem; color: var(--text-muted);">Key: ${escHtml(b.branch_key)} &bull; ${imgs.length} image(s)</span>
                        </div>
                    </div>
                    <label class="visibility-toggle-card" style="margin: 0; padding: 0.45rem 0.85rem; width: auto; min-width: 220px;">
                        <div class="visibility-toggle-text">
                            <strong style="font-size: 0.85rem;">Active on Homepage</strong>
                        </div>
                        <span class="admin-switch">
                            <input type="checkbox" name="is_active" value="1" ${activeChecked}>
                            <span class="admin-switch-slider"></span>
                        </span>
                    </label>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Branch Title <span class="required">*</span></label>
                        <input type="text" name="title" value="${escHtml(b.title)}" maxlength="100" required>
                    </div>
                    <div class="form-group">
                        <label>Display Order</label>
                        <input type="number" name="display_order" value="${Number(b.display_order)}" min="0" step="1">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Tagline (Subtitle)</label>
                        <input type="text" name="tagline" value="${escHtml(b.tagline)}" maxlength="180" placeholder="e.g. Web, Mobile & Enterprise Systems">
                    </div>
                    <div class="form-group">
                        <label>Focus Tags (Comma-separated)</label>
                        <input type="text" name="highlights" value="${escHtml(b.highlights)}" maxlength="500" placeholder="e.g. Web Applications, Mobile Apps, Cloud Integration">
                    </div>
                </div>

                <div class="form-group">
                    <label>Branch Description <span class="required">*</span></label>
                    <textarea name="description" rows="3" required>${escHtml(b.description)}</textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Add / Upload Images (Optional &mdash; Multiple Allowed)</label>
                        <input type="file" name="branch_images[]" class="branch-file-input" multiple accept="image/jpeg,image/png,image/webp,image/gif">
                        <span class="form-help">Optional. Select 1, 2, or more files (JPG, PNG, WEBP, GIF up to 8MB each).</span>
                    </div>
                    <div class="form-group">
                        <label>Add Image URLs / Google Drive Links (One per line)</label>
                        <textarea name="image_urls" class="branch-url-input" rows="2" placeholder="https://example.com/photo1.jpg&#10;https://example.com/photo2.jpg"></textarea>
                    </div>
                </div>

                <div class="branch-pending-preview" style="display: none; gap: 0.65rem; flex-wrap: wrap; margin-bottom: 0.85rem;"></div>

                <div style="display: ${imgs.length ? 'block' : 'none'}; margin-bottom: 1rem;">
                    <span style="display: block; font-size: 0.78rem; color: var(--text-muted); margin-bottom: 0.45rem;">Saved Branch Images (${imgs.length})</span>
                    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">${thumbsHtml}</div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; margin-top: 0.5rem; flex-wrap: wrap;">
                    <div>
                        ${!['development', 'design', 'training'].includes(b.branch_key) ? `
                            <button type="button" class="btn-delete btn-delete-branch" data-id="${b.id}" data-name="${escHtml(b.title)}" style="padding: 0.55rem 1rem; font-size: 0.85rem;">
                                <i class="fa-solid fa-trash-can"></i> Delete Phase
                            </button>
                        ` : ''}
                    </div>
                    <button type="submit" class="btn-submit btn-save-branch" style="padding: 0.62rem 1.25rem; font-size: 0.9rem;">
                        <i class="fa-solid fa-check"></i> Save ${escHtml(b.title)}
                    </button>
                </div>
            </form>
        `;
    }).join('');

    bindBranchEvents();
}

function bindBranchEvents() {
    document.querySelectorAll('.branch-admin-card').forEach((form) => {
        const fileInput = form.querySelector('.branch-file-input');
        const urlInput = form.querySelector('.branch-url-input');
        const pendingWrap = form.querySelector('.branch-pending-preview');

        function renderPendingPreviews() {
            const previews = [];
            if (fileInput && fileInput.files) {
                Array.from(fileInput.files).forEach((f) => {
                    previews.push({ type: 'file', file: f });
                });
            }
            if (urlInput && urlInput.value.trim()) {
                urlInput.value.split(/[\r\n,]+/).forEach((u) => {
                    const norm = normalizeUrlPreview(u);
                    if (/^https?:\/\//i.test(norm)) {
                        previews.push({ type: 'url', src: norm });
                    }
                });
            }
            if (!previews.length) {
                pendingWrap.style.display = 'none';
                pendingWrap.innerHTML = '';
                return;
            }
            pendingWrap.style.display = 'flex';
            pendingWrap.innerHTML = '';
            previews.forEach((p) => {
                const img = document.createElement('img');
                img.style.cssText = 'height: 76px; width: 115px; object-fit: cover; border-radius: 8px; border: 1px dashed var(--primary);';
                if (p.type === 'file') {
                    const r = new FileReader();
                    r.onload = (ev) => { img.src = ev.target.result; };
                    r.readAsDataURL(p.file);
                } else {
                    img.src = p.src;
                }
                pendingWrap.appendChild(img);
            });
        }

        fileInput?.addEventListener('change', renderPendingPreviews);
        urlInput?.addEventListener('input', renderPendingPreviews);

        form.querySelectorAll('.btn-remove-single-img').forEach((removeBtn) => {
            removeBtn.addEventListener('click', () => {
                const imageId = removeBtn.getAttribute('data-image-id');
                const branchId = removeBtn.getAttribute('data-branch-id');
                const label = removeBtn.getAttribute('data-name') || 'this image';

                window.rlabzConfirmDelete({
                    title: 'Remove Branch Image',
                    message: `Remove "${label}"? Other images and branch details will remain intact.`,
                    confirmText: 'Confirm Delete',
                    onConfirm: async () => {
                        const fd = new FormData();
                        fd.append('action', 'remove_branch_image');
                        if (imageId && Number(imageId) > 0) {
                            fd.append('image_id', imageId);
                        } else {
                            fd.append('id', branchId);
                        }
                        const res = await fetch(OB_API, { method: 'POST', body: fd });
                        const data = await res.json();
                        if (!data.success) {
                            throw new Error(data.message || 'Could not remove image.');
                        }
                        if (typeof window.rlabzCloseConfirmDelete === 'function') window.rlabzCloseConfirmDelete();
                        showAdminToast('success', 'Image Removed', data.message);
                        await loadIntroAndBranches();
                    }
                });
            });
        });

        const deleteBranchBtn = form.querySelector('.btn-delete-branch');
        deleteBranchBtn?.addEventListener('click', () => {
            const branchId = deleteBranchBtn.getAttribute('data-id');
            const branchName = deleteBranchBtn.getAttribute('data-name') || 'this phase';

            window.rlabzConfirmDelete({
                title: 'Confirm Deletion',
                message: `Delete "${branchName}" permanently from the RLabZ showcase? This action cannot be undone.`,
                confirmText: 'Confirm Delete',
                onConfirm: async () => {
                    const fd = new FormData();
                    fd.append('action', 'delete_branch');
                    fd.append('id', branchId);
                    const res = await fetch(OB_API, { method: 'POST', body: fd });
                    const data = await res.json();
                    if (!data.success) {
                        throw new Error(data.message || 'Could not delete phase.');
                    }
                    if (typeof window.rlabzCloseConfirmDelete === 'function') window.rlabzCloseConfirmDelete();
                    showAdminToast('success', 'Deleted', data.message);
                    await loadIntroAndBranches();
                }
            });
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = form.querySelector('.btn-save-branch');
            const orig = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

            try {
                const fd = new FormData(form);
                fd.append('action', 'save_branch');
                fd.append('id', form.getAttribute('data-branch-id'));
                if (!form.querySelector('input[name="is_active"]').checked) {
                    fd.set('is_active', '0');
                }
                const res = await fetch(OB_API, { method: 'POST', body: fd });
                const data = await res.json();
                if (!data.success) {
                    showAdminToast('error', 'Save Failed', data.message || 'Error saving branch.');
                    return;
                }
                showAdminToast('success', 'Branch Saved', data.message);
                await loadIntroAndBranches();
            } catch (err) {
                showAdminToast('error', 'Network Error', 'Network error saving branch.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = orig;
            }
        });
    });
}

document.getElementById('introForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const btn = document.getElementById('btnSaveIntro');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

    try {
        const fd = new FormData(this);
        fd.append('action', 'save_intro');
        const res = await fetch(OB_API, { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.success) {
            showAdminToast('error', 'Update Failed', data.message || 'Error updating introduction.');
            return;
        }
        showAdminToast('success', 'Introduction Updated', data.message);
    } catch (err) {
        showAdminToast('error', 'Network Error', 'Network error saving introduction.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = orig;
    }
});

document.getElementById('btnToggleAddBranch').addEventListener('click', () => {
    const f = document.getElementById('addBranchForm');
    f.style.display = f.style.display === 'none' ? 'block' : 'none';
});
document.getElementById('btnCancelAddBranch').addEventListener('click', () => {
    const f = document.getElementById('addBranchForm');
    f.reset();
    f.style.display = 'none';
});
document.getElementById('addBranchForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const btn = document.getElementById('btnAddBranchSubmit');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Adding...';
    try {
        const fd = new FormData(this);
        fd.append('action', 'add_branch');
        if (!this.querySelector('input[name="is_active"]').checked) fd.set('is_active', '0');
        const res = await fetch(OB_API, { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.success) {
            showAdminToast('error', 'Add Failed', data.message || 'Failed to add phase.');
            return;
        }
        showAdminToast('success', 'Phase Added', data.message);
        this.reset();
        this.style.display = 'none';
        await loadIntroAndBranches();
    } catch (err) {
        showAdminToast('error', 'Network Error', 'Network error adding phase.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = orig;
    }
});

loadIntroAndBranches();
</script>

<?php require_once '../includes/layout_footer.php'; ?>
