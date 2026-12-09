<?php

$bannerConstrutorasBase   = IMG . 'banners/banner-anuncie';
$bannerConstrutorasSuffix = $MOBILE ? '-mobile' : '';

add_style([
    'css/swiper-bundle.min.css',
]);

add_javascript([
    'swiper-bundle.min.js', 
	'page-anuncie.js',
]);


get_header();
?>

<div class="banner-sub" 
    style="background-image: url('<?= $bannerConstrutorasBase . '.jpg'; ?>'); 
    background-image: image-set(url('<?= $bannerConstrutorasBase . $bannerConstrutorasSuffix . '.webp'; ?>') type('image/webp'), 
    url('<?= $bannerConstrutorasBase . $bannerConstrutorasSuffix . '.jpg'; ?>') type('image/jpeg'));
">
	<div class="wrap">
		<h1 class="txt">
			<div class="color-root">Mais visibilidade</div>
            Mais oportunidades
		</h1>
	</div>
</div>




<section class="page-anuncie">
	<div class="wrap">

        <div aria-label="Por que anunciar no Direto na Planta?">

            <h2>Por que anunciar<br class="is-hidden-tablet"> no Direto na Planta?</h2>

            <div class="columns is-mobile is-multiline is-variable is-2 mt50 mt30-tablet mt20-mobile">
                <div class="column is-3-widescreen is-3-desktop is-6-tablet is-12-mobile">
                    <div class="box-anuncie pd30 bg-gradient radius-md">
                        <?=getImg('icons/processo.svg'); ?>
                        <p class="mt20 fs-18 has-text-weight-bold">Publico qualificado</p>
                        <p class="mt15">Compradores com interesse real em imóveis na planta, pesquisando e comparando opções na região.</p>
                    </div>
                </div>

                <div class="column is-3-widescreen is-3-desktop is-6-tablet is-12-mobile">
                    <div class="box-anuncie pd30 bg-gradient radius-md">
                        <?=getImg('icons/direto.svg'); ?>
                        <p class="mt20 fs-18 has-text-weight-bold">Canal de visibilidade</p>
                        <p class="mt15">Amplie sua presença digital e fortaleça sua estratégia comercial junto ao mercado.</p>
                    </div>
                </div>

                <div class="column is-3-widescreen is-3-desktop is-6-tablet is-12-mobile">
                    <div class="box-anuncie pd30 bg-gradient radius-md">
                        <?=getImg('icons/inf-completas.svg'); ?>
                        <p class="mt20 fs-18 has-text-weight-bold">Apresentação profissional dos empreendimentos</p>
                        <p class="mt15">Informações completas, organizadas e pensadas para facilitar a decisão do cliente.</p>
                    </div>
                </div>

                <div class="column is-3-widescreen is-3-desktop is-6-tablet is-12-mobile">
                    <div class="box-anuncie pd30 bg-gradient radius-md">
                        <?=getImg('icons/leads.svg'); ?>
                        <p class="mt20 fs-18 has-text-weight-bold">Potencial de geração de leads</p>
                        <p class="mt15">Aumente suas oportunidades com um público já interessado e em fase de decisão.</p>
                    </div>
                </div>
            </div>
        
        </div>





        

        <div aria-label="Planos de Anúncio">

            <h2 class="mt50">Escolha o plano ideal para a sua empresa.</h2>

            <p>Encontre o nível de visibilidade ideal para seus empreendimentos e amplie suas oportunidades no portal.<br>
            Se precisar de uma estratégia personalizada, fale com nosso time.</p>


            <div class="columns mt110 mt30-mobile is-multiline is-variable is-2 list-plans">
                <?php if (!empty($qPlanos)) { ?>
                    <?php foreach ($qPlanos as $plano) { if( $plano->id == '1' ) continue; ?>
                        <?php
                            $isGratis            = (int) ($plano->gratuito ?? 0) === 1;
                            $isMaisEscolhido     = (int) ($plano->mais_escolhido ?? 0) === 1;
                            $isPermitirDestaques = (int) ($plano->permitir_destaques ?? 0) === 1;
                            $valorBase      = (float) ($plano->valor ?? 0);
                            $valorPromo     = (float) ($plano->valor_promocional ?? 0);
                            $temPromocao    = !$isGratis && $valorPromo > 0 && $valorPromo < $valorBase;
                            $valorExibido   = $isGratis ? 0 : ($temPromocao ? $valorPromo : $valorBase);
                            $desconto       = ($temPromocao && $valorBase > 0)
                                            ? (int) round((($valorBase - $valorPromo) / $valorBase) * 100)
                                            : 0;

                            $conteudoPlano = trim((string) ($plano->conteudo ?? ''));
                        ?>

                        <div class="column is-3 mb30-mobile">
                            <div class="card-plan <?= $isMaisEscolhido ? 'card-plan--featured' : ''; ?>">
                                <!-- <div class="card-head bg-red-grad">
                                    <h3><?//= e($plano->titulo); ?></h3>
                                </div> -->

                                <div class="card-body <?= $isMaisEscolhido ? 'bg-primary' : 'bg-ll-gray'; ?>">

                                    <?php if ($isMaisEscolhido) { ?>
                                        <span class="card-plan__tag bg-ll-gray is-uppercase">Mais escolhido</span>
                                    <?php } ?>

                                    <?=getImg('icons/target.svg', '', 'card-plan__icon'); ?>

                                    <h3 class="mt20 color-primary"><?= e($plano->titulo) . ($isPermitirDestaques ? '*' : ''); ?></h3>
                                    <p class="mt10 color-d-gray"><?= e($plano->frase); ?></p>


                                    <?php if ($isGratis) { ?>
                                        <p class="fs-24 has-text-weight-bold">
                                            <?= (int) $plano->periodo_gratuito > 0
                                                ? 'Bonificado por ' . (int) $plano->periodo_gratuito . ' mês' . ((int) $plano->periodo_gratuito > 1 ? 'es' : '')
                                                : 'Bonificado'; ?>
                                        </p>
                                        
                                    <?php } elseif ($valorExibido > 0) { ?>
                                        <p class="fs-24 has-text-weight-bold">R$ <?= moeda($valorExibido); ?> / mês</p>
                                    <?php } ?>

                                    <?php if ($temPromocao) { ?>
                                    <p class="fs-14 color-d-gray">
                                        <s>R$ <?= moeda($valorBase); ?> / mês</s>
                                        <span class="ml10 has-text-weight-bold color-primary"><?= $desconto; ?>% de desconto</span>
                                    </p>
                                    <?php } ?>


                                    <hr class="mb20 mt15-mobile">


                                    <div>
                                        <?php if ((int) ($plano->qtd_empreendimentos ?? 0) > 0) { ?>
                                        <?php $qtdEmpreendimentosPlano = (int) $plano->qtd_empreendimentos; ?>
                                        <p class="<?= $isMaisEscolhido ? '' : 'fs-14'; ?>">
                                            <?php if ($qtdEmpreendimentosPlano === 1) { ?>
                                                1 empreendimento
                                            <?php } else { ?>
                                                Até <?= $qtdEmpreendimentosPlano; ?> empreendimentos
                                            <?php } ?>
                                        </p>
                                        <?php } ?>


                                        <?php if ($conteudoPlano !== '') echo $conteudoPlano; ?>
                                    </div>
                                    
                                </div>

                                <div class="has-text-centered">
                                <?php
                                    renderBtn([
                                        'href'  => '#contatar',
                                        'text'  => $isGratis
                                            ? 'Participar como fundador'
                                            : ((int) $plano->id === 5 ? 'Falar com consultor' : 'Quero saber mais'),
                                        'class' => 'mt15 mb10 btn-contrate-plano w100-mobile',
                                        'attrs' => [
                                            'data-plano-id'   => (int) ($plano->id ?? 0),
                                            'data-plano-nome' => $plano->titulo,
                                        ],
                                    ]);
                                ?>
                                </div>

                            </div>
                        </div>
                    <?php } ?>
                <?php } else { ?>
                    <div class="column is-12">
                        <p class="fs-18">Nenhum plano disponível no momento.</p>
                    </div>
                <?php } ?>
            </div>
        

            <p class="fs-16 color-d-gray has-text-centered">
                *Disponível para contratação de <br class="is-hidden-tablet">Produto Destaque na Busca.
            </p>

        </div>












        <div aria-label="Benefícios de Anunciar no Direto na Planta">

            <h2 class="mt50 mt90-mobile">Benefícios para o anunciante</h2>

            <p>Anunciar no <strong>Direto na Planta</strong> é mais do que ganhar visibilidade, é ampliar sua presença digital e gerar novas oportunidades de negócio.</p>
            <p>Com o portal, seu anúncio se conecta a compradores com interesse real, fortalece sua estratégia comercial e acompanha os resultados de forma clara e organizada.</p>



            <div class="is-relative mt40 pt70 beneficios">
                <div class="box-bene bg-red-grad radius-md"></div>

                <div class="columns is-mobile is-multiline color-white">
                    <div class="column is-1 is-hidden-mobile"></div>

                    <div class="column is-4-widescreen is-5-desktop is-5-tablet is-12-mobile pl40-mobile pr40-mobile">

                        <h3 class="fs-20 mb30 color-white has-text-weight-semibold">Analytics e Relatórios</h3>
                        <div class="columns is-mobile is-variable is-1 mb0">
                            <div class="column is-narrow"> <?=getImg('icons/check-yellow.svg'); ?> </div>
                            <div class="column"> 
                                <p class="has-text-weight-normal">
                                    Acompanhe visualizações, contatos e desempenho dos seus empreendimentos em tempo real. Informações que ajudam na tomada de decisão.
                                </p>
                            </div>
                        </div>
                        <hr class="mt5 mb30">




                        <h3 class="fs-20 mb30 color-white has-text-weight-semibold">Otimização de investimento em marketing</h3>
                        <div class="columns is-mobile is-variable is-1 mb0">
                            <div class="column is-narrow"> <?=getImg('icons/check-yellow.svg'); ?> </div>
                            <div class="column"> 
                                <p class="has-text-weight-normal">
                                    Amplie sua presença digital com um canal direto de visibilidade, complementando suas estratégias comerciais e aumentando eficiência nos investimentos.
                                    <br class="is-hidden-mobile">
                                    
                                </p>
                            </div>
                        </div>
                        <hr class="mt5 mb30">




                        <h3 class="fs-20 mb30 color-white has-text-weight-semibold">Gestão Centralizada</h3>
                        <div class="columns is-mobile is-variable is-1 mb0">
                            <div class="column is-narrow"> <?=getImg('icons/check-yellow.svg'); ?> </div>
                            <div class="column"> 
                                <p class="has-text-weight-normal">
                                    Atualize empreendimentos, valores e informações sempre que necessário.
                                    Tudo em um único ambiente, de forma simples e prática.
                                </p>
                            </div>
                        </div>
                        <hr class="mt5 mb30 mb10-mobile">

                    </div>



                    <div class="column is-1 is-hidden-mobile"></div>
                        



                    <div class="column is-4-widescreen is-5-desktop is-5-tablet is-12-mobile pl40-mobile pr40-mobile">
                        
                        <h3 class="fs-20 mb30 color-white has-text-weight-semibold">Leads mais qualificados</h3>
                        <div class="columns is-mobile is-variable is-1 mb0">
                            <div class="column is-narrow"> <?=getImg('icons/check-yellow.svg'); ?> </div>
                            <div class="column"> 
                                <p class="has-text-weight-normal">
                                    Receba contatos de usuários que já estão pesquisando imóveis na planta e comparando opções na região.
                                </p>
                            </div>
                        </div>
                        <hr class="mt5 mb30">


                        <h3 class="fs-20 mb30 color-white has-text-weight-semibold">Maior Visibilidade</h3>
                        <div class="columns is-mobile is-variable is-1 mb0">
                            <div class="column is-narrow"> <?=getImg('icons/check-yellow.svg'); ?> </div>
                            <div class="column"> 
                                <p class="has-text-weight-normal">
                                    Destaque seus empreendimentos em um portal especializado em lançamentos imobiliários no litoral de Santa Catarina.
                                    <br class="is-hidden-mobile">
                                    <br class="is-hidden-mobile">
                                </p>
                            </div>
                        </div>
                        <hr class="mt5 mb30">


                        <h3 class="fs-20 mb30 color-white has-text-weight-semibold">Suporte Especializado</h3>
                        <div class="columns is-mobile is-variable is-1 mb0">
                            <div class="column is-narrow"> <?=getImg('icons/check-yellow.svg'); ?> </div>
                            <div class="column"> 
                                <p class="has-text-weight-normal">
                                    Conte com uma equipe preparada para orientar sua empresa e ajudar a potencializar resultados dentro do portal.
                                </p>
                            </div>
                        </div>
                        <hr class="mt5 mb30">


                    </div>
                </div>

            </div>

        </div>


	</div>
</section>








<section class="page-contato anuncie" id="contatar">
    <div class="wrap">

        <h2 class="mb10-mobile">Fale com nosso time</h2>

        <div class="columns is-mobile is-multiline is-centered is-relative mt15 mt0-mobile mb0-mobile">

            <div class="column is-7-tablet is-12-mobile is-relative">
                <p>
                Preencha seus dados e conheça como o <strong>Direto na Planta</strong><br class="is-hidden-mobile"> pode gerar novas oportunidades para o seu negócio.
                </p> 

                <?=getImg('anuncie/anuncie-agora.webp', '', 'img1 is-hidden-mobile', null, null, null, null, null, true); ?>
            </div>



            <div class="column is-5-tablet is-12-mobile pb0-mobile">
                
                <form id="form-contato" action="" method="post">

                    <div id="plano-selecionado-box" class="notification is-danger is-light mb20 radius-md pb15" style="display:none; border: 2px solid var(--primary-color);">
                        <p class="fs-11 has-text-weight-bold is-uppercase color-primary">Plano selecionado</p>
                        <p id="plano-selecionado-nome" class="color-primary fs-20 has-text-weight-bold"></p>
                    </div>

                    <input type="text"  name="construtora"  id="construtora" class="input bg-ll-gray mb20" placeholder="Empresa" required />
                    <input type="text"  name="nome"         id="nome"        class="input bg-ll-gray mb20" placeholder="Nome Completo" required />
                    <input type="email" name="email"        id="email"       class="input bg-ll-gray mb20" placeholder="E-Mail" required />
                    <input type="text"  name="telefone"     id="telefone"    class="input telefone bg-ll-gray mb20" placeholder="Telefone" required />
                    <input type="text"  name="cidade"       id="cidade"      class="input bg-ll-gray mb20" placeholder="Cidade" required />
                    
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

                    <input type="hidden" name="plano"       id="plano" value="" />
                    <input type="hidden" name="id_plano"    id="id_plano" value="" />
                    <input type="hidden" name="origem"      value="anuncie" />
                    <input type="hidden" name="csrf_token"  value="<?= e($csrf_anuncie_contato ?? ''); ?>" />
                </form>

                <?php if($MOBILE) : ?>
                <?=getImg('anuncie/anuncie-agora.webp', '', 'img1 is-block', null, null, null, null, null, true); ?>
                <?php endif; ?>

            </div>

        </div>


        <div class="is-relative mt50 mt0-mobile">
            <div class="line-hor"></div>
        </div>


    </div>
</section>



<?php

$star = '';
for($i=1; $i<=5; $i++){
    $star .= '<i class="fa fa-star"></i>';
}

?>

<!--
<section class="page-anuncie depoimentos bg-ll-gray mt30 pb60 mb100">
	<div class="wrap">

        <h2>Quem já está conosco, já sabe</h2>

        <div class="swiper swiper-depoimentos mt60 pb90">
            <div class="swiper-wrapper">
                
                <?php for($i=1; $i<=5; $i++){ ?>

                <div class="swiper-slide">
                    <div class="depoimento-card">
                        <div class="star"><?= $star; ?> </div>
                        <p class="txt">
                            "Excelente plataforma! Conseguimos aumentar significativamente nossas vendas e alcançar clientes que antes não conseguíamos atingir. A equipe de suporte é sempre muito atenciosa."
                        </p>
                        <hr>
                        <p class="nome">João Silva</p>
                        <p class="fs-14 color-d-gray">Diretor Comercial</p>
                        <p class="fs-14 color-d-gray">Empresa XYZ</p>
                    </div>
                </div>

                <?php } ?>

            </div>
            
            <div class="swiper-button-next outer-next"></div>
            <div class="swiper-button-prev outer-prev"></div>
            
        </div>

    </div>
</section>


-->



<?php get_footer(); ?>