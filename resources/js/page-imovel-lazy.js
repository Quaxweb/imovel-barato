/**
 * page-imovel-lazy.js
 * Lazy-loaded functions for same-address properties and neighborhood announcements
 * Loaded via Intersection Observer when sections become visible
 */

/**
 * Load properties with same address
 */
function loadImoveisMesmoEndereco() {
	var $section = $('.section-mesmo-endereco');
	var $tbody   = $('#tbody-mesmo-endereco');
	var $tbodyMobile = $('#tbody-mesmo-endereco-mobile');
	
	// Get data attributes
	var idImovel = $section.data('id-imovel');
	var endereco = $section.data('endereco');
	var cidade   = $section.data('cidade');

	function buildRow(imovel, isMobile) {
		var rowClass = isMobile ? ' class="swiper-slide"' : '';
		var imgHtml = '';

		if (imovel.img) {
			imgHtml = '<img src="' + imovel.img + '" alt="' + imovel.titulo + '" decoding="async" class="tb-imovel radius-md" loading="lazy">';
		}

		let className = !IS_MOBILE ? 'is-flex is-align-items-center' : '';

		return '<tr' + rowClass + '>' +
			'<td class="pl0 pl12-mobile">' +
				'<div class="' + className + '">' +
					imgHtml +
					'<div>' +
						'<span class="is-block">' + imovel.categoria + '</span>' +
							'<a href="' + imovel.url + '" target="_blank" rel="noopener noreferrer" class="color-primary">Ver imóvel</a>' +
					'</div>' +
				'</div>' +
			'</td>' +
			'<td>' + imovel.empreendimento + '</td>' +
			'<td><small>' + (imovel.planta_tipo || '-') + '</small></td>' +
			'<td class="has-text-weight-bold">R$ ' + imovel.preco + '</td>' +
			'<td>' + imovel.carac_metragem + ' m²</td>' +
			'<td><img src="' + ASSETS + 'img/icons/bed.svg" alt="" decoding="async" class="ic"> ' + imovel.carac_quartos + '</td>' +
			'<td><img src="' + ASSETS + 'img/icons/bed.svg" alt="" decoding="async" class="ic"> ' + imovel.carac_suites + '</td>' +
			'<td><img src="' + ASSETS + 'img/icons/bathroom.svg" alt="" decoding="async" class="ic"> ' + imovel.carac_banheiros + '</td>' +
			'<td><img src="' + ASSETS + 'img/icons/car.svg" alt="" decoding="async" class="ic"> ' + imovel.carac_garagens + '</td>' +
		'</tr>';
	}

	function setEmptyState(message) {
		var emptyDesktop = '<tr><td colspan="8" class="pt30">' + message + '</td></tr>';
		var emptyMobile = '<tr class="swiper-slide"><td colspan="8" class="pt30">' + message + '</td></tr>';

		$tbody.html(emptyDesktop);
		if ($tbodyMobile.length) {
			$tbodyMobile.html(emptyMobile);
		}
	}

	function refreshMobileSwiper() {
		// Destruir instância existente para forçar reinit com dimensões corretas do novo conteúdo.
		// Chamar .update() em instância com conteúdo diferente causaria snap de volta ao slide 0.
		if (typeof swiperTableMesmoEndereco !== 'undefined' && swiperTableMesmoEndereco) {
			swiperTableMesmoEndereco.destroy(true, true);
			swiperTableMesmoEndereco = null;
		}
		if (typeof initSwiperTableMesmoEndereco === 'function') {
			setTimeout(function() {
				initSwiperTableMesmoEndereco();
			}, 100);
		}
	}
	
	if (!idImovel || !endereco || !cidade) {
		console.error('Dados necessários não encontrados');
		setEmptyState('Erro ao carregar dados');
		return;
	}
	
	// Build API URL
	var params = new URLSearchParams({
		id_imovel: idImovel,
		endereco: endereco,
		cidade: cidade,
		limit: 10
	});
	
	var apiUrl = SERVICES + 'get-imoveis-same-address.php?' + params;
	
	// Fetch data
	fetch(apiUrl)
		.then(function(response) {
			if (!response.ok) {
				throw new Error('HTTP error! status: ' + response.status);
			}
			return response.json();
		})
		.then(function(data) {
			if (!data.success) {
				throw new Error(data.message || 'Erro ao buscar imóveis');
			}
			
			// Clear skeleton
			$tbody.empty();
			if ($tbodyMobile.length) {
				$tbodyMobile.empty();
			}
			
			// Check if has results
			if (data.count === 0) {
				setEmptyState('Nenhum imóvel encontrado neste endereço');
				refreshMobileSwiper();
				return;
			}
			
			// Build table rows
			data.data.forEach(function(imovel) {
				$tbody.append(buildRow(imovel, false));
				if ($tbodyMobile.length) {
					$tbodyMobile.append(buildRow(imovel, true));
				}
			});

			refreshMobileSwiper();
		})
		.catch(function(error) {
			console.error('Erro ao carregar imóveis:', error);
			setEmptyState('Erro ao carregar imóveis. Tente novamente.');
			refreshMobileSwiper();
		});
}


/**
 * Load anúncios na região (same neighborhood) via AJAX
 * Lazy-loaded when section becomes visible
 * HTML is generated server-side using card-imovel.php template
 */
function loadAnunciosNaRegiao() {
	var $section = $('.section-imoveis.anuncios-na-regiao');
	var $wrapper = $('#swiper-wrapper-anuncios-regiao');

	function initThumbSwipers(context) {
		if (typeof Swiper === 'undefined') {
			return;
		}

		var thumbContainers = (context || document).querySelectorAll('.slide-thumbs');
		if (!thumbContainers.length) {
			return;
		}

		thumbContainers.forEach(function(container) {
			if (container.swiper) {
				container.swiper.destroy(true, true);
			}

			new Swiper(container, {
				slidesPerView: 1,
				spaceBetween: 0,
				speed: 500,
				navigation: {
					nextEl: container.querySelector('.inner-next'),
					prevEl: container.querySelector('.inner-prev')
				},
				nested: true
			});
		});
	}
	
	// Get data attributes
	var idImovel = $section.data('id-imovel');
	var bairro   = $section.data('bairro');
	var cidade   = $section.data('cidade');
	
	if (!idImovel || !bairro || !cidade) {
		console.error('Dados necessários não encontrados');
		$wrapper.html('<div class="swiper-slide"><p class="pt50">Erro ao carregar dados</p></div>');
		return;
	}
	
	// Build API URL
	var params = new URLSearchParams({
		id_imovel: idImovel,
		bairro: bairro,
		cidade: cidade,
		limit: 10
	});
	
	var apiUrl = SERVICES + 'get-imoveis-same-neighborhood.php?' + params;
	
	// Fetch data
	fetch(apiUrl)
		.then(function(response) {
			if (!response.ok) {
				throw new Error('HTTP error! status: ' + response.status);
			}
			return response.json();
		})
		.then(function(data) {
			if (!data.success) {
				throw new Error(data.message || 'Erro ao buscar imóveis');
			}
			
			// Clear skeleton and insert HTML from server
			$wrapper.empty().html(data.html);

			if (data.count === 0) {
				$section.hide();
				return;
			}

			document.dispatchEvent(new CustomEvent('imovel:cards-updated', {
				detail: {
					scope: 'anuncios-na-regiao',
					count: data.count || 0
				}
			}));
			
			// Re-initialize Swiper after loading content
			if (typeof Swiper !== 'undefined' && data.count > 0) {
				// Destroy existing swiper if any
				var existingSwiper = document.querySelector('.anuncios-na-regiao .swiper-imoveis');
				if (existingSwiper && existingSwiper.swiper) {
					existingSwiper.swiper.destroy(true, true);
				}
				
				// Initialize new swiper
				new Swiper('.anuncios-na-regiao .swiper-imoveis', {
					spaceBetween: 15,
					navigation: {
						nextEl: '.anuncios-na-regiao .outer-next',
						prevEl: '.anuncios-na-regiao .outer-prev',
					},
					scrollbar: {
						el: '.anuncios-na-regiao .swiper-scrollbar',
						draggable: true,
					},
					breakpoints: {
						415:  { slidesPerView: 1 },
						768:  { slidesPerView: 2 },
						1024: { slidesPerView: 3 }
					}
				});
				initThumbSwipers($wrapper[0]);
			}
		})
		.catch(function(error) {
			console.error('Erro ao carregar anúncios:', error);
			$wrapper.html('<div class="swiper-slide"><p class="pt50 color-danger">Erro ao carregar anúncios. Tente novamente.</p></div>');
		});
}


// Initialize Intersection Observers for lazy-loaded sections
(function() {
	// LOAD IMOVEIS SAME ADDRESS
	var sectionMesmoEndereco = document.querySelector('.section-mesmo-endereco');
	if (sectionMesmoEndereco) {
		var observer = new IntersectionObserver(function(entries) {
			entries.forEach(function(entry) {
				if (entry.isIntersecting) {
					loadImoveisMesmoEndereco();
					observer.unobserve(entry.target);
				}
			});
		}, { 
			threshold: 0.1,
			rootMargin: '50px'
		});

		observer.observe(sectionMesmoEndereco);
	}

	// LOAD ANUNCIOS NA REGIAO
	var sectionAnunciosRegiao = document.querySelector('.section-imoveis.anuncios-na-regiao');
	if (sectionAnunciosRegiao) {
		var observerAnuncios = new IntersectionObserver(function(entries) {
			entries.forEach(function(entry) {
				if (entry.isIntersecting) {
					loadAnunciosNaRegiao();
					observerAnuncios.unobserve(entry.target);
				}
			});
		}, { 
			threshold: 0.1,
			rootMargin: '100px'
		});

		observerAnuncios.observe(sectionAnunciosRegiao);
	}
})();
