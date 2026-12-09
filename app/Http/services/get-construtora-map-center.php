<?php

/**
 * Retorna as coordenadas centrais dos empreendimentos de uma construtora
 * Usado pelo mapa de "Busque no Mapa" quando acessado com ?id_construtora=X
 * 
 * GET /app/Http/services/get-construtora-map-center.php?id_construtora=4
 */

header('Content-Type: application/json');

require __DIR__ . '/../../config.php';



if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status' => 0, 'message' => 'Método não permitido']);
    exit;
}

$idConstrutora = isset($_GET['id_construtora']) ? (int)$_GET['id_construtora'] : 0;
$tipoConstrutora = isset($_GET['tipo_construtora']) ? (int)$_GET['tipo_construtora'] : 0;
$idContaCorretor = isset($_GET['id_conta_corretor']) ? (int) $_GET['id_conta_corretor'] : 0;

if ($idConstrutora <= 0 && $idContaCorretor <= 0) {
    echo json_encode(['status' => 0, 'message' => 'ID da construtora inválido']);
    exit;
}

$condicaoEmpreendimentos = '';
if ($idContaCorretor > 0) {
    $contaCorretor = $db->get_row("
        SELECT id
        FROM {$tables['ANUNCIANTE_CONTAS']}
        WHERE id = {$idContaCorretor}
          AND status = 1
          AND tipo_conta = 'corretor'
        LIMIT 1
    ");

    if (!$contaCorretor) {
        echo json_encode(['status' => 0, 'message' => 'Corretor não encontrado']);
        exit;
    }

    $condicaoEmpreendimentos = "(
        EXISTS (
            SELECT 1
            FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
            INNER JOIN {$tables['CONSTRUTORAS']} AS conta_c
                ON conta_c.id = acc.id_construtora
               AND conta_c.status = 1
            WHERE acc.id_conta = {$idContaCorretor}
              AND acc.id_construtora = e.id_construtora
              AND acc.status = 1
        )
        OR EXISTS (
            SELECT 1
            FROM {$tables['CORRETORES_CONSTRUTORAS']} AS conta_cco
            WHERE conta_cco.id = e.id_construtora_corretor
              AND conta_cco.id_conta = {$idContaCorretor}
              AND conta_cco.status = 1
        )
    )";
} else {
    $campoConstrutora = $tipoConstrutora === 1
        ? 'e.id_construtora_corretor'
        : 'e.id_construtora';
    $condicaoEmpreendimentos = "{$campoConstrutora} = {$idConstrutora}";
}

$empreendimentos = $db->get_results("
    SELECT 
        e.cidade,
        e.estado,
        e.latitude,
        e.longitude
    FROM {$tables['EMPREENDIMENTOS']} e
    WHERE {$condicaoEmpreendimentos}
      AND e.status = 1
      AND e.latitude IS NOT NULL 
      AND e.longitude IS NOT NULL
      AND e.latitude != 0 
      AND e.longitude != 0
    ORDER BY e.id DESC
    LIMIT 50
");

if (empty($empreendimentos)) {
    // Sem coordenadas: tenta buscar ao menos a cidade para sugestão
    $cidadeInfo = $db->get_row("
        SELECT 
            e.cidade,
            e.estado
        FROM {$tables['EMPREENDIMENTOS']} e
        WHERE {$condicaoEmpreendimentos}
          AND e.status = 1
          AND e.cidade IS NOT NULL 
          AND e.cidade != ''
        GROUP BY e.cidade
        ORDER BY COUNT(*) DESC
        LIMIT 1
    ");

    if ($cidadeInfo && !empty($cidadeInfo->cidade)) {
        echo json_encode([
            'status' => 1,
            'center' => null,
            'cidade' => $cidadeInfo->cidade,
            'estado' => $cidadeInfo->estado,
            'message' => 'Cidade encontrada, sem coordenadas exatas. Use geocoding no frontend.'
        ]);
    } else {
        echo json_encode(['status' => 0, 'message' => 'Nenhum empreendimento encontrado para esta construtora']);
    }
    exit;
}


// Calcula o bounding box central
$minLat = 90;
$maxLat = -90;
$minLng = 180;
$maxLng = -180;

foreach ($empreendimentos as $emp) {
    $lat = (float)$emp->latitude;
    $lng = (float)$emp->longitude;

    if ($lat < $minLat) $minLat = $lat;
    if ($lat > $maxLat) $maxLat = $lat;
    if ($lng < $minLng) $minLng = $lng;
    if ($lng > $maxLng) $maxLng = $lng;
}

$centerLat = ($minLat + $maxLat) / 2;
$centerLng = ($minLng + $maxLng) / 2;

// Pega a cidade mais frequente para título
$cidadePrincipal = $empreendimentos[0]->cidade;
$estadoPrincipal = $empreendimentos[0]->estado;

// Determina o zoom com base na dispersão
$latSpan = $maxLat - $minLat;
$lngSpan = $maxLng - $minLng;
$maxSpan = max($latSpan, $lngSpan);

if (count($empreendimentos) === 1) {
    $zoom = 15; // Zoom próximo para único empreendimento
} elseif ($maxSpan < 0.02) {
    $zoom = 14;
} elseif ($maxSpan < 0.05) {
    $zoom = 13;
} elseif ($maxSpan < 0.1) {
    $zoom = 12;
} else {
    $zoom = 11;
}


echo json_encode([
    'status' => 1,
    'center' => [
        'lat'  => round($centerLat, 6),
        'lng'  => round($centerLng, 6),
        'zoom' => $zoom,
    ],
    'cidade' => $cidadePrincipal,
    'estado' => $estadoPrincipal,
    'total_empreendimentos' => count($empreendimentos),
]);

exit;
