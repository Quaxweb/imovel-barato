<?php

$__TABLE__ 	 	 = 'POPUP';


# HEADERS
$_header['titulo'] 	= 'Popup';
$_header['icon'] 	= 'commenting-o';



# FOR LIST
$count = $db->get_var("SELECT COUNT(id) FROM ".$tables[$__TABLE__]);




# SET ID
if ($_POST['id']) {
	$id = $_POST['id'];
} else {
	$id = $_REQUEST['id'];
}

$id = $db->sanitize($id);






if($_POST && isset($_POST['submit']))
{
	
	# VALIDATION

	require APP_CLASS . "Class.validacao.php";

	$rules[] = "required,titulo,Título";

	$errors = validateFields($_POST, $rules);




	# PREPARE DATA

	$array_data = [
		'titulo' 	 	=> $_POST['titulo'],
		'conteudo' 	 	=> $_POST['conteudo'],
		'subtitulo' 	=> $_POST['subtitulo'],
		'status' 		=> $_POST['status'],
		'link' 	 		=> $_POST['link'],
		'destino_cta' 	=> $_POST['destino_cta'],
	];


	switch($_POST['action'])
	{

		case 'adicionar':
		
			if (empty($errors))
			{
				
				$insert = $db->insert($tables[$__TABLE__], $array_data);
				//$db->debug();

				if($insert) {
					$alertSuccess = true;
					$alertMessage = 'Registro salvo com sucesso!';
					$id  		  = $db->lastInserId();
				} else {
					$alertFail 	  = true;
					$alertMessage = 'Não foi possível salvar o registro!';
				}
			}

		break;





		case 'alterar':
		
			if (empty($errors))
			{
				$db->update($tables[$__TABLE__], $array_data, ['id'=>$_POST['id']]);

				$alertSuccess = true;
				$alertMessage = 'Registro salvo com sucesso!';
			}

		break;
	}



	$extensao = "webp";

	if( $id )
	{
		require APP_CLASS . "Class.imagem.php";
		
		
		# INSERT IMAGE
		$upload_temp = upload('imagem',TEMP,MAX_SIZE);

		if($upload_temp[0] == 'true')
		{
			$fileName 	 = $upload_temp[1];
			$fileNewName = 'banner-'.$id.'-'.rand(0,999);

			$image = new Image(TEMP.$fileName);
			$image->setPathToTempFiles(TEMP);
			$image->resize(698, 300, "fit", "c", "c", 75, "webp");
			$image->save(ROOT_UPLOADS_IMG.$fileNewName, "", "webp");

			$fileNewName = $fileNewName.'.'.$extensao;
			$db->update($tables[$__TABLE__], ['imagem' => $fileNewName], ['id'=>$_POST['id']]);

			@unlink(TEMP.$fileName);
		}


		# INSERT IMAGE MOBILE
		$upload_temp = upload('imagem_mobile',TEMP,MAX_SIZE);
		
		if($upload_temp[0] == 'true')
		{
			$fileName 	  = $upload_temp[1];
			$fileNewName2 = 'banner-mobile-'.$id.'-'.rand(0,999);

			$image = new Image(TEMP.$fileName);
			$image->setPathToTempFiles(TEMP);
			$image->resize(540, 850, "fit", "c", "c", 75, "webp");
			$image->save(ROOT_UPLOADS_IMG.$fileNewName2, "", "webp");
			
			$fileNewName2 = $fileNewName2.'.'.$extensao;
			$db->update($tables[$__TABLE__], ['imagem_mobile' => $fileNewName2], ['id'=>$_POST['id']]);

			@unlink(TEMP.$fileName);
		}

		# DELETE IMAGE AND INSERT NEXT
		$_GET["del_img"] = 0;
			
	}
}






# DELETE IMAGE
if( $_GET["del_img"] == "1" && $_GET["imagem"] == "1" )
{
	deleteImg($id, $__TABLE__, "imagem", ROOT_UPLOADS_IMG);

	$db->update($tables[$__TABLE__], ['imagem' => NULL], ['id'=>$id]);
	
	$alertSuccess  = true;
	$alertMessage = 'Imagem excluída com sucesso!';
}


# DELETE IMAGE MOBILE
if( $_GET["del_img"] == "1" && $_GET["imagem_mobile"] == "1" )
{
	deleteImg($id, $__TABLE__, "imagem_mobile", ROOT_UPLOADS_IMG);

	$db->update($tables[$__TABLE__], ['imagem_mobile' => NULL], ['id'=>$id]);
	
	$alertSuccess  = true;
	$alertMessage = 'Imagem excluída com sucesso!';
}


# DELETE REG
if ($_REQUEST && isset($_REQUEST['delete']))
{
	deleteImg($id, $__TABLE__, "imagem", ROOT_UPLOADS_IMG);
	deleteImg($id, $__TABLE__, "imagem_mobile", ROOT_UPLOADS_IMG);

	$db->query("DELETE FROM ".$tables[$__TABLE__]." WHERE id='{$id}'");

	# REDIRECT
	header("Location: ".HTTP_GESTOR."list/".SELF_PAG."?del=ok");
	exit;
}



if($id) $q = $db->get_row("SELECT * FROM ".$tables[$__TABLE__]." WHERE id='{$id}'");


if($_GET['del']=='ok'){
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}