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
    'page-meus-anuncios.js',
]);

global $aReajusteValorImovel;


$_SEO['title'] = $_SEO['page-title'] . ' - ' .TITLE_SHORT;

$initialTotalAnuncios = count($qAnuncios ?? []);

$anunciosSummary = $anunciosSummary ?? [
    'total'     => $initialTotalAnuncios,
    'ativos'    => 0,
    'desativos' => 0,
    'pendentes' => 0,
    'destaque'  => 0,
];

$temEmpreendimentos = !empty($temEmpreendimentos);
$emptyMessage = $temEmpreendimentos
    ? 'Você ainda não possui anúncios cadastrados.'
    : 'Antes de criar um anúncio, você precisa cadastrar pelo menos um empreendimento.';
$showCreateButton = $temEmpreendimentos && ((int) ($anunciosSummary['total'] ?? 0) <= 0);
$empreendimentoCadastroUrl = route('dashboard-meus-empreendimentos-cadastro', ['action' => 'adicionar']);

get_header();
?>

<div class="page-dashboard page-dashboard-contatados" data-csrf-token="<?= e($csrfAnuncio); ?>">

    <?php include INCLUDES . 'dashboard-sidebar.php'; ?>

    <main class="dashboard-main">

        <div class="columns is-multiline is-mobile mb0">
            <div class="column is-6-tablet is-12-mobile">
                <div class="dashboard-page-header">
                    <h1>Minhas Plantas</h1>
                    <p>Lista de plantas que você cadastrou.</p>
                </div>
            </div>

            <div class="column is-6-tablet is-12-mobile has-text-right">

                <div class="columns is-multiline is-mobile is-vcentered is-justify-content-flex-end">
                    <div class="column is-narrow-tablet is-6-mobile has-text-left-mobile">
                        <p class="fs-14">
                            <span id="anuncios-total-count" class="color-primary fs-14"><?= $initialTotalAnuncios ?></span> planta<?= $initialTotalAnuncios !== 1 ? 's' : ''; ?> cadastrada<?= $initialTotalAnuncios !== 1 ? 's' : ''; ?>
                        </p>
                    </div>

                    <div class="column is-narrow-tablet is-6-mobile pl0-mobile">
                        <?php if ($temEmpreendimentos) : ?>
                            <?php
                            renderBtn([
                                'href'  => route('dashboard-meus-anuncios-cadastro', ['action' => 'adicionar']),
                                'text'  => 'Criar nova planta',
                                'class' => 'is-primary mt0 mb0',
                                'icon'  => 'plus',
                            ]);
                            ?>
                        <?php else : ?>
                            <?php
                            renderBtn([
                                'href'  => $empreendimentoCadastroUrl,
                                'text'  => 'Novo empreendimento',
                                'class' => 'is-primary mt0 mb0',
                                'icon'  => 'building-o',
                            ]);
                            ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>


        <div class="wrap pl0 pr0">

            <div class="dashboard-card mb30">
                <div class="card-body">

                    <?php if (!$temEmpreendimentos) : ?>
                    <div class="notification is-warning is-light mb20 fs-14">
                        <strong>Atenção:</strong> você só pode cadastrar anúncios depois de cadastrar pelo menos um empreendimento.
                    </div>
                    <?php endif; ?>

                    <div class="columns is-multiline is-vcentered mb10">
                        <div class="column is-12">
                            <div class="buttons mb0">
                                
                                <button type="button" class="button is-primary is-active mt0 mb5 mr10 mr5-mobile js-anuncios-quick-link" data-quick-filter="ativos">
                                    Ativos (<span data-summary-key="ativos"><?= (int) ($anunciosSummary['ativos'] ?? 0); ?></span>)
                                </button>

                                <button type="button" class="button is-outlined mt0 mb5 mr10 mr5-mobile js-anuncios-quick-link" data-quick-filter="pendentes">
                                    Pendentes (<span data-summary-key="pendentes"><?= (int) ($anunciosSummary['pendentes'] ?? 0); ?></span>)
                                </button>

                                <button type="button" class="button is-outlined mt0 mb5 mr10 mr5-mobile js-anuncios-quick-link" data-quick-filter="desativos">
                                    Desativos (<span data-summary-key="desativos"><?= (int) ($anunciosSummary['desativos'] ?? 0); ?></span>)
                                </button>

                                <button type="button" class="button is-outlined mt0 mb5 mr5-mobile js-anuncios-quick-link" data-quick-filter="destaque">
                                    Plantas com destaque (<span data-summary-key="destaque"><?= (int) ($anunciosSummary['destaque'] ?? 0); ?></span>)
                                </button>

                            </div>
                        </div>
                    </div>

                    <form id="form-anuncios-filtros" novalidate>
                        
                        <div class="columns is-multiline is-vcentered mb0">
                            <div class="column is-5 pb0">
                                <div class="form-group mb0">
                                    <label for="anuncios-search" class="label">Buscar anúncios</label>
                                    <div class="field has-addons mb0">
                                        <div class="control is-expanded">
                                            <input
                                                type="text"
                                                id="anuncios-search"
                                                name="search"
                                                class="input"
                                                placeholder="Buscar por referência, cidade ou bairro"
                                                autocomplete="off"
                                            >
                                        </div>
                                        <div class="control">
                                            <button type="submit" class="button is-primary js-anuncios-search-btn" aria-label="Buscar anúncios">
                                                <span class="icon"><i class="fa fa-search"></i></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="column is-4 is-hidden-mobile"> </div>

                            <div class="column is-3 pb0">
                                <div class="form-group mb0">
                                    <label for="anuncios-sort" class="label">Ordenar por</label>
                                    <div class="select is-fullwidth">
                                        <select id="anuncios-sort" name="sort" class="input">
                                            <option value="default">Padrão</option>
                                            <option value="views_desc">Mais Exibições</option>
                                            <option value="views_asc">Menos Exibições</option>
                                            <option value="clicks_desc">Mais Cliques</option>
                                            <option value="clicks_asc">Menos Cliques</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                </div>
            </div>

            <div id="anuncios-list-container" data-empty-total="<?= (int) ($anunciosSummary['total'] ?? 0); ?>">
                <?php include VIEWS . 'dashboard/includes/meus-anuncios-list.php'; ?>
            </div>

        </div>
    </main>
</div>









<div class="modal-editar-preco-anuncio" id="modal-editar-preco-anuncio" aria-hidden="true">
    <div class="modal-editar-preco-anuncio__overlay js-close-editar-preco-anuncio"></div>

    <div class="modal-editar-preco-anuncio__dialog" role="dialog" aria-modal="true" aria-labelledby="modal-editar-preco-title">

        <div class="modal-editar-preco-anuncio__close js-close-editar-preco-anuncio is-clickable" aria-label="Fechar modal">
            <i class="fa fa-2x fa-times"></i>
        </div>

        <div class="modal-editar-preco-anuncio__content">
            <div class="modal-editar-preco-anuncio__header">
                <span class="modal-editar-preco-anuncio__eyebrow">Edição rápida</span>
                <h3 id="modal-editar-preco-title" class="modal-editar-preco-anuncio__title"></h3>
            </div>

            <div class="modal-editar-preco-anuncio__summary mb20">
                <div class="modal-editar-preco-anuncio__image">
                    <img src="" alt="" hidden data-modal-anuncio-imagem>
                    <div class="modal-editar-preco-anuncio__image-placeholder" data-modal-anuncio-imagem-placeholder>
                        <i class="fa fa-picture-o"></i>
                    </div>
                </div>

                <div class="modal-editar-preco-anuncio__meta bg-ll-gray">
                    <p><span>Ref.</span> <strong data-modal-anuncio-ref class="color-primary"></strong></p>
                    <p><span>Tipo de planta</span> <strong data-modal-anuncio-planta class="color-primary"></strong></p>
                    <p><span>Preço atual</span> <strong data-modal-anuncio-preco-atual class="color-primary"></strong></p>
                </div>

                <div class="modal-editar-preco-anuncio__reajuste bg-ll-gray">
                    <label for="modal-anuncio-reajuste" class="label fs-13 mb5">Índice</label>
                    <div class="select is-fullwidth">
                        <select id="modal-anuncio-reajuste" name="reajuste_mensal" class="input bg-white">
                            <option value="">Nenhum (sem reajuste)</option>
                            <?php foreach ($aReajusteValorImovel as $indiceKey => $indiceLabel) : ?>
                                <option value="<?= e($indiceKey); ?>"><?= e($indiceLabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <p class="help fs-12">Índice utilizado para correção automática do valor.</p>
                </div>
            </div>

            <form class="modal-editar-preco-anuncio__form js-form-editar-preco-anuncio" novalidate>
                <input type="hidden" name="id_anuncio" value="">
                <input type="hidden" name="csrf_token" value="<?= e($csrfAnuncio); ?>">

                <div class="form-group mb15">
                    <label for="modal-anuncio-preco" class="label">Novo preço</label>
                    <div class="control">
                        <input type="text" id="modal-anuncio-preco" name="preco" class="input" placeholder="R$ 0,00" autocomplete="off" inputmode="decimal" data-modal-anuncio-preco>
                    </div>
                    <p class="help">A alteração atualiza apenas o valor da planta.</p>
                </div>

                <div class="buttons is-right mb0 modal-editar-preco-anuncio__actions">
                    <?php
                    renderBtn([
                        'elm'   => 'button',
                        'text'  => 'Salvar preço',
                        'class' => 'is-primary mt0 mb0 ml0 mr0 js-salvar-preco-anuncio',
                        'icon'  => 'check',
                        'attrs' => [
                            'type' => 'submit',
                        ],
                    ]);

                    renderBtn([
                        'elm'   => 'button',
                        'text'  => 'Cancelar',
                        'class' => 'mt0 mb0 ml0 mr0 js-close-editar-preco-anuncio',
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

<?php get_footer(); ?>