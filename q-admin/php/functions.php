<?php
# MENU
function geraMenu() {
	global $arMenu, $acessoUser, $LIST_ACCESS_FILE;

	$_html = [];
	foreach($arMenu as $title => $var)
	{
		if($var['show'] && in_array($var['access'], $acessoUser) || $var['access']=='FULL')
		{
			$current_file = returnFilePath('admin');
			$current_menu = false;

			if (!is_null($var['file']) && ($current_file == $var['file'] || str_replace('list/', 'form/', $var['file']) == $current_file)) {
				$current_menu = true;
			}

			if (is_array($var['submenu']) && count($var['submenu']) > 0)
			{
				$submenus = array_values($var['submenu']);
				if (in_array($current_file, $submenus) || in_array(str_replace('form/', 'list/', $current_file), $submenus)) {
					$current_menu = true;
				}
			}


			if ( in_array($current_file, $LIST_ACCESS_FILE[ $var['access'] ])) {
				$current_menu = true;
			}


			$_html[] = '<li '.($current_menu ? 'class="active"' : "").'>';

			$_html[] = '<a href="'.(!is_null($var['file']) ? HTTP_GESTOR.$var['file'] : 'javascript:void(0)').'" '.(!is_null($var['file']) ? '' : 'class="dropdown"').'>';

			$_html[] =		'<span class="waypoint animation_scale animated fa fa-'.$var['icon'].'"></span>
			<span class="titulo-menu">'.$title.(!is_null($var['file']) ? '' : ' <i class="fa fa-angle-down pull-right"></i>')."</span>"; 
			
			$_html[] = '</a>';




			if ($var['submenu']) {
				$_html[] = '<ul>';
				foreach ($var['submenu'] as $submenu => $arquivo_submenu) {
					if ($current_file == $arquivo_submenu || str_replace('form/', 'list/', $current_file) == $arquivo_submenu) {
						$classSubmenu = 'class="active"';
					} else {
						$classSubmenu = '';
					}
					$_html[] = '<li '.$classSubmenu.'><a href="'.HTTP_GESTOR.$arquivo_submenu.'"><i class="fa fa-angle-right"></i> '.$submenu.'</a></li>';
				}
				$_html[] = '</ul>';
			}

			
			$_html[] = '</li>';
		}
	}
	
	return implode("\n", $_html);
}

// HEADER
function get_header_gestor() {
	global $userClass;

	$_html[] = '<!DOCTYPE>';
	$_html[] = '<html lang="pt-br">';
	$_html[] = '	<head>';
	$_html[] = '		<meta charset="utf-8" />';
	$_html[] = '		<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">';
	$_html[] = '		<meta name="robots" content="noindex,nofollow" />';
	$_html[] = '		<title>Dashboard - Direto na Planta</title>';
	$_html[] = '		<link rel="icon" href="'.ASSETS_GESTOR.'img/favicon.ico" type="image/x-icon">';
	$_html[] = '		<link rel="shortcut icon" type="image/x-icon" href="'.ASSETS_GESTOR.'img/favicon.ico">';
	$_html[] = '		<script type="text/javascript"> var HTTP_GESTOR = \''.HTTP_GESTOR.'\'</script>';
	$_html[] = '		<script type="text/javascript"> var HTTP = \''.HTTP.'\'</script>';

	$_html[] = '	
						<link rel="preconnect" href="https://fonts.googleapis.com">
						<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
						<link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;600&display=swap" rel="stylesheet">
						';
	
	$_html[] = 			style_enqueue('gestor','return');
	$_html[] = '		<script src="'.ASSETS_GESTOR.'js/jquery-3.5.1.min.js"></script>';
	$_html[] = '		<script src="'.ASSETS_GESTOR.'js/jquery-ui.min.js"></script>';
	$_html[] = ' 		<script>';
	$_html[] = ' 			(function() {';
	$_html[] = ' 				try {';
	$_html[] = ' 					if (localStorage.getItem("theme") === "dark") {';
	$_html[] = ' 						document.documentElement.classList.add("theme-dark");';
	$_html[] = ' 						document.documentElement.setAttribute("data-theme", "dark");';
	$_html[] = ' 					}';
	$_html[] = ' 				} catch (e) {}';
	$_html[] = ' 			})();';
	$_html[] = ' 		</script>';
	$_html[] = ' 		<style>';
	$_html[] = ' 			html.theme-dark,';
	$_html[] = ' 			html.theme-dark body {';
	$_html[] = ' 				background-color: #0d111d !important;';
	$_html[] = ' 			}';
	$_html[] = ' 		</style>';
	$_html[] = '	</head>';

	$_html[] = '	<body class="">';

	$_html[] = '		<nav class="navbar navbar-inverse navbar-fixed-top noPrint " role="navigation">';
	$_html[] = '			<div class="container-fluid">';
	$_html[] = '				<div class="navbar-header waypoint animation_left_d1 animated">';
	$_html[] = '  					<img src="'.ASSETS_GESTOR.'img/logo-direto-na-planta-full-light.svg" class="logo-gestor" alt="Direto na Planta">';
	$_html[] = '					<button type="button" class="navbar-toggle" data-toggle="collapse" data-target=".navbar-collapse">';
	$_html[] = '						<span class="sr-only">Toggle navigation</span>';
	$_html[] = '						<span class="icon-bar"></span>';
	$_html[] = '						<span class="icon-bar"></span>';
	$_html[] = '						<span class="icon-bar"></span>';
	$_html[] = '					</button>';
	$_html[] = '					<a class="showMenu"><i class="fa fa-bars" aria-hidden="true"></i></a>';
	$_html[] = '					<a class="navbar-brand">Dashboard - Direto na Planta</a>';
	$_html[] = '				</div>';

	$_html[] = '				<div class="navbar-collapse collapse">';
	$_html[] = '					<ul class="nav navbar-nav navbar-right waypoint animation_right_d1 animated">';
	

	// Contratos pendentes de aprovação
	$contContratosPendentes = get_contratos_pendentes_aprovacao_count();
	if ($contContratosPendentes > 0) {
		$_html[] = '					<li><a href="'.HTTP_GESTOR.'list/contratos.php?contrato_gerado=1&contrato_aprovado=0" title="Contratos sem aprovação" class="navbar-alert-link">';
		$_html[] = '						<svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="currentColor" viewBox="0 0 256 256"><path d="M96,104a8,8,0,0,1,8-8h64a8,8,0,0,1,0,16H104A8,8,0,0,1,96,104Zm8,40h64a8,8,0,0,0,0-16H104a8,8,0,0,0,0,16Zm128,48a32,32,0,0,1-32,32H88a32,32,0,0,1-32-32V64a16,16,0,0,0-32,0c0,5.74,4.83,9.62,4.88,9.66h0A8,8,0,0,1,24,88a7.89,7.89,0,0,1-4.79-1.61h0C18.05,85.54,8,77.61,8,64A32,32,0,0,1,40,32H176a32,32,0,0,1,32,32V168h8a8,8,0,0,1,4.8,1.6C222,170.46,232,178.39,232,192ZM96.26,173.48A8.07,8.07,0,0,1,104,168h88V64a16,16,0,0,0-16-16H67.69A31.71,31.71,0,0,1,72,64V192a16,16,0,0,0,32,0c0-5.74-4.83-9.62-4.88-9.66A7.82,7.82,0,0,1,96.26,173.48ZM216,192a12.58,12.58,0,0,0-3.23-8h-94a26.92,26.92,0,0,1,1.21,8,31.82,31.82,0,0,1-4.29,16H200A16,16,0,0,0,216,192Z"></path></svg>';
		$_html[] = '						<span class="navbar-badge">'.$contContratosPendentes.'</span>';
		$_html[] = '					</a></li>';
	}

	// Faturas pendentes de geração
	$contFaturasPendentes = get_faturas_pendentes_geracao_count();
	if ($contFaturasPendentes > 0) {
		$_html[] = '					<li><a href="'.HTTP_GESTOR.'list/financeiro.php?faturas=gerar_fatura" title="Faturas pendentes de geração" class="navbar-alert-link">';
		$_html[] = '						<svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="currentColor" viewBox="0 0 256 256"><path d="M28,128a8,8,0,0,1,0-16H56a8,8,0,0,0,0-16H40a24,24,0,0,1,0-48,8,8,0,0,1,16,0h8a8,8,0,0,1,0,16H40a8,8,0,0,0,0,16H56a24,24,0,0,1,0,48,8,8,0,0,1-16,0ZM232,56V192a16,16,0,0,1-16,16H40a16,16,0,0,1-16-16V152a8,8,0,0,1,16,0v40H160V160H80a8,8,0,0,1,0-16h80V112H104a8,8,0,0,1,0-16H216V64H96a8,8,0,0,1,0-16H224A8,8,0,0,1,232,56Zm-56,88h40V112H176Zm40,48V160H176v32Z"></path></svg>';
		$_html[] = '						<span class="navbar-badge">'.$contFaturasPendentes.'</span>';
		$_html[] = '					</a></li>';
	}


	$_html[] = '						<li><a class="toggle-theme" title="Trocar tema"><i class="fa fa-moon-o"></i></a></li>';
	$_html[] = '						<li><a><i class="fa fa-user-o"></i> '.$userClass->getAutor().'</a></li>';
	$_html[] = '						<li><a href="'.HTTP.'" target="_blank"><i class="fa fa-file-text-o"></i> Visualizar Site</a></li>';
	$_html[] = '						<li><a href="'.HTTP_GESTOR.'sair.php"><i class="fa fa-sign-out"></i> Sair</a></li>';
	$_html[] = '					</ul>';
	$_html[] = '				</div>';
	$_html[] = '			</div>';
	$_html[] = '		</nav>';

	$_html[] = '		<div class="container-fluid">';
	$_html[] = '			<div class="row">';
	$_html[] = '				<aside id="sidebar" class="col-sm-3 col-md-2 noPrint waypoint animation_left animated" role="sidebar">';
	$_html[] = '					<nav class="waypoint animation_left_d1 animated">';
	$_html[] = '						<ul class="nav nav-sidebar">';
	$_html[] = 								geraMenu();
	$_html[] = '						</ul>';
	$_html[] = '					</nav>';
	$_html[] = '					';
	
	$_html[] = '				</aside>';
	$_html[] = '				<div id="main" class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 waypoint animation_bottom animated">';
	
	
	echo implode("\n",$_html);
}

// FOOTER
function get_footer_gestor() {

	$_html[] = '					<footer class="titulo-menu">';
	$_html[] = '						<a title="QUAX" target="_blank" href="https://quax.com.br">
											<b>QUAX</b>
										</a> &copy; '.date("Y").' . V.4<br>
										Todos os Direitos Reservados.';
	$_html[] = '					</footer>';

	$_html[] = '				</div>'; // MAIN
	$_html[] = '			</div>'; // ROW
	$_html[] = '		</div>'; // CONTAINER
	
	$_html[] = 			javascript_enqueue('gestor','return');
	$_html[] = '	</body>';
	$_html[] = '</html>';
	
	echo implode("\n",$_html);
}

// TITULO
function get_barra_header() {
	global $_header;

	$_html[] = '<h1 class="page-header"><span class="waypoint animation_scale animated fa fa-'.$_header['icon'].'"></span>'.$_header['titulo'].'</h1>';

	$_html[] = NotifyMessage();
	$_html[] = NotiyMessageForm();
	
	echo implode("\n",$_html);
}

// MENSAGENS DE NOTIFICAÇÃO
function NotifyMessage() {
	global $alertSuccess, $alertFail, $alertMessage;

	if($alertSuccess==true) return '<div class="alert alert-success show waypoint animation_right_d1 animated"><button type="button" class="close" data-dismiss="alert">&times;</button><span class="glyphicon glyphicon-ok"></span> '.$alertMessage.'</div>';
	elseif($alertFail==true) return '<div class="alert alert-danger show waypoint animation_right_d1 animated"><button type="button" class="close" data-dismiss="alert">&times;</button><span class="glyphicon glyphicon-remove"></span> '.$alertMessage.'</div>';
}

function NotiyMessageForm() {
	global $errors;
	
	if(!empty($errors)) {
		$_html[] = '<div class="alert alert-danger show waypoint animation_right_d1 animated"><button type="button" class="close" data-dismiss="alert">&times;</button><strong>Campos Obrigatórios</strong><ul>';
		foreach ($errors as $error) $_html[] = "<li>$error</li>\n";
		$_html[] = '</ul></div>';
		
		return implode("\n",$_html);	
	}
}

// ÚLTIMO ACESSO
function get_last_acess($id, $data=true, $contador=true) {
	global $db, $tables;
	
	$_html = [];

	if($data && $id)
	{
		$query = $db->get_row("SELECT data_acesso FROM {$tables['ACESSOS']} WHERE id_usuario='{$id}' ORDER BY data_acesso DESC");

		if($query)
		{
			$data = explode(" ", $query->data_acesso);
		
			$_html[] = implode("/",array_reverse(explode("-",$data[0]))).' - '.substr($data[1], 0, -3);
		}
	}
	
	if($contador && $id)
	{
		$query = $db->get_var("SELECT COUNT(id) FROM {$tables['ACESSOS']} WHERE id_usuario='{$id}'");

		if( $query > 0 )
		{
			if($data) $_html[] = '('.$query.')';
			else $_html[] = $query;
		}
	}
	
	if( count($_html ?? []) > 0) return implode(" ", $_html);
	else return '-';
}

// THUMBS PADRÕES
function get_thumbs($id_galeria, $tabela, $local, $categoria=null) {
	global $db, $tables;

	$query = $db->get_results("SELECT * FROM ".$tables[strtoupper($tabela)]." WHERE id_galeria='{$id_galeria}'".($categoria != null ? " AND categoria='{$categoria}'" : false)." ORDER BY ordem ASC");
	
	if($query) {
		foreach($query as $rs) $_html[] = '<div id="thumb" class="col-xs-6 col-sm-4 col-md-3 col-lg-2">
												<div class="thumbnail" data-thumb-id="'.$rs->id.'"'.($categoria != null ? ' data-thumb-categoria="'.$categoria.'"' : false).' data-thumb-id-galeria="'.$rs->id_galeria.'">
													<a href="'.$local.'lg-'.$rs->arquivo.'" '.($rs->legenda ? 'data-title="'.$rs->legenda.'"' : false).' data-lightbox="'.($categoria != null ? $categoria : 'galeria').'">
														<img src="'.$local.'tb-'.$rs->arquivo.'" />
													</a>
													<div class="caption">
														<div class="pull-left">
															<a class="ativar'.($rs->ativo ? ' ativo' : ' desativo').'" title="Ativar/Desativar"><span class="fa fa-check"></span></a>
															<a class="legenda'.($rs->legenda ? ' ativo' : ' desativo').'" data-toggle="modal" data-target="#modal-legenda" title="Legenda"><span class="fa fa-comment-o"></span></a>
															<a class="capa'.($rs->capa ? ' ativo' : ' desativo').'" title="Destaque"><span class="fa fa-star"></span></a>
															<a class="del" title="Excluir"><span class="fa fa-trash"></span></a>
															<a class="rotate" title="Rotacionar"><span class="glyphicon glyphicon-refresh"></span></a>
														</div>
														<div class="pull-right">
															<label><input class="checkbox" type="checkbox" name="imagens[]" value="'.$rs->id.'" ></label>
														</div>
													</div>
												</div>
											</div>';

		return implode("\n",$_html);
	}
}




function returnFilePath($location = 'home') {
	if ($location == 'home') {
		$shift_num = SHIFT_NUM;
	} elseif ($location == 'admin') {
		$shift_num = (SHIFT_NUM + 1);
	}

	$this_path  = pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_DIRNAME);
	$this_file  = pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME);
	$full_path  = $this_path . '/' . $this_file;
	$path_array = explode("/", $full_path);
	$path_array = removeBlankElement($path_array);

	for ($i = 0; $i < $shift_num; $i++) {
	    array_shift($path_array);
	}

    return implode("/", $path_array);
}


function del_file_webp($file){
	$arquivo_webp = altera_ext_webp($file);
	@unlink($arquivo_webp);
}

function btn_edit($id, $link=null){

	if( is_null($link) )
		$PAG = SELF_PAG;
	else
		$PAG = $link;

	$separator = (strpos($PAG, '?') !== false) ? '&' : '?';

	echo '<a class="btn unlocked" href="'.HTTP_GESTOR.'form/'.$PAG.$separator.'id='.$id.'" title="Editar"><img src="'.ASSETS_GESTOR.'img/edit.svg"></a>';
}

function btn_delete($id, $link=null){

	if( is_null($link) )
		$PAG = SELF_PAG;
	else
		$PAG = $link;
	
	echo '<a class="btn unlocked btn-delete deletar" href="'.HTTP_GESTOR.'list/'.$PAG.'?id='.$id.'&delete=1" title="Excluir"><img src="'.ASSETS_GESTOR.'img/trash.svg"></a>';
}

function btn_add($link=null){

	if( is_null($link) )
		$PAG = SELF_PAG;
	else
		$PAG = $link;

	echo '<a class="btn btn-sm btn-primary" href="'.HTTP_GESTOR.'form/'.$PAG.'"><span class="fa fa-plus"></span> Adicionar Novo</a>';
}

function btn_back($link=null){

	if( is_null($link) )
		$PAG = SELF_PAG;
	else
		$PAG = $link;

	echo '<a class="btn btn-sm btn-default" href="'.HTTP_GESTOR.'list/'.$PAG.'"><span class="fa fa-chevron-left"></span> Voltar</a>';
}

function btn_save($text="Salvar"){
	echo '<button class="btn btn-sm btn-success" type="submit" name="submit"><span class="fa fa-check"></span> '.$text.'</button>';
}

function btn_delete_form($id){
	global $categoriaUser;

	if (strtolower(trim((string) $categoriaUser)) !== 'master') {
		return;
	}

	echo '<a class="btn btn-sm btn-danger deletar" href="'.HTTP_GESTOR.'list/'.SELF_PAG.'?id='.$id.'&delete=1"><span class="fa fa-trash"></span> Deletar</a>';
}

function btn_delete_check(){
	echo '<a class="btn btn-danger deletar-check" href=""><img src="'.ASSETS_GESTOR.'img/trash.svg"></a>';
}

function btn_view_site($link){
	echo '<a target="_blank" class="btn btn-sm btn-default hidden-xs" href="'.$link.'"><span class="fa fa-file-text-o"></span> Ver no site</a>';
}

function btn_preview_draft($link){
	echo '<a target="_blank" class="btn btn-sm btn-warning hidden-xs" href="'.$link.'"><span class="fa fa-eye"></span> Visualizar Rascunho</a>';
}

function btn_resend_welcome_email($link, $text = 'Enviar e-mail de acesso'){
	echo '<a href="'.$link.'" class="btn btn-sm btn-primary hidden-xs btn-resend-welcome-email"><span class="fa fa-envelope"></span> '.e($text).'</a>';
}

function btn_send_contract_acceptance_link($link, $text = 'Enviar link de aceite'){
	echo '<a href="'.$link.'" class="btn btn-sm btn-xs mb10 is-opacityless btn-primary hidden-xs btn-send-contract-acceptance-link"><span class="fa fa-paper-plane"></span> '.e($text).'</a>';
}

function btn_sort(){
	echo '<td class="unlocked drag-order text-center"><img class="btn unlocked" src="'.ASSETS_GESTOR.'img/sort.svg" title="Arraste para ordenar"></td>';
}

if (!function_exists('buildContractDueDateGestor')) {
	function buildContractDueDateGestor(int $diaVencimento): string {
		$diaVencimento = max(1, min(31, $diaVencimento));
		$hoje = new DateTimeImmutable('today');
		$diaAtual = (int) $hoje->format('j');
		$base = $diaVencimento < $diaAtual ? $hoje->modify('first day of next month') : $hoje;
		$ano  = (int) $base->format('Y');
		$mes  = (int) $base->format('n');
		$ultimoDia = (int) $base->format('t');
		$diaFinal  = min($diaVencimento, $ultimoDia);

		return sprintf('%02d/%02d/%04d', $diaFinal, $mes, $ano);
	}
}

if (!function_exists('gerarContratoConstrutora')) {
	function gerarContratoConstrutora(int $idConstrutora, array $opcoes = []): array {
		global $db, $tables, $idUser, $nomeUser, $userClass;

		$tipoContratante = strtolower(trim((string) ($opcoes['tipo_contratante'] ?? 'construtora')));
		$tipoContratante = $tipoContratante === 'corretor' ? 'corretor' : 'construtora';
		$idConta = (int) ($opcoes['id_conta'] ?? 0);
		$idConstrutora = (int) $idConstrutora;

		if ($tipoContratante === 'corretor' && $idConta <= 0) {
			return ['status' => false, 'message' => 'Conta Corretor inválida.', 'code' => 'conta_invalida'];
		}

		if ($tipoContratante === 'construtora' && $idConstrutora <= 0) {
			return ['status' => false, 'message' => 'Construtora inválida.', 'code' => 'construtora_invalida'];
		}

		$modo = strtolower(trim((string) ($opcoes['modo'] ?? 'manual')));
		$descricaoHistorico = (string) ($opcoes['descricao_historico'] ?? 'Novo contrato gerado a partir do modelo ativo.');
		$registrarHistoricoFinanceiro = !empty($opcoes['registrar_historico_financeiro']);

		$usuarioNome = trim((string) ($opcoes['usuario_nome'] ?? ''));
		if ($usuarioNome === '') {
			$usuarioNome = trim((string) ($nomeUser ?? ''));
		}
		if ($usuarioNome === '' && isset($userClass) && method_exists($userClass, 'getAutor')) {
			$usuarioNome = trim((string) $userClass->getAutor());
		}

		$usuarioId = array_key_exists('usuario_id', $opcoes)
			? ((int) $opcoes['usuario_id'] ?: null)
			: ((int) ($idUser ?? 0) ?: null);

		if ($tipoContratante === 'corretor') {
			$qConta = $db->get_row("SELECT ac.*, up.nome AS portal_nome, up.email AS portal_email, ci.nome AS cidade_nome
				FROM {$tables['ANUNCIANTE_CONTAS']} AS ac
				LEFT JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu ON acu.id_conta = ac.id AND acu.status = 1
				LEFT JOIN {$tables['USUARIOS_PORTAL']} AS up ON up.id = acu.id_usuario
				LEFT JOIN {$tables['CIDADES']} AS ci ON ci.id = ac.cidade
				WHERE ac.id = '{$idConta}' AND ac.tipo_conta = 'corretor' LIMIT 1");

			if (!$qConta) {
				return ['status' => false, 'message' => 'Conta Corretor não encontrada.', 'code' => 'conta_nao_encontrada'];
			}

			$qConstrutora = (object) [
				'id' => 0,
				'razao_social' => (string) ($qConta->razao_social ?: $qConta->nome),
				'nome_fantasia' => (string) ($qConta->nome_fantasia ?? ''),
				'nome_responsavel' => (string) ($qConta->nome_responsavel ?: $qConta->nome),
				'cargo' => (string) ($qConta->cargo ?? 'Corretor'),
				'cnpj' => (string) ($qConta->cnpj ?? ''),
				'ie' => (string) ($qConta->ie ?? ''),
				'email' => (string) ($qConta->portal_email ?? ''),
				'telefone_comercial' => (string) ($qConta->telefone_comercial ?? ''),
				'celular' => (string) ($qConta->celular ?? ''),
				'endereco' => (string) ($qConta->endereco ?? ''),
				'numero' => (string) ($qConta->numero ?? ''),
				'complemento' => (string) ($qConta->complemento ?? ''),
				'bairro' => (string) ($qConta->bairro ?? ''),
				'cidade' => (int) ($qConta->cidade ?? 0),
				'cidade_nome' => (string) ($qConta->cidade_nome ?? ''),
				'uf' => (string) ($qConta->uf ?? ''),
				'cep' => (string) ($qConta->cep ?? ''),
				'id_plano' => (int) ($qConta->id_plano ?? 0),
				'qtd_anuncios_destaques' => 0,
				'qtd_anuncios_destaques_bonus' => 0,
				'qtd_empreendimentos_adicionais' => 0,
				'dia_vencimento' => (int) ($qConta->dia_vencimento ?? 10),
			];
		} else {
			$qConstrutora = $db->get_row("SELECT c.*, ci.nome AS cidade_nome FROM {$tables['CONSTRUTORAS']} c LEFT JOIN {$tables['CIDADES']} ci ON ci.id = c.cidade WHERE c.id = '{$idConstrutora}' LIMIT 1");
			if (!$qConstrutora) {
				return ['status' => false, 'message' => 'Construtora não encontrada.', 'code' => 'construtora_nao_encontrada'];
			}
		}

		$qPlano = null;
		if (!empty($qConstrutora->id_plano)) {
			$qPlano = $db->get_row("SELECT id, titulo, valor, valor_promocional, qtd_empreendimentos, qtd_empreendimentos_total, qtd_destaques_total, permitir_destaques, gratuito, periodo_gratuito FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '" . (int) $qConstrutora->id_plano . "' LIMIT 1");
		}

		$qConfigPrecos = $db->get_row("SELECT valor_destaque_anuncio, valor_empreendimento_adicional FROM {$tables['CONFIG']} WHERE id = 1 LIMIT 1");
		
		$qModelo = $db->get_row("SELECT id, titulo, conteudo FROM {$tables['CONTRATOS']} WHERE status = 1 ORDER BY id DESC LIMIT 1");
		
		if (!$qModelo) {
			return ['status' => false, 'message' => 'Nenhum modelo de contrato ativo foi encontrado.', 'code' => 'modelo_inativo'];
		}

		$cidadeNome = !empty($qConstrutora->cidade_nome) ? (string) $qConstrutora->cidade_nome : get_cidade_nome((int) ($qConstrutora->cidade ?? 0));

		$valorPlanoBase = 0.0;
		$planoGratuito = $qPlano && (int) ($qPlano->gratuito ?? 0) === 1;
		if ($qPlano) {
			$valorPromocional = (float) ($qPlano->valor_promocional ?? 0);
			$valorPlanoBase = $valorPromocional > 0 ? $valorPromocional : (float) ($qPlano->valor ?? 0);
			if ($planoGratuito) {
				$valorPlanoBase = 0.0;
			}
		}

		$qtdDestaquesContratados = max(0, (int) ($qConstrutora->qtd_anuncios_destaques ?? 0));
		$qtdDestaquesBonificados = max(0, (int) ($qConstrutora->qtd_anuncios_destaques_bonus ?? 0));
		$qtdDestaquesCobrados = $planoGratuito ? 0 : max($qtdDestaquesContratados - $qtdDestaquesBonificados, 0);
		$qtdEmpreendimentosAdicionais = max(0, (int) ($qConstrutora->qtd_empreendimentos_adicionais ?? 0));

		$valorDestaqueUnitario = (float) ($qConfigPrecos->valor_destaque_anuncio ?? 0);
		$valorEmpreendimentoAdicionalUnitario = (float) ($qConfigPrecos->valor_empreendimento_adicional ?? 0);

		$valorTotalDestaques = $qtdDestaquesCobrados * $valorDestaqueUnitario;
		$valorTotalEmpreendimentosAdicionais = $qtdEmpreendimentosAdicionais * $valorEmpreendimentoAdicionalUnitario;
		$valorMensalFinal = $valorPlanoBase + $valorTotalDestaques + $valorTotalEmpreendimentosAdicionais;
		$valorMensalPlano = number_format($valorMensalFinal, 2, ',', '.');

		$empreendimentosCadastrados = $tipoContratante === 'corretor'
			? (int) ($qPlano->qtd_empreendimentos_total ?? 0)
			: (!empty($qPlano->qtd_empreendimentos) ? (int) $qPlano->qtd_empreendimentos : 0);
		if ($tipoContratante === 'corretor') {
			$qtdDestaquesContratados = max(0, (int) ($qPlano->qtd_destaques_total ?? 0));
			$qtdDestaquesBonificados = $planoGratuito ? $qtdDestaquesContratados : 0;
			$qtdDestaquesCobrados = $planoGratuito ? 0 : $qtdDestaquesContratados;
			$valorTotalDestaques = $qtdDestaquesCobrados * $valorDestaqueUnitario;
			$valorPlanoBase = 0.0;
			$valorMensalFinal = 0.0;
			$valorMensalPlano = '0,00';
		}
		$dataVencimento = !$planoGratuito && !empty($qConstrutora->dia_vencimento)
			? buildContractDueDateGestor((int) $qConstrutora->dia_vencimento)
			: '';

		$dadosContrato = [
			'razao_social' => (string) ($qConstrutora->razao_social ?? ''),
			'nome_fantasia' => (string) ($qConstrutora->nome_fantasia ?? ''),
			'nome_responsavel' => (string) ($qConstrutora->nome_responsavel ?? ''),
			'cargo' => (string) ($qConstrutora->cargo ?? ''),
			'plano_contratado' => (string) ($qPlano->titulo ?? ''),
			'valor_mensal' => $valorMensalPlano,
			'empreendimentos_cadastrados' => (string) $empreendimentosCadastrados,
			'destaques_contratados' => (string) $qtdDestaquesContratados,
			'destaques_bonificados' => (string) $qtdDestaquesBonificados,
			'destaques_cobrados' => (string) $qtdDestaquesCobrados,
			'empreendimentos_adicionais' => (string) $qtdEmpreendimentosAdicionais,
			'valor_plano' => normalize_br_float($valorPlanoBase),
			'valor_plano_base' => normalize_br_float($valorPlanoBase),
			'valor_total_destaques' => normalize_br_float($valorTotalDestaques),
			'valor_total_empreendimentos_adicionais' => normalize_br_float($valorTotalEmpreendimentosAdicionais),
			'valor_total_mensal' => normalize_br_float($valorMensalFinal),
			'data_vencimento' => $dataVencimento,
			'cnpj' => formata_cpf_cnpj(only_number((string) ($qConstrutora->cnpj ?? ''))),
			'ie' => (string) ($qConstrutora->ie ?? ''),
			'email' => (string) ($qConstrutora->email ?? ''),
			'telefone_comercial' => (string) ($qConstrutora->telefone_comercial ?? ''),
			'celular' => (string) ($qConstrutora->celular ?? ''),
			'endereco' => (string) ($qConstrutora->endereco ?? ''),
			'numero' => (string) ($qConstrutora->numero ?? ''),
			'complemento' => (string) ($qConstrutora->complemento ?? ''),
			'bairro' => (string) ($qConstrutora->bairro ?? ''),
			'cidade' => $cidadeNome,
			'uf' => strtoupper((string) ($qConstrutora->uf ?? '')),
			'cep' => (string) ($qConstrutora->cep ?? ''),
			'data_geracao' => data(date('Y-m-d H:i:s'), 'd/m/Y H:i'),
		];

		$valorMensalBanco = (string) ($dadosContrato['valor_mensal'] ?? '');
		$planoDisplay = buildContractPlanPresentation($dadosContrato, $qPlano);
		$dadosContrato = array_merge($dadosContrato, $planoDisplay);

		$dadosContratoConteudo = $dadosContrato;
		$dadosContratoConteudo['plano_contratado'] = (string) ($planoDisplay['plano_contratado_texto'] ?? $dadosContrato['plano_contratado']);
		$dadosContratoConteudo['valor_mensal'] = (string) ($planoDisplay['valor_mensal_texto'] ?? $dadosContrato['valor_mensal']);
		$valorPlanoNumero = (float) str_replace(',', '.', str_replace('.', '', (string) ($dadosContrato['valor_plano'] ?? $dadosContrato['valor_plano_base'] ?? 0)));
		$dadosContratoConteudo['valor_plano'] = 'R$ ' . number_format($valorPlanoNumero, 2, ',', '.');

		// Plano gratuito: não mostrar data de vencimento nos placeholders
		if (!empty($planoDisplay['is_promocional'])) {
			$dadosContratoConteudo['data_vencimento'] = '-';
		}

		if ((int) ($qConstrutora->id_plano ?? 0) === 1) {
			$valorMensalBanco = 'Gratuito';
		}

		$cadastroIp = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

		$insertData = [
			'titulo' => (string) $qModelo->titulo,
			'tipo_contratante' => $tipoContratante,
			'razao_social' => $dadosContrato['razao_social'],
			'nome_fantasia' => $dadosContrato['nome_fantasia'],
			'nome_responsavel' => $dadosContrato['nome_responsavel'],
			'cargo' => $dadosContrato['cargo'],
			'plano_contratado' => $dadosContrato['plano_contratado'],
			'valor_mensal' => $valorMensalBanco,
			'empreendimentos_cadastrados' => $dadosContrato['empreendimentos_cadastrados'],
			'destaques_contratados' => $dadosContrato['destaques_contratados'],
			'qtd_anuncios_destaques_bonus' => (int) $qtdDestaquesBonificados,
			'qtd_anuncios_destaques_cobrados' => (int) $qtdDestaquesCobrados,
			'qtd_empreendimentos_adicionais' => (int) $qtdEmpreendimentosAdicionais,
			'valor_plano_base' => normalize_br_float($valorPlanoBase),
			'valor_total_destaques' => normalize_br_float($valorTotalDestaques),
			'valor_total_empreendimentos_adicionais' => normalize_br_float($valorTotalEmpreendimentosAdicionais),
			'valor_total_mensal' => normalize_br_float($valorMensalFinal),
			'data_vencimento' => $dadosContrato['data_vencimento'],
			'assinado' => 0,
			'cnpj' => $dadosContrato['cnpj'],
			'ie' => $dadosContrato['ie'],
			'email' => $dadosContrato['email'],
			'telefone_comercial' => $dadosContrato['telefone_comercial'],
			'celular' => $dadosContrato['celular'],
			'endereco' => $dadosContrato['endereco'],
			'numero' => $dadosContrato['numero'],
			'complemento' => $dadosContrato['complemento'],
			'bairro' => $dadosContrato['bairro'],
			'cidade' => $dadosContrato['cidade'],
			'uf' => $dadosContrato['uf'],
			'cep' => $dadosContrato['cep'],
			'cadastro_ip' => $cadastroIp,
			'cadastro_usuario' => $usuarioNome,
			'conteudo' => '',
		];

		if ($tipoContratante === 'corretor') {
			$insertData['id_conta'] = $idConta;
		} else {
			$insertData['id_construtora'] = $idConstrutora;
		}

		if ($usuarioId !== null && $usuarioId > 0) {
			$insertData['cadastro_id_usuario'] = $usuarioId;
		}

		try {
			$insert = $db->insert($tables['CONSTRUTORAS_CONTRATOS'], $insertData);
		} catch (mysqli_sql_exception $exception) {
			error_log(sprintf(
				'Falha ao inserir contrato (%s, construtora %d, conta %d): %s',
				$tipoContratante,
				$idConstrutora,
				$idConta,
				$exception->getMessage()
			));

			return [
				'status' => false,
				'message' => $modo === 'automatico'
					? 'Não foi possível gerar o novo contrato automático.'
					: 'Não foi possível gerar o contrato.',
				'code' => 'insert_falhou',
			];
		}

		if (!$insert) {
			$mensagem = $modo === 'automatico'
				? 'Não foi possível gerar o novo contrato automático.'
				: 'Não foi possível gerar o contrato.';
			return ['status' => false, 'message' => $mensagem, 'code' => 'insert_falhou'];
		}

		$idContratoGerado = (int) $db->lastInsertId();
		$conteudoContrato = renderTemplatePlaceholders((string) $qModelo->conteudo, $dadosContratoConteudo);
		$dataGeracaoContrato = date('Y-m-d H:i:s');
		$nomeArquivoPdf = buildContractPdfFileName((string) ($qConstrutora->nome_fantasia ?? $qConstrutora->razao_social ?? ''), $idContratoGerado, $dataGeracaoContrato);
		$arquivoPdfFisico = ROOT_UPLOADS_CONTRACTS . $nomeArquivoPdf;

		if (!is_dir(ROOT_UPLOADS_CONTRACTS)) {
			@mkdir(ROOT_UPLOADS_CONTRACTS, 0777, true);
		}

		$pdfGerado = saveContractPdfFile(
			$dadosContrato,
			$conteudoContrato,
			$arquivoPdfFisico,
			ASSETS_GESTOR . 'img/logo-direto-na-planta-full.svg',
			data(date('Y-m-d H:i:s'), 'd/m/Y'),
			data(date('Y-m-d H:i:s'), 'H:i')
		);

		if (!$pdfGerado) {
			$mensagem = $modo === 'automatico'
				? 'Contrato automático gerado, mas não foi possível salvar o PDF.'
				: 'Contrato gerado, mas não foi possível salvar o PDF.';
			return ['status' => false, 'message' => $mensagem, 'code' => 'pdf_falhou', 'id_contrato' => $idContratoGerado];
		}

		$db->query("UPDATE {$tables['CONSTRUTORAS_CONTRATOS']} SET arquivo_pdf = '" . $db->escape($nomeArquivoPdf) . "' WHERE id = '" . $idContratoGerado . "' LIMIT 1");

		if ($tipoContratante === 'construtora' || $idConta > 0) {
			registrar_historico_anunciante(
				$tipoContratante === 'construtora' ? $idConstrutora : 0,
				$tipoContratante === 'corretor' ? $idConta : 0,
				'contrato_gerado',
				'Contrato gerado',
				$descricaoHistorico,
				[
					'id_contrato' => $idContratoGerado,
					'titulo_contrato' => (string) $insertData['titulo'],
				],
				$usuarioId
			);
		}

		if ($tipoContratante === 'construtora' && $registrarHistoricoFinanceiro && function_exists('registrar_historico_financeiro_construtora')) {
			registrar_historico_financeiro_construtora(
				$idConstrutora,
				'contrato_gerado_automatico',
				'Contrato gerado automaticamente',
				'Um novo contrato foi gerado automaticamente após alteração de plano/destaques no financeiro.',
				[
					'id_contrato' => $idContratoGerado,
					'titulo_contrato' => (string) $insertData['titulo'],
				],
				$usuarioId,
				null
			);
		}

		return [
			'status' => true,
			'id_contrato' => $idContratoGerado,
			'message' => $modo === 'automatico' ? 'Novo contrato gerado automaticamente.' : 'Contrato gerado com sucesso!',
			'code' => 'ok',
		];
	}
}


/**
 * Monta a célula <td> da tabela com o switch de status ou o texto de status.
 *
 * @param array $table_config  Configuração da tabela (ex.: ['show_status_switch' => true])
 * @param object $rs           Registro atual (precisa ter as propriedades 'status' e 'id')
 * @return string              HTML da célula <td>
 */
function table_td_status($table_config, $rs)
{
    $html = "<td>";

    if (!empty($table_config['show_status_switch']) && $table_config['show_status_switch']) {
		ob_start();
        get_checkbox_switch_table('status', $rs->status, $rs->id);
		$html .= ob_get_clean();
    } else {
		$html .= get_status($rs->status);
    }

    $html .= "</td>";

    return $html;
}


function btn_add_item($id_pai, $page, $id_avo=null){

	if($id_avo) $param = '&id_avo='.$id_avo;

	echo '<a class="btn btn-sm btn-primary" href="'.HTTP_GESTOR.'form/'.$page.'?id_pai='.$id_pai.$param.'"><span class="fa fa-plus"></span> Adicionar Novo</a>';
}

function btn_edit_item($id_pai, $id_item, $page, $id_avo=null){

	if($id_avo) $param = '&id_avo='.$id_avo;

	echo '<a class="btn unlocked" href="'.HTTP_GESTOR.'form/'.$page.'?id='.$id_item.'&id_pai='.$id_pai.$param.'">
			<img src="'.ASSETS_GESTOR.'img/edit.svg"></a>';
}

function btn_back_item($id_pai, $page, $tab=null, $id_avo=null){

	$param = [];

	if($tab) 	$param[] = 'tab='.$tab;
	if($id_avo) $param[] = 'id_pai='.$id_avo;

	$url = implode('&', $param); 

	echo '<a class="btn btn-sm btn-default" href="'.HTTP_GESTOR.'form/'.$page.'?id='.$id_pai.'&'.$url.'"><span class="fa fa-chevron-left"></span> Voltar</a>';
}

function btn_delete_item($id_pai, $id_item, $param, $tab=null, $id_avo=null){

	if($id_avo) $url = '&id_pai='.$id_avo;

	echo '<a class="btn unlocked deletar" href="'.HTTP_GESTOR.'form/'.SELF_PAG.'?id='.$id_pai.'&'.$param.'='.$id_item.'&tab='.$tab.$url.'">
			<img src="'.ASSETS_GESTOR.'img/trash.svg"></a>';
}

function btn_delete_form_item($id_pai, $id_item, $tab=null, $id_avo=null){

	if($id_avo) $param = '&id_avo='.$id_avo;

	echo '<a class="btn btn-sm btn-danger deletar" href="'.HTTP_GESTOR.'form/'.SELF_PAG.'?id='.$id_item.'&id_pai='.$id_pai.'&tab='.$tab.$param.'&delete=1"><span class="fa fa-trash"></span> Deletar</a>';
}

function count_results($count){
	echo '<div class="cont">Total de Registro(s): '.$count.'</div>';
}

function table_th_check(){
	echo '<th class="text-center" data-sorter="false"><input type="checkbox" value="all" id="select-all" class="input-check-table"></th>';
}

function table_td_check($id){
	echo '<td class="text-center"><input type="checkbox" value="'.$id.'" class="input-check-table"></td>';
}


function deleteImg($id, $TABLE, $field, $ROOT=ROOT_UPLOADS_IMG){
	global $db, $tables;

	$IMG = $db->get_var("SELECT `{$field}` FROM {$tables[$TABLE]} WHERE id = '{$id}'");

	if( $IMG )
	{
		# DELETE FILE MAIN
		@unlink($ROOT.$IMG);
		@unlink($ROOT.'tb-'.$IMG);

		$IMG_JPG = str_replace('webp', 'jpg', $IMG);
		$IMG_PNG = str_replace('webp', 'png', $IMG);

		# DELETE FILE JPG EXTRA
		@unlink($ROOT.$IMG_JPG);
		@unlink($ROOT.'tb-'.$IMG_JPG);

		# DELETE FILE PNG EXTRA
		@unlink($ROOT.$IMG_PNG);
		@unlink($ROOT.'tb-'.$IMG_PNG);
	}
}

function deleteFile($id, $TABLE, $field, $ROOT=ROOT_ARQUIVOS){
	global $db, $tables;

	$FILE = $db->get_var("SELECT {$field} FROM {$tables[$TABLE]} WHERE id = '{$id}'");

	# DELETE FILE MAIN
	if( $FILE )	@unlink($ROOT.$FILE);
}


function getConstrutorasPeriodoGratuitoProximoWhere(): string {
	global $tables;

	return "
		AND c.status = 1
		AND c.id_plano = 1
		AND c.nao_desativar_apos_periodo_gratuito = 0
		AND EXISTS (
			SELECT 1
			FROM {$tables['PLANOS_ANUNCIOS']} p
			INNER JOIN {$tables['CONSTRUTORAS_CONTRATOS']} cc ON cc.id_construtora = c.id
			WHERE p.id = c.id_plano
			  AND p.gratuito = 1
			  AND p.periodo_gratuito > 0
			  AND cc.assinado_em IS NOT NULL
			  AND cc.assinado_em <> '0000-00-00 00:00:00'
			  AND DATE_ADD(cc.assinado_em, INTERVAL (p.periodo_gratuito * 30) DAY) > NOW()
			  AND DATE_ADD(cc.assinado_em, INTERVAL (p.periodo_gratuito * 30) DAY) <= DATE_ADD(NOW(), INTERVAL 10 DAY)
		)
		AND (
			EXISTS (
				SELECT 1
				FROM {$tables['EMPREENDIMENTOS']} e
				WHERE e.id_construtora = c.id
				  AND e.status = 1
			)
			OR EXISTS (
				SELECT 1
				FROM {$tables['IMOVEIS']} i
				INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
				WHERE e.id_construtora = c.id
				  AND i.status = 1
			)
		)
	";
}

function getConstrutorasConteudoDesativadoWhere(): string {
	global $tables;

	return "
		AND (
			EXISTS (
				SELECT 1
				FROM {$tables['EMPREENDIMENTOS']} e
				WHERE e.id_construtora = c.id
			)
			OR EXISTS (
				SELECT 1
				FROM {$tables['IMOVEIS']} i
				INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
				WHERE e.id_construtora = c.id
			)
		)
		AND NOT EXISTS (
			SELECT 1
			FROM {$tables['EMPREENDIMENTOS']} e
			WHERE e.id_construtora = c.id
			  AND e.status <> 0
		)
		AND NOT EXISTS (
			SELECT 1
			FROM {$tables['IMOVEIS']} i
			INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
			WHERE e.id_construtora = c.id
			  AND i.status <> 0
		)
	";
}

function getSituacaoConteudoConstrutoraOptions($selected = '', string $returnType = 'value'): string {
	$options = [
		'periodo_gratuito_10_dias' => 'Fundador: desativa em até 10 dias',
		'conteudo_desativado' => 'Empreendimentos e anúncios desativados',
	];

	if ($returnType === 'value') {
		return $options[(string) $selected] ?? '';
	}

	$html = [];
	foreach ($options as $value => $label) {
		$isSelected = (string) $selected === $value && (string) $selected !== '';
		$html[] = '<option value="' . e($value) . '"' . ($isSelected ? ' selected="selected"' : '') . '>' . e($label) . '</option>';
	}

	return implode(PHP_EOL, $html);
}

function get_card_dashboard($NUMBER, $TEXT, $ICON, $COLOR, $SIZE = 3, $LINK = '', $OPTIONS = []){

	$NUMBER = e($NUMBER);
	$TEXT = e($TEXT);
	$ICON = e($ICON);
	$COLOR = e($COLOR);
	$SIZE = (int) $SIZE;
	$LINK = trim((string) $LINK);
	$OPTIONS = is_array($OPTIONS) ? $OPTIONS : [];

	$palette = [
		'green'  => ['hex' => '#28c76f', 'rgba' => '40,199,111'],
		'red'    => ['hex' => '#ea5455', 'rgba' => '234,84,85'],
		'blue'   => ['hex' => '#00cfe8', 'rgba' => '0,207,232'],
		'yellow' => ['hex' => '#ff9f43', 'rgba' => '255,159,67'],
		'purple' => ['hex' => '#9874ff', 'rgba' => '115,103,240'],
	];

	$accent = $palette[$COLOR]['hex'] ?? '#9874ff';
	$accentRgb = $palette[$COLOR]['rgba'] ?? '152,116,255';
	$featured = !empty($OPTIONS['featured']);
	$hideBadge = !empty($OPTIONS['hide_badge']);
	$badge = trim((string) ($OPTIONS['badge'] ?? ''));
	$cardClasses = ['dashboard-home-card'];
	$cardStyle = '';
	$badgeHtml = '';
	$circleClass = 'circle';
	$iconClass = 'fa fa-' . $ICON;

	if ($featured) {
		$cardClasses[] = 'dashboard-home-card--featured';
		$cardClasses[] = 'dashboard-home-card--' . $COLOR;
		$cardStyle = ' style="--card-accent: ' . $accent . '; --card-accent-rgb: ' . $accentRgb . ';"';

		if (!$hideBadge) {
			if ($badge === '') {
				$badge = 'DESTAQUE';
			}

			$badgeHtml = '<span class="dashboard-home-card__badge">' . e($badge) . '</span>';
		}
	}

	$cardHtml = '<div id="box-home" class="light-'.$COLOR.' ' . implode(' ', $cardClasses) . '"' . $cardStyle . '>
				' . $badgeHtml . '
				<div class="avatar waypoint animation_scale_d1 animated">
					<div class="' . $circleClass . '">
						<span class="' . $iconClass . '"></span>
					</div>
				</div>

				<div class="info waypoint animation_right_d1 animated">
					<h2>'.$NUMBER.'</h2>
					<p>'.$TEXT.'</p>
				</div>
			</div>';

	if ($LINK !== '') {
		$cardHtml = '<a href="'.e($LINK).'" style="display:block;color:inherit;text-decoration:none;">' . $cardHtml . '</a>';
	}

	echo '<div class="col-xs-12 col-md-'.$SIZE.' waypoint animation_bottom_d1 animated">' . $cardHtml . '</div>';

}

function get_tab_item($NUM, $TEXT, $Q=null){

	if( $NUM == '1' )
	{
		echo '<li '.($_GET['tab']=='' ? 'class="active"':'').'><a href="#tab1" data-toggle="tab">'.$TEXT.'</a></li>';
	}else{
		echo '<li '.($_GET['tab']==$NUM ? 'class="active"' : '').' '.($Q?'':'class="disable"').'><a href="'.($Q?'#tab'.$NUM:'').'" data-toggle="tab">'.$TEXT.'</a></li>';
	}

}

function get_construtora_historico_meta($evento) {
	$evento = strtolower(trim((string) $evento));

	$map = [
		'construtora_cadastrada' => [
			'titulo' => 'Construtora cadastrada',
			'icone' => 'building-o',
			'cor' => 'success',
		],
		'alteracao_plano' => [
			'titulo' => 'Alteração de plano',
			'icone' => 'exchange',
			'cor' => 'warning',
		],
		'email_boas_vindas_enviado' => [
			'titulo' => 'E-mail de boas-vindas enviado',
			'icone' => 'envelope',
			'cor' => 'info',
		],
		'envio_email_acesso' => [
			'titulo' => 'E-mail de acesso enviado',
			'icone' => 'envelope-o',
			'cor' => 'info',
		],
		'reenvio_email_boas_vindas' => [
			'titulo' => 'Reenvio de e-mail de boas-vindas',
			'icone' => 'refresh',
			'cor' => 'primary',
		],
		'senha_definida' => [
			'titulo' => 'Senha definida',
			'icone' => 'lock',
			'cor' => 'success',
		],
		'email_contrato_enviado' => [
			'titulo' => 'E-mail do contrato enviado',
			'icone' => 'file-text-o',
			'cor' => 'default',
		],
		'contrato_gerado' => [
			'titulo' => 'Contrato gerado',
			'icone' => 'file-text-o',
			'cor' => 'primary',
		],
		'contrato_aceito' => [
			'titulo' => 'Contrato aceito',
			'icone' => 'check-circle',
			'cor' => 'success',
		],
		'contrato_aprovado' => [
			'titulo' => 'Contrato aprovado',
			'icone' => 'check',
			'cor' => 'success',
		],
		'contrato_excluido' => [
			'titulo' => 'Contrato excluído',
			'icone' => 'trash-o',
			'cor' => 'danger',
		],
		'envio_link_aceite_contrato' => [
			'titulo' => 'Link de aceite enviado',
			'icone' => 'paper-plane-o',
			'cor' => 'info',
		],
		'fatura_criada' => [
			'titulo' => 'Fatura criada',
			'icone' => 'file-text-o',
			'cor' => 'primary',
		],
		'fatura_atualizada' => [
			'titulo' => 'Fatura atualizada',
			'icone' => 'pencil',
			'cor' => 'warning',
		],
		'link_pagamento_enviado' => [
			'titulo' => 'Link de pagamento enviado',
			'icone' => 'paper-plane-o',
			'cor' => 'info',
		],
		'fatura_paga' => [
			'titulo' => 'Fatura paga',
			'icone' => 'check-circle',
			'cor' => 'success',
		],
		'lembrete_vencimento_enviado' => [
			'titulo' => 'Lembrete de vencimento enviado',
			'icone' => 'bell',
			'cor' => 'warning',
		],
		'contrato_gerado_automatico' => [
			'titulo' => 'Contrato gerado automaticamente',
			'icone' => 'file-text-o',
			'cor' => 'info',
		],
		'ajuste_bonus_destaques' => [
			'titulo' => 'Bônus de destaques ajustado',
			'icone' => 'sliders',
			'cor' => 'warning',
		],
		'ajuste_automatico_destaques' => [
			'titulo' => 'Destaques desativados automaticamente',
			'icone' => 'toggle-off',
			'cor' => 'danger',
		],
		'fatura_excluida' => [
			'titulo' => 'Fatura excluída',
			'icone' => 'trash-o',
			'cor' => 'danger',
		],
		'comprovante_pagamento_enviado' => [
			'titulo' => 'Comprovante de pagamento enviado',
			'icone' => 'paper-plane-o',
			'cor' => 'success',
		],
		'anuncios_restaurados_pagamento' => [
			'titulo' => 'Anúncios restaurados por pagamento',
			'icone' => 'refresh',
			'cor' => 'success',
		],
		'anuncios_desativados_inadimplencia' => [
			'titulo' => 'Anúncios desativados por inadimplência',
			'icone' => 'ban',
			'cor' => 'danger',
		],
	];

	if (!empty($map[$evento])) {
		return $map[$evento];
	}

	$titulo = trim(str_replace('_', ' ', $evento));
	if ($titulo === '') {
		$titulo = 'Evento';
	}

	return [
		'titulo' => ucwords($titulo),
		'icone' => 'circle',
		'cor' => 'default',
	];
}

function render_construtora_historico_timeline(array $historicos = []) {
	if (empty($historicos)) {
		echo '<div class="alert alert-info mb0">Ainda não há eventos registrados para esta construtora.</div>';
		return;
	}

	echo '<div class="construtora-historico-timeline">';

	foreach ($historicos as $historico) {
		$historico = is_object($historico) ? $historico : (object) $historico;
		$evento = trim((string) ($historico->evento ?? ''));
		$meta = get_construtora_historico_meta($historico->evento ?? '');
		$titulo = trim((string) ($historico->titulo ?? ''));
		if ($titulo === '') {
			$titulo = $meta['titulo'];
		}

		$descricao = trim((string) ($historico->descricao ?? ''));
		$criado = !empty($historico->criado) ? data($historico->criado, DATETIME_FORMAT) : '-';
		$usuarioNome = trim((string) ($historico->usuario_nome ?? ''));
		$dadosExtra = [];

		if (!empty($historico->dados_extra)) {
			$decoded = json_decode((string) $historico->dados_extra, true);
			if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
				$dadosExtra = $decoded;
			}
		}

		$ehHistoricoFatura = strpos($evento, 'fatura_') === 0 || $evento === 'link_pagamento_enviado' || $evento === 'lembrete_vencimento_enviado';

		echo '<article class="construtora-historico-item">';
		echo '  <div class="construtora-historico-marker is-' . e($meta['cor']) . '">';
		echo '      <i class="fa fa-' . e($meta['icone']) . '"></i>';
		echo '  </div>';
		echo '  <div class="construtora-historico-card">';
		echo '      <div class="construtora-historico-head">';
		echo '          <div>';
		echo '              <h4>' . e($titulo) . '</h4>';
			echo '              <small>' . e($criado) . ($usuarioNome !== '' ? ' • por <span class="construtora-historico-user">' . e($usuarioNome) . '</span>' : '') . '</small>';
		echo '          </div>';
		echo '          <span class="label label-' . e($meta['cor']) . '">' . e($meta['titulo']) . '</span>';
		echo '      </div>';

		if ($descricao !== '') {
			echo '      <p class="construtora-historico-desc">' . nl2br(e($descricao)) . '</p>';
		}

		if (!empty($dadosExtra)) {
			echo '      <div class="construtora-historico-extra">';
			foreach ($dadosExtra as $chave => $valor) {
				if (is_array($valor) || is_object($valor)) {
					$valor = json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
				}

				if ($ehHistoricoFatura) {
					if ($chave === 'mes') {
						$valorMes = (int) $valor;
						$valor = $valorMes > 0 ? get_mes(str_pad((string) $valorMes, 2, '0', STR_PAD_LEFT)) : $valor;
					} elseif ($chave === 'valor') {
						$valor = 'R$ ' . moeda($valor, 2);
					} elseif ($chave === 'vencimento' && !empty($valor)) {
						$valor = data($valor, 'd/m/Y');
					}
				}

				$rotulo = ucwords(str_replace(['_', '-'], ' ', (string) $chave));
				echo '          <span class="construtora-historico-chip"><strong>' . e($rotulo) . ':</strong> ' . e((string) $valor) . '</span>';
			}
			echo '      </div>';
		}

		echo '  </div>';
		echo '</article>';
	}

	echo '</div>';
}

if (!function_exists('get_financeiro_fatura_status_meta')) {
	function get_financeiro_fatura_status_meta($fatura): array {
		$fatura = is_object($fatura) ? $fatura : (object) $fatura;
		$statusPagamento = (int) ($fatura->status_pagamento ?? 1);
		$vencimento = trim((string) ($fatura->vencimento ?? ''));

		if ($statusPagamento === 2 || !empty($fatura->pago_em)) {
			return [
				'titulo' => 'Paga',
				'cor' => 'success',
				'icone' => 'check-circle',
			];
		}

		if ($vencimento !== '' && strtotime($vencimento) < strtotime(date('Y-m-d'))) {
			return [
				'titulo' => 'Vencida',
				'cor' => 'danger',
				'icone' => 'exclamation-triangle',
			];
		}

		return [
			'titulo' => 'A vencer',
			'cor' => 'warning',
			'icone' => 'clock-o',
		];
	}
}

if (!function_exists('render_financeiro_fatura_row')) {
	function render_financeiro_fatura_row($fatura, int $idConstrutora = 0): string {
		$fatura = is_object($fatura) ? $fatura : (object) $fatura;
		$idFatura = (int) ($fatura->id ?? 0);
		$meta = get_financeiro_fatura_status_meta($fatura);
		$mes  = str_pad((string) ($fatura->mes ?? ''), 2, '0', STR_PAD_LEFT);
		$ano  = (string) ($fatura->ano ?? '');
		$referencia = trim(get_mes($mes) . ($ano !== '' ? ' / ' . $ano : ''));
		if ($referencia === '') {
			$referencia = '-';
		}

		$valor = 'R$ ' . moeda($fatura->valor ?? 0, 2);
		$vencimento = !empty($fatura->vencimento) ? data($fatura->vencimento, 'd/m/Y') : '-';
		$linkPagamento = trim((string) ($fatura->link_pagamento ?? ''));
		$linkPagamentoHtml = $linkPagamento !== '' ? '<a href="' . e($linkPagamento) . '" target="_blank" rel="noopener">Abrir link</a>' : '<span class="text-muted">Sem link</span>';
		$statusLabel = '<span class="label label-' . e($meta['cor']) . '">' . e($meta['titulo']) . '</span>';
		$idConstrutora = (int) $idConstrutora;
		$statusPago = ((int) ($fatura->status_pagamento ?? 1) === 2) || !empty($fatura->pago_em);
		$vencimentoRaw = trim((string) ($fatura->vencimento ?? ''));
		$estaVencida = !$statusPago && $vencimentoRaw !== '' && strtotime($vencimentoRaw) < strtotime(date('Y-m-d'));

		$html = [];
		$html[] = '<tr id="financeiro-fatura-' . $idFatura . '" data-fatura-id="' . $idFatura . '" data-id-construtora="' . $idConstrutora . '">';
		$html[] = '    <td><strong>' . e($referencia) . '</strong></td>';
		$html[] = '    <td>' . e($valor) . '</td>';
		$html[] = '    <td>' . e($vencimento) . '</td>';
		$html[] = '    <td>' . $statusLabel . '</td>';
		$html[] = '    <td>' . $linkPagamentoHtml . '</td>';
		$html[] = '    <td class="text-center">';

		if ($statusPago) {
			$html[] = '        <span class="text-muted">-</span>';
		} else {
			$html[] = '        <div class="btn-group">';

			if ($linkPagamento !== '') {
				$html[] = '            <button type="button" class="btn btn-xs btn-primary is-opacityless js-financeiro-enviar-link" data-id-fatura="' . $idFatura . '" data-id-construtora="' . $idConstrutora . '" title="Reenviar e-mail da fatura"><i class="fa fa-paper-plane"></i> Reenviar e-mail da fatura</button>';
			}

			if ($estaVencida) {
				$html[] = '            <button type="button" class="btn btn-xs btn-warning is-opacityless js-financeiro-lembrete-vencimento" data-id-fatura="' . $idFatura . '" data-id-construtora="' . $idConstrutora . '" title="Enviar lembrete de fatura vencida"><i class="fa fa-bell"></i> Lembrete Fatura Vencida</button>';
			}

			if ((int) ($fatura->status_pagamento ?? 1) !== 2) {
				$html[] = '            <button type="button" class="btn btn-xs btn-success is-opacityless js-financeiro-marcar-pago" data-id-fatura="' . $idFatura . '" data-id-construtora="' . $idConstrutora . '" title="Marcar como paga"><i class="fa fa-check"></i> Marcar paga</button>';
			}

			$html[] = '        </div>';
		}
		$html[] = '    </td>';
		$html[] = '    <td class="text-center">';
		$html[] = '        <a class="btn unlocked js-financeiro-excluir-fatura" href="#" data-id-fatura="' . $idFatura . '" data-id-construtora="' . $idConstrutora . '" title="Excluir fatura"><img src="' . ASSETS_GESTOR . 'img/trash.svg"></a>';
		$html[] = '    </td>';
		$html[] = '</tr>';

		return implode("\n", $html);
	}
}


function get_input_date($NAME, $LABEL, $VALUE=null, $REQUIRED=null){

	echo '<label for="'.$NAME.'">'.$LABEL . ($REQUIRED ? ' *' : '').'</label>
		  <input type="text" 
		  	class="form-control input-sm datepicker" 
		  	id="'.$NAME.'" 
		  	name="'.$NAME.'" 
		  	value="'.( $VALUE && $VALUE!='0000-00-00' ? date("d/m/Y",strtotime($VALUE)) : ($_POST[$NAME] ? date("d/m/Y",strtotime($_POST[$NAME])) : '') ).'" 
		  	'.($REQUIRED ? 'required' : '').' 
		  />';
}


function get_input_text($NAME, $LABEL, $VALUE=null, $REQUIRED=null, $CLASS=null, $PLACEHOLDER=null, $IS_ONLY_READ=null, $TYPE='text', $ID=null){

	if($LABEL) echo '<label for="'.$NAME.'">'.$LABEL . ($REQUIRED ? ' *' : '').'</label>';

	$hasInputLg 	= preg_match('/(^|\s)input-lg(\s|$)/', (string) $CLASS);
	$inputSizeClass = $hasInputLg ? '' : 'input-sm';
	$inputClasses 	= trim('form-control '.$inputSizeClass.' input '.($CLASS ? $CLASS : ''));

	echo '<input type="'.$TYPE.'" 
		   	class="'.$inputClasses.'" 
		  	id="'.($ID ? $ID : $NAME).'" 
		  	name="'.$NAME.'" 
		  	value="'.($VALUE ? $VALUE : $_POST[$NAME]).'" 
		  	'.($REQUIRED ? 'required' : '').' 
		  	'.($IS_ONLY_READ ? 'readonly' : '').' 
		  	placeholder="'.($PLACEHOLDER ? $PLACEHOLDER : '').'"
		  />';
}


function get_input_text_link($NAME, $LABEL, $VALUE=null, $REQUIRED=null, $CLASS=null, $PLACEHOLDER=null, $IS_ONLY_READ=null){

	if($LABEL) echo '<label for="'.$NAME.'">'.$LABEL . ($REQUIRED ? ' *' : '').'</label>';

	echo '<div class="input-group">
			<span class="input-group-addon"><span class="glyphicon glyphicon-link"></span></span>
		<input type="text" 
		  	class="form-control input-sm input '.($CLASS ? $CLASS : '').'" 
		  	id="'.$NAME.'" 
		  	name="'.$NAME.'" 
		  	value="'.($VALUE ? $VALUE : $_POST[$NAME]).'" 
		  	'.($REQUIRED ? 'required' : '').' 
		  	'.($IS_ONLY_READ ? 'readonly' : '').' 
		  	placeholder="'.($PLACEHOLDER ? $PLACEHOLDER : '').'"
		  />
		  </div>';
}


function get_input_text_currency($NAME, $LABEL, $VALUE=null, $REQUIRED=null, $CLASS=null, $PLACEHOLDER=null, $IS_ONLY_READ=null, $PRECISION=2){

	if($LABEL) echo '<label for="'.$NAME.'">'.$LABEL . ($REQUIRED ? ' *' : '').'</label>';

	echo '<div class="input-group">
			<span class="input-group-addon"><strong>R$</strong></span>
		<input type="text" 
		  	class="form-control input-sm input currency '.($CLASS ? $CLASS : '').'" 
		  	id="'.$NAME.'" 
		  	name="'.$NAME.'" 
		  	value="'.($VALUE ? moeda($VALUE, $PRECISION) : $_POST[$NAME]).'" 
		  	'.($REQUIRED ? 'required' : '').' 
		  	'.($IS_ONLY_READ ? 'readonly' : '').' 
		  	placeholder="'.($PLACEHOLDER ? $PLACEHOLDER : '').'"
		  />
		  </div>';
}


function get_input_text_percentage($NAME, $LABEL, $VALUE=null, $REQUIRED=null, $CLASS=null, $PLACEHOLDER=null, $IS_ONLY_READ=null){

	if($LABEL) echo '<label for="'.$NAME.'">'.$LABEL . ($REQUIRED ? ' *' : '').'</label>';

	echo '<div class="input-group">
			<span class="input-group-addon"><strong>%</strong></span>
		<input type="text" 
		  	class="form-control input-sm input currency '.($CLASS ? $CLASS : '').'" 
		  	id="'.$NAME.'" 
		  	name="'.$NAME.'" 
		  	value="'.($VALUE ? moeda($VALUE, 2) : $_POST[$NAME]).'" 
		  	'.($REQUIRED ? 'required' : '').' 
		  	'.($IS_ONLY_READ ? 'readonly' : '').' 
		  	placeholder="'.($PLACEHOLDER ? $PLACEHOLDER : '').'"
		  />
		  </div>';
}


function get_input_password($NAME, $LABEL, $VALUE=null, $REQUIRED=null, $CLASS=null, $PLACEHOLDER=null, $IS_ONLY_READ=null){

	if($LABEL) echo '<label for="'.$NAME.'">'.$LABEL . ($REQUIRED ? ' *' : '').'</label>';

	echo '<input type="password" 
		   	class="form-control input-sm input '.($CLASS ? $CLASS : '').'" 
		  	id="'.$NAME.'" 
		  	name="'.$NAME.'" 
		  	value="'.($VALUE ? $VALUE : $_POST[$NAME]).'" 
		  	'.($REQUIRED ? 'required' : '').' 
		  	'.($IS_ONLY_READ ? 'readonly' : '').' 
		  	placeholder="'.($PLACEHOLDER ? $PLACEHOLDER : '').'"
		  />';
}


function get_input_textarea($NAME, $LABEL, $VALUE=null, $REQUIRED=null, $CLASS=null, $PLACEHOLDER=null, $IS_ONLY_READ=null, $ROWS=3, $MAXLENGTH=null){

	if($LABEL) echo '<label for="'.$NAME.'">'.$LABEL . ($REQUIRED ? ' *' : '').'</label>';

	echo '<textarea  
		   	class="form-control input-sm textarea '.($CLASS ? $CLASS : '').'" 
		  	id="'.$NAME.'" 
		  	name="'.$NAME.'" 
		  	rows="'.$ROWS.'" 
		  	'.($REQUIRED ? 'required' : '').' 
		  	'.($IS_ONLY_READ ? 'readonly' : '').' 
		  	'.($MAXLENGTH ? 'maxlength='.$MAXLENGTH : '').' 
		  	placeholder="'.($PLACEHOLDER ? $PLACEHOLDER : '').'"
		  >'.($VALUE ? $VALUE : $_POST[$NAME]).'</textarea>';
}


function get_input_range($NAME, $LABEL, $VALUE=null, $CLASS='range-value', $IS_TOTAL=false){

	if($LABEL) echo '<label for="'.$NAME.'">'.$LABEL.'</label>';

	echo '<input type="text" 
		  	class="'.($CLASS ? $CLASS : '').'" 
		  	id="'.$NAME.'" 
		  	name="'.$NAME.'" 
		  	value="'.($VALUE ? $VALUE : $_POST[$NAME]).'" 
		  	readonly
		  />

		  <div class="well">
			<div class="'.($IS_TOTAL ? 'total' : 'range').'" id="'.$NAME.'-range"></div>
		  </div>
		  ';
}


function get_checkbox_switch($NAME, $LABEL, $VALUE=null){

	$checked = ($VALUE === null || (string) $VALUE === '1') ? 'checked' : '';

	echo '<div class="switch-wrap">
			<label for="'.$NAME.'">'.$LABEL.'</label>
			<div class="check-radio status">
			 	<input type="checkbox"  id="'.$NAME.'"  name="'.$NAME.'"  value="1"  '.$checked.'/>
			</div>
		</div>';
}

function get_checkbox_switch_table($NAME, $VALUE=0, $ID=0){

	echo '<div class="switch-wrap">
			<div class="check-radio status status-table">
				<input type="checkbox"  id="'.$NAME.$ID.'"  name="'.$NAME.$ID.'"  value="'.$VALUE.'" data-id="'.$ID.'"  class="ckeck-status-list-table"  '.($VALUE==1 ? 'checked' : '').'/>
			</div>
		</div>';
}


// function upload_save_img_basic($field, $new_name, $width, $height, $method="fit", $quality=80, $id=0, $TABLE=null, $local=ROOT_UPLOADS_IMG) {
// 	global $db, $tables;

// 	require_once APP . 'Class/Class.imagem.php';

// 	$extensao = pathinfo($_FILES[$field]["name"] ?? '', PATHINFO_EXTENSION);

// 	if ($extensao != 'svg')
// 	{

// 		$upload_temp = upload($field,TEMP,MAX_SIZE);
		
// 		if($upload_temp[0] == 'true')
// 		{
// 			// $extensao = pathinfo($upload_temp[1], PATHINFO_EXTENSION);

// 			if ($extensao == 'jpeg') $extensao = "jpg";

// 			$fileName 	 = $upload_temp[1];
// 			$fileNewName = $new_name.'-'.rand(0,999);

// 			$image = new Image(TEMP.$fileName);
// 			$image->setPathToTempFiles(TEMP);
// 			$image->resize($width, $height, $method, "c", "c", $quality, "webp");
// 			$image->save($local.$fileNewName, "", "webp");

// 			# SAVE JPG / PNG FOR OLD BROWSER
// 			$image->resize($width, $height, $method, 'c', 't', $quality);
// 			$image->save($local.$fileNewName, '', $extensao);

// 			$fileNewName = $fileNewName.'.'.$extensao;
// 			$db->update($tables[$TABLE], [$field => $fileNewName], ['id' => $id]);

// 			@unlink(TEMP.$fileName);
// 		}

// 	} else {
// 		# SVG

// 		$fileNewName = $new_name.'-'.rand(0, 999);
// 		$upload_temp = upload($field, $local, MAX_SIZE, null, null, false, $fileNewName);

// 		$fileNewName = $fileNewName.'.'.$extensao;
// 		$db->update($tables[$TABLE], [$field => $fileNewName], ['id' => $id]);
// 	}
// }


/**
* Adiciona campos “traduzíveis” ao array de dados com base em línguas suportadas.
*
* @param array $data Dados iniciais (por referência será modificado).
* @param array $fields Campos “traduzíveis”, ex: ['titulo', 'descricao']
* @param array $source Dados de origem, como $_POST ou outro array
* @return void
*/
function addTranslatableFields(array &$data, array $fields, array $source): void
{
	global $supportedLanguages;

    foreach ($fields as $field) {
        foreach ($supportedLanguages as $lang) {
            $key = "{$field}_{$lang}";
            $data[$key] = $source[$key] ?? null;
        }
    }
}





function get_youtube_code($urlx) {
	$url = $urlx.'&';
	$pattern = '/v=(.+?)&+/';
	preg_match($pattern, $url, $matches);
	if($matches[1]) return ($matches[1]);
	else return $urlx;
}


/**
 * Aplica reajuste de preço a todos os imóveis ativos com o índice informado.
 * Utiliza transação para garantir atomicidade e evitar inconsistências
 * caso outro usuário esteja alterando preços simultaneamente.
 *
 * @param string $indice Tipo do índice (INCC, CUB, IPCA)
 * @param float  $percentual Percentual de reajuste (ex.: 0.5 para 0,50%)
 * @return int   Quantidade de imóveis afetados
 */
function aplicarReajusteImoveis(string $indice, float $percentual): int {
	global $db, $tables;

	$indiceEscaped = $db->escape(trim($indice));
	$fator         = 1 + ($percentual / 100);

	// Buscar imóveis ativos com o reajuste_mensal correspondente
	$imoveis = $db->get_results("
		SELECT i.id, i.preco
		FROM {$tables['IMOVEIS']} i
		INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
		WHERE i.status = 1
		  AND i.preco > 0
		  AND i.reajuste_mensal = '{$indiceEscaped}'
	");

	if (empty($imoveis)) {
		return 0;
	}

	// Inicia transação para evitar inconsistências durante atualização concorrente
	$db->query('START TRANSACTION');

	$afetados = 0;

	foreach ($imoveis as $imovel) {
		$idImovel        = (int) $imovel->id;
		$valorAnterior   = (float) $imovel->preco;
		$valorReajustado = round($valorAnterior * $fator, 2);

		if ($valorReajustado <= 0 || $valorReajustado === $valorAnterior) {
			continue;
		}

		// Atualizar preço do imóvel
		$resultado = $db->update($tables['IMOVEIS'], ['preco' => $valorReajustado], ['id' => $idImovel]);

		if ($resultado === false) {
			$db->query('ROLLBACK');
			return 0;
		}

		// Registrar auditoria
		$insercao = $db->insert($tables['REAJUSTES_APLICADOS'], [
			'id_imovel'        => $idImovel,
			'valor_anterior'   => $valorAnterior,
			'valor_reajustado' => $valorReajustado,
			'percentual'       => $percentual,
			'indice'           => $indice,
		]);

		if (!$insercao) {
			$db->query('ROLLBACK');
			return 0;
		}

		$afetados++;
	}

	$db->query('COMMIT');

	return $afetados;
}

function get_info_vimeo($url_video) {
	preg_match('/vimeo.com\/(\d+)$/', $url_video, $matches);
	if (count($matches) != 0) {
		$vimeo_id = $matches[1];
		$hash = unserialize(file_get_contents("http://vimeo.com/api/v2/video/$vimeo_id.php"));
		return ['id_video'=>$vimeo_id, 'thumb'=>$hash[0]['thumbnail_medium']];
	} else return false;
}

function video_image($url){

	if( empty($url) ) return false;

	$image_url = parse_url(trim($url));

	if($image_url['host'] == 'www.youtube.com' || $image_url['host'] == 'youtube.com'){
		$array = explode("&", $image_url['query']);
		
		return [
			'servidor'=>'youtube',
			'codigo'=>substr($array[0], 2), 
			'imagem'=>"https://img.youtube.com/vi/".substr($array[0], 2)."/0.jpg"
		];

	} else if($image_url['host'] == 'www.vimeo.com' || $image_url['host'] == 'vimeo.com'){
		
		$hash = unserialize(file_get_contents("https://vimeo.com/api/v2/video/".substr($image_url['path'], 1).".php"));
		
		return [
			'servidor'=>'vimeo',
			'codigo'=>substr($image_url['path'], 1),
			'imagem'=>$hash[0]["thumbnail_large"]
		];
	}
}


function createImageJPG($sTempFileName, $iWidth, $iHeight, $sFileName, $iX, $iY, $iW, $iH, $folder=NULL, $quality=80)
{
	include_once APP . 'Class/Class.imagem.php';

	$sFileNameExt = $sFileName.'.jpg';

	$aSize = getimagesize($sTempFileName);
	if (!$aSize) {
	  @unlink($sTempFileName);
	  return;
	}

	if( $folder==NULL) $folder = ROOT_UPLOADS_IMG;

	switch($aSize['mime']) {
	  case 'image/jpeg': $vImg = @imagecreatefromjpeg($sTempFileName); break;
	  case 'image/png':  $vImg = @imagecreatefrompng($sTempFileName); break;
	  default: @unlink($sTempFileName); return;
	}

	$vDstImg = @imagecreatetruecolor( $iWidth, $iHeight );
	imagecopyresampled($vDstImg, $vImg, 0, 0, (int)$iX, (int)$iY, $iWidth, $iHeight, (int)$iW, (int)$iH);
	imagejpeg($vDstImg, $sTempFileName, $quality);

	$image = new Image(TEMP.$sFileNameExt);
	$image->setPathToTempFiles(TEMP);
	$image->save($folder.$sFileName);

	imagedestroy($vDstImg);
	imagedestroy($vImg);
	@unlink(TEMP.$sFileNameExt);
}

function convertJPGtoPNG($fileWithoutExt)
{
	$image = imagecreatefrompng($fileWithoutExt.'.png');
	imagejpeg($image, $fileWithoutExt.'.jpg', 80);
	// LIBERA A IMAGEM DA MEMÓRIA
	imagedestroy($image);
	// DELETA O ARQUIVO PNG
	@unlink($fileWithoutExt.'.png');
}



function get_categorias_blog($selected=NULL) {
	global $db, $tables;
	$id 	= explode("-",$selected ?? '');
	$query  = $db->get_results("SELECT id, titulo FROM {$tables['BLOG_CATEGORIAS']} ORDER BY titulo ASC");
	
	foreach($query AS $rs) 
		$_html[] = '<input id="'.$rs->id.'" name="categorias[]" value="'.$rs->id.'" type="checkbox" '.(in_array($rs->id, $id)?'checked':"").'/>
					<label class="fa" for="'.$rs->id.'"><span>'.$rs->titulo.'</span></label>';
	
	return implode("\n",$_html);
}


function buildWhereClause($filters, $params) {
	global $db;

	$whereList = "";
	foreach ($filters as $param => $options) {
		if (isset($params[$param]) && $params[$param] !== '') {
			$value = method_exists($db, 'escape') ? $db->escape($params[$param]) : $db->sanitize($params[$param]);
			if (($options['operator'] ?? '=') === 'RAW' && !empty($options['clause'])) {
				$whereList .= " AND " . str_replace('{value}', $value, $options['clause']);
			} elseif ($options['operator'] === 'LIKE') {
				$whereList .= " AND {$options['field']} LIKE '%{$value}%'";
			} else {
				$whereList .= " AND {$options['field']} = '{$value}'";
			}
		}
	}
	return $whereList;
}



function render_video_input_embed($NAME, $LABEL, $q, $id = null)
{
    // Garante que é um objeto

	if( !is_null($q) ) {

		if (!is_object($q)) return '';

		$video_value = $q->{$NAME} ?? '';
		$video_host  = $q->{$NAME . '_host'} ?? '';

		// Define URL (se houver vídeo)
		$url_video   = '';
		$embed_video = '';

		if ($video_value) {

			if( !empty($video_host) ) {
				if ($video_host === 'youtube') {
					$url_video   = "https://www.youtube.com/watch?v={$video_value}";
					$embed_video = "https://www.youtube.com/embed/{$video_value}";
				} else {
					$url_video   = "https://vimeo.com/{$video_value}";
					$embed_video = "https://player.vimeo.com/video/{$video_value}";
				}
			}else{
				$url_video   = "https://www.youtube.com/watch?v={$video_value}";
				$embed_video = "https://www.youtube.com/embed/{$video_value}";
			}
		}

	}

    // Começa a captura
    ob_start();

    // Campo de link
    get_input_text_link($NAME, $LABEL, $url_video ?: ($_POST[$NAME] ?? ''));

    // Se há vídeo, renderiza o iframe
    if ($embed_video) {
        echo '<div class="mt20" style="padding:56.25% 0 0 0;position:relative;">';
        echo '<iframe src="' . htmlspecialchars($embed_video) . '" style="position:absolute;top:0;left:0;width:100%;height:100%;" frameborder="0" allowfullscreen></iframe>';
        echo '</div>';
    }

	// btn delete
	if ($embed_video) {
        $del_url = HTTP_GESTOR . 'form/' . SELF_PAG . "?id={$id}&del_" . $NAME . "=1";
        echo '<a class="btn btn-sm btn-danger mt20 deletar" href="' . $del_url . '" title="Deletar" rel="tipsy">';
        echo '<span class="glyphicon glyphicon-trash"></span></a>';
    }

    return ob_get_clean();
}



function get_select_options_numbers($NAME, $LABEL, $VALUE=null, $REQUIRED=null, $CLASS=null, $IS_ONLY_READ=null)
{
	global $aSelectOptionsNumbers;
	$array = $aSelectOptionsNumbers;


	if($LABEL) echo '<label for="'.$NAME.'">'.$LABEL . ($REQUIRED ? ' *' : '').'</label>';

	foreach($array as $id => $text) $_html[] = '<option value="'.$id.'" '.($id==$VALUE && $VALUE!=NULL ? 'selected="selected"' : '').'>'.$text.'</option>';

	$output = '<select  
				class="form-control input-sm '.($CLASS ? $CLASS : '').'" 
				id="'.$NAME.'" 
				name="'.$NAME.'" 
				'.($REQUIRED ? 'required' : '').' 
				'.($IS_ONLY_READ ? 'readonly' : '').' 
				/>
				'.implode("\n",$_html).'
			</select>';
	
	return $output;
}

function get_user_cat($valor=NULL, $retorno='value') {
	$array = ['master'=>'Master', 'editor'=>'Editor'];

	if ($retorno == 'value') {
		foreach($array as $vlr => $nome) $_html[] = ($vlr==$valor?$nome:false);
	} else {
		foreach($array as $vlr => $nome) $_html[] = '<option value="'.$vlr.'" '.($vlr==$valor&&$valor!=NULL?'selected="selected"':"").'>'.$nome.'</option>';
	}
	return implode("\n",$_html);
}


/**
 * Retorna a contagem de contratos pendentes de aprovação.
 * Contratos onde aprovado é NULL ou diferente de 1.
 *
 * @return int Quantidade de contratos pendentes
 */
function get_contratos_pendentes_aprovacao_count(): int {
	global $db, $tables;

	$count = $db->get_var("
		SELECT COUNT(cc.id)
		FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
		WHERE cc.aprovado IS NULL OR cc.aprovado <> 1
	");

	return (int) $count;
}


/**
 * Renderiza checkboxes de categorias de imóvel (TODAS as categorias, sem filtrar por imóveis existentes).
 * Versão para o painel admin — mostra todas as categorias cadastradas.
 *
 * @param string $name     Nome do campo (name="categoria[]")
 * @param string $selected IDs selecionados separados por vírgula ou hífen
 * @return string HTML dos checkboxes
 */
function getImovelCategoriasCheckAdmin($name, $selected = NULL)
{
	global $db, $tables;

	$q1 = $db->get_results("SELECT id, titulo FROM {$tables['IMOVEIS_CATEGORIAS']} WHERE tipo=1 ORDER BY titulo ASC");
	$q2 = $db->get_results("SELECT id, titulo FROM {$tables['IMOVEIS_CATEGORIAS']} WHERE tipo=2 ORDER BY titulo ASC");

	$ids = preg_split('/[,-]+/', (string) ($selected ?? ''), -1, PREG_SPLIT_NO_EMPTY);

	$_html = [];

	// Tipo 1
	$_html[] = '<div class="title ml0-mobile">' . getImovelTiposCategoria(1) . '</div>';

	foreach ($q1 as $rs) {
		$id      = $rs->id;
		$inputId = "{$rs->titulo}_{$id}";
		$checked = in_array($id, $ids) ? ' checked' : '';
		$titulo  = e($rs->titulo);

		$_html[] = '<div class="item"><input id="' . $inputId . '" name="' . $name . '[]" value="' . $id . '" type="checkbox" ' . $checked . ' data-text="' . $titulo . '" />
		<label class="fa" for="' . $inputId . '"><span>' . $titulo . '</span></label></div>';
	}

	// Tipo 2 — só imprime se houver itens
	$q2Items = [];

	foreach ($q2 as $rs) {
		$id      = $rs->id;
		$inputId = "{$rs->titulo}_{$id}";
		$checked = in_array($id, $ids) ? ' checked' : '';
		$titulo  = e($rs->titulo);

		$q2Items[] = '<div class="item"><input id="' . $inputId . '" name="' . $name . '[]" value="' . $id . '" type="checkbox" ' . $checked . ' data-text="' . $titulo . '"/>
		<label class="fa" for="' . $inputId . '"><span>' . $titulo . '</span></label></div>';
	}

	if (!empty($q2Items)) {
		$_html[] = '<div class="title mt30">' . getImovelTiposCategoria(2) . '</div>';
		$_html = array_merge($_html, $q2Items);
	}

	return implode("\n", $_html);
}
/**
 * Retorna a contagem de construtoras com plano pago, contrato aceito (assinado)
 * e sem faturas cadastradas (geração pendente).
 *
 * @return int Quantidade de construtoras pendentes de geração de faturas
 */
function get_faturas_pendentes_geracao_count(): int {
	global $db, $tables;

	$count = $db->get_var("
		SELECT COUNT(c.id)
		FROM {$tables['CONSTRUTORAS']} c
		LEFT JOIN {$tables['PLANOS_ANUNCIOS']} p ON p.id = c.id_plano
		WHERE (p.gratuito IS NULL OR p.gratuito <> 1)
			AND EXISTS (
				SELECT 1
				FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
				WHERE cc.id_construtora = c.id
					AND cc.assinado_em IS NOT NULL
					AND cc.assinado_em <> '0000-00-00 00:00:00'
				LIMIT 1
			)
			AND NOT EXISTS (
				SELECT 1
				FROM {$tables['CONSTRUTORAS_FATURAS']} f
				WHERE f.id_construtora = c.id
				LIMIT 1
			)
	");

	return (int) $count;
}