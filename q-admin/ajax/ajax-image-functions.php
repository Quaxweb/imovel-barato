<?php
require_once __DIR__ . '/../config.php';

$aPrefix = ['tb-', 'sm-', 'md-', 'lg-'];

// GET
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
	if (!empty($_GET['id']) && !empty($_GET['action']) && !empty($_GET['tabela_img']) ) {

		$tabela = strtoupper($_GET['tabela_img']);

		$HTTP_UPLOADS_IMG = $_GET['http_path_img'] ?? HTTP_UPLOADS_IMG;
		$ROOT_UPLOADS_IMG = $_GET['root_path_img'] ?? ROOT_UPLOADS_IMG;

		
		switch($_GET['action']) {
			case 'ativa_desativa':
				$query = $db->get_row("SELECT * FROM {$tables[$tabela]} WHERE id='{$_GET['id']}' LIMIT 1");

				if($query->ativo == 1) {
					$db->update($tables[$tabela], ['ativo'=>'0', 'capa'=>'0'], ['id'=>$_GET['id']]);
					$status = 'desativado';
				} else  {
					$db->update($tables[$tabela], ['ativo'=>'1'], ['id'=>$_GET['id']]);
					$status = 'ativado';				
				}
				echo json_encode(['error'=>'false', 'status'=>$status, 'id'=>$_GET['id']]);
			break;
			


			case 'set_capa':
				$query = $db->get_row("SELECT * FROM {$tables[$tabela]} WHERE id='{$_GET['id']}' LIMIT 1");
				$categoria = $db->escape($query->categoria);
				$idGaleria = (int) $query->id_galeria;
				$idImagemCapa = (int) $_GET['id'];

				$imagensGaleria = $db->get_results("SELECT id FROM {$tables[$tabela]} WHERE categoria='{$categoria}' AND id_galeria='{$idGaleria}' ORDER BY ordem ASC, id ASC") ?: [];
				$imagensOrdenadas = [];

				foreach ($imagensGaleria as $imagem) {
					if ((int) $imagem->id === $idImagemCapa) {
						array_unshift($imagensOrdenadas, $imagem);
					} else {
						$imagensOrdenadas[] = $imagem;
					}
				}

				foreach ($imagensOrdenadas as $ordem => $imagem) {
					$dadosImagem = [
						'ordem' => str_pad($ordem, 3, '0', STR_PAD_LEFT),
						'capa'  => $ordem === 0 ? '1' : '0',
					];

					if ($ordem === 0) {
						$dadosImagem['ativo'] = '1';
					}

					$db->update($tables[$tabela], $dadosImagem, ['id' => (int) $imagem->id]);
				}
				echo json_encode(['error'=>'false','status'=>'setada','id'=>$_GET['id']]);
			break;
			


			case 'get_legenda':
				$query = $db->get_row("SELECT * FROM {$tables[$tabela]} WHERE id='{$_GET['id']}' LIMIT 1");
				echo json_encode(['error'=>'false', 'legenda'=>''.$query->legenda.'']);
			break;



			case 'set_legenda':
				$idImagem = (int) ($_GET['id_img'] ?? 0);
				$idGaleria = (int) ($_GET['id'] ?? 0);
				$legenda = (string) ($_GET['legenda'] ?? '');
				$imagem = $db->get_var("SELECT id FROM {$tables[$tabela]} WHERE id='{$idImagem}' AND id_galeria='{$idGaleria}' LIMIT 1");

				if (!$imagem) {
					echo json_encode(['error'=>'true', 'message'=>'Imagem não encontrada na galeria.']);
					break;
				}

				$salvou = $db->update($tables[$tabela], ['legenda'=>$legenda], ['id'=>$idImagem, 'id_galeria'=>$idGaleria]);
				if ($salvou === false) {
					echo json_encode(['error'=>'true', 'message'=>'Não foi possível salvar a legenda.']);
					break;
				}

				$status = $legenda !== '' ? 'setada' : null;
				echo json_encode(['error'=>'false', 'status'=>$status, 'legenda'=>$legenda, 'id_img'=>$idImagem, 'id'=>$idGaleria]);
			break;
			
			

			case 'deletar':
				$query = $db->get_row("SELECT * FROM {$tables[$tabela]} WHERE id='{$_GET['id']}' LIMIT 1");
				
				$ext = pathinfo($query->arquivo, PATHINFO_EXTENSION);


				foreach ($aPrefix as $k => $v)
			    {
			    	if( file_exists( $ROOT_UPLOADS_IMG.$v.$query->arquivo ) )
			    	{
						if( $ext != "webp" )
						{
							$arquivo_webp = altera_ext_webp($query->arquivo);

							@unlink($ROOT_UPLOADS_IMG.$v.$arquivo_webp);
						}

						@unlink($ROOT_UPLOADS_IMG.$v.$query->arquivo);
			    	}
			    }

				
				$db->query("DELETE FROM {$tables[$tabela]} WHERE id='{$_GET['id']}'");

				echo json_encode(['error'=>'false', 'status'=>'delete', 'id'=>$_GET['id']]);
			break;	



			case 'rotate':

				require_once APP_CLASS . 'Class.imagem.php';

			    $query = $db->get_row("SELECT arquivo FROM {$tables[$tabela]} WHERE id='{$_GET['id']}'");
			    
			    $ext 		= pathinfo($query->arquivo, PATHINFO_EXTENSION);
			    $nomeSemExt = pathinfo($query->arquivo, PATHINFO_FILENAME);

			    foreach ($aPrefix as $k => $v)
			    {
			    	if( file_exists( $ROOT_UPLOADS_IMG.$v.$query->arquivo ) )
			    	{
				    	$img = new Image($ROOT_UPLOADS_IMG.$v.$query->arquivo);
				    	$img->rotate(90);
				    	$img->save($ROOT_UPLOADS_IMG.$v.$nomeSemExt);

			    		if( $ext != "webp") $img->save($ROOT_UPLOADS_IMG.$v.$nomeSemExt,"","webp");
			    	}
			    }

			    echo json_encode(['error'=>'false', 'file'=>$HTTP_UPLOADS_IMG."tb-".$query->arquivo, 'id'=>$_GET['id']]);

			break;		
		}


	} else echo json_encode(['error'=>'true']);
	
// POST
} else if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	if (!empty($_POST['action']) && !empty($_POST['tabela']) ) {

		$tabela = strtoupper($_POST['tabela']);

		switch($_POST['action']) {
			case 'ordenar':
				$newOrder = $_POST['data'];
				foreach($newOrder as $order) {
					list($id_imagem, $ordem) = explode("=", $order);
					$update = $db->query("UPDATE {$tables[$tabela]} SET ordem = '".str_pad($ordem, 3, "0", STR_PAD_LEFT)."' WHERE id={$id_imagem}");
				}
				echo json_encode(['error'=>'false', 'status'=>'sucesso']);
				break;
			break;
		}

	} else echo json_encode(['error'=>'true']);
} else echo json_encode(['error'=>'true']);