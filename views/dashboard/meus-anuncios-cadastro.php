<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_anuncio'])) {
    $_SESSION['csrf_anuncio'] = bin2hex(random_bytes(32));
}

$csrfAnuncio = $_SESSION['csrf_anuncio'];



add_style([
    'css/dashboard.min.css',
]);

add_javascript([
    'page-anuncio-cadastro.js',
]);

$_SEO['title'] = $_SEO['page-title'] . ' - ' .TITLE_SHORT;

global $aSelectOptionsNumbers, $aReajusteValorImovel;


// https://portal.fgv.br/noticias/incc-m-2026
// https://www.sindusconbc.com.br/cub/


$q          = $qAnuncio ?? null;
$isEditing  = ($action ?? '') === 'editar' && $q;
$isDestaque = $isEditing && (int) ($q->destaque ?? 0) === 1;
$hasPendingAlteracoes = $isEditing && (!empty($q->campos_alterados));
$hasPendingStatus     = $isEditing && (int) ($q->status ?? 0) === 2;

$qEmpVinculado  = $qEmpVinculado ?? null;
$empSelecionado = (int) ($q->id_empreendimento ?? ($qEmpVinculado->id ?? 0));
$empTitulo      = $qEmpVinculado->titulo ?? ($q->empreendimento ?? '');

$sep = ' <i class="fa fa-angle-right ml5 mr5"></i> ';

$pageTitle  = $empTitulo . $sep . '<span class="color-root">' . ($isEditing && $q ? 'Editar Planta '.$sep.' Ref: ' . $q->id : 'Adicionar Planta') . '</span>';
$pageDesc   = $isEditing ? 'Atualize as informações da planta.' : 'Preencha os campos abaixo para adicionar uma nova planta.';

$btnText    = $isEditing ? 'Atualizar Planta' : 'Cadastrar Planta';
$urlVoltar  = $empSelecionado > 0
    ? route('dashboard-meus-empreendimentos-cadastro', ['action' => 'editar', 'id_emp' => $empSelecionado]) . '?tab=plantas'
    : route('dashboard-meus-empreendimentos');

$tituloMinCaracteres        = (int) ($_param['anuncio-titulo-min-caracteres'] ?? 25);
$tituloMaxCaracteres        = (int) ($_param['anuncio-titulo-max-caracteres'] ?? 110);
$plantaTipoMaxCaracteres    = (int) ($_param['anuncio-planta-tipo-max-caracteres'] ?? 35);
$tituloAtual                = trim((string) ($q->titulo ?? ''));
$tituloAtendeMinimo         = mb_strlen($tituloAtual) >= $tituloMinCaracteres;
$qImagensPendentesPlantas   = $qImagensPendentesPlantas ?? [];
$imagemCapaId               = (int) ($q->imagem_capa ?? 0);
$qEmpImagens                = $qEmpImagens ?? [];

get_header();
?>

<div class="page-dashboard page-dashboard-anuncio-cadastro">

    <?php include INCLUDES . 'dashboard-sidebar.php'; ?>

    <main class="dashboard-main">

        <div class="dashboard-page-header mb30 mb20-mobile">
            <p class="fs-16">Empreendimento</p>
            <div class="columns is-multiline is-vcentered">
                <div class="column is-5">
                    <h1 class="<?=$MOBILE ? 'fs-16' : 'fs-20'?>"><?= $pageTitle; ?></h1>
                    <p><?= e($pageDesc); ?></p>
                </div>

                <?php if( !$MOBILE || $isDestaque ) : ?>

                <div class="column is-3">
                    <?php if ($isDestaque) : ?>
                    <p class="tag fs-16">
                        <strong class="color-root"><i class="fa fa-star" style="color: #ffbb00;"></i> Planta em destaque</strong>
                    </p>
                    <?php endif; ?>
                </div>

                <?php endif; ?>

                <div class="column is-4 has-text-right">
                    <?php
                    renderBtn([
                        'href'  => $urlVoltar,
                        'text'  => 'Voltar',
                        'class' => 'is-primary mt0 mb0',
                        'icon'  => 'angle-left',
                    ]);

                    if ($isEditing && !empty($q->id) && (int) ($q->status ?? 0) !== 2) {

                        $urlPublica   = route('imovel', ['permalink' => $qAnuncio->permalink, 'id_imovel' => $qAnuncio->id]);
                        
                        renderBtn([
                            'href'  => $urlPublica,
                            'text'  => 'Visualizar planta',
                            'class' => 'is-light mt0 mb0 ml10',
                            'icon'  => 'eye',
                            'attrs' => ['target' => '_blank'],
                        ]);
                    }
                    ?>
                </div>
            </div>
        </div>

        <form id="form-anuncio" method="POST" action="" enctype="multipart/form-data" class="dashboard-form" novalidate>

            <?php if (!$isEditing) : ?>
            <div class="notification is-danger is-small fs-14 mb30 has-text-centered">
                <strong>Atenção:</strong>
                <strong>Cada planta cadastrada é um anúncio vinculado ao empreendimento.</strong>
            </div>
            <?php endif; ?>
                

            <?php if ($hasPendingAlteracoes) : ?>
            <div class="notification is-warning is-light fs-14 has-text-centered mb20 pt10 pb10">
                Aguardando aprovação das alterações. 
            </div>
            <?php endif; ?>

            <?php if ($hasPendingStatus) : ?>
            <div class="notification is-warning is-light fs-14 has-text-centered mb20 pt10 pb10">
                Aguardando aprovação.
            </div>
            <?php endif; ?>


            





            <div id="anuncio-notification-box" class="notification waypoint animation_bottom is-hidden mb30" role="alert" aria-live="polite">
                <div class="anuncio-notification-box__content fs-16"></div>
            </div>

            




                <div class="dashboard-card mb30">
                    <div class="card-body">

                        <div class="columns is-multiline is-mobile mb0">
                            <div class="column is-7">
                                <h3 class="subtitle mb20">Informações do Anúncio</h3>
                            </div>
                            <div class="column is-5 has-text-right mt10 fs-12 color-primary"> * Campos obrigatórios </div>
                        </div>

                        <div class="columns is-multiline">
                            <div class="column is-12 pb0">
                                <?php render_input_text('titulo', 'Título', $q->titulo ?? '', 'required', 'fs-16', 'Ex.: Apartamento 3 quartos - Torre Norte', null, ['maxlength' => $tituloMaxCaracteres]); ?>


                                <div class="columns is-gapless is-multiline mt10">
                                    <div class="column is-9">
                                        <div id="title-min-notice" class="notification is-light is-danger fs-12 mb0<?= $tituloAtendeMinimo ? ' is-collapsed' : ''; ?>"<?= $tituloAtendeMinimo ? ' aria-hidden="true"' : ''; ?>>
                                            <i class="fa fa-exclamation-triangle" aria-hidden="true"></i> <strong>Atenção:</strong>
                                            Seu título personalizado só será exibido se tiver no mínimo <strong><?= (int) $tituloMinCaracteres; ?> caracteres</strong>. Caso tenha menos que isso, ele será automaticamente substituído por um título gerado pelo sistema.
                                        </div>
                                    </div>

                                    <div class="column is-3 has-text-right">
                                        <div class="mt5 fs-12">
                                            Contagem de caracteres: <span id="title-char-counter" class="has-text-danger has-text-weight-bold">0/<?= (int) $tituloMaxCaracteres; ?></span>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <!-- <div class="column is-4"> <?php //render_input_text('referencia', 'Cód. do imóvel', $q->referencia ?? '', null, null, 'Código de referência'); ?> </div> -->

                            <div class="column is-5">
                                <?php render_input_text('planta_tipo', 'Planta / Tipo', $q->planta_tipo ?? '', 'required', null, 'Ex.: Tipo A - 3 quartos', null, ['maxlength' => $plantaTipoMaxCaracteres]); ?>

                                <div class="mt5 fs-12">
                                    Contagem de caracteres: <span id="planta_tipo-char-counter" class="has-text-danger has-text-weight-bold">0/<?= (int) $plantaTipoMaxCaracteres; ?></span>
                                </div>
                            </div>

                            <div class="column is-3"> <?php render_input_text('preco', 'Valor a partir de', moeda($q->preco ?? 0), 'required', null, 'R$ 0.000'); ?> </div>

                            <div class="column is-4">
                                <div class="form-group">
                                    <label for="select-reajuste_mensal" class="label">Índice</label>
                                    <div class="select is-fullwidth">
                                        <select id="select-reajuste_mensal" name="reajuste_mensal" class="input">
                                            <option value="">Nenhum</option>
                                            <?php foreach ($aReajusteValorImovel as $valor => $rotulo) : ?>
                                                <option value="<?= e($valor); ?>" <?= ($q->reajuste_mensal ?? '') === $valor ? 'selected' : ''; ?>><?= e($rotulo); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <p class="help mt5 fs-12">Índice utilizado para correção automática do valor.</p>
                                </div>
                            </div>
                        </div>

                        <?php
                        $reajustesHistorico = $reajustesHistorico ?? [];
                        if (!empty($reajustesHistorico)):
                        ?>
                        <div class="reajuste-timeline mt20">
                            <h4 class="reajuste-timeline__title fs-13 color-d-gray mb15">
                                <i class="fa fa-line-chart mr5"></i> Histórico de reajustes de preços
                            </h4>
                            <div class="reajuste-timeline__list">
                                <?php foreach ($reajustesHistorico as $r): ?>
                                <div class="reajuste-timeline__item">
                                    <div class="reajuste-timeline__dot"></div>
                                    <div class="reajuste-timeline__content">
                                        <span class="reajuste-timeline__date fs-11 color-d-gray">
                                            <?= get_mes(data($r->criado,'n')); ?>
                                            <?= data($r->criado,'Y'); ?>
                                        </span>
                                        <span class="reajuste-timeline__badge fs-10">
                                            <?= e($r->indice); ?>
                                        </span>
                                        <span class="reajuste-timeline__percent fs-11">
                                            <?= number_format((float) $r->percentual, 2, ',', '.'); ?>%
                                        </span>
                                        <span class="reajuste-timeline__values fs-11 color-d-gray">
                                            <?= moeda($r->valor_anterior); ?>
                                            <i class="fa fa-long-arrow-right ml5 mr5 color-primary"></i>
                                            <strong class="color-root"><?= moeda($r->valor_reajustado); ?></strong>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                    </div>
                </div>






                <div class="dashboard-card mb30">
                    <div class="card-body">

                        <h3 class="subtitle">Características</h3>

                        <div class="columns is-multiline is-mobile">
                            <div class="column is-4-tablet is-12-mobile"> <?php render_input_text('carac_metragem', 'Metragem (m²)', $q->carac_metragem ?? '', 'required', null, 'Ex.: 65', null, ['inputmode' => 'numeric', 'pattern' => '[0-9]*']); ?> </div>

                            <div class="column is-2-tablet is-6-mobile">
                                <div class="form-group">
                                    <label for="select-quartos" class="label">Quartos</label>
                                    <div class="select is-fullwidth">
                                        <select id="select-quartos" name="carac_quartos" class="input">
                                            <?php foreach ($aSelectOptionsNumbers as $val => $label) : ?>
                                                <option value="<?= e($val); ?>" <?= ((string)($q->carac_quartos ?? '0') === (string)$val) ? 'selected' : ''; ?>><?= e($label); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="column is-2-tablet is-6-mobile">
                                <div class="form-group">
                                    <label for="select-suites" class="label">Suítes</label>
                                    <div class="select is-fullwidth">
                                        <select id="select-suites" name="carac_suites" class="input">
                                            <?php foreach ($aSelectOptionsNumbers as $val => $label) : ?>
                                                <option value="<?= e($val); ?>" <?= ((string)($q->carac_suites ?? '0') === (string)$val) ? 'selected' : ''; ?>><?= e($label); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="column is-2-tablet is-6-mobile">
                                <div class="form-group">
                                    <label for="select-banheiros" class="label">Banheiros</label>
                                    <div class="select is-fullwidth">
                                        <select id="select-banheiros" name="carac_banheiros" class="input">
                                            <?php foreach ($aSelectOptionsNumbers as $val => $label) : ?>
                                                <option value="<?= e($val); ?>" <?= ((string)($q->carac_banheiros ?? '0') === (string)$val) ? 'selected' : ''; ?>><?= e($label); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="column is-2-tablet is-6-mobile">
                                <div class="form-group">
                                    <label for="select-garagens" class="label">Garagens</label>
                                    <div class="select is-fullwidth">
                                        <select id="select-garagens" name="carac_garagens" class="input">
                                            <?php foreach ($aSelectOptionsNumbers as $val => $label) : ?>
                                                <option value="<?= e($val); ?>" <?= ((string)($q->carac_garagens ?? '0') === (string)$val) ? 'selected' : ''; ?>><?= e($label); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="column is-2-tablet is-6-mobile">
                                <div class="form-group">
                                    <label for="select-cobertura" class="label">Cobertura</label>
                                    <div class="select is-fullwidth">
                                        <select id="select-cobertura" name="cobertura" class="input">
                                            <option value="0" <?= (int) ($q->cobertura ?? 0) === 0 ? 'selected' : ''; ?>>Não</option>
                                            <option value="1" <?= (int) ($q->cobertura ?? 0) === 1 ? 'selected' : ''; ?>>Sim</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <?php
                $formatoPlantaSelecionado = (string) ($q->formato_planta ?? 'simples');
                if ($formatoPlantaSelecionado === 'planta_tipo') {
                    $formatoPlantaSelecionado = 'simples';
                } elseif ($formatoPlantaSelecionado === 'duplex_triplex') {
                    $formatoPlantaSelecionado = 'triplex';
                }

                $quantidadeImagensPlanta = isset($qAnuncioImagens) && is_array($qAnuncioImagens) ? count($qAnuncioImagens) : 0;
                if ($quantidadeImagensPlanta > 0) {
                    $formatoPlantaSelecionado = $quantidadeImagensPlanta <= 1 ? 'simples' : ($quantidadeImagensPlanta === 2 ? 'duplex' : 'triplex');
                }

                if (!in_array($formatoPlantaSelecionado, ['simples', 'duplex', 'triplex'], true)) {
                    $formatoPlantaSelecionado = $quantidadeImagensPlanta <= 1 ? 'simples' : ($quantidadeImagensPlanta === 2 ? 'duplex' : 'triplex');
                }

                $galleryMaxInicial = $formatoPlantaSelecionado === 'simples' ? 1 : ($formatoPlantaSelecionado === 'duplex' ? 2 : 3);
                ?>

                <div class="dashboard-card mb30">
                    <div class="card-body">
                        <div class="columns is-multiline is-mobile mb0">
                            <div class="column is-6 pr0">
                                <h3 class="subtitle mb20">Formato da planta</h3>
                            </div>
                            <div class="column is-6 has-text-right mt10 fs-12 color-primary"> * Campo obrigatório </div>
                        </div>

                        <div class="columns is-multiline">
                            <div class="column is-6">
                                <div class="form-group" id="field-formato-planta">

                                    <label for="select-formato-planta" class="label">Formato da planta <span class="label-required">*</span> <span class="field-error-msg">Campo obrigatório</span></label>

                                    <div class="select is-fullwidth">
                                        <select id="select-formato-planta" name="formato_planta" class="input" required>
                                            <option value="simples" <?= $formatoPlantaSelecionado === 'simples' ? 'selected' : ''; ?>>Planta tipo - até 1 imagem</option>
                                            <option value="duplex" <?= $formatoPlantaSelecionado === 'duplex' ? 'selected' : ''; ?>>Duplex - até 2 imagens</option>
                                            <option value="triplex" <?= $formatoPlantaSelecionado === 'triplex' ? 'selected' : ''; ?>>Triplex - até 3 imagens</option>
                                        </select>
                                    </div>

                                </div>
                            </div>

                            <div class="column is-6">
                                <p class="help mt40 mt0-mobile fs-12">Este campo define quantas imagens de planta podem ser enviadas.</p>
                            </div>

                        </div>
                    </div>
                </div>

                <div class="dashboard-card mb30">
                    <div class="card-body">

                        <?php if (!empty($qImagensPendentesPlantas)) : ?>
                        <div class="notification is-warning is-light mb25">
                            <div class="columns is-multiline mb0">
                                <div class="column is-12">
                                    <span class="tag is-warning is-light fs-12">Imagens pendentes de aprovação</span>
                                </div>
                                <div class="column is-12 pb0">
                                    <div class="columns is-multiline is-variable is-3 mb0">
                                        <?php foreach ((array) $qImagensPendentesPlantas as $pendentePlanta) : ?>
                                            <div class="column is-2-tablet is-6-mobile pb0">
                                                <div class="dashboard-pending-image-card radius-md p15 h100">
                                                    <?php if (!empty($pendentePlanta->preview_url)) : ?>
                                                        <figure class="image is-4by3">
                                                            <img src="<?= e($pendentePlanta->preview_url); ?>" alt="Imagem pendente da planta" class="radius-md">
                                                        </figure>
                                                    <?php endif; ?>
                                                    <?php if (!empty($pendentePlanta->legenda)) : ?>
                                                        <p class="fs-12 mt10 mb0 color-d-gray"><?= e($pendentePlanta->legenda); ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="gallery-header">
                            <div>
                                <h3 class="subtitle">Imagens de Plantas</h3>
                                <p class="fs-14 color-d-gray">Arraste para reordenar.</p>
                            </div>

                            <div class="gallery-header__right">
                                <span class="gallery-counter fs-14"><span id="gallery-count">0</span> / <span id="gallery-max"><?= (int) $galleryMaxInicial; ?></span></span>

                                <?php
                                renderBtn([
                                    'elm'   => 'div',
                                    'text'  => 'Adicionar Imagem',
                                    'class' => 'is-primary mt0 mb0',
                                    'icon'  => 'plus',
                                    'attrs' => ['data-file-input' => 'input-imagens', 'role' => 'button', 'tabindex' => '0'],
                                ]);
                                ?>

                                <input type="file" id="input-imagens" name="imagens[]" multiple accept="image/*" class="gallery-input-hidden" />
                            </div>
                        </div>

                        <p id="gallery-limit-message" class="help mt10 mb0 fs-14">Planta tipo permite 1 imagem. Duplex permite até 2 imagens. Triplex permite até 3 imagens.</p>

                        <div id="gallery-preview" class="gallery-grid mt10">
                            <!-- items inseridos via JS -->
                        </div>

                        <div id="gallery-empty" class="gallery-empty bg-ll-gray radius-md">
                            <i class="fa fa-2x fa-picture-o color-d-gray"></i>
                            <p class="fs-14">Nenhuma imagem adicionada</p>

                            <?php
                            renderBtn([
                                'elm'   => 'div',
                                'text'  => 'Adicionar Imagem',
                                'class' => 'is-primary mt15 mb0',
                                'attrs' => ['data-file-input' => 'input-imagens', 'role' => 'button', 'tabindex' => '0'],
                            ]);
                            ?>
                        </div>

                    </div>
                </div>

                <div class="dashboard-card mb30 anuncio-capa-card">
                    <div class="card-body">

                        <div class="columns is-multiline is-mobile mb0">
                            <div class="column is-6">
                                <h3 class="subtitle mb20 mb10-mobile">Imagem de Capa</h3>
                            </div>
                            <div class="column is-6 has-text-right mt10 fs-12 color-primary"> Campo opcional </div>
                        </div>

                        <?php if (empty($qEmpImagens)) : ?>
                        <div class="notification is-light fs-14">
                            <i class="fa fa-info-circle"></i> Nenhuma imagem de galeria encontrada para este empreendimento. Adicione imagens ao empreendimento para poder selecionar uma capa.
                        </div>
                        <?php else : ?>
                        <p class="fs-14 color-d-gray mb20">Clique em uma imagem para selecioná-la como capa do anúncio. Clique novamente para desmarcar.</p>

                        <div class="capa-selector-grid" id="capa-selector-grid">
                            <?php foreach ($qEmpImagens as $empImg) : ?>
                                <?php
                                $empImgId       = (int) ($empImg->id ?? 0);
                                $empImgArquivo  = $empImg->arquivo ?? '';
                                $empImgUrl      = $empImgArquivo !== '' ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $empImgArquivo : '';
                                $empImgLegenda  = $empImg->legenda ?? '';
                                $isSelected     = $imagemCapaId === $empImgId;
                                ?>
                                <div class="capa-selector-item<?= $isSelected ? ' is-selected' : ''; ?>" data-capa-img-id="<?= $empImgId; ?>" role="button" tabindex="0" title="<?= e($empImgLegenda ?: 'Imagem ' . $empImgId); ?>">
                                    <figure class="image is-4by3">
                                        <img src="<?= e($empImgUrl); ?>" alt="<?= e($empImgLegenda ?: 'Imagem do empreendimento'); ?>" loading="lazy">
                                    </figure>
                                    <div class="capa-selector-item__check"><i class="fa fa-check"></i></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <input type="hidden" name="imagem_capa_id" id="input-imagem_capa_id" value="<?= (int) $imagemCapaId; ?>" />
                    </div>
                </div>



















            <!-- BARRA DE PROGRESSO UPLOAD -->
            
            <div id="upload-progress" class="upload-progress" style="display:none;">
                <div class="upload-progress__header">
                    <span class="upload-progress__label fs-12">Enviando...</span>
                    <span id="upload-progress-percent" class="upload-progress__percent fs-12">0%</span>
                </div>
                <div class="upload-progress__track">
                    <div id="upload-progress-bar" class="upload-progress__bar"></div>
                </div>
            </div>



            <!-- BOTÃO SALVAR -->

            <div id="anuncio-submit-container" class="mb50">
                <input type="hidden" name="csrf_token" value="<?= e($csrfAnuncio); ?>" />
                <input type="hidden" name="action" value="<?= e($action ?? 'adicionar'); ?>" />
                <input type="hidden" name="id" value="<?= e($q->id ?? ''); ?>" />
                <input type="hidden" name="id_construtora" value="<?= e($idConstrutora ?? ''); ?>" />
                <input type="hidden" name="id_empreendimento" value="<?= (int) $empSelecionado; ?>" />
                
                <?php if (!$hasPendingStatus && !$hasPendingAlteracoes) : ?>
                    <?php
                    renderBtn([
                        'elm'   => 'button',
                        'text'  => $btnText,
                        'class' => 'is-primary button is-big w100 mt0',
                        'icon'  => 'check',
                        'attrs' => [
                            'type' => 'submit',
                        ],
                    ]);
                    ?>
                <?php endif; ?>
            </div>

        </form>

    </main>

</div>
















<div class="modal-editar-legenda-anuncio" id="modal-editar-legenda-anuncio" aria-hidden="true">
    <div class="modal-editar-legenda-anuncio__overlay js-close-editar-legenda-anuncio"></div>

    <div class="modal-editar-legenda-anuncio__dialog" role="dialog" aria-modal="true" aria-labelledby="modal-editar-legenda-title">
        <div class="modal-editar-legenda-anuncio__close js-close-editar-legenda-anuncio is-clickable" aria-label="Fechar modal">
            <i class="fa fa-2x fa-times"></i>
        </div>

        <div class="modal-editar-legenda-anuncio__content">
            <div class="modal-editar-legenda-anuncio__header">
                <span id="modal-editar-legenda-title" class="modal-editar-legenda-anuncio__eyebrow">Alterar legenda</span>
            </div>

            <div class="modal-editar-legenda-anuncio__summary">
                <div class="modal-editar-legenda-anuncio__image">
                    <img src="" alt="" hidden data-modal-legenda-imagem>
                    <div class="modal-editar-legenda-anuncio__image-placeholder" data-modal-legenda-imagem-placeholder>
                        <i class="fa fa-picture-o"></i>
                    </div>
                </div>

                <form class="modal-editar-legenda-anuncio__form js-form-editar-legenda-anuncio pb20-mobile" novalidate>
                    <input type="hidden" name="image_id" value="">
                    <input type="hidden" name="local_index" value="">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfAnuncio); ?>">

                    <div class="form-group mb15">
                        <label for="modal-legenda-input" class="label">Legenda</label>
                        <div class="control">
                            <input type="text" id="modal-legenda-input" name="titulo" class="input" placeholder="Ex.: Tipo 1" autocomplete="off" data-modal-legenda-input>
                        </div>
                        <p class="help fs-12">Essa legenda identifica a imagem da planta.</p>
                    </div>

                    <div class="buttons is-right mb0 modal-editar-legenda-anuncio__actions">
                        <?php
                        renderBtn([
                            'elm'   => 'button',
                            'text'  => 'Salvar legenda',
                            'class' => 'is-primary mt0 mb0 ml0 mr0 js-salvar-legenda-anuncio',
                            'icon'  => 'check',
                            'attrs' => [
                                'type' => 'submit',
                            ],
                        ]);

                        renderBtn([
                            'elm'   => 'button',
                            'text'  => 'Cancelar',
                            'class' => 'mt0 mb0 ml0 mr0 js-close-editar-legenda-anuncio',
                            'attrs' => [
                                'type' => 'button',
                            ],
                        ]);
                        ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$existingGalleryImages = [];
if ($isEditing && !empty($qAnuncioImagens)) {
    foreach ((array) $qAnuncioImagens as $img) {
        $existingGalleryImages[] = [
            'id' => (int) ($img->id ?? 0),
            'arquivo' => $img->imagem ?? '',
            'dataUrl' => HTTP_UPLOADS_IMOVEIS . 'tb-' . ($img->imagem ?? ''),
            'legenda' => $img->titulo ?? '',
        ];
    }
}
?>
<script>
    const EXISTING_GALLERY_IMAGES = <?= json_encode($existingGalleryImages, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    const ANUNCIO_ID = <?= (int) ($q->id ?? 0); ?>;
    const CSRF_TOKEN = '<?= e($csrfAnuncio); ?>';
    const IS_EDITING = <?= $isEditing ? 'true' : 'false'; ?>;
    const TITULO_MIN_CARACTERES = <?= (int) $tituloMinCaracteres; ?>;
    const TITULO_MAX_CARACTERES = <?= (int) $tituloMaxCaracteres; ?>;
    const PLANTA_TIPO_MAX_CARACTERES = <?= (int) $plantaTipoMaxCaracteres; ?>;
    const IMAGEM_CAPA_ID = <?= (int) $imagemCapaId; ?>;
</script>

<?php get_footer(); ?>