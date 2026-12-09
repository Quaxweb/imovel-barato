<?php get_header(); ?>


<section class="pt30 pt0-mobile marginTopHead">
	
    <div class="wrap is-relative pt10">

        <div class="line-top"></div>


        <h1 class="mt20 mt30-mobile">Mapa do site</h1>


		<div class="columns mt40 mb40 mt20-mobile">
            <?php foreach ($mapaDoSite as $coluna) : ?>
            <div class="column is-12">

                <h2 class="small mt20 mb0"><?= e($coluna['titulo']); ?></h2>
                <hr class="mb20">

                <div class="columns is-multiline">
                    <?php foreach ($coluna['cidades'] as $cidade) : ?>
                    <div class="column is-6-tablet is-12-mobile pt0 pb0">
                        <div class="accor-item">
                            <div class="accor-title box-special is-justify-content-space-between">
                                <div><?= e($cidade['label']); ?></div>
                                <i class="fa fa-angle-down"></i>
                            </div>

                            <div class="accor-ask ml20 fs-16 color-d-gray">
                                <?php if (!empty($cidade['bairros'])) : ?>
                                    <?php foreach ($cidade['bairros'] as $bairro) : ?>
                                        <div class="mb15">
                                            <a href="<?= e($bairro['url']); ?>" class="is-block mb10"><i class="fa fa-angle-right color-primary mr5"></i> Imóveis na planta no bairro <?= e($bairro['label']); ?></a>

                                            <?php if (!empty($bairro['categorias'])) : ?>
                                                <?php foreach ($bairro['categorias'] as $categoria) : ?>
                                                    <a href="<?= e($categoria['url']); ?>" class="is-block mb10 pl20"><i class="fa fa-angle-right color-primary mr5"></i> <?= e($categoria['label']); ?> na planta no bairro <?= e($bairro['label']); ?></a>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <a href="<?= e($cidade['url']); ?>" class="is-block mb10"><i class="fa fa-angle-right color-primary mr5"></i> Ver imóveis em <?= e($cidade['cidade']); ?></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

            </div>
            <?php endforeach; ?>
        </div>



		<hr class="mb0-mobile">

	</div>
</section>


<?php get_footer(); ?>