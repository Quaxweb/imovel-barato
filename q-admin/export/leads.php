<?php
require __DIR__ . "/../config.php";

// definir fuso / locale se necessário
date_default_timezone_set('America/Sao_Paulo');

$data = date("d-m-Y");  // uso “-” para evitar confusão no nome de arquivo

// Cabeçalhos para CSV com UTF‑8 + BOM (para compatibilidade com Excel no Windows)
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="leads-'.$data.'.csv"');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');

// Escrever o BOM UTF‑8 para garantir que o Excel reconheça como UTF‑8
echo "\xEF\xBB\xBF";

// Aplicar filtros (mesmo padrão do model)
$WHERE_LIST = '';

$filters = [
	'origem' => ['field' => 'origem', 'operator' => '=']
];

// Só monta WHERE se há filtros reais (ignora parâmetros de controle)
$hasFilter = false;
foreach (array_keys($filters) as $key) {
	if (!empty($_GET[$key])) {
		$hasFilter = true;
		break;
	}
}

if ($hasFilter) {
	$WHERE_LIST = buildWhereClause($filters, $_GET);
}

// Recuperar os dados
$query = $db->get_results("SELECT * FROM {$tables['LEADS']} WHERE 1=1 {$WHERE_LIST} ORDER BY criado DESC");

// Abrir fluxo para saída direta (evita usar strings gigantes na memória)
$fp = fopen('php://output', 'w');
if ($fp === false) {
    // erro ao abrir fluxo de saída
    exit("Erro ao gerar CSV");
}

// Cabeçalho das colunas — em array para usar fputcsv
$header = ["NOME", "EMAIL", "TELEFONE", "SETOR", "ORIGEM", "CONSTRUTORA", "PLANO", "CIDADE", "CRIADO EM"];
// Opcional: converter header para ISO ou deixar em UTF‑8 conforme destino
fputcsv($fp, $header, ';');

// Percorrer resultados
foreach ($query as $rs) {
    $linha = [
        // Se estiverem em outro encoding, converter com mb_convert_encoding ou iconv
        $rs->titulo,
        $rs->email,
        $rs->telefone ?? '',
        $rs->setor ?? '',
        $rs->origem ?? '',
        $rs->construtora ?? '',
        $rs->plano ?? '',
        $rs->cidade ?? '',
        // Formatar a data de criação (se existir campo criado)
        isset($rs->criado) ? date('d/m/Y - H:i:s', strtotime($rs->criado)) : ''
    ];

    fputcsv($fp, $linha, ';');
}

fclose($fp);
exit();