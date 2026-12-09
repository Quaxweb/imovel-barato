<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require_once GESTOR_CLASS . 'imageUploadComponent.php';



# HEADERS
$_header['titulo'] = ($id ? 'Editar' : 'Novo') . ' Banner Publicidade';

?>


<script>
    var posicaoDuplo    = '<?= \App\Models\BannerPublicidade::POSICAO_HOME_DUPLO; ?>';
    var posicaoImoveis  = '<?= \App\Models\BannerPublicidade::POSICAO_IMOVEIS_HORIZONTAL; ?>';
    var dimensoes       = <?= json_encode($dimensoesPorPosicao); ?>;
</script>


<?php
add_javascript([
	"jquery.lightbox.min.js",
    "form-banner-pub.js",
]);

add_style([
	"css/lightbox.css",
	"css/jquery-ui.css",
]);


get_header_gestor();
get_barra_header();
?>



<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">

    <div id="buttons">
        <div class="pull-left">
            <?php btn_save(); ?>
            <?php if ($q) btn_delete_form($id); ?>
        </div>

        <div class="pull-right">

            <button type="button" class="btn btn-sm btn-primary js-gerar-relatorio-banner"
                data-id="<?= (int) $id; ?>"
                data-url="<?= HTTP_GESTOR; ?>report/banner-publicidade.php"
                data-inicio="<?= htmlspecialchars($relInicio, ENT_QUOTES, 'UTF-8'); ?>"
                data-fim="<?= htmlspecialchars($relFim, ENT_QUOTES, 'UTF-8'); ?>">
                <span class="fa fa-file-pdf-o"></span> Gerar Relatório
            </button>

            <a class="btn btn-sm btn-success" href="<?= HTTP_GESTOR; ?>form/banners-publicidade-posicoes.php" target="_blank" rel="noopener" title="Ver onde cada posição aparece no site"><span class="fa fa-th-large"></span> Posições no Site</a>
            <?php
            btn_add();
            btn_back();
            ?>
        </div>
    </div>



    <fieldset>
        <br>

        <?php if ($q) { ?>
            <div class="row dashboard-admin-cards banner-cliente-metricas">
                <?php
                get_card_dashboard((int) $q->visualizacoes, 'Visualizações', 'eye', 'blue', 4, '', ['featured' => true, 'hide_badge' => true]);
                get_card_dashboard((int) $q->cliques, 'Cliques', 'mouse-pointer', 'green', 4, '', ['featured' => true, 'hide_badge' => true]);
                get_card_dashboard(number_format($ctrAtual, 2, ',', '.') . '%', 'Taxa de Cliques (CTR)', 'line-chart', 'purple', 4, '', ['featured' => true, 'hide_badge' => true]);
                ?>
            </div>
        <?php } ?>

        <div class="row">
            <div class="form-group col-md-12"> <?php get_input_text('titulo', 'Título', $q->titulo); ?> </div>

            <div class="form-group col-md-3"> <?php get_input_date('data', 'Data de Entrada', $dataAtual, true); ?> </div>

            <div class="form-group col-md-3"> <?php get_input_date('data_saida', 'Data de Saída', $dataSaidaAtual, true); ?> </div>

            <div class="form-group col-md-4">
                <label for="posicao">Posição *</label>
                <select class="form-control input-sm" name="posicao" id="posicao" required>
                    <?php foreach (\App\Models\BannerPublicidade::getPosicoesLabels() as $posicao => $label) { ?>
                        <option value="<?= htmlspecialchars($posicao, ENT_QUOTES, 'UTF-8'); ?>" <?= $posicaoAtual === $posicao ? 'selected' : ''; ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php } ?>
                </select>
                <p class="help-block js-banner-duplo-hint" style="<?= $isBannerDuplo ? '' : 'display:none;'; ?>">No Banner Duplo Home, cada cadastro ocupa uma das 2 posições. Com 3 ou mais banners ativos, o site sorteia 2 por carregamento.</p>
            </div>

            <div class="form-group col-md-2">
                <?php get_checkbox_switch('status', 'Status', $q->status ?? null); ?>
            </div>
        </div>

        <div class="row banner-cliente-config-row js-banner-cliente-config-row<?= $isBannerClienteImoveis ? ' is-imoveis' : ''; ?>">
            <div class="js-banner-cliente-link-col <?= $isBannerClienteImoveis ? 'col-md-7' : 'col-md-12'; ?>">
                <div class="row banner-cliente-link-box">
                    <div class="form-group js-banner-cliente-link-field <?= $isBannerClienteImoveis ? 'col-md-12' : 'col-md-9'; ?>">
                        <?php get_input_text_link('link', 'Link', $q->link ?? null, null, null, 'https://'); ?>
                    </div>
                    <div class="form-group js-banner-cliente-destino-field <?= $isBannerClienteImoveis ? 'col-md-12 banner-cliente-link-destino' : 'col-md-3'; ?>">
                        <label>Destino</label>
                        <select class="form-control input-sm" name="destino_cta" id="destino_cta">
                            <?php echo get_link_destino(($q ? $q->destino_cta : $_POST['destino_cta']), 'option'); ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="col-md-5 banner-cliente-filtros-col js-banner-cliente-imoveis-filtros<?= $isBannerClienteImoveis ? ' is-imoveis' : ''; ?>" style="<?= $isBannerClienteImoveis ? '' : 'display:none;'; ?>">
                <div class="row mt20">
                    <div class="form-group col-md-12">
                        <h3 class="mt0 mb15"><i class="fa fa-filter"></i> Filtragem Avançada</h3>
                        <p class="help-block mb20">Preencha apenas os filtros em que esta imagem deve aparecer. Se nenhum filtro for preenchido, o banner entra como imagem geral da listagem de imóveis.</p>
                    </div>

                    <div class="form-group col-md-4">
                        <label for="filtro_cidade">Cidade</label>
                        <select class="form-control input-sm" name="filtro_cidade" id="filtro_cidade">
                            <option value="">Todas as cidades</option>
                            <?php foreach ($cidadesBannersClientesEmpreendimentos as $cidadePublicidade) {
                                $cidadeValor    = clean_string((string) ($cidadePublicidade->valor ?? ''));
                                $cidadeNome     = trim((string) ($cidadePublicidade->nome ?? ''));
                                $cidadeEstado   = trim((string) ($cidadePublicidade->estado ?? ''));
                                $cidadeLabel    = $cidadeNome . ($cidadeEstado !== '' ? ' - ' . $cidadeEstado : '');
                            ?>
                                <option value="<?= htmlspecialchars($cidadeValor, ENT_QUOTES, 'UTF-8'); ?>" <?= $filtroCidadeAtual === $cidadeValor ? 'selected' : ''; ?>><?= htmlspecialchars($cidadeLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="form-group col-md-4">
                        <label for="filtro_bairro">Bairro</label>
                        <select class="form-control input-sm" name="filtro_bairro" id="filtro_bairro" <?= $filtroCidadeAtual === '' ? 'disabled' : ''; ?>>
                            <option value="">Todos os bairros</option>
                            <?php foreach ($bairrosBannersClientesEmpreendimentos as $bairroPublicidade) {
                                $bairroValor    = clean_string((string) ($bairroPublicidade->nome ?? ''));
                                $bairroCidade   = clean_string((string) ($bairroPublicidade->cidade ?? ''));
                                $bairroNome     = trim((string) ($bairroPublicidade->nome ?? ''));
                            ?>
                                <option value="<?= htmlspecialchars($bairroValor, ENT_QUOTES, 'UTF-8'); ?>" data-cidade="<?= htmlspecialchars($bairroCidade, ENT_QUOTES, 'UTF-8'); ?>" <?= $filtroBairroAtual === $bairroValor ? 'selected' : ''; ?>><?= htmlspecialchars($bairroNome, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="form-group col-md-4">
                        <label for="filtro_quartos">Quantidade de Quartos</label>
                        <select class="form-control input-sm" name="filtro_quartos" id="filtro_quartos">
                            <option value="">Qualquer quantidade</option>
                            <?php for ($i = 1; $i <= 4; $i++) { ?>
                                <option value="<?= $i; ?>" <?= $filtroQuartosAtual === $i ? 'selected' : ''; ?>>+<?= $i; ?> quarto<?= $i > 1 ? 's' : ''; ?></option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <hr>

        <div class="row">
            <div class="form-group col-md-12">
                <?php get_checkbox_switch('sem_compressao', 'Upload sem compactação'); ?>
            </div>
        </div>

        <div class="row" id="banners-cliente-imagens">
            <div class="form-group col-md-12 js-banner-col-1">
                <div class="well js-banner-upload" data-type="desktop">
                    <?php
                    $imgUpload = new ImageUploadComponent('imagem', 'Imagem Desktop', $q->imagem ?? null);
                    $imgUpload->setObs('A imagem deve ter ' . $dimensoesBanner['desktop']['width'] . 'x' . $dimensoesBanner['desktop']['height'] . 'px para a posição selecionada.');
                    $imgUpload->render();
                    ?>
                </div>

                <div class="well js-banner-upload" data-type="mobile">
                    <?php
                    $imgUpload = new ImageUploadComponent('imagem_mobile', 'Imagem Mobile', $q->imagem_mobile ?? null);
                    $imgUpload->setObs('A imagem deve ter ' . $dimensoesBanner['mobile']['width'] . 'x' . $dimensoesBanner['mobile']['height'] . 'px para a posição selecionada.');
                    $imgUpload->render();
                    ?>
                </div>
            </div>
        </div>

        <input type="hidden" name="id"     value="<?php echo ($id ? $id : false); ?>" />
        <input type="hidden" name="action" value="<?php echo ($id ? 'alterar' : 'adicionar'); ?>" />
    </fieldset>
</form>


<?php get_footer_gestor(); ?>