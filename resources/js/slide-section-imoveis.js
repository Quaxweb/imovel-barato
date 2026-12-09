var swiper = new Swiper(".swiper-imoveis", {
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
        415:  { slidesPerView: 1 },
        768:  { slidesPerView: 2 },
        1024: { slidesPerView: 3 },
    }
});

if (document.querySelector(".slide-thumbs")) {
	var swiperCard = new Swiper(".slide-thumbs", {
		slidesPerView: 1,
		spaceBetween: 0,
		speed: 500,
		navigation: {
			nextEl: ".card-imovel .inner-next",
			prevEl: ".card-imovel .inner-prev",
		},
		nested: true
	});
}

(function($) {
	'use strict';

	function getImovelEventContext() {
		var token = typeof IMOVEL_EVENT_TOKEN !== 'undefined' ? String(IMOVEL_EVENT_TOKEN || '').trim() : '';

		if (!token) {
			return null;
		}

		return {
			endpoint: SERVICES + 'imovel-evento-log.php',
			csrfToken: token
		};
	}

	function sendCardImpression(idImovel) {
		var context = getImovelEventContext();
		if (!context || !idImovel) {
			return;
		}

		window.__imovelCardImpressions = window.__imovelCardImpressions || {};
		if (window.__imovelCardImpressions[idImovel]) {
			return;
		}

		window.__imovelCardImpressions[idImovel] = true;

		$.ajax({
			type: 'POST',
			url: context.endpoint,
			dataType: 'json',
			data: {
				id_imovel: idImovel,
				tipo_evento: 'card_exibido',
				csrf_token: context.csrfToken,
				origem: 'listagem'
			}
		});
	}

	function observeCards() {
		var cards = document.querySelectorAll('.card-imovel[data-track-imovel-card="1"]');
		if (!cards.length) {
			return;
		}

		if (!('IntersectionObserver' in window)) {
			cards.forEach(function(card) {
				sendCardImpression(parseInt(card.getAttribute('data-imovel-id') || '0', 10));
			});
			return;
		}

		var observer = new IntersectionObserver(function(entries) {
			entries.forEach(function(entry) {
				if (!entry.isIntersecting) {
					return;
				}

				var card = entry.target;
				var idImovel = parseInt(card.getAttribute('data-imovel-id') || '0', 10);
				sendCardImpression(idImovel);
				observer.unobserve(card);
			});
		}, {
			threshold: 0.35
		});

		cards.forEach(function(card) {
			observer.observe(card);
		});
	}

	$(function() {
		observeCards();

		window.addEventListener('load', function() {
			setTimeout(observeCards, 300);
		});

		document.addEventListener('imovel:cards-updated', function(event) {
			setTimeout(observeCards, 100);
		});
	});
})(jQuery);