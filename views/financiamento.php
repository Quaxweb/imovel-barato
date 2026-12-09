<?php

global $db, $tables;

$bannerConstrutorasBase   = IMG . 'banners/banner-financiamento';
$bannerConstrutorasSuffix = $MOBILE ? '-mobile' : '';

$nome       = '';
$email      = '';
$telefone   = '';

$clienteAuthData = get_cliente_header_auth_data();
if (!empty($clienteAuthData['is_logged'])) {
    $nome       = trim((string) ($clienteAuthData['nome'] ?? ''));
    $email      = trim((string) ($clienteAuthData['email'] ?? ''));
    $telefone   = trim((string) ($clienteAuthData['telefone'] ?? ''));
}



$faqFinanciamento = $db->get_results("SELECT titulo, resposta FROM {$tables['FAQS']} WHERE status = 1 AND categoria = '1' ORDER BY atualizado DESC, criado DESC LIMIT 20");

$faqInvestimento = $db->get_results("SELECT titulo, resposta FROM {$tables['FAQS']} WHERE status = 1 AND categoria = '2' ORDER BY atualizado DESC, criado DESC LIMIT 20");

$faqSantaCatarina = $db->get_results("SELECT titulo, resposta FROM {$tables['FAQS']} WHERE status = 1 AND categoria = '3' ORDER BY atualizado DESC, criado DESC LIMIT 20");



$faqSchemaItems = [];

if (!empty($faqFinanciamento)) {
    foreach ($faqFinanciamento as $faq) {
        $pergunta = trim((string) ($faq->titulo ?? ''));
        $resposta = trim((string) ($faq->resposta ?? ''));

        if ($pergunta === '' || $resposta === '') continue;

        $faqSchemaItems[] = [
            '@type' => 'Question',
            'name'  => html_entity_decode(strip_tags($pergunta), ENT_QUOTES, 'UTF-8'),
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => html_entity_decode(strip_tags($resposta), ENT_QUOTES, 'UTF-8'),
            ],
        ];
    }
}


if (!empty($faqInvestimento)) {
    foreach ($faqInvestimento as $faq) {
        $pergunta = trim((string) ($faq->titulo ?? ''));
        $resposta = trim((string) ($faq->resposta ?? ''));

        if ($pergunta === '' || $resposta === '') continue;

        $faqSchemaItems[] = [
            '@type' => 'Question',
            'name'  => html_entity_decode(strip_tags($pergunta), ENT_QUOTES, 'UTF-8'),
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => html_entity_decode(strip_tags($resposta), ENT_QUOTES, 'UTF-8'),
            ],
        ];
    }
}


if (!empty($faqSantaCatarina)) {
    foreach ($faqSantaCatarina as $faq) {
        $pergunta = trim((string) ($faq->titulo ?? ''));
        $resposta = trim((string) ($faq->resposta ?? ''));

        if ($pergunta === '' || $resposta === '') continue;

        $faqSchemaItems[] = [
            '@type' => 'Question',
            'name'  => html_entity_decode(strip_tags($pergunta), ENT_QUOTES, 'UTF-8'),
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => html_entity_decode(strip_tags($resposta), ENT_QUOTES, 'UTF-8'),
            ],
        ];
    }
}

add_javascript([
    'jquery.maskMoney.min.js',
    'page-financiamento.js',
]);

get_header();
?>

<?php if (!empty($faqSchemaItems)) : ?>
<script type="application/ld+json">
<?php echo json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => $faqSchemaItems,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
</script>
<?php endif; ?>

<div class="banner-sub" 
    style="background-image: url('<?= $bannerConstrutorasBase . '.jpg'; ?>'); 
    background-image: image-set(url('<?= $bannerConstrutorasBase . $bannerConstrutorasSuffix . '.webp'; ?>') type('image/webp'), 
    url('<?= $bannerConstrutorasBase . $bannerConstrutorasSuffix . '.jpg'; ?>') type('image/jpeg'));
">
	<div class="wrap">
		<h1 class="txt">
			<span class="color-root">
                Prepare seu financiamento antes da
            </span><br>
             entrega do imóvel.
		</h1>
	</div>
</div>




<section class="page-financiamento">
	<div class="wrap">

        <div class="columns">
            <div class="column is-5">
                <h2>Seu financiamento,<br>no momento certo</h2>

                <p>A compra de um imóvel na planta acontece em etapas e o financiamento bancário geralmente entra nas fases finais do projeto.
                <br>
                <br>
                Por isso, o <strong>Direto na Planta</strong> ajuda você a se preparar com antecedência, organizando suas informações e entendendo seu potencial de financiamento.
                <br>
                <br>
                Preencha seus dados e descubra quais são as melhores possibilidades para o seu perfil, com mais clareza e segurança para tomar a melhor decisão.
                </p>
            </div>


            <div class="column is-1"></div>


            <div class="column is-5">

                <div class="is-relative mt100 mt60-tablet mt0-mobile pt50 pt30-mobile pb30 pb10-mobile pl60 pl40-mobile pr30-mobile">
                    <div class="bg bg-gradient radius-md"></div>

                    <h3 class="color-primary is-relative">No <strong>Direto na Planta</strong>,  ajudamos você a se preparar para o financiamento, facilitando seu acesso a instituições financeiras parceiras no <strong>momento certo da sua jornada.</strong></h3>
                </div>

            </div>
        </div>



        <h2 class="mt80 mt40-mobile">Entenda como funciona</h2>

        <div class="columns is-variable is-2 mt30 mt20-mobile">
            <div class="column is-4">
                <div class="pd30 bg-gradient radius-md">
                    <?=getImg('icons/processo.svg'); ?>
                    <p class="mt15 fs-18 has-text-weight-bold">Processo simples</p>
                    <p class="mt15">Preencha suas informações de forma rápida e segura para iniciar sua análise.
                        <br class="is-hidden-mobile">
                        <br class="is-hidden-mobile">
                    </p>
                </div>
            </div>

            <div class="column is-4">
                <div class="pd30 bg-gradient radius-md">
                    <?=getImg('icons/busca-imovel.svg'); ?>
                    <p class="mt15 fs-18 has-text-weight-bold">Conexão com parceiros</p>
                    <p class="mt15">Seus dados são encaminhados a instituições financeiras parceiras, responsáveis pela análise conforme seu perfil.</p>
                </div>
            </div>

            <div class="column is-4">
                <div class="pd30 bg-gradient radius-md">
                    <?=getImg('icons/paper-hand.svg'); ?>
                    <p class="mt15 fs-18 has-text-weight-bold">Transparência e liberdade</p>
                    <p class="mt15">Você recebe as condições para avaliar com calma, sem compromisso.
                        <br class="is-hidden-mobile">
                        <br class="is-hidden-mobile">
                    </p>
                </div>
            </div>


        </div>


	</div>
</section>










<section class="page-financiamento simulador pt0 pt30-mobile">
	<div class="wrap">

        <h2 class="mb15">Planeje seu financiamento</h2>
        <p class="fs-20 fs-20-mobile">Simule suas possibilidades e receba opções após análise por instituições financeiras parceiras.</p>



        <div class="box-form mt30 waypoint animation_right_dd1">

            <div class="header-form mt20">
                <div class="columns is-vcentered is-mobile">
                    <div class="column is-narrow pl5 pl10-mobile pb10">
                        <div class="header-pagination fs-12 bg-primary radius-md has-text-centered color-white">
                            <span class="step-current fs-14 mr5">1</span> de <span class="ml5 fs-14">5</span>
                        </div>
                    </div>
                    
                    <div class="column pb10 pl5">
                        <p class="fs-20 color-primary">Valores do imóvel e financiamento</p>
                    </div>
                </div>
            </div>






            <div id="form-financiamento-notification" class="notification fs-14 is-small is-hidden mt20 mb20 waypoint animation_bottom" role="alert" aria-live="polite">
                <span class="form-financiamento-notification__content"></span>
            </div>

            <form id="form-financiamento" action="" method="post" class="mt30 mt20-mobile">

                <input type="hidden" name="page_url" value="">

                <!-- STEP 1 -->

                <div class="step-1 is-active">

                    <div class="columns is-mobile is-multiline is-variable is-2 mt0-mobile">

                        <div class="column is-3-widescreen is-3-desktop is-6-tablet is-12-mobile">
                            <div class="leg">Qual o valor total<br class="is-hidden-mobile"> do imóvel desejado?</div>

                            <div class="box-input-currency is-relative">
                                <span>R$</span>
                                <input type="text" name="valor_imovel" class="input currency border bg-ll-gray" id="valor-total-imovel" placeholder="100.000" required />
                            </div>
                        </div>

                        <div class="column is-3-widescreen is-3-desktop is-6-tablet is-12-mobile">
                            <div class="leg">Quanto você dispõe para<br class="is-hidden-mobile"> dar de entrada no negócio?</div>

                            <div class="box-input-currency is-relative">
                                <span>R$</span>
                                <input type="text" name="valor_entrada" class="input currency border bg-ll-gray" id="valor-entrada" placeholder="10.000" required />
                            </div>
                        </div>

                        <div class="column is-4-widescreen is-4-desktop is-6-tablet is-12-mobile">
                            <div class="leg">Você pretende usar valor<br class="is-hidden-mobile"> do FGTS no negócio? Quanto?</div>

                            <div class="columns is-mobile is-variable is-2">
                                <div class="column is-narrow">
                                    <label class="toggle">
                                        <input class="toggle-checkbox" type="checkbox" checked id="usar-fgts" value="1" />
                                        <div   class="toggle-switch"></div>
                                        <span  class="toggle-label">Sim</span>
                                    </label>
                                </div>

                                <div class="column">
                                    <div class="box-input-currency is-relative">
                                        <span>R$</span>
                                        <input type="text" name="valor_fgts" class="input currency border bg-ll-gray" id="valor-fgts" placeholder="10.000" />
                                    </div>
                                </div>
                            </div>
                            
                        </div>


                        <div class="column is-2-widescreen is-2-desktop is-6-tablet is-12-mobile pt15">
                            <?php
                            renderBtn([
                                'elm'   => 'button',
                                'text'  => 'Próximo',
                                'icon'  => 'angle-right',
                                'icon-pos' => 'is-right',
                                'class' => 'is-primary btn-next btn-next-step-1 mt60 mt50-tablet mt10-mobile mb0 w100',
                            ]);
                            ?>
                        </div>
                    </div>

                </div>




                <!-- STEP 2 -->

                <div class="step-2 animation_bottom">

                    <div class="columns is-mobile is-multiline is-variable is-2 mt30 mt0-mobile">

                        <div class="column is-2-widescreen is-4-desktop is-4-tablet is-12-mobile">
                            <div class="leg">Valor do imóvel</div>
                            <input type="text" name="c3" class="input border bg-ll-gray" id="valor-imovel-disabled" readonly/>
                        </div>

                        <div class="column is-3-widescreen is-4-desktop is-4-tablet is-12-mobile">
                            <div class="leg">Valor total da entrada (+FGTS)</div>
                            <input type="text" name="c4" class="input border bg-ll-gray" id="valor-entrada-disabled" readonly/>
                        </div>

                        <div class="column is-2-widescreen is-4-desktop is-4-tablet is-12-mobile">
                            <div class="leg">Saldo a financiar</div>
                            <input type="text" name="c5" class="input border bg-ll-gray" id="saldo-financiamento-disabled" readonly/>
                        </div>

                        

                        <div class="column is-3-widescreen is-8-desktop is-8-tablet is-12-mobile">

						    <div class="leg">Quantidade de anos</div>
                            <div class="row spacing group-btns">
                                <button class="button qtd-parcelas" type="button" data-value="05">05</button>
                                <button class="button qtd-parcelas" type="button" data-value="10">10</button>
                                <button class="button qtd-parcelas" type="button" data-value="15">15</button>
                                <button class="button qtd-parcelas" type="button" data-value="20">20</button>
                                <button class="button qtd-parcelas" type="button" data-value="25">25</button>
                                <button class="button qtd-parcelas is-active" type="button" data-value="30">30</button>
                            </div>

                            <input type="hidden" name="quantidades_parcelas" value="30" id="quantidade-parcelas" />

                        </div>


                        


                        <div class="column is-2-widescreen is-4-desktop is-4-tablet is-12-mobile pt2 mt20-mobile has-text-right-tablet">
                            <?php
                            renderBtn([
                                'elm'   => 'button',
                                'text'  => 'Voltar',
                                'icon'  => 'angle-left',
                                'icon-pos' => 'is-left',
                                'class' => 'btn-prev mt0 mb0 w100',
                            ]);
                            ?>


                            <?php
                            renderBtn([
                                'elm'   => 'button',
                                'text'  => 'Próximo',
                                'icon'  => 'angle-right',
                                'icon-pos' => 'is-right',
                                'class' => 'is-primary btn-next mt10 mb0 w100',
                            ]);
                            ?>
                        </div>
                    </div>

                </div>




                <!-- STEP 3 -->

                <div class="step-3 animation_bottom">

                    <p class="mt10 has-text-weight-bold mt30-mobile">
                        Essas informações são importantes para encontrarmos a melhor linha da crédito para você.
                    </p>

                    <div class="columns is-mobile is-multiline is-variable is-2 is-mobile mt10">

                        <div class="column is-2-widescreen is-2-desktop is-6-tablet is-12-mobile">
                            <div class="leg">Data de nascimento</div>

                            <div class="">
                                <input type="text" name="data_nascimento" class="input border bg-ll-gray" id="dt-nascimento" placeholder="00/00/0000" required />
                            </div>
                        </div>

                        <div class="column is-2-widescreen is-2-desktop is-6-tablet is-12-mobile">
                            <div class="leg">Informe o seu CPF</div>

                            <div class="">
                                <input type="text" name="cpf" class="input border bg-ll-gray" id="cpf" placeholder="000.000.000-00" required />
                            </div>
                        </div>

                        <div class="column is-3-widescreen is-4-desktop is-6-tablet is-12-mobile">
                            <div class="leg">Qual a sua renda mensal aproximada?</div>

                            <div class="box-input-currency is-relative">
                                <span>R$</span>
                                <input type="text" name="renda_mensal" class="input currency border bg-ll-gray" id="renda-mensal" placeholder="10.000" required />
                            </div>
                        </div>

                        <div class="column is-3-widescreen is-1-desktop is-2-tablet is-hidden-mobile"> </div>


                        <div class="column is-2-widescreen is-3-desktop is-4-tablet is-12-mobile pt2 mt20-mobile has-text-right-tablet">
                            <?php
                            renderBtn([
                                'elm'   => 'button',
                                'text'  => 'Voltar',
                                'icon'  => 'angle-left',
                                'icon-pos' => 'is-left',
                                'class' => 'btn-prev mt0 mb0 w100 mr10-tablet',
                            ]);
                            ?>


                            <?php
                            renderBtn([
                                'elm'   => 'button',
                                'text'  => 'Próximo',
                                'icon'  => 'angle-right',
                                'icon-pos' => 'is-right',
                                'class' => 'is-primary btn-next mt10 mb0 w100',
                            ]);
                            ?>
                        </div>
                    </div>

                </div>




                <!-- STEP 4 -->

                <div class="step-4 animation_bottom">

                    <div class="columns is-mobile is-multiline is-variable is-2">

                        <div class="column is-10-widescreen is-9-desktop is-12-tablet is-12-mobile mt40 mt20-mobile">
                            <div class="columns is-variable is-2 is-mobile is-multiline">
                                <div class="column is-4-widescreen is-4-desktop is-4-tablet is-12-mobile"> <input type="text" name="nome" class="input border bg-ll-gray" placeholder="Nome Completo" value="<?= e($nome); ?>" required /> </div>

                                <div class="column is-4-widescreen is-4-desktop is-4-tablet is-12-mobile"> <input type="text" name="telefone" class="input border bg-ll-gray telefone" placeholder="WhatsApp" value="<?= e($telefone); ?>" required /> </div>

                                <div class="column is-4-widescreen is-4-desktop is-4-tablet is-12-mobile"> <input type="email" name="email" class="input border bg-ll-gray" placeholder="E-Mail" value="<?= e($email); ?>" required /> </div>
                            </div>
                        </div>

                        <div class="column is-2-widescreen is-3-desktop is-4-tablet is-12-mobile pt1 mt20-mobile has-text-right-tablet">
                            <?php
                            renderBtn([
                                'elm'   => 'button',
                                'text'  => 'Voltar',
                                'icon'  => 'angle-left',
                                'icon-pos' => 'is-left',
                                'class' => 'btn-prev mt0 mb0 w100 mr10-tablet',
                            ]);
                            ?>

                            <?php
                            renderBtn([
                                'elm'   => 'button',
                                'text'  => 'Próximo',
                                'icon'  => 'angle-right',
                                'icon-pos' => 'is-right',
                                'class' => 'is-primary btn-next mt10 mb0 w100',
                            ]);
                            ?>
                        </div>
                    </div>

                </div>




                <!-- STEP 5 -->

                <div class="step-5 animation_bottom">

                    <p class="mt10 has-text-weight-bold mt30-mobile">
                        Estamos quase lá! Agora, por favor, informe em qual cidade está localizado o imóvel desejado.
                    </p>

                    <div class="columns mt10 is-variable is-2 is-mobile is-multiline">
                        <div class="column is-3-widescreen is-4-desktop is-8-tablet is-12-mobile mt40 mt20-mobile">
                            <input type="text" name="cidade" class="input border bg-ll-gray" placeholder="Cidade" required />
                        </div>

                        <div class="column is-2-widescreen is-4-desktop is-4-tablet is-12-mobile pt1 mt10-mobile">
                            <?php
                            renderBtn([
                                'elm'   => 'button',
                                'text'  => 'Voltar',
                                'icon'  => 'angle-left',
                                'icon-pos' => 'is-left',
                                'class' => 'btn-prev mt0 mb0 w100 mr10-tablet',
                            ]);
                            ?>

                            <?php
                            renderBtn([
                                'elm'   => 'button',
                                'text'  => 'Enviar informações',
                                'icon'  => 'angle-right',
                                'icon-pos' => 'is-right',
                                'class' => 'button is-primary btn-send mt10 mb0 w100',
                            ]);
                            ?>
                        </div>
                    </div>

                </div>

            </form>


        </div>





        <div class="is-relative mt100 mt60-mobile">
            <div class="line-hor is-2"></div>
        </div>

    </div>
</section>










<!-- BANNER PUBLICIDADE -->

<?php $bannerPosicaoFinanciamento = 'banner_horizontal_financiamento'; ?>
<?php if (!empty($qBannersClientesEmpreendimentos[$bannerPosicaoFinanciamento])) { ?>
<div class="wrap mb80 mb40-mobile mt20-mobile">
    <?php renderBannerCliente($qBannersClientesEmpreendimentos[$bannerPosicaoFinanciamento]); ?>
</div>
<?php } ?>






<section class="page-financiamento pt10">
	<div class="wrap">       

        <h2>Dúvidas sobre financiamento de imóveis na planta?</h2>

        <p class="mb50 mb40-mobile">Entenda como funciona o financiamento na compra de imóveis na planta, quando ele acontece e como se preparar para essa etapa com mais segurança.</p>

        <?php if (!empty($faqFinanciamento)) { ?>
            <?php foreach ($faqFinanciamento as $faq) { ?>
                <div class="accor-item">
                    <div class="accor-title box-special color-primary">
                        <i class="fa fa-angle-down"></i>
                        <div class="is-clickable"><?php echo e($faq->titulo); ?></div>
                    </div>

                    <div class="accor-ask ml50">
                        <p><?php echo nl2br(e($faq->resposta)); ?></p>
                    </div>
                </div>
            <?php } ?>
        <?php } ?>



        <hr class="mt80 mb80 mt70-mobile mb60-mobile">


        <h2>Dúvidas sobre investimento em imóveis na planta?</h2>

        <p class="mb50 mb40-mobile">Conheça as oportunidades de investir em imóveis na planta, entenda as vantagens desse modelo e o que avaliar antes de tomar sua decisão.</p>

        <?php if (!empty($faqInvestimento)) { ?>
            <?php foreach ($faqInvestimento as $faq) { ?>
                <div class="accor-item">
                    <div class="accor-title box-special color-primary">
                        <i class="fa fa-angle-down"></i>
                        <div class="is-clickable"><?php echo e($faq->titulo); ?></div>
                    </div>

                    <div class="accor-ask ml50">
                        <p><?php echo nl2br(e($faq->resposta)); ?></p>
                    </div>
                </div>
            <?php } ?>
        <?php } ?>


        <hr class="mt80 mb80 mt70-mobile mb60-mobile">


        <h2>Dúvidas sobre o mercado imobiliário em Santa Catarina?</h2>

        <p class="mb50 mb40-mobile">Descubra como funciona o mercado imobiliário em Santa Catarina e por que o estado tem se destacado como uma das principais regiões para investir e morar.</p>

        <?php if (!empty($faqSantaCatarina)) { ?>
            <?php foreach ($faqSantaCatarina as $faq) { ?>
                <div class="accor-item">
                    <div class="accor-title box-special color-primary">
                        <i class="fa fa-angle-down"></i>
                        <div class="is-clickable"><?php echo e($faq->titulo); ?></div>
                    </div>

                    <div class="accor-ask ml50">
                        <p><?php echo nl2br(e($faq->resposta)); ?></p>
                    </div>
                </div>
            <?php } ?>
        <?php } ?>


    </div>
</section>







<div class="banner-promo is-junte-se mb130 mb60-tablet mb40-mobile">
    <div class="wrap pl60 pl40-tablet pl40-mobile pt40 pt20-tablet pt40-mobile pr40-mobile is-relative has-text-centered-mobile">

        <h2 class="mb15 mb20-mobile">Ainda está com dúvidas?</h2>

        <div class="columns">
            <div class="column is-7">
                <p class="fs-20 fs-20-mobile">Nossa equipe está pronta para ajudar. Entre em contato conosco.</p>
            </div>
        </div>

        <?php
            renderBtn([
                'href'  =>  route('contato'),
                'text'  => 'Fale Conosco',
                'class' => 'is-primary mt5 mt0-tablet mb0',
            ]);
        ?>


        <div class="is-relative mt80 mt60-tablet mt50-mobile">
            <div class="line-hor"></div>
        </div>

    </div>
</div>






<?php get_footer(); ?>