<?php

    $LINK = !empty($homeConstrutoraCard)
        ? route('construtora', ['permalink' => $rs->permalink])
        : ((int) ($rs->tipo_construtora ?? 0) === 1
            ? route('corretor', ['permalink' => clean_string((string) $rs->nome_anunciante), 'id' => $rs->id_corretor])
            : route('construtora', ['permalink' => $rs->permalink]));


    if( $rs->logotipo ){
		$IMG_HTML = getImg($rs->logotipo, $rs->nome_fantasia, '', HTTP_UPLOADS_IMG, ROOT_UPLOADS_IMG, null, null, null, true);
    }else{
		$IMG_HTML = getImg('no-image.jpg', $rs->nome_fantasia, '', null, null, null, null, null, true);
    }

?>
<a href="<?=$LINK?>" class="card-construtora">

	<figure class="is-clipped radius-md bg-white">
		<?= $IMG_HTML; ?>
	</figure>


	<div class="box-text pl10 pr10">
		<h3 class="fs-16 mt25 mb10 has-text-weight-semibold color-root"><?= e($rs->nome_fantasia); ?></h3>

		<!-- <address>
			<p class="fs-16 color-d-gray"><?php // echo e(get_cidade_nome($rs->cidade)) . ' - ' . strtoupper(e($rs->uf)); ?></p>
		</address> -->

		<?php
			renderBtn([
				'href'  =>  $LINK,
				'elm'   => 'div',
				'text'  => 'Conheça',
				'class' => 'is-small-mobile mt15 mb0',
			]);
		?>
	</div>

</a>