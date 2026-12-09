<?php

$isCorretor = !empty($isCorretor);
$qCorretorConstrutoras = $qCorretorConstrutoras ?? [];
$totalConstrutoras = (int) ($totalConstrutoras ?? count($qCorretorConstrutoras));
$qtdConstrutorasPlano = (int) ($qtdConstrutorasPlano ?? 0);
$podeAdicionarConstrutora = $qtdConstrutorasPlano > $totalConstrutoras;

add_style([
    'css/dashboard.min.css',
]);

$_SEO['title'] = $_SEO['page-title'] . ' - ' . TITLE_SHORT;

get_header();
?>

<div class="page-dashboard page-dashboard-corretor-construtoras">

    <?php include INCLUDES . 'dashboard-sidebar.php'; ?>

    <main class="dashboard-main">

        <div class="columns is-multiline is-vcentered is-mobile mb30 corretor-construtoras-header">
            <div class="column is-7-tablet is-12-mobile">
                <div class="dashboard-page-header">
                    <h1>Minhas construtoras</h1>
                    <p>Organize as construtoras vinculadas aos seus empreendimentos.</p>
                </div>
            </div>

            <div class="column is-5-tablet is-12-mobile has-text-right corretor-construtoras-header__actions">
                <p class="fs-14 mb10">
                    <span class="color-primary fs-14"><?= $totalConstrutoras; ?></span>
                    / <span class="color-primary fs-14"><?= $qtdConstrutorasPlano; ?></span> construtoras cadastradas
                </p>

                <?php if ($podeAdicionarConstrutora) : ?>
                    <?php
                    renderBtn([
                        'href'  => route('dashboard-minhas-construtoras-cadastro', ['action' => 'adicionar']),
                        'text'  => 'Adicionar construtora',
                        'class' => 'is-primary mt0 mb0',
                        'icon'  => 'plus',
                    ]);
                    ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="dashboard-card">
            <div class="card-head">
                <h3>Construtoras cadastradas</h3>
            </div>

            <div class="card-body">
                <?php if (empty($qCorretorConstrutoras)) : ?>
                    <div class="card-empty">
                        <i class="fa fa-building-o"></i>
                        <p>Você ainda não cadastrou nenhuma construtora.</p>
                        <?php if ($podeAdicionarConstrutora) : ?>
                            <?php
                            renderBtn([
                                'href'  => route('dashboard-minhas-construtoras-cadastro', ['action' => 'adicionar']),
                                'text'  => 'Adicionar construtora',
                                'class' => 'is-primary button',
                                'icon'  => 'plus',
                            ]);
                            ?>
                        <?php endif; ?>
                    </div>
                <?php else : ?>
                    <div class="columns is-multiline corretor-construtoras-list">
                        <?php foreach ($qCorretorConstrutoras as $construtora) : ?>
                            <?php
                            $nome = trim((string) ($construtora->nome ?? 'Construtora'));
                            $logo = trim((string) ($construtora->logotipo ?? ''));
                            $logoUrl = $logo !== '' ? HTTP_UPLOADS_IMG . $logo : '';
                            $urlEdicao = route('dashboard-minhas-construtoras-cadastro', [
                                'action' => 'editar',
                                'id' => (int) ($construtora->id ?? 0),
                            ]);
                            ?>
                            <div class="column is-4-tablet is-12-mobile corretor-construtoras-list__column">
                                <article class="corretor-construtora-item">
                                    <div class="corretor-construtora-item__logo">
                                        <?php if ($logoUrl !== '') : ?>
                                            <img src="<?= e($logoUrl); ?>" alt="Logotipo de <?= e($nome); ?>" loading="lazy">
                                        <?php else : ?>
                                            <i class="fa fa-building-o" aria-hidden="true"></i>
                                        <?php endif; ?>
                                    </div>

                                    <div class="corretor-construtora-item__content">
                                        <a class="corretor-construtora-item__name" href="<?= e($urlEdicao); ?>"><?= e($nome); ?></a>
                                    </div>

                                    <div class="corretor-construtora-item__actions">
                                        <?php
                                        renderBtn([
                                            'href'  => $urlEdicao,
                                            'text'  => 'Gerenciar',
                                            'class' => 'is-primary mt0 mb0',
                                            'icon'  => 'edit',
                                        ]);
                                        ?>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </main>
</div>

<?php get_footer(); ?>
