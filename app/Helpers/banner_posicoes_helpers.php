<?php

/*
|--------------------------------------------------------------------------
| BANNER PUBLICIDADE - GUIA VISUAL DE POSIÇÕES
|--------------------------------------------------------------------------
|
| Monta o conteúdo visual (HTML + CSS) que mostra, em mockups simplificados
| de cada página do site, onde cada posição de banner de publicidade aparece.
| Serve de referência para quem está cadastrando um banner no painel.
|
| As dimensões e os rótulos vêm do próprio Model, mantendo tudo sincronizado.
|
*/

if (!function_exists('bpvDimsTexto')) {
    function bpvDimsTexto($posicao, $modo) {
        $d = \App\Models\BannerPublicidade::getDimensoesPosicao($posicao);
        $w = (int) ($d[$modo]['width'] ?? 0);
        $h = (int) ($d[$modo]['height'] ?? 0);
        return $w . ' × ' . $h;
    }
}

if (!function_exists('bpvBlocosPagina')) {
    function bpvBlocosPagina($paginaKey) {
        $T = \App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_TOPO;
        $D = \App\Models\BannerPublicidade::POSICAO_HOME_DUPLO;
        $B = \App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_BASE;
        $F = \App\Models\BannerPublicidade::POSICAO_FINANCIAMENTO_HORIZONTAL;
        $I = \App\Models\BannerPublicidade::POSICAO_IMOVEIS_HORIZONTAL;

        switch ($paginaKey) {
            case 'home':
                return [
                    ['t' => 'menu'],
                    ['t' => 'banner', 'pos' => $T],
                    ['t' => 'box', 'label' => 'Carrossel principal', 'h' => 60, 'hm' => 42],
                    ['t' => 'banner', 'pos' => $D],
                    ['t' => 'box', 'label' => 'Imóveis em destaque', 'h' => 46, 'hm' => 40],
                    ['t' => 'banner', 'pos' => $B],
                    ['t' => 'footer'],
                ];
            case 'financiamento':
                return [
                    ['t' => 'menu'],
                    ['t' => 'banner', 'pos' => $F],
                    ['t' => 'box', 'label' => 'Simulador de financiamento', 'h' => 92, 'hm' => 78],
                    ['t' => 'footer'],
                ];
            case 'imoveis':
                return [
                    ['t' => 'menu'],
                    ['t' => 'bar', 'label' => 'Filtros de busca'],
                    ['t' => 'grid'],
                    ['t' => 'banner', 'pos' => $I],
                    ['t' => 'grid'],
                    ['t' => 'footer'],
                ];
        }

        return [];
    }
}

if (!function_exists('bpvBannerSlot')) {
    function bpvBannerSlot($posicao, $destaque, $modo) {
        $isTarget = ($posicao === $destaque);
        $isDuplo  = ($posicao === \App\Models\BannerPublicidade::POSICAO_HOME_DUPLO);
        $isImoveis = ($posicao === \App\Models\BannerPublicidade::POSICAO_IMOVEIS_HORIZONTAL);
        $dims = bpvDimsTexto($posicao, $modo);
        $cls  = $isTarget ? 'is-target' : 'is-ghost';

        if ($isDuplo) {
            if ($modo === 'mobile') {
                $cell = '<div class="wf-banner ' . $cls . '" style="height:16px;">' . ($isTarget ? '<span>' . $dims . '</span>' : '') . '</div>';
                return '<div class="wf-duplo-mobile">' . $cell . $cell . '</div>';
            }
            $cell = '<div class="wf-banner ' . $cls . '">' . ($isTarget ? '<span>' . $dims . ' (cada)</span>' : '<span class="wf-mini">banner</span>') . '</div>';
            return '<div class="wf-duplo">' . $cell . $cell . '</div>';
        }

        $altura = ($modo === 'mobile') ? 30 : 17;
        $conteudo = $isTarget
            ? '<span>' . ($modo === 'desktop' ? 'ESTE BANNER &bull; ' : '') . $dims . '</span>'
            : '<span class="wf-mini">banner</span>';

        // O banner de imóveis não ocupa a largura inteira da listagem.
        $larguraStyle = ($isImoveis && $modo === 'desktop') ? 'width:66%;margin:0 auto;' : '';

        return '<div class="wf-banner ' . $cls . '" style="height:' . $altura . 'px;' . $larguraStyle . '">' . $conteudo . '</div>';
    }
}

if (!function_exists('bpvBloco')) {
    function bpvBloco($bloco, $destaque, $modo) {
        switch ($bloco['t']) {
            case 'menu':
                return '<div class="wf-bar wf-menu"><span class="wf-logo"></span><span class="wf-navi"></span></div>';
            case 'footer':
                return '<div class="wf-bar wf-footer">' . ($modo === 'desktop' ? '<span class="wf-mini">rodapé</span>' : '') . '</div>';
            case 'bar':
                return '<div class="wf-bar wf-filtros">' . ($modo === 'desktop' ? '<span class="wf-mini">' . htmlspecialchars($bloco['label'], ENT_QUOTES, 'UTF-8') . '</span>' : '') . '</div>';
            case 'box':
                $h = ($modo === 'mobile') ? ($bloco['hm'] ?? $bloco['h']) : $bloco['h'];
                return '<div class="wf-box" style="height:' . (int) $h . 'px;">' . ($modo === 'desktop' ? '<span class="wf-mini">' . htmlspecialchars($bloco['label'], ENT_QUOTES, 'UTF-8') . '</span>' : '') . '</div>';
            case 'grid':
                $n = ($modo === 'mobile') ? 2 : 4;
                return '<div class="wf-grid">' . str_repeat('<div class="wf-card"></div>', $n) . '</div>';
            case 'banner':
                return bpvBannerSlot($bloco['pos'], $destaque, $modo);
        }
        return '';
    }
}

if (!function_exists('bpvWireframe')) {
    function bpvWireframe($paginaKey, $destaque, $modo, $urlLabel) {
        $blocos = bpvBlocosPagina($paginaKey);

        $html  = '<div class="bpv-screen ' . ($modo === 'mobile' ? 'is-mobile' : 'is-desktop') . '">';
        $html .= '<div class="bpv-screen-bar"><span class="bpv-dot"></span><span class="bpv-dot"></span><span class="bpv-dot"></span><span class="bpv-url">' . htmlspecialchars($urlLabel, ENT_QUOTES, 'UTF-8') . '</span></div>';
        $html .= '<div class="bpv-page">';
        foreach ($blocos as $bloco) {
            $html .= bpvBloco($bloco, $destaque, $modo);
        }
        $html .= '</div></div>';

        return $html;
    }
}

if (!function_exists('buildBannerPosicoesVisualHtml')) {
    function buildBannerPosicoesVisualHtml() {
        $T = \App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_TOPO;
        $D = \App\Models\BannerPublicidade::POSICAO_HOME_DUPLO;
        $B = \App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_BASE;
        $F = \App\Models\BannerPublicidade::POSICAO_FINANCIAMENTO_HORIZONTAL;
        $I = \App\Models\BannerPublicidade::POSICAO_IMOVEIS_HORIZONTAL;

        $labels = \App\Models\BannerPublicidade::getPosicoes();

        $meta = [
            $T => [
                'pagina' => 'home', 'pagina_nome' => 'Página inicial', 'url' => 'diretonaplanta.com.br',
                'local' => 'No topo da home, logo abaixo do menu de navegação.',
                'comportamento' => 'Exibe 1 banner por vez (sorteado quando há vários ativos).',
            ],
            $D => [
                'pagina' => 'home', 'pagina_nome' => 'Página inicial', 'url' => 'diretonaplanta.com.br',
                'local' => 'Na seção central da home, com dois banners lado a lado.',
                'comportamento' => 'Mostra 2 banners ao mesmo tempo; com 3+ ativos, sorteia 2 por carregamento.',
            ],
            $B => [
                'pagina' => 'home', 'pagina_nome' => 'Página inicial', 'url' => 'diretonaplanta.com.br',
                'local' => 'Na parte inferior da home, logo antes do rodapé.',
                'comportamento' => 'Exibe 1 banner por vez (sorteado quando há vários ativos).',
            ],
            $F => [
                'pagina' => 'financiamento', 'pagina_nome' => 'Página de Financiamento', 'url' => 'diretonaplanta.com.br/financiamento',
                'local' => 'No topo da página de Financiamento, acima do conteúdo.',
                'comportamento' => 'Público segmentado: visitantes interessados em financiamento.',
            ],
            $I => [
                'pagina' => 'imoveis', 'pagina_nome' => 'Listagem de Imóveis', 'url' => 'diretonaplanta.com.br/imoveis',
                'local' => 'Intercalado entre os imóveis da listagem, a cada 5 anúncios.',
                'comportamento' => 'Pode ser segmentado por cidade, bairro e nº de quartos.',
            ],
        ];

        $ordem = [$T, $D, $B, $F, $I];

        $css = '<style>
        .bpv-wrap { max-width: 1100px; }
        .bpv-intro { background:#152033; border:1px solid #243049; border-left:4px solid #ff2c50; padding:15px 18px; border-radius:8px; margin-bottom:24px; color:#c2cbdb; font-size:13px; line-height:1.6; }
        .bpv-intro b { color:#fff; }
        .bpv-card { background:#121a2a; border:1px solid #232c42; border-radius:10px; margin-bottom:20px; overflow:hidden; }
        .bpv-card-head { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:13px 18px; background:#182133; border-bottom:1px solid #232c42; }
        .bpv-card-head .bpv-title { display:flex; align-items:center; gap:12px; }
        .bpv-num { display:inline-flex; align-items:center; justify-content:center; width:28px; height:28px; background:#ff2c50; color:#fff; border-radius:50%; font-weight:bold; font-size:14px; flex:0 0 auto; }
        .bpv-card-head h3 { margin:0; font-size:16px; color:#fff; font-weight:600; }
        .bpv-badge { background:#0f1626; border:1px solid #2a3650; color:#9fb0c9; padding:5px 11px; border-radius:20px; font-size:11px; white-space:nowrap; }
        .bpv-card-body { display:flex; gap:26px; padding:20px; flex-wrap:wrap; align-items:flex-start; }
        .bpv-info { flex:1 1 250px; min-width:230px; }
        .bpv-info p { margin:0 0 12px; color:#aeb9cc; font-size:13px; line-height:1.55; }
        .bpv-info .bpv-comp { color:#7f8aa3; font-size:12px; }
        .bpv-dims { margin:0 0 14px; }
        .bpv-dim { display:inline-block; background:#0f1626; border:1px solid #2a3650; border-radius:7px; padding:7px 11px; margin:0 8px 8px 0; font-size:12px; color:#c2cbdb; }
        .bpv-dim small { display:block; color:#6c788f; font-size:10px; text-transform:uppercase; letter-spacing:.04em; margin-bottom:2px; }
        .bpv-dim b { color:#ff5e78; font-size:13px; }
        .bpv-views { display:flex; gap:20px; align-items:flex-start; flex:1 1 420px; flex-wrap:wrap; }
        .bpv-view-col { text-align:center; }
        .bpv-view-col .bpv-cap { font-size:11px; color:#6c788f; text-transform:uppercase; letter-spacing:.06em; margin-bottom:7px; }

        .bpv-screen { background:#0b101b; border:1px solid #2a3346; border-radius:8px; overflow:hidden; }
        .bpv-screen.is-desktop { width:360px; }
        .bpv-screen.is-mobile { width:96px; border-radius:14px; }
        .bpv-screen-bar { display:flex; align-items:center; gap:5px; padding:6px 9px; background:#141d2c; border-bottom:1px solid #222c41; }
        .bpv-dot { width:7px; height:7px; border-radius:50%; background:#39435b; flex:0 0 auto; }
        .bpv-url { margin-left:7px; font-size:9px; color:#5d6a85; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .bpv-screen.is-mobile .bpv-url { display:none; }
        .bpv-page { padding:7px; display:flex; flex-direction:column; gap:5px; }

        .wf-bar { height:13px; background:#222c41; border-radius:3px; display:flex; align-items:center; gap:5px; padding:0 6px; }
        .wf-menu .wf-logo { width:22px; height:5px; background:#ff2c50; border-radius:2px; opacity:.7; }
        .wf-menu .wf-navi { flex:1; height:4px; background:#33405c; border-radius:2px; }
        .wf-filtros { background:#1b2436; }
        .wf-footer { height:15px; background:#1a2233; justify-content:center; }
        .wf-box { background:#161f30; border:1px dashed #2c3850; border-radius:4px; display:flex; align-items:center; justify-content:center; }
        .wf-mini { font-size:9px; color:#5b6884; }
        .wf-grid { display:flex; gap:5px; }
        .wf-card { flex:1; height:34px; background:#161f30; border:1px solid #26314a; border-radius:4px; }
        .wf-duplo { display:flex; gap:6px; }
        .wf-duplo .wf-banner { flex:1; height:17px; }
        .wf-duplo-mobile { display:flex; flex-direction:column; gap:4px; }

        .wf-banner { border-radius:4px; display:flex; align-items:center; justify-content:center; text-align:center; }
        .wf-banner.is-ghost { background:rgba(255,44,80,.07); border:1px dashed rgba(255,94,120,.4); }
        .wf-banner.is-ghost .wf-mini { color:#7d6b78; }
        .wf-banner.is-target { background:linear-gradient(135deg,#ff2c50,#ff5e78); border:1px solid #ff2c50; box-shadow:0 0 0 3px rgba(255,44,80,.22); }
        .wf-banner.is-target span { color:#fff; font-size:9px; font-weight:bold; letter-spacing:.02em; padding:0 4px; }
        .bpv-screen.is-mobile .wf-banner.is-target span { font-size:8px; }
        </style>';

        $intro = '<div class="bpv-intro">'
            . '<b>Guia visual das posições de publicidade.</b> Cada bloco em <span style="color:#ff5e78;font-weight:bold;">vermelho</span> mostra onde aquele banner aparece no site &mdash; com os tamanhos certos para <b>desktop</b> e <b>mobile</b>. Use como referência ao escolher a posição na hora de cadastrar um banner.'
            . '</div>';

        $cards = '';
        $n = 1;
        foreach ($ordem as $pos) {
            $m = $meta[$pos];
            $nome = $labels[$pos] ?? $pos;

            $cards .= '<div class="bpv-card">'
                . '<div class="bpv-card-head">'
                    . '<div class="bpv-title"><span class="bpv-num">' . $n . '</span><h3>' . htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') . '</h3></div>'
                    . '<span class="bpv-badge"><i class="fa fa-desktop"></i> ' . htmlspecialchars($m['pagina_nome'], ENT_QUOTES, 'UTF-8') . '</span>'
                . '</div>'
                . '<div class="bpv-card-body">'
                    . '<div class="bpv-info">'
                        . '<p>' . htmlspecialchars($m['local'], ENT_QUOTES, 'UTF-8') . '</p>'
                        . '<div class="bpv-dims">'
                            . '<span class="bpv-dim"><small>Desktop</small><b>' . bpvDimsTexto($pos, 'desktop') . '</b> px</span>'
                            . '<span class="bpv-dim"><small>Mobile</small><b>' . bpvDimsTexto($pos, 'mobile') . '</b> px</span>'
                        . '</div>'
                        . '<p class="bpv-comp"><i class="fa fa-info-circle"></i> ' . htmlspecialchars($m['comportamento'], ENT_QUOTES, 'UTF-8') . '</p>'
                    . '</div>'
                    . '<div class="bpv-views">'
                        . '<div class="bpv-view-col"><div class="bpv-cap">Desktop</div>' . bpvWireframe($m['pagina'], $pos, 'desktop', $m['url']) . '</div>'
                        . '<div class="bpv-view-col"><div class="bpv-cap">Mobile</div>' . bpvWireframe($m['pagina'], $pos, 'mobile', $m['url']) . '</div>'
                    . '</div>'
                . '</div>'
            . '</div>';

            $n++;
        }

        return '<div class="bpv-wrap">' . $css . $intro . $cards . '</div>';
    }
}
