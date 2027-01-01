// --- Initialize Lenis Smooth Scrolling ---
if (typeof Lenis !== 'undefined') {
    const lenis = new Lenis({
        duration: 1.2,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)), // standard easing
        direction: 'vertical',
        gestureDirection: 'vertical',
        smooth: true,
        smoothTouch: false, // Turned off to prevent conflict with normalizeScroll
        touchMultiplier: 2,
    });

    lenis.on('scroll', ScrollTrigger.update);

    gsap.ticker.add((time) => {
        lenis.raf(time * 1000);
    });

    gsap.ticker.lagSmoothing(0);

    window.lenis = lenis;
    window.isMobileLenisKilled = false;
    let isMobileLenisKilled = false;

    // Forces scroll onto the main thread on mobile to eliminate compositor divergence 
    // and prevents URL bar height jumping which destroys 100vh canvas alignment
    if (window.innerWidth <= 992) {
        ScrollTrigger.normalizeScroll(true);
        // Completely destroy Lenis loop on mobile because it creates event-loop 
        // feedback vibrations when fighting GSAP's normalizeScroll
        lenis.destroy();
        isMobileLenisKilled = true;
        window.isMobileLenisKilled = true;
    }

    window.getAnchorScrollTargetY = function (href, targetElement, applyNavOffset) {
        if (href === '#what-we-do' && window.rlabzBentoScrollTrigger) {
            const st = window.rlabzBentoScrollTrigger;
            if (typeof st.start === 'number' && typeof st.end === 'number' && st.end > st.start) {
                return Math.round(st.start + (st.end - st.start) * 0.96);
            }
        }
        if (!targetElement) return 0;
        const rectTop = targetElement.getBoundingClientRect().top + window.scrollY;
        if (!applyNavOffset) return rectTop;
        const nav = document.querySelector('.premium-nav');
        const navOffset = nav ? nav.offsetHeight + 12 : 0;
        return Math.max(0, rectTop - navOffset);
    };

    // Smooth scroll for nav anchor links using Lenis instead of CSS scroll-behavior
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const href = this.getAttribute('href');

            if (isMobileLenisKilled) {
                // Fallback to native smooth scrolling for anchor links on mobile
                if (href === '#') {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    const target = document.querySelector(href);
                    if (target) {
                        const top = window.getAnchorScrollTargetY(href, target, false);
                        window.scrollTo({ top, behavior: 'smooth' });
                    }
                }
            } else {
                if (href === '#') {
                    lenis.scrollTo(0);
                } else {
                    const target = document.querySelector(href);
                    if (target) {
                        const top = window.getAnchorScrollTargetY(href, target, false);
                        lenis.scrollTo(top);
                    }
                }
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    // --- Sliding Pill Navbar Animation ---
    const navLinksContainer = document.querySelector('.nav-links-container');
    const links = document.querySelectorAll('.nav-link');
    const pill = document.querySelector('.sliding-pill');

    if (navLinksContainer && links.length && pill) {
        let activeLink = document.querySelector('.nav-link.active') || links[0];

        function updatePill(link) {
            if (!link) return;
            const linkRect = link.getBoundingClientRect();
            const containerRect = navLinksContainer.getBoundingClientRect();

            pill.style.width = `${linkRect.width}px`;
            pill.style.left = `${linkRect.left - containerRect.left}px`;
        }

        // Initialize pill position (timeout ensures fonts/layout have loaded)
        setTimeout(() => updatePill(activeLink), 50);

        window.addEventListener('resize', () => {
            updatePill(document.querySelector('.nav-link.active') || links[0]);
        });

        // Track active class changes caused by ScrollSpy down the page
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.attributeName === 'class' && mutation.target.classList.contains('active')) {
                    activeLink = mutation.target;
                    // Only forcefully move pill if user isn't actively hovering somewhere else
                    if (!navLinksContainer.matches(':hover')) {
                        updatePill(activeLink);
                    }
                }
            });
        });

        links.forEach(link => {
            observer.observe(link, { attributes: true });

            link.addEventListener('mouseenter', () => updatePill(link));

            link.addEventListener('click', () => {
                links.forEach(l => l.classList.remove('active'));
                link.classList.add('active');
                activeLink = link;
                updatePill(link);
            });
        });

        navLinksContainer.addEventListener('mouseleave', () => {
            activeLink = document.querySelector('.nav-link.active') || links[0];
            updatePill(activeLink);
        });
    }

    // --- Mobile Menu Toggle ---
    const menuToggleBtn = document.querySelector('.menu-toggle-btn');
    if (menuToggleBtn && navLinksContainer) {
        menuToggleBtn.addEventListener('click', () => {
            menuToggleBtn.classList.toggle('open');
            navLinksContainer.classList.toggle('open');
        });

        // Close mobile menu when a link is clicked
        links.forEach(link => {
            link.addEventListener('click', () => {
                menuToggleBtn.classList.remove('open');
                navLinksContainer.classList.remove('open');
            });
        });
    }

    // --- Entrance Animations ---
    const devices = document.querySelectorAll('.device');
    // Small delay to ensure styles are ready
    setTimeout(() => {
        devices.forEach(device => {
            device.classList.add('animate-in');
        });
    }, 100);

    // --- Hero Slider & Typing Logic ---
    const slides = document.querySelectorAll('.slide');
    const dots = document.querySelectorAll('.slider-dot');
    const visual = document.querySelector('.hero-blue-visual');
    let currentSlide = 0;

    // Typing Effect Setup
    const heroTitles = document.querySelectorAll('.hero-blue-title');
    heroTitles.forEach(title => {
        const typeTarget = title.querySelector('.typing-word');
        if (typeTarget) {
            title.dataset.typeWord = typeTarget.innerHTML.trim();
            typeTarget.innerHTML = '';
        }
    });

    let typingTimeout;
    let heroVisible = false;

    function typeTitle(titleElement) {
        if (!titleElement) return;
        clearTimeout(typingTimeout);

        const typeTarget = titleElement.querySelector('.typing-word');
        if (!typeTarget) return;

        const wordToType = titleElement.dataset.typeWord || '';
        typeTarget.innerHTML = '';
        let charIndex = 0;

        function revealCta() {
            const slide = titleElement.closest('.slide');
            if (slide) {
                const cta = slide.querySelector('.hero-blue-cta');
                if (cta) cta.classList.add('revealed');
            }
        }

        // Hide CTA when typing starts
        const slide = titleElement.closest('.slide');
        if (slide) {
            const cta = slide.querySelector('.hero-blue-cta');
            if (cta) cta.classList.remove('revealed');
        }

        function typeWriter() {
            if (charIndex < wordToType.length) {
                typeTarget.innerHTML = wordToType.substring(0, charIndex + 1) + '<span class="typing-cursor">|</span>';
                charIndex++;
                typingTimeout = setTimeout(typeWriter, 900);
            } else {
                typeTarget.innerHTML = wordToType;
                setTimeout(revealCta, 400); // delay after typing finishes before button appears
            }
        }
        typingTimeout = setTimeout(typeWriter, 1500); // 1.5s delay before typing starts
    }

    const heroSection = document.getElementById('hero-blue');
    if (heroSection) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting && !heroVisible) {
                    heroVisible = true;
                    // Type the active slide's title
                    const activeSlide = heroSection.querySelector('.slide.active');
                    if (activeSlide) {
                        const title = activeSlide.querySelector('.hero-blue-title');
                        typeTitle(title);
                    }
                }
            });
        }, { threshold: 0.3 });
        observer.observe(heroSection);
    }

    function goToSlide(index) {
        // Update Text Slides
        slides.forEach(slide => slide.classList.remove('active'));
        if (slides[index]) {
            slides[index].classList.add('active');
            if (heroVisible) {
                const title = slides[index].querySelector('.hero-blue-title');
                typeTitle(title);
            }
        }

        // Update Dots
        dots.forEach(dot => dot.classList.remove('active'));
        if (dots[index]) dots[index].classList.add('active');

        // Update Visual State (Alignment of Devices)
        if (visual) {
            if (index === 1) {
                visual.classList.add('state-aligned');
            } else {
                visual.classList.remove('state-aligned');
            }
        }
        currentSlide = index;
    }

    // Dot Click Events
    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            goToSlide(index);
        });
    });

    // --- 3D Card Tilt Effect ---
    // (Existing card tilt logic...)

    // --- Product Showcase Parallax ---
    const showcaseContainer = document.querySelector('.showcase-container');
    const showcaseStage = document.querySelector('.showcase-stage');

    if (showcaseContainer && showcaseStage) {
        // Optimization: Cache elements to avoid querying DOM on every frame
        const parallaxElements = document.querySelectorAll('.device, .floating-badge');
        let showcaseTicking = false;
        let sClientX = 0, sClientY = 0;
        let sRect = null;

        const updateShowcaseParallax = () => {
            if (!sRect) sRect = showcaseContainer.getBoundingClientRect();
            const x = sClientX - sRect.left;
            const y = sClientY - sRect.top;

            const centerX = sRect.width / 2;
            const centerY = sRect.height / 2;

            // Rotate stage based on mouse position
            const rotateX = ((y - centerY) / centerY) * -5; // Max 5deg tilt
            const rotateY = ((x - centerX) / centerX) * 5;

            showcaseStage.style.transform = `rotateX(${rotateX}deg) rotateY(${rotateY}deg)`;

            // Parallax for individual elements
            parallaxElements.forEach(el => {
                const speed = parseFloat(el.getAttribute('data-speed')) || 2;
                const moveX = ((x - centerX) / centerX) * speed * -1;
                const moveY = ((y - centerY) / centerY) * speed * -1;

                el.style.setProperty('--parallax-x', `${moveX}px`);
                el.style.setProperty('--parallax-y', `${moveY}px`);
            });
            showcaseTicking = false;
        };

        showcaseContainer.addEventListener('mouseenter', () => {
            sRect = showcaseContainer.getBoundingClientRect();
        });

        showcaseContainer.addEventListener('mousemove', (e) => {
            sClientX = e.clientX;
            sClientY = e.clientY;
            if (!showcaseTicking) {
                showcaseTicking = true;
                requestAnimationFrame(updateShowcaseParallax);
            }
        }, { passive: true });

        showcaseContainer.addEventListener('mouseleave', () => {
            showcaseTicking = false;
            sRect = null;
            showcaseStage.style.transform = 'rotateX(0) rotateY(0)';
            parallaxElements.forEach(el => {
                el.style.setProperty('--parallax-x', '0px');
                el.style.setProperty('--parallax-y', '0px');
            });
        });
    }
    const cards = document.querySelectorAll('.card');

    cards.forEach(card => {
        let cardTicking = false;
        let cx = 0, cy = 0;
        let cRect = null;

        card.addEventListener('mouseenter', () => {
            cRect = card.getBoundingClientRect();
            setActiveCard(card);
        });

        card.addEventListener('mousemove', (e) => {
            cx = e.clientX;
            cy = e.clientY;
            if (!cardTicking) {
                cardTicking = true;
                requestAnimationFrame(() => {
                    if (!cRect) cRect = card.getBoundingClientRect();
                    const x = cx - cRect.left;
                    const y = cy - cRect.top;

                    const rotateX = (y - cRect.height / 2) / -20;
                    const rotateY = (x - cRect.width / 2) / 20;

                    card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale(1.02)`;

                    // Set CSS variables for spotlight effect
                    card.style.setProperty('--mouse-x', `${x}px`);
                    card.style.setProperty('--mouse-y', `${y}px`);
                    cardTicking = false;
                });
            }
        }, { passive: true });

        card.addEventListener('mouseleave', () => {
            cardTicking = false;
            cRect = null;
            card.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) scale(1)';
            setActiveCard(null);
        });
    });

    // --- ENHANCED AMBIENT PARTICLES ---
    // === ENHANCED AMBIENT PARTICLES (REFACTORED) ===
    function initParticleCanvas(canvasId, sectionId, cardSelector) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        const section = document.getElementById(sectionId);
        if (!section) return;

        let width, height;
        let particles = [];
        let sparkles = [];
        let cardRects = [];
        let activeCardIndex = -1;
        let mouse = { x: -1000, y: -1000 };

        // Local cards for interaction
        const localCards = section.querySelectorAll(cardSelector);

        // Add hover listeners for interaction
        localCards.forEach((card, index) => {
            card.addEventListener('mouseenter', () => { activeCardIndex = index; });
            card.addEventListener('mouseleave', () => { activeCardIndex = -1; });
        });

        const CONFIG = {
            particleCount: 150, // Reduced for cleaner look
            colorBase: 'rgba(148, 163, 184, ', // Slate 400 (Light subtle dots)
            colorHighlight: 'rgba(59, 130, 246, ', // Blue 500 (Soft blue glow)
            colorAccent: 'rgba(203, 213, 225, ', // Slate 300 (Very light lines)
            connectionDist: 140,
            mouseRadius: 300,
        };

        function resize() {
            width = canvas.width = window.innerWidth;
            height = canvas.height = section.offsetHeight;
            updateCardRects();
            initParticles();
        }

        function updateCardRects() {
            const canvasRect = canvas.getBoundingClientRect();
            cardRects = Array.from(localCards).map(card => {
                const r = card.getBoundingClientRect();
                return {
                    x: r.left - canvasRect.left,
                    y: r.top - canvasRect.top,
                    w: r.width,
                    h: r.height,
                    cx: (r.left - canvasRect.left) + r.width / 2,
                    cy: (r.top - canvasRect.top) + r.height / 2
                };
            });
        }

        let pMouseTicking = false;
        let pClientX = -1000, pClientY = -1000;
        let cRect = null;

        section.addEventListener('mouseenter', () => {
            cRect = canvas.getBoundingClientRect();
        });

        section.addEventListener('mousemove', (e) => {
            pClientX = e.clientX;
            pClientY = e.clientY;
            if (!pMouseTicking) {
                pMouseTicking = true;
                requestAnimationFrame(() => {
                    if (!cRect) cRect = canvas.getBoundingClientRect();
                    mouse.x = pClientX - cRect.left;
                    mouse.y = pClientY - cRect.top;
                    pMouseTicking = false;
                });
            }
        }, { passive: true });

        section.addEventListener('mouseleave', () => {
            pMouseTicking = false;
            cRect = null;
            mouse.x = -1000;
            mouse.y = -1000;
        });

        class Particle {
            constructor() {
                this.init();
            }

            init() {
                this.x = Math.random() * width;
                this.y = Math.random() * height;
                this.baseVx = (Math.random() - 0.5) * 0.5;
                this.baseVy = (Math.random() - 0.5) * 0.5;
                this.ivx = 0;
                this.ivy = 0;
                this.size = Math.random() * 2.5 + 0.5;
                this.baseSize = this.size;
                this.excitement = 0;
                this.opacity = 0.6 + Math.random() * 0.4;
            }

            update() {
                const dx = mouse.x - this.x;
                const dy = mouse.y - this.y;
                const distMouse = Math.sqrt(dx * dx + dy * dy);

                if (distMouse < CONFIG.mouseRadius) {
                    this.ivx -= (dx / distMouse) * 0.02;
                    this.ivy -= (dy / distMouse) * 0.02;
                    this.excitement = Math.min(this.excitement + 0.02, 1);
                } else {
                    this.excitement = Math.max(this.excitement - 0.01, 0);
                }

                if (activeCardIndex !== -1 && cardRects[activeCardIndex]) {
                    const rect = cardRects[activeCardIndex];
                    const cdx = rect.cx - this.x;
                    const cdy = rect.cy - this.y;
                    const distCard = Math.sqrt(cdx * cdx + cdy * cdy);

                    if (distCard < 400) {
                        this.ivx += (cdx / distCard) * 0.005;
                        this.ivy += (cdy / distCard) * 0.005;
                        this.excitement = Math.min(this.excitement + 0.01, 0.9);
                    }
                }

                this.ivx *= 0.95;
                this.ivy *= 0.95;

                this.x += (this.baseVx + this.ivx) * (1 + this.excitement * 0.3);
                this.y += (this.baseVy + this.ivy) * (1 + this.excitement * 0.3);

                if (this.x < 0) this.x = width; if (this.x > width) this.x = 0;
                if (this.y < 0) this.y = height; if (this.y > height) this.y = 0;
            }

            draw() {
                const displaySize = this.size * (1 + this.excitement * 0.5);

                if (this.excitement > 0.4) {
                    ctx.beginPath();
                    ctx.arc(this.x, this.y, displaySize * 6, 0, Math.PI * 2);
                    const glowGradient = ctx.createRadialGradient(this.x, this.y, 0, this.x, this.y, displaySize * 6);
                    glowGradient.addColorStop(0, CONFIG.colorAccent + (this.excitement * 0.3) + ')');
                    glowGradient.addColorStop(1, CONFIG.colorAccent + '0)');
                    ctx.fillStyle = glowGradient;
                    ctx.fill();
                }

                ctx.beginPath();
                ctx.arc(this.x, this.y, displaySize, 0, Math.PI * 2);

                if (this.excitement > 0.1) {
                    ctx.fillStyle = CONFIG.colorHighlight + (0.4 + this.excitement * 0.6) + ')';
                    if (this.excitement > 0.5) {
                        ctx.shadowBlur = 8;
                        ctx.shadowColor = CONFIG.colorAccent + (this.excitement * 0.6) + ')';
                    }
                } else {
                    ctx.fillStyle = CONFIG.colorBase + (this.opacity * 0.4) + ')';
                }
                ctx.fill();
                ctx.shadowBlur = 0;
            }
        }

        class Sparkle {
            constructor(x, y) {
                this.x = x;
                this.y = y;
                this.vx = (Math.random() - 0.5) * 2;
                this.vy = -Math.random() * 2 - 1;
                this.life = 1;
                this.size = Math.random() * 2 + 1;
            }

            update() {
                this.x += this.vx;
                this.y += this.vy;
                this.life -= 0.015;
                this.vy += 0.02;
            }

            draw() {
                if (this.life <= 0) return;
                const alpha = this.life;
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                ctx.fillStyle = CONFIG.colorHighlight + (alpha * 0.9) + ')';
                ctx.shadowBlur = 6;
                ctx.shadowColor = CONFIG.colorAccent + (alpha * 0.7) + ')';
                ctx.fill();
                ctx.shadowBlur = 0;
            }

            isDead() { return this.life <= 0; }
        }

        function initParticles() {
            particles = [];
            for (let i = 0; i < CONFIG.particleCount; i++) {
                particles.push(new Particle());
            }
        }

        let _sk = false;
        function animate() {
            if (window.innerWidth < 768) { _sk = !_sk; if (_sk) { requestAnimationFrame(animate); return; } }
            ctx.clearRect(0, 0, width, height);

            if (activeCardIndex !== -1) {
                updateCardRects();
                if (Math.random() < 0.3) {
                    if (cardRects[activeCardIndex]) {
                        const rect = cardRects[activeCardIndex];
                        const pad = 8;
                        const edge = Math.floor(Math.random() * 4);
                        let sx, sy;
                        if (edge === 0) { sx = rect.cx - rect.w / 2 + Math.random() * rect.w; sy = rect.cy - rect.h / 2 - pad; }
                        else if (edge === 1) { sx = rect.cx + rect.w / 2 + pad; sy = rect.cy - rect.h / 2 + Math.random() * rect.h; }
                        else if (edge === 2) { sx = rect.cx - rect.w / 2 + Math.random() * rect.w; sy = rect.cy + rect.h / 2 + pad; }
                        else { sx = rect.cx - rect.w / 2 - pad; sy = rect.cy - rect.h / 2 + Math.random() * rect.h; }
                        sparkles.push(new Sparkle(sx, sy));
                    }
                }
            }

            particles.forEach((p, i) => {
                p.update();
                p.draw();

                const dxMouse = p.x - mouse.x;
                const dyMouse = p.y - mouse.y;
                const distMouse = Math.sqrt(dxMouse * dxMouse + dyMouse * dyMouse);
                if (distMouse < CONFIG.connectionDist * 1.5) {
                    ctx.beginPath();
                    ctx.moveTo(p.x, p.y);
                    ctx.lineTo(mouse.x, mouse.y);
                    ctx.strokeStyle = CONFIG.colorAccent + (1 - distMouse / (CONFIG.connectionDist * 1.5)) * 0.5 + ')';
                    ctx.lineWidth = 0.8;
                    ctx.stroke();
                }

                if (p.excitement < 0.5) {
                    for (let j = i + 1; j < particles.length; j++) {
                        const p2 = particles[j];
                        const dx = p.x - p2.x;
                        const dy = p.y - p2.y;
                        const dist = Math.sqrt(dx * dx + dy * dy);
                        if (dist < CONFIG.connectionDist) {
                            ctx.beginPath();
                            ctx.moveTo(p.x, p.y);
                            ctx.lineTo(p2.x, p2.y);
                            const alpha = (1 - dist / CONFIG.connectionDist) * 0.2;
                            ctx.strokeStyle = CONFIG.colorBase + alpha + ')';
                            ctx.lineWidth = 0.5;
                            ctx.stroke();
                        }
                    }
                }
            });

            // Optimized loop to avoid GC thrashing (reusing memory)
            for (let i = sparkles.length - 1; i >= 0; i--) {
                const s = sparkles[i];
                s.update();
                s.draw();
                if (s.isDead()) {
                    sparkles.splice(i, 1);
                }
            }

            if (isSectionVisible) {
                particleRafId = requestAnimationFrame(animate);
            }
        }

        let isSectionVisible = false;
        let particleRafId = null;

        const particleObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    if (!isSectionVisible) {
                        isSectionVisible = true;
                        particleRafId = requestAnimationFrame(animate);
                    }
                } else {
                    isSectionVisible = false;
                    if (particleRafId) {
                        cancelAnimationFrame(particleRafId);
                        particleRafId = null;
                    }
                }
            });
        }, { threshold: 0.05 });

        particleObserver.observe(section);

        let pResizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(pResizeTimer);
            pResizeTimer = setTimeout(resize, 150);
        }, { passive: true });
        setTimeout(() => { resize(); }, 100);
        setTimeout(() => { resize(); }, 500);
    }

    // Initialize Canvases
    initParticleCanvas('ambient-canvas', 'what-we-do', '.feature-card');
    // works-canvas particle system removed — replaced by ambient orb system in the new pj- section


    // Re-implement the entrance animation observer if needed
    // (Note: The original code used global 'cards' for this, which might have been empty or referring to something else.
    // If we want entrance animations for feature-cards, we should do it explicitly)
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.1 });

    // Observer for feature cards
    document.querySelectorAll('.feature-card').forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        card.style.transitionDelay = `${index * 0.1}s`;
        observer.observe(card);
    });

    // =========================================
    // GSAP SCROLL-DRIVEN BENTO ANIMATION
    // =========================================
    if (typeof gsap !== "undefined" && typeof ScrollTrigger !== "undefined") {
        gsap.registerPlugin(ScrollTrigger);

        // --- Proxy for Mobile WebGL Sync ---
        // Emits a perfectly synced 0-to-1 float for the Hero section's scroll
        ScrollTrigger.create({
            trigger: '#hero-blue',
            start: 'top top',
            end: 'bottom top',
            onUpdate: (self) => {
                window.heroScrollProgress = self.progress;
            }
        });

        const bentoSection = document.getElementById('what-we-do');
        const bentoGrid = document.querySelector('.feature-bento-grid');
        const centerDefault = document.querySelector('.bento-center-default');
        const centerBg = document.querySelector('.bento-center');
        const outerCards = [
            document.querySelector('.bento-top-left'),
            document.querySelector('.bento-top-right'),
            document.querySelector('.bento-bottom-left'),
            document.querySelector('.bento-bottom-right')
        ];

        if (bentoSection && bentoGrid) {
            const isMobile = window.innerWidth <= 992;

            // First, override the CSS transition from the observer above
            outerCards.forEach(card => {
                if (card) {
                    card.style.transition = 'none';
                }
            });

            // Make the center background initially transparent
            gsap.set(centerBg, { backgroundColor: 'transparent', boxShadow: 'none', zIndex: 100 });

            // Start the central text appropriately sized and positioned based on flow
            gsap.set(centerDefault, {
                position: isMobile ? "relative" : "absolute",
                top: isMobile ? "auto" : "30%", // Perfectly positions exactly above robot destination on desktop
                left: isMobile ? "auto" : "50%",
                xPercent: isMobile ? 0 : -50,
                yPercent: isMobile ? 0 : -50,
                // On mobile, allow a moderate initial scale factor to achieve the "hero shrink" effect without harsh boundary cropping
                scale: isMobile ? 1.15 : 3,
                zIndex: 101, // Stay above Robot (z-index 50) and parent wrapper
                transformOrigin: "center center"
            });

            // Initially hide the targets depending on device layout
            if (isMobile) {
                // outerCards (slides 1-4) should be hidden until the title slide finishes its entrance
                outerCards.forEach(card => {
                    if (card) gsap.set(card, { autoAlpha: 0 });
                });
                const dots = document.querySelector('.feature-slider-dots');
                if (dots) gsap.set(dots, { autoAlpha: 0 });
                // We do NOT hide the mobileSliderWrapper anymore because it now holds the title text slide!
            } else {
                outerCards.forEach(card => {
                    if (card) gsap.set(card, { autoAlpha: 0 });
                });
            }

            // 0. Mask Reveal Entrance Animation (Runs once when section enters view)
            const revealTexts = document.querySelectorAll('.reveal-text');
            if (revealTexts.length > 0) {
                gsap.set(revealTexts, { clearProps: "transform,opacity,visibility" });
                gsap.fromTo(revealTexts,
                    { y: 100, autoAlpha: 0 },
                    {
                        y: 0,
                        autoAlpha: 1,
                        duration: 1,
                        ease: "power3.out",
                        stagger: 0.2, // Staggered reveal for each line
                        scrollTrigger: {
                            trigger: bentoSection,
                            start: "top 80%",
                            once: true // Trigger only once
                        }
                    }
                );
            }

            // Create the Pinning Timeline (Identical for Desktop & Mobile to empower Robot.js completely)
            const tl = gsap.timeline({
                scrollTrigger: {
                    trigger: bentoSection,
                    start: "top top", // Trigger when section hits top of viewport
                    end: "+=150%",     // Pin for 1.5x viewport height of scrolling
                    pin: true,        // Screen lock for both!
                    scrub: 1,         // Smooth scrubbing
                    onUpdate: (self) => {
                        window.bentoScrollProgress = self.progress; // Critically powers Robot.js
                    },
                    onLeaveBack: () => {
                        // If user scrolls backwards (up) out of the section, force horizontal slider to reset
                        if (window.innerWidth <= 992) {
                            const mSlider = document.querySelector('.mobile-feature-slider');
                            if (mSlider && mSlider.scrollLeft > 0) {
                                mSlider.scrollTo({ left: 0, behavior: 'instant' });
                                if (window.lastActiveRobotProp !== null) {
                                    window.dispatchEvent(new CustomEvent('robot-show-prop', { detail: { title: null } }));
                                    window.lastActiveRobotProp = null;
                                }
                            }
                        }
                    }
                }
            });

            window.rlabzBentoScrollTrigger = tl.scrollTrigger;
            if (window.location.hash === '#what-we-do') {
                setTimeout(() => {
                    if (typeof ScrollTrigger !== 'undefined') ScrollTrigger.refresh();
                    const st = window.rlabzBentoScrollTrigger;
                    if (st && st.end > st.start) {
                        const y = Math.round(st.start + (st.end - st.start) * 0.96);
                        if (window.lenis && !window.isMobileLenisKilled) {
                            window.lenis.scrollTo(y, { immediate: true });
                        } else {
                            window.scrollTo({ top: y, behavior: 'instant' });
                        }
                    }
                }, 120);
            }

            // 1. Center text shrinks down to standard size
            tl.to(centerDefault, {
                scale: 1,
                // Do not deploy absolute positioning translations on mobile since it utilizes native flex-grid layout!
                top: isMobile ? "auto" : "50%",
                left: isMobile ? "auto" : "50%",
                xPercent: isMobile ? 0 : -50,
                yPercent: isMobile ? 0 : -50,
                zIndex: 10,
                ease: "power2.inOut",
                duration: 2
            }, 0);

            // 2. Background fades in (soft lavender-blue, pairs with the purple side cards)
            tl.to(centerBg, {
                backgroundColor: isMobile ? '#ffffff' : '#eef0ff',
                borderColor: isMobile ? 'transparent' : 'rgba(120, 100, 220, 0.25)',
                boxShadow: isMobile ? '0 10px 30px -5px rgba(11, 83, 148, 0.15)' : `
                    0 1px 0 0 rgba(255,255,255,0.8) inset,
                    0 -1px 0 0 rgba(100, 80, 200, 0.12) inset,
                    0 4px 6px -1px rgba(80, 60, 180, 0.08),
                    0 12px 24px -4px rgba(80, 60, 180, 0.14),
                    0 32px 64px -8px rgba(80, 60, 180, 0.18),
                    0 2px 4px 0 rgba(80, 60, 180, 0.06)
                `,
                ease: "power1.inOut",
                duration: 1
            }, 1);

            // 3. UI Splice Entrance (Cards or Slider)
            if (isMobile) {
                // The subsequent 4 slides, dots, and swipe indicator fade into view adjacent to the title slide
                tl.fromTo(outerCards, { y: 20, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 1.5, stagger: 0.1, ease: "power2.out" }, 1);
                tl.fromTo('.feature-slider-dots, .card-swipe-arrow', { autoAlpha: 0 }, { autoAlpha: 1, duration: 1.5, ease: "power2.out" }, 1);
            } else {
                tl.fromTo(outerCards[0], { x: -100, y: -50 }, { x: 0, y: 0, autoAlpha: 1, duration: 1.5, ease: "power2.out" }, 1); // Top Left
                tl.fromTo(outerCards[1], { x: 100, y: -50 }, { x: 0, y: 0, autoAlpha: 1, duration: 1.5, ease: "power2.out" }, 1.2); // Top Right
                tl.fromTo(outerCards[2], { x: -100, y: 50 }, { x: 0, y: 0, autoAlpha: 1, duration: 1.5, ease: "power2.out" }, 1.4); // Bottom Left
                tl.fromTo(outerCards[3], { x: 100, y: 50 }, { x: 0, y: 0, autoAlpha: 1, duration: 1.5, ease: "power2.out" }, 1.6); // Bottom Right
            }

            // --- Mobile Slider Navigation Dots Sync ---
            const mobileSliderWrapper = document.querySelector('.mobile-feature-slider');
            if (mobileSliderWrapper) {
                const dots = document.querySelectorAll('.feature-slider-dots .feature-dot');
                const swipeArrow = document.querySelector('.card-swipe-arrow');
                if (dots.length > 0) {
                    let mSliderTicking = false;
                    let cachedCardWidth = 0;

                    mobileSliderWrapper.addEventListener('scroll', () => {
                        if (!mSliderTicking) {
                            mSliderTicking = true;
                            requestAnimationFrame(() => {
                                const scrollLeft = mobileSliderWrapper.scrollLeft;
                                if (!cachedCardWidth) {
                                    const cardElement = mobileSliderWrapper.querySelector('.feature-card, .feature-card-slide');
                                    if (cardElement) cachedCardWidth = cardElement.offsetWidth;
                                }
                                if (!cachedCardWidth) { mSliderTicking = false; return; }

                                const gap = 20; // Matches CSS 1.25rem gap
                                const index = Math.round(scrollLeft / (cachedCardWidth + gap));

                                dots.forEach((dot, i) => {
                                    dot.classList.toggle('active', i === index);
                                });

                                if (swipeArrow) {
                                    swipeArrow.style.transition = 'opacity 0.3s ease';
                                    swipeArrow.style.opacity = index >= dots.length - 1 ? '0' : '1';
                                }

                                // Programmatically trigger robot prop holding by checking active centered card
                                const allCards = mobileSliderWrapper.querySelectorAll('.feature-card-slide, .feature-card');
                                if (allCards[index] && allCards[index].classList.contains('feature-card')) {
                                    const title = allCards[index].querySelector('h3') ? allCards[index].querySelector('h3').textContent.trim() : null;
                                    if (window.lastActiveRobotProp !== title) {
                                        window.dispatchEvent(new CustomEvent('robot-show-prop', { detail: { title } }));
                                        window.lastActiveRobotProp = title;
                                    }
                                } else {
                                    if (window.lastActiveRobotProp !== null) {
                                        window.dispatchEvent(new CustomEvent('robot-show-prop', { detail: { title: null } }));
                                        window.lastActiveRobotProp = null;
                                    }
                                }
                                mSliderTicking = false;
                            });
                        }
                    }, { passive: true });

                    // Make dots clickable
                    dots.forEach((dot, index) => {
                        dot.addEventListener('click', () => {
                            const cardElement = mobileSliderWrapper.querySelector('.feature-card, .feature-card-slide');
                            if (!cardElement) return;

                            const cardWidth = cardElement.offsetWidth;
                            const gap = 20;
                            mobileSliderWrapper.scrollTo({ left: index * (cardWidth + gap), behavior: 'smooth' });
                        });
                    });

                    // Make arrow clickable
                    if (swipeArrow) {
                        swipeArrow.addEventListener('click', () => {
                            const cardElement = mobileSliderWrapper.querySelector('.feature-card, .feature-card-slide');
                            if (!cardElement) return;

                            const cardWidth = cardElement.offsetWidth;
                            const gap = 20;
                            mobileSliderWrapper.scrollTo({ left: 1 * (cardWidth + gap), behavior: 'smooth' });
                        });
                    }
                }

                // --- Manual Touch Swipe Handler ---
                // Native scroll is blocked by GSAP/Lenis intercepting touch events.
                // This manually drives horizontal scrolling via touchstart/move/end.
                if (window.innerWidth <= 992) {
                    let touchStartX = 0;
                    let touchStartY = 0;
                    let touchStartScrollLeft = 0;
                    let touchStartTime = 0;
                    let lastMoveX = 0;
                    let lastMoveTime = 0;
                    let isHorizontalSwipe = null; // null = undecided, true/false once determined
                    let isSwiping = false;

                    // Disable CSS snap during manual drag to prevent fighting
                    function disableSnap() {
                        mobileSliderWrapper.style.scrollSnapType = 'none';
                        mobileSliderWrapper.style.scrollBehavior = 'auto';
                    }

                    function enableSnapAndSlide(targetLeft) {
                        mobileSliderWrapper.style.scrollBehavior = 'smooth';
                        mobileSliderWrapper.scrollTo({ left: targetLeft, behavior: 'smooth' });
                        // Re-enable snap after the smooth scroll finishes
                        setTimeout(() => {
                            mobileSliderWrapper.style.scrollSnapType = 'x mandatory';
                        }, 400);
                    }

                    mobileSliderWrapper.addEventListener('touchstart', (e) => {
                        touchStartX = e.touches[0].clientX;
                        touchStartY = e.touches[0].clientY;
                        touchStartScrollLeft = mobileSliderWrapper.scrollLeft;
                        touchStartTime = Date.now();
                        lastMoveX = touchStartX;
                        lastMoveTime = touchStartTime;
                        isHorizontalSwipe = null;
                        isSwiping = false;
                    }, { passive: true });

                    mobileSliderWrapper.addEventListener('touchmove', (e) => {
                        const currentX = e.touches[0].clientX;
                        const currentY = e.touches[0].clientY;
                        const dx = currentX - touchStartX;
                        const dy = currentY - touchStartY;

                        // Determine swipe direction with a low threshold (4px)
                        if (isHorizontalSwipe === null && (Math.abs(dx) > 4 || Math.abs(dy) > 4)) {
                            isHorizontalSwipe = Math.abs(dx) >= Math.abs(dy);
                            if (isHorizontalSwipe) {
                                disableSnap();
                            }
                        }

                        if (isHorizontalSwipe) {
                            // Prevent vertical scroll (GSAP scrub) from firing
                            e.preventDefault();
                            e.stopPropagation();
                            isSwiping = true;
                            // Track velocity
                            lastMoveX = currentX;
                            lastMoveTime = Date.now();
                            // 1:1 finger tracking
                            mobileSliderWrapper.scrollLeft = touchStartScrollLeft - dx;
                        }
                    }, { passive: false }); // passive: false required for preventDefault

                    mobileSliderWrapper.addEventListener('touchend', (e) => {
                        if (isSwiping) {
                            const cardElement = mobileSliderWrapper.querySelector('.feature-card, .feature-card-slide');
                            if (cardElement) {
                                const cardWidth = cardElement.offsetWidth;
                                const gap = parseFloat(getComputedStyle(mobileSliderWrapper).gap) || 20;
                                const snapUnit = cardWidth + gap;

                                // Calculate velocity (px/ms)
                                const endTime = Date.now();
                                const dt = endTime - lastMoveTime || 1;
                                const totalDx = e.changedTouches[0].clientX - touchStartX;
                                const velocity = Math.abs(totalDx) / (endTime - touchStartTime || 1);

                                // Determine current card index before swipe
                                const startIndex = Math.round(touchStartScrollLeft / snapUnit);
                                let targetIndex;

                                if (velocity > 0.3 || Math.abs(totalDx) > cardWidth * 0.25) {
                                    // Fast flick or dragged more than 25% of card width → advance
                                    targetIndex = totalDx < 0 ? startIndex + 1 : startIndex - 1;
                                } else {
                                    // Small/slow drag → snap back to current
                                    targetIndex = startIndex;
                                }

                                // Clamp within bounds
                                const allSlides = mobileSliderWrapper.querySelectorAll('.feature-card-slide, .feature-card');
                                const maxIndex = allSlides.length - 1;
                                targetIndex = Math.max(0, Math.min(targetIndex, maxIndex));

                                enableSnapAndSlide(targetIndex * snapUnit);
                            }
                        }
                        isHorizontalSwipe = null;
                        isSwiping = false;
                    }, { passive: true });
                }

                // --- Reset Slider When Scrolled Out of View ---
                // This ensures the robot drops the prop and the text is visible if the user scrolls deeply away
                const resetObserver = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (!entry.isIntersecting) {
                            // Instantly snap slider back to the start (Slide 0 / Center Title)
                            mobileSliderWrapper.scrollTo({ left: 0, behavior: 'instant' });

                            // Forcibly clear the robot's prop immediately
                            if (window.lastActiveRobotProp !== null) {
                                window.dispatchEvent(new CustomEvent('robot-show-prop', { detail: { title: null } }));
                                window.lastActiveRobotProp = null;
                            }
                        }
                    });
                }, { threshold: 0 });
                resetObserver.observe(mobileSliderWrapper);
            }
        }

        // Hover effects disabled as requested by user. The center robot and title will remain permanently visible.
    }

    // =========================================
    // GSAP ANIMATIONS FOR "WHO WE ARE" PREMIUM SECTION
    // =========================================
    const aboutSection = document.getElementById('aboutUsSection');
    if (aboutSection && typeof gsap !== "undefined" && typeof ScrollTrigger !== "undefined") {
        const aboutTl = gsap.timeline({
            scrollTrigger: {
                trigger: aboutSection,
                start: "top 70%",
                once: true
            }
        });

        // Background Elements Reveal
        aboutTl.to(aboutSection.querySelectorAll('.bg-sweep'), {
            opacity: 0.15,
            duration: 2,
            stagger: 0.2,
            ease: "power2.out"
        }, 0);

        // Text Content Reveal
        aboutTl.to(aboutSection.querySelectorAll('.reveal-up'), {
            y: 0,
            opacity: 1,
            duration: 0.8,
            stagger: 0.15,
            ease: "back.out(1.2)"
        }, 0.2);

        // Image Gallery Reveal (Target the exact classes and properties)
        aboutTl.to(aboutSection.querySelector('.img-hero'), {
            scale: 1, // Remove scaling
            opacity: 1,
            duration: 1,
            ease: "power3.out"
        }, 0.5);

        aboutTl.to(aboutSection.querySelector('.img-overlap'), {
            x: 0,
            opacity: 1,
            duration: 0.8,
            ease: "power2.out"
        }, 0.7);
    }
});


// 2. Project Data (Mock Data matching IDs)
const projects = {
    1: {
        title: "Arkon Medical Systems",
        desc: "Assured Service And Support And Reaching Out With Wide Product Range. Comprehensive medical equipment and systems for modern healthcare facilities.",
        tech: ["HTML5", "CSS3", "JavaScript", "PHP"],
        img: "images/arkon-img.png",
        client: "Arkon Medical Systems",
        date: "December 2017",
        link: "http://www.arkonmedicalsystems.in"
    },
    2: {
        title: "Splendore",
        desc: "Website for Rajagiri College of Social Sciences cultural festival.",
        tech: ["HTML5", "CSS3", "JavaScript"],
        img: "images/splendore-2019.png",
        client: "Rajagiri College of Social Sciences",
        date: "August 2019",
        link: "http://www.splendorercss.in"
    },
    3: {
        title: "Euphoria 2k17",
        desc: "Cultural festival website for RCSS MCA Department.",
        tech: ["HTML5", "CSS3", "JavaScript", "PHP"],
        img: "images/euphoria-2019.png",
        client: "RCSS MCA Dept.",
        date: "May 2017",
        link: "http://euphoria.rlabz.in"
    },
    4: {
        title: "Fest Buddy",
        desc: "Android application for managing college festivals and events.",
        tech: ["Android"],
        img: "images/fesbud-image.png",
        client: "Impress Project",
        date: "March 2020",
        link: "#"
    },
    5: {
        title: "Campus Connect",
        desc: "A comprehensive web platform connecting students, faculty, and administration for seamless campus communication and collaboration.",
        tech: ["Python", "Django", "HTML5", "CSS3", "JavaScript"],
        img: "images/campuscon-image.png",
        client: "Rajagiri College of Social Sciences",
        date: "November 2017",
        link: "http://xxsreexx.pythonanywhere.com"
    },
    6: {
        title: "Cocobies",
        desc: "An innovative Android application developed for the RCSS MCA Department.",
        tech: ["Android"],
        img: "images/cocobi-image.png",
        client: "RCSS MCA Dept.",
        date: "July 2013",
        link: "#"
    },
    7: {
        title: "ReX",
        desc: "A comprehensive web platform developed for Rajagiri College of Social Sciences.",
        tech: ["PHP", "HTML5", "CSS3", "JavaScript"],
        img: "images/rex-image.png",
        client: "Rajagiri College of Social Sciences",
        date: "N/A",
        link: "#"
    },
    8: {
        title: "CTRM System",
        desc: "Comprehensive Teaching Resource Management system developed for Rajagiri College of Social Sciences.",
        tech: ["PHP", "HTML5", "CSS3", "JavaScript"],
        img: "images/ctrm-image.png",
        client: "Rajagiri College of Social Sciences",
        date: "March 2017",
        link: "#"
    },
    9: {
        title: "RAJAGIRI OutREACH",
        desc: "Community outreach and social engagement platform for Rajagiri College of Social Sciences.",
        tech: ["PHP", "HTML", "CSS", "JavaScript"],
        img: "images/outreach-image.png",
        client: "Rajagiri College of Social Sciences",
        date: "June 2019",
        link: "#"
    },
    10: {
        title: "The Luke",
        desc: "Professional event management website for The Luke Event Management company.",
        tech: ["HTML5", "CSS3", "JavaScript"],
        img: "images/luke-image.png",
        client: "The Luke Event Management",
        date: "August 2017",
        link: "http://www.theluke.in"
    }
};







document.addEventListener('DOMContentLoaded', () => {
    // =========================================
    // STICKY SCROLL STACKING TESTIMONIALS
    // =========================================

    // Testimonial Data
    const testimonials = [
        {
            id: 1,
            name: "Sarah Mitchell",
            position: "Chief Technology Officer",
            company: "TechVision Inc.",
            text: "Transformed our entire infrastructure with their innovative solutions. The team's dedication and expertise exceeded all our expectations.",
            image: "https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=400&h=400&fit=crop"
        },
        {
            id: 2,
            name: "Marcus Chen",
            position: "VP of Engineering",
            company: "CloudScale Systems",
            text: "Exceptional service delivery and outstanding technical expertise. They brought our vision to life with precision and creativity.",
            image: "https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400&h=400&fit=crop"
        },
        {
            id: 3,
            name: "Elena Rodriguez",
            position: "Head of Innovation",
            company: "Digital Dynamics",
            text: "A partnership that consistently exceeds expectations. Their innovative approach transformed our digital presence completely.",
            image: "https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=400&h=400&fit=crop"
        },
        {
            id: 4,
            name: "James Anderson",
            position: "CEO & Founder",
            company: "Quantum Ventures",
            text: "The strategic partner every growing company needs. Their solutions scaled perfectly with our business growth.",
            image: "https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=400&h=400&fit=crop"
        },
        {
            id: 5,
            name: "Priya Sharma",
            position: "Director of Product",
            company: "InnovateLabs",
            text: "Incredible attention to detail and commitment to excellence. Every deliverable was polished and exceeded our standards.",
            image: "https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=400&h=400&fit=crop"
        }
    ];

    const section = document.getElementById('clientsSection');
    const cardsContainer = document.getElementById('client_form_cards_container');

    if (!section || !cardsContainer) return;

    // Generate testimonial cards
    function generateTestimonialCards() {
        cardsContainer.innerHTML = ''; // Clear existing content

        testimonials.forEach((testimonial, index) => {
            const card = document.createElement('div');
            card.className = 'testimonial-card';
            card.setAttribute('data-index', index);
            card.style.zIndex = index + 1; // Higher z-index for later cards

            card.innerHTML = `
                <div class="testimonial-card-content">
                    <div class="testimonial-text">
                        "${testimonial.text}"
                    </div>
                    <div class="testimonial-author">
                        <img src="${testimonial.image}" alt="${testimonial.name}" class="testimonial-avatar">
                        <div class="testimonial-info">
                            <h4>${testimonial.name}</h4>
                            <p>${testimonial.position} at ${testimonial.company}</p>
                        </div>
                    </div>
                </div>
            `;

            cardsContainer.appendChild(card);
        });
    }

    // Scroll-based Sticky Stack Animation
    function setupStickyStackAnimation() {
        const section = document.getElementById('clientsSection');
        const cards = document.querySelectorAll('.testimonial-card');
        const totalCards = cards.length;

        if (!section || totalCards === 0) return;

        // Reset cards initially
        cards.forEach((card, index) => {
            card.style.zIndex = index + 1;
            if (index > 0) {
                card.style.transform = 'translateY(110%)'; // Start off-screen
                card.style.opacity = '1';
            } else {
                card.style.transform = 'translateY(0)';
                card.style.opacity = '1';
            }
        });

        function updateCards() {
            // Check if mobile
            if (window.innerWidth <= 768) {
                cards.forEach(card => card.style.transform = 'none');
                return;
            }

            const rect = section.getBoundingClientRect();
            const viewportHeight = window.innerHeight;
            // Early return if section is completely off-screen
            if (rect.bottom < 0 || rect.top > viewportHeight) return;

            const sectionHeight = section.offsetHeight;

            // Calculate scroll progress (0 to 1) based on sticky section
            // The section is 400vh, but logic applies to the scrollable part (300vh)
            const scrollDist = -rect.top;
            const scrollRange = sectionHeight - viewportHeight;
            let progress = Math.max(0, Math.min(1, scrollDist / scrollRange));

            // Map progress to card index
            // We want to animate card 2, 3, 4, etc. (Card 1 is static at base)
            // Divide progress by number of cards to stack
            const cardsToAnimate = totalCards - 1;
            const progressPerCard = 1 / cardsToAnimate;

            cards.forEach((card, index) => {
                if (index === 0) {
                    // Base card logic: it scales down as subsequent cards arrive
                    // It scales down continuously as progress increases
                    const scale = Math.max(0.9, 1 - (progress * 0.1));
                    card.style.transform = `scale(${scale})`;
                    card.style.opacity = '1';
                } else {
                    // Logic for Card N (where N > 0)
                    // It should slide up when progress reaches its segment

                    // Card 1 starts animating effectively at 0
                    // Card 2 at progress 0.25 (if 4 cards), etc.

                    const cardStartThreshold = (index - 1) * progressPerCard;

                    // Calculate local progress for this specific card
                    let localProgress = (progress - cardStartThreshold) / progressPerCard;
                    localProgress = Math.max(0, Math.min(1, localProgress));

                    // Transformation
                    if (localProgress <= 0) {
                        card.style.transform = 'translateY(110%)';
                    } else if (localProgress >= 1) {
                        // Card is fully stacked. 
                        // It should also scale down slightly if MORE cards are coming after it
                        // Calculate remaining progress AFTER this card was fully revealed
                        const cardEndThreshold = index * progressPerCard;
                        const remainingProgress = (progress - cardEndThreshold) / (1 - cardEndThreshold);
                        const scale = (remainingProgress > 0) ? Math.max(0.9, 1 - (remainingProgress * 0.05)) : 1;

                        card.style.transform = `translateY(0) scale(${scale})`;
                    } else {
                        // Card is sliding up
                        // Ease out
                        const ease = 1 - Math.pow(1 - localProgress, 3);
                        const translateY = 100 * (1 - ease);
                        card.style.transform = `translateY(${translateY}%)`;
                    }
                }
            });
        }

        // Ticking mechanism for performance
        let ticking = false;
        window.addEventListener('scroll', () => {
            if (!ticking) {
                window.requestAnimationFrame(() => {
                    updateCards();
                    ticking = false;
                });
                ticking = true;
            }
        }, { passive: true });

        // Debounced resize listener
        let stackResizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(stackResizeTimer);
            stackResizeTimer = setTimeout(updateCards, 150);
        }, { passive: true });

        // Initial call
        updateCards();

        // Ensure robust init after all resources load
        window.addEventListener('load', updateCards);
    }


    // Initialize
    generateTestimonialCards();
    setupStickyStackAnimation();

    // =========================================
    // LOGO MARQUEE SECTION
    // =========================================

    // Client logos data
    const clientLogos = [
        { name: "TechVision Inc.", logo: "https://via.placeholder.com/150x60/0b5394/ffffff?text=TechVision" },
        { name: "CloudScale Systems", logo: "https://via.placeholder.com/150x60/0b5394/ffffff?text=CloudScale" },
        { name: "Digital Dynamics", logo: "https://via.placeholder.com/150x60/0b5394/ffffff?text=Digital+Dynamics" },
        { name: "Quantum Ventures", logo: "https://via.placeholder.com/150x60/0b5394/ffffff?text=Quantum" },
        { name: "InnovateLabs", logo: "https://via.placeholder.com/150x60/0b5394/ffffff?text=InnovateLabs" },
        { name: "NextGen Solutions", logo: "https://via.placeholder.com/150x60/0b5394/ffffff?text=NextGen" }
    ];

    const marqueeTrack = document.getElementById('client_form_marquee_track');

    if (marqueeTrack) {
        // Duplicate logos 3 times for infinite scroll effect
        const duplicatedLogos = [...clientLogos, ...clientLogos, ...clientLogos];

        duplicatedLogos.forEach(client => {
            const logoItem = document.createElement('div');
            logoItem.className = 'client_form_marquee_item';
            logoItem.innerHTML = `
                <img src="${client.logo}" alt="${client.name}" />
            `;
            marqueeTrack.appendChild(logoItem);
        });
    }
});

document.addEventListener('DOMContentLoaded', () => {
    // =========================================
    // About Us Section Logic (Optimized)
    // =========================================

    // --- 1. Animated Stats Counter ---
    const statValues = document.querySelectorAll('.about-stat-value');

    const animateCounter = (element) => {
        const target = parseInt(element.dataset.target);
        const duration = 2000;
        const increment = target / (duration / 16);
        let current = 0;

        const updateCounter = () => {
            current += increment;
            if (current < target) {
                element.textContent = Math.floor(current);
                requestAnimationFrame(updateCounter);
            } else {
                element.textContent = target;
            }
        };

        updateCounter();
    };

    const statsObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
                statsObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });

    statValues.forEach(stat => statsObserver.observe(stat));

    // --- 2. Mouse Tracking for Feature Cards (rAF Throttled) ---
    const featureCards = document.querySelectorAll('.about-feature-card');

    featureCards.forEach(card => {
        let cardTicking = false;
        let mx = 0, my = 0;
        let cRect = null;

        card.addEventListener('mouseenter', () => {
            cRect = card.getBoundingClientRect();
        });

        card.addEventListener('mousemove', (e) => {
            mx = e.clientX;
            my = e.clientY;
            if (!cardTicking) {
                cardTicking = true;
                requestAnimationFrame(() => {
                    if (!cRect) cRect = card.getBoundingClientRect();
                    const x = mx - cRect.left;
                    const y = my - cRect.top;

                    card.style.setProperty('--mouse-x', `${x}px`);
                    card.style.setProperty('--mouse-y', `${y}px`);
                    cardTicking = false;
                });
            }
        }, { passive: true });

        card.addEventListener('mouseleave', () => {
            cardTicking = false;
            cRect = null;
        });
    });

    // --- 3. Scroll-Triggered Animations (IntersectionObserver replacing scroll polling) ---
    const scrollElements = document.querySelectorAll('.about-reveal, .about-scale-in, .about-blur-in, .about-slide-left, .about-slide-right');

    const scrollRevealObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                scrollRevealObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15, rootMargin: '0px 0px -15% 0px' });

    scrollElements.forEach(el => scrollRevealObserver.observe(el));
});

document.addEventListener('DOMContentLoaded', () => {
    // =========================================
    // Contact Form Handling (Real SMTP Backend)
    // =========================================
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        const CONTACT_API = 'admin/api/contact_submit.php';
        const csrfInput = document.getElementById('contactCsrfToken');
        const submitBtn = document.getElementById('contactSubmitBtn') || contactForm.querySelector('.submit-btn');
        const feedbackEl = document.getElementById('contactFormFeedback');
        let isSubmittingContact = false;

        const fieldMap = {
            firstName: { el: document.getElementById('firstName'), err: document.getElementById('errFirstName') },
            lastName: { el: document.getElementById('lastName'), err: document.getElementById('errLastName') },
            email: { el: document.getElementById('email'), err: document.getElementById('errEmail') },
            phone: { el: document.getElementById('phone'), err: document.getElementById('errPhone'), wrap: contactForm.querySelector('.phone-input-group') },
            subject: { el: document.getElementById('contactSubject'), err: document.getElementById('errSubject') },
            message: { el: document.getElementById('message'), err: document.getElementById('errMessage') }
        };

        async function refreshContactCsrfToken() {
            try {
                const res = await fetch(`${CONTACT_API}?action=token`, { cache: 'no-store' });
                const data = await res.json();
                if (data && data.success && data.csrf_token && csrfInput) {
                    csrfInput.value = data.csrf_token;
                    return data.csrf_token;
                }
            } catch (err) {
                console.warn('Contact CSRF prefetch failed:', err);
            }
            return csrfInput ? csrfInput.value : '';
        }

        function clearContactErrors() {
            Object.values(fieldMap).forEach((f) => {
                if (f.el) f.el.classList.remove('is-invalid');
                if (f.wrap) f.wrap.classList.remove('is-invalid');
                if (f.err) {
                    f.err.textContent = '';
                    f.err.classList.remove('visible');
                }
            });
            if (feedbackEl) {
                feedbackEl.style.display = 'none';
                feedbackEl.classList.remove('is-success', 'is-error');
                feedbackEl.innerHTML = '';
            }
        }

        function setFieldError(key, msg) {
            const f = fieldMap[key];
            if (!f) return;
            if (f.wrap) f.wrap.classList.add('is-invalid');
            else if (f.el) f.el.classList.add('is-invalid');
            if (f.err) {
                f.err.textContent = msg;
                f.err.classList.add('visible');
            }
        }

        function showContactFeedback(type, msg) {
            if (!feedbackEl) return;
            const isSuccess = type === 'success';
            feedbackEl.classList.remove('is-success', 'is-error');
            feedbackEl.classList.add(isSuccess ? 'is-success' : 'is-error');
            const icon = isSuccess ? 'fa-circle-check' : 'fa-circle-exclamation';
            feedbackEl.innerHTML = `<i class="fa-solid ${icon}" style="margin-top: 2px;"></i><span></span>`;
            feedbackEl.querySelector('span').textContent = msg;
            feedbackEl.style.display = 'flex';
        }

        function validateContactClient() {
            const errs = {};
            const first = (fieldMap.firstName.el?.value || '').trim();
            const last = (fieldMap.lastName.el?.value || '').trim();
            const emailVal = (fieldMap.email.el?.value || '').trim();
            const phoneVal = (fieldMap.phone.el?.value || '').trim();
            const subj = (fieldMap.subject.el?.value || '').trim();
            const msg = (fieldMap.message.el?.value || '').trim();

            if (!first || first.length > 80) errs.firstName = 'First name is required (max 80 characters).';
            if (!last || last.length > 80) errs.lastName = 'Last name is required (max 80 characters).';
            if (!emailVal || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(emailVal) || emailVal.length > 180) {
                errs.email = 'Please enter a valid email address.';
            }
            if (phoneVal && !/^[+\d\s\-().]{6,25}$/.test(phoneVal)) {
                errs.phone = 'Please enter a valid phone number or leave it blank.';
            }
            if (!subj || subj.length < 3 || subj.length > 150) {
                errs.subject = 'Subject is required (3 to 150 characters).';
            }
            if (!msg || msg.length < 5 || msg.length > 4000) {
                errs.message = 'Message is required (5 to 4000 characters).';
            }
            return errs;
        }

        Object.keys(fieldMap).forEach((k) => {
            const f = fieldMap[k];
            f.el?.addEventListener('input', () => {
                f.el.classList.remove('is-invalid');
                if (f.wrap) f.wrap.classList.remove('is-invalid');
                if (f.err) {
                    f.err.textContent = '';
                    f.err.classList.remove('visible');
                }
            });
        });

        refreshContactCsrfToken();

        contactForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (isSubmittingContact) return;

            clearContactErrors();
            const clientErrors = validateContactClient();
            if (Object.keys(clientErrors).length > 0) {
                Object.entries(clientErrors).forEach(([k, m]) => setFieldError(k, m));
                showContactFeedback('error', 'Please fill in all required fields with valid information.');
                return;
            }

            isSubmittingContact = true;
            const originalHtml = submitBtn ? submitBtn.innerHTML : 'Send a Message';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Sending...';
            }

            try {
                if (csrfInput && !csrfInput.value) {
                    await refreshContactCsrfToken();
                }

                const fd = new FormData(contactForm);
                const res = await fetch(CONTACT_API, {
                    method: 'POST',
                    body: fd
                });
                const data = await res.json().catch(() => null);

                if (res.ok && data && data.success === true) {
                    contactForm.reset();
                    if (data.csrf_token && csrfInput) {
                        csrfInput.value = data.csrf_token;
                    } else {
                        refreshContactCsrfToken();
                    }
                    showContactFeedback('success', data.message || 'Thank you! Your message has been sent.');
                } else {
                    if (data && data.errors && typeof data.errors === 'object') {
                        Object.entries(data.errors).forEach(([k, m]) => setFieldError(k, m));
                    }
                    const errMsg = (data && data.message)
                        ? data.message
                        : 'Could not send your message. Please try again later or email rlabzresearch@rajagiri.edu directly.';
                    showContactFeedback('error', errMsg);
                }
            } catch (err) {
                showContactFeedback('error', 'Network error while connecting to the mail server. Please try again.');
            } finally {
                isSubmittingContact = false;
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalHtml;
                }
            }
        });
    }

    // =========================================
    // Back to Top Button Logic
    // =========================================
    const backToTopBtn = document.getElementById('backToTop');

    if (backToTopBtn) {
        let bttTicking = false;
        window.addEventListener('scroll', () => {
            if (!bttTicking) {
                bttTicking = true;
                requestAnimationFrame(() => {
                    if (window.scrollY > 300) {
                        backToTopBtn.classList.add('visible');
                    } else {
                        backToTopBtn.classList.remove('visible');
                    }
                    bttTicking = false;
                });
            }
        }, { passive: true });

        backToTopBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const startY = window.pageYOffset || document.documentElement.scrollTop;
            if (startY <= 0) return;

            if (window.lenis && !window.isMobileLenisKilled && typeof window.lenis.scrollTo === 'function') {
                window.lenis.scrollTo(0, {
                    duration: 1.6,
                    easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t))
                });
                return;
            }

            // Smooth fallback for mobile or when Lenis is not active
            const duration = 1400; // ms for a calm, controlled upward glide
            const startTime = performance.now();

            function easeOutCubic(t) {
                return 1 - Math.pow(1 - t, 3);
            }

            function scrollStep(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const eased = easeOutCubic(progress);
                const targetY = startY * (1 - eased);

                window.scrollTo(0, targetY);

                if (progress < 1) {
                    requestAnimationFrame(scrollStep);
                }
            }

            requestAnimationFrame(scrollStep);
        });
    }
    // --- Scroll Animations for Bottom Cards (Our Works) ---
    const observerOptions = {
        threshold: 0.1,
        rootMargin: "0px 0px -50px 0px"
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target); // Only animate once
            }
        });
    }, observerOptions);

    const projectCards = document.querySelectorAll('.project-card');
    projectCards.forEach((card, index) => {
        card.style.transitionDelay = `${index * 100}ms`; // Staggered delay
        observer.observe(card);
    });





    // --- Typewriter Effect & Card Animations ---
    const heroTitle = document.querySelector('.hero-blue-title');
    const heroCards = document.querySelectorAll('.hero-blue-card');

    if (heroTitle) {
        // 1. Capture Original HTML completely to restore later for perfect layout
        const originalHTML = heroTitle.innerHTML;

        // 2. Prepare for animation (Span-based reveal)
        const originalNodes = Array.from(heroTitle.childNodes);
        heroTitle.innerHTML = '';
        heroTitle.style.opacity = '1';

        // Rebuild content with transparency for animation
        originalNodes.forEach(node => {
            if (node.nodeType === 3) { // Text Node
                const chars = node.textContent.split('');
                chars.forEach(char => {
                    const span = document.createElement('span');
                    span.textContent = char;
                    span.style.opacity = '0';
                    span.style.transition = 'opacity 0.05s ease';
                    heroTitle.appendChild(span);
                });
            } else {
                heroTitle.appendChild(node.cloneNode(true)); // Preserve elements like <br>
            }
        });

        // 3. Trigger reveal animation
        const spans = heroTitle.querySelectorAll('span');
        setTimeout(() => {
            heroTitle.classList.add('typing');
            spans.forEach((span, index) => {
                setTimeout(() => {
                    span.style.opacity = '1';
                }, index * 30); // 30ms per char
            });

            // 4. RESTORE ORIGINAL HTML after animation
            // This ensures perfect layout (ligatures, kerning, wrapping) matches CSS
            setTimeout(() => {
                heroTitle.classList.remove('typing');
                heroTitle.innerHTML = originalHTML; // Restore exact original content
            }, (spans.length * 30) + 100); // Slight buffer
        }, 500);
    }

    // Trigger Card Animations
    if (heroCards.length > 0) {
        setTimeout(() => {
            heroCards.forEach((card, index) => {
                setTimeout(() => {
                    card.classList.add('animate-in');
                }, index * 200); // Stagger delay
            });
        }, 1000); // Wait for title to start
    }

    // --- Hero Horizontal Parallax Effect ---
    const heroSection = document.querySelector('.hero-blue-section');
    const heroVisual = document.querySelector('.hero-blue-visual');
    const parallaxCards = document.querySelectorAll('.hero-blue-card');

    let lastScrollY = window.scrollY;
    let ticking = false;

    let _th_hero = 0;
    function updateParallax() {
        ticking = false;
        if (!heroSection) return;
        if (window.innerWidth < 768) { _th_hero++; if (_th_hero % 3 !== 0) return; }

        const scrollY = window.scrollY;
        const sectionHeight = heroSection.offsetHeight;

        // Only animate if within relevant scroll range (hero + a bit more)
        if (scrollY < sectionHeight * 1.5) {
            // Calculate movement based on scroll
            // Phone container moves right
            const visualMove = scrollY * 0.15;

            if (heroVisual) {
                // Keep the tilt if it exists, add translateX
                // Note: The phone frame inside handles tilt on hover, visuals container just moves
                heroVisual.style.transform = `translateX(${visualMove}px)`;
            }

            // Cards move at different speeds (Layered Depth)
            parallaxCards.forEach((card, index) => {
                const speed = 0.05 + (index * 0.08); // 0.05, 0.13, 0.21
                const cardMove = scrollY * speed;

                // We need to maintain the initial float animation transform if possible, 
                // but usually direct transform overrides animation. 
                // To mix them, we wrapper or use specific properties. 
                // However, the requested effect implies the container moves.
                // Since cards have their own CSS animation (float-left, etc.), 
                // applying transform here directly might break the CSS keyframe animation.
                // Better approach: Apply parallax to the WRAPPER of cards if possible, 
                // OR use margin-left/right (less performant) OR use CSS variables.

                // Let's use CSS variables to add to the transform
                card.style.setProperty('--parallax-x', `${cardMove}px`);
            });
        }
    }

    window.addEventListener('scroll', () => {
        lastScrollY = window.scrollY;
        if (!ticking) {
            window.requestAnimationFrame(updateParallax);
            ticking = true;
        }
    }, { passive: true });


    // --- Reactive 3D Device Hover Effect ---
    const elementToHover = document.querySelector('.hero-blue-visual');
    const stageToRotate = document.querySelector('.showcase-stage');

    if (elementToHover && stageToRotate) {
        let hoverTicking = false;
        let hClientX = 0, hClientY = 0;
        let hRect = null;
        const devices = document.querySelectorAll('.device');

        const updateDeviceParallax = () => {
            if (!hRect) hRect = elementToHover.getBoundingClientRect();
            const x = hClientX - hRect.left;
            const y = hClientY - hRect.top;

            const centerX = hRect.width / 2;
            const centerY = hRect.height / 2;

            // Calculate rotation (max +/- 20 degrees) - More Energetic
            const rotateY = ((x - centerX) / centerX) * 20;
            const rotateX = -((y - centerY) / centerY) * 20;

            stageToRotate.style.transform = `rotateX(${rotateX}deg) rotateY(${rotateY}deg)`;

            // Parallax for individual devices
            devices.forEach(device => {
                const speed = parseFloat(device.getAttribute('data-speed')) || 2;
                const moveX = ((x - centerX) / centerX) * speed * 12;
                const moveY = ((y - centerY) / centerY) * speed * 12;

                device.style.setProperty('--parallax-x', `${moveX}px`);
                device.style.setProperty('--parallax-y', `${moveY}px`);
            });
            hoverTicking = false;
        };

        elementToHover.addEventListener('mouseenter', () => {
            hRect = elementToHover.getBoundingClientRect();
            stageToRotate.style.transition = 'transform 0.1s ease-out';
        });

        elementToHover.addEventListener('mousemove', (e) => {
            hClientX = e.clientX;
            hClientY = e.clientY;
            if (!hoverTicking) {
                hoverTicking = true;
                requestAnimationFrame(updateDeviceParallax);
            }
        }, { passive: true });

        elementToHover.addEventListener('mouseleave', () => {
            hoverTicking = false;
            hRect = null;
            // Reset rotation
            stageToRotate.style.transition = 'transform 0.5s ease-out';
            stageToRotate.style.transform = 'rotateX(0deg) rotateY(0deg)';

            // Reset Parallax
            devices.forEach(device => {
                device.style.transition = 'transform 0.5s ease-out'; // Smooth return
                device.style.setProperty('--parallax-x', '0px');
                device.style.setProperty('--parallax-y', '0px');

                // Restore original transition after a delay to allow re-entry without lag
                setTimeout(() => {
                    device.style.transition = 'transform 0.1s ease-out';
                }, 500);
            });

            setTimeout(() => {
                stageToRotate.style.transition = 'transform 0.1s ease-out'; // Restore quick response
            }, 500);
        });
    }


    // --- Navbar Scroll Effect ---
    const navbar = document.querySelector('.premium-nav');
    if (navbar) {
        let navScrollTicking = false;
        window.addEventListener('scroll', () => {
            if (!navScrollTicking) {
                navScrollTicking = true;
                requestAnimationFrame(() => {
                    if (window.scrollY > 50) {
                        navbar.classList.add('scrolled');
                    } else {
                        navbar.classList.remove('scrolled');
                    }
                    navScrollTicking = false;
                });
            }
        }, { passive: true });
    }

});





/* =========================================
   NEW CLIENTS FEEDBACK SECTION LOGIC (Restored for Logos & Particles)
   ========================================= */
document.addEventListener('DOMContentLoaded', () => {
    // Only run if the new container exists
    if (!document.getElementById('client_form_cards_container')) return;

    // Client Logos Data with Icons
    const client_form_logos_data = [
        { name: "TechCorp", icon: "fas fa-microchip" },
        { name: "InnovateLab", icon: "fas fa-flask" },
        { name: "GlobalSoft", icon: "fas fa-globe" },
        { name: "DataFlow", icon: "fas fa-database" },
        { name: "CloudNine", icon: "fas fa-cloud" },
        { name: "FutureWorks", icon: "fas fa-rocket" },
        { name: "DigitalEdge", icon: "fas fa-laptop-code" },
        { name: "SmartSolutions", icon: "far fa-lightbulb" },
        { name: "NextGen", icon: "fas fa-robot" },
        { name: "ProActive", icon: "fas fa-bolt" },
        { name: "SkyBridge", icon: "fab fa-mixcloud" },
        { name: "WebMasters", icon: "fas fa-code" }
    ];

    // Define empty array to prevent crashes in event listeners
    const client_form_testimonials_data = [];

    // Populate Company Logos with Marquee
    function client_form_populate_logos() {
        const client_form_marquee_track = document.getElementById('client_form_marquee_track');
        if (!client_form_marquee_track) return;

        // Clear existing content just in case
        client_form_marquee_track.innerHTML = '';

        // Create double set for seamless loop
        const client_form_doubled_logos = [...client_form_logos_data, ...client_form_logos_data];

        client_form_doubled_logos.forEach(brand => {
            const client_form_logo_item = document.createElement('div');
            client_form_logo_item.className = 'client_form_logo_item';
            client_form_logo_item.innerHTML = `
                <div class="client_form_logo_icon"><i class="${brand.icon}"></i></div>
                <div class="client_form_logo_text">${brand.name}</div>
            `;
            client_form_marquee_track.appendChild(client_form_logo_item);
        });
    }

    // Create animated background particles
    function client_form_create_particles() {
        const client_form_particles_container = document.getElementById('client_form_bg_particles');
        if (!client_form_particles_container) return;
        const client_form_particle_count = 15;

        for (let i = 0; i < client_form_particle_count; i++) {
            const client_form_particle = document.createElement('div');
            client_form_particle.className = 'client_form_particle';
            const client_form_size = Math.random() * 200 + 100;
            client_form_particle.style.width = client_form_size + 'px';
            client_form_particle.style.height = client_form_size + 'px';
            client_form_particle.style.left = Math.random() * 100 + '%';
            client_form_particle.style.top = Math.random() * 100 + '%';
            client_form_particle.style.animationDelay = Math.random() * 20 + 's';
            client_form_particle.style.animationDuration = (Math.random() * 10 + 15) + 's';
            client_form_particles_container.appendChild(client_form_particle);
        }
    }

    // Add extra blob to logos section
    function client_form_add_logos_blob() {
        const client_form_logos_section = document.querySelector('.client_form_logos_section');
        if (client_form_logos_section) {
            const client_form_extra_blob = document.createElement('div');
            client_form_extra_blob.className = 'client_form_logos_blob_extra';
            client_form_logos_section.appendChild(client_form_extra_blob);
        }
    }

    // Initialize
    client_form_populate_logos();
    client_form_create_particles();
    client_form_add_logos_blob();
});


document.addEventListener('DOMContentLoaded', () => {
    // =========================================
    // "Who We Are" Diagonal Mesh Animation (Ambient Wave)
    // =========================================
    const canvas = document.getElementById('who-we-are-canvas');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    const section = document.getElementById('aboutUsSection');

    let width, height;
    let gridPoints = [];

    const CONFIG = {
        gridSize: 56,
        lineColor: 'rgba(11, 83, 148, 0.22)',
        vertexColor: 'rgba(11, 83, 148, 0.28)',
        waveSpeed: 0.0016,
        waveAmplitude: 10
    };

    function resize() {
        width = canvas.width = section.offsetWidth;
        height = canvas.height = section.offsetHeight;
        initMesh();
    }

    class Point {
        constructor(x, y, col, row) {
            this.baseX = x;
            this.baseY = y;
            this.x = x;
            this.y = y;
            // Alternating Phase: (col + row) % 2 creates a checkerboard pattern
            // Points (0,0), (1,1), (2,0) etc. move together
            // Points (0,1), (1,0), (2,1) etc. move in opposition
            this.offset = (col + row) % 2 === 0 ? 0 : Math.PI;
        }

        update(time) {
            // "Rise and Fall" Illusion
            // Only modify Y axis to keep the grid structure rigid (no X distortion)
            // The sine wave creates a smooth up/down motion
            // The offset makes neighbors move in opposite directions
            const oscillation = Math.sin(time * CONFIG.waveSpeed + this.offset);

            this.y = this.baseY + oscillation * CONFIG.waveAmplitude;
            this.x = this.baseX; // Keep X fixed to maintain shape
        }
    }

    function initMesh() {
        gridPoints = [];
        const cols = Math.ceil(width / CONFIG.gridSize) + 2;
        const rows = Math.ceil(height / CONFIG.gridSize) + 2;

        for (let i = -1; i < cols; i++) {
            gridPoints[i] = [];
            for (let j = -1; j < rows; j++) {
                // Pass indices (i, j) to constructor for phase calculation
                gridPoints[i][j] = new Point(i * CONFIG.gridSize, j * CONFIG.gridSize, i, j);
            }
        }
    }

    let _sk2 = false;
    function animate(time) {
        if (window.innerWidth < 768) { _sk2 = !_sk2; if (_sk2) { requestAnimationFrame(animate); return; } }
        ctx.clearRect(0, 0, width, height);

        const cols = gridPoints.length;

        for (let i = 0; i < cols; i++) {
            if (!gridPoints[i]) continue;
            const rows = gridPoints[i].length;
            for (let j = 0; j < rows; j++) {
                gridPoints[i][j].update(time);
            }
        }

        ctx.strokeStyle = CONFIG.lineColor;
        ctx.lineWidth = 1;
        ctx.beginPath();

        for (let i = 0; i < cols - 1; i++) {
            if (!gridPoints[i]) continue;
            const rows = gridPoints[i].length;
            for (let j = 0; j < rows - 1; j++) {
                const p1 = gridPoints[i][j];
                const p2 = gridPoints[i + 1][j];
                const p3 = gridPoints[i][j + 1];
                const p4 = gridPoints[i + 1][j + 1];

                ctx.moveTo(p1.x, p1.y);
                ctx.lineTo(p2.x, p2.y);
                ctx.moveTo(p1.x, p1.y);
                ctx.lineTo(p3.x, p3.y);
                ctx.moveTo(p1.x, p1.y);
                ctx.lineTo(p4.x, p4.y);
            }
        }
        ctx.stroke();

        // Draw sparse vertices to make the mesh more visible without crowding text.
        ctx.fillStyle = CONFIG.vertexColor;
        for (let i = 0; i < cols; i++) {
            if (!gridPoints[i]) continue;
            const rows = gridPoints[i].length;
            for (let j = 0; j < rows; j++) {
                if ((i + j) % 2 !== 0) continue;
                const p = gridPoints[i][j];
                ctx.fillRect(p.x - 0.8, p.y - 0.8, 1.6, 1.6);
            }
        }

        if (isMeshVisible) {
            meshRafId = requestAnimationFrame(animate);
        }
    }

    let isMeshVisible = false;
    let meshRafId = null;

    if (section) {
        const meshObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    if (!isMeshVisible) {
                        isMeshVisible = true;
                        meshRafId = requestAnimationFrame(animate);
                    }
                } else {
                    isMeshVisible = false;
                    if (meshRafId) {
                        cancelAnimationFrame(meshRafId);
                        meshRafId = null;
                    }
                }
            });
        }, { threshold: 0.05 });
        meshObserver.observe(section);
    }

    let meshResizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(meshResizeTimer);
        meshResizeTimer = setTimeout(resize, 150);
    }, { passive: true });
    setTimeout(resize, 100);
});

// =========================================
// "Comprehensive Solutions" Reveal on Scroll
// =========================================
document.addEventListener('DOMContentLoaded', () => {
    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('revealed');
                revealObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

    // Target the section header
    const solutionsHeader = document.querySelector('#what-we-do .section-header');
    if (solutionsHeader) {
        solutionsHeader.classList.add('reveal-on-scroll');
        revealObserver.observe(solutionsHeader);
    }

    // Target each feature card with staggered delay
    const featureCards = document.querySelectorAll('#what-we-do .feature-card');
    featureCards.forEach((card, index) => {
        card.classList.add('reveal-on-scroll');
        card.style.transitionDelay = `${(index + 1) * 120}ms`;
        revealObserver.observe(card);
    });

    // =========================================
    // "Have You Seen Our Works" Reveal on Scroll
    // =========================================

    // Target the section header
    const worksHeader = document.querySelector('#our-works .section-header');
    if (worksHeader) {
        worksHeader.classList.add('reveal-on-scroll');
        revealObserver.observe(worksHeader);
    }

    // Target the cube grid with delay
    const worksGrid = document.querySelector('.cube-structure-grid');
    if (worksGrid) {
        worksGrid.classList.add('reveal-on-scroll');
        worksGrid.style.transitionDelay = '200ms';
        revealObserver.observe(worksGrid);
    }

});


// === Lenis Smooth Scroll Init ===
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Lenis === 'undefined') return;

    const lenis = new Lenis({
        duration: 1.5,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        direction: 'vertical',
        gestureDirection: 'vertical',
        smooth: true,
        mouseMultiplier: 1,
        smoothTouch: false,
        touchMultiplier: 2,
        wheelMultiplier: 1.2,
    });

    if (typeof ScrollTrigger !== 'undefined') {
        lenis.on('scroll', () => ScrollTrigger.update());
    }

    // Smooth scroll for anchor links via Lenis
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const target = this.getAttribute('href');
            if (!target || target === '#') return;

            const targetElement = document.querySelector(target);
            if (!targetElement) return;

            e.preventDefault();

            if (typeof window.getAnchorScrollTargetY === 'function') {
                const top = window.getAnchorScrollTargetY(target, targetElement, target !== '#what-we-do');
                lenis.scrollTo(top);
            } else {
                const nav = document.querySelector('.premium-nav');
                const navOffset = nav ? nav.offsetHeight + 12 : 0;
                lenis.scrollTo(targetElement, { offset: -navOffset });
            }
        });
    });

    // Sync Lenis with GSAP so pinned sections and custom scroll stay on the same frame.
    if (typeof gsap !== 'undefined') {
        gsap.ticker.add((time) => {
            lenis.raf(time * 1000);
        });
        gsap.ticker.lagSmoothing(0);
        return;
    }

    // Fallback when GSAP is unavailable.
    function raf(time) {
        lenis.raf(time);
        requestAnimationFrame(raf);
    }

    requestAnimationFrame(raf);
});

/* =========================================
   PROJECTS SECTION — True Infinite Connected Timeline (pj-)
   ========================================= */
document.addEventListener('DOMContentLoaded', () => {

    // ── 1. Icon map ──
    const pjIconMap = {
        1: "fa-heartbeat", 2: "fa-music",
        3: "fa-theater-masks", 4: "fa-calendar-alt",
        5: "fa-users", 6: "fa-mobile-alt",
        7: "fa-globe", 8: "fa-chalkboard-teacher",
        9: "fa-hands-helping", 10: "fa-glass-cheers"
    };

    const track = document.getElementById('pj-track');
    const viewport = document.getElementById('pj-viewport');
    const prevBtn = document.getElementById('pj-prev');
    const nextBtn = document.getElementById('pj-next');
    const section = document.getElementById('our-works');

    if (!track || !viewport || !section) return;

    const projectEntries = Object.entries(projects);
    const N = projectEntries.length;

    // ── 2. Build ONE pj-item per project ──
    function buildItem(id, proj, altIndex) {
        const year = proj.date ? proj.date.split(' ').pop() : '—';
        const iconClass = pjIconMap[id] || 'fa-laptop-code';
        const isTop = altIndex % 2 === 0;

        const item = document.createElement('div');
        item.className = `pj-item ${isTop ? 'pj-item--top' : 'pj-item--bottom'}`;
        item.setAttribute('data-orig-idx', altIndex);

        // Year node on the timeline
        const node = document.createElement('div');
        node.className = 'pj-node';

        // Year text label
        const yearLabel = document.createElement('div');
        yearLabel.className = 'pj-card-year';
        yearLabel.textContent = year;

        // Vertical stem
        const stem = document.createElement('div');
        stem.className = 'pj-stem';

        // Project card
        const card = document.createElement('article');
        card.className = 'pj-card';
        card.setAttribute('data-id', id);
        card.setAttribute('role', 'button');
        card.setAttribute('tabindex', '0');
        card.setAttribute('aria-label', `View project: ${proj.title}`);
        card.innerHTML = `
            <div class="pj-card-img">
                <img src="${proj.img}" alt="${proj.title}" loading="lazy"
                     onerror="this.src='images/campuscon-image.png'">
                <div class="pj-card-badge"><i class="fas ${iconClass}"></i></div>
            </div>
            <div class="pj-card-body">
                <h3 class="pj-card-title">${proj.title}</h3>
                <p class="pj-card-desc">${proj.desc}</p>
                <span class="pj-card-client"><i class="fas fa-user" style="font-size:0.65rem;margin-right:4px;color:#38bdf8;"></i>${proj.client}</span>
            </div>`;

        // Mouse spotlight effect
        card.addEventListener('mousemove', (e) => {
            const r = card.getBoundingClientRect();
            card.style.setProperty('--pj-mx', `${e.clientX - r.left}px`);
            card.style.setProperty('--pj-my', `${e.clientY - r.top}px`);
        });

        // Click → modal
        const openModal = () => pjOpenModal(id, proj, iconClass);
        card.addEventListener('click', openModal);
        card.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openModal(); }
        });

        item.appendChild(node);
        item.appendChild(yearLabel);
        item.appendChild(stem);
        item.appendChild(card);
        return item;
    }

    // ── 3. Populate track: original + two clones (3× items for seamless loop) ──
    // We render 3 sets so we can loop: set A (clone-left), set B (original), set C (clone-right)
    function populateTrack() {
        track.innerHTML = '';
        [0, 1, 2].forEach(setIdx => {
            projectEntries.forEach(([id, proj], i) => {
                const item = buildItem(id, proj, i);
                item.setAttribute('data-set', setIdx);
                track.appendChild(item);
            });
        });
    }
    populateTrack();

    // ── 4. Measure and position so we start at the MIDDLE set ──
    let ITEM_W = 0; // computed after layout
    let ITEM_GAP = 0;
    let SET_W = 0; // width of one full set of N items
    let offsetX = 0; // current horizontal translation (negative = scroll right)
    let isDragging = false;
    let dragStartX = 0;
    let dragStartOffset = 0;
    let isUserInteracting = false;
    let userInteractionTimer = null;

    function measure() {
        const items = track.querySelectorAll('.pj-item');
        if (!items.length) return;
        const first = items[0];
        const second = items[1];
        if (!second) return;

        // Use offsetLeft to get scale-invariant distance between items
        const distance = second.offsetLeft - first.offsetLeft;
        ITEM_W = first.offsetWidth;
        ITEM_GAP = distance - ITEM_W;
        SET_W = N * distance;

        // Start positioned at the middle set (set index 1)
        offsetX = -(SET_W + viewport.clientWidth / 2 - ITEM_W / 2);
    }

    // Center viewport on the middle project of the middle set
    function centerOnMiddle() {
        measure();
        // offsetX so that the center item of set 1 is in the center of the viewport
        const midItemIndex = N * 1 + Math.floor(N / 2); // middle set, middle item
        const vpCenter = viewport.clientWidth / 2;
        offsetX = -(midItemIndex * (ITEM_W + ITEM_GAP) - vpCenter + ITEM_W / 2);
        applyTransform(false);
        updateCenter();
    }

    function applyTransform(animated) {
        track.style.transition = animated ? 'transform 0.5s cubic-bezier(0.25, 1, 0.5, 1)' : 'none';
        track.style.transform = `translateX(${offsetX}px)`;
    }

    // ── 5. Infinite loop seam check — jump silently when near edges ──
    function checkSeam() {
        // If we've scrolled too far right (toward set 0), jump forward by SET_W
        if (offsetX > -(SET_W * 0.5)) {
            offsetX -= SET_W;
            applyTransform(false);
        }
        // If we've scrolled too far left (toward set 2), jump back by SET_W
        if (offsetX < -(SET_W * 2.5)) {
            offsetX += SET_W;
            applyTransform(false);
        }
    }

    // ── 6. Center detection — which item is closest to viewport center ──
    function updateCenter() {
        const allItems = Array.from(track.querySelectorAll('.pj-item'));
        const vpCenter = viewport.getBoundingClientRect().left + viewport.clientWidth / 2;
        let bestItem = null;
        let bestDist = Infinity;

        allItems.forEach(item => {
            const r = item.getBoundingClientRect();
            const itemCenter = r.left + r.width / 2;
            const dist = Math.abs(itemCenter - vpCenter);
            if (dist < bestDist) { bestDist = dist; bestItem = item; }
        });

        allItems.forEach(item => {
            item.classList.remove('is-center');
            const card = item.querySelector('.pj-card');
            if (card) card.classList.remove('is-dim');
        });

        if (bestItem) {
            bestItem.classList.add('is-center');
            // Dim cards that are far from center
            allItems.forEach(item => {
                if (item !== bestItem) {
                    const r = item.getBoundingClientRect();
                    const itemCenter = r.left + r.width / 2;
                    const dist = Math.abs(itemCenter - vpCenter);
                    const card = item.querySelector('.pj-card');
                    if (card && dist > ITEM_W * 1.5) card.classList.add('is-dim');
                }
            });
        }
    }

    // ── 7. Auto-scroll RAF loop ──
    const AUTO_SPEED = 0.4; // px per frame (smooth slow crawl)
    let rafId = null;
    let lastTime = 0;

    function autoScrollLoop(time) {
        if (!isUserInteracting) {
            const delta = time - lastTime;
            // Cap delta to avoid huge jumps on tab-resume
            const step = Math.min(delta, 50) * AUTO_SPEED * 0.06;
            offsetX -= step;
            applyTransform(false);
            checkSeam();
            updateCenter();
        }
        lastTime = time;
        rafId = requestAnimationFrame(autoScrollLoop);
    }

    // ── 8. Manual navigation (prev/next buttons snap to previous/next original item) ──
    function snapToNearest(direction) {
        isUserInteracting = true;
        clearTimeout(userInteractionTimer);

        // Find item currently closest to center
        const allItems = Array.from(track.querySelectorAll('.pj-item'));
        const vpCenter = viewport.getBoundingClientRect().left + viewport.clientWidth / 2;
        let bestItem = null;
        let bestDist = Infinity;

        allItems.forEach(item => {
            const r = item.getBoundingClientRect();
            const ic = r.left + r.width / 2;
            const dist = Math.abs(ic - vpCenter);
            if (dist < bestDist) { bestDist = dist; bestItem = item; }
        });

        if (!bestItem) { isUserInteracting = false; return; }

        const siblings = allItems;
        const cursorIndex = siblings.indexOf(bestItem);
        const targetIndex = Math.max(0, Math.min(siblings.length - 1, cursorIndex + direction));
        const targetItem = siblings[targetIndex];

        if (targetItem) {
            const r = targetItem.getBoundingClientRect();
            const ic = r.left + r.width / 2;
            const delta = ic - vpCenter;
            offsetX -= delta;
            applyTransform(true);
            checkSeam();
            updateCenter();
        }

        userInteractionTimer = setTimeout(() => { isUserInteracting = false; }, 2500);
    }

    if (prevBtn) prevBtn.addEventListener('click', () => snapToNearest(-1));
    if (nextBtn) nextBtn.addEventListener('click', () => snapToNearest(1));

    // Keyboard nav
    section.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') snapToNearest(-1);
        if (e.key === 'ArrowRight') snapToNearest(1);
    });

    // ── 9. Drag / touch interaction ──
    function onDragStart(clientX) {
        isDragging = true;
        isUserInteracting = true;
        clearTimeout(userInteractionTimer);
        dragStartX = clientX;
        dragStartOffset = offsetX;
        track.style.cursor = 'grabbing';
        cancelAnimationFrame(rafId);
    }

    function onDragMove(clientX) {
        if (!isDragging) return;
        const dx = clientX - dragStartX;
        offsetX = dragStartOffset + dx;
        applyTransform(false);
        checkSeam();
        updateCenter();
    }

    function onDragEnd() {
        if (!isDragging) return;
        isDragging = false;
        track.style.cursor = 'grab';
        // Restart auto scroll after delay
        userInteractionTimer = setTimeout(() => {
            isUserInteracting = false;
            lastTime = performance.now();
            rafId = requestAnimationFrame(autoScrollLoop);
        }, 2500);
    }

    // Mouse drag
    viewport.addEventListener('mousedown', (e) => { e.preventDefault(); onDragStart(e.clientX); });
    window.addEventListener('mousemove', (e) => { if (isDragging) onDragMove(e.clientX); });
    window.addEventListener('mouseup', onDragEnd);

    // Touch drag
    viewport.addEventListener('touchstart', (e) => { onDragStart(e.touches[0].clientX); }, { passive: true });
    viewport.addEventListener('touchmove', (e) => { onDragMove(e.touches[0].clientX); }, { passive: true });
    viewport.addEventListener('touchend', onDragEnd, { passive: true });

    // ── 10. Pause auto-scroll on section hover ──
    section.addEventListener('mouseenter', () => {
        isUserInteracting = true;
        clearTimeout(userInteractionTimer);
    });
    section.addEventListener('mouseleave', () => {
        if (!isDragging) {
            userInteractionTimer = setTimeout(() => {
                isUserInteracting = false;
            }, 500);
        }
    });

    // (Orb logic removed for cleaner timeline look)

    // ── 13. GSAP header reveal ──
    if (typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined') {
        gsap.registerPlugin(ScrollTrigger);
        gsap.fromTo('.pj-header',
            { y: 40, opacity: 0 },
            {
                y: 0, opacity: 1, duration: 0.9, ease: 'power3.out',
                scrollTrigger: { trigger: '#our-works', start: 'top 75%', once: true }
            }
        );
        gsap.fromTo('.pj-timeline-unified',
            { opacity: 0 },
            {
                opacity: 1, duration: 1, ease: 'power2.out',
                scrollTrigger: { trigger: '#our-works', start: 'top 70%', once: true }
            }
        );
    }

    // ── 14. Initialize: measure → position → start RAF ──
    // Wait for fonts/images to settle then boot
    function boot() {
        centerOnMiddle();
        track.style.cursor = 'grab';
        lastTime = performance.now();
        rafId = requestAnimationFrame(autoScrollLoop);
    }

    // Defer until section is in/near viewport (IntersectionObserver for performance)
    const bootObserver = new IntersectionObserver((entries) => {
        if (entries[0].isIntersecting) {
            bootObserver.disconnect();
            requestAnimationFrame(() => requestAnimationFrame(boot));
        }
    }, { rootMargin: '200px' });
    bootObserver.observe(section);

    window.addEventListener('resize', () => {
        cancelAnimationFrame(rafId);
        setTimeout(() => {
            populateTrack();
            centerOnMiddle();
            lastTime = performance.now();
            rafId = requestAnimationFrame(autoScrollLoop);
        }, 150);
    });
});

// ── Modal open/close ──
function pjOpenModal(id, proj, iconClass) {
    const modal = document.getElementById('pj-modal');
    if (!modal) return;

    document.getElementById('pj-modal-icon').innerHTML = `<i class="fas ${iconClass || 'fa-laptop-code'}"></i>`;
    document.getElementById('pj-modal-title').textContent = proj.title || '';
    document.getElementById('pj-modal-desc').textContent = proj.desc || '';
    document.getElementById('pj-modal-client').textContent = proj.client || '';
    document.getElementById('pj-modal-year').textContent = proj.date || '';

    // Tech badges
    const techWrap = document.getElementById('pj-modal-tech');
    techWrap.innerHTML = '';
    (proj.tech || []).forEach(t => {
        const b = document.createElement('span');
        b.className = 'pj-tech-badge';
        b.textContent = t;
        techWrap.appendChild(b);
    });

    // Link
    const linkEl = document.getElementById('pj-modal-link');
    if (proj.link && proj.link !== '#') {
        linkEl.href = proj.link;
        linkEl.style.display = 'inline-flex';
    } else {
        linkEl.style.display = 'none';
    }

    modal.classList.add('is-open');
    document.body.style.overflow = 'hidden';
}

document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('pj-modal');
    const closeBtn = document.getElementById('pj-modal-close');
    const backdrop = document.getElementById('pj-modal-backdrop');

    function pjCloseModal() {
        if (!modal) return;
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    if (closeBtn) closeBtn.addEventListener('click', pjCloseModal);
    if (backdrop) backdrop.addEventListener('click', pjCloseModal);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && modal.classList.contains('is-open')) pjCloseModal();
    });
});



// NOTE: The old native-scroll parallax handlers for #our-works were removed.
// They conflicted with GSAP ScrollTrigger pin — once GSAP pinned the section
// (position: fixed), getBoundingClientRect() on #what-we-do gave wrong values,
// causing opacity to lock at 0.4 and translateY to shift 80px down.
// The GSAP entrance animation (scale + glide) handles the reveal instead.

document.addEventListener('DOMContentLoaded', () => {
    // =========================================
    // STICKY SCROLL NAVBAR LOGO ANIMATION & SCROLL SPY
    // =========================================
    const nav = document.querySelector('.premium-nav');
    const navLinks = document.querySelectorAll('.nav-link');
    const sections = document.querySelectorAll('section');

    if (nav) {
        let navTicking = false;
        const darkSections = Array.from(document.querySelectorAll('#client_form_section, footer, #rlabzStatsSection'));
        const allSections = Array.from(sections);

        const onNavScroll = () => {
            const currentScrollY = window.scrollY;
            const navCenterY = 40;
            const halfWindowH = window.innerHeight / 2;

            // --- BATCH ALL DOM READS FIRST ---
            let isOverDark = false;
            for (let i = 0; i < darkSections.length; i++) {
                const rect = darkSections[i].getBoundingClientRect();
                if (rect.top <= 75 && rect.bottom >= 15) {
                    isOverDark = true;
                    break;
                }
            }

            let currentSectionId = '';
            for (let i = 0; i < allSections.length; i++) {
                const rect = allSections[i].getBoundingClientRect();
                if (rect.top <= halfWindowH) {
                    currentSectionId = allSections[i].getAttribute('id');
                }
            }

            let matchingLink = null;
            if (currentSectionId) {
                for (let i = 0; i < navLinks.length; i++) {
                    if (navLinks[i].getAttribute('href') === `#${currentSectionId}`) {
                        matchingLink = navLinks[i];
                        break;
                    }
                }
            }

            // --- BATCH ALL DOM WRITES AFTERWARDS ---
            nav.classList.toggle('scrolled', currentScrollY > 50);
            nav.classList.toggle('nav-over-dark', isOverDark || currentScrollY < 50);

            if (matchingLink && !matchingLink.classList.contains('active')) {
                navLinks.forEach(link => link.classList.remove('active'));
                matchingLink.classList.add('active');
            }

            navTicking = false;
        };

        window.addEventListener('scroll', () => {
            if (!navTicking) {
                navTicking = true;
                requestAnimationFrame(onNavScroll);
            }
        }, { passive: true });

        // Trigger once on load in case user refreshed while down the page
        onNavScroll();
    }
});

// =========================================
// ABOUT / DISCOVER RLABZ - SCROLL ANIMATIONS (GSAP + ScrollTrigger)
// =========================================
document.addEventListener('DOMContentLoaded', () => {
    if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') return;
    gsap.registerPlugin(ScrollTrigger);

    const aboutSection = document.getElementById('aboutUsSection');
    if (!aboutSection) return;

    const stDefaults = { trigger: aboutSection, start: 'top 80%', once: true };

    // 1. Main Image — Scale-in + Fade
    const imgHero = aboutSection.querySelector('.img-hero');
    if (imgHero) {
        gsap.fromTo(imgHero,
            { opacity: 0, scale: 0.85, visibility: 'hidden' },
            {
                opacity: 1, scale: 1, visibility: 'visible', duration: 1, ease: 'power3.out',
                scrollTrigger: stDefaults
            }
        );
    }

    // 2. Overlap Image — Slide from Right
    const imgOverlap = aboutSection.querySelector('.img-overlap');
    if (imgOverlap) {
        gsap.fromTo(imgOverlap,
            { opacity: 0, x: 80, visibility: 'hidden' },
            {
                opacity: 1, x: 0, visibility: 'visible', duration: 0.9, ease: 'power3.out', delay: 0.3,
                scrollTrigger: stDefaults
            }
        );
    }

    // 3. Innovation Hub Card — Elastic Bounce-in
    const statCard = aboutSection.querySelector('.floating-stat-card');
    if (statCard) {
        gsap.fromTo(statCard,
            { opacity: 0, y: 40, scale: 0.6, visibility: 'hidden' },
            {
                opacity: 1, y: 0, scale: 1, visibility: 'visible', duration: 1, ease: 'elastic.out(1, 0.5)', delay: 0.6,
                scrollTrigger: stDefaults
            }
        );
    }

    // 4. Badge — Slide Down + Fade
    const badge = aboutSection.querySelector('.about-badge');
    if (badge) {
        gsap.fromTo(badge,
            { opacity: 0, y: -20, visibility: 'hidden' },
            {
                opacity: 1, y: 0, visibility: 'visible', duration: 0.6, ease: 'power2.out', delay: 0.15,
                scrollTrigger: stDefaults
            }
        );
    }

    // 5. Heading — Fade-up the whole container
    const heading = aboutSection.querySelector('.about-heading');
    if (heading) {
        gsap.fromTo(heading,
            { opacity: 0, y: 30, visibility: 'hidden' },
            {
                opacity: 1, y: 0, visibility: 'visible', duration: 0.7, ease: 'power3.out', delay: 0.3,
                scrollTrigger: stDefaults
            }
        );
    }

    // 6. Paragraph — Fade-up
    const lead = aboutSection.querySelector('.about-lead');
    if (lead) {
        gsap.fromTo(lead,
            { opacity: 0, y: 25, visibility: 'hidden' },
            {
                opacity: 1, y: 0, visibility: 'visible', duration: 0.7, ease: 'power2.out', delay: 0.5,
                scrollTrigger: stDefaults
            }
        );
    }

    // 7. Blockquote — Border Draw + Text Fade
    const quote = aboutSection.querySelector('.about-quote');
    if (quote) {
        quote.classList.add('anim-ready');

        const qTl = gsap.timeline({
            scrollTrigger: stDefaults,
            delay: 0.7
        });

        qTl.set(quote, { visibility: 'visible' });
        // Draw the pseudo-element border via scaleY
        qTl.fromTo(quote, { '--quote-border-scale': '0' }, {
            '--quote-border-scale': '1', duration: 0.5, ease: 'power2.inOut'
        });
        // Fade in quote text overlapping border draw
        qTl.fromTo(quote, { opacity: 0 }, { opacity: 1, duration: 0.5, ease: 'power2.out' }, '-=0.3');
    }

    // 8. Incubation Card — Slide Up
    const incubationCard = aboutSection.querySelector('.incubation-card');
    if (incubationCard) {
        gsap.fromTo(incubationCard,
            { opacity: 0, y: 40, visibility: 'hidden' },
            {
                opacity: 1, y: 0, visibility: 'visible', duration: 0.8, ease: 'power3.out', delay: 0.9,
                scrollTrigger: stDefaults
            }
        );
    }
});

// --- Custom Curved Horizontal Scrolling Timeline (GSAP + ScrollTrigger) ---
let timelineCtx = null;
let dynamicTimelineBuilt = false;

function refreshTimeline() {
    const timelineWrapper = document.querySelector('.timeline-section-wrapper');
    const prevBtn = document.querySelector('.timeline-prev');
    const nextBtn = document.querySelector('.timeline-next');
    const viewAllBtn = document.querySelector('.view-all-projects-btn');

    if (window.RLABZ_PROJECTS && window.RLABZ_PROJECTS.length > 0) {
        if (prevBtn) prevBtn.style.display = '';
        if (nextBtn) nextBtn.style.display = '';
        if (viewAllBtn) viewAllBtn.style.display = '';
        buildDynamicTimeline();
        dynamicTimelineBuilt = true;
        initCurvedTimeline();
    } else if (window.RLABZ_PROJECTS_LOADED) {
        // Database not connected or returned 0 projects
        dynamicTimelineBuilt = true;
        if (prevBtn) prevBtn.style.display = 'none';
        if (nextBtn) nextBtn.style.display = 'none';
        if (viewAllBtn) viewAllBtn.style.display = 'none';

        if (timelineCtx) {
            timelineCtx.revert();
            timelineCtx = null;
        }

        if (timelineWrapper) {
            timelineWrapper.innerHTML = `
                <div class="timeline-empty-state">
                    <div class="empty-icon"><i class="fa-solid fa-folder-open"></i></div>
                    <h3>No Projects Available</h3>
                    <p>${window.RLABZ_PROJECTS_ERROR === 'Database not connected' ? 'Database connection could not be established. Please ensure the database server is running.' : 'No projects have been published yet.'}</p>
                </div>
            `;
        }
    }
}

window.addEventListener('projectsLoaded', () => {
    refreshTimeline();
});

if (window.RLABZ_PROJECTS && window.RLABZ_PROJECTS.length > 0) {
    refreshTimeline();
}

// Fallback for timeline if projectsLoaded takes time
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        if (!dynamicTimelineBuilt) {
            refreshTimeline();
        }
    }, 600);
});

function buildDynamicTimeline() {
    const scrollContent = document.querySelector('.timeline-scroll-content');
    if (!scrollContent || !window.RLABZ_PROJECTS || window.RLABZ_PROJECTS.length === 0) return;

    // Remove existing nodes and cards
    const existing = scrollContent.querySelectorAll('.timeline-node, .timeline-card');
    existing.forEach(el => el.remove());

    // Sort projects ascending: oldest year / oldest project first at the start of the timeline.
    // Within the same year, order chronologically by db_id ascending so newly added projects come as the latest (last) in that specific year.
    const projects = [...window.RLABZ_PROJECTS].sort((a, b) => {
        const yearA = parseInt(a.year) || 0;
        const yearB = parseInt(b.year) || 0;
        if (yearA !== yearB) {
            return yearA - yearB; // Oldest year first
        }
        const idA = a.db_id !== undefined ? Number(a.db_id) : (parseInt(a.id) || 0);
        const idB = b.db_id !== undefined ? Number(b.db_id) : (parseInt(b.id) || 0);
        if (idA !== idB) {
            return idA - idB;
        }
        return 0;
    });

    // Base X offset
    let currentX = 240;
    let isBottom = true;
    const colors = ['#27A3FF', '#43AE47', '#002C49', '#1689D6', '#2E7C31'];

    projects.forEach((proj, idx) => {
        const top = isBottom ? 340 : 160;
        const color = colors[idx % colors.length];

        // Node
        const node = document.createElement('div');
        node.className = `timeline-node node-${isBottom ? 'bottom' : 'top'} clean-node`;
        node.style.left = `${currentX}px`;
        node.style.top = `${top}px`;
        node.style.setProperty('--node-color', color);
        node.innerHTML = `<div class="node-inner" style="color: ${color}">${proj.year || 'N/A'}</div>`;

        // Connecting Line
        const line = document.createElement('div');
        line.style.position = 'absolute';
        line.style.width = '2px';
        line.style.left = '50%';
        line.style.transform = 'translateX(-50%)';
        line.style.backgroundColor = color;
        line.style.opacity = '0.5';
        line.style.zIndex = '-1';
        if (isBottom) {
            line.style.top = '100%';
            line.style.height = '60px';
        } else {
            line.style.bottom = '100%';
            line.style.height = '60px';
        }
        // Removed dynamic inline line injection since it conflicts with CSS overrides
        // node.appendChild(line);

        scrollContent.appendChild(node);

        // Card
        const cardLeft = currentX - 100; // Center the 220px card
        const card = document.createElement('div');
        card.className = `timeline-card clean-card card-${isBottom ? 'bottom' : 'top'}`;
        card.style.left = `${cardLeft}px`;
        card.setAttribute('data-node', idx);

        const basePath = window.location.pathname.includes('/public/') ? '' : 'public/';
        card.innerHTML = `
            <a href="${basePath}project-details.html?id=${proj.id}" class="clean-card-link">
                <h3 class="card-title">${proj.title}</h3>
                <p class="card-desc">${proj.category}. ${proj.shortDescription}</p>
            </a>
        `;
        scrollContent.appendChild(card);

        currentX += 260;
        isBottom = !isBottom;
    });

    // Update SVG Paths
    const svgs = scrollContent.querySelectorAll('svg.timeline-svg-path');
    if (svgs.length > 0) {
        const endX = currentX - 260;
        const newWidth = endX + 150; // Tighter padding at the end
        scrollContent.style.width = `${newWidth}px`;

        svgs.forEach(svg => {
            svg.setAttribute('viewBox', `0 0 ${newWidth} 520`);
            svg.style.width = `${newWidth}px`;
        });

        const ghostWrapper = scrollContent.querySelector('div[style*="pointer-events: none"]');
        if (ghostWrapper) ghostWrapper.style.width = `${newWidth}px`;

        const clipRect = document.querySelector('#svg-clip rect');
        if (clipRect) clipRect.setAttribute('width', newWidth);

        // Generate the curvy path
        let d = "M 0 250 C 80 250 150 340 240 340";
        let curX = 240;
        let atBottom = true;

        for (let i = 0; i < projects.length - 1; i++) {
            if (atBottom) {
                // curve to top
                d += ` C ${curX + 110} 340 ${curX + 150} 160 ${curX + 260} 160`;
            } else {
                // curve to bottom
                d += ` C ${curX + 110} 160 ${curX + 150} 340 ${curX + 260} 340`;
            }
            curX += 260;
            atBottom = !atBottom;
        }

        const path1 = document.querySelector('#road-path');
        if (path1) path1.setAttribute('d', d);

        // Also update the ghost track in the HTML to match
        const pathBase = document.querySelector('#road-path-base');
        if (pathBase) pathBase.setAttribute('d', d);
    }

    // Initial auto-scroll to extreme right for mobile
    const pinContainer = document.querySelector('.timeline-pin-container');
    if (pinContainer) {
        pinContainer.scrollLeft = pinContainer.scrollWidth;
    }
}

function initCurvedTimeline() {
    if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') return;

    gsap.registerPlugin(ScrollTrigger);

    const pinContainer = document.querySelector('.timeline-pin-container');
    const scrollContent = document.querySelector('.timeline-scroll-content');

    if (!pinContainer || !scrollContent) return;

    // --- Section Title: scroll-scrubbed glide up ---
    const worksTitle = document.querySelector('#our-works .section-title');
    if (worksTitle) {
        // Start tiny & far below — rocket up energetically as section enters view
        gsap.fromTo(worksTitle,
            { opacity: 0, y: 140, scale: 0.35, transformOrigin: 'center bottom' },
            {
                opacity: 1,
                y: 0,
                scale: 1,
                ease: 'power4.out',
                scrollTrigger: {
                    trigger: '#our-works',
                    start: 'top 100%',  // fire as soon as section enters viewport bottom
                    end: 'top 30%',   // complete quickly — energetic, not slow
                    scrub: 0.6,         // tight scrub = snappy, physical feel
                }
            }
        );
    }

    // --- Dark Card Entrance: glide up from slightly below ---
    gsap.set(pinContainer, { opacity: 0, y: 60 });
    gsap.to(pinContainer, {
        opacity: 1,
        y: 0,
        duration: 1.0,
        ease: 'expo.out',
        delay: 0.15,
        onComplete: () => gsap.set(pinContainer, { clearProps: 'all' }),
        scrollTrigger: {
            trigger: '#our-works',
            start: 'top 85%',
            once: true
        }
    });

    if (timelineCtx) {
        timelineCtx.revert();
    }

    // Unified horizontal scrolling timeline for all viewports (desktop, tablet, mobile)
    timelineCtx = gsap.context(() => {
        const containerWidth = pinContainer.offsetWidth;
        const totalScrollDistance = scrollContent.scrollWidth - containerWidth;

        const cards = gsap.utils.toArray('.timeline-card');
        const nodes = gsap.utils.toArray('.timeline-node');

        if (totalScrollDistance > 0) {
            // Enable horizontal scroll via mouse wheel, touch, or navigation buttons. Start from extreme right.
            pinContainer.scrollLeft = totalScrollDistance;
            let targetScroll = totalScrollDistance;

            // Navigation Buttons Logic
            const prevBtn = document.querySelector('.timeline-prev');
            const nextBtn = document.querySelector('.timeline-next');
            let activePrevBtn = prevBtn;
            let activeNextBtn = nextBtn;

            if (prevBtn && nextBtn) {
                activePrevBtn = prevBtn.cloneNode(true);
                activeNextBtn = nextBtn.cloneNode(true);
                prevBtn.parentNode.replaceChild(activePrevBtn, prevBtn);
                nextBtn.parentNode.replaceChild(activeNextBtn, nextBtn);

                activePrevBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    const scrollStep = Math.max(260, containerWidth * 0.65);
                    targetScroll = Math.max(0, pinContainer.scrollLeft - scrollStep);
                    gsap.to(pinContainer, { scrollLeft: targetScroll, duration: 0.6, ease: "power2.out", overwrite: "auto", onUpdate: updateButtons });
                });
                activeNextBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    const scrollStep = Math.max(260, containerWidth * 0.65);
                    targetScroll = Math.min(totalScrollDistance, pinContainer.scrollLeft + scrollStep);
                    gsap.to(pinContainer, { scrollLeft: targetScroll, duration: 0.6, ease: "power2.out", overwrite: "auto", onUpdate: updateButtons });
                });
            }

            const updateButtons = () => {
                if (!activePrevBtn || !activeNextBtn) return;
                const currentLeft = pinContainer.scrollLeft;
                if (currentLeft <= 5) activePrevBtn.classList.add('disabled');
                else activePrevBtn.classList.remove('disabled');

                if (currentLeft >= totalScrollDistance - 5) activeNextBtn.classList.add('disabled');
                else activeNextBtn.classList.remove('disabled');

                // --- Road Mask Width (clipping div grows to show more of the SVG) ---
                const maskPath = document.querySelector('#road-mask-path');
                if (maskPath) {
                    maskPath.style.width = (currentLeft + containerWidth) + 'px';
                }

                // Trigger cascade for newly revealed nodes
                nodes.forEach((node, index) => {
                    const nodeLeft = parseInt(node.style.left || 0);
                    if (nodeLeft < currentLeft + containerWidth + 120) {
                        if (!node.classList.contains('revealed')) {
                            node.classList.add('revealed');
                            gsap.fromTo(node,
                                { scale: 0.85, opacity: 0 },
                                { scale: 1, opacity: 1, duration: 0.6, ease: 'back.out(1.7)', delay: (index % 3) * 0.05 }
                            );
                        }
                    }
                });

                // Trigger cascade for newly revealed cards
                cards.forEach((card, index) => {
                    const cardLeft = parseInt(card.style.left || 0);
                    if (cardLeft < currentLeft + containerWidth + 120) {
                        if (!card.classList.contains('revealed')) {
                            card.classList.add('revealed');
                            const isTop = card.classList.contains('card-top');
                            gsap.fromTo(card,
                                { y: isTop ? -20 : 20, opacity: 0 },
                                { y: 0, opacity: 1, duration: 0.8, ease: 'back.out(1.4)', delay: (index % 3) * 0.1 }
                            );
                        }
                    }
                });
            };

            // --- Touch Swipe Handler for Mobile / Tablets ---
            let touchStartX = 0;
            let touchStartY = 0;
            let touchStartScrollLeft = 0;
            let touchLastX = 0;
            let touchLastTime = 0;
            let touchVelocity = 0;
            let isHorizontalSwipe = null;
            let isSwipingTimeline = false;

            pinContainer.addEventListener('touchstart', (e) => {
                if (e.touches.length !== 1) return;
                gsap.killTweensOf(pinContainer);
                touchStartX = e.touches[0].clientX;
                touchStartY = e.touches[0].clientY;
                touchLastX = touchStartX;
                touchLastTime = Date.now();
                touchStartScrollLeft = pinContainer.scrollLeft;
                touchVelocity = 0;
                isHorizontalSwipe = null;
                isSwipingTimeline = false;
            }, { passive: true });

            pinContainer.addEventListener('touchmove', (e) => {
                if (e.touches.length !== 1) return;
                const currentX = e.touches[0].clientX;
                const currentY = e.touches[0].clientY;
                const dx = currentX - touchStartX;
                const dy = currentY - touchStartY;

                if (isHorizontalSwipe === null && (Math.abs(dx) > 5 || Math.abs(dy) > 5)) {
                    isHorizontalSwipe = Math.abs(dx) >= Math.abs(dy);
                }

                if (isHorizontalSwipe) {
                    if (e.cancelable) e.preventDefault();
                    e.stopPropagation();
                    isSwipingTimeline = true;

                    const now = Date.now();
                    const dt = now - touchLastTime;
                    if (dt > 0) {
                        touchVelocity = (currentX - touchLastX) / dt;
                        touchLastX = currentX;
                        touchLastTime = now;
                    }

                    pinContainer.scrollLeft = touchStartScrollLeft - dx;
                    targetScroll = pinContainer.scrollLeft;
                    updateButtons();
                }
            }, { passive: false });

            pinContainer.addEventListener('touchend', () => {
                if (isSwipingTimeline) {
                    if (Math.abs(touchVelocity) > 0.2) {
                        const momentum = touchVelocity * 280;
                        const finalScroll = Math.max(0, Math.min(totalScrollDistance, pinContainer.scrollLeft - momentum));
                        gsap.to(pinContainer, {
                            scrollLeft: finalScroll,
                            duration: 0.7,
                            ease: "power2.out",
                            overwrite: "auto",
                            onUpdate: updateButtons
                        });
                    }
                    setTimeout(() => {
                        isSwipingTimeline = false;
                    }, 120);
                }
            }, { passive: true });

            // --- Desktop Mouse Drag Handler ---
            let isMouseDown = false;
            let mouseStartX = 0;
            let mouseStartScrollLeft = 0;
            let mouseLastX = 0;
            let mouseLastTime = 0;
            let mouseVelocity = 0;
            let isMouseDragging = false;

            pinContainer.addEventListener('mousedown', (e) => {
                if (e.button !== 0 || e.target.closest('.timeline-nav-btn')) return;
                isMouseDown = true;
                isMouseDragging = false;
                mouseStartX = e.clientX;
                mouseLastX = mouseStartX;
                mouseLastTime = Date.now();
                mouseStartScrollLeft = pinContainer.scrollLeft;
                mouseVelocity = 0;
                gsap.killTweensOf(pinContainer);
            });

            window.addEventListener('mousemove', (e) => {
                if (!isMouseDown) return;
                const dx = e.clientX - mouseStartX;
                if (!isMouseDragging && Math.abs(dx) > 5) {
                    isMouseDragging = true;
                    pinContainer.style.cursor = 'grabbing';
                    pinContainer.style.userSelect = 'none';
                }
                if (isMouseDragging) {
                    e.preventDefault();
                    const now = Date.now();
                    const dt = now - mouseLastTime;
                    if (dt > 0) {
                        mouseVelocity = (e.clientX - mouseLastX) / dt;
                        mouseLastX = e.clientX;
                        mouseLastTime = now;
                    }
                    pinContainer.scrollLeft = mouseStartScrollLeft - dx;
                    targetScroll = pinContainer.scrollLeft;
                    updateButtons();
                }
            });

            window.addEventListener('mouseup', () => {
                if (isMouseDown) {
                    isMouseDown = false;
                    pinContainer.style.cursor = '';
                    pinContainer.style.userSelect = '';
                    if (isMouseDragging) {
                        if (Math.abs(mouseVelocity) > 0.2) {
                            const momentum = mouseVelocity * 250;
                            const finalScroll = Math.max(0, Math.min(totalScrollDistance, pinContainer.scrollLeft - momentum));
                            gsap.to(pinContainer, {
                                scrollLeft: finalScroll,
                                duration: 0.6,
                                ease: "power2.out",
                                overwrite: "auto",
                                onUpdate: updateButtons
                            });
                        }
                        setTimeout(() => { isMouseDragging = false; }, 100);
                    }
                }
            });

            // Prevent link clicks during swipe or drag
            pinContainer.addEventListener('click', (e) => {
                if (isSwipingTimeline || isMouseDragging) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            }, true);

            pinContainer.addEventListener('scroll', () => {
                if (!gsap.isTweening(pinContainer)) {
                    targetScroll = pinContainer.scrollLeft;
                    updateButtons();
                }
            }, { passive: true });

            pinContainer.addEventListener('wheel', (evt) => {
                // Only intercept if scrolling vertically and we have horizontal space
                if (Math.abs(evt.deltaY) > Math.abs(evt.deltaX)) {
                    const delta = evt.deltaY;
                    const atStart = pinContainer.scrollLeft <= 5 && delta > 0;
                    const atEnd = pinContainer.scrollLeft >= (totalScrollDistance - 5) && delta < 0;

                    if (!atStart && !atEnd) {
                        evt.preventDefault();
                        targetScroll -= delta * 0.45;
                        targetScroll = Math.max(0, Math.min(targetScroll, totalScrollDistance));

                        gsap.to(pinContainer, {
                            scrollLeft: targetScroll,
                            duration: 1.4,
                            ease: "power2.out",
                            overwrite: "auto",
                            onUpdate: updateButtons
                        });
                    }
                }
            }, { passive: false });

            // Initial trigger
            updateButtons();
        } else {
            nodes.forEach((node, index) => {
                gsap.fromTo(node,
                    { opacity: 0, scale: 0.5 },
                    {
                        opacity: 1,
                        scale: 1,
                        duration: 0.8,
                        delay: index * 0.1,
                        ease: 'back.out(1.7)',
                        scrollTrigger: {
                            trigger: '#our-works',
                            start: 'top 60%',
                            toggleActions: 'play none none reverse'
                        }
                    }
                );
            });

            cards.forEach((card, index) => {
                const isTop = card.classList.contains('card-top');
                const startY = isTop ? -40 : 40;
                gsap.fromTo(card,
                    { opacity: 0, y: startY },
                    {
                        opacity: 1,
                        y: 0,
                        duration: 1,
                        delay: index * 0.1 + 0.3,
                        ease: 'power2.out',
                        scrollTrigger: {
                            trigger: '#our-works',
                            start: 'top 60%',
                            toggleActions: 'play none none reverse'
                        }
                    }
                );
            });
        }
    });

    // Cleanup on window unload
    window.addEventListener('unload', () => {
        timelineCtx.revert();
    });

    let timelineResizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(timelineResizeTimer);
        timelineResizeTimer = setTimeout(() => {
            initCurvedTimeline();
        }, 250);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    // --- Elfsight Modal Logic ---
    const modal = document.getElementById('es-modal');
    const modalBackdrop = document.getElementById('es-modal-backdrop');
    const modalClose = document.getElementById('es-modal-close');
    const modalTitle = document.getElementById('es-modal-title');
    const modalDesc = document.getElementById('es-modal-desc');
    const modalYear = document.getElementById('es-modal-year');
    const modalTech = document.getElementById('es-modal-tech');
    const modalTeam = document.getElementById('es-modal-team');

    // We keep static data for preview purposes until the fetch API is fully integrated
    const projectData = {
        'euphoria': {
            title: 'Launch of Euphoria',
            year: '2019',
            desc: 'Our flagship techfest that brought together thousands of innovators and creators for a 3-day immersive experience. We set a new standard for college festivals with cutting edge technology integration.',
            team: [{ name: 'Alice S.', photo: 'images/logo1.png' }, { name: 'Bob J.', photo: 'images/logo1.png' }],
            tech: ['Event Management', 'TechFest', 'Innovation']
        },
        'campuscon': {
            title: 'CampusCon Initiative',
            year: '2020',
            desc: 'A major step towards integrating advanced campus networking solutions and fostering digital education. This initiative paved the way for seamless communication across departments.',
            team: [{ name: 'Charlie D.', photo: 'images/logo1.png' }],
            tech: ['Networking', 'Education', 'Infrastructure']
        },
        'ctrm': {
            title: 'CTRM Deployment',
            year: '2021',
            desc: 'Implementing the comprehensive CTRM platform to streamline administrative processes and boost productivity. This unified system replaced dozens of legacy tools.',
            team: [{ name: 'Diana P.', photo: 'images/logo1.png' }],
            tech: ['Enterprise Software', 'Management', 'System Integration']
        },
        'fesbud': {
            title: 'Fesbud Platform',
            year: '2023',
            desc: 'A budget management and financial tracking system designed specifically for our complex ecosystem. It allows real-time tracking of expenses and resource allocation.',
            team: [{ name: 'Evan R.', photo: 'images/logo1.png' }, { name: 'Fiona M.', photo: 'images/logo1.png' }],
            tech: ['FinTech', 'Budgeting', 'Analytics']
        },
        'arkon': {
            title: 'Arkon Expansion',
            year: '2025',
            desc: 'Our latest expansion into cutting-edge AI-driven solutions and infrastructure modernization. Arkon provides a scalable foundation for future AI projects.',
            team: [{ name: 'George H.', photo: 'images/logo1.png' }],
            tech: ['AI', 'Cloud Native', 'Modernization']
        }
    };

    // Event delegation is used below instead of static selection

    function openModal(projectId) {
        if (!modal || !projectData[projectId]) return;

        const data = projectData[projectId];

        modalTitle.textContent = data.title;
        modalDesc.textContent = data.desc;
        modalYear.textContent = data.year;

        // Populate Team Members
        if (modalTeam) {
            modalTeam.innerHTML = '';
            if (data.team && data.team.length) {
                data.team.forEach(member => {
                    const memberDiv = document.createElement('div');
                    memberDiv.className = 'es-team-member';
                    memberDiv.innerHTML = `
                        <img src="${member.photo}" alt="${member.name}" class="es-team-photo" onerror="this.src='images/logo1.png'">
                        <span class="es-team-name">${member.name}</span>
                    `;
                    modalTeam.appendChild(memberDiv);
                });
            }
        }

        // Populate tech badges
        if (modalTech) {
            modalTech.innerHTML = '';
            if (data.tech && data.tech.length) {
                data.tech.forEach(t => {
                    const badge = document.createElement('span');
                    badge.className = 'es-tech-badge';
                    badge.textContent = t;
                    modalTech.appendChild(badge);
                });
            }
        }

        modal.classList.add('is-open');
    }

    function closeModal() {
        if (modal) modal.classList.remove('is-open');
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.es-learn-more');
        if (btn) {
            e.preventDefault();
            const projectId = btn.getAttribute('data-project');
            openModal(projectId);
        }
    });

    if (modalClose) modalClose.addEventListener('click', closeModal);
    if (modalBackdrop) modalBackdrop.addEventListener('click', closeModal);

    // Close on escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeModal();
    });
});
