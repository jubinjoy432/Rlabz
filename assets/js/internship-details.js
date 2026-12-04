/**
 * Public Internship Detail Page Script
 * Fetches single opportunity details from admin/api/public_internships.php?action=detail&id=...
 * Handles missing fields gracefully (never displays empty fields)
 * Supports Lightbox Modal for poster and mailto / copy email actions.
 */

document.addEventListener('DOMContentLoaded', () => {
    const loader = document.getElementById('rlabz-preloader') || document.getElementById('internshipsLoader');
    const container = document.getElementById('detailContentContainer');
    const errorState = document.getElementById('detailErrorState');

    // Parse ID from URL query
    const urlParams = new URLSearchParams(window.location.search);
    const internshipId = parseInt(urlParams.get('id'), 10);

    if (!internshipId || isNaN(internshipId)) {
        showError();
        return;
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatDate(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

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

    function showError() {
        if (loader) {
            if (typeof window.hideRLabZSectionLoader === 'function') {
                window.hideRLabZSectionLoader(loader);
            } else {
                loader.classList.add('fade-out');
                setTimeout(() => { loader.style.display = 'none'; }, 600);
            }
        }
        if (container) container.style.display = 'none';
        if (errorState) errorState.style.display = 'block';
    }

    async function loadDetail() {
        try {
            const res = await fetch(`../admin/api/public_internships.php?action=detail&id=${encodeURIComponent(internshipId)}`);
            const data = await res.json();

            const item = data.data || data.internship;
            if (!data.success || !item) {
                showError();
                return;
            }

            renderDetail(item);
        } catch (err) {
            console.error('Error fetching internship details:', err);
            showError();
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

    function formatStipendDisplay(type, amount) {
        const amt = (amount || '').trim();
        const tp = (type || '').trim();
        if (amt) return amt;
        return tp;
    }

    function renderDetail(item) {
        const isPast = Boolean(item.is_past);
        container.classList.toggle('is-historical-view', isPast);

        // Update document title
        document.title = `${item.internship_title} at ${item.company_name} — RLabz`;

        // 1. Company Logo & Name
        const logoWrap = document.getElementById('detailCompanyLogoWrap');
        if (item.company_logo) {
            logoWrap.innerHTML = `<img src="${escapeHtml(item.company_logo)}" alt="${escapeHtml(item.company_name)} logo" onerror="this.onerror=null;this.parentElement.innerHTML='<i class=\\'fa-solid fa-building\\'></i>';">`;
        } else {
            logoWrap.innerHTML = `<i class="fa-solid fa-building"></i>`;
        }

        document.getElementById('detailCompanyName').textContent = item.company_name;

        // Company Website
        const compWeb = document.getElementById('detailCompanyWebsite');
        if (item.company_website) {
            compWeb.href = item.company_website;
            compWeb.style.display = 'inline-flex';
        } else {
            compWeb.style.display = 'none';
        }

        // Title
        document.getElementById('detailTitle').textContent = item.internship_title;

        // Pills Row
        const pillsRow = document.getElementById('detailPillsRow');
        pillsRow.innerHTML = '';

        const dlInfo = getDeadlineInfo(item.raw_deadline || item.application_deadline, item.days_left);
        if (isPast) {
            pillsRow.innerHTML += `<span class="id-pill id-archived-pill"><i class="fa-solid fa-box-archive"></i> Closed / Completed</span>`;
            if (item.internship_period) {
                pillsRow.innerHTML += `<span class="id-pill"><i class="fa-regular fa-calendar"></i> ${escapeHtml(item.internship_period)}</span>`;
            }
        } else {
            pillsRow.innerHTML += `<span class="id-pill id-pill-deadline ${dlInfo.badgeClass}"><i class="${dlInfo.icon}"></i> ${escapeHtml(dlInfo.label)}</span>`;
        }

        if (item.category) {
            pillsRow.innerHTML += `<span class="id-pill"><i class="fa-solid fa-layer-group"></i> ${escapeHtml(item.category)}</span>`;
        }
        if (item.work_mode) {
            pillsRow.innerHTML += `<span class="id-pill"><i class="fa-solid fa-laptop-code"></i> ${escapeHtml(item.work_mode)}</span>`;
        }
        if (item.location) {
            pillsRow.innerHTML += `<span class="id-pill"><i class="fa-solid fa-location-dot"></i> ${escapeHtml(item.location)}</span>`;
        }
        if (isPast && item.duration) {
            pillsRow.innerHTML += `<span class="id-pill"><i class="fa-regular fa-clock"></i> ${escapeHtml(item.duration)}</span>`;
        }
        if (!isPast && item.stipend_type) {
            const stVal = formatStipendDisplay(item.stipend_type, item.stipend_amount);
            if (stVal) {
                pillsRow.innerHTML += `<span class="id-pill"><i class="fa-solid fa-wallet"></i> ${escapeHtml(stVal)}</span>`;
            }
        }
        if (!isPast && item.openings && parseInt(item.openings, 10) > 0) {
            pillsRow.innerHTML += `<span class="id-pill"><i class="fa-solid fa-users"></i> ${escapeHtml(item.openings)} Openings</span>`;
        }

        // Shared Lightbox Controller (supports both single Brochure image and multi-image Gallery)
        const posterModal = document.getElementById('posterModal');
        const modalPosterImg = document.getElementById('modalPosterImg');
        const modalCaptionBar = document.getElementById('modalCaptionBar');
        const modalCloseBtn = document.getElementById('modalCloseBtn');
        const prevBtn = document.getElementById('lightboxPrevBtn');
        const nextBtn = document.getElementById('lightboxNextBtn');

        let lightboxImages = [];
        let lightboxIndex = 0;

        function updateLightboxView() {
            if (!lightboxImages.length) return;
            const current = lightboxImages[lightboxIndex];
            modalPosterImg.src = current.src;
            modalPosterImg.alt = current.caption || 'Internship photograph';
            if (current.caption) {
                modalCaptionBar.textContent = lightboxImages.length > 1
                    ? `${current.caption} (${lightboxIndex + 1} / ${lightboxImages.length})`
                    : current.caption;
                modalCaptionBar.style.display = 'block';
            } else if (lightboxImages.length > 1) {
                modalCaptionBar.textContent = `Photo ${lightboxIndex + 1} of ${lightboxImages.length}`;
                modalCaptionBar.style.display = 'block';
            } else {
                modalCaptionBar.style.display = 'none';
            }
            const showArrows = lightboxImages.length > 1;
            if (prevBtn) prevBtn.classList.toggle('visible', showArrows);
            if (nextBtn) nextBtn.classList.toggle('visible', showArrows);
        }

        function openLightbox(images, startIdx = 0) {
            lightboxImages = images;
            lightboxIndex = Math.max(0, Math.min(startIdx, images.length - 1));
            updateLightboxView();
            posterModal.style.display = 'flex';
            requestAnimationFrame(() => {
                posterModal.classList.add('active');
            });
        }

        function closeModal() {
            posterModal.classList.remove('active');
            setTimeout(() => { posterModal.style.display = 'none'; }, 200);
        }

        if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeModal);
        if (prevBtn) {
            prevBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (!lightboxImages.length) return;
                lightboxIndex = (lightboxIndex - 1 + lightboxImages.length) % lightboxImages.length;
                updateLightboxView();
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (!lightboxImages.length) return;
                lightboxIndex = (lightboxIndex + 1) % lightboxImages.length;
                updateLightboxView();
            });
        }
        if (posterModal) {
            posterModal.addEventListener('click', (e) => {
                if (e.target === posterModal || e.target.closest('#modalCloseBtn')) {
                    closeModal();
                }
            });
        }
        document.addEventListener('keydown', (e) => {
            if (!posterModal || !posterModal.classList.contains('active')) return;
            if (e.key === 'Escape') closeModal();
            if (e.key === 'ArrowLeft' && lightboxImages.length > 1) {
                lightboxIndex = (lightboxIndex - 1 + lightboxImages.length) % lightboxImages.length;
                updateLightboxView();
            }
            if (e.key === 'ArrowRight' && lightboxImages.length > 1) {
                lightboxIndex = (lightboxIndex + 1) % lightboxImages.length;
                updateLightboxView();
            }
        });

        // 2. Brochure / Poster Placement & Rendering
        // Current Internships: top of Main Column (#detailMainCol) before Overview
        // Historical Internships: bottom of Main Column (#detailMainCol) as "Original Internship Brochure"
        const mainCol = document.getElementById('detailMainCol');
        const cardPoster = document.getElementById('cardPoster');
        const posterCardTitle = document.getElementById('posterCardTitle');
        const brochureActions = document.getElementById('brochureActions');
        const posterWrap = document.getElementById('posterPreviewWrap');
        const posterImg = document.getElementById('posterImg');
        const posterPdfWrap = document.getElementById('posterPdfWrap');
        const posterPdfFrame = document.getElementById('posterPdfFrame');

        if (mainCol && cardPoster) {
            if (isPast) {
                mainCol.appendChild(cardPoster);
                if (posterCardTitle) {
                    posterCardTitle.innerHTML = `<i class="fa-solid fa-file-image"></i> Original Internship Brochure`;
                }
            } else {
                mainCol.prepend(cardPoster);
                if (posterCardTitle) {
                    posterCardTitle.innerHTML = `<i class="fa-solid fa-file-image"></i> Official Announcement Poster / Brochure`;
                }
            }
        }

        if (item.poster_path) {
            const isPdf = Boolean(item.poster_is_pdf) || /\.pdf(\?.*)?$/i.test(item.poster_path);
            cardPoster.style.display = 'block';

            if (isPdf) {
                if (posterWrap) posterWrap.style.display = 'none';
                if (posterPdfWrap && posterPdfFrame) {
                    posterPdfFrame.src = item.poster_path;
                    posterPdfWrap.style.display = 'flex';
                }
                if (brochureActions) {
                    brochureActions.innerHTML = `
                        <a href="${escapeHtml(item.poster_path)}" target="_blank" rel="noopener noreferrer" class="id-brochure-btn primary">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Open PDF
                        </a>
                        <a href="${escapeHtml(item.poster_path)}" download class="id-brochure-btn">
                            <i class="fa-solid fa-download"></i> Download Brochure
                        </a>
                    `;
                }
            } else {
                if (posterPdfWrap) posterPdfWrap.style.display = 'none';
                if (posterImg && posterWrap) {
                    posterImg.src = item.poster_path;
                    posterWrap.style.display = 'flex';
                    posterWrap.onclick = () => {
                        openLightbox([{ src: item.poster_path, caption: `${item.internship_title} — Official Brochure` }], 0);
                    };
                }
                if (brochureActions) {
                    brochureActions.innerHTML = `
                        <button type="button" class="id-brochure-btn primary" id="btnBrochureFullscreen">
                            <i class="fa-solid fa-magnifying-glass-plus"></i> Expand Full Size
                        </button>
                        <a href="${escapeHtml(item.poster_path)}" target="_blank" rel="noopener noreferrer" class="id-brochure-btn">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Open Original
                        </a>
                    `;
                    const fsBtn = document.getElementById('btnBrochureFullscreen');
                    if (fsBtn) {
                        fsBtn.addEventListener('click', () => {
                            openLightbox([{ src: item.poster_path, caption: `${item.internship_title} — Official Brochure` }], 0);
                        });
                    }
                }
            }
        } else {
            cardPoster.style.display = 'none';
        }

        // 3. Main Column Content Sections
        // Description
        const cardDesc = document.getElementById('cardDescription');
        const descContent = (item.description || item.short_description || '').trim();
        if (descContent) {
            document.getElementById('detailDescription').textContent = descContent;
            cardDesc.style.display = 'block';
        } else {
            cardDesc.style.display = 'none';
        }

        // Responsibilities
        const cardResp = document.getElementById('cardResponsibilities');
        if (item.responsibilities && item.responsibilities.trim().length > 0) {
            document.getElementById('detailResponsibilities').textContent = item.responsibilities.trim();
            cardResp.style.display = 'block';
        } else {
            cardResp.style.display = 'none';
        }

        // Requirements
        const cardReq = document.getElementById('cardRequirements');
        if (item.requirements && item.requirements.trim().length > 0) {
            document.getElementById('detailRequirements').textContent = item.requirements.trim();
            cardReq.style.display = 'block';
        } else {
            cardReq.style.display = 'none';
        }

        // Eligibility
        const cardElig = document.getElementById('cardEligibility');
        if (item.eligibility && item.eligibility.trim().length > 0) {
            document.getElementById('detailEligibility').textContent = item.eligibility.trim();
            cardElig.style.display = 'block';
        } else {
            cardElig.style.display = 'none';
        }

        // Technologies Used + Project / Work Details (Optional — omit empty fields)
        const cardTech = document.getElementById('cardTechnologies');
        const techListEl = document.getElementById('detailTechnologiesList');
        const cardProject = document.getElementById('cardProjectDetails');
        const projectBody = document.getElementById('projectDetailsBody');
        const proj = item.project || {};
        const techItems = (proj.technologies && proj.technologies.trim())
            ? proj.technologies.split(/[,;\n]+/).map(t => t.trim()).filter(Boolean)
            : [];

        if (isPast && cardTech && techListEl && techItems.length > 0) {
            techListEl.innerHTML = techItems.map(t => `<span class="id-project-tech-chip">${escapeHtml(t)}</span>`).join('');
            cardTech.style.display = 'block';
        } else if (cardTech) {
            cardTech.style.display = 'none';
        }

        const hasProjectFields = Boolean(
            (proj.title && proj.title.trim()) ||
            (proj.description && proj.description.trim()) ||
            (!isPast && techItems.length > 0) ||
            (proj.outcomes && proj.outcomes.trim()) ||
            (proj.url && proj.url.trim())
        );

        if (cardProject && projectBody && hasProjectFields) {
            const parts = [];
            if (proj.title && proj.title.trim()) {
                parts.push(`<h4 class="id-project-title">${escapeHtml(proj.title.trim())}</h4>`);
            }
            if (proj.description && proj.description.trim()) {
                parts.push(`<div class="id-prose">${escapeHtml(proj.description.trim())}</div>`);
            }
            if (!isPast && techItems.length > 0) {
                parts.push(`<div class="id-project-sublabel"><i class="fa-solid fa-microchip"></i> Technologies Used</div>`);
                parts.push(`<div class="id-project-tech-list">${techItems.map(t => `<span class="id-project-tech-chip">${escapeHtml(t)}</span>`).join('')}</div>`);
            }
            if (proj.outcomes && proj.outcomes.trim()) {
                parts.push(`<div class="id-project-sublabel"><i class="fa-solid fa-trophy"></i> Project Outcomes &amp; Achievements</div>`);
                parts.push(`<div class="id-project-outcome-box">${escapeHtml(proj.outcomes.trim())}</div>`);
            }
            if (proj.url && proj.url.trim()) {
                parts.push(`
                    <a href="${escapeHtml(proj.url.trim())}" target="_blank" rel="noopener noreferrer" class="id-project-link-btn">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i> View Project Showcase
                    </a>
                `);
            }
            projectBody.innerHTML = parts.join('');
            cardProject.style.display = 'block';
        } else if (cardProject) {
            cardProject.style.display = 'none';
        }

        // Internship Photo Gallery (Header Hero Group Photo in Historical View + Additional Gallery Grid)
        const histHeaderPhotoWrap = document.getElementById('detailHistHeaderPhoto');
        const histHeaderImg = document.getElementById('detailHistHeaderImg');
        const cardGallery = document.getElementById('cardGallery');
        const galleryCardTitle = document.getElementById('galleryCardTitle');
        const galleryGrid = document.getElementById('detailGalleryGrid');
        const galleryItems = Array.isArray(item.gallery) ? item.gallery : [];

        const lbAllPhotos = galleryItems.map(g => {
            const imgSrc = g.image_url || g.image_path || '';
            const imgCat = g.photo_category || g.category || '';
            return {
                src: imgSrc,
                caption: [imgCat, g.caption].filter(Boolean).join(' — ')
            };
        });

        let headerPhotoIdx = -1;
        if (isPast && galleryItems.length > 0 && histHeaderPhotoWrap && histHeaderImg) {
            // Prefer Group Photograph first; otherwise use first uploaded photo
            const preferredIdx = galleryItems.findIndex(g => {
                const c = (g.photo_category || g.category || '').toLowerCase();
                return c.includes('group');
            });
            headerPhotoIdx = preferredIdx >= 0 ? preferredIdx : 0;
            const heroPhoto = galleryItems[headerPhotoIdx];
            const heroSrc = heroPhoto.image_url || heroPhoto.image_path || '';
            const heroCat = heroPhoto.photo_category || heroPhoto.category || 'Group Photograph';

            histHeaderImg.src = heroSrc;
            histHeaderImg.alt = heroPhoto.caption || `${item.internship_title} — ${heroCat}`;
            histHeaderPhotoWrap.style.display = 'block';
            histHeaderPhotoWrap.onclick = () => {
                openLightbox(lbAllPhotos, headerPhotoIdx);
            };
        } else if (histHeaderPhotoWrap) {
            histHeaderPhotoWrap.style.display = 'none';
        }

        const galleryRenderIndices = galleryItems
            .map((_, idx) => idx)
            .filter(idx => idx !== headerPhotoIdx);

        if (cardGallery && galleryGrid && galleryRenderIndices.length > 0) {
            galleryGrid.innerHTML = '';
            if (galleryCardTitle) {
                galleryCardTitle.innerHTML = isPast
                    ? `<i class="fa-solid fa-images"></i> Additional Internship Photographs`
                    : `<i class="fa-solid fa-images"></i> Internship Photo Gallery`;
            }

            galleryRenderIndices.forEach((origIdx) => {
                const gp = galleryItems[origIdx];
                const imgSrc = gp.image_url || gp.image_path || '';
                const imgCat = gp.photo_category || gp.category || '';
                const card = document.createElement('div');
                card.className = 'id-gallery-card';
                card.innerHTML = `
                    <div class="id-gallery-thumb">
                        <img src="${escapeHtml(imgSrc)}" alt="${escapeHtml(gp.caption || imgCat || 'Internship photo')}" loading="lazy">
                    </div>
                    <div class="id-gallery-meta">
                        ${imgCat ? `<span class="id-gallery-cat">${escapeHtml(imgCat)}</span>` : ''}
                        ${gp.caption ? `<span class="id-gallery-caption">${escapeHtml(gp.caption)}</span>` : ''}
                    </div>
                `;
                card.addEventListener('click', () => {
                    openLightbox(lbAllPhotos, origIdx);
                });
                galleryGrid.appendChild(card);
            });

            cardGallery.style.display = 'block';
        } else if (cardGallery) {
            cardGallery.style.display = 'none';
        }

        // 4. Sidebar - How to Apply Card (NEVER rendered for Past / Closed / Expired internships)
        const cardHowToApply = document.getElementById('cardHowToApply');
        if (isPast) {
            if (cardHowToApply) {
                cardHowToApply.style.display = 'none';
                cardHowToApply.innerHTML = '';
            }
        } else {
            if (cardHowToApply) cardHowToApply.style.display = 'block';

            // Email
            const itemEmail = document.getElementById('itemEmail');
            const btnEmailLink = document.getElementById('btnEmailLink');
            const textEmailVal = document.getElementById('textEmailVal');
            const btnCopyEmail = document.getElementById('btnCopyEmail');

            if (item.application_email) {
                const email = item.application_email.trim();
                btnEmailLink.href = `mailto:${encodeURIComponent(email)}?subject=Application for ${encodeURIComponent(item.internship_title)} via RLabZ`;
                textEmailVal.textContent = email;
                itemEmail.style.display = 'block';

                btnCopyEmail.addEventListener('click', async () => {
                    try {
                        await navigator.clipboard.writeText(email);
                        btnCopyEmail.innerHTML = '<i class="fa-solid fa-check" style="color: #10b981;"></i>';
                        setTimeout(() => {
                            btnCopyEmail.innerHTML = '<i class="fa-regular fa-copy"></i>';
                        }, 2000);
                    } catch (err) {
                        const ta = document.createElement('textarea');
                        ta.value = email;
                        document.body.appendChild(ta);
                        ta.select();
                        document.execCommand('copy');
                        document.body.removeChild(ta);
                        btnCopyEmail.innerHTML = '<i class="fa-solid fa-check" style="color: #10b981;"></i>';
                        setTimeout(() => {
                            btnCopyEmail.innerHTML = '<i class="fa-regular fa-copy"></i>';
                        }, 2000);
                    }
                });
            } else {
                itemEmail.style.display = 'none';
            }

            // External Application URL
            const itemUrl = document.getElementById('itemUrl');
            const btnExternalUrl = document.getElementById('btnExternalUrl');
            if (item.application_url) {
                btnExternalUrl.href = item.application_url;
                itemUrl.style.display = 'block';
            } else {
                itemUrl.style.display = 'none';
            }

            // Contact Person
            const itemContactPerson = document.getElementById('itemContactPerson');
            const textContactPerson = document.getElementById('textContactPerson');
            if (item.contact_person) {
                textContactPerson.textContent = item.contact_person;
                itemContactPerson.style.display = 'block';
            } else {
                itemContactPerson.style.display = 'none';
            }

            // Contact Phone
            const itemContactPhone = document.getElementById('itemContactPhone');
            const linkContactPhone = document.getElementById('linkContactPhone');
            if (item.contact_phone) {
                linkContactPhone.href = `tel:${item.contact_phone.replace(/[^0-9+]/g, '')}`;
                linkContactPhone.textContent = item.contact_phone;
                itemContactPhone.style.display = 'block';
            } else {
                itemContactPhone.style.display = 'none';
            }

            // Application Instructions
            const itemInstructions = document.getElementById('itemInstructions');
            const textInstructions = document.getElementById('textInstructions');
            if (item.application_instructions) {
                textInstructions.textContent = item.application_instructions;
                itemInstructions.style.display = 'block';
            } else {
                itemInstructions.style.display = 'none';
            }
        }

        // 5. Specs Table (Only display non-empty fields)
        const specsTable = document.getElementById('specsTable');
        specsTable.innerHTML = '';

        const addSpecRow = (icon, label, value, isHtml = false) => {
            if (!value) return;
            const row = document.createElement('div');
            row.className = 'id-spec-row';
            row.innerHTML = `
                <span class="id-spec-label"><i class="${icon}"></i> ${escapeHtml(label)}</span>
                <span class="id-spec-value">${isHtml ? value : escapeHtml(value)}</span>
            `;
            specsTable.appendChild(row);
        };

        addSpecRow('fa-solid fa-layer-group', 'Category', item.category);
        addSpecRow('fa-solid fa-laptop-code', 'Work Mode', item.work_mode);
        addSpecRow('fa-solid fa-location-dot', 'Location', item.location);
        addSpecRow('fa-regular fa-clock', 'Duration', item.duration);

        if (isPast) {
            if (item.internship_period) {
                addSpecRow('fa-regular fa-calendar', 'Internship Period', item.internship_period);
            }
            addSpecRow('fa-solid fa-box-archive', 'Status', '<span class="ic-closed-badge"><i class="fa-solid fa-box-archive"></i> Closed</span>', true);
        } else {
            addSpecRow('fa-solid fa-wallet', 'Stipend', formatStipendDisplay(item.stipend_type, item.stipend_amount));
            if (item.openings && parseInt(item.openings, 10) > 0) {
                addSpecRow('fa-solid fa-users', 'Openings', item.openings);
            }
            if (item.start_date) {
                addSpecRow('fa-regular fa-calendar-check', 'Start Date', formatDate(item.start_date));
            }
            if (item.application_deadline) {
                const dlValueHtml = `${escapeHtml(formatDate(item.application_deadline))} <span class="deadline-badge ${dlInfo.badgeClass}" style="margin-left: 0.5rem; vertical-align: middle;"><i class="${dlInfo.icon}"></i> ${escapeHtml(dlInfo.label)}</span>`;
                addSpecRow('fa-regular fa-calendar-xmark', 'Application Deadline', dlValueHtml, true);
            }
        }

        if (item.published_at || item.created_at) {
            addSpecRow('fa-regular fa-calendar', 'Posted On', formatDate(item.published_at || item.created_at));
        }

        // Show container
        container.style.display = 'block';
    }

    loadDetail();
});
