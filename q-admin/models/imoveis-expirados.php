<?php 

require_once APP . 'Mailers/Class/ImovelAlteracaoMailer.php';

$__TABLE__ 	 	 = 'IMOVEIS';


# HEADERS
$_header['titulo'] 	= 'Plantas Expiradas';
$_header['icon'] 	= 'building-o';




# CLEAN FILTER
if ($_GET['limpar']) header("Location: ".pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME));

# FOR LIST
$WHERE_LIST = " AND e.estagio_obra = 3";


# FILTERS
if (!$_GET['del'] && !$_GET['id'] && $_GET != NULL)
{
	// Sanitize inputs and build WHERE clause
	$filters = [
		'titulo' 	     	=> [
			'operator' => 'RAW',
			'clause'   => "(i.titulo LIKE '%{value}%' OR i.id = '{value}')"
		],
		'status' 		 	=> ['field' => 'i.status', 'operator' => '='],
		'id_empreendimento' => ['field' => 'i.id_empreendimento', 'operator' => '='],
		'id_construtora' 	=> [
			'operator' => 'RAW',
			'clause'   => "i.id_empreendimento IN (SELECT id FROM {$tables['EMPREENDIMENTOS']} WHERE id_construtora = '{value}')"
		],
		'categoria' 	 	=> [
			'operator' => 'RAW',
			'clause'   => "i.id_empreendimento IN (SELECT id FROM {$tables['EMPREENDIMENTOS']} WHERE categoria LIKE '%{value}%')"
		]
	];

	$WHERE_LIST .= buildWhereClause($filters, $_GET);
}


$count = $db->get_var("SELECT COUNT(i.id) FROM {$tables[$__TABLE__]} i INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento WHERE 1=1 {$WHERE_LIST}");