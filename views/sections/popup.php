<?

# GET DATABASE --------------------------------------------------------------------------------------------------- 

if( ISHOME )
{
	$qPopup = $db->get_row("SELECT * FROM ".$tables['POPUP']." WHERE status=1 ORDER BY ordem ASC");
}

# -----------------------------------------------------------------------------------------------------------------

?>

<? if( $qPopup ){ ?>

<div class="section-popup">
	<div class="content is-relative has-text-centered waypoint animation_bottom animated">

		<img src="<?=IMG?>icons/bubble.svg" class="icone waypoint animation_scale_d1">

		<h2 class="mt0 waypoint animation_bottom_d2 animated has-text-centered">
			<span class="font-hand is-block color-white">comunicado</span>
		</h2>

		<h3 class="title mt40 mt40-mobile color-secondary waypoint animation_bottom_d3 animated"><?=$qPopup->titulo?></h3>

		<? if( $qPopup->conteudo ){ ?>
		<div class="text mt10 waypoint animation_bottom_dd2 animated"><?=$qPopup->conteudo?></div>
		<? } ?>


		<? if( !$MOBILE && $qPopup->imagem ){ ?>
		<img src="<?=HTTP_UPLOADS_IMG.$qPopup->imagem?>" class="mt20 waypoint animation_scale_d2"><br>
		<? } ?>



		<? if( $MOBILE )
		{ 
			if( $qPopup->imagem_mobile ){ ?>
			<img src="<?=HTTP_UPLOADS_IMG.$qPopup->imagem_mobile?>" class="mt20 waypoint animation_scale_d2"><br>
			<?
			} elseif( $qPopup->imagem ){ ?>
				<img src="<?=HTTP_UPLOADS_IMG.$qPopup->imagem?>" class="mt20 waypoint animation_scale_d2"><br>
			<? } ?>
		<? } ?>


		<? if( $qPopup->subtitulo ){ ?>
		<a href="<?=$qPopup->link?>" target="<?=($qPopup->destino_cta=="_self"?"":"_blank"); ?>" class="btn mt30 mb0 waypoint animation_bottom_dd2 animated"><?=$qPopup->subtitulo?></a>
		<? } ?>


		<div class="bt-close waypoint animation_bottom_dd2 animated">
			<i class="fa fa-times"></i>
		</div>
	</div>

</div>

<? } ?>