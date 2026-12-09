<?php

$__TABLE__ 	 	 	= 'PLANOS_ANUNCIOS';


# HEADERS
$_header['titulo'] 	= "Planos de Anúncios";
$_header['icon'] 	= 'sliders';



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
	$tipoPlano = in_array($_POST['tipo_plano'] ?? 'construtora', ['construtora', 'corretor'], true)
		? $_POST['tipo_plano']
		: 'construtora';

	$qtdEmpreendimentos = max(1, (int) ($_POST['qtd_empreendimentos'] ?? 0));

	$array_data = [
		'titulo' 				=> $_POST['titulo'],
		'tipo_plano' 			=> $tipoPlano,
		'frase' 				=> $_POST['frase'],
		'conteudo' 				=> $_POST['conteudo'],
		'status' 				=> $_POST['status'] ?? 0,
		'permitir_destaques' 	=> $_POST['permitir_destaques'] ?? 0,
		'permitir_empreendimento_adicional' => $_POST['permitir_empreendimento_adicional'] ?? 0,
		'gratuito' 				=> $_POST['gratuito'] ?? 0,
		'mais_escolhido' 		=> $_POST['mais_escolhido'] ?? 0,
		'periodo_gratuito' 		=> !empty($_POST['gratuito']) && trim((string) ($_POST['periodo_gratuito'] ?? '')) !== ''
			? max(1, min(99, (int) $_POST['periodo_gratuito']))
			: 0,
        'valor' 	        	=> normalize_br_float($_POST['valor']),
        'valor_promocional'		=> normalize_br_float($_POST['valor_promocional']),
		'qtd_empreendimentos' 	=> $qtdEmpreendimentos,
		'qtd_construtoras' 		=> max(0, (int) ($_POST['qtd_construtoras'] ?? 0)),
		'qtd_empreendimentos_total' => $qtdEmpreendimentos,
		'qtd_destaques_total' 	=> max(0, (int) ($_POST['qtd_destaques_total'] ?? 0)),
		'ordem_visibilidade' 	=> (int) ($_POST['ordem_visibilidade'] ?? 0),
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

}






# DELETE REG
if( $_REQUEST && isset($_REQUEST['delete']) )
{

	$db->query("DELETE FROM {$tables[$__TABLE__]} WHERE id='{$id}'");

	# REDIRECT
	header("Location: ".HTTP_GESTOR."list/".SELF_PAG."?del=ok");
	exit;
}


if($id){
	$q = $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id='{$id}'");
}

$qConfigPrecos = $db->get_row("SELECT valor_destaque_anuncio, valor_empreendimento_adicional FROM {$tables['CONFIG']} WHERE id='1' LIMIT 1");


if($_GET['del']=='ok'){
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}