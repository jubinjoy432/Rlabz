/**
 * RLabZ Dynamic Three-Column Alternating Vertical Scrolling Gallery
 * Fetches visible images from admin/api/gallery.php?action=public_list
 * Display modes:
 *   0 images   -> Section remains hidden
 *   1-5 images -> Clean static non-repetitive grid
 *   6-8 images -> Distributed across columns with smooth scrolling
 *   9+ images  -> Full alternating 3-column infinite vertical marquee
 */
(function () {
    'use strict';

    const API_URL = 'admin/api/gallery.php?action=public_list';
    const FALLBACK_SRC = 'assets/images/logo1.png';

    let galleryImages = [];
    let currentColCount = 0;

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getTargetColumnCount() {
        const w = window.innerWidth;
        if (w <= 480) return 1;
        if (w <= 768) return 2;
        return 3;
    }

    function createCardHtml(item, idx) {
        const title = escapeHtml(item.title || '');
        const caption = escapeHtml(item.caption || '');
        const altText = title || caption || 'RLabZ Gallery Moment';
        const hasOverlay = Boolean(title || caption);

        return `
            <figure class="rlabz-gallery-card" data-gallery-idx="${idx}" tabindex="0" role="button" aria-label="View ${altText}">
                <img
                    src="${escapeHtml(item.image_url)}"
                    alt="${altText}"
                    loading="lazy"
                    decoding="async"
                    onerror="this.onerror=null; this.src='${FALLBACK_SRC}'; this.classList.add('is-fallback');"
                >
                ${hasOverlay ? `
                    <figcaption class="rlabz-gallery-overlay">
                        ${title ? `<span class="rlabz-gallery-card-title">${title}</span>` : ''}
                        ${caption ? `<span class="rlabz-gallery-card-caption">${caption}</span>` : ''}
                    </figcaption>
                ` : ''}
            </figure>
        `;
    }

    function renderStaticLayout(mount) {
        const count = galleryImages.length;
        const colsClass = count === 1 ? 'cols-1' : (count === 2 || count === 4 ? 'cols-2' : 'cols-3');
        mount.innerHTML = `
            <div class="rlabz-gallery-static-grid ${colsClass}">
                ${galleryImages.map((img, i) => createCardHtml(img, i)).join('')}
            </div>
        `;
    }

    function renderMarqueeLayout(mount, numCols) {
        const columns = Array.from({ length: numCols }, () => []);
        galleryImages.forEach((img, i) => {
            columns[i % numCols].push({ item: img, origIdx: i });
        });

        const stageClass = galleryImages.length < 9 ? 'rlabz-gallery-marquee-stage is-compact' : 'rlabz-gallery-marquee-stage';
        const colHtml = columns.map((colItems, colIdx) => {
            // Ensure each base group has at least 3 cards so -50% loop covers full stage height cleanly without gaps
            let groupItems = colItems.slice();
            while (groupItems.length > 0 && groupItems.length < 3) {
                groupItems = groupItems.concat(colItems);
            }

            const dirClass = (colIdx % 2 === 0) ? 'dir-down' : 'dir-up';
            // Slow, comfortable pace scaled gently to track length
            const durationSec = Math.max(26, groupItems.length * 9 + colIdx * 3);
            const groupMarkup = groupItems.map(entry => createCardHtml(entry.item, entry.origIdx)).join('');

            return `
                <div class="rlabz-gallery-col">
                    <div class="rlabz-gallery-track ${dirClass}" style="--marquee-duration: ${durationSec}s;">
                        <div class="rlabz-gallery-group">
                            ${groupMarkup}
                        </div>
                        <div class="rlabz-gallery-group" aria-hidden="true">
                            ${groupMarkup}
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        mount.innerHTML = `<div class="${stageClass}" style="--gallery-cols: ${numCols};">${colHtml}</div>`;
    }

    function setupLightbox(section) {
        let modal = document.getElementById('rlabzGalleryLightbox');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'rlabzGalleryLightbox';
            modal.className = 'rlabz-gallery-lightbox';
            modal.setAttribute('role', 'dialog');
            modal.setAttribute('aria-modal', 'true');
            modal.innerHTML = `
                <button type="button" class="rlabz-glb-close" aria-label="Close lightbox"><i class="fa-solid fa-xmark"></i></button>
                <button type="button" class="rlabz-glb-nav rlabz-glb-prev" aria-label="Previous photo"><i class="fa-solid fa-chevron-left"></i></button>
                <button type="button" class="rlabz-glb-nav rlabz-glb-next" aria-label="Next photo"><i class="fa-solid fa-chevron-right"></i></button>
                <div class="rlabz-glb-content">
                    <img src="" alt="Gallery Photo" id="rlabzGlbImg">
                    <div class="rlabz-glb-caption" id="rlabzGlbCaption" style="display: none;"></div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        const glbImg = document.getElementById('rlabzGlbImg');
        const glbCap = document.getElementById('rlabzGlbCaption');
        const closeBtn = modal.querySelector('.rlabz-glb-close');
        const prevBtn = modal.querySelector('.rlabz-glb-prev');
        const nextBtn = modal.querySelector('.rlabz-glb-next');
        let activeIdx = 0;

        function showPhoto(idx) {
            if (!galleryImages.length) return;
            activeIdx = (idx + galleryImages.length) % galleryImages.length;
            const current = galleryImages[activeIdx];
            glbImg.src = current.image_url;
            glbImg.alt = current.title || current.caption || 'RLabZ Photo';
            glbImg.onerror = function () {
                this.onerror = null;
                this.src = FALLBACK_SRC;
            };
            const text = [current.title, current.caption].filter(Boolean).join(' — ');
            if (text) {
                glbCap.textContent = text;
                glbCap.style.display = 'block';
            } else {
                glbCap.style.display = 'none';
            }
            const multi = galleryImages.length > 1;
            prevBtn.style.display = multi ? 'flex' : 'none';
            nextBtn.style.display = multi ? 'flex' : 'none';
        }

        function openLightbox(idx) {
            showPhoto(idx);
            modal.classList.add('active');
            section.classList.add('lightbox-paused');
        }

        function closeLightbox() {
            modal.classList.remove('active');
            section.classList.remove('lightbox-paused');
        }

        if (!section.dataset.lightboxBound) {
            section.dataset.lightboxBound = '1';
            section.addEventListener('click', (e) => {
                const card = e.target.closest('.rlabz-gallery-card');
                if (!card) return;
                const idx = parseInt(card.getAttribute('data-gallery-idx'), 10);
                if (!isNaN(idx)) openLightbox(idx);
            });
            section.addEventListener('keydown', (e) => {
                if (e.key !== 'Enter' && e.key !== ' ') return;
                const card = e.target.closest('.rlabz-gallery-card');
                if (!card) return;
                e.preventDefault();
                const idx = parseInt(card.getAttribute('data-gallery-idx'), 10);
                if (!isNaN(idx)) openLightbox(idx);
            });
        }

        closeBtn.onclick = closeLightbox;
        prevBtn.onclick = (e) => { e.stopPropagation(); showPhoto(activeIdx - 1); };
        nextBtn.onclick = (e) => { e.stopPropagation(); showPhoto(activeIdx + 1); };
        modal.onclick = (e) => {
            if (e.target === modal || e.target.closest('.rlabz-glb-close')) closeLightbox();
        };
        document.addEventListener('keydown', (e) => {
            if (!modal.classList.contains('active')) return;
            if (e.key === 'Escape') closeLightbox();
            if (e.key === 'ArrowLeft' && galleryImages.length > 1) showPhoto(activeIdx - 1);
            if (e.key === 'ArrowRight' && galleryImages.length > 1) showPhoto(activeIdx + 1);
        });
    }

    function renderGallery() {
        const section = document.getElementById('rlabzGallerySection');
        const mount = document.getElementById('rlabzGalleryMount');
        if (!section || !mount) return;

        if (!galleryImages.length) {
            section.style.display = 'none';
            return;
        }

        section.style.display = 'block';
        const targetCols = getTargetColumnCount();
        currentColCount = targetCols;

        if (galleryImages.length < 6) {
            renderStaticLayout(mount);
        } else {
            renderMarqueeLayout(mount, targetCols);
        }

        setupLightbox(section);
    }

    async function initGallery() {
        const section = document.getElementById('rlabzGallerySection');
        if (!section) return;

        try {
            const res = await fetch(API_URL);
            const data = await res.json();
            if (data && data.success && Array.isArray(data.images) && data.images.length > 0) {
                galleryImages = data.images;
                renderGallery();

                let resizeTimer;
                window.addEventListener('resize', () => {
                    clearTimeout(resizeTimer);
                    resizeTimer = setTimeout(() => {
                        const nextCols = getTargetColumnCount();
                        if (nextCols !== currentColCount && galleryImages.length >= 6) {
                            renderGallery();
                        }
                    }, 180);
                });
            } else {
                section.style.display = 'none';
            }
        } catch (err) {
            section.style.display = 'none';
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initGallery);
    } else {
        initGallery();
    }
})();
