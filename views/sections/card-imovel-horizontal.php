<?php
// $idPlano = (int) ($rs->id_plano ?? 0);

// $planCardStyles = [
//     1 => ['border' => '#6c757d'],
//     2 => ['border' => '#2980b9'],
//     3 => ['border' => '#27ae60'],
//     4 => ['border' => '#f39c12'],
//     5 => ['border' => '#ff2c50'],
// ];

// $planStyle = $planCardStyles[$idPlano] ?? ['border' => '#9aa5b1'];
?>

<div class="<?=$classCol?> mb40">
    <a href="<?=$LINK?>"  target="_blank" title="<?= e($rs->titulo); ?>" 
        class="card-imovel card-imovel--horizontal <?= $classDestaque ?? ''; ?>" 
        data-imovel-id="<?= (int) $rs->id; ?>"  <?= empty($disableCardImpressionTracking) ? 'data-track-imovel-card="1"' : ''; ?>
        rel="noopener"
    >
        <div class="columns is-mobile is-gapless is-multiline">
            
            <div class="column is-6-widescreen is-12-desktop is-12-tablet is-12-mobile">
                <figure class="is-relative is-clipped radius-md box-img-imovel">
                    <?=$tagsHtml?>
                    <?=$slidesHtml?>
                    <?=$figureMetaHtml?>
                </figure>
            </div>

            <div class="column is-6-widescreen is-12-desktop is-12-tablet is-12-mobile mt20-tablet mt15-mobile">
                <div class="box-text pl25 pl10-tablet pl10-mobile pr10-mobile">

                    <div class="fs-14 is-flex gp25 is-relative">
                        <?php $isFavorito = isClienteImovelFavorito((int) $rs->id); ?>
                        <div class="bt-favorite color-primary <?= $isFavorito ? 'is-active' : ''; ?>" data-imovel-id="<?= (int) $rs->id; ?>" title="Adicionar aos favoritos"><i class="fa fa-lg <?= $isFavorito ? 'fa-heart' : 'fa-heart-o'; ?>"></i></div>
                        <div class="bt-share color-d-gray" title="Compartilhar"><i class="fa fa-lg fa-share"></i></div>

                        <div class="box-share-float animation_bottom">
                            <?php include SECTIONS . 'share-card.php'; ?>
                        </div>
                    </div>

                    <h2 class="mt8 mb15 color-d-gray <?=$isDestaque ? 'pr15' : ''; ?>"><?=$rs->titulo; ?></h2>

                    <?=$enderecoHtml?>

                    <h3 class="mt10 fs-16 mb0 color-primary has-text-weight-bold"><?=$rs->empreendimento; ?></h3>
                    <h4 class="mt0 fs-14 mb5 color-d-gray"><?=$rs->construtora_nome; ?></h4>
                    
                    
                    
                    

                    <div class="columns is-mobile is-align-items-flex-end mt0 mb0">
                        <div class="column is-narrow pr5"><p class="fs-14">A partir de</p></div>
                        <div class="column pl5"><p class="fs-18 has-text-weight-bold color-primary">R$ <?=moeda($rs->preco); ?></p></div>
                    </div>

                    <?=$caracteristicasHtml?>

                    <?php
                    renderBtn([
                        'href'  => '',
                        'elm'   => 'div',
                        'text'  => 'Enviar mensagem',
                        'class' => 'is-gray mt0 mb0 bt-fale-conosco',
                        'attrs' => [
                            'data-imovel-id'     => (int) $rs->id,
                            'data-imovel-titulo' => e($rs->titulo),
                            'data-imovel-link'   => e($LINK),
                        ],
                    ]);
                    
                    renderBtn([
                        'href'  => '',
                        'elm'   => 'div',
                        'text'  => 'Detalhes',
                        'class' => 'is-primary mt0 mb0 ml10',
                    ]);
                    ?>
                </div>
            </div>

        </div>
    </a>
</div>

<hr class="mb40">