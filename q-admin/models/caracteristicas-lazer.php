<?php

$__TABLE__ 	 	 	= 'IMOVEIS_CARACTERISTICAS';


# HEADERS
$_header['titulo'] 	= "Características do Imóvel {$separador} Lazer e Esporte";
$_header['icon'] 	= "check";



# FOR LIST
$WHERE_LIST = " WHERE tipo=3 ";
    
$count = $db->get_var("SELECT COUNT(id) FROM {$tables[$__TABLE__]} {$WHERE_LIST}");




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
		'titulo' 	=> $_POST['titulo'],
		'status' 	=> $_POST['status'] ?? 0,
        'tipo' 		=> 3,
	];






	switch($_POST['action'])
	{
		case 'adicionar':
		
			if (empty($errors))
			{
				$insert = $db->insert($tables[$__TABLE__], $array_data);
				#$db->debug();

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
				$update = $db->update($tables[$__TABLE__], $array_data, ['id'=>$id]);

				$alertSuccess = true;
				$alertMessage = 'Registro salvo com sucesso!';
			}

		break;		
	}





	# INSERT IMAGE
	$extensao = "webp";

	if( $id )
	{

		$ext = pathinfo($_FILES["imagem"]["name"], PATHINFO_EXTENSION);

		if( $ext != 'svg' )
		{
			$upload_temp = upload('imagem',TEMP,MAX_SIZE);
		
			require APP_CLASS . 'Class.imagem.php';

			if($upload_temp[0] == 'true')
			{
				$fileName 	 = $upload_temp[1];
				$fileNewName = 'items-'.$id.'-'.rand(0,999);

				$image = new Image(TEMP.$fileName);
				$image->setPathToTempFiles(TEMP);
				$image->resize(160, 160, "crop", "c", "c", 80, "webp");
				$image->save(ROOT_UPLOADS_ICO.$fileNewName, "", "webp");
				
				$fileNewName = $fileNewName.'.'.$extensao;
				$db->update($tables[$__TABLE__], ['imagem' => $fileNewName], ['id'=>$id]);

				@unlink(TEMP.$fileName);
			}

		}
		else
		{
			#SVG

			$fileNewName = 'items-'.$id.'-'.rand(0,999);
			$upload_temp = upload('imagem',ROOT_UPLOADS_ICO,MAX_SIZE, null, null, false, $fileNewName);

			$fileNewName = $fileNewName.'.'.$ext;
			$db->update($tables[$__TABLE__], ['imagem' => $fileNewName], ['id'=>$id]);
		}


		# DELETE IMAGE AND INSERT NEXT
		$_GET["del_img"] = 0;
		
	}
}








# DELETE IMG
if( $_GET["del_img"] == "1" && $_GET["imagem"] == "1" )
{
	deleteImg($id, $__TABLE__, "imagem", ROOT_UPLOADS_ICO);

	$db->update($tables[$__TABLE__], ['imagem' => NULL], ['id'=>$id]);
	
	$alertSuccess = true;
	$alertMessage = 'Imagem excluída com sucesso!';
}

# DELETE REG
if( $_REQUEST && isset($_REQUEST['delete']) )
{
	deleteImg($id, $__TABLE__, "imagem", ROOT_UPLOADS_ICO);

	$db->query("DELETE FROM {$tables[$__TABLE__]} WHERE id='{$id}'");

	# REDIRECT
	header("Location: ".HTTP_GESTOR."list/".SELF_PAG."?del=ok");
	exit;
}


if($id){
	$q = $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id='{$id}'");
}


if($_GET['del']=='ok'){
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}