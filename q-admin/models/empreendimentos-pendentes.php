<?php 

$__TABLE__ = 'EMPREENDIMENTOS';

# HEADERS
$_header['titulo'] 	= 'Empreendimentos - Alterações Pendentes';
$_header['icon'] 	= 'building-o';

# CLEAN FILTER
if ($_GET['limpar']) header("Location: ".pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME));

# FOR LIST
$WHERE_LIST = " AND COALESCE(TRIM(e.campos_alterados), '') <> '' AND e.campos_alterados <> '[]'";

# FILTERS
if (!$_GET['del'] && !$_GET['id'] && $_GET != NULL)
{
	$filters = [
		'titulo' 		=> ['field' => 'e.titulo', 'operator' => 'LIKE'],
		'id_construtora' => ['field' => 'e.id_construtora', 'operator' => '='],
		'status' 		=> ['field' => 'e.status', 'operator' => '=']
	];

	$WHERE_LIST .= buildWhereClause($filters, $_GET);
}

$count = $db->get_var("SELECT COUNT(e.id) FROM {$tables[$__TABLE__]} e WHERE 1=1 {$WHERE_LIST}");
