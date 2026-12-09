<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_cliente_redefinir'])) {
    $_SESSION['csrf_cliente_redefinir'] = bin2hex(random_bytes(32));
}

$resetToken = trim((string) ($_GET['token'] ?? ''));
if ($resetToken !== '') {
    $_SESSION['csrf_cliente_reset_token'] = $resetToken;
} elseif (!empty($_SESSION['csrf_cliente_reset_token'])) {
    $resetToken = (string) $_SESSION['csrf_cliente_reset_token'];
}

$resetContext = $_SESSION['cliente_reset_context'] ?? [];

add_javascript([
    'page-esqueci-minha-senha.js', 
]);

get_header();
?>

<section class="page-contato pt30 pb0 marginTopHead">
    <div class="wrap is-relative pt10">

        <div class="line-top"></div>

        <div class="columns is-centered is-relative mt80">
            
            <div class="column is-4">
                <h1 class="mt20">Definir Senha</h1>

                <p>Crie uma nova senha para sua conta. Esse link é pessoal e expira por segurança.</p>

                <form id="form-redefinir-senha" action="" method="post">
                    <div id="reset-password-message" class="notification is-small fs-14 is-hidden mt20" role="alert" aria-live="polite"></div>

                    <div class="password-field mb20 mt20">
                        <input type="password" id="reset-nova-senha" name="senha" class="input bg-ll-gray fs-18 password-field__input" placeholder="Nova senha" required autocomplete="new-password" />

                        <button class="password-field__toggle js-password-toggle" data-target="#reset-nova-senha" aria-label="Mostrar senha" title="Mostrar senha" tabindex="-1">
                            <i class="fa fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="password-field mb10">
                        <input type="password" id="reset-confirmar-senha" name="confirmar_senha" class="input bg-ll-gray fs-18 password-field__input" placeholder="Confirmar nova senha" required autocomplete="new-password" />

                        <button class="password-field__toggle js-password-toggle" data-target="#reset-confirmar-senha" aria-label="Mostrar senha" title="Mostrar senha" tabindex="-1">
                            <i class="fa fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>

                    <p class="fs-12 color-d-gray mb20">A senha precisa ter mais de 8 caracteres.</p>

                    <input type="hidden" name="reset_token" value="<?= e($resetToken); ?>" />

                    <div class="has-text-right">
                        <?php
                        renderBtn([
                            'elm'   => 'button',
                            'text'  => 'Salvar Senha',
                            'class' => 'is-primary button mt0 mb0',
                            'icon'  => 'send',
                        ]);
                        ?>
                    </div>

                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_cliente_redefinir']); ?>" />
                </form>

            </div>

        </div>


        <div class="is-relative mt150">
            <div class="line-hor"></div>
        </div>

    </div>
</section>


<?php get_footer(); ?>