<?php

$__TABLE__ 	 	 = 'DEPOIMENTOS';


# HEADERS
$_header['titulo'] = 'Depoimentos';
$_header['icon']   = 'users';



# FOR LIST
$count = $db->get_var("SELECT COUNT(id) FROM ".$tables[$__TABLE__]);



# SET ID
if ($_POST['id']) {
	$id = $_POST['id'];
} else {
	$id = $_REQUEST['id'];
}

$id = $db->sanitize($id);



$WIDTH_IMG  = 270;
$HEIGHT_IMG = 270;



if($_POST && isset($_POST['submit']))
{

	# VALIDATION

	require APP_CLASS . "Class.validacao.php";

	$rules[] = "required,titulo,Título";

	$errors = validateFields($_POST, $rules);






	# PREPARE DATA

	$info_video = video_image(trim($_POST['video']));
	$video_code = $info_video['codigo'];


	$array_data = [
		'titulo' 	 	=> $_POST['titulo'],
		'conteudo' 	 	=> $_POST['conteudo'],
		'subtitulo' 	=> $_POST['subtitulo'],
		'status' 		=> $_POST['status'],
		'video'  		=> $video_code,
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
					$id   		  = $db->lastInserId();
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
				// $db->debug();

				$alertSuccess = true;
				$alertMessage = 'Registro salvo com sucesso!';
			}

		break;		
	}




	# INSERT IMG

	if( $id )
	{
		upload_save_img_basic('imagem', 'dep', $WIDTH_IMG, $HEIGHT_IMG, 'crop', 80, $id, $__TABLE__);

		# DELETE IMAGE AND INSERT NEXT
		$_GET["del_img"] = 0;
	}
}









# DELETAR IMAGEM
if( is_numeric( $_GET["del_img"] ) && $_GET["del_img"] == "1" && $_GET["imagem"] == "1" )
{
	deleteImg($id, $__TABLE__, "imagem", ROOT_UPLOADS_IMG);
	
	$db->update($tables[$__TABLE__], ['imagem' => NULL], ['id'=>$id]);
	
	$alertSuccess = true;
	$alertMessage = 'Imagem excluída com sucesso!';
}


# DELETE REG
if ($_REQUEST && isset($_REQUEST['delete']))
{
	deleteImg($id, $__TABLE__, "imagem", ROOT_UPLOADS_IMG);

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


if($id){
	$q = $db->get_row("SELECT * FROM ".$tables[$__TABLE__]." WHERE id='{$id}'");
	if( $q->video ){ $url = "https://www.youtube.com/watch?v=".$q->video; }
}


if($_GET['del']=='ok'){
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}