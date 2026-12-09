<?php

add_style([
    'css/dashboard.min.css',
]);

$_SEO['title'] = $_SEO['page-title'] . ' - ' .TITLE_SHORT;

$totalEmpreendimentos        = (int) ($totalEmpreendimentos ?? count($qEmpreendimentos ?? []));
$qtdEmpreendimentosPlano     = (int) ($qtdEmpreendimentosPlano ?? ($cliente->plano_qtd_empreendimentos ?? 0));
$podeAdicionarEmpreendimento = isset($podeAdicionarEmpreendimento)
    ? (bool) $podeAdicionarEmpreendimento
    : ($qtdEmpreendimentosPlano > 0 && $totalEmpreendimentos < $qtdEmpreendimentosPlano);
$isCorretor = !empty($isCorretor);
$qConstrutorasConta = is_array($qConstrutorasConta ?? null) ? $qConstrutorasConta : [];
$idConstrutoraSelecionada = (int) ($_GET['id_construtora'] ?? 0);

if ($isCorretor && $idConstrutoraSelecionada <= 0 && !empty($qConstrutorasConta)) {
    $idConstrutoraSelecionada = (int) ($qConstrutorasConta[0]->id ?? 0);
}

get_header();
?>

<div class="page-dashboard page-dashboard-contatados">

    <?php include INCLUDES . 'dashboard-sidebar.php'; ?>

    <main class="dashboard-main">

        <div class="columns is-multiline is-mobile">
            <div class="column is-6-tablet is-12-mobile">
                <div class="dashboard-page-header">
                    <h1>Meus Empreendimentos</h1>
                    <p>Seus empreendimentos cadastrados.</p>
                </div>
            </div>

            <div class="column is-6-tablet is-12-mobile has-text-right">

                <div class="columns is-multiline is-mobile is-vcentered is-justify-content-flex-end">
                    <?php if ($isCorretor && !empty($qConstrutorasConta)) : ?>
                    <div class="column is-12-mobile is-narrow-tablet">
                        <label class="fs-12 has-text-weight-semibold" for="id_construtora">Cadastrar em</label>
                        <div class="select is-small is-fullwidth">
                            <select id="id_construtora" onchange="window.location.href=this.value">
                                <?php foreach ($qConstrutorasConta as $construtoraConta) : ?>
                                    <?php
                                    $idContaConstrutora = (int) ($construtoraConta->id ?? 0);
                                    $nomeContaConstrutora = trim((string) ($construtoraConta->nome_fantasia ?? $construtoraConta->razao_social ?? ''));
                                    $urlSelecionarConstrutora = route('dashboard-meus-empreendimentos', ['id_construtora' => $idContaConstrutora]);
                                    ?>
                                    <option value="<?= e($urlSelecionarConstrutora); ?>" <?= $idConstrutoraSelecionada === $idContaConstrutora ? 'selected' : ''; ?>><?= e($nomeContaConstrutora); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="column is-narrow-tablet is-5-mobile">
                        <p class="fs-14">
                            <span class="color-primary fs-14"><?= $totalEmpreendimentos ?></span> / <span class="color-primary fs-14 total-emp-plano"><?= $qtdEmpreendimentosPlano ?></span> <?= !$MOBILE ? 'empreendimentos' : ''; ?> cadastrados
                        </p>
                    </div>
                    <?php if ($podeAdicionarEmpreendimento) : ?>
                    <div class="column is-narrow-tablet is-7-mobile">
                        <?php
                        renderBtn([
                            'href'  =>  route('dashboard-meus-empreendimentos-cadastro', array_filter([
                                'action' => 'adicionar',
                                'id_construtora' => $isCorretor ? $idConstrutoraSelecionada : null,
                            ], static fn ($value) => $value !== null && $value !== '')),
                            'text'  => 'Novo empreendimento',
                            'class' => 'is-primary mt0 mb0',
                            'icon'  => 'plus',
                        ]);
                        ?>
                    </div>
                    <?php endif; ?>
                </div>
                
            </div>

        </div>

        <?php if (!empty($_GET['bloqueio']) && in_array($_GET['bloqueio'], ['limite_plano', 'limite_construtoras'], true)) : ?>
        <article class="notification is-light is-danger mb30 fs-14 waypoint animation_bottom animated">
            Você já atingiu o limite de cadastros permitido pelo seu plano. Entre em contato com a equipe comercial para liberar novos cadastros.
        </article>
        <?php endif; ?>


        <?php if (!empty($qEmpreendimentos)) : ?>
        <div class="columns is-multiline is-variable is-2 dashboard-favoritos-grid">
            <?php foreach ($qEmpreendimentos as $emp) : ?>
                <?php
                $thumbArquivo = getImovelImagens((int) ($emp->id ?? 0), 1);
                $thumbUrl     = $thumbArquivo ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $thumbArquivo : '';

                $cidadeNome   = get_cidade_nome((int) $emp->cidade);
                $uf           = strtoupper(trim((string) ($emp->estado ?? '')));
                $localizacao  = trim(implode(' / ', array_filter([$cidadeNome, $uf])));

                $categoriaRaw = (string) ($emp->categoria ?? '');
                $categoriaIds = array_values(array_filter(array_map('trim', explode(',', $categoriaRaw)), 'strlen'));
                $categoriaId  = $categoriaIds[0] ?? $categoriaRaw;
                $categoria    = getImovelCategoria($categoriaId);
                $estagio      = getImovelEstagioObra((string) ($emp->estagio_obra ?? ''));
                $statusValue  = (int) ($emp->status ?? 0);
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

                $construtoraPermalink = trim((string) ($emp->construtora_permalink ?? ''));
                $construtoraId  = (int) ($emp->id_construtora ?? 0);
                $urlPublica     = ($construtoraPermalink !== '' && $construtoraId > 0)
                    ? route('construtora', ['permalink' => $construtoraPermalink])
                    : '#';
                ?>

                <div class="column is-4-fullhd is-6-widescreen is-6-desktop is-12-tablet dashboard-favorito-item">
                    <article class="contatado-card">
                        <div class="contatado-card__main">
                            <a href="<?= e($urlPublica); ?>" class="contatado-card__thumb">
                                <?php if ($thumbUrl) : ?>
                                    <img src="<?= e($thumbUrl); ?>" alt="<?= e($emp->titulo); ?>" loading="lazy">
                                <?php else : ?>
                                    <span class="contatado-card__thumb-placeholder"><i class="fa fa-building-o"></i></span>
                                <?php endif; ?>
                            </a>

                            <div class="contatado-card__content">
                                <h3 class="fs-22"><a href="<?= e($urlPublica); ?>"><?= e($emp->titulo); ?></a></h3>

                                <p class="contatado-card__empreendimento"><?= e($categoria ?: '-'); ?></p>
                                <p class="contatado-card__local"><?= e((string) ($emp->bairro ?? '-')); ?>, <?= e($localizacao !== '' ? $localizacao : '-'); ?></p>
                                <p class="contatado-card__meta fs-12">Estágio: <?= e($estagio ?: '-'); ?></p>
                                <span class="contatado-card__tag <?= e($statusClass); ?>"><?= e($statusLabel); ?></span>
                            </div>
                        </div>

                        <div class="contatado-card__footer">
                            <div class="columns is-mobile is-vcentered is-variable is-1">

                                <div class="column is-4-tablet is-3-mobile">
                                    <p class="contatado-card__question is-inline-status">
                                        <span class="fs-18 has-text-weight-bold color-primary"><?= (int) ($emp->total_imoveis ?? 0); ?></span>  anúncio(s) ativo(s)
                                    </p>
                                </div>

                                <div class="column is-8-tablet is-9-mobile has-text-right pl0-mobile pr0-mobile">
                                    <?php
                                    renderBtn([
                                        'href'  => route('dashboard-meus-empreendimentos-cadastro', array_filter([
                                            'action' => 'editar',
                                            'id_emp' => $emp->id,
                                            'id_construtora' => $isCorretor ? (int) ($emp->id_construtora ?? 0) : null,
                                        ], static fn ($value) => $value !== null && $value !== '')),
                                        'text'  => 'Gerenciar',
                                        'class' => 'is-primary mt0 mb0 mr5',
                                        'icon'  => 'edit',
                                    ]);
                                    ?>

                                    <?php
                                    renderBtn([
                                        'href'  => $urlPublica,
                                        'text'  => 'Visualizar',
                                        'class' => 'mt0 mb0',
                                        'icon'  => 'external-link',
                                    ]);
                                    ?>
                                </div>
                            </div>
                        </div>

                    </article>
                </div>
            <?php endforeach; ?>
        </div>
        <?php else : ?>
        <div class="dashboard-card">
            <div class="card-empty">
                <i class="fa fa-building-o"></i>
                <p>Você ainda não possui empreendimentos cadastrados.</p>
            </div>
        </div>
        <?php endif; ?>

    </main>

</div>

<?php get_footer(); ?>

