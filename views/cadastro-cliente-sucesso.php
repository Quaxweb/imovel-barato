<?php

$emailCliente = '';
$token = isset($_GET['u']) ? trim($_GET['u']) : '';

if ($token !== '') {
    require_once APP_CONTROLLERS . 'CadastroClienteController.php';
    $emailCliente = \App\Controllers\CadastroClienteController::decryptEmailToken($token);
}

$statusAtivacao = isset($_GET['a']) ? (int) $_GET['a'] : -1;

$title   = 'Sua conta foi criada com sucesso!';
$message = 'Enviamos um e-mail com o link de ativação para <strong>' . $emailCliente . '</strong>.<br>
Verifique sua caixa de entrada e clique no link para ativar sua conta.';


if ($statusAtivacao === 1) {
    $title   = 'Conta ativada com sucesso!';
    $message = 'Sua conta foi ativada.<br>Agora você já pode acessar normalmente.';
} elseif ($statusAtivacao === 2) {
    $title   = 'Conta ativada';
    $message = 'Sua conta já está ativada.<br>Se quiser, você já pode fazer login.';
} elseif ($statusAtivacao === 0) {
    $title   = 'Não foi possível ativar sua conta';
    $message = 'O link de ativação é inválido ou expirou.<br>Solicite um novo link de ativação.';
}


add_javascript([
    'page-cadastro-cliente-sucesso.js',
]);

get_header();
?>

<section class="page-cadastro pt10 pt0-mobile marginTopHead">
    <div class="wrap is-relative pt10">

        <div class="line-top"></div>

        <h1 class="mt40 mt30-mobile mb15-mobile"><?=$title; ?></h1>

        <div class="columns is-centered is-relative mt60 mt0-mobile mb0 is-align-items-flex-end">

            <div class="column is-4 pb0 is-hidden-mobile">
                <?=getImg('cadastrar.webp', '', 'is-block'); ?>
            </div>

            <div class="column is-narrow pl40 is-hidden-mobile"></div>

            <div class="column is-6">
                <p><?=$message; ?></p>

                <?php if ($emailCliente !== '') { ?>
                    <p class="mt20"><strong>E-mail informado:</strong> <?=$emailCliente; ?></p>
                <?php } ?>



                <?php if (($statusAtivacao == -1 || $statusAtivacao == 0) && $token !== '' && $emailCliente !== '') { ?>
                <div id="box-resend-activation" data-token="<?=e($token); ?>" class="bg-ll-gray pd20 radius-md mt30 fs-16">
                    <strong>Não recebeu o e-mail?</strong><br>
                    Verifique sua caixa de spam/lixo eletrônico ou clique no botão abaixo para reenviar.
                </div>

                <?php
                renderBtn([
                    'elm'   => 'button',
                    'text'  => 'Reenviar e-mail de ativação',
                    'class' => 'btn-resent button mb0',
                    'icon'  => 'envelope',
                ]);
                ?>
                <?php } ?>



                <div class="mt30 mb60 mb30-mobile">
                    <a href="<?=route('cadastro-cliente'); ?>" class="btn is-primary button mt0 mr10 mb10" data-text="Voltar para cadastro"><span>Voltar para cadastro</span></a>

                    <a href="<?=route('entrar'); ?>" class="btn button mt0 mb10" data-text="Ir para login"><span>Ir para login</span></a>
                </div>
            </div>
        </div>


        <div class="is-hidden-tablet pl30 pr30">
            <?=getImg('cadastrar.webp', '', 'is-block'); ?>
        </div>


        <div class="is-relative">
            <div class="line-hor"></div>
        </div>


    </div>
</section>





<?php get_footer(); ?>
