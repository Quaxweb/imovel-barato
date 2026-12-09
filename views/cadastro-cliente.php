<?php
add_javascript([
    'page-cadastro-cliente.js', 
]);

get_header();
?>


<section class="page-cadastro pt10 pt0-mobile marginTopHead">
    <div class="wrap is-relative pt10">

        <div class="line-top"></div>


        <h1 class="mt40 mt30-mobile">Crie sua conta e encontre seu imóvel ideal!</h1>


        <div class="columns is-centered is-relative mt15">

            <div class="column is-6 is-relative">
                <p>Cadastre-se gratuitamente para favoritar seus empreendimentos preferidos, receber ofertas exclusivas e ter acesso a recomendações personalizadas que combinam com o seu perfil.</p> 

                <?=getImg('cadastrar.webp', '', 'img1 is-hidden-mobile'); ?>
            </div>


            <div class="column is-1 pb0-mobile"></div>


            <div class="column is-5 pb50 pb0-mobile">
                
                <form id="form-register" action="" method="post">
                    
                    <?php
                    // renderBtn([
                    //     'elm'   => 'button',
                    //     'text'  => 'Entrar com o Google',
                    //     'class' => 'is-primary button mt0 w100',
                    //     'icon'  => 'google',
                    // ]);
                    ?>

                    <!-- <p class="has-text-weight-semibold mb20">Ou cadastre-se no formulário abaixo:</p> -->
                    <p class="has-text-weight-semibold mb20">Cadastre-se no formulário abaixo:</p>

                    <div id="register-password-message" class="notification is-small fs-14 is-hidden mt10" role="alert" aria-live="polite"></div>
                        
                    <input type="text"      id="text-nome"      name="nome" class="input bg-ll-gray mb20" placeholder="Nome Completo" required />
                    <input type="email"     id="text-email"     name="email" class="input bg-ll-gray mb20" placeholder="E-Mail" required />
                    <input type="text"      id="text-telefone"  name="telefone" class="input telefone bg-ll-gray mb20" placeholder="Telefone / WhatsApp" required />
                    <div class="password-field mb20">
                        <input type="password" id="text-senha" name="senha" class="input bg-ll-gray password-field__input" placeholder="Senha" required autocomplete="new-password" />

                        <button class="password-field__toggle js-password-toggle" data-target="#text-senha" aria-label="Mostrar senha" title="Mostrar senha">
                            <i class="fa fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="password-field mb10">
                        <input type="password" id="text-confirmar-senha" name="confirmar_senha" class="input bg-ll-gray password-field__input" placeholder="Confirmar Senha" required autocomplete="new-password" />

                        <button class="password-field__toggle js-password-toggle" data-target="#text-confirmar-senha" aria-label="Mostrar senha" title="Mostrar senha">
                            <i class="fa fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>

                    <p class="fs-12 color-d-gray mb20">A senha precisa ter mais de 8 caracteres.</p>

                    <input type="hidden" id="text-origem" name="origem" value="cadastro-cliente" />


                    <div class="columns is-mobile is-multiline">
                        <div class="column is-8">
                            <p><small class="is-block">Ao enviar, você afirma que leu, compreendeu e concordou com os nossos
                                <a href="<?=route('termos-de-uso'); ?>"           target="_blank" class="color-primary">Termos de Uso</a> e 
                                <a href="<?=route('politica-de-privacidade'); ?>" target="_blank" class="color-primary">Política de Privacidade</a>.</small>
                            </p>
                        </div>

                        <div class="column is-4 has-text-right">
                            <?php
                            renderBtn([
                                'elm'   => 'button',
                                'text'  => 'Enviar',
                                'class' => 'btn-send is-primary button mt0 mb0',
                                'icon'  => 'angle-right',
                                'icon-pos' => 'is-right',
                            ]);
                            ?>
                        </div>
                    </div>

                </form>

                <p class="mt50 mt40-mobile">Já possui conta? <a href="#" class="bt-open-login color-primary">Faça o login aqui.</a></p>


            </div>

        </div>


        <?=getImg('cadastrar.webp', '', 'img1 mt40 is-block is-hidden-tablet'); ?>


        <div class="is-relative mt50 mt0-mobile">
            <div class="line-hor"></div>
        </div>


    </div>
</section>





<?php get_footer(); ?>