<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_corretor_construtora'])) {
    $_SESSION['csrf_corretor_construtora'] = bin2hex(random_bytes(32));
}

$csrfCorretorConstrutora = $_SESSION['csrf_corretor_construtora'];

add_style([
    'css/dashboard.min.css',
]);

add_javascript([
    'page-corretor-construtora-cadastro.js',
]);

$_SEO['title'] = $_SEO['page-title'] . ' - ' . TITLE_SHORT;
$action = $action ?? 'adicionar';
$isEditing = $action === 'editar';
$qCorretorConstrutora = $qCorretorConstrutora ?? null;
$logoAtual = is_object($qCorretorConstrutora) ? trim((string) ($qCorretorConstrutora->logotipo ?? '')) : '';
$pageTitle = $isEditing ? 'Editar construtora' : 'Nova construtora';
$pageDescription = $isEditing
    ? 'Atualize os dados da construtora cadastrada.'
    : 'Cadastre uma construtora para organizar seus empreendimentos.';
$submitText = $isEditing ? 'Salvar alterações' : 'Salvar construtora';

get_header();
?>

<div class="page-dashboard page-dashboard-corretor-construtora-cadastro">

    <?php include INCLUDES . 'dashboard-sidebar.php'; ?>

    <main class="dashboard-main">

        <div class="dashboard-page-header mb30">
            <div class="columns is-multiline is-vcentered is-mobile">
                <div class="column is-8">
                    <h1><?= e($pageTitle); ?></h1>
                    <p><?= e($pageDescription); ?></p>
                </div>

                <div class="column is-4 has-text-right">
                    <?php
                    renderBtn([
                        'href'  => route('dashboard-minhas-construtoras'),
                        'text'  => 'Voltar',
                        'class' => 'is-primary mt0 mb0',
                        'icon'  => 'angle-left',
                    ]);
                    ?>
                </div>
            </div>
        </div>

        <div id="corretor-construtora-notification-box" class="notification is-small is-hidden mb30" role="alert" aria-live="polite">
            <div class="corretor-construtora-notification-box__content fs-16"></div>
        </div>

        <form id="form-corretor-construtora" class="dashboard-form" method="POST" action="" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfCorretorConstrutora); ?>">
            <input type="hidden" name="action" value="<?= e($action); ?>">
            <?php if ($isEditing) : ?>
                <input type="hidden" name="id" value="<?= (int) ($qCorretorConstrutora->id ?? 0); ?>">
            <?php endif; ?>

            <div class="dashboard-card">
                <div class="card-body">
                    <div class="columns is-multiline is-mobile mb0">
                        <div class="column is-6">
                            <h3 class="subtitle mb20">Dados da construtora</h3>
                        </div>
                        <div class="column is-6 has-text-right mt10 fs-12 color-primary">* Campos obrigatórios</div>
                    </div>

                    <div class="columns is-multiline">
                        <div class="column is-6">
                            <div class="form-group">
                                <label class="label" for="corretor-construtora-nome">Nome <span class="label-required">*</span></label>
                                <input class="input" id="corretor-construtora-nome" name="nome" type="text" maxlength="160" value="<?= e($qCorretorConstrutora->nome ?? ($_POST['nome'] ?? '')); ?>" required>
                                <span class="field-error-msg">Campo obrigatório</span>
                            </div>
                        </div>

                        <div class="column is-6">
                            <div class="form-group">
                                <label class="label" for="corretor-construtora-logotipo">Logotipo</label>
                                <input class="input" id="corretor-construtora-logotipo" name="logotipo" type="file" accept="image/jpeg,image/png,image/gif,image/webp,image/svg+xml">
                                <p class="help fs-12">JPG, PNG, GIF, WEBP ou SVG.</p>
                            </div>
                        </div>

                        <?php if ($isEditing && $logoAtual !== '') : ?>
                            <div class="column is-6">
                                <label class="label">Logo atual</label>
                                <div class="box-logo has-text-centered">
                                    <?= getImg(
                                        $logoAtual,
                                        'Logo de ' . ($qCorretorConstrutora->nome ?? 'construtora'),
                                        'logo-corretor-construtora',
                                        HTTP_UPLOADS_IMG,
                                        ROOT_UPLOADS_IMG,
                                        null,
                                        null,
                                        null,
                                        true
                                    ); ?>
                                </div>

                                <div class="has-text-right">
                                    <?php
                                    renderBtn([
                                        'elm'   => 'button',
                                        'type'  => 'button',
                                        'text'  => 'Excluir logo',
                                        'class' => 'button is-small mt20 mb0 is-light js-remove-logo',
                                        'icon'  => 'trash-o',
                                    ]);
                                    ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="column is-12">
                            <div class="form-group">
                                <label class="label" for="corretor-construtora-descricao">Descrição</label>
                                <textarea class="textarea" id="corretor-construtora-descricao" name="descricao" rows="6" maxlength="5000"><?= e($qCorretorConstrutora->descricao ?? ($_POST['descricao'] ?? '')); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="buttons is-justify-content-flex-end mb0">
                        <?php
                        renderBtn([
                            'elm'   => 'button',
                            'type'  => 'submit',
                            'id'    => 'btn-salvar-corretor-construtora',
                            'text'  => $submitText,
                            'class' => 'button btn is-primary',
                            'icon'  => 'check',
                        ]);
                        ?>
                    </div>
                </div>
            </div>
        </form>

    </main>
</div>

<?php get_footer(); ?>