(function () {
    'use strict';

    var grid = document.querySelector('[data-corretor-imoveis-grid]');
    var sentinel = document.querySelector('[data-corretor-imoveis-sentinel]');

    if (!grid || !sentinel) {
        return;
    }

    var cards = Array.prototype.slice.call(grid.children);
    var batchSize = parseInt(grid.getAttribute('data-batch-size') || '12', 10);
    var visibleCount = Math.min(batchSize, cards.length);
    var isRevealing = false;
    var observer = null;

    if (cards.length <= batchSize) {
        return;
    }

    cards.slice(visibleCount).forEach(function (card) {
        card.hidden = true;
        card.style.display = 'none';
    });

    function isNearSentinel() {
        return sentinel.getBoundingClientRect().top <= window.innerHeight + 300;
    }

    function updateCardSliders(cardsToUpdate) {
        cardsToUpdate.forEach(function (card) {
            var slider = card.querySelector('.slide-thumbs');
            if (slider && slider.swiper && typeof slider.swiper.update === 'function') {
                slider.swiper.update();
            }
        });
    }

    function stopObserving() {
        if (observer) {
            observer.disconnect();
            observer = null;
        }

        window.removeEventListener('scroll', checkScrollPosition);
        window.removeEventListener('resize', checkScrollPosition);
    }

    function revealNextBatch() {
        if (isRevealing || visibleCount >= cards.length) {
            return;
        }

        isRevealing = true;
        var cardsToReveal = cards.slice(visibleCount, visibleCount + batchSize);

        cardsToReveal.forEach(function (card) {
            card.hidden = false;
            card.style.removeProperty('display');
        });

        visibleCount += cardsToReveal.length;
        updateCardSliders(cardsToReveal);
        document.dispatchEvent(new CustomEvent('imovel:cards-updated', {
            detail: { reason: 'corretor-load-more' },
        }));
        isRevealing = false;

        if (visibleCount >= cards.length) {
            sentinel.hidden = true;
            stopObserving();
            return;
        }

        if (isNearSentinel()) {
            window.setTimeout(revealNextBatch, 100);
        }
    }

    function checkScrollPosition() {
        if (isNearSentinel()) {
            revealNextBatch();
        }
    }

    if ('IntersectionObserver' in window) {
        observer = new IntersectionObserver(function (entries) {
            if (entries.some(function (entry) { return entry.isIntersecting; })) {
                revealNextBatch();
            }
        }, {
            rootMargin: '300px 0px',
        });

        observer.observe(sentinel);
    } else {
        window.addEventListener('scroll', checkScrollPosition, { passive: true });
        window.addEventListener('resize', checkScrollPosition);
        checkScrollPosition();
    }
})();
