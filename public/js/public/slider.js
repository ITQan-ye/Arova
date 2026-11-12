/**
 * AROVA — Interactive Sliders & Mobile Carousels
 * 1. Full Hero Slider: Mouse Drag, Hand/Touch Swipe, Auto-Play, Discrete Dots, No Arrows.
 * 2. Mobile Design Cards Carousel: Snap Touch Scrolling, Next/Prev Buttons, Auto-Play & Counter.
 */

(function () {
    'use strict';

    /* ==========================================================================
       1. Hero Full Slider
       ========================================================================== */
    function initHeroSlider() {
        const sliderWrapper = document.getElementById('heroSlider');
        if (!sliderWrapper) return;

        const slides = sliderWrapper.querySelectorAll('.hero-slide');
        const dots = sliderWrapper.querySelectorAll('.hero-slider-dot');
        if (!slides.length) return;

        let currentIndex = 0;
        let slideInterval = null;
        const intervalTime = 4500; // 4.5s auto-play
        let isDragging = false;
        let startX = 0;
        let currentX = 0;
        let dragThreshold = 45;

        function goToSlide(index) {
            if (index < 0) {
                index = slides.length - 1;
            } else if (index >= slides.length) {
                index = 0;
            }

            slides.forEach((slide, i) => {
                slide.classList.remove('active', 'slide-prev');
                if (i === index) {
                    slide.classList.add('active');
                } else if (i < index) {
                    slide.classList.add('slide-prev');
                }
            });

            dots.forEach((dot, i) => {
                if (i === index) {
                    dot.classList.add('active');
                } else {
                    dot.classList.remove('active');
                }
            });

            currentIndex = index;
        }

        function nextSlide() {
            goToSlide(currentIndex + 1);
        }

        function prevSlide() {
            goToSlide(currentIndex - 1);
        }

        function startAutoPlay() {
            stopAutoPlay();
            slideInterval = setInterval(nextSlide, intervalTime);
        }

        function stopAutoPlay() {
            if (slideInterval) {
                clearInterval(slideInterval);
                slideInterval = null;
            }
        }

        // Attach Dot Click Handlers
        dots.forEach((dot, idx) => {
            dot.addEventListener('click', (e) => {
                e.stopPropagation();
                goToSlide(idx);
                startAutoPlay();
            });
        });

        // Mouse Drag Support
        sliderWrapper.addEventListener('mousedown', (e) => {
            // Only primary button
            if (e.button !== 0) return;
            isDragging = true;
            startX = e.clientX;
            currentX = e.clientX;
            sliderWrapper.classList.add('is-dragging');
            stopAutoPlay();
        });

        window.addEventListener('mousemove', (e) => {
            if (!isDragging) return;
            currentX = e.clientX;
        });

        window.addEventListener('mouseup', () => {
            if (!isDragging) return;
            isDragging = false;
            sliderWrapper.classList.remove('is-dragging');
            const diff = currentX - startX;
            if (Math.abs(diff) >= dragThreshold) {
                // In RTL layout: dragging left (negative) advances to next slide; dragging right (positive) goes to previous
                if (diff < 0) {
                    nextSlide();
                } else {
                    prevSlide();
                }
            }
            startAutoPlay();
        });

        // Touch Swipe Support for Hand Gestures
        let touchStartX = 0;
        let touchEndX = 0;

        sliderWrapper.addEventListener('touchstart', (e) => {
            touchStartX = e.touches[0].clientX;
            touchEndX = touchStartX;
            stopAutoPlay();
        }, { passive: true });

        sliderWrapper.addEventListener('touchmove', (e) => {
            touchEndX = e.touches[0].clientX;
        }, { passive: true });

        sliderWrapper.addEventListener('touchend', () => {
            const diff = touchEndX - touchStartX;
            if (Math.abs(diff) >= dragThreshold) {
                if (diff < 0) {
                    nextSlide();
                } else {
                    prevSlide();
                }
            }
            startAutoPlay();
        }, { passive: true });

        // Pause on Hover
        sliderWrapper.addEventListener('mouseenter', stopAutoPlay);
        sliderWrapper.addEventListener('mouseleave', () => {
            if (!isDragging) startAutoPlay();
        });

        // Initialize First Slide & Start
        goToSlide(0);
        startAutoPlay();
    }


    /* ==========================================================================
       2. Mobile Responsive Cards Carousels (Designs, Tailors, Fabric Shops)
       ========================================================================== */
    function setupCardsCarousel(wrapperId, trackId, prevBtnId, nextBtnId, counterId, autoScrollDelay = 4000) {
        const wrapper = document.getElementById(wrapperId);
        if (!wrapper) return;

        const track = document.getElementById(trackId);
        const prevBtn = document.getElementById(prevBtnId);
        const nextBtn = document.getElementById(nextBtnId);
        const counter = document.getElementById(counterId);
        if (!track) return;

        const slides = track.querySelectorAll('.design-card-slide');
        if (!slides.length) return;

        let autoScrollTimer = null;
        let activeIndex = 0;

        function isMobileView() {
            return window.innerWidth <= 768;
        }

        function updateCounter(index) {
            if (counter) {
                counter.textContent = (index + 1) + ' / ' + slides.length;
            }
        }

        function scrollToSlide(index) {
            if (!isMobileView()) return;
            if (index < 0) index = slides.length - 1;
            if (index >= slides.length) index = 0;

            const targetSlide = slides[index];
            if (targetSlide) {
                const scrollLeft = targetSlide.offsetLeft - track.offsetLeft;
                track.scrollTo({
                    left: scrollLeft,
                    behavior: 'smooth'
                });
            }
            activeIndex = index;
            updateCounter(activeIndex);
        }

        function nextCard() {
            if (!isMobileView()) return;
            let nextIndex = (activeIndex + 1) % slides.length;
            scrollToSlide(nextIndex);
        }

        function prevCard() {
            if (!isMobileView()) return;
            let prevIndex = (activeIndex - 1 + slides.length) % slides.length;
            scrollToSlide(prevIndex);
        }

        function startAutoPlay() {
            stopAutoPlay();
            if (isMobileView()) {
                autoScrollTimer = setInterval(nextCard, autoScrollDelay);
            }
        }

        function stopAutoPlay() {
            if (autoScrollTimer) {
                clearInterval(autoScrollTimer);
                autoScrollTimer = null;
            }
        }

        // Attach Button Controls
        if (nextBtn) {
            nextBtn.addEventListener('click', (e) => {
                e.preventDefault();
                nextCard();
                startAutoPlay();
            });
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', (e) => {
                e.preventDefault();
                prevCard();
                startAutoPlay();
            });
        }

        // Detect Hand Scroll Position to update Counter
        let scrollTimeout = null;
        track.addEventListener('scroll', () => {
            if (!isMobileView()) return;
            clearTimeout(scrollTimeout);
            scrollTimeout = setTimeout(() => {
                const trackCenter = track.scrollLeft + (track.offsetWidth / 2);
                let closestIndex = 0;
                let closestDist = Infinity;

                slides.forEach((slide, idx) => {
                    const slideCenter = slide.offsetLeft + (slide.offsetWidth / 2);
                    const dist = Math.abs(trackCenter - slideCenter);
                    if (dist < closestDist) {
                        closestDist = dist;
                        closestIndex = idx;
                    }
                });

                activeIndex = closestIndex;
                updateCounter(activeIndex);
            }, 60);
        }, { passive: true });

        // Touch & Hover Pause
        track.addEventListener('touchstart', stopAutoPlay, { passive: true });
        track.addEventListener('touchend', startAutoPlay, { passive: true });
        wrapper.addEventListener('mouseenter', stopAutoPlay);
        wrapper.addEventListener('mouseleave', startAutoPlay);

        // Start Auto Play if mobile
        updateCounter(0);
        startAutoPlay();

        window.addEventListener('resize', () => {
            if (isMobileView()) {
                startAutoPlay();
            } else {
                stopAutoPlay();
            }
        });
    }

    function initAllCarousels() {
        const wrappers = document.querySelectorAll('.design-carousel-wrapper');
        wrappers.forEach((wrapper, idx) => {
            const track = wrapper.querySelector('.design-cards-track');
            if (!track) return;
            const prevBtn = wrapper.querySelector('.carousel-nav-btn[id*="Prev"], .carousel-arrow-prev');
            const nextBtn = wrapper.querySelector('.carousel-nav-btn[id*="Next"], .carousel-arrow-next');
            const counter = wrapper.querySelector('.carousel-counter');

            const wrapperId = wrapper.id || ('carouselWrapper_' + idx);
            wrapper.id = wrapperId;
            const trackId = track.id || ('carouselTrack_' + idx);
            track.id = trackId;
            const prevBtnId = prevBtn ? (prevBtn.id || ('carouselPrev_' + idx)) : null;
            if (prevBtn) prevBtn.id = prevBtnId;
            const nextBtnId = nextBtn ? (nextBtn.id || ('carouselNext_' + idx)) : null;
            if (nextBtn) nextBtn.id = nextBtnId;
            const counterId = counter ? (counter.id || ('carouselCounter_' + idx)) : null;
            if (counter) counter.id = counterId;

            setupCardsCarousel(wrapperId, trackId, prevBtnId, nextBtnId, counterId, 4000 + (idx * 500));
        });
    }

    /* Initialize when DOM is ready */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initHeroSlider();
            initAllCarousels();
        });
    } else {
        initHeroSlider();
        initAllCarousels();
    }
})();
