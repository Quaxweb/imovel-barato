<?php get_header(); ?>

<section class="page-contato pt30 marginTopHead mb40">
    <div class="wrap is-relative pt10">

        <div class="line-top"></div>

        <div class="columns is-relative mt50">

            <div class="column is-5">
                <?=getImg('anuncie/anuncie-agora.webp', '', 'is-block'); ?>
                <hr class="mt0 mb0">
            </div>

            <div class="column is-1"></div>

            <div class="column is-6">
                <h1 class="mt70">Recebemos seus dados!</h1>
                <p>Em instantes nosso time entrará em contato com você.</p>

                <p class="mt30">Se preferir, você pode falar agora com um consultor:</p>

                <?php
                renderBtn([
                    'href'  => "https://wa.me/".limpa_fone(CELULAR)."?text=".$_GET['text'],
                    'text'  => 'Iniciar conversa pelo WhatsApp',
                    'class' => 'is-big is-green-bg mb0',
                    'icon'  => 'whatsapp',
                    'target'=> '_blank',
                ]);
                ?>
            </div>

        </div>

    </div>
</section>

<?php get_footer(); ?>