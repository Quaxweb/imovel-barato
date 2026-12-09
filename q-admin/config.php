<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
	$secureCookie = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off');
	session_set_cookie_params([
		'httponly' => true,
		'secure' => $secureCookie,
		'samesite' => 'Lax',
		'path' => '/'
	]);
	session_start();
}


require_once __DIR__ . "/../app/config.php";
require_once APP_CLASS . "Class.login.php";
require_once ROOT_GESTOR . "/php/functions.php";


$userClass = new Usuario();

$idUser 		= $userClass->getId();
$loginUser		= $userClass->getUser();
$nomeUser 		= $userClass->getAutor();
$acessoUser 	= $userClass->getAcesso();
$categoriaUser 	= $userClass->getCategoria();



/*
|--------------------------------------------------------------------------
| SET LIST MENU
|--------------------------------------------------------------------------
|
| List of menu.
|
*/

$arMenu = [

	'Início' => [
		'show' 		=> true,
		'icon' 		=> 'home',
		'access'  	=> 'FULL',
		'file' 		=> 'index.php',
		'submenu' 	=> NULL
	],


	'Contratos' => [
		'access'  	=> 18,
		'show' 		=> true,
		'icon' 		=> 'file-text-o',
		'file' 		=> 'list/contratos.php',
		'submenu' 	=> NULL
	],


	'Financeiro' => [
		'access'  	=> 17,
		'show' 		=> true,
		'icon' 		=> 'money',
		'file' 		=> 'list/financeiro.php',
		'submenu' 	=> NULL
	],


	'Construtoras' => [
		'access'  	=> 5,
		'show' 		=> true,
		'icon' 		=> 'briefcase',
		'file' 		=> NULL,
		'submenu' 	=> [
			'Listar'	=> 'list/construtoras.php',
			'Leads'		=> 'list/construtoras-leads.php',
		]
	],


	'Plantas' => [
		'access'  	=> 4,
		'show' 		=> true,
		'icon' 		=> 'bullhorn',
		'file' 		=> NULL,
		'submenu' 	=> [
			'Listar Plantas'		=> 'list/imoveis.php',
			'Alterações Pendentes'	=> 'list/imoveis-pendentes.php',
			'Expirados'				=> 'list/imoveis-expirados.php',
		]
	],


	'Corretores' => [
		'access' 	=> 21,
		'show' 		=> true,
		'icon' 		=> 'user-circle-o',
		'file' 		=> NULL,
		'submenu' 		=> [
			'Listar' => 'list/anunciante-contas.php',
			'Leads' => 'list/corretores-leads.php',
		]
	],


	'Empreendimentos' => [
		'access'  	=> 16,
		'show' 		=> true,
		'icon' 		=> 'building-o',
		'file' 		=> NULL,
		'submenu' 	=> [
			'Listar'				=> 'list/empreendimentos.php',
			'Alterações Pendentes'	=> 'list/empreendimentos-pendentes.php',
			'Tipos de Imóveis'		=> 'list/imoveis-categorias.php',
			'Estágios das Obras'	=> 'list/imoveis-tipos-lancamentos.php',
		]
	],





	


	'Usuários Cadastrados' => [
		'access'  	=> 6,
		'show' 		=> true,
		'icon' 		=> 'user-o',
		'file' 		=> 'list/clientes.php',
		'submenu' 	=> NULL
	],


	'Planos de Anúncios' => [
        'access'  	=> 7,
        'show' 		=> true,
        'icon' 		=> 'sliders',
        'file' 		=> 'list/planos-anuncios.php',
        'submenu' 	=> NULL
    ],

	


	'Características Imóvel' => [
		'access'  	=> 10,
		'show' 		=> true,
		'icon' 		=> 'check',
		'file' 		=> NULL,
		'submenu' 	=> [
			'Apartamento'		=> 'list/caracteristicas-imovel.php',
			'Empreendimento'	=> 'list/caracteristicas-empreendimento.php',
			'Lazer e Esporte'	=> 'list/caracteristicas-lazer.php',
			'Segurança'			=> 'list/caracteristicas-seguranca.php',
		]
	],


	'Anúncio Interesse' => [
		'access'  	=> 15,
		'show' 		=> true,
		'icon' 		=> 'filter',
		'file' 		=> 'list/leads.php',
		'submenu' 	=> NULL
	],


	'Financiamento' => [
		'access'  	=> 20,
		'show' 		=> true,
		'icon' 		=> 'filter',
		'file' 		=> 'list/financiamentos.php',
		'submenu' 	=> NULL
	],


	'Índices' => [
		'access'  	=> 19,
		'show' 		=> true,
		'icon' 		=> 'line-chart',
		'file' 		=> NULL,
		'submenu' 	=> [
			'INCC'	=> 'list/reajuste-precos-incc.php',
			'CUB'	=> 'list/reajuste-precos-cub.php',
			'IPCA'	=> 'list/reajuste-precos-ipca.php',
		]
	],


	'Relatórios' => [
		'access'  	=> 8,
		'show' 		=> true,
		'icon' 		=> 'file-text-o',
		'file' 		=> NULL,
		'submenu' 	=> [
			// 'Anúncios mais visualizados' => 'report/rel-1.php',
			// 'Clientes mais ativos'		 => 'report/rel-1.php',
			'Visualização de Anúncios'	 => 'report/visualizacao-anuncios.php',
			'Faturamento'				 => 'report/faturamento.php',
			// 'Publicidades'				 => 'report/rel-1.php',
			'Histórico de Buscas'		 => 'list/historico-buscas.php',
		]
	],


	'Contrato Modelo' => [
		'access'  	=> 12,
		'show' 		=> true,
		'icon' 		=> 'file-text-o',
		'file' 		=> 'list/contratos-modelo.php',
		'submenu' 	=> NULL
	],


	'Conteúdo' => [
		'access'  	=> 9,
		'show' 		=> true,
		'icon' 		=> 'picture-o',
		'file' 		=> NULL,
		'submenu' 	=> [
			'Banners'			=> 'list/banners.php',
			'Banners Publicidade'	=> 'list/banners-publicidade.php',
			'Blog'				=> 'list/blog.php',
			'FAQ'				=> 'list/faq.php',
			// 'Depoimentos'		=> 'list/depoimentos.php',
			// 'Termos de Uso'		=> 'form/termos-uso.php',
		]
	],


	'Newsletter' => [
		'access'  	=> 11,
		'show' 		=> true,
		'icon' 		=> 'envelope-o',
		'file' 		=> 'list/newsletter.php',
		'submenu' 	=> NULL
	],
	

	'Usuários' => [
		'access'  	=> 3,
		'show' 		=> true,
		'icon' 		=> 'user-o',
		'file' 		=> 'list/usuarios.php',
		'submenu' 	=> NULL
	],


	'Páginas' => [
		'access'  	=> 1,
		'show' 		=> true,
		'icon' 		=> 'file-o',
		'file' 		=> 'list/paginas.php',
		'submenu' 	=> NULL
	],


	'Configurações' => [
		'access'  	=> 2,
		'show' 		=> true,
		'icon' 		=> 'cog',
		'file' 		=> 'form/configuracoes.php',
		'submenu' 	=> NULL
	],


	





	
	

	

	// 'Depoimentos' => [
	// 	'show' 		=> true,
	// 	'icon' 		=> 'comments-o',
	// 	'access'  	=> 10,
	// 	'file' 		=> 'list/depoimentos.php',
	// 	'submenu' 	=> NULL
	// ],

	// 'Banners' => [
	// 	'show' 		=> true,
	// 	'icon' 		=> 'picture-o',
	// 	'access'  	=> 6,
	// 	'file' 		=> 'list/banners.php',
	// 	'submenu' 	=> NULL
	// ],

	// 'Popup' => [
	// 	'show' 		=> true,
	// 	'icon' 		=> 'commenting-o',
	// 	'access'  	=> 8,
	// 	'file' 		=> 'list/popup.php',
	// 	'submenu' 	=> NULL
	// ],

	// 'Blog' => [
	// 	'show' 		=> true,
	// 	'icon' 		=> 'rss',
	// 	'access'  	=> 7,
	// 	'file' 		=> 'list/blog.php',
	// 	'submenu' 	=> NULL
	// ],
	
];




/*
|--------------------------------------------------------------------------
| SET LIST ACCESS FILE
|--------------------------------------------------------------------------
|
| List of allowed files per module.
|
*/

$LIST_ACCESS_FILE = [
	'FULL' => [
		'index.php', 
		'ajax/ajax-clear-string.php', 
		'ajax/ajax-cidades.php', 
		'ajax/ajax-image-functions.php', 
		'ajax/ajax-image-upload.php', 
		'ajax/ajax-save-order.php', 
		'ajax/ajax-delete-check.php', 
		'ajax/ajax-update-status.php', 
		'ajax/ajax-get-analytics-api.php', 
		'sair.php'
	],

	1  => [
		'list/paginas.php',
		'form/paginas.php'
	],

	2  => ['form/configuracoes.php'],

	3  => [
		'list/usuarios.php', 
		'form/usuarios.php'
	],

	/* ------------- */

	4 => [
		'list/imoveis.php',
		'form/imoveis.php', 

		'list/imoveis-pendentes.php',
		'list/imoveis-expirados.php',

		'form/imoveis-plantas.php', 

		'ajax/ajax-get-img-construtora.php', 
		'ajax/ajax-get-construtoras-corretor.php',
		'ajax/ajax-get-empreendimentos.php', 
		'ajax/ajax-get-empreendimento-imagens.php',
	],

	5  => [
		'list/construtoras.php',
		'form/construtoras.php',
		
		'list/construtoras-empreendimentos.php',
		'form/construtoras-empreendimentos.php',

		'ajax/ajax-videos.php',
		'ajax/ajax-gerar-contrato-construtora.php',
		'ajax/ajax-teste-email-construtora.php',

		'list/construtoras-leads.php',
		'form/construtoras-leads.php',
		
		'export/construtoras-leads.php',
	],

	17 => [
		'list/financeiro.php',
		'form/financeiro.php',
		'ajax/ajax-financeiro-fatura.php',
	],

	18 => [
		'list/contratos.php',
		'form/contratos.php',
		'ajax/ajax-gerar-contrato-construtora.php',
	],
	
	6  => [
		'list/clientes.php',
		'form/clientes.php',
	],
	
	
	7 => [
		'list/planos-anuncios.php',
		'form/planos-anuncios.php',
	],

	21 => [
		'list/anunciante-contas.php',
		'form/anunciante-contas.php',
		'form/corretores-construtoras.php',
		'list/corretores-leads.php',
		'form/corretores-leads.php',
		'ajax/ajax-gerar-contrato-construtora.php',
		'ajax/ajax-teste-email-anunciante.php'
	],

	8 => [
		'report/rel-1.php', 
		'report/faturamento.php',
		'report/visualizacao-anuncios.php',

		'list/historico-buscas.php',
	],

	9 => [
		'list/banners.php',
		'form/banners.php',
		'list/banners-publicidade.php',
		'form/banners-publicidade.php',
		'form/banners-publicidade-posicoes.php',
		'report/banner-publicidade.php',

		'list/blog.php', 
		'form/blog.php',

		'list/blog-categorias.php', 
		'form/blog-categorias.php',	

		'list/faq.php',
		'form/faq.php',

		'list/depoimentos.php',
		'form/depoimentos.php',

		'form/termos-uso.php',
	],

	10 => [
		'list/caracteristicas-imovel.php',
		'form/caracteristicas-imovel.php',

		'list/caracteristicas-lazer.php',
		'form/caracteristicas-lazer.php',

		'list/caracteristicas-empreendimento.php',
		'form/caracteristicas-empreendimento.php',

		'list/caracteristicas-seguranca.php',
		'form/caracteristicas-seguranca.php',
	],

	16 => [
		'list/empreendimentos.php',
		// 'form/empreendimentos.php',

		'list/empreendimentos-pendentes.php',

		'list/imoveis-categorias.php',
		'form/imoveis-categorias.php', 

		'list/imoveis-tipos-lancamentos.php',
		'form/imoveis-tipos-lancamentos.php', 
	],

	11 => [
		'list/newsletter.php',
	],

	12 => [
		'list/contratos-modelo.php',
		'form/contratos-modelo.php',
	],

	15 => [
		'list/leads.php',
		'form/leads.php',
		
		'export/leads.php',
	],

	19 => [
		'list/reajuste-precos-incc.php',
		'form/reajuste-precos-incc.php',
		'list/reajuste-precos-cub.php',
		'form/reajuste-precos-cub.php',
		'list/reajuste-precos-ipca.php',
		'form/reajuste-precos-ipca.php',

		'ajax/ajax-reajuste-count.php'
	],

	20 => [
		'list/financiamentos.php',
		'form/financiamentos.php',

		'export/leads-financiamento.php',
	],
	// 8 => [
	// 	'list/popup.php',
	// 	'form/popup.php', 
	// ],
	
];



/*
|--------------------------------------------------------------------------
| SET ARRAY FILE JS AND CSS
|--------------------------------------------------------------------------
|
*/

$javascript = [
	'bootstrap.js', 
	'jquery.tablesorter-pager.js', 
	'sweetalert2.min.js', 
	'script.admin.js'
];

$style = [
	'css/bootstrap.min.css',
	'css/style.css',
	'css/sweetalert2.min.css',
	'css/dark.css',
	'css/font-awesome.min.css'
];



/*
|--------------------------------------------------------------------------
| CHECK LOGIN
|--------------------------------------------------------------------------
|
*/

if( $userClass->usuarioLogado(true) === false )
{
	# CHECK IF REQUEST IS AJAX
	if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest')
	{
	    echo json_encode(['status'=>'login-expired']);
	} else {
	    $redirect = urlencode($_SERVER['REQUEST_URI']);
	    header("Location: ".HTTP_GESTOR."login.php?redirect={$redirect}");
	}

	exit;

} else {
	$RequestedPermission = $userClass->acessoPagina();

	if( $RequestedPermission !== true )
	{
		header("Location: " . HTTP_GESTOR . "?error=".base64_encode($RequestedPermission));
		exit;
	}
}




define('SELF_PAG', pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME));


# SEPARATOR TITLE
$separador = '<i class="sep fa fa-angle-right"></i>';

# ITEMS PER PAGE DEFAULT
$__ITEMS_PER_PAGE__ = 50;

# PATH IMG DEFAULT
$HTTP_UPLOADS_IMG = HTTP_UPLOADS_IMG;
$ROOT_UPLOADS_IMG = ROOT_UPLOADS_IMG;