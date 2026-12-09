<?php
$permalink     = "page-404";
$_SEO['alias'] = $permalink;

get_header(); ?>

<div class="wrap has-text-centered marginTopHead pt70 pb60 pt40-mobile">

	<?=getImg('icons/excla.svg', 'Erro 404', 'mb20'); ?>

	<h1 class="mb10">Erro 404</h1>
	<h3 class="mb20">Página não encontrada</h3>

	<p class="mb50 mb40-mobile">Desculpe, parece que a página que você estava procurando não existe mais ou pode ter sido movida.</p>

	<hr>

	<div class="columns is-centered is-mobile is-multiline mt50 mt0-mobile">
		<div class="column is-narrow-tablet is-12-mobile">
			<?php
				renderBtn([
					'elm'   => 'a',
					'text'  => 'Página Inicial',
					'href'  => HTTP,
					'class' => 'is-primary mb0-mobile',
				]);
			?>
		</div>
		<div class="column is-narrow pt0-mobile">
			<?php
				renderBtn([
					'elm'   => 'a',
					'text'  => 'Imóveis',
					'href'  => route('imoveis'),
				]);
			?>
		</div>
		<div class="column is-narrow pt0-mobile">
			<?php
				renderBtn([
					'elm'   => 'a',
					'text'  => 'Blog',
					'href'  => route('blog'),
				]);
			?>
		</div>
		<div class="column is-narrow pt0-mobile">
			<?php
				renderBtn([
					'elm'   => 'a',
					'text'  => 'Contato',
					'href'  => route('contato'),
				]);
			?>
		</div>
	</div>

</div>

<?php get_footer(); ?>