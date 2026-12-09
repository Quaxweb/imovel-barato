<?php

/**
 * AJAX Endpoint: Get nearby places
 * Returns JSON with nearby restaurants, supermarkets, schools, etc
 * 
 * Route: /app/Http/services/get-nearby-places.php
 * Params: lat, lng, type, address (optional)
 */

header('Content-Type: application/json; charset=utf-8');

// Error handling
try {
    // Get parameters
    $latitude  = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
    $longitude = isset($_GET['lng']) ? (float)$_GET['lng'] : null;
    $type      = isset($_GET['type']) ? trim($_GET['type']) : 'restaurant';
    $address   = isset($_GET['address']) ? trim($_GET['address']) : '';
    $limit     = isset($_GET['limit']) ? max(1, min(60, (int) $_GET['limit'])) : 3;
    $radius    = isset($_GET['radius']) ? max(250, min(10000, (int) $_GET['radius'])) : 1500;

    // Validation
    if (empty($latitude) || empty($longitude)) {
        echo json_encode([
            'success' => false,
            'message' => 'Latitude e longitude são obrigatórias'
        ]);
        exit;
    }

    // Valid category keys (each maps to several Google types in getNearbyCategoryTypes)
    $validTypes = ['restaurant', 'gym', 'school', 'pharmacy', 'hospital', 'supermarket', 'park', 'bus_stop'];
    if (!in_array($type, $validTypes)) {
        $type = 'restaurant';
    }

    // Load application
    require_once __DIR__ . '/../../config.php';

    // Get nearby places using helper function
    $places = getNearbyPlaces($latitude, $longitude, $type, $address, $limit, $radius);

    // Format response
    $response = [
        'success' => true,
        'type'    => $type,
        'places'  => $places ?: []
    ];

    echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao processar requisição',
        'error'   => $e->getMessage()
    ]);
    exit;
}
