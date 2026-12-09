/**
 * page-imovel-proximidades.js
 * Google Maps integration for nearby places (Restaurantes, Supermercados, Escolas)
 * Lazy-loaded via Intersection Observer when proximidades section becomes visible
 */

var proximidadesMapInstance 		= null;
var proximidadesAdvancedMarkerClass = null; // AdvancedMarkerElement (carregada 1x)
var proximidadesPlaceMarkers 		= [];   	// [{ place, marker }] criados 1x por busca e reutilizados
var proximidadesClusterMarkers 		= []; 	// markers de cluster (recriados a cada recálculo)
var proximidadesSpiders 			= [];        	// Leques (spiders) abertos: [{ markers, clusterMarker }, ...]
var proximidadesCurrentInfoWindow 	= null; // InfoWindow ÚNICO e compartilhado
var proximidadesCurrentPoiType 		= 'restaurant';
var proximidadesCachedPlaces 		= [];    	// Cache dos lugares da busca atual
var proximidadesIdleListener 		= null;  	// Recalcula o clustering quando o mapa estabiliza
var proximidadesLastZoom 			= null;      	// Último zoom renderizado (evita recalcular ao só arrastar)
var proximidadesRequestId 			= 0;        	// Contador para ignorar requisições velhas
var proximidadesQuantityPlaces 		= 50;    // Quantidade de lugares da busca atual (para mostrar "X lugares encontrados")
var proximidadesRadiusMeters 		= 8000; 	// Distância em metros para buscar
// Estilos do mapa são controlados via Google Cloud Console (mapId),
// pois mapId + styles inline são incompatíveis.

function closeProximidadesModal() {
	if (typeof closeImovelModal === 'function') {
		closeImovelModal($('.modal-fullscreen.proximidades'));
	}
	clearProximidadesMarkers();

	if (proximidadesCurrentInfoWindow) {
		proximidadesCurrentInfoWindow.close();
	}

}

function getProximidadesMarkerIcon(type) {
	var iconMap = {
		restaurant: 'poi-restaurant.svg',
		supermarket: 'poi-supermarket.svg',
		primary_school: 'poi-school.svg',
		school: 'poi-school.svg',
		pharmacy: 'poi-pharmacy.svg',
		hospital: 'poi-hospital.svg',
		gym: 'poi-gym.svg',
		park: 'poi-park.svg',
		bus_stop: 'poi-bus.svg'
	};

	return ASSETS + 'img/icons/' + (iconMap[type] || iconMap.restaurant);
}

function escapeProximidadesHtml(value) {
	var div = document.createElement('div');
	div.textContent = value === null || typeof value === 'undefined' ? '' : String(value);
	return div.innerHTML;
}

function closeProximidadesInfoWindow() {
	if (proximidadesCurrentInfoWindow) {
		proximidadesCurrentInfoWindow.close();
	}
}

function getNearbyPlacesFromServer(type, limit, radius) {
	var $section = $('#proximidades');
	var latitude  = $section.data('lat');
	var longitude = $section.data('lng');
	var address   = $section.data('address');

	var params = new URLSearchParams({
		lat: latitude,
		lng: longitude,
		type: type,
		address: address,
		limit: limit || 3,
		radius: radius || 1500
	});

	return fetch(SERVICES + 'get-nearby-places.php?' + params)
		.then(function(response) {
			if (!response.ok) throw new Error('HTTP error! status: ' + response.status);
			return response.json();
		})
		.then(function(data) {
			if (!data.success || !data.places) {
				return [];
			}

			return data.places;
		});
}

/**
 * Initialize Proximidades Map with Places API
 * @param {string} initialPOIType - Initial POI type to load (default: 'restaurant')
 */
async function initMapProximidades(initialPOIType) {
	if (!initialPOIType) initialPOIType = 'restaurant';
	proximidadesCurrentPoiType = initialPOIType;

	// If map already exists, just search for the POI type
	if (proximidadesMapInstance) {
		console.log('Map already initialized, loading POI type:', initialPOIType);
		searchNearbyPlaces(initialPOIType);
		return proximidadesMapInstance;
	}

	if (typeof google === 'undefined' || !google.maps) {
		console.warn('Google Maps API not loaded');
		return;
	}

	// Get property location data
	if (typeof window.imovelLocationData === 'undefined') {
		console.warn('Property location data not found');
		return;
	}

	var { lat, lng, address } = window.imovelLocationData;

	// Importa AdvancedMarkerElement (google.maps.Marker está deprecated)
	if (!proximidadesAdvancedMarkerClass && typeof google.maps.importLibrary === 'function') {
		try {
			var markerLib = await google.maps.importLibrary('marker');
			proximidadesAdvancedMarkerClass = markerLib.AdvancedMarkerElement || (google.maps.marker && google.maps.marker.AdvancedMarkerElement) || null;
		} catch (e) {
			console.warn('Falha ao importar AdvancedMarkerElement, usando fallback:', e);
			proximidadesAdvancedMarkerClass = null;
		}
	}

	// Create map centered on property
	proximidadesMapInstance = new google.maps.Map(document.getElementById('map-proximidades'), {
		zoom: 18,
		center: { lat: lat, lng: lng },
		mapId: typeof GOOGLE_MAP_ID !== 'undefined' ? GOOGLE_MAP_ID : undefined,
		mapTypeControl: false,
		streetViewControl: false,
		fullscreenControl: true,
		clickableIcons: false,
		gestureHandling: 'greedy' // Permite arrastar o mapa mesmo em dispositivos móveis (sem precisar de dois dedos)
	});

	google.maps.event.addListener(proximidadesMapInstance, 'click', closeProximidadesInfoWindow);

	// Recalcula o clustering quando o mapa estabiliza (idle dispara 1x após a
	// animação, ao contrário de zoom_changed que dispara a cada quadro).
	// Só recalcula quando o ZOOM muda — arrastar o mapa não altera os grupos.
	if (proximidadesIdleListener) {
		google.maps.event.removeListener(proximidadesIdleListener);
	}
	proximidadesIdleListener = google.maps.event.addListener(proximidadesMapInstance, 'idle', function() {
		if (proximidadesPlaceMarkers.length === 0) return;
		var z = proximidadesMapInstance.getZoom();
		if (z === proximidadesLastZoom) return;
		var zoomingIn = (proximidadesLastZoom !== null) && (z > proximidadesLastZoom);
		proximidadesLastZoom = z;
		reclusterProximidades(zoomingIn);
	});

	// Add property reference marker
	var refIcon = document.createElement('img');
	refIcon.src    = ICON_PIN;
	refIcon.width  = 37;
	refIcon.height = 46;
	refIcon.style.cursor = 'pointer';

	if (proximidadesAdvancedMarkerClass) {
		new proximidadesAdvancedMarkerClass({
			map: proximidadesMapInstance,
			position: { lat: lat, lng: lng },
			content: refIcon,
			title: 'Imóvel'
		});
	} else {
		new google.maps.Marker({
			map: proximidadesMapInstance,
			position: { lat: lat, lng: lng },
			icon: {
				url: ICON_PIN,
				scaledSize: new google.maps.Size(37, 46)
			},
			title: 'Imóvel'
		});
	}

	// Load initial POI type
	searchNearbyPlaces(initialPOIType);

	return proximidadesMapInstance;
}


/**
 * Distância entre dois pontos em metros (fórmula de Haversine)
 */
function haversineDistanceMeters(lat1, lng1, lat2, lng2) {
	var R = 6371000;
	var dLat = (lat2 - lat1) * Math.PI / 180;
	var dLng = (lng2 - lng1) * Math.PI / 180;
	var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
		Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
		Math.sin(dLng / 2) * Math.sin(dLng / 2);
	var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
	return R * c;
}

/**
 * Agrupa lugares por proximidade.
 * Retorna array de grupos (cada grupo é um array de places).
 */
function groupPlacesByProximity(places, thresholdMeters) {
	var clusters = [];
	var visited = new Array(places.length).fill(false);

	for (var i = 0; i < places.length; i++) {
		if (visited[i]) continue;
		var p = places[i];
		if (!p.geometry || !p.geometry.location) {
			visited[i] = true;
			continue;
		}

		var group = [p];
		visited[i] = true;

		// Expande o grupo: adiciona vizinhos dos vizinhos
		var changed = true;
		while (changed) {
			changed = false;
			for (var j = 0; j < places.length; j++) {
				if (visited[j]) continue;
				var q = places[j];
				if (!q.geometry || !q.geometry.location) {
					visited[j] = true;
					continue;
				}
				// Verifica se q está próximo de ALGUM membro do grupo
				for (var k = 0; k < group.length; k++) {
					var d = haversineDistanceMeters(
						group[k].geometry.location.lat,
						group[k].geometry.location.lng,
						q.geometry.location.lat,
						q.geometry.location.lng
					);
					if (d <= thresholdMeters) {
						group.push(q);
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


/**
 * Mostra/esconde um marker independente do tipo (AdvancedMarkerElement usa a
 * propriedade .map; o Marker legado usa setMap()).
 */
function setProximidadesMarkerMap(marker, map) {
	if (typeof marker.setMap === 'function') {
		marker.setMap(map);
	} else {
		marker.map = map;
	}
}

/**
 * Retorna o InfoWindow único (criado sob demanda).
 */
function getProximidadesInfoWindow() {
	if (!proximidadesCurrentInfoWindow) {
		proximidadesCurrentInfoWindow = new google.maps.InfoWindow();
	}
	return proximidadesCurrentInfoWindow;
}

/**
 * Abre o InfoWindow num lugar. Fecha o anterior antes — garante 1 aberto por vez.
 */
function openProximidadesPlaceInfo(place, anchor) {
	var iw = getProximidadesInfoWindow();
	iw.close();

	var nm   = escapeProximidadesHtml(place.name ? place.name.substring(0, 100) : 'Local');
	var dist = place.distance && place.distance.text ? '<div class="distance">' + place.distance.text + '</div>' : '';
	var addr = place.vicinity ? '<div class="address">' + escapeProximidadesHtml(place.vicinity) + '</div>' : '';
	var closeStyle = 'position:absolute;top:8px;right:10px;z-index:20;display:block;width:14px;height:14px;line-height:14px;font-family:Arial,sans-serif;font-size:18px;font-weight:700;color:#111;text-align:center;background:transparent;border:0;box-shadow:none;cursor:pointer;user-select:none;';
	var close = '<span class="proximidades-info-close js-close-proximidades-info" role="button" tabindex="0" aria-label="Fechar" style="' + closeStyle + '">&times;</span>';

	iw.setContent('<div class="gmaps-info-window gmaps-info-window--poi" style="position:relative;padding-right:36px;">' + close + '<div class="title" style="padding-right:26px;">' + nm + '</div>' + addr + dist + '</div>');
	iw.open({ anchor: anchor, map: proximidadesMapInstance });
}

/**
 * Cria o pin individual de um lugar (uma vez por busca). Começa oculto (sem map).
 */
function createProximidadesPlaceMarker(place, iconUrl, position) {
	position = position || place.geometry.location; // posição custom (usada pelo leque)
	var marker;

	if (proximidadesAdvancedMarkerClass) {
		var img = document.createElement('img');
		img.src = iconUrl;
		img.width = 32;
		img.height = 32;
		img.alt = place.name || '';
		img.style.cursor = 'pointer';

		marker = new proximidadesAdvancedMarkerClass({
			position: position,
			content: img,
			title: place.name || ''
		});
		img.addEventListener('click', function(e) {
			if (e && e.stopPropagation) e.stopPropagation();
			openProximidadesPlaceInfo(place, marker);
		});
	} else {
		marker = new google.maps.Marker({
			position: position,
			icon: { url: iconUrl, scaledSize: new google.maps.Size(32, 32) },
			title: place.name || ''
		});
		marker.addListener('click', function() { openProximidadesPlaceInfo(place, marker); });
	}

	return marker;
}

/**
 * Cria o marker de cluster: uma BOLA vermelha cheia com o número dentro
 * (sem o ícone da categoria). Clicar dá zoom só o necessário para revelar os itens.
 */
function createProximidadesClusterMarker(group, centroid) {
	var count = group.length;
	var size  = count < 10 ? 34 : (count < 25 ? 40 : 46); // diâmetro em px
	var fs    = count < 10 ? 14 : (count < 25 ? 15 : 16); // tamanho da fonte

	if (proximidadesAdvancedMarkerClass) {
		var bubble = document.createElement('div');
		bubble.style.cssText = [
			'width:' + size + 'px','height:' + size + 'px',
			'border-radius:50%','background:#D84040',
			'border:2px solid #fff','color:#fff',
			'font-family:Montserrat,Arial,sans-serif',
			'font-size:' + fs + 'px','font-weight:700',
			'display:flex','align-items:center','justify-content:center',
			'box-shadow:0 1px 4px rgba(0,0,0,.4)','line-height:1','cursor:pointer'
		].join(';');
		bubble.textContent = count;
		bubble.title = count + ' locais próximos';

		var marker = new proximidadesAdvancedMarkerClass({
			position: centroid,
			content: bubble,
			zIndex: 1000 + count
		});
		bubble.addEventListener('click', function() { expandProximidadesCluster(group, centroid, marker); });
		return marker;
	}

	// Fallback legado: círculo vermelho desenhado + número
	var legacy = new google.maps.Marker({
		position: centroid,
		icon: {
			path: google.maps.SymbolPath.CIRCLE,
			scale: size / 2,
			fillColor: '#D84040',
			fillOpacity: 1,
			strokeColor: '#fff',
			strokeWeight: 2
		},
		label: { text: String(count), color: '#fff', fontSize: fs + 'px', fontFamily: 'Montserrat, Arial, sans-serif', fontWeight: '700' },
		zIndex: 1000 + count
	});
	legacy.addListener('click', function() { expandProximidadesCluster(group, centroid, legacy); });
	return legacy;
}

/**
 * Dá zoom só o necessário para DESAGRUPAR os membros do cluster, num único
 * movimento de zoom-IN. NÃO usa fitBounds + clamp: era o clamp setZoom(18)
 * que, quando o mapa já estava acima do zoom 18, forçava um zoom-OUT estranho
 * e reagrupava tudo na mesma bola.
 */
function zoomToProximidadesGroup(group) {
	if (proximidadesCurrentInfoWindow) proximidadesCurrentInfoWindow.close();

	// Centroide do grupo + menor distância entre dois membros
	var sumLat = 0, sumLng = 0, minDist = Infinity;
	for (var i = 0; i < group.length; i++) {
		sumLat += group[i].geometry.location.lat;
		sumLng += group[i].geometry.location.lng;
		for (var j = i + 1; j < group.length; j++) {
			var d = haversineDistanceMeters(
				group[i].geometry.location.lat, group[i].geometry.location.lng,
				group[j].geometry.location.lat, group[j].geometry.location.lng
			);
			if (d < minDist) minDist = d;
		}
	}
	var centroid = { lat: sumLat / group.length, lng: sumLng / group.length };

	var currentZoom = proximidadesMapInstance.getZoom();
	var targetZoom;

	if (isFinite(minDist) && minDist > 0) {
		// Menor zoom em que o raio de cluster (45px, o mesmo do reclusterProximidades)
		// fica MENOR que a menor distância entre os membros → eles param de agrupar.
		var needed = Math.log2(45 * 156543.03392 * Math.cos(centroid.lat * Math.PI / 180) / minDist);
		targetZoom = Math.floor(needed) + 1;
	} else {
		targetZoom = currentZoom + 2;
	}

	// SEMPRE zoom-in (nunca out): pelo menos +1 nível. Teto 21 (o Google reduz
	// sozinho se a imagery da região não chegar a esse nível).
	targetZoom = Math.min(Math.max(targetZoom, currentZoom + 1), 21);

	proximidadesMapInstance.panTo(centroid);
	proximidadesMapInstance.setZoom(targetZoom);
}

/**
 * Decide o que fazer ao clicar numa bola:
 * - grupo "espalhado" (dá pra separar com zoom) → dá zoom;
 * - grupo compacto / no mesmo ponto (praça de alimentação, mesmo prédio) →
 *   abre em LEQUE, porque zoom nenhum separa pontos coincidentes.
 */
function expandProximidadesCluster(group, centroid, clusterMarker) {
	var span = 0; // maior distância (em metros) entre dois membros do grupo
	for (var i = 0; i < group.length; i++) {
		for (var j = i + 1; j < group.length; j++) {
			var d = haversineDistanceMeters(
				group[i].geometry.location.lat, group[i].geometry.location.lng,
				group[j].geometry.location.lat, group[j].geometry.location.lng
			);
			if (d > span) span = d;
		}
	}

	// <= 15m: o grupo inteiro está praticamente no mesmo ponto → leque.
	if (span <= 15) {
		spiderfyProximidadesGroup(group, centroid, clusterMarker);
	} else {
		zoomToProximidadesGroup(group);
	}
}

/**
 * Abre os membros de um grupo em LEQUE (spider) ao redor do centro. A bola do
 * cluster fica escondida enquanto o leque está aberto, sem linhas ligando.
 * Resolve lugares coincidentes que zoom nenhum separa (posições em PIXELS).
 */
function spiderfyProximidadesGroup(group, centroid, clusterMarker) {
	var map  = proximidadesMapInstance;
	var proj = map.getProjection();
	if (!proj) { zoomToProximidadesGroup(group); return; } // sem projeção: cai no zoom

	// Esconde a bola e a tira da lista de clusters: assim o recálculo não a
	// gerencia e o leque pode ser PRESERVADO intacto ao dar zoom-in.
	if (clusterMarker) {
		setProximidadesMarkerMap(clusterMarker, null);
		var ci = proximidadesClusterMarkers.indexOf(clusterMarker);
		if (ci !== -1) proximidadesClusterMarkers.splice(ci, 1);
	}

	var count       = group.length;
	var scale       = Math.pow(2, map.getZoom());
	var anchor      = new google.maps.LatLng(centroid.lat, centroid.lng);
	var centerWorld = proj.fromLatLngToPoint(anchor);
	var iconUrl     = getProximidadesMarkerIcon(proximidadesCurrentPoiType);

	var markers = [];

	// Raio pequeno (px): bem juntinho, só o necessário pra os ícones não colarem
	// (os lugares estão no mesmo ponto). Cresce um pouco se forem muitos.
	var radiusPx = Math.max(17, 14 / Math.sin(Math.PI / count));

	for (var i = 0; i < count; i++) {
		var angle = (2 * Math.PI * i) / count - Math.PI / 2;

		var world = new google.maps.Point(
			centerWorld.x + (Math.cos(angle) * radiusPx) / scale,
			centerWorld.y + (Math.sin(angle) * radiusPx) / scale
		);
		var ll = proj.fromPointToLatLng(world);

		// pino do item na posição do leque (reaproveita o criador de pin)
		var m = createProximidadesPlaceMarker(group[i], iconUrl, ll);
		setProximidadesMarkerMap(m, map);
		markers.push(m);
	}

	proximidadesSpiders.push({ markers: markers, clusterMarker: clusterMarker || null, group: group });
}

/**
 * Fecha TODOS os leques abertos: remove os pinos e fecha o InfoWindow. As bolas
 * escondidas são descartadas (o recálculo recria a bola de cada grupo).
 */
function unspiderfyProximidades() {
	if (proximidadesSpiders.length === 0) return;
	if (proximidadesCurrentInfoWindow) proximidadesCurrentInfoWindow.close();
	proximidadesSpiders.forEach(function(sp) {
		sp.markers.forEach(function(m) { setProximidadesMarkerMap(m, null); });
	});
	proximidadesSpiders = [];
}

/**
 * true se os dois grupos têm exatamente os mesmos places (mesma composição).
 * Usado para preservar um leque aberto enquanto o grupo se mantém no zoom-in.
 */
function proximidadesGroupsRelated(a, b) {
	if (!a || !b || a.length !== b.length) return false;
	for (var i = 0; i < a.length; i++) if (b.indexOf(a[i]) === -1) return false;
	return true;
}

/**
 * Recalcula os clusters para o zoom atual reutilizando os pins já criados.
 * - Remove os clusters antigos e esconde todos os pins.
 * - Reagrupa por distância em PIXELS (raio fixo convertido em metros pelo zoom),
 *   de modo que o mapa vai desagrupando naturalmente conforme se dá zoom.
 * - Grupos de 1 reexibem o pin; grupos maiores viram um marker de cluster.
 */
function reclusterProximidades(zoomingIn) {
	if (!proximidadesMapInstance || proximidadesPlaceMarkers.length === 0) return;

	// No zoom-IN preserva os leques abertos (ficam onde estão, sem reposicionar);
	// no zoom-OUT (ou recálculo normal) fecha todos e eles voltam a virar bola.
	var keep = [];
	if (zoomingIn) {
		keep = proximidadesSpiders;
		proximidadesSpiders = [];
	} else {
		unspiderfyProximidades();
	}

	// Remove clusters visíveis (as bolas escondidas dos leques já saíram daqui)
	proximidadesClusterMarkers.forEach(function(m) { setProximidadesMarkerMap(m, null); });
	proximidadesClusterMarkers = [];

	// Esconde todos os pins (reexibidos conforme o agrupamento) e indexa por place
	var byPlace = new Map();
	proximidadesPlaceMarkers.forEach(function(pm) {
		setProximidadesMarkerMap(pm.marker, null);
		byPlace.set(pm.place, pm.marker);
	});

	var zoom   = proximidadesMapInstance.getZoom();
	var center = proximidadesMapInstance.getCenter();
	var refLat = center ? center.lat() : proximidadesPlaceMarkers[0].place.geometry.location.lat;

	// Converte um raio de ~45px em metros no zoom atual → clustering "por pixel"
	var metersPerPixel  = 156543.03392 * Math.cos(refLat * Math.PI / 180) / Math.pow(2, zoom);
	var thresholdMeters = 45 * metersPerPixel;

	var places  = proximidadesPlaceMarkers.map(function(pm) { return pm.place; });
	var groups  = groupPlacesByProximity(places, thresholdMeters);

	groups.forEach(function(group) {
		if (group.length === 1) {
			var marker = byPlace.get(group[0]);
			if (marker) setProximidadesMarkerMap(marker, proximidadesMapInstance);
			return;
		}

		// Esse grupo já está aberto em leque (zoom-in)? Mantém o leque intacto.
		var preserved = false;
		for (var k = 0; k < keep.length; k++) {
			if (proximidadesGroupsRelated(keep[k].group, group)) {
				proximidadesSpiders.push(keep[k]);
				keep.splice(k, 1);
				preserved = true;
				break;
			}
		}
		if (preserved) return;

		// Centroide do grupo
		var sumLat = 0, sumLng = 0;
		group.forEach(function(p) {
			sumLat += p.geometry.location.lat;
			sumLng += p.geometry.location.lng;
		});
		var centroid = { lat: sumLat / group.length, lng: sumLng / group.length };

		var cm = createProximidadesClusterMarker(group, centroid);
		setProximidadesMarkerMap(cm, proximidadesMapInstance);
		proximidadesClusterMarkers.push(cm);
	});

	// Leques cujo grupo deixou de existir neste zoom (raro): fecha os pinos
	keep.forEach(function(sp) {
		sp.markers.forEach(function(m) { setProximidadesMarkerMap(m, null); });
	});
}


/**
 * Search for nearby places
 * @param {string} type - Type of place (restaurant, supermarket, school)
 */
async function searchNearbyPlaces(type) {
	if (!proximidadesMapInstance) {
		console.warn('Map not initialized');
		return;
	}

	proximidadesCurrentPoiType = type || proximidadesCurrentPoiType || 'restaurant';

	// Limpa estado IMEDIATAMENTE (antes do fetch), evita acúmulo
	if (proximidadesCurrentInfoWindow) proximidadesCurrentInfoWindow.close();
	clearProximidadesMarkers();
	proximidadesCachedPlaces = [];

	$('#map-proximidades').addClass('is-loading');

	// Contador para ignorar respostas de requisições velhas (race condition)
	var reqId = ++proximidadesRequestId;

	try {
		var places = await getNearbyPlacesFromServer(proximidadesCurrentPoiType, proximidadesQuantityPlaces, proximidadesRadiusMeters);

		// Ignora resposta se já houve requisição mais nova
		if (reqId !== proximidadesRequestId) return;

		if (!places || places.length === 0) {
			console.log('No places found for type:', proximidadesCurrentPoiType);
			return;
		}

		proximidadesCachedPlaces = places;

		// Cria os pins individuais UMA vez; o recálculo apenas mostra/esconde/agrupa
		var iconUrl = getProximidadesMarkerIcon(proximidadesCurrentPoiType);
		proximidadesPlaceMarkers = places
			.filter(function(p) { return p.geometry && p.geometry.location; })
			.map(function(place) {
				return { place: place, marker: createProximidadesPlaceMarker(place, iconUrl) };
			});

		proximidadesLastZoom = proximidadesMapInstance.getZoom();
		reclusterProximidades();

	} catch (error) {
		// Só loga se for a requisição mais recente
		if (reqId === proximidadesRequestId) {
			console.error('Places search failed:', error);
		}
	} finally {
		$('#map-proximidades').removeClass('is-loading');
	}
}


/**
 * Remove todos os markers (pins + clusters) do mapa.
 */
function clearProximidadesMarkers() {
	unspiderfyProximidades();
	proximidadesPlaceMarkers.forEach(function(pm) { setProximidadesMarkerMap(pm.marker, null); });
	proximidadesPlaceMarkers = [];
	proximidadesClusterMarkers.forEach(function(m) { setProximidadesMarkerMap(m, null); });
	proximidadesClusterMarkers = [];
}

/**
 * Clear all POI markers from map (compat: usado ao fechar o modal)
 */
function clearPOIMarkers() {
	clearProximidadesMarkers();
	proximidadesCachedPlaces = [];
}


/**
 * Load nearby places section (called by Intersection Observer)
 */
function loadNearbyPlacesSection() {
	var $section = $('#proximidades');
	if (!$section.length) return;

	var latitude  = $section.data('lat');
	var longitude = $section.data('lng');
	var address   = $section.data('address');

	if (!latitude || !longitude) {
		console.error('Latitude/longitude not found for proximidades');
		return;
	}

	var proximidades = [
		{ type: 'restaurant', label: 'Restaurantes', poi: 'restaurant', radius: 1500 },
		{ type: 'supermarket', label: 'Supermercados', poi: 'supermarket', radius: 2500 },
		{ type: 'school', label: 'Escolas', poi: 'school', radius: 1500 }
	];

	var loadedCount = 0;
	var htmlContent = '';

	proximidades.forEach(function(prox) {
		var apiUrl = SERVICES + 'get-nearby-places.php?' + new URLSearchParams({
			lat: latitude,
			lng: longitude,
			type: prox.type,
			address: address,
			limit: 3,
			radius: prox.radius
		});

		fetch(apiUrl)
			.then(function(response) {
				if (!response.ok) throw new Error('HTTP error! status: ' + response.status);
				return response.json();
			})
			.then(function(data) {
				if (!data.success || !data.places || data.places.length === 0) {
					htmlContent += '<div class="prox-item">' +
						'<div class="box-special">' +
							'<div class="cat is-clickable">' + prox.label + '</div>' +
							'<div role="button" class="is-flex is-align-items-center color-primary btn-open-modal-proximidades is-clickable" data-poi="' + prox.poi + '" title="Ver no mapa">' +
								'<img src="' + ASSETS + 'img/icons/map.svg" alt="" loading="lazy"> Ver no mapa' +
							'</div>' +
							'<i class="fa fa-chevron-down color-d-gray is-clickable btn-expanded-prox"></i>' +
						'</div>' +
						'<div class="list-items fs-14">' +
							'<div class="pd20 has-text-centered color-d-gray">Nenhum resultado encontrado</div>' +
						'</div>' +
					'</div>';
					loadedCount++;
					checkAllLoaded();
					return;
				}

				// Build successful content with places
				var placesHtml = '';
				data.places.forEach(function(place) {
					var distText = place.distance ? place.distance.text : '-';
					var placeName = place.name ? place.name.substring(0, 90) : 'Local';

					placesHtml += '<div class="columns is-mobile is-gapless item">' +
						'<div class="column is-10">' + placeName + '</div>' +
						'<div class="column dist">' + distText + '</div>' +
					'</div>';
				});

				htmlContent += '<div class="prox-item">' +
					'<div class="box-special">' +
						'<div class="cat is-clickable">' + prox.label + '</div>' +
						'<div role="button" class="is-flex is-align-items-center color-primary btn-open-modal-proximidades is-clickable" data-poi="' + prox.poi + '" title="Ver no mapa">' +
							'<img src="' + ASSETS + 'img/icons/map.svg" alt="" loading="lazy"> Ver no mapa' +
						'</div>' +
						'<i class="fa fa-chevron-down color-d-gray is-clickable btn-expanded-prox"></i>' +
					'</div>' +
					'<div class="list-items fs-14">' +
						placesHtml +
					'</div>' +
				'</div>';

				loadedCount++;
				checkAllLoaded();
			})
			.catch(function(error) {
				console.error('Erro ao carregar ' + prox.label + ':', error);
				htmlContent += '<div class="prox-item">' +
					'<div class="box-special">' +
						'<div class="cat is-clickable">' + prox.label + '</div>' +
						'<div class="is-flex is-align-items-center color-primary btn-open-modal-proximidades is-clickable" data-poi="' + prox.poi + '" title="Ver no mapa">' +
							'<img src="' + ASSETS + 'img/icons/map.svg" alt="" loading="lazy"> Ver no mapa' +
						'</div>' +
					'</div>' +
					'<div class="list-items fs-14">' +
						'<div class="pd20 has-text-centered color-danger">Erro ao carregar dados</div>' +
					'</div>' +
				'</div>';
				loadedCount++;
				checkAllLoaded();
			});
	});

	function checkAllLoaded() {
		if (loadedCount === proximidades.length) {
			$('#proximidades-items-container').html(htmlContent);

			// Re-attach event listeners to newly created elements
			$('.prox-item .btn-expanded-prox, .prox-item .cat').off('click').on('click', function() {
				var $box  = $('.list-items', $(this).closest('.prox-item'));
				var $icon = $('i', $(this).closest('.prox-item'));

				if ($box.hasClass('is-expanded')) {
					$box.css('max-height', '').removeClass('is-expanded');
					$icon.css('transform', 'rotate(0deg)');
				} else {
					$box.css("max-height", $box.prop("scrollHeight") + "px").addClass('is-expanded');
					$icon.css('transform', 'rotate(180deg)');
				}
			});

			$('.btn-open-modal-proximidades').off('click').on('click', function(e) {
				e.preventDefault();

				var poiType = $(this).data('poi') || 'restaurant';
				if (typeof openImovelModal === 'function') {
					openImovelModal($('.modal-fullscreen.proximidades'));
				} else {
					$('.modal-fullscreen.proximidades').addClass('is-active');
					$('#imovel-modals-overlay').addClass('is-active').attr('aria-hidden', 'false');
				}

				if (typeof google !== 'undefined' && google.maps) {
					setTimeout(async function() {
						await initMapProximidades(poiType);
						$('.modal-fullscreen.proximidades .tabs-modal .tab').removeClass('is-active');
						$('.modal-fullscreen.proximidades .tabs-modal .tab[data-poi="' + poiType + '"]').addClass('is-active');
					}, 300);
				} else {
					console.error('Google Maps not available');
				}
			});
		}
	}
}


// Initialize Intersection Observer for proximidades section
(function() {
	var proximidadesSection = document.getElementById('proximidades');
	if (proximidadesSection) {
		var observer = new IntersectionObserver(function(entries) {
			entries.forEach(function(entry) {
				if (entry.isIntersecting) {
					loadNearbyPlacesSection();
					observer.unobserve(entry.target);
				}
			});
		}, { threshold: 0.1 });

		observer.observe(proximidadesSection);
	}

	// Handle tab clicks
	$(document).on('click', '.modal-fullscreen.proximidades .tabs-modal .tab', function(e) {
		e.preventDefault();

		var $tab = $(this);
		var poiType = $tab.data('poi');
		proximidadesCurrentPoiType = poiType;

		// Update active tab
		$('.modal-fullscreen.proximidades .tabs-modal .tab').removeClass('is-active');
		$tab.addClass('is-active');

		// Search for places
		searchNearbyPlaces(poiType);
	});

	$(document).on('click', '.js-close-proximidades-info', function(e) {
		e.preventDefault();
		e.stopPropagation();
		closeProximidadesInfoWindow();
	});

	$(document).on('keydown', '.js-close-proximidades-info', function(e) {
		if (e.key !== 'Enter' && e.key !== ' ') return;
		e.preventDefault();
		e.stopPropagation();
		closeProximidadesInfoWindow();
	});

	$(document).on('mouseenter', '.js-close-proximidades-info', function() {
		this.style.color = '#ff2c50';
		this.style.cursor = 'pointer';
	});

	$(document).on('mouseleave', '.js-close-proximidades-info', function() {
		this.style.color = '#111';
	});

	$(document).on('click', '.js-close-proximidades-modal', function(e) {
		e.preventDefault();
		closeProximidadesModal();
	});

	$(document).on('click', '.modal-fullscreen.proximidades', function(e) {
		if (e.target === this) {
			closeProximidadesModal();
		}
	});

	$(document).on('click', '.modal-fullscreen.proximidades .columns, .modal-fullscreen.proximidades .bt-close-modal', function(e) {
		e.stopPropagation();
	});
})();
