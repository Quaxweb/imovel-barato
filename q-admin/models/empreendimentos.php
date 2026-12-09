<?php 

$__TABLE__ 	 	 = 'EMPREENDIMENTOS';


# HEADERS
$_header['titulo'] 	= 'Empreendimentos';
$_header['icon'] 	= 'building-o';




# CLEAN FILTER
if ($_GET['limpar']) header("Location: ".pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME));


# FOR LIST
$WHERE_LIST = "";


# FILTERS
if (!$_GET['del'] && !$_GET['id'] && $_GET != NULL)
{
	// Sanitize inputs and build WHERE clause
	$filters = [
		'titulo' 		=> ['field' => 'e.titulo', 'operator' => 'LIKE'],
		'id_construtora' => ['field' => 'e.id_construtora', 'operator' => '='],
		'status' 		=> ['field' => 'e.status', 'operator' => '=']
	];

	$WHERE_LIST = buildWhereClause($filters, $_GET);
}


$count = $db->get_var("SELECT COUNT(id) FROM {$tables[$__TABLE__]} e WHERE 1=1 {$WHERE_LIST}");





