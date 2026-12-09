<?php

$LINK = route('imovel', ['permalink' => $rs->permalink, 'id_imovel' => $rs->id]);

# BUSCAR IMAGENS: Usar cache se disponível (otimização N+1), senão fazer query tradicional
if (isset($imagesEmpCache)) {
    $cacheKeyImovel = 'imovel_' . (int) ($rs->id ?? 0);

    if (isset($imagesEmpCache[$cacheKeyImovel])) {
        $IMGS = $imagesEmpCache[$cacheKeyImovel];
    } elseif (isset($imagesEmpCache[$rs->id_empreendimento])) {
        $IMGS = $imagesEmpCache[$rs->id_empreendimento];
    }
}

if (isset($IMGS)) {

    // Reordenar para que a imagem de capa do imóvel fique primeiro.
    $capaRaw = trim((string) ($rs->imagem_capa ?? ''));
    $capaId = ctype_digit($capaRaw) ? (int) $capaRaw : 0;
    if ($capaId > 0 && is_array($IMGS)) {
        $capaIdx = null;
        foreach ($IMGS as $idx => $img) {
            if ((int) ($img->id ?? 0) === $capaId) {
                $capaIdx = $idx;
                break;
            }
        }
        if ($capaIdx !== null && $capaIdx > 0) {
            $capaImg = array_splice($IMGS, $capaIdx, 1);
            array_unshift($IMGS, $capaImg[0]);
        }
    } elseif ($capaRaw !== '' && is_array($IMGS)) {
        $capaIdx = null;
        foreach ($IMGS as $idx => $img) {
            if (trim((string) ($img->arquivo ?? '')) === $capaRaw) {
                $capaIdx = $idx;
                break;
            }
        }
        if ($capaIdx !== null && $capaIdx > 0) {
            $capaImg = array_splice($IMGS, $capaIdx, 1);
            array_unshift($IMGS, $capaImg[0]);
        }
    }
} else {
    $IMGS = getImovelImagens($rs->id_empreendimento, 5, (int) $rs->id);
}


$hideCardFavoriteIcon = $hideCardFavoriteIcon ?? false;

# PROCESSES COMMON DATA
$tagsHtml 			 = renderCardTags($rs);
$caracteristicasHtml = renderCardCaracteristicas($rs, $layout, $hideCardFavoriteIcon);
$enderecoHtml 		 = renderCardEndereco($rs, $cidadesCache ?? null);
$slidesHtml 		 = renderCardSlides($IMGS, $rs->titulo);

?>

<div class="<?=$classCol?>">
    <a href="<?=$LINK?>"  class="card-imovel card-imovel--vertical">
        <figure class="is-relative is-clipped radius-md box-img-imovel">
            <?=$tagsHtml?>
            <?=$slidesHtml?>
        </figure>

        <div class="box-text mt20 pl10 pr10">
            <?=$caracteristicasHtml?>

            <h2 class="mt15 mb10 color-d-gray"><?=getImovelCategoria($rs->categoria) . ' na planta para compra'; ?></h2>
            
            <?=$enderecoHtml?>

            <h3 class="mt15 mb0 fs-16 color-primary has-text-weight-bold"><?=$rs->empreendimento; ?></h3>
            <h4 class="mt0 mb0 fs-14 color-d-gray"><?=$rs->construtora_nome; ?></h4>

            <div class="columns is-align-items-flex-end mt0">
                <div class="column is-narrow pr5"><p class="fs-14">A partir de</p></div>
                <div class="column pl5"><p class="fs-18 has-text-weight-bold color-primary">R$ <?=moeda($rs->preco); ?></p></div>
            </div>


            <!-- <div class="favorite-card-footer mt10">
                <span>Favoritado em: <?= e((string) ($favoritadoEmDisplay ?? '')); ?></span>
                <div class="bt-remove-favorito radius-md bg-l-gray" data-imovel-id="<?= (int) $rs->id; ?>"><i class="fa fa-trash mr5"></i> Excluir</div>
            </div> -->

            <div class="has-text-right">
                <?php
                renderBtn([
                    'href'  => '',
                    'text'  => 'Editar',
                    'class' => 'is-primary xmt0 mb0',
                    'icon'  => 'edit',
                ]);
                
                renderBtn([
                    'href'  => '',
                    'text'  => 'Visualizar',
                    'class' => 'xmt0 mb0 ml10',
                    'icon'  => 'external-link',
                ]);
                ?>
            </div>
        </div>
    </a>
</div>
