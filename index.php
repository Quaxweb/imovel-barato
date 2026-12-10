<?php
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

// Inicia a sessão para CSRF, login de cliente, etc.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/app/Class/InputOutputSanitizer.php';

/*
|--------------------------------------------------------------------------
| REMOVE COMMENT, BREAK LINE - HTML
|--------------------------------------------------------------------------
*/

ob_start([Sanitizer::class, 'outputHtml']);



/*
|--------------------------------------------------------------------------
| SANITIZE INPUT - GET / POST
|--------------------------------------------------------------------------
*/

if (!empty($_GET)) {
    foreach ($_GET as $key => $value) {
        $_GET[$key] = Sanitizer::inputSanitizer($value, 'string');
    }
}

if (!empty($_POST)) {
    foreach ($_POST as $key => $value) {
        $_POST[$key] = Sanitizer::inputSanitizer($value, 'string');
    }
}




/*
|--------------------------------------------------------------------------
| RECEIVE THE REQUEST
|--------------------------------------------------------------------------
|
| Analyzes the url and finds the requested page
|
*/

require __DIR__ . '/app/config.php';

$__URL__ = returnFriendyURL();




/*
|--------------------------------------------------------------------------
| SET LANGUAGE
|--------------------------------------------------------------------------
|
*/

if (LANGUAGE_ENABLED)
{
    # get inf language of browser
    $langNav 	= standardizeLang(substr($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '', 0, 2));
    $langClient = standardizeLang(end($__URL__));
    $langCookie = !empty($_COOKIE['lang_website']) ? standardizeLang($_COOKIE['lang_website']) : false;

    # Define lang
    if (in_array($langClient, $supportedLanguages)) {
        $lang = $langClient;
    } elseif ($langCookie && in_array($langCookie, $supportedLanguages)) {
        $lang = $langCookie;
    } elseif (in_array($langNav, $supportedLanguages)) {
        $lang = $langNav;
    } else {
        $lang = reset($supportedLanguages); # lang first default
    }

    # Update cookie if need
    if (!$langCookie || $langCookie !== $lang) {
        setcookie('lang_website', $lang, time() + (60 * 60 * 24)); // 24h
    }

    # Remove languege from URL if it is part of __URL__
    if (in_array(end($__URL__), $supportedLanguages)) {
        array_pop($__URL__);
    }

    define('LANG', $lang);

    # include file
    require_once APP . 'Lang/langLoader.php';
    $langContent = loadLanguage($lang);
}








/*
|--------------------------------------------------------------------------
| SEARCH PAGE
|--------------------------------------------------------------------------
|
*/

$pageFirst 	= clean_string(urldecode(reset($__URL__)));
$pageSearch = in_array($pageFirst, ['', ' ', 'index', 'home']) ? 'index' : $pageFirst;

$pageSearch = antiSQL($pageSearch);


$page = null;


if ( $pageSearch === 'index' ) {
	$page = $db->get_row("SELECT titulo, permalink, arquivo, controller, description, alias FROM {$tables['PAGINAS']} WHERE permalink = 'index'");
}

# Verificar resultados ou buscar por página alternativa
if ( !$page && !empty($pageSearch) ) {


    if (LANGUAGE_ENABLED)
    {
        $fullRoute = returnRouteURL();
        $urlParts  = explode('/', trim($fullRoute, '/'));
        $lastSegment = end($urlParts);

        if (in_array($lastSegment, $supportedLanguages)) {
            array_pop($urlParts);
        }

        $uri = implode('/', $urlParts);
    }else{
        $uri = trim(returnRouteURL(), '/');
    }


    // if (empty($uri)) {
    //     $uri = 'index';
    // }


    try {
        $rotas = $db->get_results("SELECT titulo, permalink, arquivo, controller, description, alias FROM {$tables['PAGINAS']}");
	} catch (Exception $e) {
		error_log('Erro ao buscar alias/permalink: ' . $e->getMessage());
        die("error route");
	}


	
	$paginaEncontrada = false;


    # EACH ROUTES FOR SEE IF MATCH WITH URI
    foreach ($rotas as $rota)
    {
        $permalink = trim($rota->permalink, '/');

        # CHECK IF THE ROUTE HAS DYNAMIC PARAMETERS (ex.: {permalink})
        if (strpos($permalink, '{') !== false) {

            # Converte a rota em regex
            $pattern = $permalink;
            
            # Substitui parâmetros OPCIONAIS {param?} - inclui a barra como opcional
            $pattern = preg_replace('/\/\{([a-zA-Z0-9_]+)\?\}/', '(?:/([^/]+))?', $pattern);
            
            # Substitui parâmetros OBRIGATÓRIOS {param}
            $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([^/]+)', $pattern);
            
            # Escapa as barras APENAS UMA VEZ no final
            $pattern = '/^' . str_replace('/', '\/', $pattern) . '$/';

            # DEBUG - remova depois de testar
            // echo "Permalink: {$permalink}<br>";
            // echo "Pattern: {$pattern}<br>";
            // echo "URI: {$uri}<br>";
            // echo "Match: " . (preg_match($pattern, $uri) ? 'SIM' : 'NÃO') . "<br><hr>";

            # CHECK IF THE URI MATCH WITH ROUTE
            if (preg_match($pattern, $uri, $matches))
            {
                # REMOVE FIRST MATCH
                array_shift($matches);

                # EXTRACT NAMES THE PARAMETERS
                $parametros = [];
                if (preg_match_all('/\{([a-zA-Z0-9_]+)\??}/', $permalink, $keys)) {
                    
                    # Remove valores vazios mantendo as chaves
                    $matchesFiltrados = array_filter($matches, function($val) {
                        return $val !== '' && $val !== null;
                    });
                    
                    # Reindexar
                    $matchesFiltrados = array_values($matchesFiltrados);
                    
                    # Associar parâmetros aos valores
                    foreach ($keys[1] as $index => $paramName) {
                        if (isset($matchesFiltrados[$index])) {
                            $parametros[$paramName] = Sanitizer::inputSanitizer($matchesFiltrados[$index], 'string');
                        }
                    }
                }

                # IT MAKES THE PARAMETERS AVAILABLE AS GLOBAL VARIABLES OR IN $_GET.
                foreach ($parametros as $key => $value) {
                    $_GET[$key] = $value;
                }

                # ADD FILE MATCHING THE ROUTE
                $page = $rota;

                $paginaEncontrada = true;
                break;
            }
        } elseif ($permalink === $uri) {

            # SIMPLE ROUTE WITHOUT PARAMETERS
            $page = $rota;

            $paginaEncontrada = true;
            break;
        }
    }

}






# RETURN STATUS
if ($page) {
    $returnURL = ['code' => 200, 'page' => $page];
    define('ISHOME', $pageSearch === 'index');
} else {
    $returnURL = ['code' => 404, 'page' => $pageSearch];
    define('ISHOME', false);
}




/*
|--------------------------------------------------------------------------
| SET MOBILE DEVICE
|--------------------------------------------------------------------------
|
*/

require_once APP_CLASS . 'MobileDetect.php';

$detect = new \Detection\MobileDetect;

$MOBILE = $detect->isMobile() && !$detect->isTablet();
$TABLET = $detect->isMobile() && $detect->isTablet();





/*
|--------------------------------------------------------------------------
| SET PAGE
|--------------------------------------------------------------------------
|
*/

if ( !empty($returnURL) && is_array($returnURL) )
{
    $code = $returnURL['code'];
    $page = $returnURL['page'] ?? null;

    switch ($code)
	{
        case '200':

            if ($page)
            {

                $title = EMPRESA;

                define('TITLE', $title);

                # TITLE DE SEO POR PÁGINA (sem alterar o título/permalink do banco)
                # 'base' => fica antes do " - TITLE" | 'full' => title completo, sem sufixo
                $seoTitles = [
                    'index'               => ['full' => 'Imóvel Barato: imóveis até R$ 1 milhão no litoral e Vale do Itajaí'],
                    'empresa'             => ['full' => 'Sobre o Imóvel Barato'],
                    'imoveis'             => ['base' => 'Imóveis na planta até R$ 1 milhão em SC'],
                    'imoveis-lancamentos' => ['base' => 'Lançamentos imobiliários até R$ 1 milhão'],
                    'imoveis-destaques'   => ['base' => 'Imóveis em destaque'],
                    'busque-no-mapa'      => ['base' => 'Busque imóveis no mapa'],
                    'financiamento'       => ['base' => 'Simule seu financiamento imobiliário'],
                    'anuncie'             => ['base' => 'Anuncie seus imóveis'],
                    'cadastro-cliente'    => ['base' => 'Crie sua conta grátis'],
                    'esqueci-minha-senha' => ['base' => 'Recuperar senha'],
                    'mapa-do-site'        => ['base' => 'Mapa do site'],
                    'termos-de-uso'       => ['base' => 'Termos de uso'],
                    'politica-de-privacidade' => ['base' => 'Política de privacidade'],
                    'politica-de-cookies' => ['base' => 'Política de cookies'],
                ];
                $seoTitle = $seoTitles[$page->alias] ?? [];

                if (!empty($seoTitle['full'])) {
                    $titleSeo = $seoTitle['full'];
                } else {
                    $titleSeo = ISHOME ? TITLE : ($seoTitle['base'] ?? $page->titulo) . " - " . TITLE;
                }

                # SET SEO
                $_SEO = [
                    "title" 	  => $titleSeo,
                    "page-title"  => $page->titulo,
                    "permalink"   => getRouteBase($page->permalink),
                    "description" => $page->description,
                    "alias"       => $page->alias,
                ];

                # INCLUDE FILE VIEW
                if ( !empty($page->arquivo) && file_exists(VIEWS . $page->arquivo) )
                {
                    // include_once VIEWS . $page->arquivo;

                    if( $page->controller && file_exists(APP_CONTROLLERS.$page->controller.'.php') )
                    {
                        require APP_CONTROLLERS . $page->controller . '.php';

                        $controller = $page->controller;
                        $class      = "App\\Controllers\\$controller";


                        call_user_func([$class, 'index'], $page->arquivo);

                    }
                    elseif ($page->controller)
                    {
                        // Fallback para ambientes case-sensitive (Linux):
                        // se o nome salvo no banco não bater exatamente com o arquivo,
                        // tenta localizar o controller por comparação case-insensitive.
                        $controller = trim((string) $page->controller);
                        $controllerFile = APP_CONTROLLERS . $controller . '.php';

                        if (!file_exists($controllerFile)) {
                            $target = strtolower($controller . '.php');

                            foreach (glob(APP_CONTROLLERS . '*.php') as $candidate) {
                                if (strtolower(basename($candidate)) === $target) {
                                    $controllerFile = $candidate;
                                    $controller = pathinfo($candidate, PATHINFO_FILENAME);
                                    break;
                                }
                            }
                        }

                        if (file_exists($controllerFile)) {
                            require $controllerFile;

                            $class = "App\\Controllers\\$controller";

                            call_user_func([$class, 'index'], $page->arquivo);
                        } else {
                            require VIEWS . $page->arquivo;
                        }
                    }
                    else
                    {
                        require_once APP_CONTROLLERS . 'Controller.php';

                        \App\Controllers\Controller::index($page->arquivo);
                    }

                }
                else
                {
                    get_header();
                    get_footer();
                }
            }

        break;

        case '404':

            # SET PAGE 404
            header("HTTP/1.1 404 Not Found");
            header("Status: 404 Not Found");
            require VIEWS . '404.php';

        break;

        default:
            trigger_error("Invalid response code: $code", E_USER_WARNING);
    }
} else {
    trigger_error("Check your system settings", E_USER_ERROR);
}