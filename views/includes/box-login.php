<!-- BOX LOGIN -->

<div class="box-entrar-overlay"></div>

<div class="box-entrar" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="box-entrar-title" aria-describedby="box-entrar-description">

    <div class="box-entrar-close is-clickable" role="button" tabindex="0" aria-label="Fechar">
        <i class="fa fa-2x fa-times" aria-hidden="true"></i>
    </div>

    <h3 class="title" id="box-entrar-title">Acesse ou crie sua conta</h3>
    <p id="box-entrar-description" class="sr-only">Preencha seu e-mail e senha para acessar sua conta.</p>

    <?php
        // renderBtn([
        // 	'elm'   => 'button',
        // 	'text'  => 'Entrar com o Google',
        // 	'class' => 'button xmt0 mb0 w100',
        // 	'icon'  => 'google',
        // ]);

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (empty($_SESSION['csrf_cliente_login'])) {
            $_SESSION['csrf_cliente_login'] = bin2hex(random_bytes(32));
        }

        $csrfClienteLogin = $_SESSION['csrf_cliente_login'];
        ?>

    <form id="form-header-login" method="post" class="form-header-login mt20">
        <input type="hidden"   name="csrf_token" value="<?= e($csrfClienteLogin); ?>" />
        <label for="header-login-email" class="sr-only">E-mail</label>
        <input type="email"    name="dp_email" id="header-login-email" class="input bg-ll-gray mb15" placeholder="E-mail" required />
        <div class="password-field mb10">
            <label for="header-login-password" class="sr-only">Senha</label>
            <input type="password" name="dp_senha" id="header-login-password" class="input bg-ll-gray password-field__input" placeholder="Senha" required />
            
            <div    role="button" tabindex="0"
                    class="password-field__toggle js-password-toggle"
                    data-target="#header-login-password"
                    aria-label="Mostrar senha"
                    title="Mostrar senha">
                <i class="fa fa-eye" aria-hidden="true"></i>
            </div>
        </div>

        <a href="<?=route('esqueci-minha-senha'); ?>" class="forgot-link" title="Esqueci minha senha">Esqueci minha senha</a>

        <?php
        renderBtn([
            'elm'   => 'button',
            'text'  => 'Entrar',
            'class' => 'is-primary button mt20 mb10 w100 js-login-submit',
            'icon'  => 'sign-in',
            'attrs' => [
                'type' => 'submit',
            ],
        ]);
        ?>
    </form>

    <p class="mt20">Não possui conta? <a href="<?=route('cadastro-cliente'); ?>" class="color-primary" title="Cadastre-se aqui">Cadastre-se aqui.</a></p>
</div>

<!-- /BOX LOGIN -->