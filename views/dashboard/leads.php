<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

global $_SEO;

$qLeads = isset($qLeads) && is_array($qLeads) ? $qLeads : [];
$totalLeads         = (int) ($totalLeads ?? count($qLeads ?? []));
$leadsUltimos7      = (int) ($leadsUltimos7 ?? 0);
$leadsComMensagem   = (int) ($leadsComMensagem ?? 0);
$qConstrutora       = isset($qConstrutora) && is_object($qConstrutora) ? $qConstrutora : (object) [];
$leadFilters = array_merge([
    'referencia' => '',
    'finalidade' => '',
    'data_de' => '',
    'data_ate' => '',
], isset($leadFilters) && is_array($leadFilters) ? $leadFilters : []);

$leadFinalidadeOptions = isset($leadFinalidadeOptions) && is_array($leadFinalidadeOptions) ? $leadFinalidadeOptions : [
    'mensagem' => 'Mensagem',
    'duvida' => 'Dúvida',
    'financiamento' => 'Financiamento',
    'whatsapp' => 'WhatsApp',
    'pagina-construtora' => 'Página da Construtora',
];

$leadFiltersActive = (bool) ($leadFiltersActive ?? false);
$leadFiltersUrl = route('dashboard-leads');

add_style([
    'css/dashboard.min.css',
    'css/jquery-ui.min.css',
]);

add_javascript([
    'jquery-ui.min.js',
    'page-cliente-leads.js',
]);

$_SEO['title'] = $_SEO['page-title'] . ' - ' . TITLE_SHORT;

get_header();
?>

<div class="page-dashboard page-dashboard-leads">

    <?php include INCLUDES . 'dashboard-sidebar.php'; ?>

    <main class="dashboard-main">

        <div class="dashboard-page-header">
            <h1>Leads</h1>
            <p>Acompanhe os contatos recebidos pelos seus anúncios e pela página da construtora.</p>
        </div>

        <?php if (empty($qConstrutora->id)) : ?>
            <div class="dashboard-card">
                <div class="notification is-light is-warning mb0">
                    Não foi possível localizar a construtora vinculada à sua conta.
                </div>
            </div>
        <?php else : ?>

            <div class="dashboard-stats mb30">
                <div class="stat-card">
                    <div class="stat-icon is-contacts"><i class="fa fa-envelope-open-o"></i></div>
                    <div class="stat-info">
                        <strong><?= e((string) $totalLeads); ?></strong>
                        <span>Leads recebidos</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon is-alerts"><i class="fa fa-calendar-check-o"></i></div>
                    <div class="stat-info">
                        <strong><?= e((string) $leadsUltimos7); ?></strong>
                        <span>Últimos 7 dias</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon is-profile"><i class="fa fa-commenting-o"></i></div>
                    <div class="stat-info">
                        <strong><?= e((string) $leadsComMensagem); ?></strong>
                        <span>Com mensagem</span>
                    </div>
                </div>
            </div>

            <div class="dashboard-card dashboard-leads-filters mb30">
                <div class="card-body">
                    <form method="get" action="<?= e($leadFiltersUrl); ?>" class="dashboard-leads-filters__form" novalidate>
                        <div class="columns is-multiline dashboard-leads-filters__row mb0">
                            <div class="column is-3 pb0">
                                <div class="form-group mb0">
                                    <label for="lead-filter-referencia" class="label">Referência</label>
                                    <input
                                        type="text"
                                        id="lead-filter-referencia"
                                        name="referencia"
                                        class="input"
                                        value="<?= e($leadFilters['referencia']); ?>"
                                        placeholder="Buscar por referência do anúncio"
                                        autocomplete="off"
                                    >
                                </div>
                            </div>

                            <div class="column is-3 pb0">
                                <div class="form-group mb0 dashboard-leads-filters__finalidade">
                                    <label for="lead-filter-finalidade" class="label">Finalidade</label>
                                    <div class="select is-fullwidth dashboard-leads-filters__finalidade-select">
                                        <select id="lead-filter-finalidade" name="finalidade" class="input bg-ll-gray">
                                            <option value="" <?= $leadFilters['finalidade'] === '' ? 'selected' : ''; ?>>Todas</option>

                                            <?php foreach ($leadFinalidadeOptions as $optionValue => $optionLabel) : ?>
                                                <option value="<?= e($optionValue); ?>" <?= $leadFilters['finalidade'] === $optionValue ? 'selected' : ''; ?>>
                                                    <?= e($optionLabel); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="column is-2 pb0">
                                <div class="form-group mb0">
                                    <label for="lead-filter-date-de" class="label">De</label>
                                    <input
                                        type="text"
                                        id="lead-filter-date-de"
                                        name="data_de"
                                        class="input js-datepicker"
                                        value="<?= e($leadFilters['data_de']); ?>"
                                        placeholder="dd/mm/aaaa"
                                        autocomplete="off"
                                        maxlength="10"
                                    >
                                </div>
                            </div>

                            <div class="column is-2 pb0">
                                <div class="form-group mb0">
                                    <label for="lead-filter-date-ate" class="label">Até</label>
                                    <input
                                        type="text"
                                        id="lead-filter-date-ate"
                                        name="data_ate"
                                        class="input js-datepicker"
                                        value="<?= e($leadFilters['data_ate']); ?>"
                                        placeholder="dd/mm/aaaa"
                                        autocomplete="off"
                                        maxlength="10"
                                    >
                                </div>
                            </div>

                            <div class="column is-2 pb0 dashboard-leads-filters__action-column">
                                <div class="form-group mb0 dashboard-leads-filters__actions">
                                    <label class="label is-hidden-touch">&nbsp;</label>
                                    <?php
                                    renderBtn([
                                        'elm'   => 'button',
                                        'type'  => 'submit',
                                        'text'  => 'Filtrar',
                                        'class' => 'is-primary mt0 mb0 w100 dashboard-leads-filters__submit',
                                        'icon'  => 'search',
                                        'attrs' => [
                                            'aria-label' => 'Filtrar leads',
                                        ],
                                    ]);
                                    ?>
                                </div>
                            </div>
                        </div>

                        <?php if ($leadFiltersActive) : ?>
                            <div class="dashboard-leads-filters__footer">
                                <p class="dashboard-leads-filters__feedback">
                                    Exibindo <?= e((string) $totalLeads); ?> lead<?= $totalLeads === 1 ? '' : 's'; ?> com os filtros aplicados.
                                </p>

                                <a href="<?= e($leadFiltersUrl); ?>" class="dashboard-leads-filters__clear">Limpar filtros</a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <?php if (!empty($qLeads)) : ?>
                <div class="dashboard-leads-list">
                    <?php foreach ($qLeads as $lead) : ?>
                        <?php
                        $origem = trim((string) ($lead->origem ?? ''));
                        $origemLabel = \App\Models\ConstrutoraLead::getOrigemLabel($origem);
                        $origemTone = \App\Models\ConstrutoraLead::getOrigemTone($origem);
                        $origemIcon = \App\Models\ConstrutoraLead::getOrigemIcon($origem);

                        $leadNome = trim((string) ($lead->nome ?? ''));
                        $leadNome = $leadNome !== '' ? $leadNome : 'Interessado';

                        $leadTelefone = trim((string) ($lead->telefone ?? ''));
                        $leadEmail = trim((string) ($lead->email ?? ''));
                        $leadMensagem = trim((string) ($lead->mensagem ?? ''));
                        $leadAnuncio = trim((string) ($lead->anuncio_titulo ?? ''));
                        $leadEmpreendimento = trim((string) ($lead->empreendimento_titulo ?? ''));
                        $leadReferencia = trim((string) ($lead->anuncio_referencia ?? ''));
                        $leadPrecoLabel = !empty($lead->anuncio_preco) ? 'R$ ' . moeda($lead->anuncio_preco) : '';
                        $leadData = !empty($lead->criado) ? data($lead->criado) : '-';
                        $leadPageUrl = trim((string) ($lead->page_url ?? ''));

                        $cidadeNome = '';
                        if (!empty($lead->anuncio_cidade)) {
                            $cidadeNome = is_numeric($lead->anuncio_cidade)
                                ? get_cidade_nome((int) $lead->anuncio_cidade)
                                : (string) $lead->anuncio_cidade;
                        }

                        $uf = strtoupper(trim((string) ($lead->anuncio_estado ?? '')));
                        $localizacao = trim(implode(' / ', array_filter([$cidadeNome, $uf])));

                        $urlImovel = '';
                        if (!empty($lead->id_imovel) && !empty($lead->anuncio_permalink)) {
                            $urlImovel = route('imovel', [
                                'permalink' => $lead->anuncio_permalink,
                                'id_imovel' => $lead->id_imovel,
                            ]);
                        }
                        $leadLink = $urlImovel !== '' ? $urlImovel : $leadPageUrl;
                        $leadLinkLabel = $urlImovel !== '' ? 'Ver anúncio' : 'Ver página';

                        $leadResumoOrigem = $origemLabel;
                        if (mb_strtolower($leadResumoOrigem, 'UTF-8') !== 'whatsapp') {
                            $leadResumoOrigem = mb_strtolower($leadResumoOrigem, 'UTF-8');
                        }

                        $leadResumo = $leadNome . ' enviou um lead de ' . $leadResumoOrigem;
                        ?>

                        <details class="lead-card">
                            <summary class="lead-card__summary">
                                <span class="lead-card__icon <?= e($origemTone); ?>"><i class="fa fa-<?= e($origemIcon); ?>"></i></span>

                                <span class="lead-card__content">
                                    <span class="lead-card__meta">
                                        <span class="lead-card__badge <?= e($origemTone); ?>"><?= e($origemLabel); ?></span>
                                        <time><?= e($leadData); ?></time>
                                        <span class="lead-card__summary-text"><?= e($leadResumo); ?></span>
                                    </span>
                                </span>

                                <span class="lead-card__actions">
                                    <?php if ($leadLink !== '') : ?>
                                        <a href="<?= e($leadLink); ?>" class="lead-card__summary-link" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation();">
                                            <i class="fa fa-external-link"></i>
                                            <span><?= e($leadLinkLabel); ?></span>
                                        </a>
                                    <?php endif; ?>

                                    <span class="lead-card__toggle" aria-hidden="true">
                                        <span class="lead-card__toggle-closed">Ver mensagem</span>
                                        <span class="lead-card__toggle-open">Fechar</span>
                                        <i class="fa fa-angle-down"></i>
                                    </span>
                                </span>
                            </summary>

                            <div class="lead-card__details">
                                <div class="lead-card__message">
                                    <span>Mensagem</span>
                                    <p><?= e($leadMensagem !== '' ? $leadMensagem : 'Lead recebido sem mensagem adicional.'); ?></p>
                                </div>

                                <div class="lead-card__info-grid">
                                    <div class="lead-card__info">
                                        <span class="lead-card__label">Contato</span>
                                        <div class="lead-card__info-content">
                                            <strong><?= e($leadNome); ?></strong>
                                            <?php if ($leadEmail !== '') : ?>
                                                <small><?= e($leadEmail); ?></small>
                                            <?php endif; ?>
                                            <?php if ($leadTelefone !== '') : ?>
                                                <small><?= e($leadTelefone); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="lead-card__info lead-card__info--anuncio">
                                        <div class="lead-card__info-top">
                                            <span class="lead-card__label">Anúncio</span>
                                            <?php if ($leadReferencia !== '') : ?>
                                                <span class="lead-card__info-reference">Ref. <?= e($leadReferencia); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="lead-card__info-content">
                                            <strong><?= e($leadAnuncio !== '' ? $leadAnuncio : '-'); ?></strong>
                                            <?php if ($leadEmpreendimento !== '') : ?>
                                                <small><?= e($leadEmpreendimento); ?></small>
                                            <?php endif; ?>
                                            <?php if ($leadPrecoLabel !== '') : ?>
                                                <small><?= e($leadPrecoLabel); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php else : ?>
                <div class="dashboard-card">
                    <div class="card-empty">
                        <i class="fa fa-envelope-open-o"></i>
                        <p><?= $leadFiltersActive ? 'Nenhum lead encontrado com os filtros informados.' : 'Nenhum lead recebido até agora.'; ?></p>
                        <?php if ($leadFiltersActive) : ?>
                            <a href="<?= e($leadFiltersUrl); ?>" class="dashboard-leads-empty__clear">Limpar filtros</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </main>

</div>

<?php get_footer(); ?>