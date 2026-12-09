/**
 * page-imovel-maps.js
 * Google Maps integration for similar properties in region
 * Lazy-loaded via Intersection Observer when section becomes visible
 */

var imovelEnderecoMapState = {
	map: null,
	marker: null
};

var imovelGalleryMapState = {
	map: null,
	marker: null
};

function getImovelLocationData() {
	if (typeof window.imovelLocationData === 'undefined' || !window.imovelLocationData) {
		return null;
	}

	if (!window.imovelLocationData.lat || !window.imovelLocationData.lng) {
		return null;
	}

	return window.imovelLocationData;
}

function createPinElement() {
	var pin 	= document.createElement('img');
	pin.src 	= ICON_PIN;
	pin.width 	= 37;
	pin.height 	= 46;
	pin.style.cursor = 'pointer';
	return pin;
}

function waitForGoogleMapsReady(timeoutMs) {
	timeoutMs = timeoutMs || 10000;

	return new Promise(function(resolve) {
		var startedAt = Date.now();

		(function check() {
			if (typeof google !== 'undefined' && google.maps && typeof google.maps.Map === 'function') {
				resolve(true);
				return;
			}

			if ((Date.now() - startedAt) >= timeoutMs) {
				resolve(false);
				return;
			}

			setTimeout(check, 100);
		})();
	});
}

async function getAdvancedMarkerElementConstructor() {
	if (typeof google === 'undefined' || !google.maps) {
		return null;
	}

	if (typeof google.maps.importLibrary === 'function') {
		var markerLib = await google.maps.importLibrary('marker');
		return markerLib.AdvancedMarkerElement || (google.maps.marker && google.maps.marker.AdvancedMarkerElement) || null;
	}

	if (google.maps.marker && google.maps.marker.AdvancedMarkerElement) {
		return google.maps.marker.AdvancedMarkerElement;
	}

	return null;
}

async function ensurePropertyMap(mapState, containerId, zoomLevel) {
	if (typeof google === 'undefined' || !google.maps) {
		return null;
	}

	var googleReady = await waitForGoogleMapsReady(10000);
	if (!googleReady) {
		console.warn('Google Maps API not ready');
		return null;
	}

	var locationData = getImovelLocationData();
	if (!locationData) {
		return null;
	}

	var container = document.getElementById(containerId);
	if (!container) {
		return null;
	}

	var center = {
		lat: Number(locationData.lat),
		lng: Number(locationData.lng)
	};

	if (!mapState.map) {
		var AdvancedMarkerElement = await getAdvancedMarkerElementConstructor();
		var MapConstructor = google.maps.Map;

		if (typeof MapConstructor !== 'function') {
			console.warn('Google Maps Map constructor not available');
			return null;
		}

		mapState.map = new MapConstructor(container, {
			zoom: zoomLevel || 15,
			center: center,
			mapId: typeof GOOGLE_MAP_ID !== 'undefined' ? GOOGLE_MAP_ID : undefined,
			mapTypeControl: false,
			streetViewControl: false,
			fullscreenControl: true,
			gestureHandling: 'greedy' // Permite arrastar o mapa com um dedo no mobile
		});

		if (AdvancedMarkerElement) {
			mapState.marker = new AdvancedMarkerElement({
				map: mapState.map,
				position: center,
				content: createPinElement(),
				title: locationData.address || 'Imóvel'
			});
		} else {
			mapState.marker = new google.maps.Marker({
				map: mapState.map,
				position: center,
				icon: {
					url: ICON_PIN,
					scaledSize: new google.maps.Size(37, 46)
				},
				title: locationData.address || 'Imóvel'
			});
		}
	} else {
		google.maps.event.trigger(mapState.map, 'resize');
		mapState.map.setCenter(center);
	}

	return mapState.map;
}

function resizeImovelEnderecoMap() {
	if (imovelEnderecoMapState.map && typeof google !== 'undefined' && google.maps) {
		google.maps.event.trigger(imovelEnderecoMapState.map, 'resize');
	}
}

function resizeImovelGalleryMap() {
	if (imovelGalleryMapState.map && typeof google !== 'undefined' && google.maps) {
		google.maps.event.trigger(imovelGalleryMapState.map, 'resize');
	}
}

async function initMapEnderecoImovel() {
	return ensurePropertyMap(imovelEnderecoMapState, 'map-endereco-imovel', 15);
}

async function initMapImovelGallery() {
	return ensurePropertyMap(imovelGalleryMapState, 'map-galeria-imovel', 15);
}

/**
 * Initialize Google Maps with similar imóveis markers
 * Using AdvancedMarkerElement (new API) with custom icon images
 */
async function initMapSimilaresRegiao() {
	if (typeof google === 'undefined' || !google.maps) {
		console.warn('Google Maps API not loaded');
		return;
	}

	// Check if data exists
	if (typeof window.imovelsSimilaresProxMapData === 'undefined') {
		console.warn('Map data not found');
		return;
	}

	var refProperty = window.imovelsSimilaresProxMapData.refProperty;
	var similarProperties = window.imovelsSimilaresProxMapData.similarProperties;
	var categoria = window.imovelsSimilaresProxMapData.categoria;

	// Import AdvancedMarkerElement
	if (typeof google.maps.importLibrary !== 'function') {
		console.warn('google.maps.importLibrary not available yet, waiting...');
		var ready = await waitForGoogleMapsReady(10000);
		if (!ready || typeof google.maps.importLibrary !== 'function') {
			console.error('Google Maps importLibrary not available');
			return;
		}
	}
	var marker_lib = await google.maps.importLibrary("marker");
	var AdvancedMarkerElement = marker_lib.AdvancedMarkerElement;

	// Create map centered on reference property
	var map = new google.maps.Map(document.getElementById('map-similares'), {
		zoom: 13,
		center: refProperty,
		mapId:  GOOGLE_MAP_ID,
		mapTypeControl: false,
		streetViewControl: false,
		fullscreenControl: true,
		gestureHandling: 'greedy' // Permite arrastar o mapa com um dedo no mobile
	});

	// Create single reusable InfoWindow instance
	var currentInfoWindow = null;

	// Create custom marker icon for reference property (red/primary color)
	var refIcon = document.createElement('img');
	refIcon.src    = ASSETS + 'img/icons/pin-alt.png';
	refIcon.width  = 16;
	refIcon.height = 23;
	refIcon.style.cursor = 'pointer';

	// Add reference property marker (larger and different color)
	var refMarker = new AdvancedMarkerElement({
		map: map,
		position: refProperty,
		content: refIcon,
		title: 'Imóvel de referência',
		zIndex: 1000
	});

	// Add similar properties markers
	var bounds = new google.maps.LatLngBounds();
	bounds.extend(refProperty);

	// Agrupa imóveis por coordenada (mesmo endereço = mesmo local no mapa)
	var groupedByCoords = {};
	similarProperties.forEach(function(property) {
		if (!property.lat || !property.lng) return;
		var key = Number(property.lat).toFixed(6) + ',' + Number(property.lng).toFixed(6);
		if (!groupedByCoords[key]) {
			groupedByCoords[key] = [];
		}
		groupedByCoords[key].push(property);
	});

	// Cria um marker para cada grupo de coordenadas
	Object.values(groupedByCoords).forEach(function(group) {
		var firstProp  = group[0];
		var position   = { lat: Number(firstProp.lat), lng: Number(firstProp.lng) };
		var isMultiple = group.length > 1;

		// Cria o ícone do marker
		var similarIcon = document.createElement('div');
		similarIcon.style.position = 'relative';
		similarIcon.style.cursor  = 'pointer';

		var iconImg = document.createElement('img');
		iconImg.src    = ICON_PIN;
		iconImg.width  = isMultiple ? 33 : 30;
		iconImg.height = isMultiple ? 40 : 37;
		similarIcon.appendChild(iconImg);

		// Badge com contador para grupos com múltiplos imóveis
		if (isMultiple) {
			var badge = document.createElement('span');
			badge.textContent = group.length;
			badge.style.cssText = 'position:absolute;top:-4px;right:-8px;background:#fff;color:#ff2c50;'
				+ 'font-size:11px;font-weight:700;min-width:11px;height:18px;line-height:18px;'
				+ 'text-align:center;border-radius:9px;padding:0 4px;box-shadow:0 2px 6px rgba(0,0,0,0.4);';
			similarIcon.appendChild(badge);
		}

		var marker = new AdvancedMarkerElement({
			map: map,
			position: position,
			content: similarIcon,
			title: isMultiple ? (group.length + ' imóveis') : firstProp.title,
			zIndex: isMultiple ? 500 : 100
		});

		marker.addListener('gmp-click', function() {
			if (currentInfoWindow) {
				currentInfoWindow.close();
			}

			var contentHtml = '';

			if (isMultiple) {
				// InfoWindow agrupado: lista de cards com scroll
				var itemsHtml = '';
				group.forEach(function(prop) {
					var imgTag = prop.img
						? '<img src="' + prop.img + '" alt="" class="gmaps-grouped-item-img">'
						: '<div style="width:76px;height:56px;background:#f0f0f0;border-radius:6px;flex-shrink:0;display:flex;align-items:center;justify-content:center;color:#ccc;font-size:20px;">🏠</div>';

					itemsHtml +=
						'<a href="' + prop.url + '" target="_blank" class="gmaps-grouped-item">'
						+ imgTag
						+ '<div class="gmaps-grouped-item-info">'
							+ '<div class="gmaps-grouped-item-title">' + prop.title + '</div>'
							+ '<div class="gmaps-grouped-item-price">' + prop.preco + '</div>'
						+ '</div>'
						+ '<span class="gmaps-grouped-item-arrow"><i class="fa fa-chevron-right" aria-hidden="true"></i></span>'
						+ '</a>';
				});

				contentHtml =
					'<div class="gmaps-info-window gmaps-info-window--grouped" style="flex-direction:column;gap:0;width:' + (IS_MOBILE ? '300px' : '340px') + ';max-width:380px;padding:0;">'
					+ '<div style="display:flex;align-items:center;justify-content:space-between; padding:10px 5px 6px 12px; width:100%;">'
						+ '<div>'
							+ '<div class="title" style="margin-bottom:0;">' + group.length + ' imóveis neste local</div>'
							+ '<div class="category">' + categoria + ' à venda</div>'
						+ '</div>'
						+ '<button class="btn-close-custom" onclick="this.closest(\'.gm-style-iw\').parentElement.style.display=\'none\'" '
						+ 'style="background:none;border:none;font-size:24px;color:#999;cursor:pointer;padding:0;line-height:1;">×</button>'
					+ '</div>'
					+ '<div style="width:100%;max-height:280px;padding:0 12px 8px;">'
						+ itemsHtml
					+ '</div>'
					+ '</div>';
			} else {
				// InfoWindow individual (comportamento original)
				var property = firstProp;
				var imgHtml = property.img ? '<img src="' + property.img + '" alt="" class="image" style="width:100%; height:auto; border-radius:4px;">' : '';

				contentHtml =
					'<div class="gmaps-info-window">' +
						'<div class="btn-group">' +
							'<button class="btn-close-custom" onclick="this.closest(\'.gm-style-iw\').parentElement.style.display=\'none\'">×</button>' +
						'</div>' +
						imgHtml +
						'<div class="info">' +
							'<div class="title">A partir de <span>' + property.preco + '</span></div>' +
							'<div class="category">' + categoria + ' à venda</div>' +
							'<div class="address">' + property.title + '</div>' +
							'<a href="' + property.url + '" target="_blank" class="link-imovel">Ver imóvel</a>' +
						'</div>' +
					'</div>';
			}

			currentInfoWindow = new google.maps.InfoWindow({
				content: contentHtml
			});

			currentInfoWindow.open({
				anchor: marker,
				map: map
			});
		});

		bounds.extend(position);
	});

	// Adjust map to show all markers
	if (similarProperties.length > 0) {
		map.fitBounds(bounds);
		// Ensure maximum zoom level
		google.maps.event.addListenerOnce(map, 'bounds_changed', function() {
			if (map.getZoom() > 14) {
				map.setZoom(14);
			}
		});
	}
}


// Initialize Intersection Observer for similares regiao section
(function() {
	var sectionSimilaresRegiao = document.querySelector('.section-similares-regiao');
	if (sectionSimilaresRegiao) {
		var mapInitialized = false;
		
		var observer = new IntersectionObserver(function(entries) {
			entries.forEach(function(entry) {
				if (entry.isIntersecting && !mapInitialized) {
					mapInitialized = true;
					
					// Check if Google Maps API is fully loaded (including importLibrary)
					if (typeof google !== 'undefined' && google.maps && typeof google.maps.importLibrary === 'function') {
						initMapSimilaresRegiao();
						observer.unobserve(entry.target);
					} else {
						// Wait for Google Maps API to fully load
						var checkGoogle = setInterval(function() {
							if (typeof google !== 'undefined' && google.maps && typeof google.maps.importLibrary === 'function') {
								clearInterval(checkGoogle);
								initMapSimilaresRegiao();
								observer.unobserve(entry.target);
							}
						}, 100);
						
						// Timeout after 10 seconds
						setTimeout(function() {
							clearInterval(checkGoogle);
							if (!mapInitialized) {
								console.error('Google Maps API failed to load');
							}
						}, 10000);
					}
				}
			});
		}, { 
			threshold: 0.1,
			rootMargin: '100px'
		});
		
		observer.observe(sectionSimilaresRegiao);
	}
})();


// Toggle between map and table view
(function() {
	var btnShowMap 	 	= document.getElementById('btn-show-map-similares');
	var btnShowTable 	= document.getElementById('btn-show-table-similares');
	var mapContainer 	= document.querySelector('.map-similares-regiao');
	var tableContainer  = document.querySelector('.table-similares-regiao');

	if (btnShowMap && btnShowTable && mapContainer && tableContainer) {
		btnShowMap.addEventListener('click', function(e) {
			e.preventDefault();
			mapContainer.style.display = 'block';
			tableContainer.style.display = 'none';
			btnShowMap.classList.add('is-active');
			btnShowTable.classList.remove('is-active');
			// Trigger map resize to ensure proper rendering
			if (typeof google !== 'undefined' && google.maps) {
				google.maps.event.trigger(document.getElementById('map-similares'), 'resize');
			}
		});

		btnShowTable.addEventListener('click', function(e) {
			e.preventDefault();
			mapContainer.style.display = 'none';
			tableContainer.style.display = 'block';
			btnShowTable.classList.add('is-active');
			btnShowMap.classList.remove('is-active');
			// Inicializar Swiper após revelar o container (display:none = offsetWidth=0 antes disso)
			if (typeof initSwiperTable === 'function') {
				setTimeout(function() { initSwiperTable(); }, 50);
			}
		});
	}
})();


(function() {
	var mainMapContainer = document.getElementById('map-endereco-imovel');
	if (!mainMapContainer) {
		return;
	}

	var mapInitialized = false;

	function initWhenReady() {
		if (mapInitialized) {
			return;
		}

		if (typeof google !== 'undefined' && google.maps) {
			mapInitialized = true;
			initMapEnderecoImovel();
			return;
		}

		var checkGoogle = setInterval(function() {
			if (typeof google !== 'undefined' && google.maps) {
				clearInterval(checkGoogle);
				mapInitialized = true;
				initMapEnderecoImovel();
			}
		}, 100);

		setTimeout(function() {
			clearInterval(checkGoogle);
		}, 10000);
	}

	if (document.readyState === 'complete' || document.readyState === 'interactive') {
		initWhenReady();
	} else {
		document.addEventListener('DOMContentLoaded', initWhenReady, { once: true });
	}
})();
