<?php

header('Content-Type: application/json; charset=utf-8');

// Require config
require __DIR__ . '/../config.php';


$action = $_POST['action'] ?? $_GET['action'] ?? null;
$id_empreendimento = (int)($_POST['id_empreendimento'] ?? $_GET['id_empreendimento'] ?? 0);

if (empty($id_empreendimento)) {
    echo json_encode([
        'success' => false,
        'message' => 'ID do empreendimento inválido'
    ]);
    exit;
}

/**
 * SALVAR VÍDEO
 */
if ($action === 'salvar') {
    $video_url = trim($_POST['video'] ?? '');
    
    if (empty($video_url)) {
        echo json_encode([
            'success' => false,
            'message' => 'URL do vídeo é obrigatória'
        ]);
        exit;
    }

    // Extrair informações do vídeo
    $info_video = video_image($video_url);
    
    if (!$info_video || empty($info_video['codigo'])) {
        echo json_encode([
            'success' => false,
            'message' => 'URL inválida. Use links do YouTube ou Vimeo'
        ]);
        exit;
    }

    $video_code = $info_video['codigo'];
    $servidor   = $info_video['servidor'];
    // $titulo     = $_POST['titulo'] ?? "{$servidor} - {$video_code}";
    
    // Inserir no banco
    $insert_data = [
        'id_empreendimento' => $id_empreendimento,
        'video'             => $video_code,
    ];

    $result = $db->insert($tables['EMPREENDIMENTOS_VIDEOS'], $insert_data);

    

    if ($result) {
        $video_id = $db->insert_id;
        
        echo json_encode([
            'success'   => true,
            'message'   => 'Vídeo salvo com sucesso',
            'video'     => [
                'id'        => $video_id,
                'video'     => $video_code,
                'servidor'  => $servidor,
                'imagem'    => $info_video['imagem'] ?? ''
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Erro ao salvar vídeo no banco de dados'
        ]);
    }
    exit;
}

/**
 * LISTAR VÍDEOS
 */
if ($action === 'listar') {
    $query = "SELECT id, video FROM {$tables['EMPREENDIMENTOS_VIDEOS']} 
              WHERE id_empreendimento = %d 
              ORDER BY ordem ASC, id DESC";
    
    $videos = $db->get_results(
        $db->prepare($query, $id_empreendimento)
    );

    if (!$videos) {
        $videos = [];
    }

    echo json_encode([
        'success' => true,
        'videos'  => $videos
    ]);
    exit;
}

/**
 * DELETAR VÍDEO
 */
if ($action === 'deletar') {
    $video_id = (int)($_POST['video_id'] ?? 0);
    
    if (empty($video_id)) {
        echo json_encode([
            'success' => false,
            'message' => 'ID do vídeo inválido'
        ]);
        exit;
    }

    // Validar se o vídeo pertence ao empreendimento
    $check = $db->get_row(
        $db->prepare(
            "SELECT id FROM {$tables['EMPREENDIMENTOS_VIDEOS']} 
            WHERE id = %d AND id_empreendimento = %d",
            $video_id,
            $id_empreendimento
        )
    );

    if (!$check) {
        echo json_encode([
            'success' => false,
            'message' => 'Vídeo não encontrado'
        ]);
        exit;
    }

    // Deletar
    $delete = $db->query(
        $db->prepare(
            "DELETE FROM {$tables['EMPREENDIMENTOS_VIDEOS']} 
            WHERE id = %d",
            $video_id
        )
    );

    if ($delete) {
        echo json_encode([
            'success' => true,
            'message' => 'Vídeo deletado com sucesso'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Erro ao deletar vídeo'
        ]);
    }
    exit;
}

echo json_encode([
    'success' => false,
    'message' => 'Ação inválida'
]);