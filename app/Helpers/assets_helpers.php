<?php

function javascript_enqueue($location='home',$return='echo') {
	global $javascript, $_param;

	$_html = [];
	
	foreach($javascript as $js)
	{
		$filePath = ($location=='home'?ASSETS:ASSETS_GESTOR).'js/'.$js;

		if (!empty($_param['assets-cache-bust'])) {
			$relativePath = substr($filePath, strlen(HTTP));
			$v = filemtime(ROOT . $relativePath);
		} elseif (LOCALHOST) {
			$v = rand(1, 99999);
		} else {
			$v = '';
		}

		$vSuffix = $v ? '?v='.$v : '';
		$_html[] = '<script src="'.$filePath.$vSuffix.'" defer></script>';
	}
	
	if($return=='return') return implode("\n",$_html);
	else echo "\n".implode("\n",$_html);
}

function add_javascript($array) {
	global $javascript;
	foreach($array as $file) if(!in_array($file,$javascript)) array_push($javascript, $file);
}

function style_enqueue($location='home',$return='echo') {
	global $style, $_param;

	$_html = [];

	foreach($style as $css)
	{
		$filePath = ($location=='home'?ASSETS:ASSETS_GESTOR).$css;

		if (!empty($_param['assets-cache-bust'])) {
			$relativePath = substr($filePath, strlen(HTTP));
			$v = filemtime(ROOT . $relativePath);
		} elseif (LOCALHOST) {
			$v = rand(1, 99999);
		} else {
			$v = '';
		}

		$vSuffix = $v ? '?v='.$v : '';
		$_html[] = '<link rel="stylesheet" href="'.$filePath.$vSuffix.'" type="text/css" />';
	} 

	if($return=='return') return implode("\n",$_html);
	else echo implode("\n",$_html);
}

function add_style($array) {
	global $style;
	foreach($array as $file) if(!in_array($file,$style)) array_push($style, $file);
}