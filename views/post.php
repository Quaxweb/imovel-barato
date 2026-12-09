<?php

add_style([
	'css/fancybox-v4.css',
]);

add_javascript([
	'fancybox-v4.js',
]);

get_header();
?>



<?php if (!empty($preview)) { ?>
<div class="alert alert-warning text-center" style="margin: 0; border-radius: 0; background: #fff3cd; color: #664d03; padding: 12px; border-bottom: 1px solid #ffe69c;">
	<strong>Modo de pré-visualização</strong> — este post está com status "<?=e(get_not_status_value($qBlog->status));?>" e não está visível publicamente.
</div>
<?php } ?>

<section class="section-blog page-blog post pt30 pt0-mobile pb20 marginTopHead">

	<div class="wrap is-relative pt10">

		<div class="line-top"></div>


		<h2 class="mt20 mt30-mobile">Conteúdos e Novidades</h2>



		<div class="columns is-mobile is-vcentered mt50 mt30-tablet mt20-mobile">
			<div class="column is-1-widescreen is-narrow-desktop is-narrow-tablet is-narrow-mobile">
				<a href="<?=route('blog'); ?>" class="fs-14 color-d-gray" role="button" aria-label="Voltar" title="Voltar">
					<i class="fa fa-lg fa-angle-left mr10"></i> VOLTAR
				</a>
			</div>

			<div class="column is-narrow pt5 pt10-mobile">
				<div class="box-categoria is-inline-block"><?=get_categorias_blog_values($qBlog->categorias); ?></div>
			</div>

			<div class="column">
				<div class="fs-14 is-uppercase color-d-gray"> <?=date("d",$dt)." ".get_mes(date("n",$dt)) ." ".date("Y",$dt); ?> </div>
			</div>
		</div>



		<div class="columns">

			<div class="column is-7 pr10 pr12-mobile blog-item mb0">

				<a href="<?=HTTP_UPLOADS_BLOG.'lg-'.$qImgCapa->arquivo; ?>" data-fancybox="" data-caption="<?=($qImgCapa->legenda ? $qImgCapa->legenda : $qBlog->titulo); ?>">

					<figure class="is-relative is-clipped radius-md">
						<div class="saiba-mais"><?=getImg('icons/circle-plus.svg'); ?></div>
						<picture>
							<source srcset="<?=$thumbDestaque_WEBP;?>"  type="image/webp">
							<source srcset="<?=$thumbDestaque;?>" 		type="image/jpeg">
							<img src="<?=$thumbDestaque_WEBP;?>" alt="<?=($qImgCapa->legenda ? $qImgCapa->legenda : $qBlog->titulo); ?>" class="img-big" fetchpriority="high">
						</picture>
					</figure>
				</a>
			</div>


			<div class="column is-5 pl50 pl20-tablet pl12-mobile">
				<div class="box-blog-inf mt40 mt0-tablet mt0-mobile">

					<h1 class="mt20 mb20 mt0-tablet mt0-mobile has-text-weight-semibold"><?=$qBlog->titulo; ?></h1>
					<p class="resumo is-clipped"><?=$qBlog->resumo; ?></p>
					
				</div>

				<div class="columns is-vcentered mt40 mt20-tablet mt20-mobile">
					<div class="column is-narrow pr30 fs-14 mt5 color-d-gray pb5-mobile">COMPARTILHE</div>
					<div class="column is-narrow"> <?php include VIEWS . "sections/share-post.php"; ?> </div>
				</div>
			</div>

		</div>






		<hr>






		<div class="columns is-mobile is-multiline mt40 mt20-mobile">

			<div class="column is-7-widescreen is-8-tablet is-12-mobile">
				

				<div class="conteudo mb20">
					<?php echo $qBlog->conteudo; ?>
				</div>



				



				<?php if( count($qImagens ?? []) > 1 ) { ?>

				<div class="post-galeria mt40">
					<div class="columns is-mobile is-multiline is-variable is-3-tablet is-2-mobile">
						<?php foreach ($qImagens as $rs) { ?>
						<div class="column is-4-tablet is-6-mobile  xblog-item">
							<a href="<?=HTTP_UPLOADS_BLOG.'lg-'.$rs->arquivo; ?>" data-fancybox="gallery" data-caption="<?php echo ($rs->legenda?$rs->legenda:$qBlog->titulo); ?>" title="<?php echo ($rs->legenda?$rs->legenda:$qBlog->titulo); ?>">
								<img class="box-img is-block" src="<?php echo HTTP_UPLOADS_BLOG.'tb-'.$rs->arquivo; ?>" alt="<?php echo ($rs->legenda ? $rs->legenda : $qBlog->titulo); ?>" loading="lazy">
							</a>
						</div>
						<?php } ?>
					</div>
				</div>

				<?php } ?>

			</div>



			<div class="column is-2-widescreen is-1-desktop  is-hidden-touch"></div>



			<div class="column is-3-widescreen is-3-desktop is-4-tablet is-12-mobile mt20-mobile">

				<h4 class="mb20 color-primary has-text-weight-medium">Categorias</h4>

				<div class="columns is-multiline is-mobile is-variable is-2-mobile">
				
					<?php
					foreach ($qCategoriasBlog as $rsC)
					{
						echo '<div class="column is-12-tablet is-6-mobile pb5-mobile"><a href="'.route('blog-categoria', ['categoria' => $rsC->permalink]).'" 
								class="list-categorias box-special" title="'.$rsC->titulo.'">'.$rsC->titulo.'</a></div>';
					}
					echo '<div class="column is-12-tablet is-6-mobile pb5-mobile"><a href="'.route('blog').'" class="list-categorias box-special" title="Todas">Todas</a></div>';
					?>

				</div>

			</div>


		</div>


	</div>
</section>





<?php include SECTIONS . 'form-newsletter.php'; ?>





<section class="section-blog page-blog pt10 pb60">
	<div class="wrap">
		<h2>Veja outros destaques</h2>

		<?php if( $qRelacionados ){ ?>
		<div class="columns is-mobile is-multiline mt20">
			<?php foreach ($qRelacionados as $rs) include VIEWS . "sections/card-blog.php"; ?>
		</div>
		<?php } ?>

	</div>
</section>


<?php include SECTIONS . 'structured-data-post.php'; ?>

<?php get_footer(); ?>