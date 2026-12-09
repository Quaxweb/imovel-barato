<?php

use App\Controllers\ImoveisController;

$__TABLE__ = 'CONFIG';	

if (empty($_SESSION['csrf_admin_configuracoes']) || !is_string($_SESSION['csrf_admin_configuracoes'])) {
	$_SESSION['csrf_admin_configuracoes'] = bin2hex(random_bytes(32));
}

$csrfConfiguracoesToken = $_SESSION['csrf_admin_configuracoes'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_valor_abaixo_mercado'])) {
	$csrfTokenEnviado = is_string($_POST['csrf_configuracoes_token'] ?? null)
		? $_POST['csrf_configuracoes_token']
		: '';

	if (!hash_equals($csrfConfiguracoesToken, $csrfTokenEnviado)) {
		$alertFail = true;
		$alertMessage = 'Não foi possível validar a solicitação. Atualize a página e tente novamente.';
	} else {
		$imoveisAtualizados = $db->query(
			"UPDATE {$tables['IMOVEIS']} SET valor_abaixo_mercado = 0, percentual_abaixo_mercado = NULL, qtd_imoveis_comparados_abaixo_mercado = NULL, valor_abaixo_mercado_atualizado_em = NULL WHERE valor_abaixo_mercado <> 0 OR percentual_abaixo_mercado IS NOT NULL OR qtd_imoveis_comparados_abaixo_mercado IS NOT NULL OR valor_abaixo_mercado_atualizado_em IS NOT NULL"
		);

		if ($imoveisAtualizados === false) {
			$alertFail = true;
			$alertMessage = 'Não foi possível limpar o indicador de Ótimo Preço dos imóveis.';
		} else {
			$quantidadeAtualizada = (int) $imoveisAtualizados;
			$alertSuccess = true;
			$alertMessage = $quantidadeAtualizada > 0
				? 'Indicador limpo com sucesso em ' . $quantidadeAtualizada . ' ' . ($quantidadeAtualizada === 1 ? 'imóvel.' : 'imóveis.')
				: 'Nenhum imóvel tinha o indicador de Ótimo Preço ativo.';
		}
	}
}

if($_POST && isset($_POST['submit']))
{
	$percentualOtimoPreco = normalize_br_float($_POST['percentual_otimo_preco'] ?? '');
	$percentualOtimoPrecoValido = $percentualOtimoPreco !== ''
		&& is_numeric($percentualOtimoPreco)
		&& (float) $percentualOtimoPreco >= 0
		&& (float) $percentualOtimoPreco <= 100;
	$variacaoMetragemInput = $_POST['variacao_metragem_otimo_preco'] ?? '';
	$variacaoMetragemOtimoPreco = is_scalar($variacaoMetragemInput)
		? normalize_br_float($variacaoMetragemInput)
		: '';
	$variacaoMetragemValida = $variacaoMetragemOtimoPreco !== ''
		&& is_numeric($variacaoMetragemOtimoPreco)
		&& (float) $variacaoMetragemOtimoPreco >= 0
		&& (float) $variacaoMetragemOtimoPreco <= 100;
	$raioInput = $_POST['raio_otimo_preco_metros'] ?? '';
	$raioTexto = is_scalar($raioInput) ? trim((string) $raioInput) : '';
	$raioOtimoPrecoMetros = filter_var($raioTexto, FILTER_VALIDATE_INT);
	$raioValido = $raioOtimoPrecoMetros !== false
		&& $raioOtimoPrecoMetros >= 1
		&& $raioOtimoPrecoMetros <= 4294967295;

	if (!$percentualOtimoPrecoValido) {
		$alertFail = true;
		$alertMessage = 'Informe um percentual para imóveis com ótimo preço entre 0 e 100.';
	} elseif (!$variacaoMetragemValida) {
		$alertFail = true;
		$alertMessage = 'Informe uma variação de metragem entre 0 e 100%.';
	} elseif (!$raioValido) {
		$alertFail = true;
		$alertMessage = 'Informe um raio em metros maior que zero.';
	} else {
		$array_data = [
		'nome_empresa' 				=> $_POST['nome_empresa'],
		'telefone'  				=> $_POST['telefone'],
		'celular'  					=> $_POST['celular'],
		'celular2'  				=> $_POST['celular2'],
		// 'email_contato'  			=> $_POST['email_contato'],
		'endereco'  				=> $_POST['endereco'],
		'texto_whatsapp'  			=> $_POST['texto_whatsapp'],

		'instagram'  				=> $_POST['instagram'],
		'facebook'  				=> $_POST['facebook'],
		'youtube'  					=> $_POST['youtube'],
		'twitter'  					=> $_POST['twitter'],
		'linkedin'  				=> $_POST['linkedin'],
		'behance'  					=> $_POST['behance'],
		'tiktok'  					=> $_POST['tiktok'],

		'smtp_host'  				=> $_POST['smtp_host'],
		'smtp_port'  				=> $_POST['smtp_port'],
		'smtp_user'  				=> $_POST['smtp_user'],
		'smtp_pass'  				=> $_POST['smtp_pass'],
		'email_reply'  				=> $_POST['email_reply'],
		
		'google_analytics'  		=> $_POST['google_analytics'],
		'ga_property_id'  			=> $_POST['ga_property_id'],
		'ga_days_ago'  				=> $_POST['ga_days_ago'] ?? 7,

		'valor_destaque_anuncio' 		 => normalize_br_float($_POST['valor_destaque_anuncio'] ?? 0),
		'valor_empreendimento_adicional' => normalize_br_float($_POST['valor_empreendimento_adicional'] ?? 0),
		'percentual_otimo_preco' => $percentualOtimoPreco,
		'variacao_metragem_otimo_preco' => $variacaoMetragemOtimoPreco,
		'raio_otimo_preco_metros' => $raioOtimoPrecoMetros,

		'incorporar_head' 			=> $_POST['incorporar_head'],
		'incorporar_body' 			=> $_POST['incorporar_body'],

		'instagram_token' 			=> $_POST['instagram_token'],

		'email_contato' 			=> $_POST['email_contato'],
		'email_newsletter' 			=> $_POST['email_newsletter'],
		'email_tenho_interesse' 	=> $_POST['email_tenho_interesse'],
		'email_duvidas' 			=> $_POST['email_duvidas'],
		'email_denuncia' 			=> $_POST['email_denuncia'],
		'email_financiamento' 		=> $_POST['email_financiamento'],
		'email_anuncie' 			=> $_POST['email_anuncie'],
		

		'show_pre_load' 			=> $_POST['show_pre_load'],

		'show_btn_whatsapp_fixed' 	=> $_POST['show_btn_whatsapp_fixed'],
	];

	$db->field_types['incorporar_head'] = '%r';
	$db->field_types['incorporar_body'] = '%r';

	$db->update($tables[$__TABLE__], $array_data, ['id'=>$_POST['id']]);

	unset($db->field_types['incorporar_head'], $db->field_types['incorporar_body']);

	$alertSuccess = true;
	$alertMessage = 'Registro salvo com sucesso!';
	}
}


$id = 1;

$q = $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id='{$id}'");

$qTables = $db->get_results("SHOW TABLES FROM `".DB_NAME."`");




# CLEAR SEARCH HISTORY TABLE
if (isset($_GET['clear_search_history']) && $_GET['clear_search_history'] == 1) {

	$db->query("DELETE FROM {$tables['BUSCA_HISTORICO']}");

	# REDIRECT
	header('Location: ' . HTTP_GESTOR . 'form/' . SELF_PAG . '?search_history_cleared=ok');
	exit;
}


# CLEAR IMOVEIS EVENTS HISTORY TABLE
if (isset($_GET['clear_imoveis_events']) && $_GET['clear_imoveis_events'] == 1) {

	$db->query("DELETE FROM {$tables['IMOVEIS_EVENTOS']}");

	# REDIRECT
	header('Location: ' . HTTP_GESTOR . 'form/' . SELF_PAG . '?imoveis_events_cleared=ok');
	exit;
}


# CLEAR RECENT SEARCHES
if (isset($_GET['clear_recent_searches']) && $_GET['clear_recent_searches'] == 1) {

	require_once APP_CONTROLLERS . 'ImoveisController.php';

	ImoveisController::clearRecentSearches();

	# REDIRECT
	header('Location: ' . HTTP_GESTOR . 'form/' . SELF_PAG . '?clear=ok');
	exit;
}

# CLEAR COOKIE PREFERENCES
if (isset($_GET['clear_user_preferences']) && $_GET['clear_user_preferences'] == 1) {

	require_once APP_CONTROLLERS . 'ImoveisController.php';

	ImoveisController::clearUserPreferences();

	# REDIRECT
	header('Location: ' . HTTP_GESTOR . 'form/' . SELF_PAG . '?clear_user_preferences=ok');
	exit;
}


if($_GET['search_history_cleared']=='ok') {
	$alertSuccess = true;
	$alertMessage = 'Histórico de buscas excluído com sucesso!';
}

if($_GET['imoveis_events_cleared']=='ok') {
	$alertSuccess = true;
	$alertMessage = 'Histórico de eventos excluído com sucesso!';
}

if($_GET['clear_recent_searches']=='ok') {
	$alertSuccess = true;
	$alertMessage = 'Buscas recentes excluídas com sucesso!';
}

if($_GET['clear_user_preferences']=='ok') {
	$alertSuccess = true;
	$alertMessage = 'Cookies de preferências de usuários excluídos com sucesso!';
}

if($_GET['gerar_llms_txt']=='ok') {
	$alertSuccess = true;
	$alertMessage = 'Arquivo <strong>llms.txt</strong> gerado com sucesso na raiz do site!';
}

if($_GET['gerar_llms_txt']=='erro') {
	$alertSuccess = false;
	$alertMessage = 'Erro ao gerar o llms.txt. Verifique as permissões de escrita na raiz do site.';
}


# ═══════════════════════════════════════════════════════════
# GERAR LLMS.TXT
# ═══════════════════════════════════════════════════════════
if (isset($_GET['gerar_llms_txt']) && $_GET['gerar_llms_txt'] == 1) {

	// Páginas sem registro no banco — fallback manual
	$manualPages = [
		'contato'                   => ['title' => 'Contato', 'desc' => 'Formulário de contato e informações de atendimento.'],
		'empresa'                   => ['title' => 'Sobre a Empresa', 'desc' => 'Página institucional com história, missão e valores.'],
		'politica-de-privacidade'   => ['title' => 'Política de Privacidade', 'desc' => 'Política de privacidade e proteção de dados do site.'],
		'politica-de-cookies'       => ['title' => 'Política de Cookies', 'desc' => 'Política de uso de cookies do site.'],
		'termos-de-uso'             => ['title' => 'Termos de Uso', 'desc' => 'Termos e condições de uso do portal.'],
		'esqueci-minha-senha'       => ['title' => 'Recuperar Senha', 'desc' => 'Formulário de recuperação de senha do portal do cliente.'],
		'redefinir-senha'           => ['title' => 'Redefinir Senha', 'desc' => 'Página de redefinição de senha (link enviado por e-mail).'],
		'mapa-do-site'              => ['title' => 'Mapa do Site', 'desc' => 'Índice de todas as páginas públicas do site.'],
		'obrigado'                  => ['title' => 'Obrigado', 'desc' => 'Página de agradecimento após envio de formulários.'],
		'anuncie-obrigado'          => ['title' => 'Anúncio Recebido', 'desc' => 'Confirmação de recebimento do anúncio.'],
		'cadastro-cliente-ativacao' => ['title' => 'Ativação de Cadastro', 'desc' => 'Ativação de conta via token enviado por e-mail.'],
		'cadastro-cliente-sucesso'  => ['title' => 'Cadastro Realizado', 'desc' => 'Confirmação de cadastro realizado com sucesso.'],
		'aceitar-contrato'          => ['title' => 'Aceitar Contrato', 'desc' => 'Página de revisão e aceite de contrato de compra e venda.'],
	];

	$excludedPages = [
		'logout',
		'minha-conta',
		'obrigado',
		'redefinir-senha',
		'error',
		'aceitar-contrato',
		'anuncie-obrigado',
		'cadastro-cliente-ativacao',
		'cadastro-cliente-sucesso',
		'leads',
		'anuncios-contatados',
		'meus-anuncios',
		'meus-dados',
		'meus-empreendimentos',
	];

	// Organização das páginas por seção (usa a chave do permalink sem parâmetros)
	$sections = [
		'🏠 Imóveis na Planta' => [
			'index'               => 'Página inicial com busca, lançamentos em destaque e construtoras parceiras.',
			'imoveis-na-planta'   => 'Listagem principal de imóveis na planta com filtros por cidade, bairro, preço e características.',
			'imoveis-lancamentos' => 'Lançamentos imobiliários recentes na planta em Santa Catarina.',
			'imoveis-destaques'   => 'Empreendimentos em destaque com maior visibilidade no portal.',
			'imovel'              => 'Página de detalhe do imóvel com galeria de imagens, características e mapa.',
			'busque-no-mapa'      => 'Mapa interativo com geolocalização de imóveis disponíveis.',
		],
		'🏗️ Construtoras e Empreendimentos' => [
			'construtoras'                => 'Catálogo de construtoras parceiras.',
			'construtora'                 => 'Perfil completo da construtora com empreendimentos e anúncios.',
			'construtora-empreendimentos' => 'Empreendimentos da construtora.',
			'construtora-emp-anuncios'    => 'Anúncios de imóveis da construtora.',
		],
		'📝 Blog' => [
			'blog' => 'Artigos e notícias sobre o mercado imobiliário.',
			'post' => 'Artigo completo do blog.',
		],
		'👤 Área do Cliente' => [
			'dashboard'            => 'Painel do cliente com favoritos, imóveis visitados e alertas.',
			'imoveis-visitados'    => 'Histórico de imóveis visualizados pelo cliente.',
			'perfil-cliente'       => 'Edição de dados cadastrais do cliente.',
			'cadastro-cliente'     => 'Formulário de cadastro para novos clientes.',
		],
		'💰 Anuncie e Financiamento' => [
			'anuncie'        => 'Formulário para anunciar imóveis no portal.',
			'financiamento'  => 'Simulador de financiamento imobiliário com cálculo de parcelas.',
		],
		'📄 Institucional' => [
			'empresa'                 => 'Sobre a Direto na Planta — história, missão e valores.',
			'contato'                 => 'Fale conosco — formulário de contato.',
			'politica-de-privacidade' => 'Política de privacidade e proteção de dados.',
			'politica-de-cookies'     => 'Política de uso de cookies.',
			'termos-de-uso'           => 'Termos e condições de uso do portal.',
			'mapa-do-site'            => 'Índice completo de páginas do site.',
		],
	];

	try {
		$paginas = $db->get_results("SELECT titulo, permalink, description FROM {$tables['PAGINAS']} ORDER BY permalink");

		// Indexa por permalink limpo (sem parâmetros dinâmicos)
		$indexed = [];
		foreach ($paginas as $p) {
			$key = preg_replace('/\{[^}]+\}/', '', $p->permalink);
			$key = trim(str_replace('//', '/', $key), '/');
			if (empty($key)) $key = 'index';
			if (in_array($key, $excludedPages, true)) continue;
			$indexed[$key] = $p;
		}

		$baseUrl = HTTP;
		$titulo  = EMPRESA ?: 'Direto na Planta';

		$out  = "# {$titulo}\n\n";
		$out .= "> Portal imobiliário — imóveis na planta, empreendimentos, construtoras e blog.\n\n";
		$generatedKeys = [];

		foreach ($sections as $sectionTitle => $pages) {
			$out .= "## {$sectionTitle}\n\n";

			foreach ($pages as $key => $defaultDesc) {
				if (in_array($key, $excludedPages, true)) continue;
				$page = $indexed[$key] ?? null;

				if ($page) {
					$generatedKeys[$key] = true;
					$cleanUrl = preg_replace('/\{[^}]+\}/', '', $page->permalink);
					$cleanUrl = trim(str_replace('//', '/', $cleanUrl), '/');
					$url   = ($key === 'index') ? rtrim($baseUrl, '/') . '/' : rtrim($baseUrl, '/') . '/' . $cleanUrl;
					$title = $page->titulo ?: $key;
					$desc  = !empty($page->description) ? $page->description : $defaultDesc;

					$out .= "- [{$title}]({$url}): {$desc}\n";
				} else {
					$manual = $manualPages[$key] ?? null;
					if ($manual) {
						$generatedKeys[$key] = true;
						$url = ($key === 'index') ? rtrim($baseUrl, '/') . '/' : rtrim($baseUrl, '/') . '/' . $key;
						$out .= "- [{$manual['title']}]({$url}): {$manual['desc']}\n";
					}
				}
			}

			$out .= "\n";
		}

		// Inclui automaticamente páginas novas cadastradas no CMS.
		$additionalPages = array_diff_key($indexed, $generatedKeys);
		if (!empty($additionalPages)) {
			$out .= "## Outras páginas públicas\n\n";

			foreach ($additionalPages as $key => $page) {
				$cleanUrl = preg_replace('/\{[^}]+\}/', '', $page->permalink);
				$cleanUrl = trim(str_replace('//', '/', $cleanUrl), '/');
				$url = ($key === 'index') ? rtrim($baseUrl, '/') . '/' : rtrim($baseUrl, '/') . '/' . $cleanUrl;
				$title = $page->titulo ?: $key;
				$desc = !empty($page->description) ? $page->description : 'Página pública do Direto na Planta.';

				$out .= "- [{$title}]({$url}): {$desc}\n";
			}

			$out .= "\n";
		}

		// Escreve apenas llms.txt
		file_put_contents(ROOT . '/llms.txt', $out);

		// Remove llms-full.txt se existir (não queremos mais expor detalhes internos)
		$fullPath = ROOT . '/llms-full.txt';
		if (file_exists($fullPath)) {
			unlink($fullPath);
		}

		header('Location: ' . HTTP_GESTOR . 'form/' . SELF_PAG . '?tab=4&gerar_llms_txt=ok');
		exit;

	} catch (Exception $e) {
		error_log('Erro ao gerar llms.txt: ' . $e->getMessage());
		header('Location: ' . HTTP_GESTOR . 'form/' . SELF_PAG . '?tab=4&gerar_llms_txt=erro');
		exit;
	}
}

if($_GET['gerar_robots_txt']=='ok') {
	$alertSuccess = true;
	$alertMessage = 'Arquivo <strong>robots.txt</strong> gerado com sucesso na raiz do site!';
}

if($_GET['gerar_robots_txt']=='erro') {
	$alertSuccess = false;
	$alertMessage = 'Erro ao gerar o robots.txt. Verifique as permissões de escrita na raiz do site.';
}


# ═══════════════════════════════════════════════════════════
# GERAR ROBOTS.TXT
# ═══════════════════════════════════════════════════════════
if (isset($_GET['gerar_robots_txt']) && $_GET['gerar_robots_txt'] == 1) {

	try {
		$out  = "# robots.txt — Direto na Planta\n";
		$out .= "# Gerado em " . date('Y-m-d H:i:s') . "\n\n";
		$out .= "User-agent: *\n";
		$out .= "Allow: /\n\n";
		$out .= "# Endpoints internos (não precisam ser indexados)\n";
		$out .= "Disallow: /app/\n";
		$out .= "Disallow: /temp_file/\n";
		$out .= "Disallow: /vendor/\n\n";
		$out .= "# Sitemap\n";
		$out .= "Sitemap: " . HTTP . "/sitemap.xml\n";

		file_put_contents(ROOT . '/robots.txt', $out);

		header('Location: ' . HTTP_GESTOR . 'form/' . SELF_PAG . '?tab=4&gerar_robots_txt=ok');
		exit;

	} catch (Exception $e) {
		error_log('Erro ao gerar robots.txt: ' . $e->getMessage());
		header('Location: ' . HTTP_GESTOR . 'form/' . SELF_PAG . '?tab=4&gerar_robots_txt=erro');
		exit;
	}
}