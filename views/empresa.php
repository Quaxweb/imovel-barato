<?php

$bannerConstrutorasBase   = IMG . 'banners/banner-institucional';
$bannerConstrutorasSuffix = $MOBILE ? '-mobile' : '';

add_style([
    'css/swiper-bundle.min.css',
]);

add_javascript([
    'swiper-bundle.min.js', 
	'slide-section-imoveis.js', 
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
			<span class="color-root">Um portal dedicado a imóveis de até</span> R$ 1 milhão no litoral e Vale do Itajaí.
		</h1>
	</div>
</div>




<section class="page-empresa intro">
	<div class="wrap">

		<div class="columns is-mobile is-multiline">
			<div class="column is-7-tablet is-12-mobile is-relative">
				<h2 class="mb40 mb30-mobile">O Imóvel Barato nasce<br>de uma ideia simples:</h2>


				<!-- MOBILE -->
				
				<p class="is-hidden-tablet">Tornar mais fácil encontrar e entender as melhores oportunidades em:</p>
				
				<h2 class="mt10 is-hidden-tablet">imóveis até R$ 1 milhão</h2>
				
				<!-- /MOBILE -->




				<div class="has-text-centered has-text-left-tablet-only mt40-mobile">
					<?=getImg('empresa/mulher.webp', 'cliente imóvel barato', 'ml40 ml0-tablet ml0-mobile img-sofa is-relative z-index-1 is-pointer-off', null, null, 'empresa/mulher-mobile.webp', null, null, true); ?>

					<?=getImg('empresa/mulher-linhas.webp', 'linhas', 'img1 is-hidden-mobile is-pointer-off', null, null, null, null, null, true); ?>
				</div>
			</div>


			<div class="column is-4-widescreen is-4-desktop is-5-tablet is-12-mobile pl40-tablet">
				<p class="mt50 is-hidden-mobile">Tornar mais fácil encontrar e entender as melhores oportunidades em:</p>

				<h2 class="mt20 mb0 is-hidden-mobile">imóveis até R$ 1 milhão</h2>


				<div class="is-relative mt10 is-hidden-tablet">
					<div class="line-hor"></div>
				</div>


				<p class="mt20 mt40-mobile">Reunimos imóveis na planta, prontos, casas, terrenos e salas comerciais em um único ambiente, inclusive opções do Minha Casa Minha Vida, ajudando você a comparar e tomar decisões com mais segurança e clareza.</p>

				<p class="mt20">Acreditamos que todo mundo merece um bom imóvel, e que uma boa escolha começa com informação organizada, transparente e preço justo.</p>
			</div>
		</div>


		<div class="is-relative mt10 is-hidden-mobile">
            <div class="line-hor"></div>
        </div>

	</div>
</section>













<section class="page-empresa mvv pt5 ml40-mobile">
	<div class="wrap">

		<div class="columns is-mobile is-multiline mt60 mt30-mobile">
			<div class="column is-1 is-hidden-mobile"></div>

			<div class="column is-6-widescreen is-5-desktop is-12-mobile is-relative">
				<div class="bg-red radius-md"></div>
				<h2 class="color-white">Uma iniciativa<br class="is-hidden-tablet"> Quax</h2>
			</div>

			<div class="column is-5-tablet is-12-mobile">
				<p class="mt30 mt0-tablet mt0-mobile color-white">
					A <a href="https://quax.com.br" target="_blank" class="color-white"><strong>QUAX</strong></a> desenvolve websites para o setor da construção civil, atendendo construtoras em diferentes regiões do Brasil.
					<br><br>
					Com a experiência adquirida ao longo dos anos nesse mercado, identificamos oportunidades de melhorar a forma como empreendimentos são apresentados e encontrados online.
					<br><br>
					Foi a partir dessa visão que nasceu o <strong>Imóvel Barato</strong>, uma plataforma que une tecnologia e entendimento do setor para facilitar a busca por imóveis de até R$ 1 milhão, conectando quem procura com corretores da região.
				</p>
			</div>
		</div>



		<div class="columns mt70 mt0-mobile">
			<div class="column is-1 is-hidden-mobile"></div>

			<div class="column is-4 pr30-mobile">
				<div class="columns is-mobile mt40 mt0-mobile is-vcentered">
					<div class="column is-narrow-tablet is-2-mobile">
						<a href="https://quax.com.br" target="_blank" class="logo-quax">
							<?=getImg('icons/quax-sites.svg', 'logo quax', 'is-block'); ?>
						</a>
					</div>
					<div class="column is-narrow logo-quax color-white fs-14 pl5-mobile">
						<a href="https://quax.com.br" target="_blank" class="color-white">
							<span class="has-text-weight-light">ESTÚDIO</span> QUAX
						</a>	
					</div>
				</div>


				<?php if( $MOBILE ) echo getImg('empresa/img2-mobile.webp', 'imóvel barato', 'mt30 img2'); ?>

				<div class="is-relative mt30 is-hidden-tablet">
					<div class="line-hor"></div>
				</div>


				<h2 class="mb15 mt130 mt80-mobile">Missão</h2>
				<p><strong>Conectar pessoas a imóveis até R$ 1 milhão no litoral e Vale do Itajaí</strong> por meio de uma plataforma com informações organizadas para facilitar a busca, a comparação e a <strong>tomada de decisão</strong>.</p>

	
				<h2 class="mb15 mt60 mt40-tablet mt40-mobile">Visão</h2>
				<p>Ser referência na forma como as pessoas encontram e avaliam <strong>imóveis com preço justo</strong> no litoral e Vale do Itajaí, seja para <strong>morar ou investir</strong>.</p>
			</div>


			<div class="column is-1 is-hidden-mobile"></div>


			<div class="column is-6 is-hidden-mobile">
				<?php if( !$MOBILE ) echo getImg('empresa/img2.webp', 'imóvel barato', 'img2', null, null, null, null, null, true); ?>	
				
				<div class="is-relative mt40">
					<div class="line-hor"></div>
				</div>
			</div>
		</div>

	</div>
</section>













<section class="page-empresa vantagens pt70">
	<div class="wrap">

		<div class="columns ml30-mobile">
			<div class="column is-1-widescreen is-narrow-desktop is-narrow-tablet is-hidden-mobile"> </div>
			<div class="column is-11 is-relative pr0-tablet">

				<div class="bg bg-gradient radius-md"></div>


				<div class="is-relative">
					<h2>Para quem o Imóvel Barato foi criado</h2>


					<?php $ic = '<img src="'.IMG.'icons/check.svg" alt="check" loading="lazy">'; ?>

					<div class="columns">
						<div class="column is-6 pr60 pr30-tablet pr10-mobile">
							<p class="fs-20">Para quem busca um imóvel</p>

							<ul class="fs-16 mt15">
								<li><?=$ic?> Encontre imóveis até R$ 1 milhão em um só lugar</li>
								<li><?=$ic?> Compare opções com mais facilidade</li>
								<li><?=$ic?> Acesse informações claras e organizadas</li>
								<li><?=$ic?> Descubra oportunidades, inclusive Minha Casa Minha Vida</li>
								<li><?=$ic?> Tenha mais segurança na tomada de decisão</li>
							</ul>
						</div>



						<div class="column is-6 pl50 pr20 pl30-tablet pr10-tablet pl12-mobile pr10-mobile mt30-mobile">
							<p class="fs-20">Para anunciantes</p>

							<ul class="fs-16 mt15">
								<li><?=$ic?> Amplie a visibilidade dos seus imóveis</li>
								<li><?=$ic?> Esteja presente em um portal especializado em imóveis acessíveis</li>
								<li><?=$ic?> Conecte-se com quem está pronto para comprar</li>
								<li><?=$ic?> Centralize a gestão das informações</li>
								<li><?=$ic?> Acompanhe o desempenho dos seus anúncios</li>
							</ul>
						</div>
					</div>
				</div>

			</div>
		</div>





		<div class="columns mt160 mt25-mobile">

			<?php if( !$MOBILE ) { ?>

			<div class="column is-5 is-relative">
				<?=getImg('empresa/img3.webp', 'imóvel barato', 'img3', null, null, null, null, null, true); ?>
			</div>

			<?php } ?>


			<div class="column is-1"></div>

			<div class="column is-5 pr30 pr12-mobile">
				<h2 class="mt30 mb40 mb30-mobile">
					Imóveis selecionados,<br>
					com informações que fazem diferença.
				</h2>

				<p>No <strong>Imóvel Barato</strong>, reunimos imóveis de até R$ 1 milhão alinhados com a proposta do portal, apresentando informações claras, organizadas e relevantes para o usuário.
					<br><br>
					Acreditamos que uma boa decisão começa com acesso a dados confiáveis, por isso trabalhamos para que cada imóvel seja apresentado de forma <strong>transparente e completa</strong>.
				</p>

				<?php if( $MOBILE ) { ?>

				<div class="is-relative">
					<?=getImg('empresa/img3-mobile.webp', 'imóvel barato', 'mt40 img3-mobile'); ?>
				</div>

				<?php } ?>

			</div>
		</div>


		<div class="is-relative mt100 mt20-mobile">
			<div class="line-hor"></div>
		</div>

		
	</div>
</section>






<?php include SECTIONS . 'junte-se-a-nos.php'; ?>

<?php include SECTIONS . 'imoveis-lancamentos.php'; ?>




<?php get_footer(); ?>