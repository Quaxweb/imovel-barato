<?php

/*
|--------------------------------------------------------------------------
| RELATÓRIO DE DESEMPENHO - BANNER PUBLICIDADE (PDF)
|--------------------------------------------------------------------------
|
| Gera, sob demanda, o relatório de desempenho de um banner de publicidade
| específico (?id=). Aceita um período (?inicio=&fim=, formato Y-m-d) que é
| somado no bloco "Desempenho do período"; sem período, usa a janela de
| veiculação do banner. Traz ainda o total acumulado e o histórico mensal.
|
*/

ob_start();

require __DIR__ . '/../config.php';
require_once APP_MODELS . 'BannerPublicidade.php';
require_once ROOT_GESTOR . 'php/banner_report_helpers.php';

use App\Models\BannerPublicidade;

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    http_response_code(400);
    exit('Banner inválido.');
}

$inicio = isset($_GET['inicio']) ? (string) $_GET['inicio'] : null;
$fim    = isset($_GET['fim'])    ? (string) $_GET['fim']    : null;

$dados = BannerPublicidade::getDadosRelatorioPeriodo($id, $inicio, $fim);

if (!$dados || empty($dados['banner']) || !BannerPublicidade::isPosicaoPublicidade($dados['banner']->posicao)) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    http_response_code(404);
    exit('Banner de publicidade não encontrado.');
}

require_once ROOT . '/vendor/autoload.php';

if (!is_dir(TEMP . 'mpdf')) {
    @mkdir(TEMP . 'mpdf', 0777, true);
}

$logoSvg = ROOT_IMG . 'logo-direto-na-planta-full.svg';
$logoSrc = is_file($logoSvg) ? $logoSvg : (ROOT_IMG . 'logo-email.png');

$emissao     = date('d/m/Y');
$horaEmissao = date('H:i');

$html = buildBannerPublicidadeReportHtml($dados, $logoSrc, $emissao, $horaEmissao);

$mpdf = new \Mpdf\Mpdf([
    'mode'          => 'utf-8',
    'format'        => 'A4',
    'orientation'   => 'P',
    'tempDir'       => TEMP . 'mpdf',
    'margin_left'   => 14,
    'margin_right'  => 14,
    'margin_top'    => 14,
    'margin_bottom' => 16,
    'default_font'  => 'Arial',
]);

$mpdf->SetTitle('Relatório Banner Publicidade #' . $id);
$mpdf->SetHTMLFooter('<div style="font-size:8px; color:#9a9a9a; text-align:center; border-top:0.4px solid #e8dfdb; padding-top:3px;">Direto na Planta &middot; Relatório de desempenho &middot; página {PAGENO} de {nbpg}</div>');
$mpdf->SetDisplayMode('fullpage');
$mpdf->WriteHTML($html);

# NOME DO ARQUIVO
$posicaoSlug = preg_replace('/[^A-Za-z0-9]+/', '-', (string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $dados['posicao_label']));
$posicaoSlug = trim((string) $posicaoSlug, '-');
$periodoSlug = date('d-m-Y', strtotime($dados['periodo']['inicio'])) . ' a ' . date('d-m-Y', strtotime($dados['periodo']['fim']));
$nomeArquivo = 'Relatorio Banner Publicidade - ' . ($posicaoSlug !== '' ? $posicaoSlug . ' - ' : '') . $id . ' - ' . $periodoSlug . '.pdf';

# LIMPA QUALQUER SAÍDA ACIDENTAL ANTES DE ENVIAR O PDF
while (ob_get_level() > 0) {
    ob_end_clean();
}

$mpdf->Output($nomeArquivo, \Mpdf\Output\Destination::INLINE);
exit;
