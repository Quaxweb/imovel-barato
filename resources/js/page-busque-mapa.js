/**
 * BUSQUE NO MAPA DE IMÓVEIS
 * 
 * Features:
 * - Load properties based on user location or default (Itajaí, SC)
 * - Display properties as vertical cards in sidebar
 * - Show markers on map with InfoWindow
 * - Update property list when map moves/zooms/resizes
 * - Filter properties with sidebar filters (modal)
 */

(function($) {
    'use strict';

    let map;
    let infoWindow;
    let markers             = [];
    let areaCircle          = null; // OverlayView: círculo fixo + pill centralizada
    let areaSourceBubble    = null; // Bolinha clicada (escondida enquanto a área está aberta)
    let mapOverlay          = null; // Overlay element for highlighting marker
    let isInfoWindowOpen    = false; // Track if InfoWindow is open to prevent reload on small map movements
    let isLoadingProperties = false;
    let isFirstLoad         = true; // Prevent idle listener on initial map creation
    let currentFilters      = {};
    const IGNORED_FILTER_FIELDS = ['estado', 'cidade', 'bairro', 'rua', 'caracteristicas', 'tipo_imovel_input', 'tipo_diferencial']; // Fields that don't need to be sent on bounds change (already applied in backend)
    let debounceTimer;
    let lastBoundsCall      = 0; // Track last time bounds changed
    let lastBounds          = null; // Track last bounds to prevent duplicate requests
    let countResultsImoveis = 0;
    let currentPage         = 1;
    let hasNextPage         = false;
    let currentRequestParams = null;
    let activeClusterIds    = null;
    let loadMoreCheckScheduled = false;
    let timerEffect         = 0; // Delay for skeleton animation
    const $mapImoveis       = document.querySelector('.map-imoveis');
    const ICON_PIN          = ASSETS + 'img/icons/pin-logo.png';
    const ZOOM_LEVEL        = 13;
    const ZOOM_LEVEL_ALT    = 12;
    // Limite aplicado somente ao enquadramento inicial dos imóveis.
    const INITIAL_MAX_ZOOM_LEVEL = 17;
    const INITIAL_LOCATION_MAX_ZOOM_LEVEL = 12;
    // Identificação da construtora vinda da URL (ex.: ?id_construtora=4&tipo_construtora=1)
    const URL_ID_CONSTRUTORA = new URLSearchParams(window.location.search).get('id_construtora') || '';
    const URL_TIPO_CONSTRUTORA = new URLSearchParams(window.location.search).get('tipo_construtora') || '0';
    const URL_ID_CONTA_CORRETOR = new URLSearchParams(window.location.search).get('id_conta_corretor') || '';

    // Default location: Itajaí, SC
    const DEFAULT_LOCATION = {
        lat: -26.9078,
        lng: -48.6617,
        zoom: ZOOM_LEVEL
    };

    // Configuração de tamanho dos clusters (bolinhas com número)
    // Valores: [tamanho, font-size] para grupos <10, <100, >=100
    const CLUSTER_SIZE = IS_MOBILE
        ? { small: 32, medium: 38, large: 48, fsSmall: 15, fsMedium: 15, fsLarge: 14 }  // mobile
        : { small: 26, medium: 32, large: 42, fsSmall: 14, fsMedium: 14, fsLarge: 13 }; // desktop

    $(document).ready(function() {
        
        // Initialize modal filters masks and behaviors
        initializeModalFilters();

        // Fechar modal ao clicar fora dela
        $(document).on('click', function(e) {
            const $modal = $('#modal-filters');

            if (!$modal.hasClass('is-active')) {
                return;
            }

            if ($(e.target).closest('.btn-open-filters').length > 0) {
                return;
            }

            if ($(e.target).closest('#modal-filters').length > 0) {
                return;
            }

            closeFiltersModal();
        });

        // Wait for Google Maps API to load before initializing
        waitForGoogleMaps().then(() => {
            // Request user location
            getUserLocationOrDefault();
        }).catch((error) => {
            console.error('Failed to load Google Maps:', error);
            showMapErrorMessage();
            showErrorMessage(); // Also show error in properties list
        });

        // Handle filter button (toggle modal)
        $('.btn-open-filters').on('click', function(e) {
            e.preventDefault();
            toggleFiltersModal();
        });

        // Fechar modal de filtros pelo botão X
        $(document).on('click', '#modal-filters .bt-close-filters-mobile', function(e) {
            e.preventDefault();
            closeFiltersModal();
        });

        // Ao limpar localização (bt-close), zerar também o placeholder do input mobile
        $(document).on('click', '.control-location .bt-close', function() {
            $('#input-location-autocomplete-mobile')
                .val('')
                .attr('placeholder', 'Digite bairro, rua ou cidade')
                .attr('data-value', '');
        });

        // Toggle mapa / lista (mobile)
        $(document).on('click', '.btn-toggle-map-list', function() {
            const $container = $('.container-map-list');
            const $btn       = $(this);
            const showingList = $container.hasClass('show-list');

            if (showingList) {
                // Volta para o mapa
                $container.removeClass('show-list');
                $btn.html('<i class="fa fa-list mr5"></i><span>Ver Lista</span>');
            } else {
                // Mostra a lista
                $container.addClass('show-list');
                $btn.html('<i class="fa fa-map-marker mr5"></i><span>Ver Mapa</span>');
            }
        });

        // Monitor location changes to move map
        $(document).on('change', '#filter-cidade', function() {
            handleLocationChange();
        });

        window.addEventListener('scroll', checkLoadMoreOnScroll, { passive: true });
        const listScroller = document.querySelector('.list-imoveis');
        if (listScroller) {
            listScroller.addEventListener('scroll', checkLoadMoreOnScroll, { passive: true });
        }

        // Initialize filter button count
        updateFilterButtonCount();

        // Handle map bounds change (move, zoom, resize)
        // Will be set after map initialization
    });


    /**
     * Wait for Google Maps API to load
     */
    function waitForGoogleMaps() {
        return new Promise((resolve, reject) => {
            let attempts = 0;
            const maxAttempts = 50; // 5 seconds max
            
            const checkGoogleMaps = () => {
                attempts++;
                
                if (typeof google !== 'undefined' && 
                    google.maps && 
                    typeof google.maps.importLibrary === 'function') {
                    resolve();
                } else if (attempts >= maxAttempts) {
                    reject(new Error('Google Maps API failed to load'));
                } else {
                    setTimeout(checkGoogleMaps, 100);
                }
            };
            
            checkGoogleMaps();
        });
    }


    /**
     * Initialize modal filters behaviors
     */
    function initializeModalFilters() {
        
        // Initialize masks
        $("#modal-filters .currency").maskMoney({
            prefix: "R$ ",
            thousands: ".",
            precision: 0,
        });

        $("#modal-filters .area").maskMoney({
            prefix: "",
            thousands: ".",
            precision: 0,
        });


        function closeDifferentialsBox() {
            const $boxDifferentials = $('#modal-filters .box-diferenciais');
            const $arrowDownDifferentials = $('#modal-filters .arrow-down-diferenciais');

            $boxDifferentials.removeClass('is-active');
            $arrowDownDifferentials.removeClass('is-active');
        }

        $(document).on('click', '#modal-filters .control.diff', function(e) {
            if ($(e.target).closest('#modal-filters .box-diferenciais').length > 0) {
                return;
            }

            e.preventDefault();

            const $box = $('#modal-filters .box-diferenciais');
            const $arrow = $('#modal-filters .arrow-down-diferenciais');

            $box.toggleClass('is-active');
            $arrow.toggleClass('is-active');
        });

        $(document).on('click', '#modal-filters .box-diferenciais', function(e) {
            e.stopPropagation();
        });

        // Handle differential checkboxes
        $(document).on('change', '#modal-filters .box-diferenciais .box-checkboxs input[type="checkbox"]', function() {
            const $checkbox = $(this);
            const $item = $checkbox.closest('.item');
            const text = String($checkbox.data('text') || $item.find('label span').first().text() || '').trim();
            const value = $checkbox.val();

            if ($checkbox.is(':checked')) {
                $item.addClass('is-active');
                addDifferentialTag(value, text);
            } else {
                $item.removeClass('is-active');
                removeDifferentialTag(value);
            }
        });

        function addDifferentialTag(value, text) {
            const $list = $('#modal-filters .list-diferenciais');

            if ($list.find(`[data-value="${value}"]`).length > 0) {
                return;
            }

            const tagHtml = `
                <div class="tag" data-value="${value}">
                    <span class="type">${text}</span>
                    <span class="bt-remove"><i class="fa fa-times-circle"></i></span>
                </div>
            `;

            $list.append(tagHtml);

            if ($list.find('.tag').length > 0) {
                $list.addClass('is-active');
            }
        }

        function removeDifferentialTag(value) {
            const $list = $('#modal-filters .list-diferenciais');
            $list.find(`[data-value="${value}"]`).remove();

            if ($list.find('.tag').length === 0) {
                $list.removeClass('is-active');
            }
        }

        $(document).on('click', '#modal-filters .list-diferenciais .tag .bt-remove', function(e) {
            e.preventDefault();
            e.stopPropagation();

            const $tag = $(this).closest('.tag');
            const value = $tag.data('value');
            const $list = $('#modal-filters .list-diferenciais');

            const $checkbox = $(`#modal-filters .box-diferenciais .box-checkboxs input[type="checkbox"][value="${value}"]`);
            $checkbox.prop('checked', false);
            $checkbox.closest('.item').removeClass('is-active');
            $tag.remove();

            if ($list.find('.tag').length === 0) {
                $list.removeClass('is-active');
            }
        });


        // Handle quantity buttons
        $(document).on('click', '#modal-filters .group-btns .button', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const name = $btn.data('name');
            const value = $btn.data('value');

            if ($btn.hasClass('is-active')) {
                $btn.removeClass('is-active');
                $(`#filter-${name}`).val('');
            } else {
                $(`#filter-${name}`).val(value);
                $btn.siblings(`button[data-name="${name}"]`).removeClass('is-active');
                $btn.addClass('is-active');
            }
        });


        // Handle checkboxes
        $(document).on('change', '#modal-filters .box-checkboxs input[type="checkbox"]', function() {
            const $checkbox = $(this);
            const $item = $checkbox.closest('.item');

            if ($checkbox.is(':checked')) {
                $item.addClass('is-active');
            } else {
                $item.removeClass('is-active');
            }
        });


        // Validate price range
        $('#modal-filters .input.preco-min, #modal-filters .input.preco-max').on('blur', function() {
            const $minInput = $('#modal-filters .input.preco-min');
            const $maxInput = $('#modal-filters .input.preco-max');
            const $errorMsg = $('#modal-filters .msg-error-preco');
            const minValue = parseInt($minInput.val().replace(/\D/g, '')) || 0;
            const maxValue = parseInt($maxInput.val().replace(/\D/g, '')) || 0;

            if (maxValue > 0 && maxValue < minValue) {
                $errorMsg.removeClass('is-hidden');
            } else {
                $errorMsg.addClass('is-hidden');
            }
        });


        // Validate area range
        $('#modal-filters .input.area-min, #modal-filters .input.area-max').on('blur', function() {
            const $minInput = $('#modal-filters .input.area-min');
            const $maxInput = $('#modal-filters .input.area-max');
            const $errorMsg = $('#modal-filters .msg-error-area');
            const minValue = parseInt($minInput.val().replace(/\D/g, '')) || 0;
            const maxValue = parseInt($maxInput.val().replace(/\D/g, '')) || 0;

            if (maxValue > 0 && maxValue < minValue) {
                $errorMsg.removeClass('is-hidden');
            } else {
                $errorMsg.addClass('is-hidden');
            }
        });


        $(document).on('click', function(e) {
            const $target = $(e.target);

            if (
                $target.closest('#modal-filters .input-diferenciais').length > 0 ||
                $target.closest('#modal-filters .control.diff').length > 0 ||
                $target.closest('#modal-filters .box-diferenciais').length > 0
            ) {
                return;
            }

            closeDifferentialsBox();
        });



        // CHECKBOX CHARACTERISTICS CHANGE SIDEBAR FILTER
        $(document).on('change', '#modal-filters .carac-imovel input[type="checkbox"]', function() {

            // GET ALL CHECKED CARACTERISTICAS
            const selectedValues = [];
            $('#modal-filters .carac-imovel input[type="checkbox"]:checked').each(function() {
                selectedValues.push($(this).val());
            });

            // UPDATE INPUT WITH VALUES SEPARATED BY +
            $('#input-carac').val(selectedValues.join('-'));

        });

    }




    // CHECKBOX TYPE CHANGE SIDEBAR FILTER
    $('.box-filters .box-type .box-select-into .box-checkboxs input[type="checkbox"]').on('change', function() {
        const $checkbox = $(this);
        const $item = $checkbox.closest('.item');
        const text 	= $item.find('label span').text();
        const value = $checkbox.val();

        // ADD OR REMOVE ACTIVE CLASS
        if ($checkbox.is(':checked')) {
            $item.addClass('is-active');
            addTypeTag(value, text);
        } else {
            $item.removeClass('is-active');
            removeTypeTag(value);
        }
    });


    // ADD TYPE TAG
    function addTypeTag(value, text) {
        const $listTypes = $('#modal-filters .list-categoria');
        
        // Verifica se a tag já existe
        if ($listTypes.find(`[data-value="${value}"]`).length > 0) {
            return;
        }

        const tagHtml = `
            <div class="tag" data-value="${value}">
                <span class="type">${text}</span>
                <span class="bt-remove"><i class="fa fa-times-circle"></i></span>
            </div>
        `;

        $listTypes.append(tagHtml);
        
        // Adiciona classe is-active se houver conteúdo
        if ($listTypes.find('.tag').length > 0) {
            $listTypes.addClass('is-active');
        }
    }


    // REMOVE TYPE TAG
    function removeTypeTag(value) {
        const $listTypes = $('#modal-filters .list-categoria');
        $listTypes.find(`[data-value="${value}"]`).remove();
        
        // Remove classe is-active se estiver vazio
        if ($listTypes.find('.tag').length === 0) {
            $listTypes.removeClass('is-active');
        }
    }


    // REMOVE TYPE TAG ON CLICK X
    $(document).on('click', '#modal-filters .list-categoria .tag .bt-remove', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const $tag  = $(this).closest('.tag');
        const value = $tag.data('value');

        const $listTypes = $('#modal-filters .list-categoria');

        // Desmarcar checkbox correspondente
        const $checkbox = $(`.box-filters .box-checkboxs input[type="checkbox"][value="${value}"]`);
        $checkbox.prop('checked', false);
        
        // Remover classe is-active do item
        $checkbox.closest('.item').removeClass('is-active');
        
        // Remover tag
        $tag.remove();

        // Remove classe is-active se estiver vazio
        if ($listTypes.find('.tag').length === 0) {
            $listTypes.removeClass('is-active');
        }
    });















    /**
     * Get user location or use default
     * Reuses checkNavigatorGeolocation() from main.js if available
     * 
     * Se houver id_construtora na URL, centraliza o mapa nos empreendimentos
     * da construtora, ignorando geolocalização e fallback padrão.
     */
    async function getUserLocationOrDefault() {

        // Se acessou via ?id_construtora=X, centralizar nos empreendimentos da construtora
        if (URL_ID_CONSTRUTORA || URL_ID_CONTA_CORRETOR) {
            try {
                const centerParams = new URLSearchParams();
                if (URL_ID_CONSTRUTORA) {
                    centerParams.set('id_construtora', URL_ID_CONSTRUTORA);
                    centerParams.set('tipo_construtora', URL_TIPO_CONSTRUTORA);
                }
                if (URL_ID_CONTA_CORRETOR) {
                    centerParams.set('id_conta_corretor', URL_ID_CONTA_CORRETOR);
                }
                const response = await fetch(`${SERVICES}get-construtora-map-center.php?${centerParams}`);
                const data = await response.json();

                if (data.status === 1 && data.center) {
                    // Tem coordenadas exatas: inicializa mapa nelas
                    const construtoraLocation = {
                        lat: data.center.lat,
                        lng: data.center.lng,
                        zoom: data.center.zoom
                    };
                    initializeMap(construtoraLocation);
                    loadAllProperties();
                    return;
                }

                if (data.status === 1 && data.cidade) {
                    // Tem cidade mas sem coordenadas: usa geocoding para centralizar
                    const locationString = `${data.cidade}, ${data.estado || ''}, Brasil`;
                    if (typeof google !== 'undefined' && google.maps && google.maps.Geocoder) {
                        try {
                            const geocodeResult = await new Promise((resolve, reject) => {
                                const geocoder = new google.maps.Geocoder();
                                geocoder.geocode({ address: locationString }, function(results, status) {
                                    if (status === google.maps.GeocoderStatus.OK && results.length > 0) {
                                        resolve(results[0].geometry.location);
                                    } else {
                                        reject(new Error('Geocoding failed: ' + status));
                                    }
                                });
                            });
                            const lat = geocodeResult.lat();
                            const lng = geocodeResult.lng();
                            initializeMap({ lat, lng, zoom: ZOOM_LEVEL });
                            loadAllProperties();
                            return;
                        } catch (geoError) {
                            // Geocoding falhou: fallback padrão
                            console.warn('Geocoding falhou para a cidade da construtora:', geoError);
                        }
                    }
                }

                // Se nada funcionou, cai no fluxo padrão abaixo
                console.warn('Não foi possível determinar a localização da construtora, usando fallback padrão.');
            } catch (error) {
                console.warn('Erro ao buscar centro da construtora:', error);
                // Continua para o fallback padrão
            }
        }

        const estadoInicial = $('#filter-estado').val();
        const cidadeInicial = $('#filter-cidade').val();

        if (estadoInicial || cidadeInicial) {
            currentFilters = {};
            if (estadoInicial) currentFilters.estado = estadoInicial;
            if (cidadeInicial) currentFilters.cidade = cidadeInicial;

            await initializeMap({
                lat: DEFAULT_LOCATION.lat,
                lng: DEFAULT_LOCATION.lng,
                zoom: ZOOM_LEVEL
            });
            loadAllProperties();
            return;
        }

        // Define a localização inicial do mapa (geolocalização ou fallback)
        let initialLat = DEFAULT_LOCATION.lat;
        let initialLng = DEFAULT_LOCATION.lng;

        if (NAVIGATOR_GEOLOCATION && NAVIGATOR_GEOLOCATION_LAT && NAVIGATOR_GEOLOCATION_LNG) {
            initialLat = NAVIGATOR_GEOLOCATION_LAT;
            initialLng = NAVIGATOR_GEOLOCATION_LNG;
        } else if (typeof checkNavigatorGeolocation === 'function') {
            try {
                const position = await checkNavigatorGeolocation();
                initialLat = position.lat;
                initialLng = position.lng;
            } catch (error) {
                // User denied or browser doesn't support — usa fallback
            }
        }

        // Sempre carrega TODOS os imóveis (sem filtro de bounds/cidade)
        initializeMap({ lat: initialLat, lng: initialLng, zoom: ZOOM_LEVEL });
        loadAllProperties();
    }


    /**
     * Handle location change - move map to selected location
     */
    function handleLocationChange() {
        const estado = $('#filter-estado').val();
        const cidade = $('#filter-cidade').val();
        
        // Only proceed if both state and city are set
        if (!estado || !cidade) {
            return;
        }

        // Construct location string for geocoding
        const locationString = `${cidade}, ${estado}, Brasil`;

        // Use Google Maps Geocoder to get coordinates
        if (typeof google === 'undefined' || !google.maps || !map) {
            return;
        }

        const geocoder = new google.maps.Geocoder();
        geocoder.geocode({ address: locationString }, function(results, status) {
            if (status === google.maps.GeocoderStatus.OK && results.length > 0) {
                const location = results[0].geometry.location;

                // Move map to the exact location point (not bounds center which may be in rural area)
                map.setCenter(location);
                map.setZoom(ZOOM_LEVEL_ALT);

                // The map idle event will automatically trigger bounds change
                // and apply filters with the new coordinates
            }
        });
    }


    /**
     * Initialize Google Map
     */
    async function initializeMap(location) {
        try {
            if (typeof google === 'undefined' || !google.maps) {
                throw new Error('Google Maps API not loaded');
            }

            if (typeof google.maps.importLibrary !== 'function') {
                throw new Error('Google Maps importLibrary not available');
            }

            // Import AdvancedMarkerElement
            const { AdvancedMarkerElement } = await google.maps.importLibrary("marker");
            
            if (!AdvancedMarkerElement) {
                throw new Error('AdvancedMarkerElement not available');
            }
            
            window.AdvancedMarkerElement = AdvancedMarkerElement;

            // Create map
            map = new google.maps.Map($mapImoveis, {
                zoom: location.zoom,
                center: { lat: location.lat, lng: location.lng },
                mapId: GOOGLE_MAP_ID, // Required for AdvancedMarkerElement
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: true,
                clickableIcons: false,
                zoomControl: true
            });

            // Create single InfoWindow instance (reused)
            infoWindow = new google.maps.InfoWindow();

            // Listen to InfoWindow close event
            google.maps.event.addListener(infoWindow, 'closeclick', function() {
                isInfoWindowOpen = false;
                hideMapOverlay();
            });

            // Close InfoWindow when clicking on map (outside markers)
            google.maps.event.addListener(map, 'click', function() {
                if (isInfoWindowOpen) {
                    infoWindow.close();
                    isInfoWindowOpen = false;
                    hideMapOverlay();
                }
                clearClusterArea(); // fecha a área destacada de cluster, se houver
            });

            // Qualquer ação no mapa (arrastar ou dar zoom) esconde o círculo + pill
            // do cluster — ele só reaparece quando o usuário clica numa bolinha.
            google.maps.event.addListener(map, 'dragstart', function() {
                clearClusterArea();
            });
            google.maps.event.addListener(map, 'zoom_changed', function() {
                clearClusterArea();
            });

            // "Ver todos" no cabeçalho do filtro de cluster volta a lista completa
            $(document).off('click.clusterClear').on('click.clusterClear', '.cluster-filter-clear', function() {
                clearClusterArea();
            });

            // Listen to map bounds change (move, zoom, resize)
            google.maps.event.addListener(map, 'idle', function() {
                handleMapBoundsChange();
            });

            // Initialize map overlay after map is fully loaded
            google.maps.event.addListenerOnce(map, 'tilesloaded', function() {
                initializeMapOverlay();
            });
        } catch (error) {
            console.error('Error initializing map:', error);
            showMapErrorMessage();
        }
    }




    /**
     * Initialize map overlay element using Google Maps OverlayView
     */
    function initializeMapOverlay() {
        try {
            // Create custom overlay class
            class MapOverlay extends google.maps.OverlayView {
                constructor() {
                    super();
                    this.div = null;
                }

                onAdd() {
                    const div = document.createElement('div');
                    div.style.position = 'absolute';
                    div.style.backgroundColor = 'rgba(0, 0, 0, 0.5)';
                    div.style.width = '100%';
                    div.style.height = '100%';
                    div.style.top = '0';
                    div.style.left = '0';
                    div.style.opacity = '0';
                    div.style.visibility = 'hidden';
                    div.style.transition = 'opacity 0.35s ease, visibility 0.35s ease';
                    div.style.pointerEvents = 'none';
                    div.style.zIndex = '1'; // Low z-index to be below InfoWindow
                    
                    this.div = div;
                    mapOverlay = div; // Store reference

                    // Add to overlayMouseTarget to be above markers but below InfoWindow
                    const panes = this.getPanes();
                    
                    if (panes && panes.overlayMouseTarget) {
                        panes.overlayMouseTarget.appendChild(div);
                    } else if (panes && panes.markerLayer) {
                        // Fallback: add to markerLayer with high z-index
                        div.style.zIndex = '9999';
                        panes.markerLayer.appendChild(div);
                    }
                }

                draw() {
                    // Ensure overlay always covers the entire map viewport
                    if (this.div) {
                        const overlayProjection = this.getProjection();
                        if (overlayProjection) {
                            // Get map bounds
                            const bounds = map.getBounds();
                            if (bounds) {
                                const sw = overlayProjection.fromLatLngToDivPixel(bounds.getSouthWest());
                                const ne = overlayProjection.fromLatLngToDivPixel(bounds.getNorthEast());
                                
                                // Position the div to cover entire map
                                this.div.style.left = sw.x + 'px';
                                this.div.style.top = ne.y + 'px';
                                this.div.style.width = (ne.x - sw.x) + 'px';
                                this.div.style.height = (sw.y - ne.y) + 'px';
                            }
                        }
                    }
                }

                onRemove() {
                    if (this.div && this.div.parentNode) {
                        this.div.parentNode.removeChild(this.div);
                        this.div = null;
                    }
                }
            }

            // Create and set the overlay
            const overlay = new MapOverlay();
            overlay.setMap(map);

            // Close overlay when clicking the close button in InfoWindow
            document.addEventListener('click', function(e) {
                if (e.target.closest('.btn-close-custom')) {
                    isInfoWindowOpen = false;
                    hideMapOverlay();
                }
            }, true);
        } catch (error) {
            console.error('[Overlay] Error initializing:', error);
        }
    }

    /**
     * Show map overlay (highlight effect)
     */
    function showMapOverlay() {
        if (mapOverlay) {
            mapOverlay.style.opacity = '1';
            mapOverlay.style.visibility = 'visible';
        }
    }

    /**
     * Hide map overlay (highlight effect)
     */
    function hideMapOverlay() {
        if (mapOverlay) {
            mapOverlay.style.opacity = '0';
            mapOverlay.style.visibility = 'hidden';
        }
    }


    /**
     * Handle map bounds change (debounced + rate-limited)
     */
    function handleMapBoundsChange() {
        // Skip on initial map load (will be called by loadPropertiesByLocation/City)
        if (isFirstLoad) {
            return;
        }
        
        // Block while InfoWindow is open to prevent reload on map adjustments
        if (isInfoWindowOpen) {
            return;
        }
        
        // CRITICAL: Block if already loading to prevent loops
        if (isLoadingProperties) {
            return;
        }
        
        // Check if map is initialized
        if (!map || !map.getBounds) {
            return;
        }
        
        // Clear previous debounce timer
        clearTimeout(debounceTimer);
        
        // Rate limiting: Minimum 1 second between requests
        const now = Date.now();
        const timeSinceLastCall = now - lastBoundsCall;
        const minDelay = Math.max(500, 1000 - timeSinceLastCall);
        
        debounceTimer = setTimeout(function() {
            // Double-check before making request
            if (isLoadingProperties) {
                return;
            }
            
            const bounds = map.getBounds();
            if (bounds) {
                const ne = bounds.getNorthEast();
                const sw = bounds.getSouthWest();
                
                // Check if bounds changed significantly
                const newBounds = {
                    n: ne.lat(),
                    s: sw.lat(),
                    e: ne.lng(),
                    w: sw.lng()
                };
                
                // Compare with last bounds
                if (lastBounds && 
                    Math.abs(lastBounds.n - newBounds.n) < 0.0001 &&
                    Math.abs(lastBounds.s - newBounds.s) < 0.0001 &&
                    Math.abs(lastBounds.e - newBounds.e) < 0.0001 &&
                    Math.abs(lastBounds.w - newBounds.w) < 0.0001) {
                    return;
                }
                
                // Store new bounds for next comparison
                lastBounds = newBounds;
                lastBoundsCall = Date.now();
                
                loadPropertiesByBounds(newBounds.n, newBounds.s, newBounds.e, newBounds.w);
            }
        }, minDelay);
    }


    /**
     * Load properties by map bounds
     */
    function loadPropertiesByBounds(north, south, east, west) {
        if (isLoadingProperties) {
            return;
        }

        currentPage = 1;
        hasNextPage = false;
        activeClusterIds = null;

        // Store bounds for comparison in next idle event
        lastBounds = {
            n: north,
            s: south,
            e: east,
            w: west
        };
        
        isLoadingProperties = true;
        showLoadingState();

        // Build query parameters
        const params = new URLSearchParams();
        params.append('north', north);
        params.append('south', south);
        params.append('east', east);
        params.append('west', west);
        
        // Sempre incluir id_construtora da URL, se presente
        if (URL_ID_CONSTRUTORA) {
            params.append('id_construtora', URL_ID_CONSTRUTORA);
            params.append('tipo_construtora', URL_TIPO_CONSTRUTORA);
        }
        if (URL_ID_CONTA_CORRETOR) {
            params.append('id_conta_corretor', URL_ID_CONTA_CORRETOR);
        }
        
        // Add all filters to params
        Object.keys(currentFilters).forEach(key => {
            if (currentFilters[key] && key !== 'page') {
                params.append(key, currentFilters[key]);
            }
        });

        params.set('page', '1');
        params.set('include_markers', '1');
        currentRequestParams = new URLSearchParams(params.toString());

        const apiUrl = `${SERVICES}get-imoveis-map.php?${params}`;

        fetch(apiUrl)
            .then(response => response.json())
            .then(data => {
                // Store count for skeleton animation
                countResultsImoveis = data.total || 0;

                // Update content after skeleton display time
                setTimeout(function() {
                    if (data.status === 1) {
                        updatePropertyList(data.html);
                        updateMapMarkers(data.markers);
                        updateTitleAndCount(data.titleLocation, data.priceRange);
                        updateLoadMoreState(data.paginationData);
                    } else {
                        updatePropertyList(data.html);
                        clearMapMarkers();
                        updateTitleAndCount(data.titleLocation, data.priceRange);
                        updateLoadMoreState(data.paginationData);
                    }

                    // Re-activate gallery slides for newly loaded cards
                    activeGalleryThumbs();
                    
                    hideLoadingState();
                    isLoadingProperties = false; // Release lock AFTER timeout
                    isFirstLoad = false; // Allow idle listener for subsequent loads
                }, timerEffect);
            })
            .catch(error => {
                showErrorMessage();
                hideLoadingState();
                isLoadingProperties = false; // Release lock on error
                isFirstLoad = false; // Allow idle listener even on first load error
            });
    }


    /**
     * Enquadra os imóveis na abertura sem limitar o zoom manual depois.
     */
    function fitBoundsOnInitialLoad(bounds, options) {
        const shouldLimitZoom = isFirstLoad;
        const maxZoomLevel = currentFilters.estado && currentFilters.cidade
            ? INITIAL_LOCATION_MAX_ZOOM_LEVEL
            : INITIAL_MAX_ZOOM_LEVEL;

        if (shouldLimitZoom) {
            google.maps.event.addListenerOnce(map, 'idle', function() {
                const currentZoom = map.getZoom();

                if (typeof currentZoom === 'number' && currentZoom > maxZoomLevel) {
                    map.setZoom(maxZoomLevel);
                }
            });
        }

        if (options) {
            map.fitBounds(bounds, options);
        } else {
            map.fitBounds(bounds);
        }
    }


    /**
     * Load properties by city (initial load)
     */
    function loadPropertiesByCity(cidade) {
        if (isLoadingProperties) {
            return;
        }

        currentPage = 1;
        hasNextPage = false;
        activeClusterIds = null;
        isLoadingProperties = true;
        showLoadingState();

        const paramsObj = {
            cidade: cidade,
            ...currentFilters
        };
        
        // Sempre incluir id_construtora da URL, se presente
        if (URL_ID_CONSTRUTORA) {
            paramsObj.id_construtora = URL_ID_CONSTRUTORA;
            paramsObj.tipo_construtora = URL_TIPO_CONSTRUTORA;
        }
        if (URL_ID_CONTA_CORRETOR) {
            paramsObj.id_conta_corretor = URL_ID_CONTA_CORRETOR;
        }
        
        const params = new URLSearchParams(paramsObj);
        params.set('page', '1');
        params.set('include_markers', '1');
        currentRequestParams = new URLSearchParams(params.toString());

        const apiUrl = `${SERVICES}get-imoveis-map.php?${params}`;

        fetch(apiUrl)
            .then(response => response.json())
            .then(data => {
                // Store count for skeleton animation
                countResultsImoveis = data.total || 0;

                // Update content after skeleton display time
                setTimeout(function() {
                    if (data.status === 1) {
                        updatePropertyList(data.html);
                        updateMapMarkers(data.markers);
                        updateTitleAndCount(data.titleLocation, data.priceRange);
                        updateLoadMoreState(data.paginationData);
                        
                        // Center map on first marker if available
                        if (map && data.markers.length > 0 && typeof google !== 'undefined' && google.maps) {
                            try {
                                const bounds = new google.maps.LatLngBounds();
                                data.markers.forEach(marker => {
                                    bounds.extend({ lat: marker.lat, lng: marker.lng });
                                });
                                fitBoundsOnInitialLoad(bounds);
                            } catch (error) {
                                // Silently handle bounds error
                            }
                        }
                    } else {
                        updatePropertyList(data.html);
                        clearMapMarkers();
                        updateTitleAndCount(data.titleLocation, data.priceRange);
                        updateLoadMoreState(data.paginationData);
                    }

                    // Re-activate gallery slides for newly loaded cards
                    activeGalleryThumbs();
                    
                    hideLoadingState();
                    isLoadingProperties = false; // Release lock AFTER timeout
                    isFirstLoad = false; // Allow idle listener for subsequent loads
                }, timerEffect);
            })
            .catch(error => {
                showErrorMessage();
                hideLoadingState();
                isLoadingProperties = false; // Release lock on error
                isFirstLoad = false; // Allow idle listener even on first load error
            });
    }


    /**
     * Load properties by user location (lat/lng)
     */
    function loadPropertiesByLocation(lat, lng) {
        // Calculate approximate bounds (±0.1 degrees ~11km)
        const offset = 0.1;
        loadPropertiesByBounds(lat + offset, lat - offset, lng + offset, lng - offset);
    }


    /**
     * Carrega TODOS os imóveis (fallback sem filtro de cidade/localização)
     * O fitBounds no callback ajusta o zoom para caber todos os marcadores.
     */
    function loadAllProperties() {
        if (isLoadingProperties) {
            return;
        }

        currentPage = 1;
        hasNextPage = false;
        activeClusterIds = null;
        isLoadingProperties = true;
        showLoadingState();

        const paramsObj = {
            ...currentFilters
        };

        // Indica ao backend que é a página do mapa (para aplicar classes de coluna nos cards)
        paramsObj.west = 1;
        paramsObj.page = 1;
        paramsObj.include_markers = 1;

        if (URL_ID_CONSTRUTORA) {
            paramsObj.id_construtora = URL_ID_CONSTRUTORA;
            paramsObj.tipo_construtora = URL_TIPO_CONSTRUTORA;
        }
        if (URL_ID_CONTA_CORRETOR) {
            paramsObj.id_conta_corretor = URL_ID_CONTA_CORRETOR;
        }

        const params = new URLSearchParams(paramsObj);
        currentRequestParams = new URLSearchParams(params.toString());
        const apiUrl = `${SERVICES}get-imoveis-map.php?${params}`;

        fetch(apiUrl)
            .then(response => response.json())
            .then(data => {
                countResultsImoveis = data.total || 0;

                setTimeout(function() {
                    if (data.status === 1) {
                        updatePropertyList(data.html);
                        updateMapMarkers(data.markers);
                        updateTitleAndCount(data.titleLocation, data.priceRange);
                        updateLoadMoreState(data.paginationData);

                        // Ajusta zoom para caber todos os pins com MUITA folga
                        if (map && data.markers.length > 0 && typeof google !== 'undefined' && google.maps) {
                            try {
                                const bounds = new google.maps.LatLngBounds();
                                data.markers.forEach(marker => {
                                    bounds.extend({ lat: marker.lat, lng: marker.lng });
                                });
                                // Padding enorme nas laterais para forçar zoom bem aberto
                                fitBoundsOnInitialLoad(bounds, { padding: 500 });
                                // Libera idle listener depois que o mapa terminar a animação
                                setTimeout(function() {
                                    isFirstLoad = false;
                                }, 3000);
                            } catch (error) {
                                isFirstLoad = false;
                            }
                        } else {
                            isFirstLoad = false;
                        }
                    } else {
                        updatePropertyList(data.html);
                        clearMapMarkers();
                        updateTitleAndCount(data.titleLocation, data.priceRange);
                        updateLoadMoreState(data.paginationData);
                        isFirstLoad = false;
                    }

                    activeGalleryThumbs();

                    hideLoadingState();
                    isLoadingProperties = false;
                }, timerEffect);
            })
            .catch(error => {
                showErrorMessage();
                hideLoadingState();
                isLoadingProperties = false;
                isFirstLoad = false;
            });
    }


    /**
     * Update property list HTML
     */
    function updatePropertyList(html) {
        isInfoWindowOpen = false; // Close flag when updating list
        hideMapOverlay(); // Hide overlay when list updates
        $('.list-imoveis-results').html(html);
        
        // Scroll to top of property list
        const $listContainer = $('.list-imoveis-results').closest('.list-imoveis');
        if ($listContainer.length) {
            $listContainer.scrollTop(0);
        }
        
        // Reinitialize Swiper for new cards
        if (typeof Swiper !== 'undefined') {
            new Swiper(".slide-thumbs", {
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
    }


    /**
     * Update map markers
     */
    function updateMapMarkers(markersData) {
        // Check if map is initialized
        if (!map || !window.AdvancedMarkerElement) {
            return;
        }

        // Clear existing markers + área destacada (sem restaurar a bolinha: vai recriar tudo)
        clearMapMarkers();
        clearClusterArea(false);

        if (!markersData || markersData.length === 0) return;

        // Agrupa por proximidade no zoom atual: 1 = pino normal, >1 = bolinha com número
        const groups = clusterMarkersByProximity(markersData, map.getZoom());
        groups.forEach(group => {
            if (group.length === 1) {
                createMarker(group[0]);
            } else {
                createClusterBubble(group);
            }
        });
    }


    /**
     * Create marker with InfoWindow
     */
    function createMarker(data) {
        if (!data.lat || !data.lng) return;
        
        // Check if AdvancedMarkerElement is available
        if (!window.AdvancedMarkerElement) {
            console.error('AdvancedMarkerElement not available');
            return;
        }

        try {
            // Create custom marker icon
            const markerIcon  = document.createElement('img');
            markerIcon.src    = ICON_PIN;
            markerIcon.width  = 32;
            markerIcon.height = 35;
            markerIcon.style.cursor = 'pointer';

            // Create marker
            const marker = new window.AdvancedMarkerElement({
                map: map,
                position: { lat: data.lat, lng: data.lng },
                content: markerIcon,
                title: data.titulo
            });

            // Estado do favorito
            const isFav = data.favorited ? true : false;
            const favClass = isFav ? 'is-active' : '';
            const favIcon = isFav ? 'fa-heart' : 'fa-heart-o';

            // InfoWindow content
            // Ordem: empreendimento (pequeno) → preço → título → localização
            const infoContent = `
                <div class="gmaps-info-window vertical">
                    <div class="btn-group">
                        <button class="btn-save bt-favorite ${favClass}" data-imovel-id="${data.id}">
                            <i class="fa ${favIcon}"></i>
                        </button>
                        <button class="btn-close-custom" onclick="this.closest('.gm-style-iw').parentElement.style.display='none'">×</button>
                    </div>
                    ${data.img ? `<img src="${data.img}" alt="${data.titulo}" class="image">` : ''}
                    <div class="info">
                        ${data.empreendimento ? `<div class="category">${data.empreendimento}</div>` : ''}
                        <div class="title">A partir de <span>R$ ${data.preco}</span></div>
                        <div class="imovel-name">${data.titulo}</div>
                        <div class="address">${data.endereco}</div>
                        <a href="${data.url}" class="link-imovel">Ver imóvel</a>
                    </div>
                </div>
            `;

            // Add click listener (using gmp-click for AdvancedMarkerElement)
            marker.addListener('gmp-click', () => {
                isInfoWindowOpen = true; // Mark InfoWindow as open
                showMapOverlay(); // Show highlight overlay
                infoWindow.setContent(infoContent);
                infoWindow.open({
                    anchor: marker,
                    map: map
                });
            });

            markers.push(marker);
        } catch (error) {
            console.error('Error creating marker:', error);
        }
    }


    /**
     * Clear all markers from map
     */
    function clearMapMarkers() {
        markers.forEach(marker => {
            marker.map = null;
        });
        markers = [];
    }


    /* ===================================================================
     * CLUSTERING DOS IMÓVEIS NO MAPA
     * Agrupa os imóveis carregados; clicar na bolinha destaca a área
     * (círculo + selo) e filtra a lista lateral para esses imóveis.
     * =================================================================== */

    /** Distância em metros entre dois pontos (Haversine) */
    function haversineMeters(lat1, lng1, lat2, lng2) {
        const R = 6371000;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLng = (lng2 - lng1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                  Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                  Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    /** Centroide de um grupo de marcadores */
    function groupCentroid(group) {
        let sumLat = 0, sumLng = 0;
        group.forEach(g => { sumLat += g.lat; sumLng += g.lng; });
        return { lat: sumLat / group.length, lng: sumLng / group.length };
    }

    /** Agrupa marcadores por proximidade (single-linkage), raio ~45px no zoom atual */
    function clusterMarkersByProximity(data, zoom) {
        const valid = (data || []).filter(d => d.lat && d.lng);
        if (!valid.length) return [];

        const metersPerPixel = 156543.03392 * Math.cos(valid[0].lat * Math.PI / 180) / Math.pow(2, zoom);
        const threshold = 40 * metersPerPixel; // 40px é o raio de agrupamento (ajustável)

        const clusters = [];
        const visited  = new Array(valid.length).fill(false);

        for (let i = 0; i < valid.length; i++) {
            if (visited[i]) continue;
            const group = [valid[i]];
            visited[i] = true;
            let changed = true;
            while (changed) {
                changed = false;
                for (let j = 0; j < valid.length; j++) {
                    if (visited[j]) continue;
                    for (let k = 0; k < group.length; k++) {
                        if (haversineMeters(group[k].lat, group[k].lng, valid[j].lat, valid[j].lng) <= threshold) {
                            group.push(valid[j]);
                            visited[j] = true;
                            changed = true;
                            break;
                        }
                    }
                }
            }
            clusters.push(group);
        }
        return clusters;
    }

    /** Verifica se todos os marcadores do grupo estão no mesmo endereço (mesma coordenada) */
    function isSameAddressGroup(group) {
        if (group.length <= 1) return true;
        const firstLat = Number(group[0].lat).toFixed(6);
        const firstLng = Number(group[0].lng).toFixed(6);
        return group.every(function(m) {
            return Number(m.lat).toFixed(6) === firstLat && Number(m.lng).toFixed(6) === firstLng;
        });
    }

    /** Cria a bolinha vermelha com o número de imóveis do grupo */
    function createClusterBubble(group) {
        const centroid = groupCentroid(group);
        const count = group.length;
        const size = count < 10 ? CLUSTER_SIZE.small : (count < 100 ? CLUSTER_SIZE.medium : CLUSTER_SIZE.large);
        const fs   = count < 100 ? CLUSTER_SIZE.fsSmall : CLUSTER_SIZE.fsLarge;
        const sameAddress = isSameAddressGroup(group);

        const bubble = document.createElement('div');
        bubble.style.cssText = [
            'width:' + size + 'px', 'height:' + size + 'px', 'border-radius:50%', 'background:#D84040',
            'border:1px solid #fff', 'color:#fff', 'font-family:Montserrat,Arial,sans-serif',
            'font-size:' + fs + 'px', 'font-weight:600', 'display:flex', 'align-items:center',
            'justify-content:center', 'box-shadow:0 1px 4px rgba(0,0,0,.4)', 'line-height:1', 'cursor:pointer'
        ].join(';');
        bubble.textContent = count;
        bubble.title = count + ' imóveis neste local';

        const marker = new window.AdvancedMarkerElement({
            map: map,
            position: centroid,
            content: bubble,
            zIndex: 1000 + count
        });

        marker.addListener('gmp-click', function() {
            if (sameAddress) {
                // Mesmo endereço: mostra os imóveis agrupados em um InfoWindow
                if (infoWindow) { infoWindow.close(); }
                clearClusterArea();

                var itemsHtml = '';
                group.forEach(function(prop) {
                    var imgTag = prop.img
                        ? '<img src="' + prop.img + '" alt="" class="gmaps-grouped-item-img">'
                        : '<div style="width:76px;height:56px;background:#f0f0f0;border-radius:6px;flex-shrink:0;display:flex;align-items:center;justify-content:center;color:#ccc;font-size:20px;">🏠</div>';

                    itemsHtml +=
                        '<a href="' + prop.url + '" target="_blank" class="gmaps-grouped-item">'
                        + imgTag
                        + '<div class="gmaps-grouped-item-info">'
                            + '<div class="gmaps-grouped-item-title">' + prop.titulo + '</div>'
                            + '<div class="gmaps-grouped-item-price">R$ ' + prop.preco + '</div>'
                        + '</div>'
                        + '<span class="gmaps-grouped-item-arrow"><i class="fa fa-chevron-right" aria-hidden="true"></i></span>'
                        + '</a>';
                });

                var categoria = group[0].categoria || 'Imóveis';
                var groupedContent =
                    '<div class="gmaps-info-window gmaps-info-window--grouped" style="flex-direction:column;gap:0;width:' + (IS_MOBILE ? '300px' : '340px') + ';max-width:380px;padding:0;">'
                    + '<div style="display:flex;align-items:center;justify-content:space-between;padding:10px 8px 6px 12px;width:100%;">'
                        + '<div>'
                            + '<div class="title" style="margin-bottom:0;">' + group.length + ' imóveis neste local</div>'
                            + '<div class="category">' + categoria + '</div>'
                        + '</div>'
                        + '<button class="btn-close-custom" onclick="this.closest(\'.gm-style-iw\').parentElement.style.display=\'none\'" '
                        + 'style="background:none;border:none;font-size:24px;color:#999;cursor:pointer;padding:0;line-height:1;">×</button>'
                    + '</div>'
                    + '<div style="width:100%;max-height:280px;padding:0 12px 8px;">'
                        + itemsHtml
                    + '</div>'
                    + '</div>';

                isInfoWindowOpen = true;
                if (IS_MOBILE) {
                        showMapOverlay();
                } else {
                        hideMapOverlay();
                        filterListToClusterIds(group.map(g => g.id));
                }
                infoWindow.setContent(groupedContent);
                infoWindow.open({ anchor: marker, map: map });
            } else {
                // Dá zoom para desagrupar; o evento idle recarrega a lista pelo recorte visível
                if (infoWindow) { infoWindow.close(); isInfoWindowOpen = false; }
                hideMapOverlay();
                clearClusterArea();

                var clusterBounds = new google.maps.LatLngBounds();
                group.forEach(function(m) {
                    clusterBounds.extend({ lat: m.lat, lng: m.lng });
                });
                map.fitBounds(clusterBounds);
            }
        });

        markers.push(marker);
    }

    /** Destaca a área do cluster: círculo fixo em px + pill centralizada */
    function showClusterArea(group, centroid, sourceBubble) {
        clearClusterArea();
        if (infoWindow) { infoWindow.close(); isInfoWindowOpen = false; }
        hideMapOverlay();

        // Esconde a bolinha clicada enquanto a área está aberta
        if (sourceBubble) { sourceBubble.map = null; areaSourceBubble = sourceBubble; }

        var CIRCLE_RADIUS = 75; // raio fixo em px — não muda com zoom

        var ClusterOverlay = function() {
            google.maps.OverlayView.call(this);
        };
        ClusterOverlay.prototype = Object.create(google.maps.OverlayView.prototype);
        ClusterOverlay.prototype.onAdd = function() {
            var div = document.createElement('div');
            div.style.cssText = [
                'position:absolute', 'pointer-events:none',
                'width:' + (CIRCLE_RADIUS * 2) + 'px', 'height:' + (CIRCLE_RADIUS * 2) + 'px'
            ].join(';');

            // Círculo de fundo (tamanho fixo) — sem borda dura, só fill suave
            var circle = document.createElement('div');
            circle.style.cssText = [
                'width:100%', 'height:100%', 'border-radius:50%',
                'background:rgba(255,44,80,0.12)',
                'position:absolute', 'top:0', 'left:0', 'pointer-events:none'
            ].join(';');

            // Pill centralizada (tamanho fixo)
            var pill = document.createElement('div');
            pill.style.cssText = [
                'position:absolute', 'top:50%', 'left:50%',
                'transform:translate(-50%,-50%)',
                'background:#fff', 'color:#ff2c50',
                'font-family:Montserrat,Arial,sans-serif', 'font-weight:600',
                'padding:6px 14px', 'border-radius:16px',
                'box-shadow:0 2px 8px rgba(0,0,0,.3)', 'white-space:nowrap',
                'line-height:1.25', 'text-align:center',
                'pointer-events:auto', 'cursor:default', 'z-index:1'
            ].join(';');
            pill.innerHTML = '<span style="display:block;font-size:13px;">' + group.length + ' imóveis</span>' +
                             '<span style="display:block;font-size:10px;font-weight:600;opacity:.85;">nas proximidades</span>';

            div.appendChild(circle);
            div.appendChild(pill);
            this._div = div;
            this.getPanes().overlayMouseTarget.appendChild(div);
        };
        ClusterOverlay.prototype.draw = function() {
            // Apenas reposiciona — tamanho NUNCA muda
            var pos = this.getProjection().fromLatLngToDivPixel(
                new google.maps.LatLng(centroid.lat, centroid.lng)
            );
            if (pos) {
                this._div.style.left = (pos.x - CIRCLE_RADIUS) + 'px';
                this._div.style.top  = (pos.y - CIRCLE_RADIUS) + 'px';
            }
        };
        ClusterOverlay.prototype.onRemove = function() {
            if (this._div && this._div.parentNode) {
                this._div.parentNode.removeChild(this._div);
                this._div = null;
            }
        };

        areaCircle = new ClusterOverlay();
        areaCircle.setMap(map);

        // Filtra a lista lateral para os imóveis do cluster
        filterListToClusterIds(group.map(g => g.id));
    }

    /** Remove o overlay do cluster, restaura a bolinha e a lista */
    function clearClusterArea(restoreBubble) {
        if (restoreBubble === undefined) restoreBubble = true;
        if (areaCircle) { areaCircle.setMap(null); areaCircle = null; }
        if (areaSourceBubble) {
            if (restoreBubble) { try { areaSourceBubble.map = map; } catch (e) {} }
            areaSourceBubble = null;
        }
        restoreFullList();
    }

    /** Mostra só os cards dos imóveis do cluster, com um cabeçalho */
    function filterListToClusterIds(ids) {
        activeClusterIds = ids.map(String);
        applyClusterListFilter();
    }

    function applyClusterListFilter() {
        const $results = $('.list-imoveis-results');
        if (!$results.length || !activeClusterIds) return;

        $results.find('.cluster-filter-header').remove();

        const loadedIds = new Set();
        $results.find('.card-container').each(function() {
            const cardId = String($(this).find('.card-imovel').attr('data-imovel-id') || '');
            loadedIds.add(cardId);
            $(this).toggle(activeClusterIds.indexOf(cardId) !== -1);
        });

        $results.prepend(
            '<div class="cluster-filter-header column is-12">' +
                '<strong class="cluster-filter-title">' + activeClusterIds.length + ' imóveis nas proximidades</strong>' +
                '<button type="button" class="btn is-primary cluster-filter-clear" data-text="Ver todos" title="Ver todos"><span>Ver todos</span></button>' +
            '</div>'
        );

        const hasUnloadedItems = activeClusterIds.some(id => !loadedIds.has(id));
        if (hasUnloadedItems && hasNextPage && !isLoadingProperties) {
            loadNextPropertiesPage();
        }
    }

    /** Restaura a lista completa (remove cabeçalho e reexibe todos os cards) */
    function restoreFullList() {
        const $results = $('.list-imoveis-results');
        if (!$results.length) return;
        activeClusterIds = null;
        $results.find('.cluster-filter-header').remove();
        $results.find('.card-container').show();
    }


    /**
     * Update title and property count
     */
    function updateTitleAndCount(titleLocation, priceRange) {
        $('#title-page').html(titleLocation);
        if (priceRange) {
            $('#price-range').html(priceRange);
        }
    }


    function updateLoadMoreState(paginationData) {
        if (paginationData) {
            currentPage = Number(paginationData.current_page) || 1;
            hasNextPage = Boolean(paginationData.has_next_page);
        } else {
            hasNextPage = false;
        }
        // Listener is set once in document.ready to avoid duplicates
    }

    function checkLoadMoreOnScroll() {
        if (loadMoreCheckScheduled) return;

        loadMoreCheckScheduled = true;
        window.requestAnimationFrame(function() {
            loadMoreCheckScheduled = false;

            if (!hasNextPage || isLoadingProperties || !currentRequestParams) return;

            if (window.matchMedia('(max-width: 768px)').matches) {
                const listContainer = document.querySelector('.container-map-list');
                const results = document.querySelector('.list-imoveis-results');
                if (!listContainer || !listContainer.classList.contains('show-list') || !results) return;

                if (results.getBoundingClientRect().bottom <= window.innerHeight + 250) {
                    loadNextPropertiesPage();
                }
                return;
            }

            const listScroller = document.querySelector('.list-imoveis');
            if (listScroller && listScroller.scrollHeight - listScroller.scrollTop - listScroller.clientHeight <= 250) {
                loadNextPropertiesPage();
            }
        });
    }

    function loadNextPropertiesPage() {
        if (!hasNextPage || isLoadingProperties || !currentRequestParams) return;

        let loadMoreFailed = false;
        const nextPage = currentPage + 1;
        const params = new URLSearchParams(currentRequestParams.toString());
        params.set('page', nextPage);
        params.set('include_markers', '0');

        isLoadingProperties = true;
        $('.load-more-status').remove();
        $('.list-imoveis-results').append(
            '<div class="column is-12 load-more-status"><p class="has-text-centered mt10" role="status">Carregando mais imóveis...</p></div>'
        );

        fetch(`${SERVICES}get-imoveis-map.php?${params}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Falha ao carregar mais imóveis.');
                }
                return response.json();
            })
            .then(data => {
                if (data.status === 1) {
                    $('.load-more-status').remove();
                    $('.list-imoveis-results').append(data.html);
                    updateLoadMoreState(data.paginationData);
                    activeGalleryThumbs();
                    applyClusterListFilter();
                } else {
                    hasNextPage = false;
                    updateLoadMoreState(data.paginationData);
                }
            })
            .catch(error => {
                loadMoreFailed = true;
                console.error(error);
                $('.load-more-status p').text('Não foi possível carregar mais imóveis. Role a página para tentar novamente.');
            })
            .finally(function() {
                isLoadingProperties = false;
                if (!loadMoreFailed) {
                    $('.load-more-status').remove();
                }
                if (activeClusterIds && !loadMoreFailed) {
                    applyClusterListFilter();
                }
            });
    }


    /**
     * Show loading state with skeleton cards
     */
    function showLoadingState() {
        const $listImoveisResults = $('.list-imoveis-results');
        
        try {
            // GET SKELETON TEMPLATE
            const $skeletonCard = $('.card-imovel-skeleton').first();

            // NEED ADD CLASS 'COLUMN IS-6' FOR MAINTAIN GRID
            $skeletonCard.addClass('column is-6-widescreen is-6-desktop is-12-tablet is-12-mobile');
            
            if ($skeletonCard.length > 0) {
                // CLONE SKELETON
                const skeletonHtml = $skeletonCard.prop('outerHTML');
                const loadingHtml  = skeletonHtml.repeat(Math.min(countResultsImoveis || 12, 12));
                
                // REPLACE CONTENT WITH SKELETONS
                $listImoveisResults.html(loadingHtml);
            }
        } catch (error) {
            $listImoveisResults.addClass('is-loading');
        }
        
        // Add skeleton class to title and price range
        $('#title-page').addClass('skeleton');
        $('#price-range').addClass('skeleton');
    }


    /**
     * Hide loading state and remove skeleton
     */
    function hideLoadingState() {
        const $listImoveisResults = $('.list-imoveis-results');
        $listImoveisResults.removeClass('is-loading');
        
        // Remove skeleton class after content is loaded
        $('#title-page').removeClass('skeleton');
        $('#price-range').removeClass('skeleton');
    }


    /**
     * Show error message
     */
    function showErrorMessage() {
        $('.list-imoveis-results').html(`
            <div class="column is-12">
                <p class="has-text-centered color-danger">
                    Erro ao carregar imóveis. Tente novamente.
                </p>
            </div>
        `);
    }


    /**
    * Show map error message
    */
    function showMapErrorMessage() {
        $('.map-imoveis').html(`
            <div style="display: flex; align-items: center; justify-content: center; height: 100%; padding: 40px; text-align: center;">
                <div>
                    <i class="fa fa-map-marker" style="font-size: 48px; color: #999; margin-bottom: 20px;"></i>
                    <p style="font-size: 18px; color: #666;">Erro ao carregar o mapa.</p>
                    <p style="font-size: 14px; color: #999; margin-top: 10px;">
                        Por favor, recarregue a página.
                    </p>
                </div>
            </div>
        `);
    }


    /**
    * Toggle filters modal (open/close)
    */
    function toggleFiltersModal() {
        const $modal = $('#modal-filters');
        if ($modal.hasClass('is-active')) {
            closeFiltersModal();
        } else {
            openFiltersModal();
        }
    }


    /**
     * Open filters modal
     */
    function openFiltersModal() {
        const $modal = $('#modal-filters');
        $modal.addClass('is-active');
    }


    /**
     * Close filters modal
     */
    function closeFiltersModal() {
        const $modal = $('#modal-filters');
        $modal.removeClass('is-active');
        // setTimeout(() => {
        //     $modal.css('display', 'none');
        // }, 300); // Wait for animation
    }


    /**
     * Clear all filters and reset button
     */
    function clearAllFilters() {
        const $form = $('#modal-filters form');
        
        // Clear all text inputs, exceto tipo_diferencial (deve manter seu valor padrão)
        $form.find('input[type="text"]').each(function() {
            if ($(this).attr('name') === 'tipo_diferencial') {
                $(this).val('Diferenciais');
            } else {
                $(this).val('');
            }
        });
        $form.find('input[type="hidden"]').val('');
        $form.find('input[type="checkbox"]').prop('checked', false).closest('.item').removeClass('is-active');
        
        // Clear filter tags
        $('#modal-filters .list-categoria').html('').removeClass('is-active');
        $('#modal-filters .list-diferenciais').html('').removeClass('is-active');
        
        // Clear internal filter object
        currentFilters = {};

        // Limpar texto de faixa de preço
        $('#price-range').html('');
        
        // Reset button
        updateFilterButtonCount();
        
        closeFiltersModal();
        reloadWithCurrentBounds();
    }


    /**
     * Apply filters from modal
     */
    function applyFilters() {
        hideMapOverlay(); // Hide overlay when filters change

        // Check if location changed and move map if needed
        handleLocationChange();

        // Collect filter values from form
        const $form = $('#modal-filters form');
        currentFilters = {};

        // First, collect all input values (non-checkbox)
        $form.find('input[type="text"], input[type="hidden"], input[type="number"]').each(function() {
            const $input = $(this);
            const name   = $input.attr('name');
            let value    = $input.val();

            if (name === 'tipo_imovel_input' || name === 'tipo_diferencial') {
                return;
            }
            
            if (name && value) {
                // Clean currency fields (remove R$, dots, spaces)
                if ($input.hasClass('currency')) {
                    value = value.replace(/[^0-9]/g, ''); // Keep only numbers
                }
                
                if (value) { // Check again after cleaning
                    currentFilters[name] = value;
                }
            }
        });

        // Then, collect checkbox values (can be multiple with same name)
        const checkboxGroups = {};
        $form.find('input[type="checkbox"]:checked').each(function() {
            const $checkbox = $(this);
            let name        = $checkbox.attr('name');
            const value     = $checkbox.val();

            if (name) {
                name = name.replace(/\[\]$/, '');
            }
            
            if (name && value) {
                // If this is the first checkbox with this name, create the array
                if (!checkboxGroups[name]) {
                    checkboxGroups[name] = [];
                }
                // Add value to the array
                checkboxGroups[name].push(value);
            }
        });

        // Add checkbox groups to currentFilters
        Object.keys(checkboxGroups).forEach(name => {
            currentFilters[name] = checkboxGroups[name].join('-'); // Join as dash-separated string for API
        });

        closeFiltersModal();
        
        // Update filter button with count
        updateFilterButtonCount();
        
        // Force reload with current bounds (don't use handleMapBoundsChange as it checks for bounds changes)
        reloadWithCurrentBounds();
    }


    /**
     * Update filter button text with number of active filters
     */
    function updateFilterButtonCount() {
        // Count active filters (excluding empty values and internal fields)
        const filterCount = Object.keys(currentFilters).filter(key => {
            const value = currentFilters[key];
            return value && value !== '' && key !== 'page' && !IGNORED_FILTER_FIELDS.includes(key);
        }).length;

        // Botão mobile: texto e ícone ficam fixos, apenas o badge .btn-open-filters__count muda
        const $mobileBtn   = $('.btn-open-filters.is-hidden-tablet');
        const $mobileCount = $mobileBtn.find('.btn-open-filters__count');

        if ($mobileCount.length) {
            if (filterCount > 0) {
                $mobileCount.text(filterCount > 99 ? '99+' : String(filterCount)).removeClass('is-hidden');
            } else {
                $mobileCount.addClass('is-hidden').text('');
            }
        }

        // Botão desktop: mantém o comportamento original (texto "Filtros (n)")
        const $desktopBtn = $('.btn-open-filters.is-hidden-mobile');

        if (filterCount > 0) {
            const newText = `Filtros (${filterCount})`;
            $desktopBtn.html('<span>' + newText + '</span>');
            if ($desktopBtn.attr('data-text')) {
                $desktopBtn.attr('data-text', newText);
            }
        } else {
            $desktopBtn.html('<span>Filtros</span>');
            if ($desktopBtn.attr('data-text')) {
                $desktopBtn.attr('data-text', 'Filtros');
            }
        }
    }


    /**
     * Force reload properties with current map bounds and filters
     */
    function reloadWithCurrentBounds() {
        if (!map || !map.getBounds) {
            return;
        }

        const bounds = map.getBounds();
        if (bounds) {
            const ne = bounds.getNorthEast();
            const sw = bounds.getSouthWest();
            
            // Force reload by updating lastBounds and calling load
            lastBounds = {
                n: ne.lat(),
                s: sw.lat(),
                e: ne.lng(),
                w: sw.lng()
            };
            
            loadPropertiesByBounds(lastBounds.n, lastBounds.s, lastBounds.e, lastBounds.w);
        }
    }


    /**
     * Initialize gallery thumbs with Swiper for newly loaded cards
     */
    function activeGalleryThumbs() {
        try {
            var swiper = new Swiper(".slide-thumbs", {
                slidesPerView: 1,
                spaceBetween: 0,
                speed: 500,
                navigation: {
                    nextEl: ".card-imovel .inner-next",
                    prevEl: ".card-imovel .inner-prev",
                },
                nested: true
            });
        } catch (error) {
            // Silently handle Swiper initialization error
        }
    }


    /**
     * Favoritar imóvel pelo InfoWindow do mapa
     * Reutiliza o handler global .bt-favorite do main.js
     * O main.js já escuta $(document).on('click', '.bt-favorite', ...) 
     * então o clique no botão do InfoWindow é tratado automaticamente.
     */


    // Export functions for global access
    window.BusqueMapaApp = {
        applyFilters: applyFilters,
        toggleFiltersModal: toggleFiltersModal,
        closeFiltersModal: closeFiltersModal,
        clearAllFilters: clearAllFilters
    };

})(jQuery);
