<?php

$permalinkEntidade = trim((string) ($rs->construtora_permalink ?? ($permalinkCorretor ?? ($_GET['permalink'] ?? ''))));
$aliasRotaEmpreendimento = $routeEmpreendimentoAlias ?? 'construtora-emp-anuncios';
$parametrosRota = [
	'permalink' => $permalinkEntidade,
	'perma_emp' => $rs->permalink,
];
if ($aliasRotaEmpreendimento === 'corretor-emp-anuncios') {
	$parametrosRota['id'] = (int) ($qCorretor->id ?? 0);
}
$LINK = route($aliasRotaEmpreendimento, $parametrosRota);
$nomeConstrutora = trim((string) ($rs->construtora_nome ?? (isset($qConstrutora) ? $qConstrutora->nome_fantasia : '')));

$IMGS = getImovelImagens((int) $rs->id, 5);

# BUSCAR IMAGENS: Usar cache se disponível (otimização N+1), senão fazer query tradicional
if (isset($imagesEmpCache) && isset($imagesEmpCache[$rs->id])) {
    $IMGS = $imagesEmpCache[$rs->id];
} else {
    $IMGS = getImovelImagens($rs->id, 5);
}

$slidesHtml = renderCardSlides($IMGS, $rs->titulo);

?>
<div class="column is-4-tablet is-12-mobile mb40">
	<a href="<?=$LINK?>" class="card-empreendimento card-imovel card-imovel--vertical">
		<figure class="is-clipped radius-md bg-white">
			<?=$slidesHtml?>
		</figure>

		<div class="box-text pl10 pr10 mt15">
			<h2 class="fs-18 mt0 mb5 color-root"><?= e($rs->titulo); ?></h2>

			<?php if ($nomeConstrutora !== '') : ?>
				<p class="fs-14 color-d-gray mb5"><strong><?= e($nomeConstrutora); ?></strong></p>
			<?php endif; ?>

			<address class="mt10">
				<p class="fs-14 color-d-gray mb5"><?= e($rs->bairro); ?></p>
				<p class="fs-14 color-d-gray mb0"><?= e(get_cidade_nome($rs->cidade)) . ' - ' . strtoupper(e($rs->estado)); ?></p>
			</address>

			<?php
			renderBtn([
				'href'  =>  $LINK,
				'elm'   => 'div',
				'text'  => 'Ver anúncios',
				'class' => 'is-primary mt20 mb0',
			]);
			?>
		</div>
	</a>
</div>