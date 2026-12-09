<?php
$formatos = ['png', 'jpg', 'jpeg', 'gif', 'webp'];

if (isset($_FILES['file']) && $_FILES['file']['error'] == 0)
{
	require_once __DIR__ . '/../config.php';

	$tempFile 		= $_FILES['file']['tmp_name'];
	$id 			= $db->escape($_POST['id']);
	$categoria 		= $_POST['categoria'];
	$tabela 		= strtoupper($_POST['tabela']);
	$tabela_img 	= strtoupper($_POST['tabela_img']);
	$TAM 			= 1200;
	$permalink 		= PREFIX_NAME_IMG;
	$imgMedCropFit  = "crop";


	$HTTP_UPLOADS_IMG = $_POST['http_path_img'] ?? HTTP_UPLOADS_IMG;
	$ROOT_UPLOADS_IMG = $_POST['root_path_img'] ?? ROOT_UPLOADS_IMG;

	



	$existColumnPermalink = $db->query("SHOW COLUMNS FROM {$tables[$tabela]} LIKE 'permalink'");

	if( $existColumnPermalink )
	{
		$permalink = $db->get_var("SELECT permalink FROM {$tables[$tabela]} WHERE id='{$id}'");
	}
	else
	{
		$permalink = 'image';
	}


	$upload_temp = upload('file',TEMP,MAX_SIZE,false,false,false,'md5');

	if($upload_temp[0] == 'true')
	{
		require APP . 'Class/Class.imagem.php';

		$extensao = pathinfo($upload_temp[1], PATHINFO_EXTENSION);
		
		if( !in_array(strtolower($extensao), $formatos) ) {
			@unlink(TEMP.$upload_temp[1]);
			echo json_encode(['status' => 'error']);
			exit;
		}

		if ($extensao == 'jpeg') $extensao = "jpg";

		// Converte PNG para JPG
		if ($extensao == 'png') $extensao = "jpg";


		$fileName 	 = $upload_temp[1];
		$fileNewName = $permalink.'-'.$id.'-'.rand(0,99999);

		list($width, $height) = getimagesize(TEMP.$fileName);

		
		switch ($categoria) {
			case 'blog'		:
				$wTb = 411;
				$hTb = 250;

				$wMd = 738;
				$hMd = 420;

				$imgMedCropFit = "crop";
			break;


			case 'geral':
				$wTbSM = 180;
				$hTbSM = 132;

				$wTb   = 415;
				$hTb   = 305;

				$wMd   = 670;
				$hMd   = 380;
			break;


			case 'plantas' :
				$TAM = 1500;

				$wTb  = 300;
				$hTb  = 300;

				// $wMd  = 640;
				// $hMd  = 410;

				$imgMedCropFit = "fit";
			break;


			default : 
				$wTb  = 300;
				$hTb  = 300;
			break;
		}


		if($height > $width) {
			$new_width	= $TAM;
			$new_height = ($TAM * $height)/$width;
		} else {
			$new_height	= ($height / $width) * $TAM;
			$new_width	= $TAM;
		}



		# LARGE - CREATE WEBP
		$image = new Image(TEMP.$fileName);
		$image->setPathToTempFiles(TEMP);
		$image->resize($new_width, $new_height, "fit", "c", "t", 80, "webp");
		$image->save($ROOT_UPLOADS_IMG.'lg-'.$fileNewName,"","webp");

		# SAVE JPG / PNG FOR OLD BROWSER
		if( $extensao != "webp" ){
			$image->resize($new_width, $new_height, "fit", "c", "t", 80, $extensao);
			$image->save($ROOT_UPLOADS_IMG.'lg-'.$fileNewName,"",$extensao); 
		}



		# MEDIUM - CREATE WEBP
		if( isset($wMd) && isset($hMd) )
		{
			$imgMed = new Image(TEMP.$fileName);
			$imgMed->setPathToTempFiles(TEMP);
			$imgMed->resize($wMd, $hMd, $imgMedCropFit, "c", "c", 80, "webp");
			$imgMed->save($ROOT_UPLOADS_IMG.'md-'.$fileNewName,"","webp");

			# SAVE JPG / PNG FOR OLD BROWSER
			if( $extensao != "webp" ){
				$imgMed->resize($wMd, $hMd, $imgMedCropFit, "c", "c", 80, $extensao);
				$imgMed->save($ROOT_UPLOADS_IMG.'md-'.$fileNewName,"",$extensao); 
			}
		}



		# THUMB - CREATE WEBP
		$imgTb = new Image(TEMP.$fileName);
		$imgTb->setPathToTempFiles(TEMP);
		$imgTb->resize($wTb, $hTb, "crop", "c", "c", 80, "webp");
		$imgTb->save($ROOT_UPLOADS_IMG.'tb-'.$fileNewName,"","webp");

		# SAVE JPG / PNG FOR OLD BROWSER
		if( $extensao != "webp" ){
			$imgTb->resize($wTb, $hTb, "crop", "c", "c", 80, $extensao);
			$imgTb->save($ROOT_UPLOADS_IMG.'tb-'.$fileNewName,"",$extensao);
		}



		# SMALL THUMB - CREATE WEBP
		if( isset($wTbSM) && isset($hTbSM) )
		{
			$imgSm = new Image(TEMP.$fileName);
			$imgSm->setPathToTempFiles(TEMP);
			$imgSm->resize($wTbSM, $hTbSM, $imgMedCropFit, "c", "c", 80, "webp");
			$imgSm->save($ROOT_UPLOADS_IMG.'sm-'.$fileNewName,"","webp");

			# SAVE JPG / PNG FOR OLD BROWSER
			if( $extensao != "webp" ){
				$imgSm->resize($wTbSM, $hTbSM, $imgMedCropFit, "c", "c", 80, $extensao);
				$imgSm->save($ROOT_UPLOADS_IMG.'sm-'.$fileNewName,"",$extensao); 
			}
		}






		$fileNewName = $fileNewName.".".$extensao;


		$db->insert($tables[$tabela_img], ['id_galeria'=>$id, 'arquivo'=>$fileNewName, 'categoria'=>$categoria]);
		$query = $db->get_row("SELECT id FROM {$tables[$tabela_img]} WHERE arquivo='{$fileNewName}' LIMIT 1");
		@unlink(TEMP.$fileName);


		echo json_encode([
			"status" 	 => "success",
			"id" 		 => $query->id,
			"id_galeria" => $id,
			"nome" 		 => $fileNewName,
			"categoria"  => $categoria,
			"tabela" 	 => strtolower($tabela),
			"tabela_img" => $tabela_img,
			"http_path_img" => $HTTP_UPLOADS_IMG,
		]);

		exit;

	} else {
		@unlink(TEMP.$upload_temp[1]);
		echo json_encode(['status' => 'error']);
		exit;
	}
}


echo json_encode(['status' => 'error']);
exit;