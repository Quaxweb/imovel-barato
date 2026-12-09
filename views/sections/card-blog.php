<?php

# GET DATABASE --------------------------------------------------------------------------------------------------- 

$IMG = get_blog_imagens($rs->id, 1);

# ----------------------------------------------------------------------------------------------------------------


$dt  = strtotime($rs->data);
$cat = explode("-", $rs->categorias);

$pg = $_SEO["permalink"];

if( $pg == "index" || $pg == "post" )
{
	$classCol = "is-4-widescreen is-4-desktop is-4-tablet is-12-mobile";
	$prefix   = 'tb-';
}
else
{
	$classCol = "is-4-widescreen is-4-desktop is-4-tablet is-12-mobile";
	$prefix   = 'tb-'; 
}


if( $IMG ){
	$IMG_WEBP = HTTP_UPLOADS_BLOG.$prefix.altera_ext_webp($IMG);
}else{
	$IMG_WEBP = 'https://placehold.co/410x250/DDD/bbb?text=Imagem+não+disponível';
}


?>

<div class="column <?=$classCol?> column-blog ">
	<a href="<?=route('post', ['permalink' => $rs->permalink]); ?>" class="is-block blog-item">


		<figure class="is-relative is-clipped radius-md">
			<div class="saiba-mais"><?=getImg('icons/circle-plus.svg', 'Saiba mais', '', null, null, null, 32, 33); ?></div>

			<picture>
				<source srcset="<?=$IMG_WEBP;?>" type="image/webp">
				<source srcset="<?=HTTP_UPLOADS_BLOG.$prefix.$IMG;?>" type="image/jpeg">
				<img src="<?=$IMG_WEBP;?>" alt="<?=$rs->titulo; ?>" width="411" height="250" loading="lazy">
			</picture>
		</figure>


		<div class="box-blog-inf mt15 pl20 pr20 pl10-tablet pr10-tablet pl0-mobile pr0-mobile">

			<div class="columns is-mobile is-variable is-1 mb0">
				<div class="column is-4-widescreen is-6-desktop is-6-tablet is-6-mobile pb0">
					<div class="data is-uppercase color-secondary">
						<?=getImg('icons/calendar.svg', 'Data', 'mr10 mr5-tablet'); ?>
						<?=date("d",$dt) ." ". substr(get_mes(date("n", $dt)), 0, 3) ." ". date("Y",$dt); ?>
					</div>
				</div>

				<div class="column is-8-widescreen is-6-desktop is-6-tablet is-6-mobile pb0 has-text-right">
					<div class="box-categoria is-inline-block"> <?=get_categorias_blog_values($cat[0]); ?> </div>
				</div>
			</div>




			<h3 class="mt20 mb20 mt15-mobile has-text-weight-semibold"><?=$rs->titulo; ?></h3>
			<p class="resumo is-clipped"><?=$rs->resumo;?></p>
			
			
			<?php
				renderBtn([
					'elm'   => 'div',
					'text'  => 'Leia mais',
					'class' => 'is-primary xis-small-mobile mt30 mt20-tablet mb0',
				]);
			?>


		</div>

	</a>
</div>