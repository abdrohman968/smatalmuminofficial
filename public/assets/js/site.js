/**
 * Interaksi ringan situs sekolah.
 * Tanpa dependensi eksternal.
 */
(function () {
    'use strict';

    const body = document.body;
    const header = document.getElementById('siteHeader');
    const drawer = document.getElementById('mobileDrawer');
    const scrim = document.getElementById('drawerScrim');
    const searchPanel = document.getElementById('searchPanel');
    let lastFocused = null;

    function setExpanded(button, expanded) {
        if (button) button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    }

    function openDrawer(trigger) {
        if (!drawer) return;
        lastFocused = trigger || document.activeElement;
        drawer.classList.add('is-open');
        drawer.setAttribute('aria-hidden', 'false');
        if (scrim) scrim.hidden = false;
        body.classList.add('drawer-open');
        setExpanded(document.querySelector('[data-menu-open]'), true);
        const first = drawer.querySelector('a, button');
        if (first) first.focus();
    }

    function closeDrawer() {
        if (!drawer) return;
        drawer.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        if (scrim) scrim.hidden = true;
        body.classList.remove('drawer-open');
        setExpanded(document.querySelector('[data-menu-open]'), false);
        if (lastFocused && lastFocused.focus) lastFocused.focus();
    }

    function openSearch(trigger) {
        if (!searchPanel) return;
        lastFocused = trigger || document.activeElement;
        searchPanel.hidden = false;
        body.classList.add('search-open');
        const input = searchPanel.querySelector('input[type="search"]');
        if (input) {
            window.setTimeout(function () { input.focus(); }, 30);
        }
    }

    function closeSearch() {
        if (!searchPanel) return;
        searchPanel.hidden = true;
        body.classList.remove('search-open');
        if (lastFocused && lastFocused.focus) lastFocused.focus();
    }

    document.addEventListener('click', function (event) {
        const menuOpen = event.target.closest('[data-menu-open]');
        if (menuOpen) {
            event.preventDefault();
            openDrawer(menuOpen);
            return;
        }

        if (event.target.closest('[data-menu-close]')) {
            event.preventDefault();
            closeDrawer();
            return;
        }

        if (event.target === scrim) {
            closeDrawer();
            return;
        }

        if (event.target.closest('[data-search-open]')) {
            event.preventDefault();
            openSearch(event.target.closest('[data-search-open]'));
            return;
        }

        if (event.target.closest('[data-search-close]')) {
            event.preventDefault();
            closeSearch();
            return;
        }

        if (event.target === searchPanel) {
            closeSearch();
            return;
        }

        const dropToggle = event.target.closest('.nav-drop-toggle, .nav-drop-trigger');
        if (dropToggle) {
            event.preventDefault();
            const drop = dropToggle.closest('.nav-drop');
            const isOpen = drop.classList.toggle('is-open');
            setExpanded(dropToggle, isOpen);
            return;
        }

        if (!event.target.closest('.nav-drop')) {
            document.querySelectorAll('.nav-drop.is-open').forEach(function (drop) {
                drop.classList.remove('is-open');
                setExpanded(drop.querySelector('.nav-drop-toggle, .nav-drop-trigger'), false);
            });
        }

        const toastClose = event.target.closest('.toast-close');
        if (toastClose) {
            const toast = toastClose.closest('.toast');
            if (toast) toast.remove();
        }
    });

    document.addEventListener('focusin', function (event) {
        const drop = event.target.closest('.nav-drop');
        if (drop) {
            setExpanded(drop.querySelector('.nav-drop-toggle, .nav-drop-trigger'), true);
        }
    });

    document.addEventListener('focusout', function (event) {
        const drop = event.target.closest('.nav-drop');
        if (drop && !drop.contains(event.relatedTarget)) {
            drop.classList.remove('is-open');
            setExpanded(drop.querySelector('.nav-drop-toggle, .nav-drop-trigger'), false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;

        if (searchPanel && !searchPanel.hidden) {
            closeSearch();
            return;
        }

        const openDrop = document.querySelector('.nav-drop.is-open');
        if (openDrop) {
            openDrop.classList.remove('is-open');
            setExpanded(openDrop.querySelector('.nav-drop-toggle, .nav-drop-trigger'), false);
            return;
        }

        if (drawer && drawer.classList.contains('is-open')) {
            closeDrawer();
        }
    });

    function onScroll() {
        if (!header) return;
        header.classList.toggle('is-scrolled', window.scrollY > 8);
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Slider sorotan beranda: navigasi, autoplay, dan jeda saat interaksi.
    document.querySelectorAll('[data-hero-slider]').forEach(function (slider) {
        const slides = Array.prototype.slice.call(slider.querySelectorAll('[data-slide]'));
        if (slides.length < 2) return;

        const dots = Array.prototype.slice.call(slider.querySelectorAll('[data-hero-dot]'));
        const prev = slider.querySelector('[data-hero-prev]');
        const next = slider.querySelector('[data-hero-next]');
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const interval = 6500;
        let index = slides.findIndex(function (slide) {
            return slide.classList.contains('is-active');
        });
        let timer = null;
        let hovering = false;
        let focusWithin = false;

        if (index < 0) index = 0;

        function show(target) {
            index = (target + slides.length) % slides.length;
            slides.forEach(function (slide, i) {
                const active = i === index;
                slide.classList.toggle('is-active', active);
                if (active) {
                    slide.removeAttribute('aria-hidden');
                } else {
                    slide.setAttribute('aria-hidden', 'true');
                }
            });
            dots.forEach(function (dot, i) {
                const active = i === index;
                dot.classList.toggle('is-active', active);
                if (active) {
                    dot.setAttribute('aria-current', 'true');
                } else {
                    dot.removeAttribute('aria-current');
                }
            });
        }

        function stop() {
            if (timer !== null) {
                window.clearInterval(timer);
                timer = null;
            }
        }

        function play() {
            stop();
            if (hovering || focusWithin || reduceMotion.matches || document.hidden) return;
            timer = window.setInterval(function () {
                show(index + 1);
            }, interval);
        }

        slider.classList.add('is-ready');
        slider.setAttribute('tabindex', '0');

        if (prev) {
            prev.addEventListener('click', function () {
                show(index - 1);
                play();
            });
        }

        if (next) {
            next.addEventListener('click', function () {
                show(index + 1);
                play();
            });
        }

        dots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                show(Number(dot.getAttribute('data-hero-dot')) || 0);
                play();
            });
        });

        slider.addEventListener('mouseenter', function () {
            hovering = true;
            stop();
        });

        slider.addEventListener('mouseleave', function () {
            hovering = false;
            play();
        });

        slider.addEventListener('focusin', function () {
            focusWithin = true;
            stop();
        });

        slider.addEventListener('focusout', function (event) {
            if (!slider.contains(event.relatedTarget)) {
                focusWithin = false;
                play();
            }
        });

        slider.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                show(index - 1);
                play();
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                show(index + 1);
                play();
            }
        });

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                stop();
            } else {
                play();
            }
        });

        if (typeof reduceMotion.addEventListener === 'function') {
            reduceMotion.addEventListener('change', play);
        }

        show(index);
        play();
    });

    // Fokus ke bagian yang dituju saat membuka tautan beranchor.
    if (window.location.hash) {
        const target = document.getElementById(window.location.hash.slice(1));
        if (target) {
            window.setTimeout(function () {
                target.scrollIntoView({ block: 'start', behavior: 'smooth' });
            }, 80);
        }
    }
})();
