/**
 * Public Internship Listing Page Script
 * Fetches published, active opportunities from admin/api/public_internships.php?action=list
 * Provides live client-side search and filters for Category, Work Mode, and Stipend.
 */

document.addEventListener('DOMContentLoaded', () => {
    const loader = document.getElementById('rlabz-preloader') || document.getElementById('internshipsLoader');
    const currentSection = document.getElementById('currentOpportunitiesSection');
    const grid = document.getElementById('internshipsGrid');
    const currentEmptyBanner = document.getElementById('currentEmptyBanner');
    const currentCountBadge = document.getElementById('currentCountBadge');
    const pastSection = document.getElementById('pastOpportunitiesSection');
    const pastGrid = document.getElementById('pastInternshipsGrid');
    const pastCountBadge = document.getElementById('pastCountBadge');
    const emptyState = document.getElementById('internshipsEmptyState');
    const countText = document.getElementById('internshipsCountText');
    const searchInput = document.getElementById('internshipSearchInput');
    const searchClear = document.getElementById('internshipSearchClear');
    const filterCategory = document.getElementById('filterCategory');
    const filterWorkMode = document.getElementById('filterWorkMode');
    const filterStipend = document.getElementById('filterStipend');
    const filterDeadline = document.getElementById('filterDeadline');
    const filterResetBtn = document.getElementById('filterResetBtn');
    const emptyResetBtn = document.getElementById('emptyResetBtn');

    let currentInternships = [];
    let pastInternships = [];
    let activeCategories = [];

    // Helper: Escape HTML
    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // Helper: Format date
    function formatDate(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    // Helper: Compute dynamic deadline urgency based on days remaining
    function getDeadlineInfo(deadlineStr, apiDaysLeft) {
        if (!deadlineStr) {
            return { label: 'Open', badgeClass: 'badge-open', daysLeft: 999, tag: 'open', icon: 'fa-regular fa-calendar-check' };
        }

        let days = (typeof apiDaysLeft === 'number') ? apiDaysLeft : null;
        if (days === null) {
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const dl = new Date(deadlineStr);
            dl.setHours(23, 59, 59, 999);
            days = Math.floor((dl.getTime() - today.getTime()) / (1000 * 60 * 60 * 24));
        }

        if (days < 0) {
            return {
                label: 'Expired',
                badgeClass: 'badge-expired',
                daysLeft: days,
                tag: 'expired',
                icon: 'fa-solid fa-circle-exclamation'
            };
        } else if (days === 0) {
            return {
                label: 'Expires Today',
                badgeClass: 'badge-urgent',
                daysLeft: 0,
                tag: 'today',
                icon: 'fa-solid fa-hourglass-end'
            };
        } else if (days === 1) {
            return {
                label: '1 Day Left',
                badgeClass: 'badge-urgent',
                daysLeft: 1,
                tag: 'urgent',
                icon: 'fa-solid fa-hourglass-half'
            };
        } else if (days <= 3) {
            return {
                label: `Ending Soon (${days}d left)`,
                badgeClass: 'badge-urgent',
                daysLeft: days,
                tag: 'urgent',
                icon: 'fa-solid fa-hourglass-half'
            };
        } else if (days <= 7) {
            return {
                label: `Closing Soon (${days}d left)`,
                badgeClass: 'badge-warning',
                daysLeft: days,
                tag: 'closing_soon',
                icon: 'fa-solid fa-clock'
            };
        } else if (days <= 14) {
            return {
                label: `${days} days left`,
                badgeClass: 'badge-notice',
                daysLeft: days,
                tag: 'notice',
                icon: 'fa-regular fa-calendar'
            };
        } else {
            return {
                label: `Actively Open (${days}d left)`,
                badgeClass: 'badge-open',
                daysLeft: days,
                tag: 'open',
                icon: 'fa-regular fa-calendar-check'
            };
        }
    }

    // Render single internship card
    function createCardElement(item) {
        const a = document.createElement('a');
        a.className = 'internship-card';
        a.href = `internship-details.html?id=${encodeURIComponent(item.id)}`;

        // Mode badge class
        const modeClass = item.work_mode ? `mode-${item.work_mode.toLowerCase().replace(/[^a-z]/g, '')}` : '';

        // Company Logo or Fallback Icon
        let logoHtml = `<i class="fa-solid fa-building"></i>`;
        if (item.company_logo) {
            logoHtml = `<img src="${escapeHtml(item.company_logo)}" alt="${escapeHtml(item.company_name)} logo" loading="lazy" onerror="this.onerror=null;this.parentElement.innerHTML='<i class=\\'fa-solid fa-building\\'></i>';">`;
        }

        // Specs items
        const specs = [];
        if (item.duration) {
            specs.push(`<div class="ic-spec-item"><i class="fa-regular fa-clock"></i> <span>${escapeHtml(item.duration)}</span></div>`);
        }
        if (item.stipend_type) {
            const stipendDisplay = (item.stipend_type === 'Paid' && item.stipend_amount) 
                ? escapeHtml(item.stipend_amount) 
                : escapeHtml(item.stipend_type);
            specs.push(`<div class="ic-spec-item"><i class="fa-solid fa-wallet"></i> <span>${stipendDisplay}</span></div>`);
        }
        if (item.location) {
            specs.push(`<div class="ic-spec-item"><i class="fa-solid fa-location-dot"></i> <span>${escapeHtml(item.location)}</span></div>`);
        }

        const dlInfo = getDeadlineInfo(item.raw_deadline || item.application_deadline, item.days_left);
        const urgentClass = (dlInfo.daysLeft <= 3) ? 'urgent' : '';

        a.innerHTML = `
            <div class="ic-company-row">
                <div class="ic-company-logo">
                    ${logoHtml}
                </div>
                <div class="ic-company-info">
                    <div class="ic-company-name">${escapeHtml(item.company_name)}</div>
                    ${item.company_location ? `<div class="ic-company-location"><i class="fa-solid fa-map-pin"></i> ${escapeHtml(item.company_location)}</div>` : ''}
                </div>
                ${item.work_mode ? `<span class="ic-workmode-badge ${modeClass}">${escapeHtml(item.work_mode)}</span>` : ''}
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.5rem; flex-wrap: wrap;">
                ${item.category ? `<span class="ic-category-pill" style="margin-bottom: 0;">${escapeHtml(item.category)}</span>` : '<span></span>'}
                <span class="deadline-badge ${dlInfo.badgeClass}">
                    <i class="${dlInfo.icon}"></i> ${dlInfo.label}
                </span>
            </div>

            <h3 class="ic-title">${escapeHtml(item.internship_title)}</h3>

            <p class="ic-desc">${escapeHtml(item.short_description || item.description || '')}</p>

            ${specs.length > 0 ? `<div class="ic-specs-row">${specs.join('')}</div>` : ''}

            <div class="ic-footer">
                <div class="ic-deadline ${urgentClass}">
                    <i class="fa-regular fa-calendar-xmark"></i>
                    <span>Apply by: <strong>${formatDate(item.application_deadline)}</strong></span>
                </div>
                <span class="ic-view-btn">
                    View Details <i class="fa-solid fa-arrow-right"></i>
                </span>
            </div>
        `;

        return a;
    }

    // Render Past Opportunity Card (Archive: omits application deadlines/contact links)
    function createPastCardElement(item) {
        const a = document.createElement('a');
        a.className = 'internship-card past-opportunity-card';
        a.href = `internship-details.html?id=${encodeURIComponent(item.id)}`;

        const modeClass = item.work_mode ? `mode-${item.work_mode.toLowerCase().replace(/[^a-z]/g, '')}` : '';

        let logoHtml = `<i class="fa-solid fa-building"></i>`;
        if (item.company_logo) {
            logoHtml = `<img src="${escapeHtml(item.company_logo)}" alt="${escapeHtml(item.company_name)} logo" loading="lazy" onerror="this.onerror=null;this.parentElement.innerHTML='<i class=\\'fa-solid fa-building\\'></i>';">`;
        }

        const specs = [];
        if (item.duration) {
            specs.push(`<div class="ic-spec-item"><i class="fa-regular fa-clock"></i> <span>${escapeHtml(item.duration)}</span></div>`);
        }
        const locOrMode = [item.work_mode, item.location].filter(Boolean).join(' • ');
        if (locOrMode) {
            specs.push(`<div class="ic-spec-item"><i class="fa-solid fa-location-dot"></i> <span>${escapeHtml(locOrMode)}</span></div>`);
        }

        const periodText = item.internship_period || (item.start_date ? formatDate(item.start_date) : '');
        if (periodText) {
            specs.push(`<div class="ic-spec-item"><i class="fa-regular fa-calendar"></i> <span>${escapeHtml(periodText)}</span></div>`);
        }

        const shortText = (item.short_description || item.description || '').trim();

        a.innerHTML = `
            <div class="ic-company-row">
                <div class="ic-company-logo">
                    ${logoHtml}
                </div>
                <div class="ic-company-info">
                    <div class="ic-company-name">${escapeHtml(item.company_name)}</div>
                    ${item.company_location ? `<div class="ic-company-location"><i class="fa-solid fa-map-pin"></i> ${escapeHtml(item.company_location)}</div>` : ''}
                </div>
                ${item.work_mode ? `<span class="ic-workmode-badge ${modeClass}">${escapeHtml(item.work_mode)}</span>` : ''}
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.5rem; flex-wrap: wrap;">
                ${item.category ? `<span class="ic-category-pill" style="margin-bottom: 0;">${escapeHtml(item.category)}</span>` : '<span></span>'}
                <span class="ic-closed-badge">
                    <i class="fa-solid fa-box-archive"></i> Closed
                </span>
            </div>

            <h3 class="ic-title">${escapeHtml(item.internship_title)}</h3>

            ${shortText ? `<p class="ic-desc">${escapeHtml(shortText)}</p>` : ''}

            ${specs.length > 0 ? `<div class="ic-specs-row">${specs.join('')}</div>` : ''}

            <div class="ic-footer">
                <div class="ic-deadline" style="opacity: 0.85;">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span>${periodText ? escapeHtml(periodText) : 'Archived'}</span>
                </div>
                <span class="ic-view-btn">
                    View Details <i class="fa-solid fa-arrow-right"></i>
                </span>
            </div>
        `;

        return a;
    }

    function matchesFilter(item, isPastItem, q, cat, mode, stipend, deadline) {
        if (q.length > 0) {
            const combined = [
                item.internship_title,
                item.company_name,
                item.category,
                item.short_description,
                item.location,
                item.requirements
            ].join(' ').toLowerCase();

            if (!combined.includes(q)) return false;
        }

        if (cat && item.category !== cat) return false;
        if (mode && item.work_mode !== mode) return false;
        if (stipend && item.stipend_type !== stipend) return false;

        if (deadline) {
            if (isPastItem) return false;
            const dl = getDeadlineInfo(item.raw_deadline || item.application_deadline, item.days_left);
            if (deadline === 'today' && dl.daysLeft !== 0) return false;
            if (deadline === 'urgent' && (dl.daysLeft < 0 || dl.daysLeft > 3)) return false;
            if (deadline === 'closing_soon' && (dl.daysLeft < 0 || dl.daysLeft > 7)) return false;
            if (deadline === 'month' && (dl.daysLeft < 0 || dl.daysLeft > 30)) return false;
            if (deadline === 'open' && dl.daysLeft <= 7) return false;
        }

        return true;
    }

    // Apply filters & search
    function filterAndRender() {
        const q = (searchInput.value || '').trim().toLowerCase();
        const cat = (filterCategory.value || '').trim();
        const mode = (filterWorkMode.value || '').trim();
        const stipend = (filterStipend.value || '').trim();
        const deadline = (filterDeadline ? filterDeadline.value : '').trim();

        // Toggle clear search button
        if (searchClear) {
            if (q.length > 0) {
                searchClear.classList.add('visible');
            } else {
                searchClear.classList.remove('visible');
            }
        }

        const filteredCurrent = currentInternships.filter(item => matchesFilter(item, false, q, cat, mode, stipend, deadline));
        const filteredPast = pastInternships.filter(item => matchesFilter(item, true, q, cat, mode, stipend, deadline));

        const totalShown = filteredCurrent.length + filteredPast.length;
        countText.innerHTML = `Showing <span>${filteredCurrent.length}</span> active &middot; <span>${filteredPast.length}</span> historical ${totalShown === 1 ? 'opportunity' : 'opportunities'}`;

        if (currentCountBadge) {
            currentCountBadge.textContent = `${filteredCurrent.length} Open`;
        }
        if (pastCountBadge) {
            pastCountBadge.textContent = `${filteredPast.length} Completed`;
        }

        grid.innerHTML = '';
        if (pastGrid) pastGrid.innerHTML = '';

        // Entirely empty (neither current nor past)
        if (totalShown === 0) {
            if (currentSection) currentSection.style.display = 'none';
            if (pastSection) pastSection.style.display = 'none';
            if (emptyState) emptyState.style.display = 'block';
            return;
        }

        if (emptyState) emptyState.style.display = 'none';

        // Section A: Current Opportunities
        if (currentSection) currentSection.style.display = 'block';
        if (filteredCurrent.length === 0) {
            grid.style.display = 'none';
            if (currentEmptyBanner) currentEmptyBanner.style.display = 'block';
        } else {
            grid.style.display = 'grid';
            if (currentEmptyBanner) currentEmptyBanner.style.display = 'none';
            filteredCurrent.forEach(item => {
                grid.appendChild(createCardElement(item));
            });
        }

        // Section B: Past Opportunities
        if (pastSection && pastGrid) {
            if (filteredPast.length === 0) {
                pastSection.style.display = 'none';
            } else {
                pastSection.style.display = 'block';
                pastGrid.style.display = 'grid';
                filteredPast.forEach(item => {
                    pastGrid.appendChild(createPastCardElement(item));
                });
            }
        }
    }

    // Fetch opportunities from backend
    async function loadOpportunities() {
        try {
            const res = await fetch('../admin/api/public_internships.php?action=list');
            const data = await res.json();

            if (data.success) {
                if (Array.isArray(data.current)) {
                    currentInternships = data.current;
                    pastInternships = Array.isArray(data.past) ? data.past : [];
                } else {
                    const list = Array.isArray(data.data) ? data.data : (Array.isArray(data.internships) ? data.internships : []);
                    currentInternships = list.filter(it => !it.is_past);
                    pastInternships = list.filter(it => !!it.is_past);
                }

                activeCategories = data.categories || [];

                // Populate categories select
                filterCategory.innerHTML = '<option value="">All Categories</option>';
                activeCategories.forEach(cat => {
                    const opt = document.createElement('option');
                    opt.value = cat;
                    opt.textContent = cat;
                    filterCategory.appendChild(opt);
                });

                // Append any custom work modes returned by backend
                if (filterWorkMode && Array.isArray(data.work_modes)) {
                    const existingModes = Array.from(filterWorkMode.options).map(o => o.value);
                    data.work_modes.forEach(wm => {
                        if (wm && !existingModes.includes(wm)) {
                            const opt = document.createElement('option');
                            opt.value = wm;
                            opt.textContent = wm;
                            filterWorkMode.appendChild(opt);
                        }
                    });
                }

                // Append any custom stipend types returned by backend
                if (filterStipend && Array.isArray(data.stipend_types)) {
                    const existingStipends = Array.from(filterStipend.options).map(o => o.value);
                    data.stipend_types.forEach(st => {
                        if (st && !existingStipends.includes(st)) {
                            const opt = document.createElement('option');
                            opt.value = st;
                            opt.textContent = st;
                            filterStipend.appendChild(opt);
                        }
                    });
                }

                filterAndRender();
            } else {
                currentInternships = [];
                pastInternships = [];
                filterAndRender();
            }
        } catch (err) {
            console.error('Error fetching internships:', err);
            countText.textContent = 'Unable to load opportunities.';
            if (currentSection) currentSection.style.display = 'none';
            if (pastSection) pastSection.style.display = 'none';
            emptyState.style.display = 'block';
        } finally {
            if (loader) {
                if (typeof window.hideRLabZSectionLoader === 'function') {
                    window.hideRLabZSectionLoader(loader);
                } else {
                    loader.classList.add('fade-out');
                    setTimeout(() => { loader.style.display = 'none'; }, 600);
                }
            }
        }
    }

    // Event listeners
    if (searchInput) searchInput.addEventListener('input', filterAndRender);
    if (searchClear) {
        searchClear.addEventListener('click', () => {
            searchInput.value = '';
            filterAndRender();
            searchInput.focus();
        });
    }

    if (filterCategory) filterCategory.addEventListener('change', filterAndRender);
    if (filterWorkMode) filterWorkMode.addEventListener('change', filterAndRender);
    if (filterStipend) filterStipend.addEventListener('change', filterAndRender);
    if (filterDeadline) filterDeadline.addEventListener('change', filterAndRender);

    const resetAction = () => {
        if (searchInput) searchInput.value = '';
        if (filterCategory) filterCategory.value = '';
        if (filterWorkMode) filterWorkMode.value = '';
        if (filterStipend) filterStipend.value = '';
        if (filterDeadline) filterDeadline.value = '';
        filterAndRender();
    };

    if (filterResetBtn) filterResetBtn.addEventListener('click', resetAction);
    if (emptyResetBtn) emptyResetBtn.addEventListener('click', resetAction);

    // Initial load
    loadOpportunities();
});
