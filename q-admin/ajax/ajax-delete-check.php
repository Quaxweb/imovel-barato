<?php
require_once __DIR__ . '/../config.php';


if ($_SERVER['REQUEST_METHOD'] == 'POST')
{
	if ( !empty($_POST['id']) && !empty($_POST['tabela']) )
	{
		$ID 		= $_POST['id'];
		$__TABLE__ 	= $_POST['tabela'];


		// valida tabela permitida
		if ( !isset($tables[$__TABLE__]) ) {
			echo json_encode(['error'=>'true', 'code'=>'04']); exit;
		}

		// tabela segura (remove acidental/backtick injection)
		$tableName   = str_replace('`', '', $tables[$__TABLE__]);
		$tableQuoted = "`" . $tableName . "`";

		// colunas que, se existirem, exigem remoção de arquivos
		$fields = [
			'imagem'        => 'deleteImg',
			'imagem_2'      => 'deleteImg',
			'imagem_mobile' => 'deleteImg',
			'imagem_mobile_2' => 'deleteImg',
			'arquivo'       => 'deleteFile',
			'logotipo'      => 'deleteImg'
		];

		foreach ($fields as $col => $handler) {
			$res = $db->query("SHOW COLUMNS FROM {$tableQuoted} LIKE '{$col}'");
			if ($res && is_object($res) && property_exists($res, 'num_rows') && $res->num_rows > 0) {
				if ($handler === 'deleteImg') {
					if (defined('ROOT_UPLOADS_IMG')) deleteImg($ID, $__TABLE__, $col, ROOT_UPLOADS_IMG);
				} else { // deleteFile
					if (defined('ROOT_ARQUIVOS')) deleteFile($ID, $__TABLE__, $col, ROOT_ARQUIVOS);
				}
			}
		}
		


		# DELETE REGISTER
		$result = $db->query("DELETE FROM {$tables[$__TABLE__]} WHERE id='{$ID}'");

		if( $result )
			echo json_encode(['error'=>'false']);
		else
			echo json_encode(['error'=>'true', 'code'=>'03']);



	} else echo json_encode(['error'=>'true', 'code'=>'02']);

} else echo json_encode(['error'=>'true', 'code'=>'01']);