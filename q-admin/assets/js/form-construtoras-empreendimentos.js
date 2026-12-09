(function($) {
	'use strict';

	let geocoder;


    // SET MASK
    $(".currency").maskMoney({symbol:"R$", decimal:",", thousands:"."});
    $('.metragem').mask('999999');
    $('#cep').mask('99999-999');

    // =========================================================================
    // BUSCA CEP (ViaCEP) — preenche endereço automaticamente
    // =========================================================================
    var $cepInput = $('#cep');

    if ($cepInput.length) {
        $cepInput.on('blur', function () {
            var cep = this.value.replace(/\D/g, '');
            if (cep.length === 8) {
                buscarCep(cep);
            }
        });
    }

    /**
     * Exibe/esconde o spinner de carregamento no campo CEP
     */
    function setCepAdminLoading(show) {
        // Adiciona/remove classe de loading no input
        if (show) {
            $cepInput.css({ backgroundImage: 'url(' + HTTP_GESTOR + 'assets/img/loading.gif)', backgroundRepeat: 'no-repeat', backgroundPosition: 'right 8px center', backgroundSize: '16px' });
        } else {
            $cepInput.css({ backgroundImage: 'none' });
        }
    }

    /**
     * Busca endereço pelo CEP na API ViaCEP
     */
    function consultarCepComFallback(cep) {
        function consultar(url) {
            return fetch(url).then(function (response) {
                if (!response.ok) {
                    throw new Error('Falha ao consultar o CEP.');
                }
                return response.json();
            });
        }

        return consultar('https://viacep.com.br/ws/' + cep + '/json/')
            .catch(function () {
                return null;
            })
            .then(function (data) {
                if (data && !data.erro && data.localidade) {
                    return data;
                }
                if (cep === '88340000') {
                    return { cep: '88340-000', localidade: 'Camboriú', uf: 'SC' };
                }
                return consultar('https://consultadecep.com/ws/' + cep + '/json/');
            });
    }

    function buscarCep(cep) {
        setCepAdminLoading(true);

        consultarCepComFallback(cep)
            .then(function (data) {
                setCepAdminLoading(false);

                if (!data || data.erro || !data.localidade) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'CEP não encontrado',
                        text: 'Não foi possível localizar o CEP ' + cep.replace(/(\d{5})(\d{3})/, '$1-$2') + '. Verifique e tente novamente.',
                        confirmButtonText: 'OK'
                    });
                    return;
                }

                // Normaliza bairros com sufixo regional (ex.: "Praia Brava de Itajaí" → "Praia Brava")
                if (data.bairro) {
                    data.bairro = data.bairro.replace(/^Praia Brava de .+$/i, 'Praia Brava');
                }

                var $estado  = $('#estado');
                var $cidade  = $('#cidade');
                var $bairro  = $('#bairro');
                var $endereco = $('#endereco');
                var $numero  = $('#numero');

                // Preencher estado (ViaCEP retorna UF maiúscula, options são lowercase)
                if (data.uf && $estado.length) {
                    $estado.val(data.uf.toLowerCase());
                    // Dispara change para carregar as cidades via AJAX
                    $estado.trigger('change');
                }

                // Preencher bairro e endereço imediatamente
                if (data.bairro && $bairro.length) {
                    $bairro.val(data.bairro);
                }
                if (data.logradouro && $endereco.length) {
                    $endereco.val(data.logradouro);
                }

                // Preencher cidade após as options serem carregadas (assíncrono)
                if (data.localidade && $cidade.length) {
                    var tentativas = 0;
                    var intervalo = setInterval(function () {
                        tentativas++;
                        var selecionou = selecionarCidadeAdminPorNome(data.localidade);
                        if (selecionou || tentativas > 30) {
                            clearInterval(intervalo);
                            // Foca no número após preencher tudo
                            if ($numero.length && !$numero.val()) {
                                $numero.focus();
                            }
                        }
                    }, 200);
                } else {
                    // Foca no número se não precisar esperar cidade
                    if ($numero.length && !$numero.val()) {
                        $numero.focus();
                    }
                }
            })
            .catch(function (err) {
                setCepAdminLoading(false);
                console.error('Erro ao buscar CEP:', err);
                Swal.fire({
                    icon: 'error',
                    title: 'Erro na consulta',
                    text: 'Não foi possível consultar o CEP. Verifique sua conexão e tente novamente.',
                    confirmButtonText: 'OK'
                });
            });
    }

    /**
     * Seleciona a cidade no <select> pelo nome (case-insensitive)
     */
    function selecionarCidadeAdminPorNome(nomeCidade) {
        var $cidade = $('#cidade');
        if (!$cidade.length || !nomeCidade) return false;

        var nome = nomeCidade.toLowerCase().trim();
        var found = false;

        $cidade.find('option').each(function () {
            if ($(this).text().toLowerCase().trim() === nome) {
                $cidade.val($(this).val());
                found = true;
                return false; // break each
            }
        });

        return found;
    }


	function applyStatusSelectColor(selectElement) {
        if (!selectElement || !selectElement.length) {
            return;
        }

        var value = String(selectElement.val() || '');
        var colors = {
            '1': { border: '#3c763d', color: '#2f6b32' },
            '2': { border: '#8a6d3b', color: '#8a6d3b' },
            '0': { border: '#a94442', color: '#a94442' }
        };

        var selectedColor = colors[value] || { border: '', color: '' };
        selectElement.css({
            borderColor: selectedColor.border,
            color: selectedColor.color
        });
    }

    var $statusSelect = $('.js-status-select');
    if ($statusSelect.length) {
        applyStatusSelectColor($statusSelect);
        $statusSelect.on('change', function () {
            applyStatusSelectColor($(this));
        });
    }




    /**
     * GEOLOCATION - CONSTRUTORAS EMPREENDIMENTOS
     * 
     * Automatically obtains latitude and longitude when leaving the number field
     * using Google Maps Geocoding API
     */


	/**
	 * Load Google Maps API script
	 */
	function loadGoogleMapsAPI() {
		return new Promise((resolve, reject) => {
			// Check if already loaded
			if (typeof google !== 'undefined' && google.maps && google.maps.Geocoder) {
				geocoder = new google.maps.Geocoder();
				resolve();
				return;
			}

			// Check if script is already queued
			if (window.GOOGLE_MAPS_API_LOADED) {
				resolve();
				return;
			}

			// Load the API
			const apiKey = window.GOOGLE_MAPS_API_KEY;
			if (!apiKey) {
				reject(new Error('Google Maps API Key not configured'));
				return;
			}

			const script = document.createElement('script');
			script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&libraries=places`;
			script.async = true;
			script.defer = true;

			script.onload = () => {
				window.GOOGLE_MAPS_API_LOADED = true;
				geocoder = new google.maps.Geocoder();
				resolve();
			};

			script.onerror = () => {
				reject(new Error('Failed to load Google Maps API'));
			};

			document.head.appendChild(script);
		});
	}

	/**
	 * Get geolocation from address
	 */
	function getGeolocation(address) {
		return new Promise((resolve, reject) => {
			if (!geocoder) {
				reject(new Error('Geocoder not initialized'));
				return;
			}

			geocoder.geocode({ address: address }, (results, status) => {
				if (status === google.maps.GeocoderStatus.OK && results.length > 0) {
					const location = results[0].geometry.location;
					resolve({
						lat: location.lat(),
						lng: location.lng()
					});
				} else {
					reject(new Error(`Geocoder status: ${status}`));
				}
			});
		});
	}

	/**
	 * Build address from form fields
	 */
	function buildAddress() {
		const estado = $('#estado').val();
		const cidade = $('#cidade').find('option:selected').text();
		const bairro = $('#bairro').val();
		const endereco = $('#endereco').val();
		const numero = $('#numero').val();

		if (!estado || !cidade || !endereco || !numero) {
			return null;
		}

		// Format: Rua/Avenida XX, Bairro, Cidade, Estado, Brasil
		let address = `${endereco} ${numero}`;
		if (bairro) {
			address += `, ${bairro}`;
		}
		address += `, ${cidade}, ${estado}, Brasil`;

		return address;
	}

	/**
	 * Handle blur event on numero field
	 */
	function handleNumeroBlur() {
		const numero = $('#numero').val().trim();

		// Only process if numero is not empty
		if (!numero) {
			return;
		}

		const address = buildAddress();
		if (!address) {
			return;
		}

		// Load API if not already loaded
		if (!geocoder) {
			loadGoogleMapsAPI()
				.then(() => fetchGeolocation(address))
				.catch((error) => {
					console.error('Geolocation error:', error);
					showNotify('Erro ao carregar API de mapas. Verifique a configuração.');
				});
		} else {
			fetchGeolocation(address);
		}
	}

	/**
	 * Handle button click to obtain coordinates
	 */
	function handleButtonClick(e) {
		e.preventDefault();

		// Build address (can work without numero)
		const estado   = $('#estado').val();
		const cidade   = $('#cidade').find('option:selected').text();
		const bairro   = $('#bairro').val();
		const endereco = $('#endereco').val();
		const numero   = $('#numero').val();

		// Validate minimum required fields
		if (!estado || !cidade || !endereco) {
			showNotify('Preencha pelo menos Estado, Cidade e Endereço para obter as coordenadas.', 'error');
			return;
		}

		// Format address
		let address = endereco;
		if (numero) {
			address += ` ${numero}`;
		}
		if (bairro) {
			address += `, ${bairro}`;
		}
		address += `, ${cidade}, ${estado}, Brasil`;

		// Load API if not already loaded
		if (!geocoder) {
			loadGoogleMapsAPI()
				.then(() => fetchGeolocation(address))
				.catch((error) => {
					console.error('Geolocation error:', error);
					showNotify('Erro ao carregar API de mapas. Verifique a configuração.');
				});
		} else {
			fetchGeolocation(address);
		}
	}

	/**
	 * Fetch and set geolocation
	 */
	function fetchGeolocation(address) {
		getGeolocation(address)
			.then((location) => {
				// Set latitude and longitude
				$('#latitude').val(location.lat.toFixed(6));
				$('#longitude').val(location.lng.toFixed(6));

				// Show success message
				showNotify('Coordenadas obtidas com sucesso!', 'success');
			})
			.catch((error) => {
				console.error('Geocoding error:', error.message);
				showNotify('Não foi possível obter as coordenadas para este endereço.', 'error');
			});
	}

	/**
	 * Initialize on document ready
	 */
	$(document).ready(function() {
		var $selectConstrutoraCorretor = $('#id_construtora_corretor');
		var $logoConstrutoraPreview = $('.js-construtora-logo-preview');
		var $logoConstrutoraImagem = $logoConstrutoraPreview.find('img');

		function atualizarLogoConstrutoraSelecionada() {
			var $opcaoSelecionada = $selectConstrutoraCorretor.find('option:selected');
			var logo = $opcaoSelecionada.attr('data-logo') || '';
			var nome = $.trim($opcaoSelecionada.text());

			if (logo) {
				$logoConstrutoraImagem.attr({
					src: logo,
					alt: 'Logo da ' + nome
				});
				$logoConstrutoraPreview.stop(true, true).fadeIn(150);
				return;
			}

			$logoConstrutoraPreview.stop(true, true).fadeOut(150);
			$logoConstrutoraImagem.removeAttr('src');
		}

		if ($selectConstrutoraCorretor.length) {
			$selectConstrutoraCorretor.on('change', atualizarLogoConstrutoraSelecionada);
			atualizarLogoConstrutoraSelecionada();
		}

		// Detect if Google Maps API Key is configured
		if (!window.GOOGLE_MAPS_API_KEY) {
			console.warn('Google Maps API Key not configured for geolocation');
			return;
		}

		// Pre-load Google Maps API when page loads
		loadGoogleMapsAPI()
			.then(() => {
				console.log('Google Maps API loaded for geolocation');
			})
			.catch((error) => {
				console.warn('Could not pre-load Google Maps API:', error.message);
			});

		// Handle numero field blur
		$(document).on('blur', '#numero', handleNumeroBlur);
		
		// Handle button click to obtain coordinates
		$(document).on('click', '.btn-obter-coordenadas', handleButtonClick);
	});

})(jQuery);
