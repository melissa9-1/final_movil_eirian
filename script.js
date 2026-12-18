document.addEventListener('DOMContentLoaded', function () {
    var menuBtn = document.querySelector('.menu-btn');
    var menu = document.querySelector('.menu');

    if (menuBtn && menu) {
        menuBtn.addEventListener('click', function () {
            menu.classList.toggle('activo');
        });
    }

    var track = document.querySelector('.carrusel-track');
    var slides = document.querySelectorAll('.carrusel-slide');
    var nextBtn = document.querySelector('.carrusel-control[data-direction="next"]');
    var prevBtn = document.querySelector('.carrusel-control[data-direction="prev"]');
    var dots = document.querySelectorAll('.carrusel-dot');
    var currentIndex = 0;
    var intervalTime = 4000;
    var timer = null;
    var visibleSlides = 3;
    var maxIndex = Math.max(0, slides.length - visibleSlides);

    function updateDots() {
        if (!dots || dots.length === 0) return;
        dots.forEach(function (dot, dotIndex) {
            dot.classList.toggle('activo', dotIndex === currentIndex);
        });
    }

    function stopCarousel() {
        if (timer !== null) {
            clearInterval(timer);
            timer = null;
        }
    }

    function startCarousel() {
        stopCarousel();
        timer = setInterval(function () {
            showSlide(currentIndex + 1);
        }, intervalTime);
    }

    function getSlideOffset() {
        var slideWidth = slides[0].getBoundingClientRect().width;
        var trackStyle = window.getComputedStyle(track);
        var gap = parseFloat(trackStyle.gap) || 0;
        return slideWidth + gap;
    }

    function getMaxIndex() {
        return Math.max(0, slides.length - visibleSlides);
    }

    var galeriaImagen = document.getElementById('galeria-principal');
    if (galeriaImagen) {
        var galeriaOriginal = galeriaImagen.dataset.src || galeriaImagen.src;
        var galeriaHover = galeriaImagen.dataset.hover;

        galeriaImagen.addEventListener('mouseenter', function () {
            if (galeriaHover) {
                galeriaImagen.src = galeriaHover;
            }
        });

        galeriaImagen.addEventListener('mouseleave', function () {
            galeriaImagen.src = galeriaOriginal;
        });
    }

    function showSlide(index) {
        if (!track || slides.length === 0) return;
        if (index < 0) index = maxIndex;
        if (index > maxIndex) index = 0;
        currentIndex = index;
        var offset = getSlideOffset();
        track.style.transform = 'translate3d(-' + (index * offset) + 'px, 0, 0)';
        updateDots();
    }

    window.addEventListener('resize', function () {
        showSlide(currentIndex);
    });

    if (slides.length > 0) {
        showSlide(0);
        startCarousel();

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                showSlide(currentIndex + 1);
                stopCarousel();
                startCarousel();
            });
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                showSlide(currentIndex - 1);
                stopCarousel();
                startCarousel();
            });
        }

        dots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                var slideIndex = parseInt(dot.getAttribute('data-slide'), 10);
                showSlide(slideIndex);
                stopCarousel();
                startCarousel();
            });
        });

        track.addEventListener('mouseenter', stopCarousel);
        track.addEventListener('mouseleave', startCarousel);
    }

    // Ensure WhatsApp FAB remains visible at all times
    var waFab = document.getElementById('waFab');
    if (waFab) {
        waFab.style.opacity = '1';
        waFab.style.pointerEvents = 'auto';
    }
});
