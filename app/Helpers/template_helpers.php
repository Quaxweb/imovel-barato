<?php

if (! function_exists('view')) {
    /**
     * Get the evaluated view contents for the given view.
     *
     * @param  string|null  $view
     * @param  array  $data
     */
    function view($view = null, $data = [])
    {
        if (func_num_args() === 0) return false;

		extract($data);

		global $_SEO, $MOBILE, $TABLET, $_param;

		return require VIEWS . $view;
    }
}


function nameController($string) {
    $string = trim((string) $string);

    if ($string === '') {
        return '';
    }

    // Remove acentos e caracteres especiais
    $stringSemAcentos = preg_replace(
        [
            '/[\xC0-\xC5]/', '/[\xC6]/', '/[\xC7]/', '/[\xC8-\xCB]/', '/[\xCC-\xCF]/',
            '/[\xD0]/', '/[\xD2-\xD6]/', '/[\xD8]/', '/[\xD9-\xDC]/', '/[\xDD]/',
            '/[\xE0-\xE5]/', '/[\xE6]/', '/[\xE7]/', '/[\xE8-\xEB]/', '/[\xEC-\xEF]/',
            '/[\xF0]/', '/[\xF2-\xF6]/', '/[\xF8]/', '/[\xF9-\xFC]/', '/[\xFD]/', '/[\xFF]/'
        ],
        ['A', 'AE', 'C', 'E', 'I', 'D', 'O', 'O', 'U', 'Y', 'a', 'ae', 'c', 'e', 'i', 'd', 'o', 'o', 'u', 'y', 'y'],
        $string
    );

	// Remove sufixo Controller (case-insensitive)
	$stringSemAcentos = preg_replace('/controller$/i', '', $stringSemAcentos);

    // Mantem apenas letras, nÃºmeros, espaÃ§o, hÃ­fen e underscore
    $stringSemAcentos = preg_replace('/[^a-zA-Z0-9\s_-]/', '', $stringSemAcentos);
    $stringSemAcentos = trim((string) $stringSemAcentos);

    if ($stringSemAcentos === '') {
        return 'Controller';
    }

    // Se houver separadores, converte para PascalCase por partes.
    if (preg_match('/[\s_-]/', $stringSemAcentos)) {
        $partes = preg_split('/[\s_-]+/', $stringSemAcentos, -1, PREG_SPLIT_NO_EMPTY);
        $output = '';

        foreach ($partes as $parte) {
            $output .= ucfirst(strtolower($parte));
        }

        return $output . 'Controller';
    }

    // Sem separadores: preserva camelCase interno e apenas garante inicial maiÃºscula.
    return ucfirst($stringSemAcentos) . 'Controller';
}



function createControllerFile($controllerName) {

	if( empty($controllerName) ) return false;

	// Define o nome do arquivo
    $fileName = "$controllerName.php";

    // Verifica se o arquivo jÃ¡ existe
    if (file_exists(APP_CONTROLLERS.$fileName)) {
        return 'file_exists';
    }

    // Define o conteÃºdo do arquivo
    $content = <<<PHP
<?php

namespace App\\Controllers;

class {$controllerName} {
    
    public static function index(\$viewFile) {
        
        return view(\$viewFile);

    }
}
PHP;

    // Salva o arquivo no sistema
    file_put_contents(APP_CONTROLLERS.$fileName, $content);

	// Verifica se o arquivo foi criado com sucesso
    if (file_exists(APP_CONTROLLERS.$fileName)) {
		return true;
    } else {
        return false;
    }
}


function deleteController($id){
	global $db, $tables;

	$FILE = $db->get_var("SELECT controller FROM {$tables['PAGINAS']} WHERE id = '{$id}'");

	# DELETE FILE MAIN
	if( $FILE )	@unlink(APP_CONTROLLERS.$FILE.'.php');
}


function get_views($select=NULL) {
    $array_ignore_file  = [];
    $array_ignore_dir   = ['includes', 'sections'];
    $option_list        = [];

    foreach (glob(VIEWS . '*.php') as $file) {
        $info = pathinfo($file);
        if (!in_array($info['filename'], $array_ignore_file)) {
            $option_list[] = '<option value="' . $info['basename'] . '" ' . ($info['basename'] == $select ? 'selected' : '') . '>' . $info['filename'] . "</option>";
        }
    }

    foreach (glob(VIEWS . '*', GLOB_ONLYDIR) as $dir) {
        $dir_name = basename($dir);

        if (in_array($dir_name, $array_ignore_dir)) {
            continue;
        }

        $dir_files = glob($dir . DIRECTORY_SEPARATOR . '*.php');
        if (empty($dir_files)) {
            continue;
        }

        $option_list[] = '<option value="" disabled>' . $dir_name . '</option>';

        foreach ($dir_files as $file) {
            $info = pathinfo($file);
            $relative_path = $dir_name . '/' . $info['basename'];

            if (!in_array($info['filename'], $array_ignore_file)) {
                $option_list[] = '<option value="' . $relative_path . '" ' . ($relative_path == $select ? 'selected' : '') . '>&nbsp;&nbsp;&nbsp;&nbsp;' . $info['filename'] . "</option>";
            }
        }
    }

    echo implode("\n", $option_list);
}

function get_templates($select=NULL) {
	$array_ignore_file = [];

	foreach(glob(VIEWS.'*.php') as $file) {
		$info = pathinfo($file);
		if(!in_array($info['filename'],$array_ignore_file)) $option_list[] = '<option value="'.$info['basename'].'" '.($info['basename']==$select?'selected' : '').'>'.$info['filename']."</option>";
	}
	echo implode("\n",$option_list);
}


function get_pages($select=array()) {
	global $db,$tables;
	$query = $db->get_results("SELECT * FROM ".$tables['PAGINAS']);
	foreach($query as $page) $option_list[] = '<option value="'.$page->id.'" '.(in_array($page->id,$select)?'selected' : '').'>'.$page->titulo."</option>";
	echo implode("\n",$option_list);
}

function get_cliente_favoritos_total(int $idUsuario = 0): int {
    global $db, $tables;

    $idUsuario = (int) $idUsuario;
    if ($idUsuario <= 0 || empty($tables['USUARIOS_PORTAL_FAVORITOS'])) {
        return 0;
    }

    return (int) $db->get_var("SELECT COUNT(*) FROM {$tables['USUARIOS_PORTAL_FAVORITOS']} WHERE id_usuario = '{$idUsuario}'");
}

function renderTemplatePlaceholders($template, array $data = []): string {
    $template = (string) $template;

    if ($template === '' || empty($data)) {
        return $template;
    }

    $replacements = [];

    foreach ($data as $key => $value) {
        if (is_array($value) || is_object($value)) {
            continue;
        }

        $stringValue = htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        $replacements['{{' . $key . '}}'] = $stringValue;
        $replacements['{{ ' . $key . ' }}'] = $stringValue;
    }

    return strtr($template, $replacements);
}

function get_cliente_header_auth_data() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!class_exists('LoginUsuario', false)) {
        require_once APP_CLASS . 'Class.loginUsuario.php';
    }

    $auth     = new LoginUsuario();
    $isLogged = $auth->usuarioLogado();

    $nome   = '';
    $email  = '';
    $telefone = '';
    $totalFavoritos = 0;
    $isAnunciante = false;
    $nomePlano = '';
    
    if ($isLogged) {
        $nome       = trim((string) $auth->getNomeExibicao());
        $email      = trim((string) $auth->getEmail());
        $telefone   = trim((string) $auth->getCelular());
        $idUsuario  = (int) ($_SESSION[$auth->prefixoChaves . 'id'] ?? 0);
        $totalFavoritos = get_cliente_favoritos_total($idUsuario);
        $isAnunciante   = $auth->isAnunciante();
            $isCorretor     = $auth->isCorretor();
        $nomePlano  = $auth->getPlanoNome();
        $idPlano    = $auth->getPlanoId();

        if (empty($_SESSION['csrf_cliente_logout'])) {
            $_SESSION['csrf_cliente_logout'] = bin2hex(random_bytes(32));
        }

        if (empty($_SESSION['csrf_cliente_favorito'])) {
            $_SESSION['csrf_cliente_favorito'] = bin2hex(random_bytes(32));
        }
    }

    return [
        'is_logged'      => $isLogged,
        'nome'           => $nome !== '' ? $nome : 'Minha conta',
        'email'          => $email,
        'telefone'       => $telefone,
        'total_favoritos'=> $totalFavoritos,
        'is_anunciante'  => $isAnunciante,
        'is_corretor'    => $isCorretor,
        'plano_nome'     => $nomePlano,
        'plano_id'       => $idPlano,
        'logout_token'   => $_SESSION['csrf_cliente_logout'] ?? '',
        'favorito_token' => $_SESSION['csrf_cliente_favorito'] ?? '',
    ];
}


// HEADER
function get_header() {
	global $_SEO, $db, $tables, $MOBILE, $TABLET, $lang, $qConfig, $_param; 
    return include VIEWS . 'includes/header.php';
}

// FOOTER
function get_footer() {
	global $_SEO, $db, $tables, $MOBILE, $TABLET, $lang, $qConfig, $_param, $whatsAppBoxSetores;
	return include_once VIEWS . 'includes/footer.php';
}

function set_image_banner(object $rs) {
    global $MOBILE;

    isSafari() ? $ext = 'jpg' : $ext = 'webp';

    $name_img = !$MOBILE ? $rs->imagem : $rs->imagem_mobile;
    $name_img = pathinfo($name_img, PATHINFO_FILENAME) . '.' . $ext;

    return HTTP_UPLOADS_IMG . $name_img;
}

function renderBannerClienteImagem(object $rs, $imagemField = 'imagem', $imagemMobileField = 'imagem_mobile') {
    if (empty($rs->{$imagemField})) {
        return;
    }

    if (!class_exists(\App\Models\BannerPublicidade::class)) {
        require_once APP_MODELS . 'BannerPublicidade.php';
    }

    $posicao   = $rs->posicao ?? \App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_TOPO;
    $dimensoes = \App\Models\BannerPublicidade::getDimensoesPosicao($posicao);
    $tituloRaw = $rs->titulo ?: '';
    $tituloAlt = trim(strip_tags(html_entity_decode((string) $tituloRaw, ENT_QUOTES, 'UTF-8')));

    if ($tituloAlt === '' || preg_match('/^(banner|publicidade)$/i', $tituloAlt)) {
        $tituloAlt = 'banner';
    }

    $alt = $tituloAlt;
    $imagemMobile = !empty($rs->{$imagemMobileField}) ? $rs->{$imagemMobileField} : null;

    $imagem = getImg(
        $rs->{$imagemField},
        $alt,
        '',
        HTTP_UPLOADS_IMG,
        ROOT_UPLOADS_IMG,
        $imagemMobile,
        $dimensoes['desktop']['width'],
        $dimensoes['desktop']['height'],
        true
    );

    $trackingAttrs = ' data-banner-cliente-id="' . (int) $rs->id . '" data-track-banner-cliente="1"';
    $destino = !empty($rs->destino_cta) ? $rs->destino_cta : '_self';

    if (!empty($rs->link)) {
        $href = \App\Models\BannerPublicidade::normalizeLink((string) $rs->link);
        $ariaLabel = 'Abrir banner';

        if ($tituloAlt !== '') {
            $ariaLabel = $tituloAlt;
        }

        echo '<span class="is-block banner-cliente-item" role="link" tabindex="0" aria-label="' . e($ariaLabel) . '" 
        title="' . e($ariaLabel) . '" data-banner-cliente-url="' . e($href) . '" data-banner-cliente-destino="' . e($destino) . '"' . $trackingAttrs . ' rel="noopener">' . $imagem . '</span>';
        return;
    }

    echo '<span class="is-block banner-cliente-item"' . $trackingAttrs . '>' . $imagem . '</span>';
}

function renderBannerClienteItem(object $rs) {
    if (empty($rs->imagem)) {
        return;
    }

    renderBannerClienteImagem($rs);
}

function renderBannerCliente(array $banners, $layout = 'horizontal') {
    $limite  = $layout === 'duplo' ? 2 : 1;
    $banners = array_values(array_filter($banners, function($banner) {
        return !empty($banner->imagem);
    }));
    $banners = array_slice($banners, 0, $limite);

    if (empty($banners)) {
        return;
    }

    if ($layout === 'duplo') {
        echo '<div class="columns is-variable is-2">';

        if (count($banners ?? []) >= 2) {
            foreach (array_slice($banners, 0, 2) as $index => $banner) {
                $extraClass = $index === 1 ? ' pt0-mobile' : '';

                echo '<div class="column is-6' . $extraClass . '">';
                renderBannerClienteItem($banner);
                echo '</div>';
            }
        } else {
            foreach ($banners as $banner) {
                echo '<div class="column is-6">';
                renderBannerClienteItem($banner);
                echo '</div>';
            }
        }

        echo '</div>';
        return;
    }

    renderBannerClienteItem($banners[0]);
}

function renderListaImoveisPublicidades($qImoveis, array $bannersPublicidadesImoveis = [], $layout = 'horizontal', array $imagesEmpCache = [], $offset = 0) {
    global $_SEO, $MOBILE, $TABLET;

    $qImoveis = $qImoveis ?: [];
    $bannersPublicidadesImoveis = array_values(array_filter($bannersPublicidadesImoveis, function($banner) {
        return !empty($banner->imagem);
    }));

    $offset = max(0, (int) $offset);
    $indiceBanner = (int) floor($offset / 5);
    $totalBanners = count($bannersPublicidadesImoveis ?? []);

    foreach ($qImoveis as $indice => $rs) {
        $classCol = $classCol ?? '';

        include SECTIONS . 'card-imovel.php';

        $posicaoGlobal = (int) $offset + $indice + 1;

        if ($totalBanners > 0 && $indiceBanner < $totalBanners && $posicaoGlobal % 5 === 0) {
            $bannerCliente = $bannersPublicidadesImoveis[$indiceBanner];
            $indiceBanner++;

            echo '<div class="imoveis-list-banner-cliente mt20 mb40">';
            renderBannerClienteItem($bannerCliente);
            echo '</div><hr class="mb40">';
        }
    }
}
