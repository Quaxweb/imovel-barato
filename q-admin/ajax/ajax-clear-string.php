<?php
require_once __DIR__ . '/../config.php';

$lang = "";

if ($_SERVER['REQUEST_METHOD'] == 'GET')
{
	if( !empty($_GET['string']) && !empty($_GET['tabela']) )
	{
		$txt    = $_GET['string'];
		$tabela = strtoupper((string) $_GET['tabela']);
		
		if( !empty($_GET['lang']) )
		{
			$lang = "_".$_GET['lang'];
		}

		// Verifica se a tabela existe no array de tabelas
		if (empty($tables[$tabela])) {
			echo json_encode(['error' => 'true', 'message' => 'Tabela inválida']);
			exit;
		}

		$newString = clean_string($txt);
		$txtEscaped = $db->escape($txt);

		$existColumnTitulo = $db->query("SHOW COLUMNS FROM ".$tables[$tabela]." LIKE 'titulo".$lang."'");

		if( $existColumnTitulo )
		{
			$query = $db->get_var("SELECT COUNT(*) FROM ".$tables[$tabela]." WHERE titulo".$lang." = '{$txtEscaped}'");
		}
		else
		{
			$existColumn = $db->query("SHOW COLUMNS FROM ".$tables[$tabela]." LIKE 'nome'");

			if( $existColumn )
			{
				$query = $db->get_var("SELECT COUNT(*) FROM ".$tables[$tabela]." WHERE nome = '{$txtEscaped}'");
			}else{
				$query = $db->get_var("SELECT COUNT(*) FROM ".$tables[$tabela]." WHERE descricao".$lang." = '{$txtEscaped}'");
			}
		}

		if ($query > 0) {
			$newString = clean_string($txt).'-'.$query;
		}

		echo json_encode(['error'=>'false', 'string'=>$newString]);
	} else echo json_encode(['error'=>'true']);
} else echo json_encode(['error'=>'true']);