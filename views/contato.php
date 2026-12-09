<?php

add_style([
    'css/swiper-bundle.min.css',
]);

add_javascript([
    'swiper-bundle.min.js', 
    'slide-section-imoveis.js', 
    'page-contato.js', 
]);

get_header();
?>


<section class="page-contato pt30 pt0-mobile pb0 marginTopHead">
    <div class="wrap is-relative pt10">

        <div class="line-top"></div>


        <h1 class="mt20 mt30-mobile mb15-mobile">Fale Conosco</h1>


        <div class="columns is-centered is-relative mt15 mt10-mobile mb0-mobile">

            <div class="column is-7 is-relative">
                <p>Tem alguma dúvida ou sugestão? <br class="is-hidden-tablet">
                    Estamos aqui para ouvir.<br>
                    Preencha o formulário abaixo e nossa equipe retornará em breve<br class="is-hidden-mobile"> para ajudá-lo.
                </p>

                <?=getImg('contato/contato.webp', '', 'img1 is-hidden-mobile', null, null, null, null, null, true); ?>
            </div>



            <div class="column is-5 mt10-mobile pb0-mobile">
                
                <form id="form-contato" action="" method="post">

                    <div class="select bg-ll-gray mb20">
                        <select name="setor" required>
                            <option value="">Selecione o perfil</option>
                            <option value="sou usuario">Sou Usuário</option>
                            <option value="sou construtora">Sou Construtora</option>
                        </select>
                    </div>

                    <input type="text"      name="nome"     class="input bg-ll-gray mb20" placeholder="Nome Completo" required />
                    <input type="email"     name="email"    class="input bg-ll-gray mb20" placeholder="E-Mail" required />
                    <input type="text"      name="telefone" class="input telefone bg-ll-gray mb20" placeholder="WhatsApp" required />
                    <textarea name="mensagem" spellcheck="true" rows="5" placeholder="Mensagem" required class="textarea bg-ll-gray mb20"></textarea>

                    <div class="columns is-mobile is-multiline">
                        <div class="column is-8">
                            <p><small class="is-block">Ao enviar, você afirma que leu, compreendeu e concordou com os nossos
                                <a href="<?=route('termos-de-uso'); ?>" target="_blank" class="color-primary" rel="noopener">Termos de Uso</a> e 
                                <a href="<?=route('politica-de-privacidade'); ?>" target="_blank" class="color-primary" rel="noopener">Política de Privacidade</a>.</small>
                            </p>
                        </div>

                        <div class="column is-4 has-text-right">
                            <?php
                            renderBtn([
                                'elm'   => 'button',
                                'text'  => 'Enviar',
                                'class' => 'is-primary button mt0 mb0',
                                'icon'  => 'angle-right',
                                'icon-pos' => 'is-right',
                            ]);
                            ?>
                        </div>
                    </div>

                    <input type="hidden" name="origem"     value="contato" />
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>" />

                </form>


                <?=getImg('contato/contato.webp', '', 'img1 mt20 is-block is-hidden-tablet', null, null, null, null, null, true); ?>


            </div>

        </div>


        <div class="is-relative mt50 mt0-mobile">
            <div class="line-hor"></div>
        </div>


    </div>
</section>

<?php //include INCLUDES . 'agent-virtual.php'; ?>

<?php get_footer(); ?>