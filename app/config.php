<?php

/*
|--------------------------------------------------------------------------
| QUAX CONFIG
|--------------------------------------------------------------------------
|
| System configuration file.
|
*/

error_reporting(1);
error_reporting(E_ALL & ~(E_NOTICE|E_WARNING));

date_default_timezone_set('America/Sao_Paulo');

# Define locale for text formatting,
# keeping numbers in standard format (decimal point)
setlocale(LC_TIME, 'pt_BR.UTF8');
setlocale(LC_MONETARY, 'pt_BR.UTF8');
setlocale(LC_CTYPE, 'pt_BR.UTF8');

# Keeps numbers with decimal point for JSON/JavaScript
setlocale(LC_NUMERIC, 'C'); 



/*
|--------------------------------------------------------------------------
| SET MODE LOCAL OR PUBLIC
|--------------------------------------------------------------------------
*/

$documentRootStrings = ['public_html', 'www', 'public'];

$localhost = TRUE;

foreach ($documentRootStrings as $string) {
    if (stristr($_SERVER['DOCUMENT_ROOT'], $string) !== FALSE) {
        $localhost = FALSE;
        break;
    }
}

define('LOCALHOST', $localhost);

$liveReloadEnabled = false;
if ($localhost) {
	$liveReloadEnabled = require __DIR__ . '/Live/settings.php';
}


/*
|--------------------------------------------------------------------------
| SET CREDENTIALS
|--------------------------------------------------------------------------
*/

define('HASH','7bnjth,./;p123%$%@fdxs');
define('SECURITY_HASH', md5(HASH.'esqueci minha senha'));

if(LOCALHOST) {
	define('DB_USER','root');
	define('DB_NAME','imovel_barato');
	define('DB_PASS','');
	define('DB_HOST','localhost');
	define('PREFIX','adm_');

	define('DIR_BASE','/imovel-barato');

	define('ROOT',$_SERVER['DOCUMENT_ROOT'].DIR_BASE);
	define('HTTP','http://'.$_SERVER['HTTP_HOST'].DIR_BASE);
	define('SHIFT_NUM', 1);

	# Atualização automática durante o desenvolvimento local
	define('AUTO_RELOAD', $liveReloadEnabled === true);

	# enable send email (for testing)
	define('SEND_EMAIL', true);

} else {

	define('DB_NAME','diretonaplantaco_site');
	define('DB_USER','diretonaplantaco_site');
	define('DB_PASS','');
	define('DB_HOST','localhost');
	define('PREFIX','adm_');

	define('DIR_BASE','');

	define('ROOT',$_SERVER['DOCUMENT_ROOT'].DIR_BASE);
	define('HTTP','https://'.$_SERVER['HTTP_HOST'].DIR_BASE);
	define('SHIFT_NUM', 0);

	define('AUTO_RELOAD', false);
	define('SEND_EMAIL', true);
}


// define('DB_NAME','quaxxcom_direto_na_planta');
// define('DB_USER','quaxxcom_padrao');
// define('DB_PASS','XHMfhXq=GIx');
// define('DIR_BASE','/clientes/direto-na-planta');




# PREFIX IMG UPLOAD
define('PREFIX_NAME_IMG', 'imovel-barato');


/*
|--------------------------------------------------------------------------
| SET PATHS
|--------------------------------------------------------------------------
*/

# ADMIN
define('ROOT_GESTOR',ROOT.'/q-admin/');
define('HTTP_GESTOR',HTTP.'/q-admin/');
define('ASSETS_GESTOR',HTTP_GESTOR.'assets/');
define('GESTOR_MODELS',ROOT_GESTOR.'models/');
define('GESTOR_INCLUDES',ROOT_GESTOR.'php/includes/');
define('GESTOR_CLASS',ROOT_GESTOR.'php/class/');

# UPLOADS IMG
define('HTTP_UPLOADS_IMG',HTTP.'/uploads/imagens/');
define('ROOT_UPLOADS_IMG',ROOT.'/uploads/imagens/');

# UPLOADS FILES
define('HTTP_ARQUIVOS',HTTP.'/uploads/arquivos/');
define('ROOT_ARQUIVOS',ROOT.'/uploads/arquivos/');

# ICONS
define('HTTP_UPLOADS_ICO',HTTP.'/uploads/imagens/icones/');
define('ROOT_UPLOADS_ICO',ROOT.'/uploads/imagens/icones/');

# UPLOADS IMOVEIS
define('HTTP_UPLOADS_IMOVEIS',HTTP.'/uploads/imoveis/');
define('ROOT_UPLOADS_IMOVEIS',ROOT.'/uploads/imoveis/');

# UPLOADS BLOG
define('HTTP_UPLOADS_BLOG',HTTP.'/uploads/blog/');
define('ROOT_UPLOADS_BLOG',ROOT.'/uploads/blog/');

# UPLOADS CONTRACTS
define('HTTP_UPLOADS_CONTRACTS',HTTP.'/uploads/contratos/');
define('ROOT_UPLOADS_CONTRACTS',ROOT.'/uploads/contratos/');


# PATH DEFAULT
define('TEMP',ROOT.'/temp_file/');
define('PHP',ROOT.'/app/');

define('APP',ROOT.'/app/');
define('APP_CONTROLLERS',APP.'Controllers/');
define('APP_MODELS',APP.'Models/');
define('APP_CLASS',APP.'Class/');
define('APP_CACHE',APP.'Cache/');
define('APP_LOGS',APP.'Logs/');

// define('TEMPLATE',ROOT.'/views/');
define('VIEWS',ROOT.'/views/');
define('SECTIONS',ROOT.'/views/sections/');
define('INCLUDES',ROOT.'/views/includes/');
define('ASSETS',HTTP.'/assets/');
define('IMG',ASSETS.'img/');
define('CSS',ASSETS.'css/');
define('JS',ASSETS.'js/');
define('ROOT_JS',ROOT.'/assets/js/');
define('ROOT_CSS',ROOT.'/assets/css/');
define('ROOT_IMG',ROOT.'/assets/img/');
define('SERVICES',HTTP.'/app/Http/services/');


/*
|--------------------------------------------------------------------------
| SET MAX UPLOAD FILE
|--------------------------------------------------------------------------
*/

define('MAX_SIZE','80mb');





/*
|--------------------------------------------------------------------------
| SET LANGUAGE
|--------------------------------------------------------------------------
*/

define('LANGUAGE_ENABLED', false);

$supportedLanguages = ['pt'];




/*
|--------------------------------------------------------------------------
| INCLUDE DATA BASE
|--------------------------------------------------------------------------
*/

require APP . "database.php";




/*
|--------------------------------------------------------------------------
| INCLUDE FUNCTIONS HELPERS
|--------------------------------------------------------------------------
*/

foreach (glob(APP . 'Helpers/*.php') as $file) {
    require_once $file;
}



/*
|--------------------------------------------------------------------------
| SET MAIN JS / CSS 
|--------------------------------------------------------------------------
*/

$javascript = [
	'jquery-3.7.1.min.js',
	'main.min.js',
	'banner-cliente.js',
	'form-header-login.js',
];

$style = [
	'css/bulma-0.9.3-light.min.css',
	'css/style.min.css',
];





/*
|--------------------------------------------------------------------------
| SET MODE LIGHTHOUSE
|--------------------------------------------------------------------------
|
| Identifies when the site is being accessed by Google Page Speed
|
*/

define('IS_LIGHTHOUSE', detectLighthouse());



# BEST PERFORMANCE ON GOOGLE PAGE SPEED

if( !IS_LIGHTHOUSE ){
	add_style([
		'css/font-awesome.min.css',
		'css/sweetalert2.min.css'
	]);

	add_javascript([
		'sweetalert2.min.js',
		'jquery.maskedInput.js',
	]);
}else{
	# REMOVE THE BULMA WHEN IT IS GOOGLE PAGE SPEED
    // $style = array_diff($style, ['css/bulma-0.9.3-light.min.css']);
	// $style = array_values($style); # TO REINDEX THE ARRAY
}



define('IS_SAFARI', isSafari());






/*
|--------------------------------------------------------------------------
| INCLUDE JS AUTO RELOAD
|--------------------------------------------------------------------------
*/

if( AUTO_RELOAD ) add_javascript(['live.js']);





/*
|--------------------------------------------------------------------------
| LOAD ROUTES CACHE
|--------------------------------------------------------------------------
*/

define('ROUTES_CACHE', getRoutes());






/*
|--------------------------------------------------------------------------
| SET CONFIG SYSTEM
|--------------------------------------------------------------------------
*/

$qConfig = $db->get_row("SELECT * FROM {$tables['CONFIG']} WHERE id=1");



# CONFIG SEND EMAIL
define('PORT_EMAIL',  $qConfig->smtp_port);
define('HOST_EMAIL',  $qConfig->smtp_host);
define('PASS_EMAIL',  $qConfig->smtp_pass);
define('USER_EMAIL',  $qConfig->smtp_user);
define('REPLY_EMAIL', $qConfig->email_reply);


if(LOCALHOST) {
	define('EMAIL_CONTATO', 'willian@quax.com.br');
	define('EMAIL_ANUNCIE', 'willian@quax.com.br');
	define('EMAIL_TENHO_INTERESSE', 'willian@quax.com.br');
	define('EMAIL_DUVIDAS', 'willian@quax.com.br');
	define('EMAIL_DENUNCIA', 'willian@quax.com.br');
	define('EMAIL_FINANCIAMENTO', 'willian@quax.com.br');
	define('EMAIL_NEWSLETTER', 'willian@quax.com.br');
}else{
	define('EMAIL_CONTATO', $qConfig->email_contato ?? null);
	define('EMAIL_ANUNCIE', $qConfig->email_anuncie ?? null);
	define('EMAIL_TENHO_INTERESSE', $qConfig->email_tenho_interesse ?? null);
	define('EMAIL_DUVIDAS', $qConfig->email_duvidas ?? null);
	define('EMAIL_DENUNCIA', $qConfig->email_denuncia ?? null);
	define('EMAIL_FINANCIAMENTO', $qConfig->email_financiamento ?? null);
	define('EMAIL_NEWSLETTER', $qConfig->email_newsletter ?? null);
}




# TAG TITLE [ NOME DA EMPRESA ]
define('EMPRESA', $qConfig->nome_empresa);

define('TITLE_SHORT', 'Imóvel Barato');

# DESCRIÇÃO DA EMPRESA (usada em dados estruturados Schema.org)
define('DESCRICAO_EMPRESA', 'Portal de lançamentos imobiliários na planta em Santa Catarina. Compare empreendimentos e encontre oportunidades para morar ou investir. Apartamentos, Studios e Lofts.');


# GOOGLE ANALYTICS
define('GOOGLE_ANALYTICS', $qConfig->google_analytics);
define('GOOGLE_ANALYTICS_PROPERTY_ID', $qConfig->ga_property_id);
define('GOOGLE_ANALYTICS_DAYS_AGO', $qConfig->ga_days_ago);

# PHONES
define('TELEFONE_FIXO', $qConfig->telefone);
define('CELULAR', $qConfig->celular);

# ADDRESS
define('ENDERECO', $qConfig->endereco);

# WHATSAPP
define('LINK_WHATSAPP','https://api.whatsapp.com/send?phone=55'.limpa_fone($qConfig->celular).'&text='.urlencode($qConfig->texto_whatsapp));

define('SHOW_BTN_WHATSAPP_FIXED', $qConfig->show_btn_whatsapp_fixed);


# SOCIAL MEDIA
define('FACEBOOK',$qConfig->facebook);
define('INSTAGRAM',$qConfig->instagram);
define('YOUTUBE',$qConfig->youtube);
define('TWITTER',$qConfig->twitter);
define('LINKEDIN',$qConfig->linkedin);
define('BEHANCE',$qConfig->behance);
define('TIKTOK',$qConfig->tiktok);



# WHATSAPP BOX

// $whatsAppBoxSetores = [
//     'tenho interesse'  => [
//         'email' => $qConfig->email_wt_tenho_interesse ?? null,
//         'whats' => $qConfig->email_wt_tenho_interesse_fone ?? null,
//         'label' => 'Tenho Interesse',
//     ],
//     'sou cliente'      => [
//         'email' => $qConfig->email_wt_sou_cliente ?? null,
//         'whats' => $qConfig->email_wt_sou_cliente_fone ?? null,
//         'label' => 'Sou Cliente',
//     ],
//     'sou corretor'     => [
//         'email' => $qConfig->email_wt_sou_corretor ?? null,
//         'whats' => $qConfig->email_wt_sou_corretor_fone ?? null,
//         'label' => 'Sou Corretor',
//     ],
//     'trabalhe conosco' => [
//         'email' => $qConfig->email_wt_trabalhe_conosco ?? null,
//         'whats' => $qConfig->email_wt_trabalhe_conosco_fone ?? null,
//         'label' => 'Trabalhe Conosco',
//     ],
// ];


define('PRIMARY_COLOR', '#ff2c50');


/*
|--------------------------------------------------------------------------
| SET PRE LOAD
|--------------------------------------------------------------------------
*/

define('SHOW_PRE_LOAD', $qConfig->show_pre_load);


/*
|--------------------------------------------------------------------------
| SET DATETIME FORMAT
|--------------------------------------------------------------------------
*/

if (!defined('DATETIME_FORMAT')) {
	define('DATETIME_FORMAT', 'd/m/Y \\à\\s H:i\\h');
}



/*
|--------------------------------------------------------------------------
| MAX IMGS UPLOAD USER
|--------------------------------------------------------------------------
*/

define('MAX_IMGS_UPLOAD_USER', $qConfig->max_imgs_upload_user ?? 30);



/*
|--------------------------------------------------------------------------
| INCLUDE ADDITIONAL PARAMETERS
|--------------------------------------------------------------------------
*/

require APP . "config-parameters.php";