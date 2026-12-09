<?php 

header('Content-Type: application/json');

require __DIR__ . '/../../config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST')
{

    $query = isset($_POST['q']) ? trim($_POST['q']) : '';

    if (strlen($query) < 2) {
        echo json_encode([]);
        exit;
    }

    $qCidades = $db->get_results("SELECT nome, uf FROM {$tables['CIDADES']} WHERE nome LIKE '" . $db->escape($query) . "%' ORDER BY nome ASC LIMIT 20");

    // $db->debug();

    if( $qCidades ) {
        $cidades = [];
        foreach( $qCidades as $cidade ) {
            $cidades[] = [
                'cidade' => $cidade->nome,
                'estado' => strtoupper($cidade->uf),
            ];
        }

        echo json_encode($cidades);
    }
    else
    {
        echo json_encode([]);
        exit;
    }

} else header ('HTTP/1.1 404 Not Found');