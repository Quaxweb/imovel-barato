<?php

function get_code_lang($lang) {
	switch ($lang) {
		case 'pt': $code = "pt-BR"; 	break;
		case 'en': $code = "en-US"; 	break;
		case 'es': $code = "es-ES"; 	break;
		default  : $code = "pt-BR"; 	break;
	}

	return $code;
}

function geraSenha($tamanho=8, $maiusculas=true, $numeros=true, $simbolos=false)
{
	$lmin = 'abcdefghjkmnopqrstuvwxyz';
	$lmai = 'ABCDEFGHJKMNOPQRSTUVWXYZ';
	$num  = '1234567890';
	$simb = '!@#$%*-';
	$retorno = '';
	$caracteres = '';
	$caracteres .= $lmin;
	if ($maiusculas) $caracteres .= $lmai;
	if ($numeros) $caracteres .= $num;
	if ($simbolos) $caracteres .= $simb;
	$len = strlen($caracteres);
	for ($n = 1; $n <= $tamanho; $n++) {
	$rand = mt_rand(1, $len);
	$retorno .= $caracteres[$rand-1];
	}
	return $retorno;
}

function detectLighthouse(): bool {
    $agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $patterns = [
        'chrome-lighthouse',
        'lighthouse',
        'google/lighthouse',
        'pagespeed',
        'pagespeedinsights',
        'googleads-lighthouse',
        'headless',
        'webdriver',
    ];
    foreach ($patterns as $p) {
        if (stripos($agent, $p) !== false) {
            return true;
        }
    }
    return false;
}

function disableSmoothScroll() {
	global $style, $javascript;

	$style = array_diff($style, ['css/smooth-scroll-west.min.css']);
	$style = array_values($style); # REINDEX ARRAY

	$javascript = array_diff($javascript, ['smooth-scroll-west.min.js']);
	$javascript = array_values($javascript); # REINDEX ARRAY


	add_style([
		'css/native-scroll.css'
	]);

	add_javascript([
		'add-class-animated.js'
	]);
}

function isSafari() {
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    // Deve conter 'Safari' mas não conter 'Chrome' nem 'Chromium'
    return (
        strpos($userAgent, 'Safari') !== false &&
        strpos($userAgent, 'Chrome') === false &&
        strpos($userAgent, 'Chromium') === false &&
        strpos($userAgent, 'Edg') === false // Exclui o Microsoft Edge (baseado em Chromium)
    );
}