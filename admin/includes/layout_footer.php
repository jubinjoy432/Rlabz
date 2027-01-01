        </main>
        <!-- Page Content Ends -->
    </div> <!-- admin-main ends -->

    <!-- Global Custom Delete Confirmation Modal -->
    <div id="rlabzConfirmDeleteModal" class="rlabz-confirm-backdrop" role="dialog" aria-modal="true" aria-labelledby="rlabzConfirmTitle">
        <div class="rlabz-confirm-dialog">
            <div class="rlabz-confirm-header">
                <div class="rlabz-confirm-icon">
                    <i class="fa-solid fa-trash-can"></i>
                </div>
                <h3 class="rlabz-confirm-title" id="rlabzConfirmTitle">Confirm Deletion</h3>
            </div>
            <div class="rlabz-confirm-body">
                <p id="rlabzConfirmDesc" style="margin: 0;">Are you sure you want to delete this record?</p>
                <span class="rlabz-confirm-record" id="rlabzConfirmRecordName" style="display: none;"></span>
                <div class="rlabz-confirm-warning-note" id="rlabzConfirmWarningNote"></div>
            </div>
            <div class="rlabz-confirm-footer">
                <button type="button" class="rlabz-confirm-btn-cancel" id="rlabzConfirmCancelBtn">Cancel</button>
                <button type="button" class="rlabz-confirm-btn-delete" id="rlabzConfirmOkBtn">
                    <i class="fa-solid fa-trash-can"></i> <span>Confirm Delete</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        // Sidebar Toggle Logic for Mobile
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const toggleBtn = document.getElementById('sidebarToggle');
        const closeBtn = document.getElementById('sidebarCloseBtn');

        function openSidebar() {
            if (sidebar && overlay) {
                sidebar.classList.add('open');
                overlay.classList.add('show');
                document.body.classList.add('sidebar-open');
            }
        }

        function closeSidebar() {
            if (sidebar && overlay) {
                sidebar.classList.remove('open');
                overlay.classList.remove('show');
                document.body.classList.remove('sidebar-open');
            }
        }

        if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
        if (overlay) overlay.addEventListener('click', closeSidebar);
        if (closeBtn) closeBtn.addEventListener('click', closeSidebar);

        document.querySelectorAll('.sidebar-link').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) closeSidebar();
            });
        });

        function showAdminToast(type, title, message) {
            let container = document.getElementById('adminToastContainer');
            if (!container) {
                container = document.createElement('div');
                container.id = 'adminToastContainer';
                container.style.cssText = 'position:fixed;top:1rem;right:1rem;z-index:999999;display:flex;flex-direction:column;gap:0.75rem;pointer-events:none;max-width:380px;width:calc(100% - 2rem);';
                document.body.appendChild(container);
            }

            const isSuccess = (type === 'success');
            const accentColor = isSuccess ? '#10b981' : '#ef4444';
            const iconClass = isSuccess ? 'fa-circle-check' : 'fa-circle-exclamation';

            const toast = document.createElement('div');
            toast.style.cssText = `
                pointer-events: auto;
                background: #ffffff;
                border: 1px solid ${isSuccess ? 'rgba(16,185,129,0.3)' : 'rgba(239,68,68,0.3)'};
                border-left: 5px solid ${accentColor};
                border-radius: 12px;
                box-shadow: 0 10px 25px -5px rgba(0,0,0,0.12), 0 8px 10px -6px rgba(0,0,0,0.06);
                padding: 0.95rem 1.15rem;
                display: flex;
                align-items: flex-start;
                gap: 0.75rem;
                position: relative;
                overflow: hidden;
                transform: translateX(110%);
                transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.35s ease;
                opacity: 0;
            `;

            toast.innerHTML = `
                <div style="flex-shrink:0;margin-top:2px;">
                    <i class="fa-solid ${iconClass}" style="color:${accentColor};font-size:1.35rem;"></i>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:0.92rem;color:#0f172a;margin-bottom:0.15rem;">${title}</div>
                    <div style="font-size:0.84rem;color:#475569;line-height:1.4;word-break:break-word;">${message}</div>
                </div>
                <button type="button" aria-label="Close" style="background:none;border:none;color:#94a3b8;font-size:1.25rem;line-height:1;cursor:pointer;padding:0 0 0 0.5rem;margin-top:-2px;">&times;</button>
                <div class="toast-progress-bar" style="position:absolute;bottom:0;left:0;height:3px;background:${accentColor};width:100%;transition:width 4s linear;"></div>
            `;

            container.appendChild(toast);

            requestAnimationFrame(() => {
                toast.style.transform = 'translateX(0)';
                toast.style.opacity = '1';
                const prog = toast.querySelector('.toast-progress-bar');
                if (prog) {
                    requestAnimationFrame(() => { prog.style.width = '0%'; });
                }
            });

            const closeToast = () => {
                toast.style.transform = 'translateX(110%)';
                toast.style.opacity = '0';
                setTimeout(() => { if (toast.parentNode) toast.remove(); }, 350);
            };

            toast.querySelector('button').addEventListener('click', closeToast);
            setTimeout(closeToast, 4000);
        }

        document.addEventListener("DOMContentLoaded", function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('success')) {
                let msg = urlParams.get('success');
                if (msg === '1' || msg === '' || msg === 'true') {
                    msg = 'Operation completed successfully!';
                }
                showAdminToast('success', 'Success!', msg);
                
                // Clean URL but keep id if present
                const id = urlParams.get('id');
                const newUrl = window.location.pathname + (id ? '?id=' + id : '');
                window.history.replaceState({}, document.title, newUrl);
            }
            if (urlParams.has('error')) {
                showAdminToast('error', 'Error Occurred', urlParams.get('error'));
                
                const id = urlParams.get('id');
                const newUrl = window.location.pathname + (id ? '?id=' + id : '');
                window.history.replaceState({}, document.title, newUrl);
            }
            
            // Global Custom Delete Confirmation Controller
            const confirmBackdrop = document.getElementById('rlabzConfirmDeleteModal');
            const confirmTitleEl = document.getElementById('rlabzConfirmTitle');
            const confirmDescEl = document.getElementById('rlabzConfirmDesc');
            const confirmRecordEl = document.getElementById('rlabzConfirmRecordName');
            const confirmWarnEl = document.getElementById('rlabzConfirmWarningNote');
            const confirmCancelBtn = document.getElementById('rlabzConfirmCancelBtn');
            const confirmOkBtn = document.getElementById('rlabzConfirmOkBtn');
            let pendingDeleteCallback = null;
            let isDeletingNow = false;

            function forceCloseConfirmModal() {
                isDeletingNow = false;
                pendingDeleteCallback = null;
                if (confirmOkBtn) {
                    confirmOkBtn.disabled = false;
                    confirmOkBtn.innerHTML = '<i class="fa-solid fa-trash-can"></i> <span>Confirm Delete</span>';
                }
                if (confirmCancelBtn) confirmCancelBtn.disabled = false;
                if (confirmBackdrop) confirmBackdrop.classList.remove('active');
            }

            function closeConfirmModal() {
                if (isDeletingNow) return;
                forceCloseConfirmModal();
            }

            window.rlabzCloseConfirmDelete = forceCloseConfirmModal;
            window.addEventListener('pageshow', forceCloseConfirmModal);

            window.rlabzConfirmDelete = function(options) {
                const opts = options || {};
                const title = opts.title || 'Confirm Deletion';
                const recordName = opts.recordName || '';
                const message = opts.message || 'Are you sure you want to delete this item?';
                const permanent = opts.permanent !== false;
                const warningNote = opts.warningNote || (permanent
                    ? 'This permanent deletion cannot be undone.'
                    : 'This record will be archived (soft-deleted) and hidden from public & active views.');

                if (confirmTitleEl) confirmTitleEl.textContent = title;
                if (confirmDescEl) confirmDescEl.textContent = message;
                if (confirmRecordEl) {
                    if (recordName) {
                        confirmRecordEl.textContent = recordName;
                        confirmRecordEl.style.display = 'block';
                    } else {
                        confirmRecordEl.style.display = 'none';
                    }
                }
                if (confirmWarnEl) confirmWarnEl.textContent = warningNote;

                isDeletingNow = false;
                if (confirmOkBtn) {
                    confirmOkBtn.disabled = false;
                    confirmOkBtn.innerHTML = '<i class="fa-solid fa-trash-can"></i> <span>Confirm Delete</span>';
                }
                if (confirmCancelBtn) confirmCancelBtn.disabled = false;

                pendingDeleteCallback = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;
                if (confirmBackdrop) confirmBackdrop.classList.add('active');
                if (confirmCancelBtn) confirmCancelBtn.focus();
            };

            if (confirmCancelBtn) confirmCancelBtn.addEventListener('click', closeConfirmModal);
            if (confirmBackdrop) {
                confirmBackdrop.addEventListener('click', function(e) {
                    if (e.target === confirmBackdrop) closeConfirmModal();
                });
            }
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && confirmBackdrop && confirmBackdrop.classList.contains('active')) {
                    closeConfirmModal();
                }
            });

            if (confirmOkBtn) {
                confirmOkBtn.addEventListener('click', async function() {
                    if (isDeletingNow || !pendingDeleteCallback) return;
                    isDeletingNow = true;
                    confirmOkBtn.disabled = true;
                    if (confirmCancelBtn) confirmCancelBtn.disabled = true;
                    confirmOkBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Deleting...</span>';
                    try {
                        await pendingDeleteCallback();
                    } catch (err) {
                        if (typeof showAdminToast === 'function') {
                            showAdminToast('error', 'Delete Failed', (err && err.message) ? err.message : 'An unexpected error occurred.');
                        }
                    } finally {
                        forceCloseConfirmModal();
                    }
                });
            }

            // Intercept .btn-delete links/buttons automatically via delegation
            document.addEventListener('click', function(e) {
                const btn = e.target.closest('.btn-delete[href]');
                if (!btn) return;
                const href = btn.getAttribute('href');
                if (!href || href === '#' || href === 'null') return;
                e.preventDefault();

                const recordName = btn.getAttribute('data-delete-name') || 'Selected Record';
                const recordType = btn.getAttribute('data-delete-type') || 'record';
                const isPermanent = btn.getAttribute('data-permanent') !== 'false';

                window.rlabzConfirmDelete({
                    title: `Delete ${recordType.charAt(0).toUpperCase() + recordType.slice(1)}`,
                    recordName: recordName,
                    message: `Are you sure you want to delete this ${recordType}?`,
                    permanent: isPermanent,
                    onConfirm: function() {
                        window.location.href = href;
                    }
                });
            });
        });
    </script>
</body>
</html>
