<?php

require_once APP_MODELS . 'Banner.php';

$__TABLE__ 	 = 'BANNERS';


# HEADERS
$_header['titulo'] 	= 'Banners';
$_header['icon'] 	= 'picture-o';



# SET SIZE IMG BANNER
$dimensoesHomePrincipal = \App\Models\Banner::getDimensoes();
define('WIDTH_IMG_DESKTOP', $dimensoesHomePrincipal['desktop']['width']);
define('HEIGHT_IMG_DESKTOP', $dimensoesHomePrincipal['desktop']['height']);

# SET SIZE IMG BANNER
define('WIDTH_IMG_MOBILE', $dimensoesHomePrincipal['mobile']['width']);
define('HEIGHT_IMG_MOBILE', $dimensoesHomePrincipal['mobile']['height']);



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

	// $rules[] = "required,titulo,Título";

	// $errors = validateFields($_POST, $rules);




	$info_video = video_image(trim($_POST['video']));
	$video_code = $info_video['codigo'];

	$info_video_mob = video_image(trim($_POST['video_mobile']));
	$video_code_mob = $info_video_mob['codigo'];



	# PREPARE DATA
	$dimensoesBanner = \App\Models\Banner::getDimensoes();

	$array_data = [
		'titulo' 	 	=> $_POST['titulo'],
		'subtitulo' 	=> $_POST['subtitulo'],
		'titulo_menor' 	=> $_POST['titulo_menor'],
		'status' 		=> $_POST['status'],
		'link' 	 		=> $_POST['link'],
		'destino_cta' 	=> $_POST['destino_cta'],
		'texto_cta' 	=> $_POST['texto_cta'],
		'video'  		=> $video_code,
		'video_mobile'  => $video_code_mob,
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
			$image->resize($dimensoesBanner['desktop']['width'], $dimensoesBanner['desktop']['height'], 'crop', 'c', 'c', 95, 'webp');
			$image->save(ROOT_UPLOADS_IMG.$fileNewName, '', 'webp');

			# SAVE JPG / PNG FOR OLD BROWSER
			$image->resize($dimensoesBanner['desktop']['width'], $dimensoesBanner['desktop']['height'], 'crop', 'c', 't', 95, 'jpg');
			$image->save(ROOT_UPLOADS_IMG.$fileNewName,'','jpg');

			
			$fileNewName = $fileNewName.'.'.$extensao;
			$db->update($tables[$__TABLE__], ['imagem' => $fileNewName], ['id'=>$id]);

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
			$image->resize($dimensoesBanner['mobile']['width'], $dimensoesBanner['mobile']['height'], "crop", "c", "c", 85, "webp");
			$image->save(ROOT_UPLOADS_IMG.$fileNewName2, "", "webp");

			# SAVE JPG / PNG FOR OLD BROWSER
			$image->resize($dimensoesBanner['mobile']['width'], $dimensoesBanner['mobile']['height'], 'crop', 'c', 't', 85, 'jpg');
			$image->save(ROOT_UPLOADS_IMG.$fileNewName2,'','jpg');
			
			$fileNewName2 = $fileNewName2.'.'.$extensao;
			$db->update($tables[$__TABLE__], ['imagem_mobile' => $fileNewName2], ['id'=>$id]);

			@unlink(TEMP.$fileName);
		}

		# DELETE IMAGE AND INSERT NEXT
		$_GET["del_img"] = 0;
	}
}






# DELETE IMG
if( $_GET["del_img"] == 1 && isset($_GET["field"]) )
{
	$field = antiSQL($_GET["field"]);

	deleteImg($id, $__TABLE__, $field);

	$db->update($tables[$__TABLE__], [$field => NULL], ['id'=>$id]);

	$alertSuccess = true;
	$alertMessage = 'Imagem excluída com sucesso!';
}


# DELETE REG
if ($_REQUEST && isset($_REQUEST['delete']))
{
	deleteImg($id, $__TABLE__, "imagem");
	deleteImg($id, $__TABLE__, "imagem_mobile");

	$db->query("DELETE FROM ".$tables[$__TABLE__]." WHERE id='{$id}'");

	# REDIRECT
	header("Location: ".HTTP_GESTOR."list/".SELF_PAG."?del=ok");
	exit;
}


# DELETE VIDEO
if ( $_GET["del_video"]=="1" )
{
	$db->update($tables[$__TABLE__], ['video'=> null], ['id'=>$id]);

	$_GET["del_video"] = 0;

	$alertSuccess = true;
	$alertMessage = 'Vídeo excluído com sucesso!';
}

# DELETE VIDEO MOB
if ( $_GET["del_video_mob"]=="1" )
{
	$db->update($tables[$__TABLE__], ['video_mobile'=> null], ['id'=>$id]);

	$_GET["del_video_mob"] = 0;

	$alertSuccess = true;
	$alertMessage = 'Vídeo mobile excluído com sucesso!';
}




if($id)
{
	$q = $db->get_row("SELECT * FROM ".$tables[$__TABLE__]." WHERE id='{$id}'");
	
	if( $q->video ){ $url_video = "https://www.youtube.com/watch?v=".$q->video; }
	if( $q->video_mobile ){ $url_video_mob = "https://www.youtube.com/watch?v=".$q->video_mobile; }
}

if($_GET['del']=='ok'){
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}