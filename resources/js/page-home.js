var swiper = new Swiper(".swiper-construtoras", {
	spaceBetween: 15,
	speed: 1000,
	scrollbar: {
		el: ".swiper-scrollbar",
		draggable: true,
	},
	navigation: {
		nextEl: ".slide-imoveis .outer-next",
		prevEl: ".slide-imoveis .outer-prev",
	},
	breakpoints: {
        320: { slidesPerView: 2, spaceBetween: 10 },
        576: { slidesPerView: 2 },
        768: { slidesPerView: 3 },
        1024: { slidesPerView: 4 }
    }
});

(function () {
	var sectionSearch = document.querySelector('.section-search');

	if (!sectionSearch) {
		return;
	}

	var collapseToggle = sectionSearch.querySelector('.bt-open-down');
	var quickLinks = document.querySelector('.quick-links');
	var mobileQuery = window.matchMedia('(max-width: 767px)');
	var collapseActivationVisibleRatio = 0.27;
	var collapseTriggerBottom = getCollapseTriggerBottom();

	function getCollapseTriggerBottom() {
		return sectionSearch.getBoundingClientRect().top + window.scrollY + (sectionSearch.offsetHeight * (1 - collapseActivationVisibleRatio));
	}

	function setCollapseState(shouldCollapse) {
		sectionSearch.classList.toggle('collapse', shouldCollapse);

		if (quickLinks) {
			quickLinks.classList.toggle('is-search-offset', shouldCollapse);
		}

		if (!shouldCollapse) {
			sectionSearch.classList.remove('is-open');
		}
	}

	function refreshCollapseTrigger() {
		if (!sectionSearch.classList.contains('collapse')) {
			collapseTriggerBottom = getCollapseTriggerBottom();
		}
	}

	function updateCollapseState() {
		if (!mobileQuery.matches) {
			setCollapseState(false);
			return;
		}

		setCollapseState(window.scrollY >= collapseTriggerBottom);
	}

	if (collapseToggle) {
		collapseToggle.addEventListener('click', function (event) {
			event.preventDefault();

			if (!sectionSearch.classList.contains('collapse')) {
				return;
			}

			sectionSearch.classList.toggle('is-open');
		});
	}

	window.addEventListener('scroll', updateCollapseState, { passive: true });
	window.addEventListener('resize', function () {
		refreshCollapseTrigger();
		updateCollapseState();
	});
	window.addEventListener('orientationchange', function () {
		refreshCollapseTrigger();
		updateCollapseState();
	});
	window.addEventListener('load', updateCollapseState);
	updateCollapseState();
})();