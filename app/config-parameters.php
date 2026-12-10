<?php

/*
|--------------------------------------------------------------------------
| SET ADDITIONAL PARAMETERS
|--------------------------------------------------------------------------
|
| Sets fixed information.
|
*/

# PARAMETERS
$_secrets = is_file(__DIR__ . '/config-secrets.php') ? require __DIR__ . '/config-secrets.php' : [];

$_param = [
	'assets-cache-bust'	 	 => false,  // forces the update of CSS/JS files in the browser (bypasses cache)

	'accept-cookies' 		 => 'accept-cookies-'.clean_string(TITLE_SHORT),
	// 'logo-email' 			 => IMG.'logo-email.png',
	'logo-email' 			 => 'https://imovelbarato.com/assets/img/logo-email-mkt.png',
	
	'google-maps-key'		 		=> 'AIzaSyBMEszcsqjfYI87NbydEr3ms5uE8uyHJ3s',
	'google-maps-key-server-side' 	=> $_secrets['google-maps-key-server-side'] ?? '',
	'google-maps-id'		 		=> '5475319acb31ead67dedf644',  // Google Maps mapId for custom styles

	'imovel-lancamento-dias' 		=> 180,
	'anuncio-titulo-min-caracteres' => 25,
	'anuncio-titulo-max-caracteres' => 110,

	'groq-api-key'			 => $_secrets['groq-api-key'] ?? '',
	'gemini-api-key'		 => $_secrets['gemini-api-key'] ?? '',

	'investidor-tooltip'	 => 'Empreendimentos que oferecem condições especiais para pagamento à vista, com oportunidades diferenciadas para quem busca investir.',
];


# SET INF FIX

$aTipoCaracteristicasImovel = [
	'1' => 'Imóvel', 
	'2' => 'Empreendimento', 
	'3' => 'Lazer e Esporte', 
	'4' => 'Segurança', 
];

$aTiposCategoriaImovel = [
	'1' => 'Residencial', 
	'2' => 'Comercial', 
];

$aSelectOptionsNumbers = [
	'0' => '0', 
	'1' => '1', 
	'2' => '2', 
	'3' => '3', 
	'4' => '4', 
	'5' => '5 ou mais', 
];

$aReajusteValorImovel = [
	'INCC' => 'INCC',
	'CUB'  => 'CUB',
	'IPCA' => 'IPCA',
];