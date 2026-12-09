<?php

if (! function_exists('fullUrl')) {

	function fullUrl()
	{
	    // Determinar protocolo corretamente
	    $isSecure = false;
	    if (
	        (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
	        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
	        || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
	        || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
	    ) {
	        $isSecure = true;
	    }

	    $protocol = $isSecure ? 'https' : 'http';

	    // Porta (só incluir se não for padrão)
	    $port = '';
	    if (isset($_SERVER['SERVER_PORT'])) {
	        if (($isSecure && $_SERVER['SERVER_PORT'] != 443) ||
	            (!$isSecure && $_SERVER['SERVER_PORT'] != 80)
	        ) {
	            $port = ':' . $_SERVER['SERVER_PORT'];
	        }
	    }

	    // Host — usar HTTP_HOST se preferir, embora possa haver riscos de header injection
	    $host = $_SERVER['SERVER_NAME'];
	    // ou: $host = $_SERVER['HTTP_HOST'];

	    $uri = $_SERVER['REQUEST_URI'] ?? '';

	    return $protocol . '://' . $host . $port . $uri;
	}
}


function PageCanomical() {
	$parsed_url = parse_url( fullUrl() );
	$base_url   = $parsed_url['scheme'] . '://' . $parsed_url['host'] . $parsed_url['path'];
	return $base_url;
}


function returnFriendyURL() {
	$modrewrite = explode("/", str_replace(strrchr($_SERVER["REQUEST_URI"], "?"), "", $_SERVER["REQUEST_URI"]));
	$modrewrite = removeBlankElement($modrewrite);

	for ($i = 0; $i < SHIFT_NUM; $i++) {
		array_shift($modrewrite);
	}
	return $modrewrite;
}


function returnRouteURL() {
    // Remove os parâmetros da query string, se houver
    $modrewrite = explode("/", str_replace(strrchr($_SERVER["REQUEST_URI"], "?"), "", $_SERVER["REQUEST_URI"]));
    
    // Remove elementos vazios
    $modrewrite = array_values(array_filter($modrewrite, function($element) {
        return !empty($element);
    }));

    // Remove o número de níveis configurado em SHIFT_NUM
    for ($i = 0; $i < SHIFT_NUM; $i++) {
        array_shift($modrewrite);
    }

    // Retorna a URL amigável como uma string
    return implode("/", $modrewrite);
}


function safe_route($alias, $params = []) {

    // global $db, $tables;
    // $page = $db->get_row("SELECT permalink FROM {$tables['PAGINAS']} WHERE alias='{$alias}'");

    if( $alias == "index" ) return HTTP;


    $aliases = ROUTES_CACHE;
    // $aliases = getAliasCache(); // carrega ou cria o cache

    if (isset($aliases[$alias])) {
        // Simula o objeto retornado por get_row()
        $page = (object) ['permalink' => $aliases[$alias]];
    } else {
        $page = null; // ou trate como 404, se preferir
    }



    if (!$page) {
        throw new Exception("Route ['{$alias}'] not defined.");
    }

    // Base do permalink
    $permalink = $page->permalink;

    // Substituição dos parâmetros dinâmicos na URL, se houver
    foreach ($params as $key => $value) {
        // Remove o ? se for parâmetro opcional
        $permalink = str_replace(["{" . $key . "?}", "{" . $key . "}"], $value, $permalink);
    }

    // Remove parâmetros opcionais não fornecidos (que ainda contêm {param?})
    $permalink = preg_replace('/\/?\{[^}]+\?\}/', '', $permalink);
    
    // Remove parâmetros obrigatórios não fornecidos (deixa o erro aparecer ou trata)
    if (preg_match('/\{[^}]+\}/', $permalink)) {
        // Ainda existem parâmetros obrigatórios não substituídos
        preg_match_all('/\{([^}?]+)\}/', $permalink, $missing);
        throw new Exception("Route ['{$alias}'] missing required parameters: " . implode(', ', $missing[1]));
    }

    // Remove barras duplicadas ou trailing slashes criadas pela remoção de parâmetros
    $permalink = preg_replace('#/+#', '/', $permalink);
    $permalink = rtrim($permalink, '/');


    // Adiciona o idioma, se ativado
    if (LANGUAGE_ENABLED && LANG) {
        $permalink = rtrim($permalink, '/') . '/' . LANG;
    }

    // Retorna a URL completa
    return HTTP . '/' . ltrim($permalink, '/');
}


function route($alias, $params = []) {
    try {
        return safe_route($alias, $params);
    } catch (Exception $e) {

		if(!LOCALHOST)
		{
			header('location:' . HTTP . '/' .$alias);
			return false;
		}
		else
		{
			// Captura as informações de erro detalhadas
			$errorTitle    = $e->getMessage();

			$errorMessage = "";
			$errorCall = "";

			$errorCall .= "Call: " . $e->getTrace()[1]['file'] . "(" .$e->getTrace()[1]['line'] .") ";
			$errorCall .= $e->getTrace()[1]['function'];
			$errorCall .= "('" . implode('\',\'', $e->getTrace()[1]['args']) . "')<br><br><hr>";

			$errorMessage .= "File: " . $e->getFile() . "<br><br>";
			$errorMessage .= "Line: " . $e->getLine() . "<br><br>";
			$errorMessage .= "Call Stack: " . nl2br($e->getTraceAsString()) . "<br><br>";

			header('location:' . HTTP . '/error?title=' . urlencode($errorTitle). '&message=' . urlencode($errorMessage) . '&call=' . urlencode($errorCall));
			return false;
		}
    }
}


function getRouteBase($string) {
    $string = preg_replace('/\{.*?\}/', '', $string);
    $string = explode('/', $string)[0];
    
    return $string;
}


function getRoutes(){
    global $db, $tables;
    
    try {
        $rows = $db->get_results("SELECT alias, permalink FROM {$tables['PAGINAS']}");
    } catch (Exception $e) {
        // Você pode logar o erro, retornar um array vazio ou lançar novamente
        error_log('Erro ao buscar alias/permalink: ' . $e->getMessage());
        return [];
    }

    // Criar array no formato [alias => permalink]
    $routes = [];
    foreach ($rows as $row) {
        $routes[$row->alias] = $row->permalink;
    }

    return $routes;
}


function getAliasCache($forceRefresh = false) {

    // Se já existe a constante, retorna
    if (defined('ROUTES_CACHE') && !$forceRefresh) {
        return ROUTES_CACHE;
    }

    $cacheFile = APP_CACHE . 'alias-routes-cache.php';
    $cacheTime = 60 * 30; // 30 minutos

    if (!$forceRefresh && file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTime) {
        return include $cacheFile;
    }

    global $db, $tables;

	try {
		$rows = $db->get_results("SELECT alias, permalink FROM {$tables['PAGINAS']}");
	} catch (Exception $e) {
		// Você pode logar o erro, retornar um array vazio ou lançar novamente
		error_log('Erro ao buscar alias/permalink: ' . $e->getMessage());
		$rows = [];
	}

    // Criar array no formato [alias => permalink]
    $aliasMap = [];
    foreach ($rows as $row) {
        $aliasMap[$row->alias] = $row->permalink;
    }

    // Salva o cache como PHP
    $export = var_export($aliasMap, true);
    file_put_contents($cacheFile, "<?php\nreturn {$export};\n");

    return $aliasMap;
}


function CurrentPageURL() {
	$pageURL = $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
	return $pageURL;
}



function processURL($url)
{
	$ch = curl_init();
	curl_setopt_array($ch, array(
		CURLOPT_URL => $url,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_SSL_VERIFYPEER => false,
		CURLOPT_SSL_VERIFYHOST => 2
	));

	$result = curl_exec($ch);
	curl_close($ch);
	return $result;
}


function fetchURL($url, $disableSSL = false)
{
    if (!function_exists('curl_init')) {
        die('CURL is not installed!');
    }

    $ch = curl_init();

    $options = [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true, // útil para redirecionamentos
        CURLOPT_TIMEOUT        => 15,   // evita travar
    ];

    // Se desejar desabilitar verificações SSL
    if ($disableSSL) {
        $options[CURLOPT_SSL_VERIFYPEER] = false;
        $options[CURLOPT_SSL_VERIFYHOST] = 0;
    }

    curl_setopt_array($ch, $options);

    $result = curl_exec($ch);

    // opcional: capturar erros
    if ($result === false) {
        $error = curl_error($ch);
        curl_close($ch);
        return "Erro cURL: " . $error;
    }

    curl_close($ch);

    return $result;
}
