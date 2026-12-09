<?php
require APP . 'Class/Class.imagem.php';


$__TABLE__ 	  	 = 'IMOVEIS_PLANTAS';
$__TABLE__PARENT = 'IMOVEIS';
$__TABLE__IMG    = 'IMOVEIS_PLANTAS_IMG';

$__PAGE_PARENT__  = 'imoveis.php';
$_header['icon']  = 'building-o';






// SETANDO ID
if ($_POST['id']) {
	$id = $_POST['id'];
} else {
	$id = $_REQUEST['id'];
}

$id 	= $db->sanitize($id);
$id_pai = $db->sanitize($_REQUEST['id_pai']);

$idImovelPai = (int) $id_pai;
$qImovelPai = $idImovelPai > 0
	? $db->get_row("SELECT formato_planta, titulo, planta_tipo FROM {$tables[$__TABLE__PARENT]} WHERE id='{$idImovelPai}' LIMIT 1")
	: null;
$formatoPlantaSolicitado = trim((string) ($_REQUEST['formato_planta'] ?? ''));
$formatoPlantaPai = in_array($formatoPlantaSolicitado, ['simples', 'duplex', 'triplex'], true)
	? $formatoPlantaSolicitado
	: (in_array((string) ($qImovelPai->formato_planta ?? 'simples'), ['simples', 'duplex', 'triplex'], true)
		? (string) $qImovelPai->formato_planta
		: 'simples');

if ($idImovelPai > 0 && in_array($formatoPlantaSolicitado, ['simples', 'duplex', 'triplex'], true)) {
	$db->update($tables[$__TABLE__PARENT], ['formato_planta' => $formatoPlantaSolicitado], ['id' => $idImovelPai]);
}

$limiteImagensPlanta = $formatoPlantaPai === 'duplex' ? 2 : ($formatoPlantaPai === 'triplex' ? 3 : 1);
$quantidadeImagensPlanta = $idImovelPai > 0
	? (int) $db->get_var("SELECT COUNT(*) FROM {$tables[$__TABLE__]} WHERE id_imovel='{$idImovelPai}'")
	: 0;





if($_POST && isset($_POST['submit']))
{

	# VALIDATION

	require APP_CLASS . "Class.validacao.php";

	$rules[] = "required,id_pai,ID Imóvel";
	$rules[] = "required,titulo,Título";

	$errors = validateFields($_POST, $rules);

	if (($_POST['action'] ?? '') === 'adicionar' && $quantidadeImagensPlanta >= $limiteImagensPlanta) {
		$errors[] = 'O limite de imagens da planta para o formato selecionado já foi atingido.';
	}





	# PREPARE DATA

	$array_data = [
		'titulo' 		=> $_POST['titulo'],
		// 'metragem' 		=> $_POST['metragem'],
		// 'quartos' 		=> $_POST['quartos'],
		// 'suites' 		=> $_POST['suites'],
		// 'banheiros' 	=> $_POST['banheiros'],
		'status' 		=> $_POST['status'],
	];








	switch($_POST['action'])
	{
		case 'adicionar':

			if (empty($errors))
			{
				$array_data['id_imovel'] = $_POST['id_pai'];

				$insert = $db->insert($tables[$__TABLE__], $array_data);


				if($insert)
				{
					$alertSuccess = true;
					$alertMessage = 'Registro salvo com sucesso!';
					$id 		  = $db->lastInserId();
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



	# INSERINDO IMAGEM

	if( $id )
	{
		$upload_temp = upload('imagem',TEMP,MAX_SIZE);

		$extensao = pathinfo($upload_temp[1], PATHINFO_EXTENSION);
        $extensao = strtolower($extensao);
        if ($extensao === 'jpeg') $extensao = 'jpg';

		if($upload_temp[0] == 'true')
		{
			$fileName 	 = $upload_temp[1];
			$fileNewName = 'planta-'.$id.'-'.rand(0,9999);

			$image = new Image(TEMP.$fileName);
			$image->setPathToTempFiles(TEMP);
			$image->resize(1600, 1000, "fit", "c", "c", 75, "webp");
			$image->save(ROOT_UPLOADS_IMOVEIS.'lg-'.$fileNewName, "", "webp");

			if ($extensao !== 'webp') {
				$image->resize(1600, 1000, 'fit', 'c', 'c', 75, $extensao);
				$image->save(ROOT_UPLOADS_IMOVEIS.'lg-'.$fileNewName, '', $extensao);
			}

			$imageTB = new Image(TEMP.$fileName);
			$imageTB->setPathToTempFiles(TEMP);
			$imageTB->resize(600, 400, "fit", "c", "c", 75, "webp");
			$imageTB->save(ROOT_UPLOADS_IMOVEIS."tb-".$fileNewName, "", "webp");

			if ($extensao !== 'webp') {
				$imageTB->resize(600, 400, 'fit', 'c', 'c', 75, $extensao);
				$imageTB->save(ROOT_UPLOADS_IMOVEIS.'tb-'.$fileNewName, '', $extensao);
			}

			$fileNewName = $fileNewName.'.'.$extensao;
			$db->update($tables[$__TABLE__], ['imagem' => $fileNewName], ['id'=>$id]);

			@unlink(TEMP.$fileName);
		}



		# DELETE IMAGE AND INSERT NEXT
		$_GET["del_img"] = 0;
	}
}










# DELETE IMG
if( $_GET["del_img"] == "1" && isset($_GET["field"]) )
{
	$field = antiSQL($_GET["field"]);

	deleteImg($id, $__TABLE__, $field, ROOT_UPLOADS_IMOVEIS);

	$db->update($tables[$__TABLE__], [$field => NULL], ['id'=>$id]);
	
	$alertSuccess = true;
	$alertMessage = 'Imagem excluída com sucesso!';
}



# ROTATE IMG
if( $_GET['rotate_img'] == "1" && isset($_GET["field"]) )
{
	$field = antiSQL($_GET["field"]);

	$query = $db->get_row("SELECT {$field} FROM {$tables[$__TABLE__]} WHERE id='{$id}'");

	$nomeSemExt = pathinfo($query->{$field}, PATHINFO_FILENAME);

	// echo $nomeSemExt;

	$img = new Image(ROOT_UPLOADS_IMOVEIS.'lg-'.$query->{$field});
	$img->rotate(-90);
	$img->save(ROOT_UPLOADS_IMOVEIS.'lg-'.$nomeSemExt);

	$imgTb = new Image(ROOT_UPLOADS_IMOVEIS.'tb-'.$query->{$field});
	$imgTb->rotate(-90);
	$imgTb->save(ROOT_UPLOADS_IMOVEIS.'tb-'.$nomeSemExt);


	$alertSucess  = true;
	$alertMessage = 'Imagem rotacionada com sucesso.';
}





# DELETE REG
if ($_REQUEST && isset($_REQUEST['delete']))
{
	deleteImg($id, $__TABLE__, "imagem");

	$db->query("DELETE FROM {$tables[$__TABLE__]} WHERE id='{$id}'");
	
	# REDIRECT
	header("Location: ".HTTP_GESTOR."form/".$__PAGE_PARENT__."?id=".$_GET["id_pai"]."&del=ok&tab=".$_GET["tab"]);
	exit;
}



# GET INF
if($id){
	$q = $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id='{$id}'");
}

$titulo_pai = trim((string) ($qImovelPai->titulo ?? ''));
$plantaTipoPai = trim((string) ($qImovelPai->planta_tipo ?? ''));
if ($plantaTipoPai !== '') {
	$titulo_pai .= ($titulo_pai !== '' ? ' - ' : '') . $plantaTipoPai;
}



if($_GET['del']=='ok'){
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}