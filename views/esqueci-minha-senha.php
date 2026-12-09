<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_cliente_recuperar'])) {
    $_SESSION['csrf_cliente_recuperar'] = bin2hex(random_bytes(32));
}

add_javascript([
    'page-esqueci-minha-senha.js', 
]);

get_header();
?>

<section class="page-contato pt30 pb0 marginTopHead">
    <div class="wrap is-relative pt10">

        <div class="line-top"></div>

        <div class="columns is-centered is-mobile is-relative mt80">
            
            <div class="column is-4-widescreen is-5-desktop is-6-tablet is-12-mobile">
                <h1 class="mt20">Esqueci Minha Senha</h1>

                <p>Insira o email que você cadastrou no portal e enviaremos nesse email instruções para redefinir sua senha.</p>

                <form id="form-esquei-minha-senha" action="" method="post">

                    <div id="reset-password-message" class="notification is-small fs-14 is-hidden mt20 mb0"></div>

                    <input type="email" name="email" class="input bg-ll-gray fs-18 mt30 mb20" placeholder="E-mail de login" required />

                    <div class="has-text-right">
                        <?php
                        renderBtn([
                            'elm'   => 'button',
                            'text'  => 'Redefinir Senha',
                            'class' => 'is-primary button mt0 mb0',
                            'icon'  => 'send',
                        ]);
                        ?>
                    </div>

                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_cliente_recuperar']); ?>" />
                </form>

            </div>

        </div>


        <div class="is-relative mt150">
            <div class="line-hor"></div>
        </div>

    </div>
</section>


<?php get_footer(); ?>