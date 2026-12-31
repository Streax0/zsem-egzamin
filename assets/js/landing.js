/**
 * ZSEM Tech – landing page interactions.
 * Adapted from the new landing design: navigation, scroll progress, back-to-top,
 * reveal/scroll-blur animations, gentle parallax/tilt (pointer + motion guarded)
 * and the infinite testimonials carousel. No dependencies.
 */
(function () {
    'use strict';

    const header = document.querySelector('.nav')?.closest('header') || document.querySelector('body > header');
    const progress = document.querySelector('.progress');
    const menuButton = document.querySelector('.menu-toggle');
    const navLinks = document.querySelector('.nav-links');
    const backToTop = document.querySelector('.back-to-top');
    const footer = document.querySelector('body > footer');
    const carouselControl = document.querySelector('.carousel-control');
    const reduceMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    let reduceMotion = reduceMotionQuery.matches;
    if (typeof reduceMotionQuery.addEventListener === 'function') {
        reduceMotionQuery.addEventListener('change', (event) => { reduceMotion = event.matches; });
    }

    /* ---------- Mobile menu ---------- */
    const setMenu = (open) => {
        if (!navLinks || !menuButton) return;
        navLinks.classList.toggle('open', open);
        menuButton.setAttribute('aria-expanded', String(open));
    };
    if (menuButton && navLinks) {
        menuButton.addEventListener('click', () => setMenu(!navLinks.classList.contains('open')));
        navLinks.addEventListener('click', (event) => { if (event.target.closest('a')) setMenu(false); });
        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || !navLinks.classList.contains('open')) return;
            setMenu(false);
            menuButton.focus();
        });
    }

    /* ---------- Section spy ---------- */
    const spy = navLinks
        ? [...navLinks.querySelectorAll('a:not(.btn)')]
            .map((link) => ({ link, section: document.querySelector(link.getAttribute('href')) }))
            .filter((item) => item.section)
        : [];
    const markSection = () => {
        if (!spy.length) return;
        const line = window.innerHeight * 0.4;
        spy.forEach(({ link, section }) => {
            const rect = section.getBoundingClientRect();
            if (rect.top <= line && rect.bottom > line) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
    };

    /* ---------- Scroll progress, header state, back-to-top ---------- */
    let footerHide = false;
    const footerInViewport = () => {
        if (!footer) return false;
        const rect = footer.getBoundingClientRect();
        return rect.top < window.innerHeight && rect.bottom > 0;
    };
    const updateBackToTop = () => {
        if (!backToTop) return;
        const show = window.scrollY > 500 && !footerHide;
        backToTop.classList.toggle('show', show);
        backToTop.classList.toggle('footer-hidden', footerHide);
    };
    if (footer) {
        footer.addEventListener('mouseenter', () => {
            footerHide = true;
            updateBackToTop();
        });
        footer.addEventListener('mouseleave', () => {
            if (!footerInViewport()) footerHide = false;
            updateBackToTop();
        });
    }

    let scrollFrame = null;
    const onScroll = () => {
        markSection();
        if (progress) {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            progress.style.setProperty('--p', max > 0 ? String(Math.min(1, Math.max(0, window.scrollY / max))) : '0');
        }
        if (header) header.classList.toggle('scrolled', window.scrollY > 8);
        if (footerHide && !footerInViewport()) footerHide = false;
        updateBackToTop();
    };
    const requestOnScroll = () => {
        if (scrollFrame) return;
        scrollFrame = requestAnimationFrame(() => {
            scrollFrame = null;
            onScroll();
        });
    };
    window.addEventListener('scroll', requestOnScroll, { passive: true });
    window.addEventListener('resize', requestOnScroll);
    onScroll();

    /* ---------- Reveal on scroll (with IO guard) ---------- */
    const revealItems = document.querySelectorAll('.reveal, .rise, .split');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
        revealItems.forEach((item) => observer.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add('in'));
    }

    const blurTargets = document.querySelectorAll('main section h2, main section h3, main section p, main section blockquote, .hero h1, footer h4');
    if ('IntersectionObserver' in window && !reduceMotion) {
        const blurObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in');
                    blurObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.18, rootMargin: '0px 0px -10% 0px' });
        blurTargets.forEach((text) => {
            text.classList.add('scroll-blur');
            blurObserver.observe(text);
        });
    }

    /* ---------- Parallax (pointer devices, motion allowed) ---------- */
    const canParallax = () => window.matchMedia('(hover: hover) and (pointer: fine)').matches && !reduceMotion;
    if (canParallax()) {
        const parallaxSections = [...document.querySelectorAll('main > section'), footer].filter(Boolean);
        const parallaxHeadings = new Map(parallaxSections.map((section) => [
            section, [...section.querySelectorAll(':scope > .wrap h2, :scope > .wrap h1, :scope > .wrap h4')]
        ]));
        let parallaxFrame = null;
        const updateParallax = () => {
            parallaxFrame = null;
            if (reduceMotion) return;
            const viewportCenter = window.innerHeight / 2;
            parallaxSections.forEach((section) => {
                const rect = section.getBoundingClientRect();
                if (rect.bottom < -200 || rect.top > window.innerHeight + 200) return;
                const distance = viewportCenter - (rect.top + rect.height / 2);
                const headingOffset = Math.max(-22, Math.min(22, distance * 0.055));
                const backgroundOffset = Math.max(-18, Math.min(18, distance * 0.035));
                section.style.setProperty('--parallax-bg', `${backgroundOffset.toFixed(2)}px`);
                parallaxHeadings.get(section).forEach((heading) => {
                    heading.style.setProperty('--parallax-y', `${headingOffset.toFixed(2)}px`);
                });
            });
        };
        const requestParallax = () => {
            if (parallaxFrame) return;
            parallaxFrame = requestAnimationFrame(updateParallax);
        };
        window.addEventListener('scroll', requestParallax, { passive: true });
        window.addEventListener('resize', requestParallax);
        updateParallax();
    }

    /* ---------- Gentle card tilt (access cards, quotes) ---------- */
    const canTilt = () => window.matchMedia('(hover: hover) and (pointer: fine)').matches && !reduceMotion;

    const accessGrid = document.querySelector('.access-grid');
    if (accessGrid && canTilt()) {
        let currentTiltCard = null;
        let tiltFrame = null;
        const resetTilt = (card) => {
            card.classList.remove('is-tilting');
            card.style.removeProperty('transform');
        };
        document.addEventListener('pointermove', (event) => {
            if (!canTilt()) { if (currentTiltCard) resetTilt(currentTiltCard); return; }
            const targetCard = event.target.closest?.('.access-card');
            let hoveredCard = targetCard && accessGrid.contains(targetCard) ? targetCard : null;
            if (currentTiltCard) {
                const rect = currentTiltCard.getBoundingClientRect();
                const insideCurrent = event.clientX >= rect.left && event.clientX <= rect.right
                    && event.clientY >= rect.top && event.clientY <= rect.bottom;
                if (insideCurrent) hoveredCard = currentTiltCard;
            }
            if (hoveredCard !== currentTiltCard) {
                if (currentTiltCard) resetTilt(currentTiltCard);
                currentTiltCard = hoveredCard;
            }
            if (!hoveredCard) return;
            hoveredCard.classList.add('is-tilting');
            if (tiltFrame) cancelAnimationFrame(tiltFrame);
            tiltFrame = requestAnimationFrame(() => {
                const rect = hoveredCard.getBoundingClientRect();
                const x = ((event.clientX - rect.left) / rect.width) * 2 - 1;
                const y = ((event.clientY - rect.top) / rect.height) * 2 - 1;
                hoveredCard.style.setProperty(
                    'transform',
                    `perspective(900px) rotateX(${(-y * 8).toFixed(2)}deg) rotateY(${(x * 8).toFixed(2)}deg) translateZ(8px)`,
                    'important'
                );
            });
        }, { passive: true });
        accessGrid.addEventListener('pointerleave', () => {
            if (currentTiltCard) resetTilt(currentTiltCard);
            currentTiltCard = null;
        });
    }

    /* ---------- Testimonials carousel ---------- */
    const quoteGrid = document.querySelector('.quote-grid');
    if (quoteGrid) {
        const originalQuotes = [...quoteGrid.querySelectorAll('.quote')];
        const quoteCount = originalQuotes.length;
        if (quoteCount > 0) {
            const quoteViewport = document.createElement('div');
            quoteViewport.className = 'quote-viewport';
            const quoteTrack = document.createElement('div');
            quoteTrack.className = 'quote-track';
            const cloneQuote = (quote) => {
                const clone = quote.cloneNode(true);
                clone.classList.remove('reveal', 'in', 'scroll-blur');
                clone.style.removeProperty('--d');
                clone.querySelectorAll('.scroll-blur, .in').forEach((element) => {
                    element.classList.remove('scroll-blur', 'in');
                });
                return clone;
            };
            originalQuotes.map(cloneQuote).forEach((clone) => quoteTrack.append(clone));
            originalQuotes.forEach((quote) => quoteTrack.append(quote));
            originalQuotes.map(cloneQuote).forEach((clone) => quoteTrack.append(clone));
            quoteViewport.append(quoteTrack);
            quoteGrid.append(quoteViewport);
            const quoteCards = [...quoteTrack.children];

            const originalStart = quoteCount;
            let activeIndex = originalStart;
            let carouselTimer = null;
            let carouselAnimating = false;
            let animationFallback = null;
            let carouselPaused = reduceMotion || !carouselControl;
            let interactionPaused = false;

            const setControlLabel = () => {
                if (!carouselControl) return;
                const label = carouselPaused ? 'Wznów przesuwanie opinii' : 'Zatrzymaj przesuwanie opinii';
                carouselControl.textContent = label;
                carouselControl.setAttribute('aria-label', label);
            };

            const setCardWidth = () => {
                const cardWidth = window.innerWidth <= 900
                    ? quoteViewport.clientWidth
                    : (quoteViewport.clientWidth - 208) / 3;
                quoteCards.forEach((card) => {
                    card.style.flexBasis = `${Math.max(220, cardWidth)}px`;
                });
            };

            const updateQuoteClasses = () => {
                quoteCards.forEach((card, index) => {
                    card.classList.remove('is-active', 'is-side', 'is-distant');
                    if (index === activeIndex) card.classList.add('is-active');
                    else if (Math.abs(index - activeIndex) === 1) card.classList.add('is-side');
                    else card.classList.add('is-distant');
                });
            };

            const positionTrack = (animate = true) => {
                const card = quoteCards[activeIndex];
                if (!card) return;
                const cardCenter = card.offsetLeft + card.offsetWidth / 2;
                const offset = cardCenter - quoteViewport.clientWidth / 2;
                quoteTrack.style.transition = animate && !reduceMotion
                    ? 'transform .85s var(--ease-out)'
                    : 'none';
                quoteTrack.style.transform = `translate3d(${-offset}px, 0, 0)`;
                updateQuoteClasses();
            };

            const finishAnimation = () => {
                if (animationFallback) {
                    clearTimeout(animationFallback);
                    animationFallback = null;
                }
                carouselAnimating = false;
                if (activeIndex >= originalStart + quoteCount) activeIndex = originalStart;
                if (activeIndex < originalStart) activeIndex = originalStart + quoteCount - 1;
                quoteTrack.style.transition = 'none';
                positionTrack(false);
            };

            const startAnimation = () => {
                carouselAnimating = true;
                if (animationFallback) clearTimeout(animationFallback);
                if (reduceMotion) {
                    finishAnimation();
                    return;
                }
                animationFallback = setTimeout(finishAnimation, 1100);
            };

            const goToQuote = (direction) => {
                if (carouselAnimating) return;
                activeIndex += direction;
                startAnimation();
                positionTrack(true);
            };

            const goToIndex = (index) => {
                if (carouselAnimating) return;
                const normalizedIndex = ((index - originalStart) % quoteCount + quoteCount) % quoteCount;
                activeIndex = originalStart + normalizedIndex;
                startAnimation();
                positionTrack(true);
            };

            quoteTrack.addEventListener('transitionend', (event) => {
                if (event.propertyName !== 'transform') return;
                finishAnimation();
            });

            const startCarousel = () => {
                clearInterval(carouselTimer);
                if (carouselPaused || interactionPaused || document.hidden || reduceMotion) return;
                carouselTimer = setInterval(() => goToQuote(1), 5000);
            };
            const pauseCarousel = () => clearInterval(carouselTimer);

            if (carouselControl) {
                setControlLabel();
                carouselControl.addEventListener('click', () => {
                    carouselPaused = !carouselPaused;
                    setControlLabel();
                    if (carouselPaused) pauseCarousel();
                    else startCarousel();
                });
            }

            const setInteractionPaused = (paused) => {
                interactionPaused = paused;
                if (paused) pauseCarousel();
                else startCarousel();
            };

            quoteGrid.addEventListener('pointerover', (event) => {
                const quote = event.target.closest?.('.quote');
                if (quote?.classList.contains('is-active')) pauseCarousel();
            });
            quoteGrid.addEventListener('pointerout', (event) => {
                const quote = event.target.closest?.('.quote');
                const relatedQuote = event.relatedTarget?.closest?.('.quote');
                if (quote?.classList.contains('is-active') && relatedQuote !== quote && !interactionPaused) startCarousel();
            });
            quoteGrid.addEventListener('pointerleave', () => { if (!interactionPaused) startCarousel(); });
            quoteGrid.addEventListener('focusin', (event) => {
                if (event.target.closest?.('.quote') || event.target === carouselControl) setInteractionPaused(true);
            });
            quoteGrid.addEventListener('focusout', () => {
                if (!quoteGrid.contains(document.activeElement)) setInteractionPaused(false);
            });
            quoteGrid.addEventListener('click', (event) => {
                const quote = event.target.closest?.('.quote');
                if (!quote || quote.classList.contains('is-active')) return;
                const index = quoteCards.indexOf(quote);
                if (index < 0) return;
                const normalizedIndex = ((index - originalStart) % quoteCount + quoteCount) % quoteCount;
                goToIndex(originalStart + normalizedIndex);
                pauseCarousel();
                interactionPaused = true;
            });

            let touchStartX = null;
            quoteGrid.addEventListener('touchstart', (event) => {
                touchStartX = event.touches[0].clientX;
            }, { passive: true });
            quoteGrid.addEventListener('touchend', (event) => {
                if (touchStartX === null) return;
                const dx = event.changedTouches[0].clientX - touchStartX;
                touchStartX = null;
                if (Math.abs(dx) < 40) return;
                goToQuote(dx < 0 ? 1 : -1);
                if (!carouselPaused) startCarousel();
            }, { passive: true });

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) pauseCarousel();
                else startCarousel();
            });

            let carouselResizeFrame = null;
            window.addEventListener('resize', () => {
                if (carouselResizeFrame) return;
                carouselResizeFrame = requestAnimationFrame(() => {
                    carouselResizeFrame = null;
                    setCardWidth();
                    positionTrack(false);
                });
            });

            setCardWidth();
            positionTrack(false);
            startCarousel();
        }
    }

    /* ---------- Smooth in-page anchor focus handling (skip link / footer) ---------- */
    document.querySelectorAll('a[href^="#"]').forEach((link) => {
        link.addEventListener('click', () => {
            if (link.classList.contains('back-to-top') || link.classList.contains('skip-link')) return;
            setMenu(false);
        });
    });
})();
