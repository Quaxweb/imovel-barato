<div class="<?=$classCol?> card-container">
    <a href="<?=$LINK?>"  target="_blank"  title="<?= e($rs->titulo); ?>"
        class="card-imovel card-imovel--vertical <?= $classDestaque ?? ''; ?>" 
        data-imovel-id="<?= (int) $rs->id; ?>"<?php if (empty($disableCardImpressionTracking)) : ?> 
        data-track-imovel-card="1"<?php endif; ?>
        rel="noopener" >
        <figure class="is-relative is-clipped radius-md box-img-imovel">
            <?=$tagsHtml?>
            <?=$slidesHtml?>
            <?=$figureMetaHtml?>
        </figure>

        <div class="box-text mt20 pl10 pr10">
            <?=$caracteristicasHtml?>

            <h3 class="title-card mt10 mt0-tablet mt0-mobile mb10 mb15-mobile color-d-gray"><?=$rs->titulo; ?></h3>

            <?=$enderecoHtml?>

            <p class="mt15 mt5-tablet mt5-mobile mb0 fs-16 color-primary has-text-weight-bold"><?=$rs->empreendimento; ?></p>
            <p class="mt0 mb0 fs-14 color-d-gray"><?=$rs->construtora_nome; ?></p>

            <div class="columns is-mobile is-align-items-flex-end mt0 mb10-mobile">
                <div class="column is-narrow pr5 pb5-tablet"><p class="fs-14">A partir de</p></div>
                <div class="column pl5 pb5-tablet pb10-mobile">
                    <p class="card-price fs-18 has-text-weight-bold color-primary">R$ <?=moeda($rs->preco); ?></p>
                </div>
            </div>

            <?php $hideCardButtons      = $hideCardButtons ?? false; ?>
            <?php $showFavoritoFooter   = $showFavoritoFooter ?? false; ?>

            <?php if ($showFavoritoFooter) : ?>

            <div class="favorite-card-footer mt10">
                <span>Favoritado em: <?= e((string) ($favoritadoEmDisplay ?? '')); ?></span>
                <div class="bt-remove-favorito radius-md bg-l-gray" data-imovel-id="<?= (int) $rs->id; ?>"><i class="fa fa-trash mr5"></i> Excluir</div>
            </div>


            <?php elseif (!$hideCardButtons) : ?>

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

            <?php endif; ?>
        </div>
    </a>
</div>
