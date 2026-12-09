<?php
get_header();
?>

<section class="section-blog page-blog pt30 pt0-mobile pb40 marginTopHead">

	<div class="wrap is-relative pt10">

        <div class="line-top"></div>


        <h1 class="mt20 mt30-mobile mb15">Conteúdos e Novidades</h1>
        <h3>Informações que ajudam você a decidir melhor.</h3>


        <div class="columns is-multiline is-mobile mt50 mt20-mobile">
        <?php
        foreach ($qBlogCategories as $rsC)
        {
            echo '<div class="column is-3-tablet is-6-mobile pt5"><a href="'.route('blog-categoria', ['categoria' => $rsC->permalink]).'"
                    class="box-special '.($idCat==$rsC->id ? "color-primary" : "").' " title="'.$rsC->titulo.'">'.$rsC->titulo.'</a></div>';
        }
        echo '<div class="column is-3-tablet is-6-mobile pt5"><a href="'.route('blog').'" class="box-special" title="Todas">Todas</a></div>';
        ?>
        </div>
		




        <div class="mt60 mt40-tablet mt20-mobile">
			<a href="<?php echo route('post', ['permalink' => $qBlog[0]->permalink]); ?>" class="is-block blog-item">
				<div class="columns">

					<div class="column is-7 pr10 pr12-mobile">
						<figure class="is-relative is-clipped radius-md">
                            <div class="saiba-mais"><?=getImg('icons/circle-plus.svg'); ?></div>

							<picture>
                                <source srcset="<?=$postFirst['img_webp'];?>" type="image/webp">
				                <source srcset="<?=$postFirst['img_jpg'];?>" type="image/jpeg">
                                <img src="<?=$postFirst['img_webp'];?>" alt="<?=$qBlog[0]->titulo; ?>">
							</picture>
						</figure>
					</div>


					<div class="column is-5 pl50 pl20-tablet pl12-mobile pt0-mobile">
                        <div class="box-blog-inf mt50 mt10-tablet mt0-mobile">

                            <div class="columns is-mobile mb0">

                                <div class="column is-narrow-tablet is-6-mobile pb0 is-order-1-mobile has-text-right-mobile">
                                    <div class="box-categoria is-inline-block"> <?=get_categorias_blog_values($postFirst['cat'][0]); ?> </div>
                                </div>

                                <div class="column is-narrow-tablet is-6-mobile pb0 is-order-0-mobile">
                                    <div class="data is-uppercase color-secondary">
                                        <?=getImg('icons/calendar.svg', '', 'mr10'); ?>
                                        <?=date("d",$postFirst['dt'])." ".get_mes(date("n",$postFirst['dt'])) ." ".date("Y",$postFirst['dt']); ?>
                                    </div>
                                </div>
                                
                            </div>



                            <h3 class="mt20 mb20 mt15-mobile has-text-weight-semibold"><?=$qBlog[0]->titulo; ?></h3>

                            <p class="resumo is-clipped"><?=$qBlog[0]->resumo; ?></p>

                            <?php
                                renderBtn([
                                    'elm'   => 'div',
                                    'text'  => 'Leia mais',
                                    'class' => 'is-primary mt20 mb0 mt30-mobile',
                                    'attrs' => [
                                        'role' => 'button',
                                    ],
                                ]);
                            ?>
                            
                        </div>
					</div>

				</div>
			</a>
		</div>






        <hr class="mt60 mt40-mobile">






			

		<div class="columns is-mobile is-multiline mt50 mt30-mobile">

			<div class="column is-12-widescreen is-12-tablet is-12-mobile">
				<div class="columns is-mobile is-multiline">
					<?php foreach (array_slice($qBlog ?? [], 1) as $rs) include SECTIONS . "card-blog.php"; ?>
				</div>
			</div>
			
		</div>






		<?php if ($qBlog != '' && $navbar && $navbar->num_pages > 1) { ?>
		<div class="pagination mt70"><?php echo $navbar->display_pages(); ?></div>
		<?php } ?>

	</div>

</section>






<?php include SECTIONS . "form-newsletter.php"; ?>




<?php include SECTIONS . 'structured-data-blog-list.php'; ?>

<?php get_footer(); ?>