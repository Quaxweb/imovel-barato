<?php

/*
|--------------------------------------------------------------------------
| BANNER PUBLICIDADE - RELATÓRIO DE DESEMPENHO (PDF)
|--------------------------------------------------------------------------
|
| Funções auxiliares para montar o HTML do relatório mensal de um banner
| de publicidade, no padrão visual da marca Direto na Planta (cor #ff2c50
| e logotipo oficial). O HTML resultante é renderizado em PDF pelo mPDF.
|
| USO EXCLUSIVO DO PAINEL ADMINISTRATIVO (q-admin).
|
*/

if (!function_exists('bannerReportEscape')) {
    function bannerReportEscape($valor): string {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('bannerReportFormatarData')) {
    function bannerReportFormatarData($dataSql): string {
        $dataSql = trim((string) $dataSql);

        if ($dataSql === '' || strpos($dataSql, '0000-00-00') === 0) {
            return '';
        }

        $ts = strtotime($dataSql);

        return $ts ? date('d/m/Y', $ts) : '';
    }
}

if (!function_exists('bannerReportFormatarDataHora')) {
    function bannerReportFormatarDataHora($dataSql): string {
        $dataSql = trim((string) $dataSql);

        if ($dataSql === '' || strpos($dataSql, '0000-00-00') === 0) {
            return '';
        }

        $ts = strtotime($dataSql);

        return $ts ? date('d/m/Y H:i', $ts) : '';
    }
}

if (!function_exists('bannerReportNumero')) {
    function bannerReportNumero($valor): string {
        return number_format((float) $valor, 0, ',', '.');
    }
}

if (!function_exists('bannerReportCtr')) {
    function bannerReportCtr($valor): string {
        return number_format((float) $valor, 2, ',', '.') . '%';
    }
}

if (!function_exists('bannerReportResolverArte')) {
    /**
     * Resolve o caminho físico da arte do banner para exibir no relatório,
     * preferindo o JPG (sempre suportado pelo mPDF) ao WebP.
     */
    function bannerReportResolverArte($nomeImagem): string {
        $nomeImagem = trim((string) $nomeImagem);

        if ($nomeImagem === '' || !defined('ROOT_UPLOADS_IMG')) {
            return '';
        }

        $base = pathinfo($nomeImagem, PATHINFO_FILENAME);
        $extOriginal = strtolower((string) pathinfo($nomeImagem, PATHINFO_EXTENSION));

        // Apenas formatos rasterizados universalmente suportados pelo mPDF.
        // O WebP é evitado de propósito para não arriscar quebrar a renderização.
        $candidatos = [
            ROOT_UPLOADS_IMG . $base . '.jpg',
            ROOT_UPLOADS_IMG . $base . '.jpeg',
            ROOT_UPLOADS_IMG . $base . '.png',
        ];

        if (in_array($extOriginal, ['jpg', 'jpeg', 'png', 'gif'], true)) {
            $candidatos[] = ROOT_UPLOADS_IMG . $nomeImagem;
        }

        foreach ($candidatos as $candidato) {
            if (is_file($candidato)) {
                return $candidato;
            }
        }

        return '';
    }
}

if (!function_exists('bannerReportCard')) {
    /**
     * Gera uma célula de "card" de métrica (número grande + rótulo).
     */
    function bannerReportCard(string $valor, string $rotulo, string $corValor, string $fundo, string $borda): string {
        return '
        <td width="33%" valign="top" style="padding: 0 6px;">
            <table width="100%" cellpadding="0" cellspacing="0" style="border: 1px solid ' . $borda . '; border-left: 4px solid ' . $corValor . '; background-color: ' . $fundo . ';">
                <tr><td style="padding: 16px 16px 4px 16px; font-size: 26px; font-weight: bold; color: ' . $corValor . ';">' . $valor . '</td></tr>
                <tr><td style="padding: 0 16px 16px 16px; font-size: 10px; text-transform: uppercase; letter-spacing: .05em; color: #70757f;">' . $rotulo . '</td></tr>
            </table>
        </td>';
    }
}

if (!function_exists('buildBannerPublicidadeReportHtml')) {
    function buildBannerPublicidadeReportHtml(array $dados, string $logoSrc, string $emissao, string $horaEmissao): string {
        $vermelho = defined('PRIMARY_COLOR') ? PRIMARY_COLOR : '#ff2c50';

        $banner       = $dados['banner'];
        $periodo      = $dados['periodo'] ?? ['inicio' => '', 'fim' => '', 'visualizacoes' => 0, 'cliques' => 0, 'ctr' => 0];
        $total        = $dados['total'];
        $historico    = $dados['historico'] ?? [];
        $dimensoes    = $dados['dimensoes'] ?? ['desktop' => ['width' => 0, 'height' => 0], 'mobile' => ['width' => 0, 'height' => 0]];
        $posicaoLabel = (string) ($dados['posicao_label'] ?? $banner->posicao);

        $idBanner   = (int) $banner->id;
        $statusAtivo = (int) ($banner->status ?? 0) === 1;
        $statusTexto = $statusAtivo ? 'Ativo' : 'Inativo';
        $statusCor   = $statusAtivo ? '#1e9e5a' : '#9a9a9a';

        $dataEntrada = bannerReportFormatarData($banner->data ?? '');
        $dataSaida   = bannerReportFormatarData($banner->data_saida ?? '');

        if ($dataEntrada !== '' && $dataSaida !== '') {
            $periodoTexto = $dataEntrada . ' a ' . $dataSaida;
        } elseif ($dataEntrada !== '') {
            $periodoTexto = 'A partir de ' . $dataEntrada . ' (sem prazo definido)';
        } elseif ($dataSaida !== '') {
            $periodoTexto = 'Até ' . $dataSaida;
        } else {
            $periodoTexto = 'Não definido';
        }

        $link = trim((string) ($banner->link ?? ''));
        $linkTexto = $link !== '' ? $link : '—';

        $deskW = (int) ($dimensoes['desktop']['width'] ?? 0);
        $deskH = (int) ($dimensoes['desktop']['height'] ?? 0);
        $mobW  = (int) ($dimensoes['mobile']['width'] ?? 0);
        $mobH  = (int) ($dimensoes['mobile']['height'] ?? 0);

        $periodoInicio = bannerReportFormatarData($periodo['inicio'] ?? '');
        $periodoFim    = bannerReportFormatarData($periodo['fim'] ?? '');
        $periodoLabel  = ($periodoInicio !== '' ? $periodoInicio : '—') . ' a ' . ($periodoFim !== '' ? $periodoFim : '—');

        // Define se o período ainda está em andamento (em relação a hoje).
        $hojeStr = date('Y-m-d');
        $fimNorm = \App\Models\BannerPublicidade::normalizarData($periodo['fim'] ?? '');
        $periodoEmAndamento = ($fimNorm === '' || $fimNorm >= $hojeStr);
        $periodoNota = $periodoEmAndamento
            ? 'Período em andamento. Os números são parciais e seguem sendo atualizados a cada dia.'
            : 'Período encerrado. Números consolidados do intervalo selecionado.';

        $arteSrc = bannerReportResolverArte($banner->imagem ?? '');

        // ── Cards do período selecionado (destaque) ──────────────────────────
        $cardsPeriodo = '<table width="100%" cellpadding="0" cellspacing="0" style="margin: 0 -6px;"><tr>'
            . bannerReportCard(bannerReportNumero($periodo['visualizacoes']), 'Visualizações no período', $vermelho, '#fff5f7', '#f3c9d2')
            . bannerReportCard(bannerReportNumero($periodo['cliques']), 'Cliques no período', $vermelho, '#fff5f7', '#f3c9d2')
            . bannerReportCard(bannerReportCtr($periodo['ctr']), 'Taxa de cliques (CTR)', $vermelho, '#fff5f7', '#f3c9d2')
            . '</tr></table>';

        // ── Cards do total acumulado (neutro) ────────────────────────────────
        $cardsTotal = '<table width="100%" cellpadding="0" cellspacing="0" style="margin: 0 -6px;"><tr>'
            . bannerReportCard(bannerReportNumero($total['visualizacoes']), 'Visualizações totais', '#2b3242', '#f7f7f7', '#d8dbe0')
            . bannerReportCard(bannerReportNumero($total['cliques']), 'Cliques totais', '#2b3242', '#f7f7f7', '#d8dbe0')
            . bannerReportCard(bannerReportCtr($total['ctr']), 'CTR acumulado', '#2b3242', '#f7f7f7', '#d8dbe0')
            . '</tr></table>';

        // ── Tabela de histórico mensal ───────────────────────────────────────
        $linhasHistorico = '';
        if (!empty($historico)) {
            $i = 0;
            foreach ($historico as $registro) {
                $fundoLinha = ($i % 2 === 0) ? '#ffffff' : '#faf7f8';
                $mesLabel   = \App\Models\BannerPublicidade::formatarAnoMesExtenso($registro->ano_mes ?? '');
                $vis        = bannerReportNumero($registro->visualizacoes ?? 0);
                $cli        = bannerReportNumero($registro->cliques ?? 0);
                $ctr        = bannerReportCtr(\App\Models\BannerPublicidade::calcularCtr((int) ($registro->visualizacoes ?? 0), (int) ($registro->cliques ?? 0)));

                $linhasHistorico .= '
                <tr style="background-color: ' . $fundoLinha . ';">
                    <td style="padding: 9px 12px; font-size: 11px; border-bottom: 1px solid #eee; font-weight: bold; color: #2b3242;">' . bannerReportEscape($mesLabel) . '</td>
                    <td style="padding: 9px 12px; font-size: 11px; border-bottom: 1px solid #eee; text-align: center;">' . $vis . '</td>
                    <td style="padding: 9px 12px; font-size: 11px; border-bottom: 1px solid #eee; text-align: center;">' . $cli . '</td>
                    <td style="padding: 9px 12px; font-size: 11px; border-bottom: 1px solid #eee; text-align: center; font-weight: bold; color: ' . $vermelho . ';">' . $ctr . '</td>
                </tr>';
                $i++;
            }
        } else {
            $linhasHistorico = '
            <tr>
                <td colspan="4" style="padding: 18px 12px; font-size: 11px; text-align: center; color: #9a9a9a; border-bottom: 1px solid #eee;">
                    Ainda não há histórico para este banner. As métricas passam a ser registradas por dia a partir de agora.
                </td>
            </tr>';
        }

        // ── Bloco da arte do banner (se houver) ──────────────────────────────
        $blocoArte = '';
        if ($arteSrc !== '') {
            $blocoArte = '
            <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 22px;">
                <tr><td style="font-size: 11px; text-transform: uppercase; font-weight: bold; color: #70757f; letter-spacing: .04em; padding-bottom: 8px;">Arte veiculada (desktop)</td></tr>
                <tr><td style="border: 1px solid #e6e1de; padding: 8px; background-color: #fafafa;"><img src="' . bannerReportEscape($arteSrc) . '" style="width: 100%; height: auto;"></td></tr>
            </table>';
        }

        // ── HTML final ───────────────────────────────────────────────────────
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

<table width="100%" cellpadding="0" cellspacing="0" style="border-bottom: 2px solid #e8dfdb; margin-bottom: 18px;">
    <tr>
        <td width="60%" style="padding-bottom: 12px; vertical-align: middle;"><img src="' . bannerReportEscape($logoSrc) . '" alt="Direto na Planta" style="height: 42px; width: auto;"></td>
        <td width="40%" style="padding-bottom: 12px; vertical-align: middle; text-align: right; font-size: 10px; color: #70757f; line-height: 1.6;">
            <strong style="color: #222;">Relatório de Desempenho</strong><br>
            Emissão: ' . bannerReportEscape($emissao) . ' às ' . bannerReportEscape($horaEmissao) . '
        </td>
    </tr>
</table>

<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 22px;">
    <tr>
        <td style="border-left: 4px solid ' . $vermelho . '; padding: 4px 0 4px 14px;">
            <div style="font-size: 10px; text-transform: uppercase; letter-spacing: .14em; color: ' . $vermelho . '; font-weight: bold; padding-bottom: 4px;">Banner Publicidade</div>
            <div style="font-size: 20px; font-weight: bold; color: #1a1f2e;">' . bannerReportEscape($posicaoLabel) . '</div>
        </td>
    </tr>
</table>

<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 24px; table-layout: fixed;">
    <tr>
        <td width="49%" valign="top" style="border: 1px solid #e2dcda; background-color: #fafafa; padding: 14px;">
            <table width="100%" cellpadding="0" cellspacing="0">
                <tr><td style="font-size: 10px; color: #70757f; text-transform: uppercase; font-weight: bold; letter-spacing: .04em; padding-bottom: 10px;">Identificação</td></tr>
                <tr><td style="font-size: 10px; color: #70757f; padding-bottom: 2px;">Posição</td></tr>
                <tr><td style="font-size: 12px; font-weight: bold; padding-bottom: 10px;">' . bannerReportEscape($posicaoLabel) . '</td></tr>
                <tr><td style="font-size: 10px; color: #70757f; padding-bottom: 2px;">Código interno</td></tr>
                <tr><td style="font-size: 11px; font-family: monospace; padding-bottom: 10px;">' . bannerReportEscape($banner->posicao) . '</td></tr>
                <tr><td style="font-size: 10px; color: #70757f; padding-bottom: 2px;">Identificador</td></tr>
                <tr><td style="font-size: 11px; font-weight: bold; padding-bottom: 10px;">#' . $idBanner . '</td></tr>
                <tr><td style="font-size: 10px; color: #70757f; padding-bottom: 2px;">Status</td></tr>
                <tr><td style="font-size: 12px; font-weight: bold; color: ' . $statusCor . ';">' . bannerReportEscape($statusTexto) . '</td></tr>
            </table>
        </td>
        <td width="2%"></td>
        <td width="49%" valign="top" style="border: 1px solid #e2dcda; background-color: #fafafa; padding: 14px;">
            <table width="100%" cellpadding="0" cellspacing="0">
                <tr><td style="font-size: 10px; color: #70757f; text-transform: uppercase; font-weight: bold; letter-spacing: .04em; padding-bottom: 10px;">Veiculação</td></tr>
                <tr><td style="font-size: 10px; color: #70757f; padding-bottom: 2px;">Período</td></tr>
                <tr><td style="font-size: 12px; font-weight: bold; padding-bottom: 10px;">' . bannerReportEscape($periodoTexto) . '</td></tr>
                <tr><td style="font-size: 10px; color: #70757f; padding-bottom: 2px;">Tamanho desktop</td></tr>
                <tr><td style="font-size: 11px; font-weight: bold; padding-bottom: 10px;">' . $deskW . ' x ' . $deskH . ' px</td></tr>
                <tr><td style="font-size: 10px; color: #70757f; padding-bottom: 2px;">Tamanho mobile</td></tr>
                <tr><td style="font-size: 11px; font-weight: bold; padding-bottom: 10px;">' . $mobW . ' x ' . $mobH . ' px</td></tr>
                <tr><td style="font-size: 10px; color: #70757f; padding-bottom: 2px;">Link de destino</td></tr>
                <tr><td style="font-size: 10px; font-weight: bold; word-break: break-all; color: #2b3242;">' . bannerReportEscape($linkTexto) . '</td></tr>
            </table>
        </td>
    </tr>
</table>

' . $blocoArte . '

<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 10px;">
    <tr>
        <td class="section-title" style="padding-bottom: 4px;">Desempenho do período &mdash; ' . bannerReportEscape($periodoLabel) . '</td>
    </tr>
    <tr>
        <td style="font-size: 10px; color: #9a9a9a; padding-bottom: 12px;">' . bannerReportEscape($periodoNota) . '</td>
    </tr>
</table>
' . $cardsPeriodo . '

<table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 18px; margin-bottom: 12px;">
    <tr><td class="section-title" style="padding-bottom: 12px;">Total acumulado (desde a entrada do banner)</td></tr>
</table>
' . $cardsTotal . '

<table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 20px; margin-bottom: 10px;">
    <tr><td class="section-title">Histórico mensal</td></tr>
</table>
<table width="100%" cellpadding="0" cellspacing="0" style="border: 1px solid #e6e1de;">
    <thead>
        <tr style="background-color: ' . $vermelho . ';">
            <th style="padding: 10px 12px; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; color: #ffffff; text-align: left;">Mês</th>
            <th style="padding: 10px 12px; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; color: #ffffff; text-align: center;">Visualizações</th>
            <th style="padding: 10px 12px; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; color: #ffffff; text-align: center;">Cliques</th>
            <th style="padding: 10px 12px; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; color: #ffffff; text-align: center;">CTR</th>
        </tr>
    </thead>
    <tbody>
        ' . $linhasHistorico . '
    </tbody>
</table>

<table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 16px; background-color: #fbfbfb; border: 1px solid #eee;">
    <tr><td style="padding: 11px 14px; font-size: 9px; color: #8d817d; line-height: 1.55;">
        <strong style="color: #70757f;">Como os números são apurados:</strong> as visualizações e cliques são registrados por dia, o que permite somar exatamente o período selecionado acima &mdash; ideal para acompanhar a janela real de veiculação (ex.: do dia 18 de um mês ao dia 18 do mês seguinte). O bloco &ldquo;Desempenho do período&rdquo; reflete o intervalo escolhido ao gerar o relatório; o &ldquo;Histórico mensal&rdquo; agrupa os mesmos dados por mês-calendário. O painel administrativo continua exibindo o total acumulado do banner. A coleta diária passou a valer a partir da ativação deste recurso, portanto datas anteriores podem não constar.
    </td></tr>
</table>

</body>
</html>';

        return $html;
    }
}
