<?php
require_once __DIR__ . '/../config.php';

$__TABLET__ = 'EMPREENDIMENTOS_ESTAGIOS_OBRAS';

if ($_SERVER['REQUEST_METHOD'] == 'POST')
{
	if( !empty($_POST['action']) )
	{

		if( $_POST["action"] == "insert" )
		{
			$array_data = [
				'id_empreendimento' => $_POST['id_empreendimento'],
				'titulo_pt'	  		=> $_POST['titulo_pt'],
				'titulo_en'	  		=> $_POST['titulo_en'],
				'titulo_es'	  		=> $_POST['titulo_es'],
				'percentual'   		=> $_POST['perc'],
			];

			$insert = $db->insert($tables[$__TABLET__], $array_data);

			if($insert){
				echo json_encode(['error'=>false, 'id'=>$db->lastInserId(), 'message'=>"Ítem adicionado com sucesso!"]);
			}else{
				echo json_encode(['error'=>true, 'message'=>"Erro em salvar o registro! Tente novamente!"]);
			}
		}


		if ( $_POST["action"] == "alter" )
		{
			$array_data = [
				'titulo_pt'	 => $_POST['titulo_pt'],
				'titulo_en'	 => $_POST['titulo_en'],
				'titulo_es'	 => $_POST['titulo_es'],
				'percentual' => $_POST['perc'],
			];


			$update = $db->update($tables[$__TABLET__], $array_data, ['id'=>$_POST['id']]);

			if($update){
				echo json_encode(['error'=>false, 'message'=>"Registro salvo com sucesso!"]);
			}else{
				echo json_encode(['error'=>true, 'message'=>"Erro em salvar o registro! Tente novamente!"]);
			}
		}


		if ( $_POST["action"] == "remove" )
		{
			$db->query("DELETE FROM {$tables[$__TABLET__]} WHERE id='{$_POST['id']}'");
			echo json_encode(['error'=>false, 'message'=>"Registro excluído com sucesso!"]);
		}
		
	} else echo json_encode(['error'=>true]);
} else echo json_encode(['error'=>true]);