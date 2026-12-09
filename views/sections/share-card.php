<?php
$shareCardData = is_array($shareCardData ?? null) ? $shareCardData : [];
$shareCardSource = $shareCardData['item'] ?? null;

if (!$shareCardSource && isset($qImovel) && is_object($qImovel)) {
	$shareCardSource = $qImovel;
} elseif (!$shareCardSource && isset($rs) && is_object($rs)) {
	$shareCardSource = $rs;
} elseif (!$shareCardSource && isset($imovel) && is_object($imovel)) {
	$shareCardSource = $imovel;
}

$shareCardTitle = trim((string) ($shareCardData['title'] ?? ''));
$shareCardCategory = trim((string) ($shareCardData['categoria'] ?? ''));

if ($shareCardCategory === '' && isset($categoriaImovel) && is_string($categoriaImovel)) {
	$shareCardCategory = trim((string) $categoriaImovel);
}

if ($shareCardCategory === '' && is_object($shareCardSource) && isset($shareCardSource->categoria)) {
	$shareCardCategory = trim((string) getImovelCategoria($shareCardSource->categoria));
}

if ($shareCardTitle === '' && is_object($shareCardSource)) {
	$shareCardTitle = trim((string) ($shareCardSource->titulo ?? ''));
}

if ($shareCardTitle === '') {
	$shareCardTitle = 'Imóvel';
}

$shareCardTitleParts = [];
if (defined('TITLE_SHORT') && TITLE_SHORT !== '') {
	$shareCardTitleParts[] = TITLE_SHORT;
}

if ($shareCardCategory !== '') {
	$shareCardTitleParts[] = $shareCardCategory;
}

$shareCardTitleParts[] = $shareCardTitle;
$shareCardTitle = implode(' - ', array_filter($shareCardTitleParts, static function ($value) {
	return trim((string) $value) !== '';
}));

$shareCardLink = trim((string) ($shareCardData['link'] ?? ($LINK ?? '')));
if ($shareCardLink === '' && is_object($shareCardSource) && !empty($shareCardSource->permalink) && !empty($shareCardSource->id) && function_exists('route')) {
	$shareCardLink = route('imovel', ['permalink' => $shareCardSource->permalink, 'id_imovel' => $shareCardSource->id]);
}

if ($shareCardLink === '') {
	$shareCardLink = '#';
}
?>
<div class="box-share-into radius-md bg-primary color-white is-clipped is-flex is-align-items-center gp25">
    <span>Compartilhar</span>

	<button data-link="<?= e($shareCardLink); ?>" class="bt-copy-link" title="Copiar link">
		<i class="fa fa-copy"></i> 
	</button>

	<button class="bt-link" data-link="https://api.whatsapp.com/send?text=<?= urlencode($shareCardTitle); ?>+-+<?= e($shareCardLink); ?>" title="Compartilhar no WhatsApp">
		<i class="fa fa-whatsapp"></i>
	</button>

	<button class="bt-link" data-link="https://x.com/intent/tweet?text=<?= urlencode($shareCardTitle); ?>&url=<?= e($shareCardLink); ?>" title="Compartilhar no X">
		<svg viewBox="0 0 24 24" class="is-block" width="20px" height="20px"><g><path fill="#FFF" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"></path></g></svg>
	</button>

    <button class="bt-link" data-link="https://www.facebook.com/sharer/sharer.php?u=<?= e($shareCardLink); ?>" title="Compartilhar no Facebook">
		<i class="fa fa-facebook"></i> 
	</button>

    <button class="bt-close-share-card ml30 ml10-mobile" title="Fechar">
        <?php echo get_svg_close('#FFF'); ?>
    </button>
</div>
