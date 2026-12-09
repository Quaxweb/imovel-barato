<?php

/*
|--------------------------------------------------------------------------
| RELATÓRIO PDF - PLANOS DE ANÚNCIO
|--------------------------------------------------------------------------
|
| Gera um PDF com os planos de anúncio disponíveis no portal,
| no padrão visual da marca Direto na Planta (cor #ff2c50 e logotipo).
| Acessar via: /q-admin/report/anuncie-planos.php
|
*/

ob_start();

require __DIR__ . '/../config.php';
require_once APP_MODELS . 'PlanosAnuncios.php';

use App\Models\BaseModel;
use App\Models\PlanoAnuncios;

// ── Consulta os planos ativos ──────────────────────────────────────────
$qPlanos = BaseModel::find(PlanoAnuncios::getTable())
    ->select('id, titulo, valor, valor_promocional, qtd_empreendimentos, frase, conteudo, mais_escolhido, permitir_destaques, gratuito, periodo_gratuito')
    ->where('status', 1)
    ->where('tipo_plano', 'construtora')
    ->orderBy('valor', 'asc')
    ->get();

require_once ROOT . '/vendor/autoload.php';

if (!is_dir(TEMP . 'mpdf')) {
    @mkdir(TEMP . 'mpdf', 0777, true);
}

// ── Definições visuais ─────────────────────────────────────────────────
$primary   = defined('PRIMARY_COLOR') ? PRIMARY_COLOR : '#ff2c50';
$dark      = '#1a1f2e';
$gray      = '#70757f';
$lightBg   = '#faf7f8';
$white     = '#ffffff';
$border    = '#e8dfdb';

// ── Logo ────────────────────────────────────────────────────────────────
$logoSvg = ROOT_IMG . 'logo-direto-na-planta-full.svg';
$logoEmail = ROOT_IMG . 'logo-email.png';
$logoSrc = is_file($logoSvg) ? $logoSvg : $logoEmail;

// ── Helpers locais ─────────────────────────────────────────────────────
function apEsc($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function apMoeda($v): string { return number_format((float) $v, 0, ',', '.'); }

// ── Constrói HTML dos cards de benefícios ──────────────────────────────
function apBeneficioCard(string $icone, string $titulo, string $texto): string {
    $primary = defined('PRIMARY_COLOR') ? PRIMARY_COLOR : '#ff2c50';
    return '
    <td width="25%" valign="top" style="padding: 0 6px 12px 6px;">
        <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #fff; border: 1px solid #e8dfdb; border-radius: 8px; height: 100%;">
            <tr>
                <td style="padding: 20px 16px 6px 16px; text-align: center;">
                    <img src="' . apEsc($icone) . '" style="width: 32px; height: 32px;" alt="">
                </td>
            </tr>
            <tr>
                <td style="padding: 10px 14px 4px 14px; font-size: 12px; font-weight: bold; color: #1a1f2e; text-align: center; line-height: 1.35;">
                    ' . apEsc($titulo) . '
                </td>
            </tr>
            <tr>
                <td style="padding: 4px 14px 18px 14px; font-size: 9px; color: #70757f; text-align: center; line-height: 1.5;">
                    ' . apEsc($texto) . '
                </td>
            </tr>
        </table>
    </td>';
}

// ── Constrói HTML de cada plano ────────────────────────────────────────
function apPlanoCard(array $p, string $primary, string $dark, string $gray, string $white, string $lightBg, string $border): string {
    $isGratis            = (int) ($p['gratuito'] ?? 0) === 1;
    $isMaisEscolhido     = (int) ($p['mais_escolhido'] ?? 0) === 1;
    $isPermitirDestaques = (int) ($p['permitir_destaques'] ?? 0) === 1;
    $valorBase    = (float) ($p['valor'] ?? 0);
    $valorPromo   = (float) ($p['valor_promocional'] ?? 0);
    $temPromocao  = !$isGratis && $valorPromo > 0 && $valorPromo < $valorBase;
    $valorExibido = $isGratis ? 0 : ($temPromocao ? $valorPromo : $valorBase);
    $desconto     = ($temPromocao && $valorBase > 0)
                    ? (int) round((($valorBase - $valorPromo) / $valorBase) * 100)
                    : 0;
    $conteudoPlano = trim((string) ($p['conteudo'] ?? ''));
    $qtdEmpreendimentos = (int) ($p['qtd_empreendimentos'] ?? 0);

    $titulo = apEsc($p['titulo']) . ($isPermitirDestaques ? '*' : '');

    // Card destacado (mais escolhido): fundo primary, texto branco
    if ($isMaisEscolhido) {
        $cardBg    = $primary;
        $textColor = $white;
        $tagHtml   = '
                <tr>
                    <td align="center" style="padding: 4px 0 10px 0;">
                        <span style="display: inline-block; background-color: ' . $white . '; color: ' . $primary . '; font-size: 9px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; padding: 8px 16px; border-radius: 99px;">Mais escolhido</span>
                    </td>
                </tr>';
        $hrColor   = 'rgba(255,255,255,.25)';
        $tituloExtra = '';
    } else {
        $cardBg    = $lightBg;
        $textColor = $dark;
        $tagHtml   = '';
        $hrColor   = $border;
        $tituloExtra = ' style="color: ' . $primary . ';"';
    }

    // Linha de preço
    $precoHtml = '';
    if ($isGratis) {
        $precoHtml = '
                <tr>
                    <td style="padding: 2px 16px 2px 16px; font-size: 16px; font-weight: bold; color: ' . $textColor . ';">
                        ' . ((int) $p['periodo_gratuito'] > 0
                            ? 'Bonificado por ' . (int) $p['periodo_gratuito'] . ' mês' . ((int) $p['periodo_gratuito'] > 1 ? 'es' : '')
                            : 'Bonificado') . '
                    </td>
                </tr>';
    } elseif ($valorExibido > 0) {
        $precoHtml = '
                <tr>
                    <td style="padding: 2px 16px 2px 16px; font-size: 18px; font-weight: bold; color: ' . $textColor . ';">
                        R$ ' . apMoeda($valorExibido) . ' / mês
                    </td>
                </tr>';
    }

    // Promoção
    $promoHtml = '';
    if ($temPromocao) {
        $promoHtml = '
                <tr>
                    <td style="padding: 0 16px 4px 16px; font-size: 9px; color: ' . ($isMaisEscolhido ? 'rgba(255,255,255,.7)' : $gray) . ';">
                        <s>R$ ' . apMoeda($valorBase) . ' / mês</s>
                        &nbsp;<strong style="color: ' . ($isMaisEscolhido ? $white : $primary) . ';">' . $desconto . '% desconto</strong>
                    </td>
                </tr>';
    }

    // Descrição
    $fraseHtml = '
                <tr>
                    <td style="padding: 4px 16px 6px 16px; font-size: 9px; color: ' . ($isMaisEscolhido ? 'rgba(255,255,255,.75)' : $gray) . '; line-height: 1.4;">
                        ' . apEsc($p['frase'] ?? '') . '
                    </td>
                </tr>';

    // Empreendimentos
    $empHtml = '';
    if ($qtdEmpreendimentos > 0) {
        $empTexto = $qtdEmpreendimentos === 1 ? '1 empreendimento' : 'Até ' . $qtdEmpreendimentos . ' empreendimentos';
        $empHtml = '
                <tr>
                    <td style="padding: 2px 16px; font-size: 10px; color: ' . $textColor . ';">
                        ' . apEsc($empTexto) . '
                    </td>
                </tr>';
    }

    // Conteúdo adicional (features em HTML)
    $conteudoExtraHtml = '';
    if ($conteudoPlano !== '') {
        // Adapta o HTML do conteúdo para inline styles compatíveis com mPDF
        $conteudoAdaptado = str_replace(
            ['<li>', '</li>', '<ul>', '</ul>', '<p>', '</p>', 'class="', 'font-weight-bold', 'fs-'],
            ['<tr><td style="padding: 3px 16px; font-size: 10px; color: ' . $textColor . ';">• ', '</td></tr>', '', '', '<tr><td style="padding: 3px 16px; font-size: 10px; color: ' . $textColor . ';">', '</td></tr>', 'style="', 'font-weight:bold', 'font-size:'],
            $conteudoPlano
        );
        // Remove classes que sobraram
        $conteudoAdaptado = preg_replace('/class="[^"]*"/', '', $conteudoAdaptado);
        $conteudoExtraHtml = $conteudoAdaptado;
    }

    $html = '
    <td width="25%" valign="top" style="padding: 0 5px;">
        <table width="100%" cellpadding="0" cellspacing="0" style="border: 1px solid ' . $border . '; border-radius: 8px; overflow: hidden; height: 100%;">
            ' . $tagHtml . '
            <tr>
                <td style="background-color: ' . $cardBg . '; padding: 8px 0 14px 0; text-align: center;">
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="padding: 6px 16px 0 16px; font-size: 16px; font-weight: bold; color: ' . $textColor . '; text-align: center;">' . $titulo . '</td>
                        </tr>
                        ' . $precoHtml . '
                        ' . $promoHtml . '
                        ' . $fraseHtml . '
                        <tr>
                            <td style="padding: 8px 16px 4px 16px;">
                                <hr style="border: none; border-top: 1px solid ' . $hrColor . '; margin: 0;">
                            </td>
                        </tr>
                        ' . $empHtml . '
                        ' . $conteudoExtraHtml . '
                    </table>
                </td>
            </tr>
        </table>
    </td>';

    return $html;
}

// ── Prepara dados dos planos ────────────────────────────────────────────
$planosArray = [];
if (!empty($qPlanos)) {
    foreach ($qPlanos as $plano) {
        if ((int) $plano->id === 1) continue; // pula gratuito real (ID 1)
        $planosArray[] = [
            'id'                  => (int) $plano->id,
            'titulo'              => $plano->titulo,
            'valor'               => $plano->valor,
            'valor_promocional'   => $plano->valor_promocional,
            'qtd_empreendimentos' => $plano->qtd_empreendimentos,
            'frase'               => $plano->frase,
            'conteudo'            => $plano->conteudo,
            'mais_escolhido'      => $plano->mais_escolhido,
            'permitir_destaques'  => $plano->permitir_destaques,
            'gratuito'            => $plano->gratuito,
            'periodo_gratuito'    => $plano->periodo_gratuito,
        ];
    }
}

// ── Ícones de benefícios ────────────────────────────────────────────────
$icoProcesso = ROOT_IMG . 'icons/processo.svg';
$icoDireto   = ROOT_IMG . 'icons/direto.svg';
$icoInf      = ROOT_IMG . 'icons/inf-completas.svg';
$icoLeads    = ROOT_IMG . 'icons/leads.svg';

// Resolve para PNG fallback se SVG não existir (mPDF funciona melhor com PNG)
$icoResolver = function(string $svgPath): string {
    if (is_file($svgPath)) return $svgPath;
    $pngPath = str_replace('.svg', '.png', $svgPath);
    if (is_file($pngPath)) return $pngPath;
    return '';
};

// ── Monta o HTML completo ───────────────────────────────────────────────
$emissao     = date('d/m/Y');
$horaEmissao = date('H:i');

$cardsBeneficios = '
<table width="100%" cellpadding="0" cellspacing="0" style="margin: 0 -6px 12px -6px;">
    <tr>
        ' . apBeneficioCard($icoResolver($icoProcesso), 'Público qualificado', 'Compradores com interesse real em imóveis na planta, pesquisando e comparando opções na região.') . '
        ' . apBeneficioCard($icoResolver($icoDireto), 'Canal de visibilidade', 'Amplie sua presença digital e fortaleça sua estratégia comercial junto ao mercado.') . '
        ' . apBeneficioCard($icoResolver($icoInf), 'Apresentação profissional', 'Informações completas, organizadas e pensadas para facilitar a decisão do cliente.') . '
        ' . apBeneficioCard($icoResolver($icoLeads), 'Geração de leads', 'Aumente suas oportunidades com um público já interessado e em fase de decisão.') . '
    </tr>
</table>';

// Cards dos planos
$cardsPlanos = '';
if (!empty($planosArray)) {
    $tds = '';
    foreach ($planosArray as $p) {
        $tds .= apPlanoCard($p, $primary, $dark, $gray, $white, $lightBg, $border);
    }
    $cardsPlanos = '
    <table width="100%" cellpadding="0" cellspacing="0" style="margin: 0 -5px;">
        <tr>' . $tds . '</tr>
    </table>';
}

$html = '<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<style>
body { font-family: Arial, Helvetica, sans-serif; color: #222; margin: 0; padding: 0; }
p { margin: 0; padding: 0; }
table { border-collapse: collapse; }
.section-title { font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: .04em; color: #2b3242; }
</style>
</head>
<body>

<!-- ═══════════ CABEÇALHO ═══════════ -->
<table width="100%" cellpadding="0" cellspacing="0" style="border-bottom: 2px solid ' . $border . '; margin-bottom: 16px;">
    <tr>
        <td width="55%" style="padding-bottom: 10px; vertical-align: middle;">
            <img src="' . apEsc($logoSrc) . '" alt="Direto na Planta" style="height: 38px; width: auto;">
        </td>
        <td width="45%" style="padding-bottom: 10px; vertical-align: middle; text-align: right; font-size: 9px; color: ' . $gray . '; line-height: 1.6;">
            <strong style="color: #222; font-size: 14px;">Planos de Anúncio</strong><br>
            Emissão: ' . apEsc($emissao) . ' às ' . apEsc($horaEmissao) . '
        </td>
    </tr>
</table>

<!-- ═══════════ TÍTULO ═══════════ -->
<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 16px;">
    <tr>
        <td style="border-left: 4px solid ' . $primary . '; padding: 2px 0 2px 12px;">
            <div style="font-size: 9px; text-transform: uppercase; letter-spacing: .12em; color: ' . $primary . '; font-weight: bold; padding-bottom: 2px;">Direto na Planta</div>
            <div style="font-size: 18px; font-weight: bold; color: #1a1f2e;">Escolha o plano ideal para sua construtora</div>
        </td>
    </tr>
</table>

<!-- ═══════════ POR QUE ANUNCIAR ═══════════ -->
<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 16px;">
    <tr>
        <td style="padding-bottom: 8px;">
            <div class="section-title" style="color: ' . $primary . ';">Por que anunciar no Direto na Planta?</div>
        </td>
    </tr>
</table>
' . $cardsBeneficios . '

<!-- ═══════════ PLANOS ═══════════ -->
<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 10px;">
    <tr>
        <td style="padding-bottom: 8px;">
            <div class="section-title" style="color: ' . $primary . ';">Planos disponíveis</div>
        </td>
    </tr>
</table>
' . $cardsPlanos . '

<!-- ═══════════ NOTA ═══════════ -->
<table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 12px;">
    <tr>
        <td style="padding: 8px 0; font-size: 8px; color: ' . $gray . '; text-align: center; border-top: 0.4px solid ' . $border . ';">
            *Disponível para contratação de Produto Destaque na Busca.
        </td>
    </tr>
</table>

</body>
</html>';

// ── Gera o PDF ──────────────────────────────────────────────────────────
$mpdf = new \Mpdf\Mpdf([
    'mode'          => 'utf-8',
    'format'        => 'A4',
    'orientation'   => 'P',
    'tempDir'       => TEMP . 'mpdf',
    'margin_left'   => 14,
    'margin_right'  => 14,
    'margin_top'    => 14,
    'margin_bottom' => 18,
    'default_font'  => 'Arial',
]);

$mpdf->SetTitle('Planos de Anúncio - Direto na Planta');
$mpdf->SetHTMLFooter('<div style="font-size:8px; color:#9a9a9a; text-align:center; border-top:0.4px solid #e8dfdb; padding-top:3px;">Direto na Planta &middot; Planos de Anúncio &middot; página {PAGENO} de {nbpg}</div>');
$mpdf->SetDisplayMode('fullpage');
$mpdf->WriteHTML($html);

// Limpa qualquer saída antes de enviar
while (ob_get_level() > 0) {
    ob_end_clean();
}

$mpdf->Output('Planos de Anuncio - Direto na Planta.pdf', \Mpdf\Output\Destination::INLINE);
exit;
