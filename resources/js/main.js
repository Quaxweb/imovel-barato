// SET VARS

var URL_SEARCH_IMOVEIS;
const ROUTE_IMOVEIS = HTTP + '/imoveis-na-planta';

var CITY_SEARCH = "";
var NAVIGATOR_GEOLOCATION = false;
var NAVIGATOR_GEOLOCATION_LAT;
var NAVIGATOR_GEOLOCATION_LNG;

const TIME_ALERT_SWAL = 8; // Seconds

function decodeClienteValue(value) {
	if (typeof value !== 'string' || value === '') {
		return '';
	}

	try {
		var binaryString = atob(value);

		if (typeof TextDecoder !== 'undefined') {
			var bytes = new Uint8Array(binaryString.length);

			for (var i = 0; i < binaryString.length; i++) {
				bytes[i] = binaryString.charCodeAt(i);
			}

			return new TextDecoder('utf-8').decode(bytes);
		}

		return decodeURIComponent(escape(binaryString));
	} catch (error) {
		return value;
	}
}

jQuery(document).ready(function($)
{
	// JS ENABLED

	$('html').removeClass('no-js').addClass('js');


	// DEFINE PRIMARY COLOR

	const primaryColor = getComputedStyle(document.documentElement).getPropertyValue('--primary-color').trim();

	// Aplica a cor nas meta tags
	$('meta[name="msapplication-TileColor"]').attr('content', primaryColor);
    $('meta[name="theme-color"]').attr('content', primaryColor);
	


	// MENU FIXED

	function closeMenuFixed() {
		$('.menu-fixed .waypoint').removeClass('animated');
		$('.menu-fixed .submenu-parent').removeClass('is-open');
		$('.menu-fixed .submenu-toggle').attr('aria-expanded', 'false');
		
		setTimeout( () =>{ $('.menu-fixed .container-menu').removeClass('is-active'); }, 300);
		setTimeout( () =>{ $('.menu-fixed').removeClass("is-active"); }, 700);
	}




	$('.navbar-burger').click(function(e)
	{
		e.preventDefault();

		if( $(this).hasClass("is-active") )
		{
			// HIDE
			closeMenuFixed();
		}
		else
		{
			// SHOW
			$('.menu-fixed').addClass('is-active');

			setTimeout( () =>{ $('.menu-fixed .container-menu').addClass('is-active'); }, 300);
			setTimeout( () =>{ $('.menu-fixed .waypoint').addClass('animated'); }, 700);
		}

		$(this).toggleClass('is-active');
		// Atualiza aria-expanded no botão burger
		$(this).attr('aria-expanded', $(this).hasClass('is-active') ? 'true' : 'false');
	});



	$('.bt-close-menu').on('click keydown', (e) =>
	{
		if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
		if (e.type === 'keydown') e.preventDefault();

		closeMenuFixed();
		$('.navbar-burger').toggleClass('is-active').attr('aria-expanded', 'false');
	});

	$('.menu-fixed').on('click', function(e) {
		if ($(e.target).closest('.container-menu').length === 0) {
			closeMenuFixed();
			$('.navbar-burger').removeClass('is-active').attr('aria-expanded', 'false');
		}
	});

	$('.menu-fixed .container-menu').on('click', function(e) {
		e.stopPropagation();
	});

	$('.menu-fixed .submenu-toggle').on('click', function(e) {
		e.preventDefault();
		e.stopPropagation();

		const $item = $(this).closest('.submenu-parent');
		const isOpening = !$item.hasClass('is-open');
		$item.toggleClass('is-open');
		$(this).toggleClass('is-active');
		// Atualiza aria-expanded no toggle do submenu
		$(this).attr('aria-expanded', isOpening ? 'true' : 'false');
	});



	
	// LOGIN BOX HEADER

	const $boxEntrar = $('.box-entrar');
	const $boxEntrarOverlay = $('.box-entrar-overlay');

	function closeBoxEntrar() {
		$boxEntrar.removeClass('is-active').attr('aria-hidden', 'true');
		$boxEntrarOverlay.removeClass('is-active');
		$('body').removeClass('is-box-entrar-open');
		$('.open-box-entrar').attr('aria-expanded', 'false');
	}

	function openBoxEntrar() {
		$boxEntrar.addClass('is-active').attr('aria-hidden', 'false');
		$boxEntrarOverlay.addClass('is-active');
		$('body').addClass('is-box-entrar-open');
		$('.open-box-entrar').attr('aria-expanded', 'true');
	}

	// Expose login modal controls for other page scripts
	window.openBoxEntrar = openBoxEntrar;
	window.closeBoxEntrar = closeBoxEntrar;

	$('.open-box-entrar').on('click', function(e){
		e.preventDefault();
		if ($(this).closest('.menu-fixed').length > 0) {
			closeMenuFixed();
			$('.navbar-burger').removeClass('is-active');
		}
		openBoxEntrar();
	});

	const currentPath = window.location.pathname.replace(/\/+$/, '');
	if (PAGE === 'entrar' || currentPath.endsWith('/entrar')) {
		const $openBoxEntrar = $('.open-box-entrar').first();

		if ($openBoxEntrar.length > 0) {
			$openBoxEntrar.trigger('click');
		} else if (typeof window.openBoxEntrar === 'function') {
			window.openBoxEntrar();
		}
	}

	$('.box-entrar-close, .box-entrar-overlay').on('click', function(e){
		e.preventDefault();
		closeBoxEntrar();
	});

	$(document).on('keydown', function(e) {
		if (e.key === 'Escape' && $boxEntrar.hasClass('is-active')) {
			closeBoxEntrar();
		}
	});







	function headerIsCompact(){
		const offsetTop = 80; 

		if( $(window).scrollTop() > offsetTop )
		{
			$('header').addClass('is-compact');
		}else{
			$('header').removeClass('is-compact');
		}
	}


	// SCROLL MENU

	if( !IS_MOBILE )
	{
		$(window).scroll(function()
		{
			headerIsCompact();
		});
	}
	

	if( !IS_MOBILE ) headerIsCompact();






	// FAVORITE BUTTON

	function setFavoriteButtonState($button, isActive) {
		$button.toggleClass('is-active', isActive);

		const $icon = $button.find('i');
		if (isActive) {
			$icon.addClass('fa-heart').removeClass('fa-heart-o');
		} else {
			$icon.addClass('fa-heart-o').removeClass('fa-heart');
		}
	}

	function updateFavoritesCounter(totalFavoritos) {
		const $badge = $('.js-favorites-count').first();
		if ($badge.length === 0) return;

		const total = Math.max(0, parseInt(totalFavoritos, 10) || 0);
		$badge.text(total);
		$badge.attr('data-count', total);
	}

	$(document).on('click', '.bt-favorite', function(e){
		e.preventDefault();
		e.stopPropagation();

		const $btn = $(this);
		const imovelId = parseInt($btn.data('imovel-id'), 10);

		if (!imovelId) return;

		if (!IS_CLIENT_LOGGED) {
			openBoxEntrar();
			return;
		}

		if ($btn.data('loading') === true) return;

		$btn.data('loading', true);

		$.ajax({
			type: 'POST',
			url: SERVICES + 'cliente-favorito-toggle.php',
			dataType: 'json',
			data: {
				id_imovel: imovelId,
				csrf_token: CLIENTE_FAVORITO_TOKEN
			},
			success: function(response) {
				if (response && response.status === '1') {
					const isFavorited = response.favorited === 1 || response.favorited === '1' || response.favorited === true;
					updateFavoritesCounter(response.total_favoritos);

					if (!isFavorited) {
						$btn.closest('.dashboard-favorito-item').fadeOut(180, function() {
							$(this).remove();
							if ($('.dashboard-favorito-item').length === 0) {
								$('.dashboard-favoritos-grid').fadeOut(100, function() {
									$('.dashboard-favoritos-empty').fadeIn(200);
								});
							}
						});
					}

					$('.bt-favorite[data-imovel-id="' + imovelId + '"]').each(function() {
						setFavoriteButtonState($(this), isFavorited);
					});
					return;
				}

				if (response && response.require_login === '1') {
					openBoxEntrar();
				}
			},
			complete: function() {
				$btn.data('loading', false);
			}
		});
	});

	$(document).on('click', '.bt-remove-favorito', function(e){
		e.preventDefault();
		e.stopPropagation();

		const $btn = $(this);
		const imovelId = parseInt($btn.data('imovel-id'), 10);

		if (!imovelId) return;

		if (!IS_CLIENT_LOGGED) {
			openBoxEntrar();
			return;
		}

		if ($btn.data('loading') === true) return;
		$btn.data('loading', true);

		$.ajax({
			type: 'POST',
			url: SERVICES + 'cliente-favorito-toggle.php',
			dataType: 'json',
			data: {
				id_imovel: imovelId,
				csrf_token: CLIENTE_FAVORITO_TOKEN
			},
			success: function(response) {
				if (response && response.status === '1') {
					const isFavorited = response.favorited === 1 || response.favorited === '1' || response.favorited === true;
					updateFavoritesCounter(response.total_favoritos);

					if (!isFavorited) {
						$btn.closest('.dashboard-favorito-item').fadeOut(180, function() {
							$(this).remove();
							if ($('.dashboard-favorito-item').length === 0) {
								$('.dashboard-favoritos-grid').fadeOut(100, function() {
									$('.dashboard-favoritos-empty').fadeIn(200);
								});
							}
						});
					}

					$('.bt-favorite[data-imovel-id="' + imovelId + '"]').each(function() {
						setFavoriteButtonState($(this), isFavorited);
					});
					return;
				}

				if (response && response.require_login === '1') {
					openBoxEntrar();
				}
			},
			complete: function() {
				$btn.data('loading', false);
			}
		});
	});

	const $searchFormLocation  = $('.section-search .form-location');
	const $inputLocation 	   = $searchFormLocation.find('#input-location-autocomplete');
	const $inputLocationMobile = $searchFormLocation.find('#input-location-autocomplete-mobile');
	const $locationInputs      = $searchFormLocation.find('#input-location-autocomplete, #input-location-autocomplete-mobile');
	const $locationResults     = $('#location-results');
	const $boxLocation         = $searchFormLocation.find('.box-location');
	let   recentSearchesHtml   = $locationResults.first().html() || '';



	function updateSearchURL() {

		// CHECK IF EXISTS ELM
		if( $('#btn-search').length === 0 ) return;

		// UPDATE BTN SEARCH HREF
		$('#btn-search').attr('href', URL_SEARCH_IMOVEIS);
	}



	// GET NAVIGATOR GEOLOCATION

	function checkNavigatorGeolocation() {

		// não checar se IS_LIGHTHOUSE for true

		if (IS_LIGHTHOUSE) {
			NAVIGATOR_GEOLOCATION = false;
			return Promise.reject('Geolocalização desativada modo Lighthouse.');
		}

		return new Promise((resolve, reject) => {
			if (!navigator.geolocation) {
				reject('Geolocalização não é suportada pelo seu navegador.');
				return;
			}

			navigator.geolocation.getCurrentPosition(
				function(position) {
					NAVIGATOR_GEOLOCATION = true;
					NAVIGATOR_GEOLOCATION_LAT = position.coords.latitude;
					NAVIGATOR_GEOLOCATION_LNG = position.coords.longitude;
					resolve({
						lat: position.coords.latitude,
						lng: position.coords.longitude
					});
				},
				function(error) {
					NAVIGATOR_GEOLOCATION = false;
					reject({
						code: error.code,
						message: error.message
					});
				}
			);
		});
	}

	// Export to global scope for reuse in other scripts
	window.checkNavigatorGeolocation = checkNavigatorGeolocation;


	// Verificar geolocalização ao carregar a página
	checkNavigatorGeolocation().catch(() => {
		// Silenciosamente falhar - usuário pode não ter permitido ainda
	});


	// MY LOCATION BUTTON

	$searchFormLocation.find('.my-location').on('click', async function(e) {
		e.preventDefault();

		closeLocationBox();

		try {
			// Aguardar a verificação da geolocalização
			const position = await checkNavigatorGeolocation();

			$inputLocation.val('').trigger('input');
			$inputLocation.attr('placeholder', 'Minha localização');

			showBtCloseSearch();

			try {
				const locationData = await getGeoLocation(position.lat, position.lng);



				// CHECK IF EXISTS BOX FILTERS IN BUSQUE NO MAPA PAGE
				if ($('.box-filters.busque-no-mapa').length > 0) {

					// SET DATA VALUES
					$("#filter-estado").val(locationData.state);
					$("#filter-cidade").val(locationData.city);

					// CALL FILTER FUNCTION
					if (typeof BusqueMapaApp.applyFilters === 'function') {
						BusqueMapaApp.applyFilters();
					}
				}


				// CHECK IF SIDEBAR EXISTS
				if ($('aside.box-filters').length > 0) {
					if (typeof window.filterImoveis === 'function') {
						window.filterImoveis({
							cidade: locationData.city,
							estado: locationData.state
						});
					}
				}
				else
				{
					// MOUNT URL
					URL_SEARCH_IMOVEIS = ROUTE_IMOVEIS;
					if (locationData.state) { URL_SEARCH_IMOVEIS += '/' + locationData.state.toLowerCase(); }
					if (locationData.city) { URL_SEARCH_IMOVEIS += '/' + createSlug(locationData.city); }

					// UPDATE BTN SEARCH HREF
					updateSearchURL();
				}

			} catch (error) {
				// Exibe a mensagem específica do erro (ex: API do Google indisponível, endereço não encontrado)
				var errorMsg = typeof error === 'string' ? error : 'Erro ao obter informações da localização.';
				msgAlert(errorMsg);
			}

		} catch (error) {
			if (error === 'Geolocalização não é suportada pelo seu navegador.') {
				msgAlert(error);
			} else if (error.code === 1) {
				// PERMISSION_DENIED
				msgAlert('Localização bloqueada.<br> Para usar este recurso, permita o acesso à localização.');
			} else if (error.code === 2) {
				// POSITION_UNAVAILABLE
				msgAlert('Não foi possível obter sua localização.<br> Verifique se o GPS está ativado.');
			} else if (error.code === 3) {
				// TIMEOUT
				msgAlert('A solicitação de localização expirou.<br> Por favor, tente novamente.');
			} else {
				msgAlert('Não foi possível obter sua localização.<br> Por favor, tente novamente.');
			}
		}
	});


	function getGeoLocation(latitude, longitude) {
		return new Promise((resolve, reject) => {
			// Verifica se a API do Google Maps está carregada antes de usar o Geocoder
			if (typeof google === 'undefined' || typeof google.maps === 'undefined' || typeof google.maps.Geocoder === 'undefined') {
				reject('Google Maps API não está disponível. Verifique sua conexão e tente novamente.');
				return;
			}

			var geocoder = new google.maps.Geocoder();
			var latlng   = new google.maps.LatLng(latitude, longitude);

			geocoder.geocode(
				{'latLng': latlng}, 
				function(results, status) {
					if (status == google.maps.GeocoderStatus.OK) {
						if (results[0]) {
							console.log(results[0]);

							let city  = '';
							let state = '';

							// Percorre address_components para encontrar cidade e estado
							results[0].address_components.forEach(component => {
								// Cidade - pode ser locality ou administrative_area_level_2
								if (component.types.includes('locality') || 
									component.types.includes('administrative_area_level_2')) {
									city = component.long_name;
								}
								
								// Estado (UF)
								if (component.types.includes('administrative_area_level_1')) {
									state = component.short_name; // Retorna "SC", "SP", etc.
								}
							});

							$inputLocation.attr('data-cidade', city);
							$inputLocation.attr('data-estado', state);
							$inputLocation.attr('data-value', city + ' - ' + state);

							// Resolver Promise com os dados
							resolve({ city, state });
						}
						else {
							reject('address not found');
						}
					}
					else {
						reject('Geocoder failed due to: ' + status);
					}
				}
			);
		});
	}




	// SHOW BT CLOSE

	function showBtCloseSearch() {
		$searchFormLocation.find('.icon-search').removeClass('is-active');
		$searchFormLocation.find('.icon-right.bt-close').addClass('is-active');
	}


	function restoreRecentSearches() {
		if ($locationResults.length === 0) {
			return;
		}

		if (recentSearchesHtml !== '') {
			$locationResults.each(function() {
				$(this).html(recentSearchesHtml);
			});
			return;
		}

		$locationResults.load(HTTP + '/views/includes/location-most-searched.php');
	}


	// Remover item individual das buscas recentes (cookie)
	$(document).on('click', '.recent-search-remove', function(e) {
		e.preventDefault();
		e.stopPropagation();

		var $li    = $(this).closest('li');
		var index  = parseInt($li.attr('data-recent-index'), 10);

		if (isNaN(index)) return;

		// Lê o cookie atual
		var cookieValue = getCookie('recent_searches');
		if (!cookieValue) return;

		try {
			var searches = JSON.parse(decodeURIComponent(cookieValue));
			if (!Array.isArray(searches) || index >= searches.length) return;

			// Remove o item pelo índice
			searches.splice(index, 1);

			// Atualiza o cookie
			var newValue = encodeURIComponent(JSON.stringify(searches));
			document.cookie = 'recent_searches=' + newValue +
				'; path=/; max-age=' + (30 * 24 * 60 * 60) +
				'; SameSite=Lax';

			// Remove o <li> do DOM com fade
			$li.fadeOut(200, function() {
				$(this).remove();

				// Se não sobraram itens na lista, recarrega o histórico popular
				var $list = $('#location-results');
				if ($list.find('li[data-recent-index]').length === 0) {
					$list.load(HTTP + '/views/includes/location-most-searched.php', function() {
						// Atualiza o cache com o novo HTML (histórico popular)
						recentSearchesHtml = $list.first().html() || '';
					});
				} else {
					// Atualiza o cache com o HTML atual (sem o item removido)
					recentSearchesHtml = $list.first().html() || '';
				}
			});

		} catch (err) {
			// Cookie inválido — ignora
		}
	});

	// Helper: ler cookie por nome
	function getCookie(name) {
		var match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
		return match ? match[2] : null;
	}


	function openLocationBox() {
		$searchFormLocation.find('.box-type').removeClass('is-active');
		$searchFormLocation.find('.arrow-down').removeClass('is-active');
		$searchFormLocation.find('.box-location').addClass('is-active');
		$searchFormLocation.closest('.section-search').addClass('is-location-open');

		setTimeout(function() {
			$inputLocationMobile.trigger('focus');
		}, 300);
	}


	function closeLocationBox() {
		$searchFormLocation.find('.box-location').removeClass('is-active');
		$searchFormLocation.closest('.section-search').removeClass('is-location-open');
	}


	function openTypeBox() {
		$searchFormLocation.find('.box-location').removeClass('is-active');
		$searchFormLocation.find('.box-type').addClass('is-active');
		$searchFormLocation.find('.arrow-down').addClass('is-active');
		$searchFormLocation.closest('.section-search').addClass('is-type-open');
	}


	function closeTypeBox() {
		$searchFormLocation.find('.box-type').removeClass('is-active');
		$searchFormLocation.find('.arrow-down').removeClass('is-active');
		$searchFormLocation.closest('.section-search').removeClass('is-type-open');
	}


	function syncLocationInputs(options) {
		$locationInputs.each(function() {
			const $input = $(this);

			if (Object.prototype.hasOwnProperty.call(options, 'value')) {
				$input.val(options.value);
			}

			if (Object.prototype.hasOwnProperty.call(options, 'placeholder')) {
				$input.attr('placeholder', options.placeholder);
			}

			if (Object.prototype.hasOwnProperty.call(options, 'dataValue')) {
				$input.attr('data-value', options.dataValue);
			}

			if (Object.prototype.hasOwnProperty.call(options, 'estado')) {
				$input.attr('data-estado', options.estado);
			}

			if (Object.prototype.hasOwnProperty.call(options, 'cidade')) {
				$input.attr('data-cidade', options.cidade);
			}

			if (Object.prototype.hasOwnProperty.call(options, 'bairro')) {
				$input.attr('data-bairro', options.bairro);
			}

			if (Object.prototype.hasOwnProperty.call(options, 'rua')) {
				$input.attr('data-rua', options.rua);
			}
		});
	}



	// SHOW BOX LOCATION

	$searchFormLocation.find('.input-location:not(.input-location-mobile)').on('click', function(e) {
		if ($searchFormLocation.find('.box-location').hasClass('is-active')) {
			closeLocationBox();
			selectedIndexSearch = -1;
			return;
		}

		if ($locationResults.find('li').length === 0) {
			restoreRecentSearches();
		}

		openLocationBox();
	});


	$(document).on('click', '.bt-close-mobile', function(e) {
		e.preventDefault();
		e.stopPropagation();

		closeLocationBox();
		selectedIndexSearch = -1;
	});



	// SHOW BOX TYPE

	$searchFormLocation.find('.input-type').on('click', function(e) {
		if ($searchFormLocation.find('.box-type').hasClass('is-active')) {
			closeTypeBox();
			return;
		}

		openTypeBox();
	});


	$(document).on('click', '.bt-close-type-mobile', function(e) {
		e.preventDefault();
		e.stopPropagation();

		closeTypeBox();
	});



	// BT CLOSE SEARCH

	$searchFormLocation.find('.icon-right.bt-close').on('click', function(e) {
		
		e.preventDefault();

		$searchFormLocation.find('.icon-search').addClass('is-active');
		$searchFormLocation.find('.icon-right.bt-close').removeClass('is-active');

		$inputLocation.val('').trigger('input');
		$inputLocation.attr('placeholder', 'Digite bairro, rua ou cidade');
		$inputLocation.attr('data-value', '');
		$inputLocation.attr('data-estado', '');
		$inputLocation.attr('data-cidade', '');
		$inputLocation.attr('data-bairro', '');
		$inputLocation.attr('data-rua', '');


		URL_SEARCH_IMOVEIS = ROUTE_IMOVEIS;

		// UPDATE BTN SEARCH HREF
		updateSearchURL();


		// CHECK IF SIDEBAR EXISTS
		if ($('aside.box-filters').length > 0) {
			if (typeof window.filterImoveis === 'function') {
				window.filterImoveis(null);
			}
		}


		// CHECK IF EXISTS BOX FILTERS IN BUSQUE NO MAPA PAGE
		if ($('.box-filters.busque-no-mapa').length > 0) {

			// SET DATA VALUES
			$("#filter-estado").val('');
			$("#filter-cidade").val('');
			$("#filter-bairro").val('');
			$("#filter-rua").val('');

			// CALL FILTER FUNCTION
			if (typeof BusqueMapaApp.applyFilters === 'function') {
				BusqueMapaApp.applyFilters();
			}
		}


	});




	// CHECKBOX TYPE CHANGE

	$('.section-search.is-simple-search .box-type .box-select-into .box-checkboxs input[type="checkbox"]').on('change', function() {
	    const $checkbox = $(this);
	    const $item = $checkbox.closest('.item');
	    const text  = $item.find('label span').text();

		const $checkedBoxes = $('.section-search.is-simple-search .box-checkboxs input[type="checkbox"]:checked');
		const checkedCount  = $checkedBoxes.length;
		const $countCat 	= $('.count-cat');

		// ADD OR REMOVE ACTIVE CLASS
		if ($checkbox.is(':checked')) {
			$item.addClass('is-active');
			$('.section-search.is-simple-search .input-type').val(text);
		} else {
			$item.removeClass('is-active');
			
			if (checkedCount > 0) {
				const firstCheckedText = $checkedBoxes.first().closest('.item').find('label span').text();
				$('.section-search.is-simple-search .input-type').val(firstCheckedText);
			} else {
				$('.section-search.is-simple-search .input-type').val('Tipo de Imóvel');
			}
		}

		// UPDATE COUNTER
		if (checkedCount > 1) {
			$countCat.addClass('is-active').text('+' + (checkedCount - 1));
		} else {
			$countCat.removeClass('is-active').text('');
		}
	});


	$(document).on('click', '.bt-apply-type-mobile', function(e) {
		e.preventDefault();
		e.stopPropagation();

		closeTypeBox();
	});

	$(document).on('click', function(e) {
		if ($(e.target).closest('.box-type, .input-type, .arrow-down').length === 0) {
			closeTypeBox();
		}
	});


	





	// FORM SEARCH - LOCATION AUTOCOMPLETE

	let selectedIndexSearch = -1;
    let ajaxRequestSearch   = null;
    let debounceTimer       = null;
	let searchRequestSeq    = 0;

    // INPUT LOCATION
	$locationInputs.on('input', async function() {
	const $sourceInput = $(this);
    const query      = $(this).val().trim();
    const $results   = $locationResults;
	const requestSeq = ++searchRequestSeq;
        

        if (query.length > 0) {
            // SHOW BT CLOSE
            showBtCloseSearch();

            // OPEN BOX LOCATION
            if (!$searchFormLocation.find('.box-location').hasClass('is-active')) {
				openLocationBox();
            }
        }

        if (query.length < 3) {
			// VOLTA PARA BUSCAS RECENTES QUANDO A QUERY FOR CURTA
			restoreRecentSearches();
            selectedIndexSearch = -1;
            
            // CANCEL PREVIOUS REQUEST IF ANY
            if (ajaxRequestSearch) {
                ajaxRequestSearch.abort();
            }
            
            // CLEAR PREVIOUS TIMER
            if (debounceTimer) {
                clearTimeout(debounceTimer);
            }
            return;
        }

        // CANCEL PREVIOUS REQUEST
        if (ajaxRequestSearch) {
            ajaxRequestSearch.abort();
        }

        // CLEAR PREVIOUS TIMER
        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }

        // Aguardar 500ms após parar de digitar
        debounceTimer = setTimeout(async function() {
			if (requestSeq !== searchRequestSeq) {
				return;
			}

            // SHOW LOADING
            $results.html(`<li class="pt5 pb0"><div class="skeleton l-2"></div></li>
                <li class="pt5 pb0"><div class="skeleton l-2"></div></li>
                <li class="pt5 pb0"><div class="skeleton l-2"></div></li>
                <li class="pt5 pb0"><div class="skeleton l-2"></div></li>
            `);


            let __URL = SERVICES + 'get-location-search.php';

            try {
                // MAKE AJAX REQUEST WITH PROMISE
                ajaxRequestSearch = $.ajax({
                    url: __URL,
                    method: 'GET',
                    data: { q: query },
                    dataType: 'json'
                });

                const cidades = await ajaxRequestSearch;

				if (requestSeq !== searchRequestSeq) {
					return;
				}

				if (!Array.isArray(cidades)) {
					throw new Error('Resposta inválida do autocomplete de localização.');
				}

                if (cidades.length > 0) {
                    const html = cidades.map(item => {
							const icon = item.icon || '';

                        let add_info = '';
                        
                        if (item.type === 'rua') {
                            add_info = `data-rua="${item.rua}" `;
                        }

                        if (item.type === 'bairro') {	
                            add_info = `data-bairro="${item.bairro}" `;
                        }

                        return `<li 
                                    data-label-full="${item.label_full}" 
                                    data-type="${item.type}"
                                    data-cidade="${item.cidade}"
                                    data-estado="${item.estado}"
                                    ${add_info}
                                >
                            <div class="icon">${icon}</div>
                            <div>
                                <p class="term">${item.text}</p>
                                <p class="label">${item.label}</p>
                            </div>
                        </li>`;
                    }).join('');

                    $results.html(html).addClass('is-active');
                    selectedIndexSearch = -1;
                }

            } catch (xhr) {
				if (requestSeq !== searchRequestSeq) {
					return;
				}

                if (xhr.statusText !== 'abort') {
					console.error('[autocomplete localização] Erro:', xhr);
                    $results.html('<li>Erro ao efetuar a busca.</li>').addClass('is-active');
                }
            }
        }, 500); // 500ms delay
    });






	window.createSlug = function(text) {
		if (!text) return '';
		
		return text.toLowerCase()
			.normalize('NFD')
			.replace(/[\u0300-\u036f]/g, '')
			.replace(/\s+/g, '-');
	}



    // SELECT LOCATION ON CLICK

	$(document).on('click', '#location-results li[data-label-full]', function() {
        
        const labelFull = $(this).data('label-full');
        const cidade    = $(this).data('cidade');
        const estado    = $(this).data('estado');
        const bairro  	= $(this).data('bairro') || '';
        const rua    	= $(this).data('rua') || '';

		syncLocationInputs({
			value: '',
			placeholder: labelFull,
			dataValue: labelFull
		});

		restoreRecentSearches();
        selectedIndexSearch = -1;

		showBtCloseSearch();

		URL_SEARCH_IMOVEIS = ROUTE_IMOVEIS;


		$('.form-location .form-error').removeClass('is-active');


        // MOUNT URL
        if (estado) { URL_SEARCH_IMOVEIS += '/' + estado.toLowerCase(); }
        if (cidade) { URL_SEARCH_IMOVEIS += '/' + createSlug(cidade); }
        if (bairro) { URL_SEARCH_IMOVEIS += '/' + createSlug(bairro); }

		// IF STREET, ADD AS SEARCH PARAMETER
        if (rua) { URL_SEARCH_IMOVEIS += '?rua=' + encodeURIComponent(createSlug(rua)); }



		// CHECK IF EXISTS BOX FILTERS IN BUSQUE NO MAPA PAGE
		if ($('.box-filters.busque-no-mapa').length > 0) {

			// SET DATA VALUES
			$("#filter-estado").val(estado);
			$("#filter-cidade").val(cidade);
			$("#filter-bairro").val(bairro);
			$("#filter-rua").val(rua);

			// CALL FILTER FUNCTION
			if (typeof BusqueMapaApp.applyFilters === 'function') {
				BusqueMapaApp.applyFilters();
			}
		}



		// CHECK IF EXISTS SIDEBAR IMOVEIS PAGE
		if ($('aside.box-filters').length > 0) {

			// SET DATA ATTRIBUTES
			syncLocationInputs({
				estado: estado,
				cidade: cidade,
				bairro: bairro,
				rua: rua
			});

			// CALL FILTER FUNCTION
			if (typeof window.filterImoveis === 'function') {
				window.filterImoveis({
					cidade: cidade,
					estado: estado,
					bairro: bairro,
					rua: rua
				});
			}
		}
		else
		{
			// UPDATE BTN SEARCH HREF
			updateSearchURL();
		}



		closeLocationBox();
    });


    // NAV KEYS

    $inputLocation.on('keydown', function(e) {
        const $items = $('#location-results li[data-label]');
        
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            selectedIndexSearch = Math.min(selectedIndexSearch + 1, $items.length - 1);
            updateSelection($items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            selectedIndexSearch = Math.max(selectedIndexSearch - 1, -1);
            updateSelection($items);
        } else if (e.key === 'Enter' && selectedIndexSearch >= 0) {
            e.preventDefault();
            $items.eq(selectedIndexSearch).trigger('click');
        } else if (e.key === 'Escape') {
			closeLocationBox();
            selectedIndexSearch = -1;
        }
    });

    function updateSelection($items) {
        $items.removeClass('selected');

        if (selectedIndexSearch >= 0) {
            $items.eq(selectedIndexSearch).addClass('selected');
            $items.eq(selectedIndexSearch)[0].scrollIntoView({ block: 'nearest' });
        }
    }

	
    // CLOSE BOX SEARCH

    $(document).on('click', function(e) {
		if (!$(e.target).closest('#input-location-autocomplete, #input-location-autocomplete-mobile, #location-results, .box-location').length) {
			closeLocationBox();
            selectedIndexSearch = -1;
        }
    });



	// SUBMIT FORM SEARCH

	$(document).on('click', '.section-search #btn-search', function(e) {
        e.preventDefault();
        
        if( $inputLocation.attr('data-value') && $inputLocation.attr('data-value').length > 0 )
        {
			// CHECK IF ANY CHECKBOX IS CHECKED
            const $checkedBoxes = $('.box-type .box-select-into .box-checkboxs input[type="checkbox"]:checked');
            
            if ($checkedBoxes.length > 0) {
                
				// GET VALUES OF CHECKED CHECKBOXES
                const tipos_imovel = [];
                $checkedBoxes.each(function() {
                    tipos_imovel.push($(this).val());
                });
                
				// CHECK IF URL_SEARCH_IMOVEIS ALREADY HAS PARAMETERS
                if (URL_SEARCH_IMOVEIS.includes('?')) {
                    URL_SEARCH_IMOVEIS += '&tipo_imovel=' + tipos_imovel.join('-');
                } else {
                    URL_SEARCH_IMOVEIS += '?tipo_imovel=' + tipos_imovel.join('-');
                }
            }

            window.location.href = URL_SEARCH_IMOVEIS;

        }else{
            $('.form-location .form-error').addClass('is-active');
        }
    });





































	
	// POPUP

	// if( $('.section-popup').length ) $('html').css('overflow', 'hidden');

	// $('.bt-close, .section-popup').click( () => {
	// 	closePopup();
	// });

	// closePopup = () => {
	// 	$('.section-popup .bt-close').addClass('close');
	// 	$('.section-popup h3').addClass('close');
	// 	$('.section-popup .text, .section-popup .btn').addClass('close');

	// 	setTimeout( () =>{ $('.section-popup h2, .section-popup img').addClass('close') }, 300);
	// 	setTimeout( () =>{ $('.section-popup .content').addClass('close') }, 600);
	// 	setTimeout( () =>{ $('.section-popup').addClass('close'); $('html').css('overflow', 'auto'); }, 1000);
	// };





	// COOKIES

	$('#bt-cookies').click(async function(e) {
		e.preventDefault();

		try {
			const response = await $.ajax({
				type: 'POST',
				url: SERVICES + 'accept-cookies.php',
				dataType: 'json'
			});

			if (response == 1 || response.status == 1) {
				$('.cookies').fadeOut(200);
			}
		} catch (error) {
			console.error('Error accept cookies:', error);
		}
	});




	



	// PASSIVE LISTENERS HACK

	$.event.special.scroll = {
	    setup: function( _, ns, handle ) {
	        this.addEventListener("scroll", handle, { passive: !ns.includes("noPreventDefault") });
	    }
	};


	// Aplica máscara de telefone (melhor esforço no DOM ready; o fallback
	// garantido está em openModalFaleConosco() para o campo do modal)
	if (typeof $.fn.mask === 'function') {
		$('.telefone').mask('(99) 99999-9999');
	}










	// BOX WHATSAPP

	// if (typeof $.fn.mask === 'function') {
	// 	$('#wt-telefone').mask('(99) 99999-9999');
	// }


    // $('.bt-whatsbox').click(function(e)
	// {
	// 	$(this).addClass('is-hide');
	// 	$('.whatsbox').fadeIn(0);
	// });

	// $('.bt-close-whatsbox').click(function(e)
	// {
	// 	$('.bt-whatsbox').removeClass('is-hide');
	// 	$('.whatsbox').fadeOut(400);
	// });


	// $('#form-whatsapp').submit(function(e)
	// {
	// 	let __this = $(this);

	// 	let data = {};

	// 	$.each($(this).serializeArray(), function(i, field) {
	// 	    data[field.name] = field.value;
	// 	});


	// 	let nome 	  = data['wt-nome'];
	// 	let telefone  = data['wt-telefone'];
	// 	let email 	  = data['wt-email'];
	// 	// let NUM_WHATS = data['num-whats'];

	// 	let TEXT = "Olá, me chamo "+nome+".%0A"+
	// 	"E-mail: "+email+"%0A"+
	// 	"Telefone: "+telefone+"%0A Via site "+EMPRESA;
		

	// 	__this.find('.button').addClass('is-loading');


	// 	$.ajax({
	// 		type: 'POST',
	// 		url:  HTTP + '/app/mailers/send-leads.php',
	// 		data: $(this).serialize(),
	// 		dataType: 'json',
	// 		success: function(json)
	// 		{
	// 			__this.find('.button').removeClass('is-loading');

	// 			if(json.status=="1")
	// 			{
	// 				$('.whatsbox input').val('');
	// 				$('.whatsbox select').val('');
	// 				$('.bt-close-whatsbox').click();

	// 				var url = "https://api.whatsapp.com/send?phone=55"+json.telefone+"&text="+TEXT;

	// 				window.open(url, '_blank').focus();
	// 			}else{
	// 				msgAlert('Ocorreu um erro no envio! Por favor tente novamente.');
	// 			}
	// 		}
	// 	});
		
	// 	return false;

	// });


	// ACCORDION - EXPAND / COLLAPSE
	$(document).on('click', '.accor-item .accor-title', function() {
		const $box  = $('.accor-ask', $(this).closest('.accor-item'));
		const $icon = $('.accor-title i', $(this).closest('.accor-item'));
		
		if ($box.hasClass('is-expanded')) {
			$box.css('max-height', '').removeClass('is-expanded');
			$icon.css('transform', 'rotate(0deg)');
		} else {
			$box.css("max-height", `${$box.prop("scrollHeight")}px`).addClass('is-expanded');
			$icon.css('transform', 'rotate(180deg)');
		}
	});



	// MODAL FALE CONOSCO (global)

	const $modalFaleConosco = $('#modal-fale-conosco');
	const $modalFaleConoscoOverlay = $('.modal-fale-conosco-overlay');
	let $modalFaleConoscoTrigger = null;

	function openModalFaleConosco() {
		// Guarda o elemento que disparou a abertura para devolver o foco ao fechar
		$modalFaleConoscoTrigger = $(document.activeElement);
		$modalFaleConosco.addClass('is-active').attr('aria-hidden', 'false');
		$modalFaleConoscoOverlay.addClass('is-active');
		$('body').addClass('is-modal-fale-conosco-open');
		$modalFaleConosco.find('.modal-fale-conosco__phone-error').addClass('is-hidden').text('');

		// Aplica máscara de telefone no campo do modal (aqui o plugin já foi carregado)
		if (typeof $.fn.mask === 'function') {
			$modalFaleConosco.find('.telefone').mask('(99) 99999-9999');
		}
	}

	function closeModalFaleConosco() {
		// Devolve o foco ao elemento que abriu o modal ANTES de aplicar aria-hidden
		// (evita warning: "Blocked aria-hidden on an element because its descendant retained focus")
		if ($modalFaleConoscoTrigger && $modalFaleConoscoTrigger.length) {
			$modalFaleConoscoTrigger.focus();
		} else {
			document.activeElement && document.activeElement.blur();
		}
		$modalFaleConoscoTrigger = null;

		$modalFaleConosco.removeClass('is-active').attr('aria-hidden', 'true');

		setTimeout(function() {
			$modalFaleConoscoOverlay.removeClass('is-active');
			$('body').removeClass('is-modal-fale-conosco-open');
		}, 150);
	}

	// Fechar modal
	$('.modal-fale-conosco__close, .modal-fale-conosco-overlay').on('click', function(e){
		e.preventDefault();
		closeModalFaleConosco();
	});

	$(document).on('keydown', function(e) {
		if (e.key === 'Escape' && $modalFaleConosco.hasClass('is-active')) {
			closeModalFaleConosco();
		}
	});

	// Botão editar dados (toggle readonly nos campos)
	$(document).on('click', '.modal-fale-conosco .btn-editar-dados', function(e){
		e.preventDefault();
		var $form = $(this).closest('form');
		var $campos = $form.find('input[name="nome"], input[name="email"], input[name="telefone"]');

		if ($campos.attr('readonly')) {
			// Desbloquear
			$campos.removeAttr('readonly');
			$(this).html('<i class="fa fa-lock"></i> Travar dados');
			$campos.first().focus();
		} else {
			// Bloquear novamente
			$campos.attr('readonly', true);
			$(this).html('<i class="fa fa-pencil"></i> Editar dados');
		}
	});

	// Registrar evento de clique no imóvel (tracking)
	var IMOVEL_CARD_CLICK_STORAGE_KEY = 'imovel-card-click-queue';
	var IMOVEL_CARD_CLICK_TTL = 2 * 60 * 1000;

	function loadPendingImovelCardClicks() {
		try {
			var stored = localStorage.getItem(IMOVEL_CARD_CLICK_STORAGE_KEY);
			if (!stored) {
				return [];
			}

			var parsed = JSON.parse(stored);
			return Array.isArray(parsed) ? parsed : [];
		} catch (error) {
			return [];
		}
	}

	function savePendingImovelCardClicks(queue) {
		try {
			localStorage.setItem(IMOVEL_CARD_CLICK_STORAGE_KEY, JSON.stringify(queue.slice(-20)));
		} catch (error) {
			// Ignora falhas de storage em ambientes restritos.
		}
	}

	function queuePendingImovelCardClick(imovelId, origem, extraData) {
		var idImovel = parseInt(imovelId, 10);
		if (!idImovel) {
			return;
		}

		var queue = loadPendingImovelCardClicks();
		queue.push({
			id_imovel: idImovel,
			origem: origem || 'card-imovel',
			dados_extra: extraData || null,
			criado_em: Date.now()
		});
		savePendingImovelCardClicks(queue);
	}

	$(document).on('click', '.card-imovel[data-track-imovel-card="1"]', function(e) {
		if ($(e.target).closest('.bt-fale-conosco, .bt-favorite, .bt-share, .box-share-float, .swiper-button-prev, .swiper-button-next, .swiper-scrollbar, .swiper-pagination, .inner-prev, .inner-next').length > 0) {
			return;
		}

		var imovelId = parseInt($(this).data('imovel-id'), 10);
		if (!imovelId) {
			return;
		}

		queuePendingImovelCardClick(imovelId, 'card-imovel', {
			page_url: window.location.href,
			title: String($(this).attr('title') || '').trim()
		});
	});

	function trackFaleConoscoClick(imovelId, imovelTitulo) {
		var csrfToken = (typeof IMOVEL_EVENT_TOKEN !== 'undefined') ? String(IMOVEL_EVENT_TOKEN || '').trim() : '';
		if (!csrfToken || !imovelId) return;

		var formData = new FormData();
		formData.append('id_imovel', imovelId);
		formData.append('tipo_evento', 'clique');
		formData.append('csrf_token', csrfToken);
		formData.append('origem', 'mensagem-card');
		formData.append('dados_extra', JSON.stringify({
			text: 'Fale conosco',
			imovel_titulo: imovelTitulo,
			page_url: window.location.href
		}));

		fetch(SERVICES + 'imovel-evento-log.php', {
			method: 'POST',
			credentials: 'same-origin',
			body: formData,
			keepalive: true
		}).catch(function(){});
	}

	// Abrir modal via botão "Fale conosco" no card
	$(document).on('click', '.card-imovel .bt-fale-conosco', function(e){
		e.preventDefault();
		e.stopPropagation();

		var $btn 	 = $(this);
		var imovelId = $btn.data('imovel-id');
		var imovelTitulo = $btn.data('imovel-titulo');
		var imovelLink   = $btn.data('imovel-link');

		// Tracking do clique
		trackFaleConoscoClick(imovelId, imovelTitulo);

		// Preencher campos ocultos
		var $form = $modalFaleConosco.find('.form-fale-conosco');
		$form.find('input[name="id_imovel"]').val(imovelId);
		$form.find('input[name="id_construtora"]').val('');
		$form.find('input[name="id_conta_corretor"]').val('');
		$form.find('input[name="origem"]').val('mensagem-card');
		$form.find('input[name="imovel"]').val(imovelTitulo);
		$form.find('input[name="page_url"]').val(imovelLink);

		// Resetar estado dos campos
		var $nome 		= $form.find('input[name="nome"]');
		var $email 		= $form.find('input[name="email"]');
		var $telefone 	= $form.find('input[name="telefone"]');
		var $mensagem 	= $form.find('textarea[name="mensagem"]');
		var $btnEditar 	= $form.find('.btn-editar-dados');
		var clienteNome = decodeClienteValue(typeof CLIENTE_NOME !== 'undefined' ? CLIENTE_NOME : '');
		var clienteEmail = decodeClienteValue(typeof CLIENTE_EMAIL !== 'undefined' ? CLIENTE_EMAIL : '');
		var clienteTelefone = decodeClienteValue(typeof CLIENTE_TELEFONE !== 'undefined' ? CLIENTE_TELEFONE : '');

		$mensagem.val('Olá, gostaria de mais informações sobre este imóvel.');

		// Pré-preencher dados do cliente logado (readonly até clicar editar)
		if (IS_CLIENT_LOGGED && typeof CLIENTE_NOME !== 'undefined') {
			$nome.val(clienteNome).attr('readonly', true);
			$email.val(clienteEmail).attr('readonly', true);
			$telefone.val(clienteTelefone).attr('readonly', true);
			$btnEditar.show();
		} else {
			$nome.val('').removeAttr('readonly');
			$email.val('').removeAttr('readonly');
			$telefone.val('').removeAttr('readonly');
			$btnEditar.hide();
		}

		openModalFaleConosco();
	});

	// Abrir modal via botão "Fale Conosco" na página da construtora
	$(document).on('click', '.page-construtoras .bt-fale-conosco', function(e){
		e.preventDefault();
		e.stopPropagation();

		var $btn = $(this);

		if ($btn.closest('.card-imovel').length > 0) {
			return;
		}

		var idConstrutora = parseInt($btn.attr('data-id-construtora'), 10) || 0;
		var idContaCorretor = parseInt($btn.attr('data-id-conta-corretor'), 10) || 0;
		var nomeConstrutora = String($btn.attr('data-construtora-nome') || '').trim();
		var isConstrutoraCorretor = String($btn.attr('data-tipo-construtora') || '') === '1';

		if (!idConstrutora) {
			msgAlert('Construtora inválida.');
			return;
		}

		var $form = $modalFaleConosco.find('.form-fale-conosco');
		$form.find('input[name="id_imovel"]').val('');
		$form.find('input[name="id_construtora"]').val(idConstrutora);
		$form.find('input[name="id_conta_corretor"]').val(idContaCorretor);
		var origemPagina = idContaCorretor > 0
			? 'fale-conosco-pagina-corretor'
			: 'fale-conosco-pagina-construtora';
		$form.find('input[name="origem"]').val(origemPagina);
		var tipoAnunciante = idContaCorretor ? 'Corretor: ' : 'Construtora: ';
		$form.find('input[name="imovel"]').val(nomeConstrutora ? (tipoAnunciante + nomeConstrutora) : 'Página da construtora');
		$form.find('input[name="page_url"]').val(window.location.href);

		var $nome 		= $form.find('input[name="nome"]');
		var $email 		= $form.find('input[name="email"]');
		var $telefone 	= $form.find('input[name="telefone"]');
		var $mensagem 	= $form.find('textarea[name="mensagem"]');
		var $btnEditar 	= $form.find('.btn-editar-dados');
		var clienteNome = decodeClienteValue(typeof CLIENTE_NOME !== 'undefined' ? CLIENTE_NOME : '');
		var clienteEmail = decodeClienteValue(typeof CLIENTE_EMAIL !== 'undefined' ? CLIENTE_EMAIL : '');
		var clienteTelefone = decodeClienteValue(typeof CLIENTE_TELEFONE !== 'undefined' ? CLIENTE_TELEFONE : '');

		$mensagem.val(isConstrutoraCorretor
			? 'Olá, gostaria de mais informações.'
			: 'Olá, gostaria de mais informações sobre a construtora.');

		if (IS_CLIENT_LOGGED && typeof CLIENTE_NOME !== 'undefined') {
			$nome.val(clienteNome).attr('readonly', true);
			$email.val(clienteEmail).attr('readonly', true);
			$telefone.val(clienteTelefone).attr('readonly', true);
			$btnEditar.show();
		} else {
			$nome.val('').removeAttr('readonly');
			$email.val('').removeAttr('readonly');
			$telefone.val('').removeAttr('readonly');
			$btnEditar.hide();
		}

		openModalFaleConosco();
	});

	// Submit do form
	$(document).on('submit', '.modal-fale-conosco .form-fale-conosco', function(e){
		e.preventDefault();

		var $form  = $(this);
		var origem = String($form.find('input[name="origem"]').val() || '').trim();
		var endpoint = (origem === 'fale-conosco-pagina-construtora' || origem === 'fale-conosco-pagina-corretor')
			? 'send-duvidas-construtora.php'
			: 'send-interesse.php';

		sendForm(this, endpoint)
			.then(function() {
				closeModalFaleConosco();
			})
			.catch(function() {
				// Mantém o modal aberto para permitir a correção dos dados.
			});
	});

});










function isValidTelefoneField(formElement) {
	var $form = $(formElement);
	var $telefone = $form.find('input[name="telefone"]').first();
	var $telefoneErro = $form.find('.form-phone-error').first();

	if (!$telefone.length) {
		return true;
	}

	var telefoneDigits = String($telefone.val() || '').replace(/\D/g, '');
	var placeholder = String($telefone.attr('placeholder') || '').trim().toLowerCase();
	var isWhatsApp = placeholder === 'whatsapp';
	var telefoneValido = isWhatsApp
		? telefoneDigits.length === 11
		: telefoneDigits.length === 10 || telefoneDigits.length === 11;

	if (telefoneValido) {
		$telefoneErro.addClass('is-hidden').text('');
		return true;
	}

	var mensagemTelefone = 'Informe um WhatsApp válido com DDD.';

	if ($telefoneErro.length) {
		$telefoneErro.text(mensagemTelefone).removeClass('is-hidden');
	} else {
		msgAlert(mensagemTelefone, 'warning');
	}

	$telefone.trigger('focus');
	return false;
}


function sendForm(formElement, url, page_confirm) {
	let __this = $(formElement);

	if (!isValidTelefoneField(formElement)) {
		return Promise.reject({ validation: true });
	}

	__this.find('.button').addClass('is-loading');

	let __URL = HTTP + '/app/Mailers/' + url;

	return new Promise((resolve, reject) => {
		$.ajax({
			type: 'POST',
			url: __URL,
			data: __this.serialize(),
			dataType: 'json',
			success: function(json)
			{

				__this.find('.button').removeClass('is-loading');

				if( page_confirm )
				{
					if (json.status == "1")
					{
						let url_dest = HTTP + '/' + page_confirm;

						__this.find('input:not([type="hidden"])').val('');
						__this.find('textarea').val('');

						resolve(json);
						window.location.href = url_dest;
					} else {
						msgAlert(json.message);
						reject(json);
					}
					return;
				}


				if (json.status == "1")
				{
					__this.find('input:not([type="hidden"])').val('');
					__this.find('textarea').val('');

					Swal.fire({
						title: json.title || 'Mensagem enviada!',
						html: json.message || 'Mensagem enviada com sucesso.',
						icon: 'success',
						confirmButtonText: 'Ok'
					});

					resolve(json);
				} else {
					msgAlert(json.message);
					reject(json);
				}
			},
			error: function(xhr) {
				__this.find('.button').removeClass('is-loading');
				reject(xhr);
			}
		});
	});
}


function msgAlert(message, type = 'warning') {

	let showCloseButton = IS_MOBILE ? true : false;
	let timerAlert = IS_MOBILE ? TIME_ALERT_SWAL*1500 : TIME_ALERT_SWAL*1000;

	Swal.fire({
		toast: true,	
		position: 'top-end',
		// title: 'Ops!',
		title: message,
		icon: type,
		showConfirmButton: false,
		showCloseButton: showCloseButton,
		timer: timerAlert,
		timerProgressBar: true,
		confirmButtonText: 'Ok'
	});
}

// setTimeout(function() {
// 	msgAlert('Ops! Mensagem de teste, tente novamente.', 'error');
// }, 500);