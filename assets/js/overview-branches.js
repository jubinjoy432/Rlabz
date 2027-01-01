/**
 * RLabZ Introduction & Long Horizontal Showcase Slider
 * - Smooth normal horizontal sliding (zero overlapping transitions)
 * - Slow calm auto-scrolling (~6.5s interval, 1.1s glide, pauses on hover/focus)
 * - High-contrast active numbered dock highlight + filling progress indicator
 * - Supports 0, 1, 2, or 3+ images per branch/phase cleanly
 */
(function () {
    const API_URL = 'admin/api/overview_branches.php?action=public';
    const SLIDE_INTERVAL_MS = 3800;

    function esc(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    function encodeAssetPath(url) {
        if (!url) return '';
        if (/^https?:\/\//i.test(url)) return url;
        return url.split('/').map((seg) => encodeURIComponent(seg)).join('/');
    }

    function buildHighlightsHtml(highlightsRaw) {
        if (!highlightsRaw || !highlightsRaw.trim()) return '';
        const tags = highlightsRaw.split(',').map((t) => t.trim()).filter(Boolean).slice(0, 4);
        if (!tags.length) return '';
        return `<div class="rlabz-slide-tags">${tags.map((t) => `<span>${esc(t)}</span>`).join('')}</div>`;
    }

    function getSlideImages(item) {
        if (Array.isArray(item.images) && item.images.length) {
            return item.images
                .map((im) => (typeof im === 'string' ? im : im.image_url || ''))
                .map((u) => u.trim())
                .filter(Boolean)
                .slice(0, 4);
        }
        if (item.image_url && item.image_url.trim()) {
            return [item.image_url.trim()];
        }
        return [];
    }

    function buildMediaHtml(item, imgs) {
        if (!imgs.length) return '';
        const countClass = imgs.length === 1 ? 'media-count-1' : (imgs.length === 2 ? 'media-count-2' : 'media-count-multi');
        const tiles = imgs.map((rawUrl, idx) => {
            const src = encodeAssetPath(rawUrl);
            return `
                <div class="rlabz-slide-image-frame">
                    <img src="${esc(src)}"
                         alt="${esc(item.title)} image ${idx + 1}"
                         loading="lazy"
                         decoding="async"
                         onerror="window.rlabzHandleBranchImgErr && window.rlabzHandleBranchImgErr(this);">
                </div>
            `;
        }).join('');

        return `
            <div class="rlabz-slide-media-col">
                <div class="rlabz-media-grid ${countClass}">
                    ${tiles}
                </div>
            </div>
        `;
    }

    window.rlabzHandleBranchImgErr = function (imgEl) {
        const frame = imgEl.closest('.rlabz-slide-image-frame');
        const grid = imgEl.closest('.rlabz-media-grid');
        const slide = imgEl.closest('.rlabz-showcase-slide');
        if (frame) frame.remove();
        if (!grid || !slide) return;
        const remaining = grid.querySelectorAll('.rlabz-slide-image-frame').length;
        grid.classList.remove('media-count-1', 'media-count-2', 'media-count-multi');
        if (remaining === 0) {
            const mediaCol = slide.querySelector('.rlabz-slide-media-col');
            if (mediaCol) mediaCol.remove();
            slide.classList.remove('has-image');
            slide.classList.add('is-text-only');
        } else if (remaining === 1) {
            grid.classList.add('media-count-1');
        } else if (remaining === 2) {
            grid.classList.add('media-count-2');
        } else {
            grid.classList.add('media-count-multi');
        }
    };

    function buildSlideHtml(item, index, isClone) {
        const num = String(index + 1).padStart(2, '0');
        const imgs = getSlideImages(item);
        const hasImg = imgs.length > 0;
        const taglineHtml = item.tagline ? `<div class="rlabz-slide-tagline">${esc(item.tagline)}</div>` : '';
        const highlightsHtml = buildHighlightsHtml(item.highlights || '');
        const mediaHtml = buildMediaHtml(item, imgs);

        return `
            <article class="rlabz-showcase-slide ${hasImg ? 'has-image' : 'is-text-only'}"
                     data-slide-index="${index}"
                     ${isClone ? 'aria-hidden="true"' : ''}>
                <div class="rlabz-slide-text-col">
                    <span class="rlabz-slide-eyebrow">${num} &middot; ${esc(item.branch_key || 'RLabZ')}</span>
                    <h3 class="rlabz-slide-title">${esc(item.title)}</h3>
                    ${taglineHtml}
                    <p class="rlabz-slide-desc">${esc(item.description)}</p>
                    ${highlightsHtml}
                </div>
                ${mediaHtml}
            </article>
        `;
    }

    function shortTabTitle(title) {
        const t = (title || '').trim();
        if (t.toLowerCase().startsWith('origin')) return 'Origin (2013)';
        return t;
    }

    function initLongCardShowcase(branches) {
        const showcase = document.getElementById('rlabzBranchesShowcase');
        const card = document.getElementById('rlabzShowcaseCard');
        const stage = document.getElementById('rlabzBranchesStage');
        const track = document.getElementById('rlabzBranchesTrack');
        const pager = document.getElementById('rlabzBranchesPager');
        const prevBtn = document.getElementById('rlabzBranchPrev');
        const nextBtn = document.getElementById('rlabzBranchNext');

        if (!showcase || !card || !stage || !track) return;

        if (!branches.length) {
            showcase.style.display = 'none';
            return;
        }
        showcase.style.display = '';

        const total = branches.length;
        const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const canSlide = total > 1;

        let slidesHtml = '';
        for (let i = 0; i < total; i++) {
            slidesHtml += buildSlideHtml(branches[i], i, false);
        }
        if (canSlide) {
            slidesHtml += buildSlideHtml(branches[0], 0, true);
        }
        track.innerHTML = slidesHtml;

        if (pager) {
            if (canSlide) {
                pager.style.display = 'flex';
                pager.innerHTML = branches.map((b, i) => {
                    const num = String(i + 1).padStart(2, '0');
                    return `
                        <button type="button"
                                class="rlabz-branch-pager-item ${i === 0 ? 'is-active' : ''}"
                                data-target-index="${i}"
                                title="${esc(b.title)}"
                                aria-label="Go to ${esc(b.title)}">
                            <span class="rlabz-pager-num">${num}</span>
                            <span class="rlabz-pager-name">${esc(shortTabTitle(b.title))}</span>
                            <span class="rlabz-pager-track-line"><span class="rlabz-pager-track-fill"></span></span>
                        </button>
                    `;
                }).join('');
            } else {
                pager.style.display = 'none';
            }
        }

        if (prevBtn) prevBtn.style.display = canSlide ? '' : 'none';
        if (nextBtn) nextBtn.style.display = canSlide ? '' : 'none';

        if (!canSlide) {
            track.style.transform = 'translate3d(0, 0, 0)';
            return;
        }

        let currentPos = 0; // 0 .. total (total is clone of index 0)
        let isAnimating = false;
        let isPaused = false;
        let elapsedMs = 0;
        let lastFrameTime = performance.now();
        let touchStartX = 0;
        let touchStartY = 0;
        let safetyTimer = null;

        function getLogicalIndex() {
            return ((currentPos % total) + total) % total;
        }

        function syncPagerUI(progressRatio) {
            if (!pager) return;
            const logical = getLogicalIndex();
            const items = pager.querySelectorAll('.rlabz-branch-pager-item');
            for (let i = 0; i < items.length; i++) {
                const btn = items[i];
                const isAct = i === logical;
                if (isAct) {
                    btn.classList.add('is-active');
                    btn.setAttribute('aria-current', 'true');
                } else {
                    btn.classList.remove('is-active');
                    btn.removeAttribute('aria-current');
                }
                const fill = btn.querySelector('.rlabz-pager-track-fill');
                if (fill) {
                    fill.style.transform = isAct ? `scaleX(${Math.min(1, Math.max(0, progressRatio))})` : 'scaleX(0)';
                }
            }
        }

        function applyPosition(pos, animate) {
            track.style.transition = (animate && !prefersReduced)
                ? 'transform 0.7s cubic-bezier(0.22, 1, 0.36, 1)'
                : 'none';
            track.style.transform = `translate3d(${-pos * 100}%, 0, 0)`;
        }

        function finalizeTransition() {
            clearTimeout(safetyTimer);
            isAnimating = false;
            if (currentPos >= total) {
                currentPos = 0;
                applyPosition(0, false);
            }
        }

        function goTo(targetPos) {
            if (isAnimating) return;
            currentPos = targetPos;
            elapsedMs = 0;
            syncPagerUI(prefersReduced ? 1 : 0);

            if (prefersReduced) {
                if (currentPos >= total) currentPos = 0;
                applyPosition(currentPos, false);
                syncPagerUI(1);
                return;
            }

            isAnimating = true;
            applyPosition(currentPos, true);
            clearTimeout(safetyTimer);
            safetyTimer = setTimeout(finalizeTransition, 780);
        }

        function nextSlide() {
            if (isAnimating) return;
            goTo(currentPos + 1);
        }

        function prevSlide() {
            if (isAnimating) return;
            if (currentPos <= 0) {
                applyPosition(total, false);
                track.getBoundingClientRect();
                currentPos = total;
                goTo(total - 1);
            } else {
                goTo(currentPos - 1);
            }
        }

        track.addEventListener('transitionend', (e) => {
            if (e.target === track && e.propertyName === 'transform') {
                finalizeTransition();
            }
        });

        function timerLoop(now) {
            const dt = Math.min(100, Math.max(0, now - lastFrameTime));
            lastFrameTime = now;

            if (!prefersReduced && !isPaused && !isAnimating) {
                elapsedMs += dt;
                syncPagerUI(elapsedMs / SLIDE_INTERVAL_MS);
                if (elapsedMs >= SLIDE_INTERVAL_MS) {
                    nextSlide();
                }
            }
            requestAnimationFrame(timerLoop);
        }

        applyPosition(0, false);
        syncPagerUI(prefersReduced ? 1 : 0);
        requestAnimationFrame(timerLoop);

        card.addEventListener('mouseenter', () => { isPaused = true; });
        card.addEventListener('mouseleave', () => { isPaused = false; });
        card.addEventListener('focusin', () => { isPaused = true; });
        card.addEventListener('focusout', () => { isPaused = false; });

        if (prevBtn) prevBtn.addEventListener('click', prevSlide);
        if (nextBtn) nextBtn.addEventListener('click', nextSlide);

        if (pager) {
            pager.querySelectorAll('.rlabz-branch-pager-item').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const idx = Number(btn.getAttribute('data-target-index'));
                    if (Number.isNaN(idx) || idx === getLogicalIndex()) {
                        elapsedMs = 0;
                        syncPagerUI(0);
                        return;
                    }
                    isAnimating = false;
                    goTo(idx);
                });
            });
        }

        stage.addEventListener('touchstart', (e) => {
            if (!e.touches || !e.touches[0]) return;
            touchStartX = e.touches[0].clientX;
            touchStartY = e.touches[0].clientY;
            isPaused = true;
        }, { passive: true });

        stage.addEventListener('touchend', (e) => {
            isPaused = false;
            if (!e.changedTouches || !e.changedTouches[0]) return;
            const dx = e.changedTouches[0].clientX - touchStartX;
            const dy = e.changedTouches[0].clientY - touchStartY;
            if (Math.abs(dx) > 42 && Math.abs(dx) > Math.abs(dy)) {
                if (dx < 0) nextSlide();
                else prevSlide();
            }
        }, { passive: true });
    }

    async function loadIntroAndBranches() {
        const headingEl = document.getElementById('rlabzIntroHeading');
        const estEl = document.getElementById('rlabzIntroEst');
        const descEl = document.getElementById('rlabzIntroDesc');

        if (!document.getElementById('rlabzBranchesShowcase')) return;

        try {
            const res = await fetch(API_URL, { cache: 'no-store' });
            const data = await res.json();

            if (data.success && data.introduction) {
                const intro = data.introduction;
                if (headingEl && intro.headline) headingEl.textContent = intro.headline;
                if (estEl && intro.milestone_label) estEl.textContent = intro.milestone_label;
                if (descEl && intro.intro_summary) descEl.textContent = intro.intro_summary;
            }

            if (data.success && Array.isArray(data.branches)) {
                initLongCardShowcase(data.branches);
            }
        } catch (err) {
            console.warn('Could not load RLabZ showcase dynamically:', err);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', loadIntroAndBranches);
    } else {
        loadIntroAndBranches();
    }
})();
