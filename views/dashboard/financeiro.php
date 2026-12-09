<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$qConstrutora       = is_object($qConstrutora ?? null) ? $qConstrutora : (object) [];
$qContrato          = is_object($qContrato ?? null) ? $qContrato : (object) [];
$planoNome          = trim((string) ($planoNome ?? ''));
$condicaoComercial  = trim((string) ($condicaoComercial ?? ''));
$valorMensalResumo  = trim((string) ($valorMensalResumo ?? ''));
$valorMensalDetalhe = trim((string) ($valorMensalDetalhe ?? ''));
$valorPlanoBaseResumo = trim((string) ($valorPlanoBaseResumo ?? '-'));
$qtdDestaquesResumo = (int) ($qtdDestaquesResumo ?? 0);
$qtdDestaquesBonificadosResumo = (int) ($qtdDestaquesBonificadosResumo ?? 0);
$qtdDestaquesCobradosResumo = (int) ($qtdDestaquesCobradosResumo ?? 0);
$valorDestaquesResumo = trim((string) ($valorDestaquesResumo ?? 'R$ 0,00'));
$qtdEmpreendimentosAdicionaisResumo = (int) ($qtdEmpreendimentosAdicionaisResumo ?? 0);
$valorEmpreendimentosAdicionaisResumo = trim((string) ($valorEmpreendimentosAdicionaisResumo ?? 'R$ 0,00'));
$diaVencimento      = trim((string) ($diaVencimento ?? ''));
$vencimentoLabel    = trim((string) ($vencimentoLabel ?? 'Próximo vencimento'));
$dataVencimento     = trim((string) ($dataVencimento ?? ''));
$contratoDownloadUrl = trim((string) ($contratoDownloadUrl ?? ($contratoPdfUrl ?? '')));
$contratoDownloadId = trim((string) ($contratoDownloadId ?? ''));
$contratoDownloadToken = trim((string) ($contratoDownloadToken ?? ''));
$contratoPdfExiste  = !empty($contratoPdfExiste);
$qFaturasFinanceiro = is_array($qFaturasFinanceiro ?? null) ? $qFaturasFinanceiro : [];

$nomeFantasia   = trim((string) ($qConstrutora->nome_fantasia ?? ''));
$razaoSocial    = trim((string) ($qConstrutora->razao_social ?? ''));
$nomeExibicao   = $nomeFantasia !== '' ? $nomeFantasia : $razaoSocial;

add_style([
    'css/dashboard.min.css',
]);

// add_javascript([]);
add_javascript([
    'page-cliente-financeiro.js',
]);

$_SEO['title'] = $_SEO['page-title'] . ' - ' . TITLE_SHORT;

get_header();
?>

<div class="page-dashboard">

    <?php include INCLUDES . 'dashboard-sidebar.php'; ?>

    <main class="dashboard-main">

        <div class="dashboard-page-header">
            <h1>Financeiro</h1>
            <p>Consulte o contrato ativo, o valor mensal e a data de vencimento do seu plano.</p>
        </div>

        <?php if (empty($qConstrutora->id)) : ?>
            <div class="dashboard-card">
                <div class="notification is-light is-warning mb0">
                    Não foi possível localizar os dados financeiros da sua conta.
                </div>
            </div>
        <?php else : ?>

            <div class="dashboard-stats mb30">

                <div class="stat-card">
                    <div class="stat-icon is-favorites"><i class="fa fa-id-card"></i></div>
                    <div class="stat-info">
                        <strong><?= e($planoNome !== '' ? $planoNome : '-'); ?></strong>
                        <span>Plano atual</span>
                        <?php if ($condicaoComercial !== '') : ?>
                            <p class="mt0 color-primary"><?= e($condicaoComercial); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon is-contacts"><i class="fa fa-money"></i></div>
                    <div class="stat-info">
                        <strong><?= e($valorMensalResumo !== '' ? $valorMensalResumo : '-'); ?></strong>
                        <span class="is-inline-block">Valor mensal</span>

                        <?php if ($valorMensalDetalhe !== '') : ?>
                            <span class="is-inline mt0"> / <?= e($valorMensalDetalhe); ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($contratoPdfExiste && $contratoDownloadId !== '' && $contratoDownloadToken !== '') : ?>
                    <a 
                        class="stat-card stat-card-contract-download"
                        data-contract-id="<?= e($contratoDownloadId); ?>"
                        data-contract-token="<?= e($contratoDownloadToken); ?>"
                        title="Baixar contrato em PDF"
                        aria-label="Baixar contrato em PDF">
                        <div class="stat-icon is-favorites"><i class="fa fa-file-pdf-o"></i></div>
                        <div class="stat-info">
                            <strong>Contrato</strong>
                            <span>Baixar contrato em PDF</span>
                        </div>
                    </a>
                <?php else : ?>
                    <div class="stat-card">
                        <div class="stat-icon is-favorites"><i class="fa fa-file-pdf-o"></i></div>
                        <div class="stat-info">
                            <strong>Contrato</strong>
                            <span>PDF indisponível</span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>




            <div class="dashboard-card">
                <div class="card-head">
                    <h3>Informações de Cobrança e Faturas</h3>
                </div>

                <div class="card-body">
                    <div class="columns is-multiline is-variable is-5">
                        <div class="column is-narrow pb0">
                            <p><strong><i class="fa fa-calendar color-primary mr5"></i> Dia de vencimento:</strong> <?= e($diaVencimento !== '' ? $diaVencimento : '-'); ?></p>
                        </div>

                        <div class="column is-narrow pb0">
                            <p><strong><i class="fa fa-calendar color-primary mr5"></i> <?= e($vencimentoLabel !== '' ? $vencimentoLabel : 'Próximo vencimento'); ?>:</strong> <?= e($dataVencimento !== '' ? $dataVencimento : '-'); ?></p>
                        </div>
                    </div>

                    <?php if ($qtdDestaquesResumo > 0 || $qtdDestaquesBonificadosResumo > 0 || $qtdEmpreendimentosAdicionaisResumo > 0) : ?>
                        <div class="notification is-light mt20 mb0">
                            <p><strong><i class="fa fa-calculator color-primary mr5"></i> Composição do valor mensal</strong></p>

                            <p class="mt10 fs-14"><strong>Valor do plano:</strong> <?= e($valorPlanoBaseResumo); ?></p>

                            <?php if ($qtdDestaquesResumo > 0) : ?>
                                <p class="fs-14"><strong>Destaques:</strong> <?= e((string) $qtdDestaquesResumo); ?> (cobrados: <?= e((string) $qtdDestaquesCobradosResumo); ?>) - <?= e($valorDestaquesResumo); ?></p>
                            <?php endif; ?>

                            <?php if ($qtdDestaquesBonificadosResumo > 0) : ?>
                                <p class="fs-14"><strong>Destaques bonificados:</strong> <?= e((string) $qtdDestaquesBonificadosResumo); ?></p>
                            <?php endif; ?>

                            <?php if ($qtdEmpreendimentosAdicionaisResumo > 0) : ?>
                                <p class="fs-14"><strong>Empreendimentos adicionais:</strong> <?= e((string) $qtdEmpreendimentosAdicionaisResumo); ?> - <?= e($valorEmpreendimentosAdicionaisResumo); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>


                    <div class="columns is-mobile is-multiline mt40">
                        <div class="column is-10-fullhd is-12-widescreen is-12-desktop is-12-tablet">

                            <h4 class="mb20 has-text-weight-bold"><i class="fa fa-file-text-o color-primary mr5"></i> Resumo das últimas faturas</h4>

                            <?php if (!empty($qFaturasFinanceiro)) : ?>

                                <div class="table-container is-hidden-mobile fs-14">
                                    <table class="table is-fullwidth is-striped financeiro-faturas-table">
                                        <thead>
                                            <tr>
                                                <th>Vencimento</th>
                                                <th>Valor</th>
                                                <th>Status</th>
                                                <th>Descrição</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($qFaturasFinanceiro as $faturaItem) : ?>
                                                <tr>
                                                    <td><?= e((string) ($faturaItem['vencimento'] ?? '-')); ?></td>

                                                    <td><strong><?= e((string) ($faturaItem['valor'] ?? '-')); ?></strong></td>

                                                    <td>
                                                        <span class="tag <?= e((string) ($faturaItem['statusClass'] ?? 'is-light')); ?>">
                                                            <?= e((string) ($faturaItem['status'] ?? '-')); ?>
                                                        </span>
                                                    </td>

                                                    <td><small class="is-block" style="line-height: 1.5;"><?= $faturaItem['descricao'] ?? '-'; ?></small></td>

                                                    <td class="has-text-centered">
                                                        <?php if (!empty($faturaItem['link_pagamento'])) : ?>
                                                            <a class="btn is-small mt10 mb0 is-green" href="<?= e((string) $faturaItem['link_pagamento']); ?>" target="_blank" rel="noopener">
                                                                <?= e((string) ($faturaItem['acao_label'] ?? 'Pagar')); ?>
                                                            </a>
                                                        <?php else : ?>
                                                            <span class="tag is-light">Link indisponível</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="is-hidden-tablet fs-14">
                                    <?php foreach ($qFaturasFinanceiro as $faturaItem) : ?>
                                        <div class="financeiro-fatura-mobile-item">
                                            <div class="financeiro-fatura-mobile-item__row"><strong>Vencimento:</strong> <?= e((string) ($faturaItem['vencimento'] ?? '-')); ?></div>
                                            <div class="financeiro-fatura-mobile-item__row"><strong>Valor:</strong> <?= e((string) ($faturaItem['valor'] ?? '-')); ?></div>
                                            
                                            <div class="financeiro-fatura-mobile-item__row">
                                                <strong>Status:</strong>
                                                <span class="tag <?= e((string) ($faturaItem['statusClass'] ?? 'is-light')); ?>"><?= e((string) ($faturaItem['status'] ?? '-')); ?></span>
                                            </div>

                                            <div class="financeiro-fatura-mobile-item__row"><strong>Descrição:</strong> <?= $faturaItem['descricao'] ?? '-'; ?></div>

                                            <div class="financeiro-fatura-mobile-item__row">
                                                <?php if (!empty($faturaItem['link_pagamento'])) : ?>
                                                    <a class="btn is-small mt10 mb0 is-primary w100" href="<?= e((string) $faturaItem['link_pagamento']); ?>" target="_blank" rel="noopener">
                                                        <?= e((string) ($faturaItem['acao_label'] ?? 'Pagar')); ?>
                                                    </a>
                                                <?php else : ?>
                                                    <span class="tag is-light">Link indisponível</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                            <?php else : ?>
                                <div class="notification is-light fs-14 mb0">Nenhuma fatura disponível no momento.</div>
                            <?php endif; ?>

                        </div>
                    </div>


                </div>
            </div>
        <?php endif; ?>

    </main>

</div>
<?php get_footer(); ?>