<?php

$pg = $_SEO["permalink"];


# PAGES WITH MENU TRANSPARENT

$aPagesMenuTransparent = [
	'institucional',
	'construtoras',
	'financiamento',
	'anuncie',
];



$menu = [
	// [
	// 	'alias'    => 'index',       
	// 	'permalink'=> 'index',     
	// 	'label'    => 'Home'
	// ],

	[
		'alias'    => 'imoveis',
		'permalink'=> ['imoveis-na-planta', 'imovel'],
		'label'    => 'Imóveis na Planta',
		'submenu'  => [
			[
				'alias'    => 'imoveis',
				'permalink'=> 'imoveis-na-planta',
				'label'    => 'Todos os Imóveis',	
			],
			[
				'alias'    => 'imoveis-lancamentos',
				'permalink'=> 'imoveis-lancamentos',
				'label'    => 'Lançamentos',
			],
			[
				'alias'    => 'imoveis-destaques',
				'permalink'=> 'imoveis-destaques',
				'label'    => 'Destaques',
				// 'param'    => '?diferenciais=destaques',
			],
			[
				'alias'    => 'busque-no-mapa',
				'permalink'=> 'busque-no-mapa',
				'label'    => 'Busque no Mapa',
			],
			[
				'alias'    => 'imoveis-visitados',
				'permalink'=> 'imoveis-visitados',
				'label'    => 'Imóveis Visitados',
			],
			[
				'alias'    => 'empreendimentos',
				'permalink'=> 'empreendimentos',
				'label'    => 'Empreendimentos',
			],
			[
				'alias'    => 'dashboard-favoritos',
				'permalink'=> 'meus-favoritos',
				'label'    => 'Meus Favoritos',
			],
		]
	],

	[
		'alias'    => 'construtoras',
		'permalink'=> ['construtoras', 'construtora'],
		'label'    => 'Construtoras'
	],

	[
		'alias'    => 'financiamento',
		'permalink'=> 'financiamento',
		'label'    => 'Financiamento'
	],

	[
		'alias'    => 'blog',
		'permalink'=> ['blog', 'post'],
		'label'    => 'Blog'
	],

	[
		'alias'    => 'anuncie',
		'permalink'=> 'anuncie',
		'label'    => 'Anuncie'
	],

	[
		'alias'    => 'contato',
		'permalink'=> 'contato',
		'label'    => 'Fale Conosco',
	],
];

# CHECK LOGIN CLIENTE

$clienteAuthData = get_cliente_header_auth_data();


# LINKS MENU DASHBOARD


if ($clienteAuthData['is_logged']) {

	$dashboardDropdownLinks = [
		[
			'alias' => 'dashboard-index',
			'icon'  => 'th-large',
			'label' => 'Dashboard',
		],
		[
			'alias' => 'dashboard-perfil',
			'icon'  => 'user-o',
			'label' => 'Meus Dados',
		],
	];

	if (!empty($clienteAuthData['is_anunciante']))
	{
		$dashboardDropdownLinks[] = [
			'alias' => 'dashboard-meus-empreendimentos',
			'icon'  => 'building-o',
			'label' => 'Meus Empreendimentos',
		];

		$dashboardDropdownLinks[] = [
			'alias' => 'dashboard-meus-anuncios',
			'icon'  => 'object-group',
			'label' => 'Minha Plantas',
		];

		if (!empty($clienteAuthData['is_corretor'])) {
			$dashboardDropdownLinks[] = [
				'alias' => 'dashboard-minhas-construtoras',
				'icon'  => 'building',
				'label' => 'Minhas Construtoras',
			];
		}

		$dashboardDropdownLinks[] = [
			'alias' => 'dashboard-financeiro',
			'icon'  => 'money',
			'label' => 'Financeiro',
		];

		$dashboardDropdownLinks[] = [
			'alias' => 'dashboard-leads',
			'icon'  => 'envelope-open-o',
			'label' => 'Leads',
		];
	}
	else
	{

		$dashboardDropdownLinks[] = [
			'alias' => 'dashboard-visitados',
			'icon'  => 'eye',
			'label' => 'Imóveis Visitados',
		];

		$dashboardDropdownLinks[] = [
			'alias' => 'dashboard-alertas',
			'icon'  => 'bell-o',
			'label' => 'Alertas de Imóveis',
		];

		$dashboardDropdownLinks[] = [
			'alias' => 'dashboard-anuncios-contatados',
			'icon'  => 'envelope-o',
			'label' => 'Anúncios Contatados',
		];
	}

}


if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}

if (empty($_SESSION['csrf_imovel_evento'])) {
	$_SESSION['csrf_imovel_evento'] = bin2hex(random_bytes(32));
}

if (empty($_SESSION['csrf_banner_cliente'])) {
	$_SESSION['csrf_banner_cliente'] = bin2hex(random_bytes(32));
}

$csrfImovelEvento  = $_SESSION['csrf_imovel_evento'];
$csrfBannerCliente = $_SESSION['csrf_banner_cliente'];


?>
<!doctype html>
	<html class="no-js" lang="<?php echo get_code_lang($lang); ?>">
	<head>
		<?php if(!LOCALHOST && !IS_LIGHTHOUSE && GOOGLE_ANALYTICS) { // ANALYTICS ?>

		<!-- Global site tag (gtag.js) - Google Analytics -->
		<script async src="https://www.googletagmanager.com/gtag/js?id="<?php echo GOOGLE_ANALYTICS; ?>"></script>
		<script>
			window.dataLayer = window.dataLayer || [];
		 	function gtag(){dataLayer.push(arguments);}
		  	gtag('js', new Date());

		  	gtag('config', '<?php echo GOOGLE_ANALYTICS; ?>');
		</script>

		<?php } ?>

		<title><?php echo $_SEO["title"]; ?></title>

		<!-- METATAGS -->
		<meta charset="utf-8" />
		<meta name="description" content="<?php echo $_SEO["description"]; ?>" />

		<?php if (!empty($_SEO["noindex"])) { ?>
		<meta name="robots" content="noindex,nofollow" />
		<?php } ?>

		<link rel="canonical" href="<?php echo PageCanomical(); ?>" />

		<?php if(!IS_LIGHTHOUSE) { // ANALYTICS ?>

		<!-- FONTS -->
		<link rel="preconnect" href="https://fonts.googleapis.com">
		<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
		<link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
		<?php if( $pg=="institucional") echo '<link rel="stylesheet" href="https://use.typekit.net/kvt7uyl.css">'; ?>

		<?php } ?>

		<!-- MOBILE -->
		<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=<?php echo IS_LIGHTHOUSE ? '5' : '1'; ?>" />
		<meta name="mobile-web-app-capable" content="yes" />
		<meta name="format-detection" content="telephone=no">
		<meta name="Author" content="Quax - Sites & Sistemas (quax.com.br)" />

		<!--  FAVICON -->
		<?php include VIEWS . 'includes/header-favicon.php'; ?>

		<meta property="og:site_name" 		content="<?php echo TITLE_SHORT; ?>">
		<meta property="og:type" 			content="website">

		<?php if($_SEO["active-og"]){ ?>
		<meta property="og:title" 			content="<?php echo $_SEO["title_share"]; ?>">
		<meta property="og:image" 			content="<?php echo $_SEO["image-share"]; ?>">
		<meta property="og:image:type"   	content="image/jpeg">
		<meta property="og:image:width"  	content="150">
		<meta property="og:image:height" 	content="150">
		<meta property="og:description"  	content="<?php echo $_SEO["desc-share"]; ?>">
		<?php }else{ ?>
		<meta property="og:title" 			content="<?php echo $_SEO["title"]; ?>">
		<meta property="og:description"  	content="<?php echo $_SEO["description"]; ?>">
		<meta property="og:image" 			content="<?php echo IMG; ?>image-share.jpg">
		<meta property="og:image:type" 		content="image/jpeg">
		<?php } ?>

		<?php
		// se quiser retirar a barra invertida json_encode((string) HTTP, JSON_UNESCAPED_SLASHES)

		$jsConsts = [
			'const DNP=' . json_encode('69cdd79d9606f5ed1420d349712e1d24cf6b45d7087fc8c25dca6d95d2a6adbc69cdd79d9606f5ed1420d349712e1d24cf6b45d7087fc8c25dca6d95d2a6adbc') . ';',
			'const IS_MOBILE=' . json_encode((string) $MOBILE) . ';',
			'const IS_TABLET=' . json_encode((string) $TABLET) . ';',
			'const EMPRESA=' . json_encode((string) EMPRESA) . ';',
			'const PAGE=' . json_encode((string) $pg) . ';',
			'const SHOW_PRE_LOAD=' . json_encode((string) SHOW_PRE_LOAD) . ';',
			'const HTTP=' . json_encode((string) HTTP) . ';',
			'const ASSETS=' . json_encode((string) ASSETS) . ';',
			'const SERVICES=' . json_encode((string) (HTTP . '/app/Http/services/')) . ';',
			'const GOOGLE_MAP_ID=' . json_encode((string) ($_param['google-maps-id'] ?? '')) . ';',
			'const IS_CLIENT_LOGGED=' . ($clienteAuthData['is_logged'] ? 'true' : 'false') . ';',
			'const CLIENTE_FAVORITO_TOKEN=' . json_encode((string) ($clienteAuthData['favorito_token'] ?? '')) . ';',
			'const IMOVEL_EVENT_TOKEN=' . json_encode((string) ($csrfImovelEvento ?? '')) . ';',
			'const BANNER_CLIENTE_TOKEN=' . json_encode((string) ($csrfBannerCliente ?? '')) . ';',
			'const IS_LIGHTHOUSE=' . (IS_LIGHTHOUSE ? 'true' : 'false') . ';',
		];

		if ($clienteAuthData['is_logged']) {
			$jsConsts[] = 'const CLIENTE_NOME=' . json_encode(base64_encode((string) ($clienteAuthData['nome'] ?? ''))) . ';';
			$jsConsts[] = 'const CLIENTE_EMAIL=' . json_encode(base64_encode((string) ($clienteAuthData['email'] ?? ''))) . ';';
			$jsConsts[] = 'const CLIENTE_TELEFONE=' . json_encode(base64_encode((string) ($clienteAuthData['telefone'] ?? ''))) . ';';
		}
		?>

		<script><?= implode(' ', $jsConsts); ?></script>

  		<?php echo style_enqueue('home','return'); ?>

		<!-- INSERT CODE HEAD -->
		<?php if( !IS_LIGHTHOUSE ) echo $qConfig->incorporar_head; ?>

		<!-- DADOS ESTRUTURADOS GLOBAL (Organization + WebPage; WebSite na home) -->
		<?php include SECTIONS . 'structured-data-global.php'; ?>

	</head>





	



<body id="topo">

	<?php //include VIEWS . "sections/popup.php"; ?>





	<header class="pl30-tablet pr0-tablet pl20-mobile pr20-mobile 
		<?=$pg != 'index' ? 'is-sub' : ''; ?>  
		<?=in_array($pg, $aPagesMenuTransparent) ? 'is-transparent' : ''; ?>
		<?= $clienteAuthData['is_logged'] ? 'pl25 pr10' : 'pl40 pr40'; ?>
	">
	

		<nav class="is-relative" role="navigation" aria-label="main navigation">

			<div class="columns is-mobile is-vcentered pt10 pt0-tablet pt0-mobile">


				<!-- BURGER MENU MOBILE -->

				<div class="column is-narrow-tablet is-2-mobile has-text-right pr15 is-hidden-widescreen">
				<button class="navbar-burger ml5-mobile" aria-label="Abrir menu de navegação" aria-expanded="false" aria-controls="menu-fixed" title="Menu de navegação">
					<span aria-hidden="true"></span>
					<span aria-hidden="true"></span>
					<span aria-hidden="true"></span>
				</button>
			</div>


				<div class="column is-2-widescreen is-3-desktop is-3-tablet is-8-mobile pl5-mobile pt8 pt15-mobile">
					<a href="<?=route('index'); ?>" title="Portal de Lançamentos Imobiliários - Direto na Planta">
						<?=getImg('logo-direto-na-planta.svg', 'Portal de Lançamentos Imobiliários - Direto na Planta', 'logo is-block', null, null, null, '240', '39', false, '', 'eager'); ?>
					</a>
				</div>



				<div class="column is-1-widescreen is-1-desktop is-9-tablet pl40 is-hidden-touch"></div>



				<!-- MENU -->

                <div class="column is-6-widescreen is-3-desktop is-4-tablet animation_right is-hidden-mobile pt10">
                    <div class="links is-relative is-uppercase" role="menubar" aria-label="Menu de navegação principal">
						<?php echo renderMenuHeader($menu, $pg); ?>
                    </div>
                </div>

                <!-- /MENU -->




				<div class="column is-3-widescreen is-4-desktop is-4-tablet is-hidden-mobile has-text-right pt5 pt12-tablet pr5-tablet">

					<?php if ($clienteAuthData['is_logged']) : ?>

					<div class="is-flex is-align-items-center is-justify-content-flex-end">

						<div class="btn-favoritos-wrap mr20">
							<a href="<?= route('dashboard-favoritos'); ?>" class="fs-14 mt0 mb0 btn-favoritos-header" title="Meus Favoritos">
								<span><i class="fa fa-heart-o mr5"></i> Favoritos</span>
							</a>
							<span class="btn-favoritos-badge js-favorites-count" data-count="<?= (int) ($clienteAuthData['total_favoritos'] ?? 0); ?>"><?= (int) ($clienteAuthData['total_favoritos'] ?? 0); ?></span>
						</div>

						<div class="navbar-item has-dropdown is-inline-block is-hoverable mr30 mr0-tablet">
							<?php
							$nomeCompleto = trim((string) ($clienteAuthData['nome'] ?? ''));
							$nomeExibicao = $nomeCompleto !== '' ? preg_split('/\s+/', $nomeCompleto)[0] : '';
							$letraAvatar  = name_initial($nomeExibicao);
							?>

							<a href="javascript:void(0)" class="item-user" role="button" aria-haspopup="menu" aria-expanded="false" aria-controls="menu-usuario" title="Minha Conta">
								<span class="avatar"><?= $letraAvatar; ?></span> <span class="item-user__name"><?= e($nomeExibicao); ?></span>
							</a>


							<div class="navbar-dropdown dashboard is-boxed has-text-left menu-user" id="menu-usuario" role="menu" aria-label="Menu do usuário">
								<?php foreach ($dashboardDropdownLinks as $dashboardLink) : ?>
								<a href="<?= route($dashboardLink['alias']); ?>" role="menuitem" title="<?= e($dashboardLink['label']); ?>"><i class="fa fa-<?= e($dashboardLink['icon']); ?> mr5 color-primary"></i> <?= e($dashboardLink['label']); ?></a>
							<?php endforeach; ?>

							<a href="<?= route('dashboard-logout') . '?token=' . urlencode($clienteAuthData['logout_token']); ?>" role="menuitem" title="Sair da conta">
									<div class="btn is-primary mt0 mb0 fs-10 w100">
										<i class="fa fa-sign-out mr5"></i> Sair
									</div>
								</a>
							</div>
						</div>
					</div>


					<?php else : ?>


					<?php
					renderBtn([
						'href'   => route('cadastro-cliente'),
						'text'   => 'Cadastre-se',
						'class'  => 'mt0 mb0',
						'attrs' => [
							'title' => 'Cadastre-se',
						],
					]);
					?>

					<?php
					renderBtn([
						'href'   =>  '#',
						'text'   => 'Entrar',
						'class'  => 'open-box-entrar mt0 mb0 ml15',
						'attrs' => [
							'aria-haspopup' => 'true',
							'aria-expanded' => 'false',
							'title' => 'Entrar na minha conta',
							'role' => 'button',
						],
					]);
					?>

					<?php endif; ?>

				</div>



				

			</div>

		</nav>


	</header>











	<?php include VIEWS . "includes/box-login.php"; ?>
	










	<!-- MENU FIXED -->

	<div class="menu-fixed" id="menu-fixed" role="dialog" aria-modal="true" aria-labelledby="menu-fixed-title" aria-describedby="menu-fixed-description">
		<div class="container-menu">

			<h2 id="menu-fixed-title" class="sr-only">Menu de navegação</h2>
			<p id="menu-fixed-description" class="sr-only">Use as teclas de seta para navegar entre os itens do menu.</p>

			<div class="bt-close-menu" role="button" tabindex="0" aria-label="Fechar menu" title="Fechar menu"> <i class="fa fa-times is-block" aria-hidden="true"></i> </div>

			<?=getImg('logo-direto-na-planta.svg', 'Portal de Lançamentos Imobiliários - Direto na Planta', 'logo', null, null, null, '175', '29', false, '', 'eager'); ?>


			<?php if ($clienteAuthData['is_logged']) : ?>

			<div class="columns is-mobile mt20 is-vcentered waypoint">
				<div class="column is-8 pr0">

					<a href="<?= route('dashboard-index'); ?>" title="Dashboard">

						<div class="box-user-menu-fixed xmb20">
							<div class="avatar"><?= name_initial($clienteAuthData['nome'] ?? ''); ?></div>
							<div class="user-info">
								<strong><?= e($clienteAuthData['nome'] ?? ''); ?></strong>
								<span><?= e($clienteAuthData['email'] ?? ''); ?></span>
								
								<span class="mt5 badge-plano badge-plano-<?= e($clienteAuthData['plano_id'] ?? '1'); ?>">Plano <?= e($clienteAuthData['plano_nome'] ?? ''); ?></span>
							</div>
						</div>

					</a>
				</div>

				<div class="column is-4 has-text-right">
					<a href="<?= route('dashboard-logout') . '?token=' . urlencode($clienteAuthData['logout_token']); ?>" class="is-block" title="Sair da conta">
						<div class="btn is-primary mt0 mb0">
							<i class="fa fa-sign-out mr5"></i> Sair
						</div>
					</a>
				</div>
			</div>

			<?php else : ?>

			<div class="waypoint">
				<?php
				renderBtn([
					'elm'  =>  'div',
					'text'  => 'Acessar minha conta',
					'class' => 'is-primary open-box-entrar mb20 w100',
					'icon'  => 'sign-in',
					'attrs' => [
						'aria-haspopup' => 'true',
						'aria-expanded' => 'false',
						'title' => 'Acessar minha conta',
						'role' => 'button',
						'tabindex' => '0',
					],
				]);
			?>
			</div>

			<?php endif; ?>


			<ul class="mt20 waypoint" role="menu" aria-label="Menu de navegação principal">
				<?php echo renderMenuMobile($menu, $pg); ?>
			</ul>





			<?php if ($clienteAuthData['is_logged']) : ?>

			<hr class="mt40 mb40 is-gray is-1 waypoint">


			<!-- MENU PARA USER LOGADO -->

			<ul class="waypoint" role="menu" aria-label="Menu do usuário">
				<?php foreach ($dashboardDropdownLinks as $dashboardLink) : ?>
				<li role="none"><a href="<?= route($dashboardLink['alias']); ?>" role="menuitem" class="menu-item box-special" title="<?= e($dashboardLink['label']); ?>"><?= e($dashboardLink['label']); ?></a></li>
				<?php endforeach; ?>
			</ul>

			<?php endif; ?>
		</div>

	</div>

	<!-- /MENU FIXED -->


	<main role="main">