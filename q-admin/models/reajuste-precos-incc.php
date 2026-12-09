<?php

$__TABLE__ 	 	 	= 'REAJUSTE_INDICES';


# HEADERS
$_header['titulo'] 	= "Índice de Reajuste {$separador} INCC";
$_header['icon'] 	= "line-chart";



# FOR LIST
$WHERE_LIST = " WHERE tipo='INCC' ";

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

	$rules[] = "required,percentual,Percentual";

	$errors = validateFields($_POST, $rules);

	// Validar limite do percentual (0 a 5)
	$percentualLimpo = str_replace(',', '.', trim((string) $_POST['percentual']));
	if (!is_numeric($percentualLimpo) || (float) $percentualLimpo < 0 || (float) $percentualLimpo > 5) {
		$errors[] = 'O percentual deve ser um valor entre 0 e 5.';
	}




	# PREPARE DATA

	$percentualSalvar = str_replace(',', '.', trim((string) $_POST['percentual']));

	$array_data = [
		'percentual' => (float) $percentualSalvar,
		'mes'        => $_POST['mes'] !== '' ? $_POST['mes'] : null,
		'ano'        => $_POST['ano'] !== '' ? (int) $_POST['ano'] : null,
        'tipo' 		 => 'INCC',
		'aplicado'   => ($_POST['acao_reajuste'] ?? '') === 'aplicar' ? 1 : 0,
	];





	switch($_POST['action'])
	{
		case 'adicionar':
		
			if (empty($errors))
			{
				$insert = $db->insert($tables[$__TABLE__], $array_data);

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



	# APLICAR REAJUSTE NOS IMÓVEIS
	// Só aplica se o registro foi salvo com sucesso
	if (empty($errors) && $alertSuccess && ($_POST['acao_reajuste'] ?? '') === 'aplicar') {
		$percentualAplicar = (float) $percentualSalvar;
		$totalAfetados = aplicarReajusteImoveis('INCC', $percentualAplicar);

		if ($totalAfetados > 0) {
			$alertMessage = "Registro salvo e reajuste aplicado em {$totalAfetados} imóveis.";
		} else {
			$alertMessage = "Registro salvo com sucesso! Nenhum imóvel com reajuste INCC foi encontrado.";
		}
	}

}








# DELETE REG
if ($_REQUEST && isset($_REQUEST['delete']))
{
	$db->query("DELETE FROM {$tables[$__TABLE__]} WHERE id='{$id}'");
	
	# REDIRECT
	header("Location: ".HTTP_GESTOR."list/".SELF_PAG."?del=ok");
	exit;
}








# GET INF
if($id){
	$q = $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id='{$id}'");
}


if($_GET['del']=='ok'){
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}
