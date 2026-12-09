<?php

if (!function_exists('e')) {
    function e($value) {
        if ($value === null) {
            return '';
        }

        return \htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

function printr($string) {
	echo '<pre>';
	print_r($string);
	echo '</pre>';
}


function get_svg_seta_down() {
	return '<svg 
 xmlns="http://www.w3.org/2000/svg"
 xmlns:xlink="http://www.w3.org/1999/xlink"
 width="20px" height="11px">
<path fill-rule="evenodd" fill="rgb(158, 153, 144)" d="M0.931,1.637 L1.890,0.670 L10.036,8.895 L18.183,0.670 L19.141,1.637 L10.515,10.346 C10.388,10.474 10.216,10.547 10.036,10.547 C9.857,10.547 9.684,10.474 9.557,10.346 L0.931,1.637 Z"/>
</svg>';
}

function get_svg_arrow_next() {
    return '<svg 
 xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="14px" height="33px">
<path fill-rule="evenodd"  fill="#FFF" d="M2.642,32.898 L0.493,31.458 L10.860,16.471 L0.493,1.484 L2.642,0.045 L14.005,16.471 L2.642,32.898 Z"/>
</svg>';
}

function get_svg_arrow_prev() {
    return '<svg 
 xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="14px" height="33px">
<path fill-rule="evenodd"  fill="#FFF" d="M11.358,32.898 L13.507,31.458 L3.139,16.471 L13.507,1.484 L11.358,0.045 L-0.006,16.471 L11.358,32.898 Z"/>
</svg>';
}


function get_svg_search() {
	return '<svg width="18px" height="18px">
			<path fill-rule="evenodd" fill="rgb(112, 112, 112)" d="M10.011,-0.000 C6.713,-0.000 4.031,2.690 4.031,5.997 C4.031,7.471 4.566,8.820 5.448,9.865 L0.181,15.146 C-0.014,15.342 -0.014,15.658 0.181,15.853 C0.278,15.951 0.406,16.000 0.533,16.000 C0.661,16.000 0.789,15.951 0.886,15.853 L6.153,10.572 C7.196,11.457 8.541,11.994 10.011,11.994 C13.308,11.994 15.991,9.303 15.991,5.997 C15.991,2.690 13.308,-0.000 10.011,-0.000 ZM10.011,10.994 C7.263,10.994 5.028,8.752 5.028,5.997 C5.028,3.242 7.263,1.000 10.011,1.000 C12.759,1.000 14.994,3.242 14.994,5.997 C14.994,8.752 12.759,10.994 10.011,10.994 Z"/>
			</svg>';
}

function get_svg_close() {
	return '<svg width="24px" height="24px" class="is-block" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" class="text-neutral-100"><path d="M12 2a10 10 0 1 1 0 20 10 10 0 0 1 0-20Zm0 1.5a8.5 8.5 0 1 0 0 17 8.5 8.5 0 0 0 0-17Zm3.45 4.9.08.07c.27.27.3.68.07.98l-.07.08L13.06 12l2.47 2.47c.27.27.3.68.07.98l-.07.08a.75.75 0 0 1-.98.07l-.08-.07L12 13.06l-2.47 2.47a.75.75 0 0 1-.98.07l-.08-.07a.75.75 0 0 1-.07-.98l.07-.08L10.94 12 8.47 9.53a.75.75 0 0 1-.07-.98l.07-.08a.75.75 0 0 1 .98-.07l.08.07L12 10.94l2.47-2.47a.75.75 0 0 1 .98-.07Z" fill="currentColor"></path></svg>';
}

// function get_svg_favorite_off() {
// 	return '<svg width="22px" height="22px">
//  <path d="M12.248 5.75c1.018-.96 2.275-1.671 3.543-1.744L16.003 4C19.887 4 22 6.675 22 10.335c0 2.598-1.35 4.905-3.61 6.942-1.56 1.404-3.466 2.594-5.38 3.5-.64.297-1.38.297-2.03-.005-1.904-.901-3.81-2.09-5.37-3.495C3.35 15.24 2 12.933 2 10.335 2 6.63 4.039 4 8 4c1.425 0 2.85.83 3.956 1.943l.045.048.247-.242ZM20 10.334C20 8.052 18.95 6 16.004 6c-2 0-3.84 2.861-4.004 3.766C11.835 8.864 10.005 6 8 6c-3.05 0-4 2.052-4 4.335 0 2.143 1.327 3.994 2.949 5.456 1.622 1.46 3.558 2.544 4.886 3.173a.393.393 0 0 0 .33 0c1.328-.629 3.264-1.712 4.886-3.173C18.673 14.329 20 12.478 20 10.335Z" fill="currentColor"></path>
// </svg>';
// }

// function get_svg_favorite_on() {
// 	return '<svg width="22px" height="22px" viewBox="0 0 24 24" fill="currentColor">
// 	<path d="M7.682 4C4.276 4 2 6.683 2 9.67c0 2.8 1.658 5.222 3.686 7.133 2.028 1.911 4.447 3.328 6.108 4.15.13.063.282.063.412 0 1.66-.822 4.08-2.239 6.108-4.15C20.342 14.893 22 12.471 22 9.67 22 6.683 19.724 4 16.318 4 14.31 4 12.977 4.982 12 6.31 11.023 4.982 9.69 4 7.682 4Z"></path></svg>';
// }

function svg_bt_video() {
	return '<svg width="16" height="18" viewBox="0 0 16 18" fill="none" xmlns="http://www.w3.org/2000/svg">
	<path fill-rule="evenodd" clip-rule="evenodd" d="M3.67589 1.26228L14.0279 7.38494C15.3372 8.15827 15.3372 10.0543 14.0279 10.8276L3.67589 16.9503C2.34256 17.7396 0.657227 16.7769 0.657227 15.2276V2.98494C0.657227 1.43561 2.34256 0.472942 3.67589 1.26228V1.26228Z" stroke="var(--primary-color)" stroke-linecap="round" stroke-linejoin="round"/>
	</svg>';
}


function htmlLog(){
	$_html = '<!DOCTYPE html>
	<html>
		<head>
		    <style type="text/css">
		        body{
		            background: #222;
		            font-family: "Courier";
		            color: #CCC;
		            padding: 30px;
		            font-size: 18px;
		        }
		    </style>
		</head>
	<body>
    '.strtoupper(EMPRESA).' - SISTEMA - LOG<br>
    ---------------------------
    <br><br>';

    echo $_html;
}


function renderBtn($options = []) {
	$href   = isset($options['href']) 	? $options['href'] : '#';
	$text   = isset($options['text']) 	? $options['text'] : 'Clique aqui';
	$class  = isset($options['class']) 	? $options['class'] : '';
	$id     = isset($options['id']) ? ' id="' . e($options['id']) . '"' : '';
	$target = isset($options['target']) ? ' target="' . e($options['target']) . '"' : '';
	$elm    = isset($options['elm']) 	? $options['elm'] : 'a';
    $type   = isset($options['type']) ? ' type="' . e($options['type']) . '"' : '';
	$icon   = isset($options['icon']) 	? $options['icon'] : '';
	$icon_pos = isset($options['icon-pos']) ? $options['icon-pos'] : 'is-left';

	// Atributos extras (ex: data-*, aria-*)
	$extraAttributes = '';
	$titleAttr = e($text); // fallback padrão é o próprio $text
	if (isset($options['attrs']) && is_array($options['attrs'])) {
		// Se foi passado 'title' em attrs, usa ele como title, senão usa $text
		if (array_key_exists('title', $options['attrs'])) {
			$titleAttr = e($options['attrs']['title']);
			unset($options['attrs']['title']); // remove para não duplicar no loop
		}
		foreach ($options['attrs'] as $key => $val) {
			$extraAttributes .= ' ' . e($key) . '="' . e($val) . '"';
		}
	}

	// data-text com mesmo conteúdo do texto
	$dataText = ' data-text="' . e($text) . '"';

	$iconHtml = !empty($icon) ? ' <i class="fa fa-' . $icon . ' '.$icon_pos.'"></i> ' : '';

	// Define a ordem do conteúdo baseado na posição do ícone
	if ($icon_pos === 'is-right') {
		$content = e($text) . $iconHtml;
	} else {
		$content = $iconHtml . e($text);
	}

    if( $elm === 'a' && $href === '#' ) {
        $href = 'javascript:void(0)';
    }

    if( $elm === 'a' ) {
        $hrefRender = ' href="' . e($href) . '"';
    }else{
        $hrefRender = '';
    }

    

    echo '<'.$elm.$hrefRender.$type.' class="btn ' . e($class) . '"' . $id . $target . $dataText . $extraAttributes . ' title="' . $titleAttr . '"><span>' . $content . '</span></'.$elm.'>';
}

function getImg($imageName, $alt = '', $class = '', $imgPath = null, $imgPathRoot = null, $imageNameMobile = null, $width = null, $height = null, $useJpgPng = false, $title = '', $loading = 'lazy') {

    if( empty($imageName) ) {
        return '';
    }

	if( empty($imgPath) ) $imgPath = IMG;

	$root = ROOT_IMG;

	if( !empty($imgPathRoot) ) $root = $imgPathRoot;

	$desktopImage = $imgPath . $imageName;


	// if (!file_exists($root . $imageName)) {
	// 	return "<span data-file='{$imageName}'>Image not found</span>";
	// }


	if ( !empty($imageNameMobile) ) {
		// OTIMIZACAO: Comentado file_exists para reduzir I/O
		// if ( !file_exists($root . $imageNameMobile)) {
		// 	return "<span data-file='{$imageNameMobile}'>Image mobile not found</span>";
		// }

		$mobileImage  = $imgPath . $imageNameMobile;
	}


	// Se largura e altura não forem definidos, tenta obter via getimagesize
	if (!$width || !$height)
	{
		// OTIMIZACAO: Cache estático para ícones comuns (evita getimagesize repetidas vezes)
		static $dimensionsCache = [
			'icons/metragem.svg'  => [18, 18],
			'icons/bed.svg'       => [24, 21],
			'icons/bathroom.svg'  => [19, 21],
			'icons/car.svg'       => [25, 19],
		];
		
		// Verifica se o imageName está no cache
		if (isset($dimensionsCache[$imageName])) {
			list($width, $height) = $dimensionsCache[$imageName];
		} else {
			// SVG é vetorial, getimagesize() não funciona com SVG
			$isSvg = strtolower(pathinfo($imageName ?? '', PATHINFO_EXTENSION)) === 'svg';
			
			// Se não for SVG, tenta obter dimensões via getimagesize
			if (!$isSvg) {
				$imageInfo = @getimagesize($desktopImage);
				if ($imageInfo) {
					list($width, $height) = $imageInfo;
					// Adiciona ao cache para próximas chamadas
					$dimensionsCache[$imageName] = [$width, $height];
				} else {
					$width = $height = null; // Evita erro caso a imagem não seja encontrada
				}
			}
			// Se for SVG, deixa $width e $height como null (não precisa dimensões)
		}
	}

	// Gera versão JPG/PNG se solicitado (fallback para navegadores antigos)
	$jpgSources = '';

	// Detecta extensão real dos arquivos para gerar os MIME types corretos
	$desktopRealExt = strtolower(pathinfo($imageName ?? '', PATHINFO_EXTENSION));
	$mobileRealExt  = !empty($imageNameMobile) ? strtolower(pathinfo($imageNameMobile ?? '', PATHINFO_EXTENSION)) : '';

	if ($useJpgPng) {
		if ($desktopRealExt === 'webp') {
			// Original é webp → gera fallback JPG
			$desktopJpg = preg_replace('/\.webp$/i', '.jpg', $desktopImage);
			$mobileJpg  = !empty($mobileImage) ? preg_replace('/\.webp$/i', '.jpg', $mobileImage) : '';
			$mimeType   = 'image/jpeg';

			$jpgSources = !empty($mobileJpg) ? "
		<source srcset=\"$mobileImage\"  type=\"image/webp\" media=\"(max-width: 576px)\">
		<source srcset=\"$desktopImage\" type=\"image/webp\" media=\"(min-width: 577px)\">
		<source srcset=\"$mobileJpg\"  type=\"$mimeType\" media=\"(max-width: 576px)\">
		<source srcset=\"$desktopJpg\" type=\"$mimeType\" media=\"(min-width: 577px)\">" : "
		<source srcset=\"$desktopImage\" type=\"image/webp\">
		<source srcset=\"$desktopJpg\" type=\"$mimeType\">";
		} else {
			// Original é JPG/PNG (ex: upload sem compressão) — NÃO gera webp fictício
			$mimeType = $desktopRealExt === 'png' ? 'image/png' : 'image/jpeg';

			$jpgSources = !empty($mobileImage) ? "
		<source srcset=\"$mobileImage\"  type=\"$mimeType\" media=\"(max-width: 576px)\">
		<source srcset=\"$desktopImage\" type=\"$mimeType\" media=\"(min-width: 577px)\">" : "
		<source srcset=\"$desktopImage\" type=\"$mimeType\">";
		}
	}

	// MIME type para os sources principais (fora do bloco $useJpgPng)
	$mainMime = ($desktopRealExt === 'webp') ? 'image/webp' : (($desktopRealExt === 'png') ? 'image/png' : 'image/jpeg');
	$mobileMainMime = ($mobileRealExt === 'webp') ? 'image/webp' : (($mobileRealExt === 'png') ? 'image/png' : 'image/jpeg');

	return "
	<picture>" . $jpgSources .
		(!empty($mobileImage) ? "
		<source srcset=\"$mobileImage\"  type=\"$mobileMainMime\" media=\"(max-width: 576px)\">
		<source srcset=\"$desktopImage\" type=\"$mainMime\" media=\"(min-width: 577px)\">" : "") . "
		<img src=\"$desktopImage\" alt=\"$alt\" class=\"$class\"  loading=\"$loading\" " .
        ($width && $height ? "width=\"$width\" height=\"$height\"" : "") . (!empty($title) ? " title=\"" . e($title) . "\"" : "") . ">
	</picture>";
}


function renderMenuItem($item, $pg) {
	$permalinks = (array) ($item['permalink'] ?? []);
	$isActive   = in_array($pg, $permalinks) ? 'is-active' : '';

	if (!empty($item['url'])) {
		$href   = e($item['url']);
		$target = ' target="_blank" rel="noopener noreferrer"';
	} else {
		$href   = route($item['alias']);
		$target = '';
	}

	return '<a href="' . $href . '" class="' . $isActive . '"' . $target . ' title="' . e($item['label']) . '">' . e($item['label']) . '</a>';
}


function renderMenuFooter($menuItems, $pg) {
	$html = '';
	foreach ($menuItems as $item) {
		$html .= renderMenuItem($item, $pg);
	}
	return $html;
}


function render_input_text($NAME, $LABEL, $VALUE=null, $REQUIRED=null, $CLASS=null, $PLACEHOLDER=null, $IS_ONLY_READ=null, $ATTRS=[]){
	$id = 'input-' . $NAME;

    $extraAttributes = '';
    if (is_array($ATTRS)) {
        foreach ($ATTRS as $key => $value) {
            if (is_int($key)) {
                $extraAttributes .= ' ' . e($value);
                continue;
            }

            if (is_bool($value)) {
                if ($value) {
                    $extraAttributes .= ' ' . e($key);
                }
                continue;
            }

            if ($value !== null) {
                $extraAttributes .= ' ' . e($key) . '="' . e($value) . '"';
            }
        }
    } elseif (is_string($ATTRS) && trim($ATTRS) !== '') {
        $extraAttributes = ' ' . trim($ATTRS);
    }

	echo '<div class="form-group xmb20">';

	if ($LABEL) {
		echo '<label for="' . e($id) . '" class="label">' . e($LABEL) . ($REQUIRED ? ' <span class="label-required">*</span>' : '') . ($REQUIRED ? ' <span class="field-error-msg">Campo obrigatório</span>' : '') . '</label>';
	}

	echo '<input type="text" 
			class="input ' . ($CLASS ? $CLASS : '') . '" 
			id="' . e($id) . '" 
			name="' . e($NAME) . '" 
			value="' . e($VALUE ? $VALUE : $_POST[$NAME]) . '" 
			' . ($REQUIRED ? 'required' : '') . ' 
			' . ($IS_ONLY_READ ? 'readonly' : '') . ' 
            placeholder="' . e($PLACEHOLDER ? $PLACEHOLDER : '') . '"
            ' . $extraAttributes . '
		  />';

	echo '</div>';
}


function render_input_date($NAME, $LABEL, $VALUE=null, $REQUIRED=null, $CLASS=null, $PLACEHOLDER='dd/mm/aaaa', $IS_ONLY_READ=null, $ATTRS=[]){
    $classes = trim('js-datepicker ' . ($CLASS ? $CLASS : ''));

    if (!is_array($ATTRS)) {
        $ATTRS = [];
    }

    if (!array_key_exists('autocomplete', $ATTRS)) {
        $ATTRS['autocomplete'] = 'off';
    }

    render_input_text($NAME, $LABEL, $VALUE, $REQUIRED, $classes, $PLACEHOLDER, $IS_ONLY_READ, $ATTRS);
}


function render_input_textarea($NAME, $LABEL, $VALUE=null, $REQUIRED=null, $CLASS=null, $PLACEHOLDER=null, $IS_ONLY_READ=null, $ROWS=3, $MAXLENGTH=null){

    $id = 'input-' . $NAME;

    if ($LABEL) {
		echo '<label for="' . e($id) . '" class="label">' . e($LABEL) . ($REQUIRED ? ' <span class="label-required">*</span>' : '') . ($REQUIRED ? ' <span class="field-error-msg">Campo obrigatório</span>' : '') . '</label>';
	}

	echo '<textarea  
		   	class="input textarea '.($CLASS ? $CLASS : '').'" 
		  	id="'.$id.'" 
		  	name="'.$NAME.'" 
		  	rows="'.$ROWS.'" 
		  	'.($REQUIRED ? 'required' : '').' 
		  	'.($IS_ONLY_READ ? 'readonly' : '').' 
		  	'.($MAXLENGTH ? 'maxlength='.$MAXLENGTH : '').' 
		  	placeholder="'.($PLACEHOLDER ? $PLACEHOLDER : '').'"
		  >'.($VALUE ? $VALUE : $_POST[$NAME]).'</textarea>';
}



function renderMenuHeader($menuItems, $pg) {
    $html = '';

    foreach ($menuItems as $item) {
        $permalinks = (array) ($item['permalink'] ?? []);
        $isActive   = in_array($pg, $permalinks) ? 'is-active' : '';
        $params     = $item['param'] ?? '';

        // Verifica se tem submenu
        if (!empty($item['submenu'])) {
            $html .= '<div class="navbar-item has-dropdown is-hoverable">';
            $html .= '<a href="#" role="menuitem" aria-haspopup="true" aria-expanded="false" data-text="' . e($item['label']) . '" class="sub ' . $isActive . '" title="' . e($item['label']) . '">';
            $html .= '<span>' . e($item['label']) . ' <i class="fa fa-angle-down color-primary"></i></span>';
            $html .= '</a>';
            $html .= '<div class="navbar-dropdown is-boxed" role="menu" aria-label="' . e($item['label']) . '">';

            foreach ($item['submenu'] as $subitem) {
                $subPermalinks = (array) ($subitem['permalink'] ?? []);
                $subIsActive   = in_array($pg, $subPermalinks) ? 'is-active' : '';

                if (!empty($subitem['url'])) {
                    $subHref   = e($subitem['url']);
                    $subTarget = ' target="_blank" rel="noopener noreferrer"';
                } else {
                    $subHref   = route($subitem['alias']) . ($subitem['param'] ?? '');
                    $subTarget = '';
                }

                $html .= '<a href="' . $subHref . '" role="menuitem" class="navbar-item ' . $subIsActive . '"' . $subTarget . ' title="' . e($subitem['label']) . '">';
                $html .= e($subitem['label']);
                $html .= '</a>';
            }

            $html .= '</div>';
            $html .= '</div>';
        } else {
            // Menu normal sem submenu
            if (!empty($item['url'])) {
                $href   = e($item['url']);
                $target = ' target="_blank" rel="noopener noreferrer"';
            } else {
                $href   = route($item['alias']) . $params;
                $target = '';
            }

            $html .= '<a href="' . $href . '" role="menuitem" class="' . $isActive . '"' . $target . ' title="' . e($item['label']) . '" data-text="' . e($item['label']) . '">';
            $html .= '<span>' . e($item['label']) . '</span>';
            $html .= '</a>';
        }
    }

    return $html;
}


function renderMenuMobile($menuItems, $pg) {
    $html = '';

    foreach ($menuItems as $item) {
        $permalinks = (array) ($item['permalink'] ?? []);
        $isActive   = in_array($pg, $permalinks) ? 'is-active' : '';
        $params     = $item['param'] ?? '';

        // Verifica se tem submenu
        if (!empty($item['submenu'])) {
            $html .= '<li class="submenu-parent" role="none">';
            $html .= '<span class="menu-item box-special submenu-toggle ' . $isActive . '" role="menuitem" tabindex="0" aria-haspopup="true" aria-expanded="false" data-text="' . e($item['label']) . '">';
            $html .= '<span>' . e($item['label']) . '</span>';
            $html .= '</span>';
            $html .= '<ul class="submenu-mobile" role="menu" aria-label="' . e($item['label']) . '">';

            foreach ($item['submenu'] as $subitem) {
                $subPermalinks = (array) ($subitem['permalink'] ?? []);
                $subIsActive   = in_array($pg, $subPermalinks) ? 'is-active' : '';

                if (!empty($subitem['url'])) {
                    $subHref   = e($subitem['url']);
                    $subTarget = ' target="_blank" rel="noopener noreferrer"';
                } else {
                    $subParams = $subitem['param'] ?? '';
                    $subHref   = route($subitem['alias']) . $subParams;
                    $subTarget = '';
                }

                $html .= '<li role="none">';
                $html .= '<a href="' . $subHref . '" role="menuitem" class="menu-item ' . $subIsActive . '"' . $subTarget . ' title="' . e($subitem['label']) . '">';
                $html .= e($subitem['label']);
                $html .= '</a>';
                $html .= '</li>';
            }

            $html .= '</ul>';
            $html .= '</li>';
        } else {
            // Menu normal sem submenu
            if (!empty($item['url'])) {
                $href   = e($item['url']);
                $target = ' target="_blank" rel="noopener noreferrer"';
            } else {
                $href   = route($item['alias']) . $params;
                $target = '';
            }

            $html .= '<li role="none">';
            $html .= '<a href="' . $href . '" role="menuitem" class="menu-item box-special ' . $isActive . '"' . $target . ' title="' . e($item['label']) . '" data-text="' . e($item['label']) . '">';
            $html .= '<span>' . e($item['label']) . '</span>';
            $html .= '</a>';
            $html .= '</li>';
        }
    }

    return $html;
}


/**
 * Gera o HTML do breadcrumb baseado nos dados do imóvel
 * @param object $imovel Objeto do imóvel com as propriedades necessárias
 * @param array $options Opções customizadas (opcional)
 * @return string HTML do breadcrumb
 */
function renderBreadcrumb($imovel = null, $options = []) {
    // Configurações padrão
    $defaults = [
        'showHome'  => true,
        'homeLabel' => 'Home',
        'homeUrl'   => null
    ];
    
    $config = array_merge($defaults, $options);
    
    // Inicia o array de breadcrumbs
    $breadcrumbs = [];
    
    // Home
    if ($config['showHome']) {
        $breadcrumbs[] = [
            'label' => $config['homeLabel'],
            'url'   => $config['homeUrl'] ?? route('index')
        ];
    }
    
    // Imóveis na planta (sempre aparece)
    $breadcrumbs[] = [
        'label' => 'Imóveis na planta',
        'url'   => route('imoveis')
    ];
    


	// $imovel_tipo_lanc = getImovelTipoLancamentoNome($imovel->tipo_lancamento ?? null);

	// if ($imovel_tipo_lanc) {

	// 	if( $imovel->tipo_lancamento == 1 ) {
	// 		$url = route('imoveis');
	// 	} elseif( $imovel->tipo_lancamento == 2 ) {
	// 		$url = route('imoveis-lancamentos');
	// 	}

	// 	$breadcrumbs[] = [
	// 		'label' => $imovel_tipo_lanc,
	// 		'url'   => $url
	// 	];
	// }

	


    // Se tem dados do imóvel, adiciona os níveis geográficos
    if ($imovel) {
        // Estado
        if (!empty($imovel->estado)) {
            $estado = strtoupper($imovel->estado);
            $breadcrumbs[] = [
                'label' => $estado,
                'url'   => route('imoveis', ['estado' => $imovel->estado])
            ];
            
            // Cidade
            if (!empty($imovel->cidade)) {
                $nomeCidade = get_cidade_nome($imovel->cidade);
                
                $breadcrumbs[] = [
                    'label' => $nomeCidade,
                    'url'   => route('imoveis', [
                        'estado' => $imovel->estado,
                        'cidade' => $imovel->busca_cidade
                    ])
                ];
                
                // Bairro
                if (!empty($imovel->bairro)) {
                    
                    $breadcrumbs[] = [
                        'label' => $imovel->bairro,
                        'url'   => route('imoveis', [
                            'estado' => $imovel->estado,
                            'cidade' => $imovel->busca_cidade,
                            'bairro' => clean_string($imovel->bairro)
                        ])
                    ];
                    
                    // Rua (último item - ativo)
                    if (!empty($imovel->endereco)) {

                        // imoveis-na-planta/sc/itajai?rua=rua-lauro-muller

                        $breadcrumbs[] = [
                            'label'  => $imovel->endereco,
                            'url'    => route('imoveis', ['estado' => $imovel->estado, 'cidade' => $imovel->busca_cidade]) . '?rua=' . $imovel->busca_endereco,
                            // 'active' => true
                        ];
                    }
                }
            }
        }
    }
    
    // Gera o HTML
    $total    = count($breadcrumbs ?? []);
    $isMobile = !empty($config['mobile']);
    // No mobile, oculta itens do meio (índice 1 até penúltimo) e exibe "..."
    $usarEticencias = $isMobile && $total > 2;

    $html = '<nav class="breadcrumb" aria-label="breadcrumbs">';
    $html .= '<ul>';

    $ellipsisInserido = false;

    foreach ($breadcrumbs as $index => $item) {
        $isMiddle = $usarEticencias && $index > 0 && $index < $total - 1;

        // Oculta via style inline no mobile para não depender de CSS compilado
        $liAttr = $isMiddle ? ' class="bc-mid" style="display:none"' : '';

        $html .= '<li' . $liAttr . '>';
        $html .= '<a href="' . e($item['url']) . '">';
        $html .= '<span>' . e($item['label']) . '</span>';
        $html .= '</a>';
        $html .= '</li>';

        // Insere o "..." logo após o primeiro item
        if ($usarEticencias && $index === 0 && !$ellipsisInserido) {
            $ellipsisInserido = true;
            $html .= '<li class="bc-ellipsis">';
            $html .= '<a href="#" class="bc-ellipsis-btn" aria-label="Mostrar todos os itens do caminho" onclick="(function(el){ var nav=el.closest(\'nav\'); nav.querySelectorAll(\'.bc-mid\').forEach(function(li){ li.style.display=\'\'; }); el.closest(\'.bc-ellipsis\').style.display=\'none\'; return false; })(this); return false;">';
            $html .= '<span>...</span>';
            $html .= '</a>';
            $html .= '</li>';
        }
    }

    $html .= '</ul>';
    $html .= '</nav>';

    return $html;
}

