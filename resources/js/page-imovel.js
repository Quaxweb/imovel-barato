/**
 * page-imovel-base.js
 * Base utilities and Swiper initializations for property detail page
 * 
 * This file contains functions and initializers that are:
 * - Not in page-imovel-core.js
 * - Required by lazy-loaded modules
 * - Shared across modules
 */


// SWIPER GALLERY

var swiper = new Swiper(".swiper-gallery", {
	spaceBetween: 15,
	speed: 1000,
	scrollbar: {
		el: ".swiper-scrollbar",
		draggable: true,
	},
	navigation: {
		nextEl: ".slide-gallery .outer-next",
		prevEl: ".slide-gallery .outer-prev",
	},
	breakpoints: {
		768: { slidesPerView: 1 },
		1024: { slidesPerView: 2 },
	}
});

setTimeout(function() {
	$('.swiper-gallery .box-img').removeClass('skeleton');
}, 3000);


// ========================================
// UTILITY FUNCTIONS
// ========================================

/**
 * Update planta (blueprint) info on Swiper slide change
 */
function updatePlantaInfo(swiper) {
	const slideActive = swiper.slides[swiper.activeIndex];
	const title 	  = $(slideActive).data('title');
	const pageCurrent = swiper.activeIndex + 1;
	
	$('.planta-title').text(title);
	$('.planta-page-current').text(`${pageCurrent}`);
}

/**
 * Format number with thousand separator (without decimals)
 * Example: 1000000 -> "1.000.000"
 */
function formatCurrency(value) {
	return Math.round(value)
		.toString()
		.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

// ========================================
// SWIPER PLANTS (PLANTAS)
// ========================================

var swiper_plantas = new Swiper(".swiper-plantas", {
	speed: 800,
	navigation: {
		nextEl: ".swiper-plantas .outer-next",
		prevEl: ".swiper-plantas .outer-prev",
	},
	on: {
		init: function() {
			updatePlantaInfo(this);
		},
		slideChange: function() {
			updatePlantaInfo(this);
		}
	}
});

// ========================================
// SWIPER TABLE PROPERTIES
// ========================================

// NÃO inicializar aqui: a tabela de similares começa com display:none,
// o que faz o Swiper medir offsetWidth=0 e snapar para 0 ao revelar.
// A inicialização é feita via initSwiperTable() quando o container é exibido.
var swiperTable = null;

function initSwiperTable() {
	// Usar seletor específico para não conflitar com .swiper-table-mesmo-endereco
	var el = document.querySelector('.table-similares-regiao .swiper-table');
	if (!el) return;

	if (swiperTable) {
		swiperTable.update();
		return;
	}

	swiperTable = new Swiper(el, {
		slidesPerView: 1,
		spaceBetween: 0,
		speed: 800,
		threshold: 10,
		touchReleaseOnEdges: true,
		resistanceRatio: 0.85,
		navigation: {
			nextEl: el.querySelector('.outer-next'),
			prevEl: el.querySelector('.outer-prev'),
		},
		breakpoints: {
			768: { slidesPerView: 1 },
			1024: { slidesPerView: 5 },
		}
	});
}

var swiperTableMesmoEndereco = null;
var swiperTableMesmoEnderecoQuery = window.matchMedia('(max-width: 767px)');

function initSwiperTableMesmoEndereco() {
	var container = document.querySelector('.swiper-table-mesmo-endereco');

	if (!container) {
		return;
	}

	if (swiperTableMesmoEnderecoQuery.matches) {
		if (!swiperTableMesmoEndereco) {
			swiperTableMesmoEndereco = new Swiper('.swiper-table-mesmo-endereco', {
				slidesPerView: 1,
				spaceBetween: 0,
				speed: 800,
				threshold: 10,
				touchReleaseOnEdges: true,
				resistanceRatio: 0.85,
				navigation: {
					nextEl: '.swiper-table-mesmo-endereco .outer-next',
					prevEl: '.swiper-table-mesmo-endereco .outer-prev',
				},
				breakpoints: {
					768: { slidesPerView: 1 },
					1024: { slidesPerView: 5 },
				}
			});
		}
		// Não chamar .update() aqui: quem precisar reiniciar deve destruir+recriar via refreshMobileSwiper()
		return;
	}

	if (swiperTableMesmoEndereco) {
		swiperTableMesmoEndereco.destroy(true, true);
		swiperTableMesmoEndereco = null;
	}
}

initSwiperTableMesmoEndereco();

window.addEventListener('resize', function() {
	initSwiperTableMesmoEndereco();
});
