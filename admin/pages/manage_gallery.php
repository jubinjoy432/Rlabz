<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}
require_once '../api/db.php';

$pageTitle = "Website Gallery";
require_once '../includes/layout_header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Website Gallery</h1>
        <p>Manage photos featured in the "Life at RLabZ" scrolling gallery above the Contact section.</p>
    </div>
    <div class="page-header-actions">
        <a href="../../index.html#rlabzGallerySection" target="_blank" class="btn-header"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Live Gallery</a>
    </div>
</div>

<!-- Add New Gallery Image -->
<div class="card" style="margin-bottom: 1.75rem;">
    <h2 style="margin-top: 0;"><i class="fa-solid fa-plus-circle"></i> Add Gallery Photograph</h2>
    <form id="addGalleryForm" enctype="multipart/form-data">
        <div class="form-row">
            <div class="form-group">
                <label for="add_gallery_image">Upload Image File (Optional if URL provided)</label>
                <input type="file" id="add_gallery_image" name="gallery_image" accept="image/jpeg,image/png,image/webp,image/gif">
                <span class="form-help">Max 8MB (JPG, PNG, WEBP, GIF). Saved safely under uploads/gallery/.</span>
            </div>
            <div class="form-group">
                <label for="add_image_url">Or Paste Image URL / Google Drive Link</label>
                <input type="url" id="add_image_url" name="image_url" placeholder="https://example.com/photo.jpg or Google Drive share link">
                <span class="form-help">External URLs are never deleted from their host when removed from RLabZ.</span>
            </div>
        </div>

        <div id="addPreviewWrap" style="display: none; margin-bottom: 1rem;">
            <label style="font-size: 0.78rem; color: var(--text-muted); display: block; margin-bottom: 0.4rem;">Selected Image Preview</label>
            <img id="addPreviewImg" src="" alt="Preview" style="max-height: 160px; max-width: 280px; object-fit: cover; border-radius: 10px; border: 1px solid var(--border);">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="add_title">Title / Event Name (Optional)</label>
                <input type="text" id="add_title" name="title" maxlength="255" placeholder="e.g. Innovation Hackathon 2026">
            </div>
            <div class="form-group">
                <label for="add_display_order">Display Order</label>
                <input type="number" id="add_display_order" name="display_order" value="0" min="0" step="1">
                <span class="form-help">Lower order numbers show first. Keep 0 so newest added photos appear first automatically.</span>
            </div>
        </div>

        <div class="form-group">
            <label for="add_caption">Short Caption (Optional)</label>
            <input type="text" id="add_caption" name="caption" maxlength="500" placeholder="Brief description shown when hovering or viewing full-size...">
        </div>

        <div class="form-row" style="align-items: center; margin-top: 0.5rem;">
            <label class="visibility-toggle-card" for="add_is_visible">
                <div class="visibility-toggle-text">
                    <strong>Visible on Public Website</strong>
                    <span>Show this photo in the scrolling gallery above the Contact section.</span>
                </div>
                <span class="admin-switch">
                    <input type="checkbox" id="add_is_visible" name="is_visible" value="1" checked>
                    <span class="admin-switch-slider"></span>
                </span>
            </label>

            <div style="display: flex; justify-content: flex-end; align-items: center;">
                <button type="submit" class="btn-submit" id="btnAddSubmit">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Add to Website Gallery
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Existing Gallery Items -->
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
        <h2 style="margin: 0; border: none; padding: 0;">
            <i class="fa-solid fa-images"></i> Gallery Images (<span id="galleryTotalBadge">0</span>)
        </h2>
        <div class="projects-filter-bar" style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center; background: transparent; border: none; padding: 0; margin: 0;">
            <div class="search-bar" style="margin: 0; min-width: 210px;">
                <i class="fa-solid fa-search"></i>
                <input type="text" id="gallerySearchInput" placeholder="Search title, caption, URL...">
            </div>
            <select id="galleryVisibilityFilter" style="padding: 0.48rem 0.85rem; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg-elevated, #ffffff); color: var(--text-primary); font-size: 0.84rem;">
                <option value="">All Statuses</option>
                <option value="1">Visible Only</option>
                <option value="0">Hidden Only</option>
            </select>
        </div>
    </div>

    <div id="galleryDisplayHint" style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 1rem;"></div>

    <div id="adminGalleryContainer" class="admin-gallery-grid">
        <div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: var(--text-muted);">
            <i class="fa-solid fa-spinner fa-spin"></i> Loading gallery images...
        </div>
    </div>
</div>

<!-- Edit Gallery Image Modal -->
<div id="editGalleryModal" class="rlabz-confirm-backdrop" role="dialog" aria-modal="true" aria-labelledby="editGalleryModalTitle">
    <div class="rlabz-confirm-dialog" style="max-width: 540px; width: 100%;">
        <div class="rlabz-confirm-header" style="justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div class="rlabz-confirm-icon" style="background: rgba(11, 114, 206, 0.12); color: #0b72ce;">
                    <i class="fa-solid fa-pen-to-square"></i>
                </div>
                <h3 class="rlabz-confirm-title" id="editGalleryModalTitle">Edit Gallery Image</h3>
            </div>
            <button type="button" id="closeEditModalBtn" style="background: none; border: none; font-size: 1.2rem; color: var(--text-muted); cursor: pointer;" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="editGalleryForm" enctype="multipart/form-data">
            <input type="hidden" id="edit_id" name="id">
            <div class="rlabz-confirm-body" style="display: flex; flex-direction: column; gap: 0.9rem; max-height: 70vh; overflow-y: auto;">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <img id="editPreviewImg" src="" alt="Current" style="width: 84px; height: 64px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border); flex-shrink: 0;">
                    <div style="font-size: 0.78rem; color: var(--text-muted); overflow: hidden; text-overflow: ellipsis;">
                        <div style="font-weight: 600; color: var(--text-primary); margin-bottom: 0.2rem;">Current Image Source</div>
                        <span id="editCurrentSourceText" style="word-break: break-all;"></span>
                    </div>
                </div>

                <div class="form-group" style="margin: 0;">
                    <label for="edit_gallery_image">Replace with New File (Optional)</label>
                    <input type="file" id="edit_gallery_image" name="gallery_image" accept="image/jpeg,image/png,image/webp,image/gif">
                </div>

                <div class="form-group" style="margin: 0;">
                    <label for="edit_image_url">Or Update / Paste Image URL or Drive Link</label>
                    <input type="url" id="edit_image_url" name="image_url" placeholder="https://...">
                </div>

                <div class="form-row" style="gap: 0.85rem;">
                    <div class="form-group" style="margin: 0;">
                        <label for="edit_title">Title / Event Name</label>
                        <input type="text" id="edit_title" name="title" maxlength="255">
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <label for="edit_display_order">Display Order</label>
                        <input type="number" id="edit_display_order" name="display_order" min="0" step="1">
                    </div>
                </div>

                <div class="form-group" style="margin: 0;">
                    <label for="edit_caption">Caption</label>
                    <input type="text" id="edit_caption" name="caption" maxlength="500">
                </div>

                <label class="visibility-toggle-card" for="edit_is_visible" style="padding: 0.75rem 1rem;">
                    <div class="visibility-toggle-text">
                        <strong>Visible on Website</strong>
                        <span>Toggle public visibility on the homepage gallery.</span>
                    </div>
                    <span class="admin-switch">
                        <input type="checkbox" id="edit_is_visible" name="is_visible" value="1">
                        <span class="admin-switch-slider"></span>
                    </span>
                </label>
            </div>
            <div class="rlabz-confirm-footer">
                <button type="button" class="rlabz-confirm-btn-cancel" id="cancelEditModalBtn">Cancel</button>
                <button type="submit" class="btn-submit" id="btnEditSave" style="padding: 0.6rem 1.25rem; font-size: 0.86rem;">
                    <i class="fa-solid fa-floppy-disk"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const API_URL = '../api/gallery.php';
    const addForm = document.getElementById('addGalleryForm');
    const addFileInp = document.getElementById('add_gallery_image');
    const addUrlInp = document.getElementById('add_image_url');
    const addPreviewWrap = document.getElementById('addPreviewWrap');
    const addPreviewImg = document.getElementById('addPreviewImg');
    const container = document.getElementById('adminGalleryContainer');
    const totalBadge = document.getElementById('galleryTotalBadge');
    const displayHint = document.getElementById('galleryDisplayHint');
    const searchInput = document.getElementById('gallerySearchInput');
    const visFilter = document.getElementById('galleryVisibilityFilter');

    const editModal = document.getElementById('editGalleryModal');
    const editForm = document.getElementById('editGalleryForm');
    const closeEditBtn = document.getElementById('closeEditModalBtn');
    const cancelEditBtn = document.getElementById('cancelEditModalBtn');

    let allGalleryItems = [];

    function normalizePreviewUrl(url) {
        const u = (url || '').trim();
        const m = u.match(/drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?id=)([a-zA-Z0-9_-]+)/i);
        return m ? 'https://lh3.googleusercontent.com/d/' + m[1] : u;
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function updateAddPreview() {
        if (addFileInp.files && addFileInp.files[0]) {
            const reader = new FileReader();
            reader.onload = (e) => {
                addPreviewImg.src = e.target.result;
                addPreviewWrap.style.display = 'block';
            };
            reader.readAsDataURL(addFileInp.files[0]);
            return;
        }
        const url = (addUrlInp.value || '').trim();
        if (/^https?:\/\/.+/i.test(url)) {
            addPreviewImg.src = normalizePreviewUrl(url);
            addPreviewWrap.style.display = 'block';
        } else {
            addPreviewWrap.style.display = 'none';
        }
    }

    addFileInp.addEventListener('change', updateAddPreview);
    addUrlInp.addEventListener('input', updateAddPreview);

    async function loadGallery() {
        try {
            const res = await fetch(API_URL + '?action=admin_list');
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Failed to load gallery');
            allGalleryItems = data.images || [];
            renderGallery();
        } catch (err) {
            container.innerHTML = `<div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #ef4444;">${escapeHtml(err.message)}</div>`;
        }
    }

    function renderGallery() {
        const q = (searchInput.value || '').trim().toLowerCase();
        const vis = visFilter.value;

        const visibleTotal = allGalleryItems.filter(i => i.is_visible === 1).length;
        if (totalBadge) totalBadge.textContent = allGalleryItems.length;

        if (displayHint) {
            if (visibleTotal === 0) {
                displayHint.innerHTML = '<i class="fa-solid fa-eye-slash"></i> <strong>0 visible images</strong> &mdash; Public Gallery section is currently hidden.';
            } else if (visibleTotal < 6) {
                displayHint.innerHTML = `<i class="fa-solid fa-th-large"></i> <strong>${visibleTotal} visible</strong> &mdash; Public layout mode: <strong>Static Grid</strong> (6&ndash;8 activates scrolling, 9+ activates full 3-column alternating marquee).`;
            } else if (visibleTotal <= 8) {
                displayHint.innerHTML = `<i class="fa-solid fa-arrows-up-down"></i> <strong>${visibleTotal} visible</strong> &mdash; Public layout mode: <strong>3-Column Scrolling</strong> (add ${9 - visibleTotal} more for full 3-column dense loop).`;
            } else {
                displayHint.innerHTML = `<i class="fa-solid fa-arrows-up-down" style="color: #10b981;"></i> <strong>${visibleTotal} visible</strong> &mdash; Public layout mode: <strong>Full 3-Column Alternating Infinite Vertical Marquee</strong> active.`;
            }
        }

        const filtered = allGalleryItems.filter(item => {
            if (vis !== '' && String(item.is_visible) !== vis) return false;
            if (q) {
                const hay = [item.title, item.caption, item.raw_path].join(' ').toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });

        if (filtered.length === 0) {
            container.innerHTML = `<div style="grid-column: 1 / -1; text-align: center; padding: 2.5rem 1rem; color: var(--text-muted);">No gallery images match your current filter. Add one above to populate the homepage gallery.</div>`;
            return;
        }

        container.innerHTML = '';
        filtered.forEach(item => {
            const card = document.createElement('div');
            card.className = 'admin-gallery-item';
            const isVis = item.is_visible === 1;
            const titleText = item.title || item.caption || ('Gallery Image #' + item.id);

            card.innerHTML = `
                <div class="admin-gallery-thumb" style="height: 165px;">
                    <img src="${escapeHtml(item.preview_url)}" alt="${escapeHtml(titleText)}" onerror="this.onerror=null;this.src='../../assets/images/logo1.png';">
                    <span style="position:absolute; top:8px; left:8px; background:rgba(15,23,42,0.78); color:#fff; font-size:0.68rem; font-weight:700; padding:0.2rem 0.5rem; border-radius:999px;">
                        ${item.is_external ? '<i class="fa-solid fa-link"></i> URL' : '<i class="fa-solid fa-upload"></i> Upload'}
                    </span>
                    <span style="position:absolute; top:8px; right:8px; background:${isVis ? 'rgba(16,185,129,0.9)' : 'rgba(100,116,139,0.9)'}; color:#fff; font-size:0.68rem; font-weight:700; padding:0.2rem 0.55rem; border-radius:999px;">
                        ${isVis ? 'Visible' : 'Hidden'}
                    </span>
                </div>
                <div class="admin-gallery-body" style="justify-content: space-between;">
                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.4rem; margin-bottom:0.25rem;">
                            <strong style="font-size:0.86rem; color:var(--text-primary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${escapeHtml(item.title || 'Untitled Photo')}</strong>
                            <span style="font-size:0.7rem; color:var(--text-muted); font-weight:600; flex-shrink:0;">Order: ${item.display_order}</span>
                        </div>
                        ${item.caption ? `<p style="font-size:0.76rem; color:var(--text-secondary); margin:0 0 0.45rem; line-height:1.35; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">${escapeHtml(item.caption)}</p>` : ''}
                    </div>
                    <div style="display:flex; gap:0.4rem; flex-wrap:wrap; margin-top:0.35rem;">
                        <button type="button" class="btn-action" style="flex:1; width:auto; padding:0 0.55rem; background:${isVis ? 'rgba(245,158,11,0.12)' : 'rgba(16,185,129,0.12)'}; color:${isVis ? '#d97706' : '#059669'}; font-weight:600; font-size:0.75rem;" data-action="toggle" title="${isVis ? 'Hide from website' : 'Show on website'}">
                            <i class="fa-solid ${isVis ? 'fa-eye-slash' : 'fa-eye'}"></i>&nbsp;${isVis ? 'Hide' : 'Show'}
                        </button>
                        <button type="button" class="btn-action btn-edit" style="width:34px;" data-action="edit" title="Edit">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </button>
                        <button type="button" class="btn-action btn-delete" style="width:34px;" data-action="delete" title="Delete">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </div>
                </div>
            `;

            card.querySelector('[data-action="toggle"]').addEventListener('click', () => toggleItemVisibility(item));
            card.querySelector('[data-action="edit"]').addEventListener('click', () => openEditModal(item));
            card.querySelector('[data-action="delete"]').addEventListener('click', () => confirmDeleteItem(item));

            container.appendChild(card);
        });
    }

    addForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('btnAddSubmit');
        btn.disabled = true;
        try {
            const fd = new FormData(addForm);
            fd.append('action', 'add');
            if (!document.getElementById('add_is_visible').checked) {
                fd.set('is_visible', '0');
            }
            const res = await fetch(API_URL, { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                addForm.reset();
                addPreviewWrap.style.display = 'none';
                document.getElementById('add_is_visible').checked = true;
                if (typeof showAdminToast === 'function') showAdminToast('success', 'Image Added', data.message);
                await loadGallery();
            } else {
                if (typeof showAdminToast === 'function') showAdminToast('error', 'Upload Error', data.message || 'Could not add image.');
            }
        } catch (err) {
            if (typeof showAdminToast === 'function') showAdminToast('error', 'Network Error', 'Failed to communicate with gallery API.');
        } finally {
            btn.disabled = false;
        }
    });

    function openEditModal(item) {
        document.getElementById('edit_id').value = item.id;
        document.getElementById('edit_title').value = item.title || '';
        document.getElementById('edit_caption').value = item.caption || '';
        document.getElementById('edit_display_order').value = item.display_order || 0;
        document.getElementById('edit_image_url').value = item.is_external ? item.raw_path : '';
        document.getElementById('edit_gallery_image').value = '';
        document.getElementById('edit_is_visible').checked = (item.is_visible === 1);
        document.getElementById('editPreviewImg').src = item.preview_url;
        document.getElementById('editCurrentSourceText').textContent = item.raw_path;
        editModal.classList.add('active');
    }

    function closeEditModal() {
        editModal.classList.remove('active');
    }

    if (closeEditBtn) closeEditBtn.addEventListener('click', closeEditModal);
    if (cancelEditBtn) cancelEditBtn.addEventListener('click', closeEditModal);
    editModal.addEventListener('click', (e) => {
        if (e.target === editModal) closeEditModal();
    });

    editForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('btnEditSave');
        btn.disabled = true;
        try {
            const fd = new FormData(editForm);
            fd.append('action', 'edit');
            if (!document.getElementById('edit_is_visible').checked) {
                fd.set('is_visible', '0');
            }
            const res = await fetch(API_URL, { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                closeEditModal();
                if (typeof showAdminToast === 'function') showAdminToast('success', 'Gallery Updated', data.message);
                await loadGallery();
            } else {
                if (typeof showAdminToast === 'function') showAdminToast('error', 'Update Failed', data.message || 'Could not update image.');
            }
        } catch (err) {
            if (typeof showAdminToast === 'function') showAdminToast('error', 'Network Error', 'Failed to update image.');
        } finally {
            btn.disabled = false;
        }
    });

    async function toggleItemVisibility(item) {
        try {
            const fd = new FormData();
            fd.append('action', 'toggle_visibility');
            fd.append('id', item.id);
            const res = await fetch(API_URL, { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                if (typeof showAdminToast === 'function') showAdminToast('success', 'Visibility Updated', data.message);
                await loadGallery();
            } else {
                if (typeof showAdminToast === 'function') showAdminToast('error', 'Error', data.message);
            }
        } catch (err) {
            if (typeof showAdminToast === 'function') showAdminToast('error', 'Network Error', 'Failed to update visibility.');
        }
    }

    function confirmDeleteItem(item) {
        const displayName = item.title || item.caption || ('Gallery Image #' + item.id);
        const note = item.is_external
            ? 'This removes the entry from the RLabZ gallery only; the externally hosted image will not be affected.'
            : 'This permanently deletes the gallery entry and removes the uploaded file from the server.';

        if (typeof window.rlabzConfirmDelete === 'function') {
            window.rlabzConfirmDelete({
                title: 'Confirm Deletion',
                recordName: displayName,
                message: 'Are you sure you want to remove this image from the website gallery?',
                permanent: true,
                warningNote: note,
                onConfirm: async function () {
                    const fd = new FormData();
                    fd.append('action', 'delete');
                    fd.append('id', item.id);
                    const res = await fetch(API_URL, { method: 'POST', body: fd });
                    const data = await res.json();
                    if (typeof window.rlabzCloseConfirmDelete === 'function') window.rlabzCloseConfirmDelete();
                    else document.getElementById('rlabzConfirmDeleteModal')?.classList.remove('active');
                    if (data.success) {
                        if (typeof showAdminToast === 'function') showAdminToast('success', 'Image Removed', data.message);
                        await loadGallery();
                    } else {
                        if (typeof showAdminToast === 'function') showAdminToast('error', 'Delete Failed', data.message);
                    }
                }
            });
        }
    }

    searchInput.addEventListener('input', renderGallery);
    visFilter.addEventListener('change', renderGallery);
    loadGallery();
});
</script>

<?php require_once '../includes/layout_footer.php'; ?>
