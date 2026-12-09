<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_empreendimento'])) {
    $_SESSION['csrf_empreendimento'] = bin2hex(random_bytes(32));
}
$csrfEmpreendimento = $_SESSION['csrf_empreendimento'];

add_style([
    'css/dashboard.min.css',
    'css/jquery-ui.min.css',
]);

add_javascript([
    'jquery-ui.min.js',
    'page-empreendimento-cadastro.js',
]);

$_SEO['title'] = $_SEO['page-title'] . ' - ' .TITLE_SHORT;

global $_param;
$googleMapsApiKey = $_param['google-maps-key'] ?? '';

$q              = $qEmpreendimento ?? null;
$isEditing      = ($action ?? '') === 'editar' && $q;
$isCorretor = !empty($isCorretor);
$hasPendingAlteracoes = $isEditing && !empty($q->campos_alterados);
$pageTitle      = $isEditing ? 'Editar Empreendimento' : 'Adicionar Empreendimento';
$pageDesc       = $isEditing ? 'Atualize as informações do empreendimento.' : 'Preencha os campos abaixo para adicionar um novo empreendimento.';
$btnText        = $isEditing ? 'Atualizar Empreendimento' : 'Salvar e Avançar para Imagens';
$empreendimentoId = (int) ($q->id ?? 0);
$qPlantas       = $qPlantas ?? [];
$totalPlantas   = count($qPlantas ?? []);
$totalMidiaImagens = isset($qEmpreendimentoGaleria) && is_array($qEmpreendimentoGaleria) ? count($qEmpreendimentoGaleria) : 0;
$totalMidiaVideos = isset($qEmpreendimentoVideos) && is_array($qEmpreendimentoVideos) ? count($qEmpreendimentoVideos) : 0;
$totalMidia     = $totalMidiaImagens + $totalMidiaVideos;
$showWizard     = !$isEditing || $totalMidia === 0 || $totalPlantas === 0;
$showAdvanceToPlantas = $isEditing && $totalPlantas === 0;
$requestedTab   = trim((string) ($_GET['tab'] ?? ''));
$initialTab     = 'tab-geral';

if ($isEditing) {
    if ($requestedTab === 'midia' || $requestedTab === 'tab-midia') {
        $initialTab = 'tab-midia';
    } elseif ($requestedTab === 'plantas' || $requestedTab === 'tab-plantas') {
        $initialTab = 'tab-plantas';
    }
}

$estagioNaPlanta        = ((string) ($q->estagio_obra ?? '') === '1');
$dataLancamentoValue    = '';
$dataEntregaValue       = '';

if ($estagioNaPlanta && is_object($q) && !empty($q->data_lancamento)) {
    $dataLancamentoValue = data($q->data_lancamento, 'd/m/Y');
}


if (is_object($q) && !empty($q->data_entrega)) {
    $dataEntregaValue = data($q->data_entrega, 'd/m/Y');
}

get_header();
?>

<div class="page-dashboard page-dashboard-empreendimento-cadastro">

    <?php include INCLUDES . 'dashboard-sidebar.php'; ?>

    <main class="dashboard-main">

        <div class="dashboard-page-header mb30">
            <div class="columns is-multiline is-vcentered is-mobile">
                <div class="column is-8">
                    <h1><?= e($pageTitle); ?></h1>
                    <p><?= e($pageDesc); ?></p>
                </div>

                <div class="column is-4 has-text-right">
                    <?php
                    renderBtn([
                        'href'  => route('dashboard-meus-empreendimentos'),
                        'text'  => 'Voltar',
                        'class' => 'is-primary mt0 mb0',
                        'icon'  => 'angle-left',
                    ]);
                    ?>
                </div>
            </div>
        </div>

        <form id="form-empreendimento" method="POST" action="" enctype="multipart/form-data" class="dashboard-form" novalidate>

            <?php if ($isEditing && (int) ($q->status ?? 0) === 2 && empty($_GET['novo'])) : ?>
            <!-- <div class="notification is-warning is-light fs-14 has-text-centered mb20 pt10 pb10">
                Aguardando publicação
            </div> -->
            <?php endif; ?>

            <?php if ($hasPendingAlteracoes) : ?>
            <div class="notification is-warning is-light fs-14 has-text-centered mb20 pt10 pb10">
                Aguardando aprovação de alterações.
            </div>
            <?php endif; ?>




            <?php if ($showWizard) : ?>
            <div class="dashboard-wizard-simple mb50 waypoint animation_bottom">
                <div class="dashboard-wizard-simple__header">
                    <div>
                        <p class="fs-16 has-text-weight-semibold">Andamento do cadastro</p>
                    </div>

                    <span id="wizard-step-label" class="tag is-primary is-light fs-12">Etapa 1 de 3</span>
                </div>

                <div class="wizard-progress mb15" aria-hidden="true">
                    <div id="wizard-progress" class="wizard-progress__bar"></div>
                </div>

                <div class="columns is-mobile is-variable is-0 wizard-steps mb0">
                    <div class="column is-4">
                        <div class="dashboard-wizard-step<?= $isEditing ? '' : ' is-disabled'; ?>" data-wizard-tab="tab-geral">
                            <span class="dashboard-wizard-step__num">1</span>
                            <span class="dashboard-wizard-step__text">
                                <strong class="dashboard-wizard-step__title">Empreendimento</strong>
                                <span class="dashboard-wizard-step__meta">Dados básicos</span>
                            </span>
                        </div>
                    </div>

                    <div class="column is-4">
                        <div class="dashboard-wizard-step<?= $isEditing ? '' : ' is-disabled'; ?>" data-wizard-tab="tab-midia">
                            <span class="dashboard-wizard-step__num">2</span>
                            <span class="dashboard-wizard-step__text">
                                <strong class="dashboard-wizard-step__title">Imagens</strong>
                                <span class="dashboard-wizard-step__meta"><?= (int) $totalMidia; ?> cadastradas</span>
                            </span>
                        </div>
                    </div>

                    <div class="column is-4">
                        <div class="dashboard-wizard-step<?= $isEditing ? '' : ' is-disabled'; ?>" data-wizard-tab="tab-plantas">
                            <span class="dashboard-wizard-step__num">3</span>
                            <span class="dashboard-wizard-step__text">
                                <strong class="dashboard-wizard-step__title">Plantas / Anúncios</strong>
                                <span class="dashboard-wizard-step__meta"><?= (int) $totalPlantas; ?> cadastradas</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>


            <div id="empreendimento-notification-box" class="notification is-small waypoint animation_bottom is-hidden mb30" role="alert" aria-live="polite">
                <div class="empreendimento-notification-box__content fs-16"></div>
            </div>


            <!-- TABS NAV -->
            <div class="dashboard-tabs mb30 fs-16 waypoint animation_bottom">
                <a href="#tab-geral"    class="dashboard-tab<?= $initialTab === 'tab-geral' ? ' is-active' : ''; ?>" data-tab="tab-geral">Geral</a>
                <a href="#tab-midia"    class="dashboard-tab<?= $isEditing ? '' : ' is-disabled'; ?><?= $initialTab === 'tab-midia' ? ' is-active' : ''; ?>" data-tab="tab-midia">Imagens e Vídeos <span class="counter counter-midia">0</span></a>
                <a href="#tab-plantas"  class="dashboard-tab<?= $isEditing ? '' : ' is-disabled'; ?><?= $initialTab === 'tab-plantas' ? ' is-active' : ''; ?>" data-tab="tab-plantas">Plantas / Anúncios <span class="counter counter-plantas <?= $totalPlantas > 0 ? 'is-active' : ''; ?> "><?= (int) $totalPlantas; ?></span></a>
            </div>

            







            <!-- ============================================================ -->
            <!-- TAB: GERAL -->
            <!-- ============================================================ -->

            <div id="tab-geral" class="dashboard-tab-content<?= $initialTab === 'tab-geral' ? ' is-active' : ''; ?> waypoint animation_bottom">



                <?php if ($isCorretor) : ?>
                <div class="dashboard-card mb30">
                    <div class="card-body">
                        <div class="columns is-multiline is-vcentered mb0">
                            <div class="column is-8-tablet is-12-mobile mb0">
                                <div class="form-group mb0">
                                    <label class="label" for="id_construtora_corretor">Construtora <span class="label-required">*</span> <span class="field-error-msg">Campo obrigatório</span></label>
                                    <div class="select is-fullwidth">
                                        <select id="id_construtora_corretor" name="id_construtora_corretor" required>
                                            <option value="">Selecione a construtora</option>
                                            <?php foreach (($qCorretorConstrutoras ?? []) as $construtoraCorretor) : ?>
                                                <?php
                                                $idConstrutoraCorretor = (int) ($construtoraCorretor->id ?? 0);
                                                $nomeConstrutoraCorretor = trim((string) ($construtoraCorretor->nome ?? 'Construtora'));
                                                $idConstrutoraCorretorSelecionada = (int) ($q->id_construtora_corretor ?? 0);
                                                ?>
                                                <option value="<?= $idConstrutoraCorretor; ?>" <?= $idConstrutoraCorretorSelecionada === $idConstrutoraCorretor ? 'selected' : ''; ?>><?= e($nomeConstrutoraCorretor); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <?php if (empty($qCorretorConstrutoras)) : ?>
                                        <p class="help mt10 pd10 notification is-light fs-12 is-danger">Cadastre uma construtora antes de continuar.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="column is-4-tablet is-12-mobile has-text-right">
                                <?php
                                renderBtn([
                                    'href'  => route('dashboard-minhas-construtoras-cadastro', ['action' => 'adicionar']),
                                    'text'  => 'Cadastrar construtora',
                                    'class' => 'mb0',
                                    'icon'  => 'plus',
                                ]);
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>









                <div class="dashboard-card mb30">
                    <div class="card-body">

                        <div class="columns is-multiline mb0 is-mobile">
                            <div class="column is-6">
                                <h3 class="subtitle mb20">Informações Básicas</h3>
                            </div>
                            <div class="column is-6 has-text-right mt10 fs-12 color-primary"> * Campos obrigatórios </div>
                        </div>



                        <div class="columns is-multiline">
                            <div class="column is-8">
                                <div class="form-group xmb20 form-group-ai-titulo">
                                    <label for="input-titulo" class="label">Nome do Empreendimento <span class="label-required">*</span> <span class="field-error-msg">Campo obrigatório</span></label>

                                    <div class="input-ia-wrap">
                                        <input
                                            type="text"
                                            class="input"
                                            id="input-titulo"
                                            name="titulo"
                                            value="<?= e($q->titulo ?? ($_POST['titulo'] ?? '')); ?>"
                                            placeholder="Ex.: Residencial Vista Verde"
                                            maxlength="160"
                                            required
                                        />

                                        <button type="button" id="btn-ia-empreendimento" class="btn-ia-empreendimento is-hidden-mobile" title="Autopreenchimento inteligente" aria-label="Preencher dados com IA">
                                            <?=getImg('icons/ai-agent.svg', 'IA Agent'); ?>
                                            <span>IA</span>
                                        </button>
                                    </div>

                                    <p class="fs-12 color-d-gray mt5 is-hidden-mobile">Digite o nome do empreendimento e clique no botão IA para autopreenchimento de descrição, incorporação e endereço.</p>
                                </div>
                            </div>

                            <div class="column is-4 pl5 pl12-mobile"> <?php render_input_text('incorporacao', 'Registro de Incorporação', $q->incorporacao ?? '', 'required'); ?> </div>

                            <div class="column is-12">
                                <div class="form-group" id="field-categoria">
                                    <div class="label">Tipo de Imóvel <span class="label-required">*</span> <span class="field-error-msg">Campo obrigatório</span></div>
                                    <div class="box-checkboxs-dashboard mt20">
                                        <div class="box-checkboxs"><?= getImovelCategoriasCheckDashboard('categoria', $q->categoria ?? null); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>



                <div class="dashboard-card mb30">
                    <div class="card-body">

                        <h3 class="subtitle">Endereço do empreendimento</h3>

                        <div class="columns is-multiline mb0">

                            <div class="column is-6 pb0">

                                <div class="columns is-multiline is-variable is-2">

                                    <div class="column is-5 pb0">
                                        <div class="form-group form-group-loading is-relative">
                                            <label for="input-cep" class="label">Cep <span class="label-required">*</span> <span class="field-error-msg">Campo obrigatório</span></label>
                                            <input type="text" id="input-cep" name="cep" class="input bg-ll-gray" placeholder="00000-000" maxlength="9" value="<?= e($q->cep ?? ''); ?>" required />
                                            <span id="cep-spinner" class="cep-spinner">Buscando...</span>
                                        </div>
                                    </div>

                                    <div class="column is-7 pb0 has-text-right">
                                        <a href="http://www.buscacep.correios.com.br/" target="_blank" class="color-primary"><p class="mt40 mt0-mobile fs-14">Não sabe o CEP?</p></a>
                                    </div>

                                    <div class="column is-5 pb0">
                                        <div class="form-group">
                                            <label for="select-estado" class="label">Estado <span class="label-required">*</span> <span class="field-error-msg">Campo obrigatório</span></label>
                                            <div class="select is-fullwidth">
                                                <select id="select-estado" name="estado" class="input bg-ll-gray" required>
                                                    <option value="">Selecione</option>
                                                    <?= get_estado($q->estado ?? null, false); ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="column is-7 pb0">
                                        <div class="form-group">
                                            <label for="select-cidade" class="label">Cidade <span class="label-required">*</span> <span class="field-error-msg">Campo obrigatório</span></label>
                                            <div class="select is-fullwidth">
                                                <select id="select-cidade" name="cidade" class="input bg-ll-gray" required>
                                                    <option value="">Selecione a cidade</option>
                                                    <?php if ($q && $q->estado) echo get_cidades($q->estado, $q->cidade ?? null, false); ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="column is-12 pb0"> <?php render_input_text('bairro', 'Bairro', $q->bairro ?? '', 'required', null, 'Bairro'); ?> </div>
                                    <div class="column is-12 pb0"> <?php render_input_text('endereco', 'Endereço', $q->endereco ?? '', 'required', null, 'Rua, Avenida...'); ?> </div>
                                    <div class="column is-5"> <?php render_input_text('numero', 'Número', $q->numero ?? '', null, null, 'Nº'); ?> </div>
                                </div>

                            </div>
                            <!-- Mapa -->
                            <div class="column is-6 pb0 mt10-mobile">
                                <div id="mapa-empreendimento" class="mapa-container bg-ll-gray">
                                    <span class="color-d-gray fs-14 has-text-centered">
                                        <?=getImg('icons/map.svg') ?>

                                        <div>O mapa será exibido após preencher o endereço</div>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" name="latitude"  id="input-latitude"  value="<?= e($q->latitude ?? ''); ?>" />
                        <input type="hidden" name="longitude" id="input-longitude" value="<?= e($q->longitude ?? ''); ?>" />

                    </div>
                </div>



                <div class="dashboard-card mb30">
                    <div class="card-body">

                        <h3 class="subtitle">Informações Adicionais</h3>

                        <div class="form-group">
                            <label for="input-texto" class="label">Descrição do Empreendimento</label>
                            <textarea id="input-texto" name="texto_1" class="textarea bg-ll-gray" rows="6" placeholder="Descreva o empreendimento, diferenciais, localização..." maxlength="3000"><?= e($q->texto_1 ?? ''); ?></textarea>
                            <p class="fs-12 color-d-gray has-text-right mt5"><span id="input-texto-count">0</span> / 3000 caracteres</p>
                        </div>

                    </div>
                </div>









                <!-- ESTÁGIO DA OBRA -->

                <div class="dashboard-card mb30">
                    <div class="card-body">

                        <h3 class="subtitle">Estágio da Obra</h3>

                        <div class="columns is-multiline">
                            <div class="column is-6">
                                <div class="form-group" id="field-estagio">
                                    <div class="label">Estágio da Obra <span class="label-required">*</span> <span class="field-error-msg">Campo obrigatório</span></div>
                                    <div class="box-radios-dashboard mt15">
                                        <?= getImovelEstagioObraRadio($q->estagio_obra ?? null); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="column is-6"> <p class="fs-12 color-d-gray mt40">Observação: Escolhendo a opção <strong>"Entregue"</strong> os anúncios vinculados a este empreendimento ficarão disponíveis no site até 90 dias após a entrega.</p> </div>


                            <div class="column is-3">
                                <?php render_input_date(
                                    'data_lancamento',
                                    'Data de Lançamento',
                                    $dataLancamentoValue,
                                    $estagioNaPlanta ? 'required' : null,
                                    null,
                                    'dd/mm/aaaa',
                                    null,
                                    ['disabled' => !$estagioNaPlanta]
                                ); ?>
                            </div>

                            <div class="column is-3"> <?php render_input_date('data_entrega', 'Previsão de Entrega', $dataEntregaValue, 'required'); ?> </div>
                            
                            
                        </div>

                    </div>
                </div>



                <!-- PARA INVESTIDOR -->

                <div class="dashboard-card mb30">
                    <div class="card-body">

                        <h3 class="subtitle">Para Investidor</h3>

                        <div class="columns is-multiline">
                            <div class="column is-3">
                                <div class="box-checkboxs-dashboard">
                                    <div class="box-checkboxs xmt0">
                                        <input id="para_investidor" name="para_investidor" value="1" type="checkbox" <?= !empty($q->para_investidor) ? 'checked' : ''; ?> />
                                        <label class="fa" for="para_investidor"><span>Para investidor</span></label>
                                    </div>
                                </div>
                            </div>

                            <div class="column is-9 pt0">
                                <div class="notification is-light is-warning fs-12 mb0">
                                    <i class="fa fa-exclamation-triangle" aria-hidden="true"></i> <strong>Atenção:</strong>
                                    Ative esta opção para empreendimentos que oferecem condições especiais de pagamento à vista, como descontos ou vantagens exclusivas.
                                    <strong>Exemplo: 20% a 30% de desconto</strong> para pagamento integral.
                                </div>
                            </div>
                        </div>                        

                    </div>
                </div>


	            


                <!-- CARACTERÍSTICAS -->
                <div class="dashboard-card mb30">
                    <div class="card-body">

                        <h3 class="subtitle">Características</h3>

                        <p>Estes itens ajudam a destacar seu anúncio.</p>

                        <div class="columns is-multiline mt20">

                            <div class="column is-3">
                                <p class="fs-14">O Apartamento</p>

                                <div class="box-checkboxs-dashboard mt20">
                                    <div class="box-checkboxs">
                                        <?= getImovelItensCaracteristicasDashboard($q->caracteristicas_imovel ?? null, 'caracteristicas_imovel', 1, false); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="column is-3">
                                <p class="fs-14">O Empreendimento</p>

                                <div class="box-checkboxs-dashboard mt20">
                                    <div class="box-checkboxs">
                                        <?= getImovelItensCaracteristicasDashboard($q->caracteristicas_imovel ?? null, 'caracteristicas_imovel', 2, false); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="column is-3">
                                <p class="fs-14">Lazer</p>

                                <div class="box-checkboxs-dashboard mt20">
                                    <div class="box-checkboxs">
                                        <?= getImovelItensCaracteristicasDashboard($q->caracteristicas_imovel ?? null, 'caracteristicas_imovel', 3, false); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="column is-3">
                                <p class="fs-14">Segurança</p>

                                <div class="box-checkboxs-dashboard mt20">
                                    <div class="box-checkboxs">
                                        <?= getImovelItensCaracteristicasDashboard($q->caracteristicas_imovel ?? null, 'caracteristicas_imovel', 4, false); ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

            </div>

            <!-- ============================================================ -->
            <!-- /TAB: GERAL -->
            <!-- ============================================================ -->






            





            <!-- ============================================================ -->
            <!-- TAB: PLANTAS -->
            <!-- ============================================================ -->

            <div id="tab-plantas" class="dashboard-tab-content<?= $initialTab === 'tab-plantas' ? ' is-active' : ''; ?> waypoint animation_bottom">

                <?php if (!$isEditing) : ?>
                <div class="dashboard-card mb30">
                    <div class="card-body has-text-centered pt30 pb30 pl20 pr20">
                        <i class="fa fa-object-group fa-2x color-d-gray" style="opacity:.4"></i>
                        <p class="fs-16 color-d-gray mt15">Salve o empreendimento primeiro para cadastrar as plantas.</p>
                    </div>
                </div>
                <?php else : ?>


                <div class="notification is-danger is-small fs-14 mb30 mb20-mobile has-text-centered">
                    <strong>Atenção:</strong> Cada planta cadastrada é um anúncio vinculado ao empreendimento.
                    <?php if ($totalPlantas === 0) : ?>
                        <br>É necessário ter pelo menos uma planta cadastrada para que ela seja exibida no site.
                    <?php endif; ?>
                </div>

                <div class="dashboard-card mb30 mb20-mobile">
                    <div class="card-body">

                        <div class="columns is-mobile is-vcentered">
                            <div class="column is-8-tablet is-6-mobile">
                                <p class="fs-14">Cadastre aqui todas as plantas deste empreendimento.</p>
                            </div>
                            <div class="column is-4-tablet is-6-mobile has-text-right">
                                <?php
                                $urlAdicionarPlanta = route('dashboard-meus-anuncios-cadastro', ['action' => 'adicionar'])
                                    . '?id_emp=' . (int) $empreendimentoId
                                    . (!$isCorretor ? '&id_construtora=' . (int) ($idConstrutora ?? 0) : '');
                                renderBtn([
                                    'href'  => $urlAdicionarPlanta,
                                    'text'  => 'Adicionar Planta',
                                    'class' => 'is-primary mt0 mb0',
                                    'icon'  => 'plus',
                                ]);
                                ?>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="dashboard-card mb90">
                    <div class="card-body">

                        <h4 class="color-primary has-text-weight-bold">Plantas / Anúncios</h4>

                        <?php if (!empty($qPlantas)) : ?>
                        <div class="table-container">
                            <table class="table is-fullwidth is-striped is-hoverable dashboard-table fs-14">
                                <thead>
                                    <tr>
                                        <th class="is-hidden-mobile">Ref</th>
                                        <th width="<?=$MOBILE ? '75%' : '35%'?>" class="pl0-mobile">Título</th>
                                        <th width="20%" class="is-hidden-mobile">Tipo de Planta</th>
                                        <th class="is-hidden-mobile">Valor</th>
                                        <th class="is-hidden-mobile">Status</th>
                                        <th width="<?=$MOBILE ? '25%' : '9%'?>" class="has-text-right pr0-mobile">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($qPlantas as $planta) : ?>
                                        <?php
                                        $plantaImagem = '';
                                        if (!empty($planta->imagem_capa_arquivo)) {
                                            $plantaImagem = HTTP_UPLOADS_IMOVEIS . 'tb-' . $planta->imagem_capa_arquivo;
                                        } elseif (!empty($planta->planta_imagem)) {
                                            $plantaImagem = HTTP_UPLOADS_IMOVEIS . 'tb-' . $planta->planta_imagem;
                                        }

                                        $statusValue = (int) ($planta->status ?? 0);
                                        if ($statusValue === 1) {
                                            $statusLabel = 'Ativo';
                                            $statusClass = 'is-success';
                                        } elseif ($statusValue === 2) {
                                            $statusLabel = 'Aguardando aprovação';
                                            $statusClass = 'is-warning';
                                        } else {
                                            $statusLabel = 'Inativo';
                                            $statusClass = 'is-danger';
                                        }

                                        $urlEditarPlanta = route('dashboard-meus-anuncios-cadastro', ['action' => 'editar', 'id_anuncio' => $planta->id]);
                                        if (!$isCorretor) {
                                            $urlEditarPlanta .= '?id_construtora=' . (int) ($idConstrutora ?? 0);
                                        }

                                        if( $MOBILE ) {
                                            $sizeThumbnail = 'style="width:100px;height:75px;"';
                                        } else {
                                            $sizeThumbnail = 'style="width:65px;height:48px;"';
                                        }
                                        ?>
                                        <tr>
                                            <td class="is-hidden-mobile">#<?= (int) $planta->id; ?></td>
                                            
                                            <td class="pl0-mobile pr0-mobile">

                                                <div class="columns is-mobile is-multiline is-vcentered is-variable is-2">
                                                    <div class="column is-3-tablet is-5-mobile pb0">
                                                        <?php if ($plantaImagem) : ?>
                                                            <img src="<?= e($plantaImagem); ?>" alt="<?= e($planta->titulo); ?>" class="radius-md" <?= $sizeThumbnail; ?>;object-fit:cover;">
                                                        <?php else : ?>
                                                            <i class="fa fa-picture-o fs-22 color-light"></i>
                                                        <?php endif; ?>
                                                    </div>

                                                    <div class="column is-7-mobile is-hidden-tablet mt10">
                                                        Ref.: #<?= (int) $planta->id; ?>

                                                        <div class="mt5 mb10"><?= !empty($planta->preco) ? 'R$ ' . moeda($planta->preco) : '-'; ?></div>

                                                        <span class="tag <?= e($statusClass); ?>"><?= e($statusLabel); ?></span>
                                                    </div>


                                                    <div class="column is-12-mobile pb0 pb15-mobile pt5-mobile">
                                                        <div><?= e($planta->titulo ?: '-'); ?></div>
                                                    </div>
                                                </div>

                                                

                                                <?php if (!empty($planta->campos_alterados)) : ?>
                                                    <div class="mt5">
                                                        <span class="tag is-warning is-light">Aguardando aprovação das alterações</span>
                                                    </div>
                                                <?php endif; ?>
                                            </td>

                                            <td class="is-hidden-mobile"><?= e($planta->planta_tipo ?: '-'); ?></td>

                                            <td class="is-hidden-mobile"><?= !empty($planta->preco) ? 'R$ ' . moeda($planta->preco) : '-'; ?></td>

                                            <td class="is-hidden-mobile"><span class="tag <?= e($statusClass); ?>"><?= e($statusLabel); ?></span></td>

                                            <td class="has-text-right pr5-mobile">
                                                <a href="<?= e($urlEditarPlanta); ?>" class="is-inline-block mt5 mr10" title="Editar Planta">
                                                    <svg width="21px" height="21px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <path d="M14 6L8 12V16H12L18 10M14 6L17 3L21 7L18 10M14 6L18 10M10 4L4 4L4 20L20 20V14" stroke="#2f9e44" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </a>

                                                <a href="#" class="js-delete-planta color-primary"
                                                   data-planta-id="<?= (int) $planta->id; ?>"
                                                   data-empreendimento-id="<?= (int) $empreendimentoId; ?>"
                                                   data-csrf-token="<?= e($csrfEmpreendimento); ?>" title="Excluir Planta">
                                                    <svg width="22px" height="22px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <path d="M10 10V16M14 10V16M18 6V18C18 19.1046 17.1046 20 16 20H8C6.89543 20 6 19.1046 6 18V6M4 6H20M15 6V5C15 3.89543 14.1046 3 13 3H11C9.89543 3 9 3.89543 9 5V6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php else : ?>
                        
                        <div class="dashboard-card dashboard-card--empty has-text-centered" style="padding: 40px 20px;">
                            <i class="fa fa-3x fa fa-object-group fs-40 color-d-gray" style="opacity:.35"></i>
                            <p class="fs-16 color-d-gray mt20 mb20">Nenhuma planta cadastrada.</p>
                            <?php
                            renderBtn([
                                'href'  => $urlAdicionarPlanta,
                                'text'  => 'Clique aqui para adicionar a Planta',
                                'class' => 'is-primary mt0 mb0',
                                'icon'  => 'plus',
                            ]);
                            ?>
                        </div>
                        <?php endif; ?>

                    </div>
                </div>

                <?php endif; ?>

            </div>

            <!-- ============================================================ -->
            <!-- /TAB: PLANTAS -->
            <!-- ============================================================ -->
















            <!-- ============================================================ -->
            <!-- TAB: MÍDIA -->
            <!-- ============================================================ -->

            <div id="tab-midia" class="dashboard-tab-content<?= $initialTab === 'tab-midia' ? ' is-active' : ''; ?> waypoint animation_bottom">

                <?php if (!$isEditing) : ?>
                <div class="dashboard-card mb30">
                    <div class="card-body has-text-centered" style="padding: 60px 20px;">
                        <i class="fa fa-picture-o fs-40 color-d-gray" style="opacity:.4"></i>
                        <p class="fs-16 color-d-gray mt20">Salve o empreendimento primeiro para adicionar imagens.</p>
                    </div>
                </div>
                <?php else : ?>


                <!-- BARRA DE PROGRESSO UPLOAD -->
                <div id="upload-progress" class="upload-progress">
                    <div class="upload-progress__header">
                        <span class="upload-progress__label fs-12"><i class="fa fa-refresh fa-spin mr5"></i> Enviando...</span>
                        <span id="upload-progress-percent" class="upload-progress__percent fs-12">0%</span>
                    </div>
                    <div class="upload-progress__track">
                        <div id="upload-progress-bar" class="upload-progress__bar"></div>
                    </div>
                </div>


                <div class="dashboard-card mb30">
                    <div class="card-body">

                        <div class="gallery-header">
                            <div>
                                <h3 class="subtitle">Imagens do Empreendimento</h3>

                                <p class="fs-14 color-d-gray">A primeira imagem será a capa. Arraste para reordenar.</p>
                            </div>

                            <div class="gallery-header__right">
                                <span class="gallery-counter fs-14"><span id="gallery-count">0</span> / <span id="gallery-max">30</span></span>
                                
                                <?php
                                renderBtn([
                                    'elm'   => 'div',
                                    'text'  => 'Adicionar Imagens',
                                    'class' => 'is-primary mt0 mb0',
                                    'icon'  => 'plus',
                                    'attrs' => ['data-file-input' => 'input-imagens', 'role' => 'button', 'tabindex' => '0'],
                                ]);
                                ?>


                                <input type="file" id="input-imagens" name="imagens[]" multiple accept="image/*" class="gallery-input-hidden" />
                            </div>
                        </div>

                        <div id="gallery-preview" class="gallery-grid">
                            <!-- items inseridos via JS -->
                        </div>

                        <div id="gallery-empty" class="gallery-empty bg-ll-gray radius-md">
                            <i class="fa fa-picture-o"></i>
                            <p class="fs-14">Nenhuma imagem adicionada</p>
                        </div>

                    </div>
                </div>




                




                <div class="dashboard-card mb30">
                    <div class="card-body">

                        <h3 class="subtitle">Vídeos</h3>

                        <div class="columns is-multiline is-vcentered mb20">
                            <div class="column is-8">
                                <div class="form-group mb0">
                                    <label for="input-video-url" class="label">URL do Vídeo (YouTube ou Vimeo)</label>
                                    <input type="text" id="input-video-url" class="input bg-ll-gray" placeholder="https://www.youtube.com/watch?v=..." />
                                </div>
                            </div>
                            <div class="column is-4" style="padding-top: 26px;">
                                <!-- <button type="button" id="btn-add-video" class="button is-primary mt0 mb0">
                                    <i class="fa fa-plus mr5"></i> Adicionar Vídeo
                                </button> -->

                                <?php
                                renderBtn([
                                    'elm'   => 'button',
                                    'text'  => 'Adicionar Vídeo',
                                    'class' => 'is-primary mt15 mb0',
                                    'icon'  => 'plus',
                                    'id'    => 'btn-add-video',
                                    'attrs' => ['type' => 'button'],
                                ]);
                                ?>

                                <span id="video-loading" class="ml10 fs-14 color-primary" style="display:none;"><i class="fa fa-refresh fa-spin"></i> Processando...</span>
                            </div>
                        </div>

                        <div id="videos-list" class="videos-grid mt20">
                            <!-- cards de vídeo inseridos via JS -->
                        </div>
                    </div>
                </div>

                <?php if ($showAdvanceToPlantas) : ?>
                <div class="mb30">
                    <?php
                    renderBtn([
                        'elm'   => 'button',
                        'text'  => 'Avançar para as plantas',
                        'class' => 'is-primary button is-big w100 mt0 js-go-tab-plantas',
                        'icon'  => 'angle-right',
                        'icon-pos' => 'is-right',
                        'attrs' => [
                            'type' => 'button',
                            'data-tab' => 'tab-plantas',
                        ],
                    ]);
                    ?>
                </div>
                <?php endif; ?>

                <?php endif; /* !$isEditing wrapper */ ?>

            </div>

            <!-- ============================================================ -->
            <!-- /TAB: MÍDIA -->
            <!-- ============================================================ -->












            


            
            <!-- BOTÃO SALVAR -->

            <div class="mb50">
                <input type="hidden" name="csrf_token" value="<?= e($csrfEmpreendimento); ?>" />
                <input type="hidden" name="action" value="<?= e($action ?? 'adicionar'); ?>" />
                <input type="hidden" name="id" value="<?= e($q->id ?? ''); ?>" />
                <?php if (!$isCorretor || $isEditing) : ?>
                    <input type="hidden" name="id_construtora" value="<?= e($idConstrutora ?? ''); ?>" />
                <?php endif; ?>
                
                <?php
                renderBtn([
                    'elm'   => 'button',
                    'text'  => $btnText,
                    'class' => 'is-primary button is-big w100 mt0' . (($isEditing && $initialTab === 'tab-plantas') ? ' is-hidden' : ''),
                    'icon'  => 'check',
                    'attrs' => [
                        'id' => 'btn-update-empreendimento',
                        'type' => 'submit',
                    ],
                ]);
                ?>

                <?php if ($isEditing) : ?>
                <div class="mt20">
                    <?php
                    renderBtn([
                        'elm'   => 'button',
                        'text'  => 'Excluir Empreendimento',
                        'class' => 'button is-danger is-outlined mt0 js-delete-empreendimento is-hidden',
                        'icon'  => 'trash-o',
                        'attrs' => [
                            'type' => 'button',
                            'data-empreendimento-id' => (int) ($q->id ?? 0),
                            'data-csrf-token' => $csrfEmpreendimento,
                        ],
                    ]);
                    ?>
                </div>
                <?php endif; ?>
            </div>

        </form>

    </main>

</div>

<?php
$existingGalleryImages = [];
if ($isEditing && !empty($qEmpreendimentoGaleria)) {
    foreach ((array) $qEmpreendimentoGaleria as $img) {
        $existingGalleryImages[] = [
            'id'      => (int) ($img->id ?? 0),
            'arquivo' => $img->arquivo ?? '',
            'dataUrl' => HTTP_UPLOADS_IMOVEIS . 'tb-' . ($img->arquivo ?? ''),
            'legenda' => $img->legenda ?? '',
        ];
    }
}

$existingVideos = [];
if ($isEditing && !empty($qEmpreendimentoVideos)) {
    foreach ((array) $qEmpreendimentoVideos as $vid) {
        $existingVideos[] = [
            'id'    => (int) ($vid->id ?? 0),
            'video' => $vid->video ?? '',
        ];
    }
}
?>
<script>
    const GOOGLE_MAPS_API_KEY = '<?= e($googleMapsApiKey); ?>';
    const EXISTING_GALLERY_IMAGES = <?= json_encode($existingGalleryImages, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    const EXISTING_VIDEOS   = <?= json_encode($existingVideos, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    const EMPREENDIMENTO_ID = <?= (int) ($q->id ?? 0); ?>;
    const CSRF_TOKEN        = '<?= e($csrfEmpreendimento); ?>';
    const IS_EDITING        = <?= $isEditing ? 'true' : 'false'; ?>;
    const TOTAL_MIDIA       = <?= (int) $totalMidia; ?>;
    const TOTAL_PLANTAS     = <?= (int) $totalPlantas; ?>;
    const CONSTRUTORA_NOME  = '<?= e($nomeConstrutora ?? ''); ?>';
    const CONSTRUTORA_ID    = <?= (int) ($idConstrutora ?? 0); ?>;
</script>

<?php get_footer(); ?>