<?php
$miniCardClass = trim((string) ($miniCardClass ?? ''));
$miniCardLink = (string) ($miniCardLink ?? '#');
$miniCardTitle = (string) ($miniCardTitle ?? '');
$miniCardSubtitle = (string) ($miniCardSubtitle ?? '');
$miniCardMeta = (string) ($miniCardMeta ?? '');
$miniCardPrice = (string) ($miniCardPrice ?? '');
$miniCardBadgeIcon = (string) ($miniCardBadgeIcon ?? 'heart');
$miniCardThumbUrl = (string) ($miniCardThumbUrl ?? '');
$miniCardThumbPlaceholderIcon = (string) ($miniCardThumbPlaceholderIcon ?? 'building-o');
?>
<a class="favorito-mini-card<?= $miniCardClass !== '' ? ' ' . e($miniCardClass) : ''; ?>" href="<?= e($miniCardLink); ?>">
    <div class="left">
        <span class="badge"><i class="fa fa-<?= e($miniCardBadgeIcon); ?>"></i></span>
    </div>

    <div class="thumb">
        <?php if ($miniCardThumbUrl !== '') : ?>
            <img src="<?= e($miniCardThumbUrl); ?>" alt="" loading="lazy">
        <?php else : ?>
            <span class="thumb-placeholder"><i class="fa fa-<?= e($miniCardThumbPlaceholderIcon); ?>"></i></span>
        <?php endif; ?>
    </div>

    <div class="right">
        <strong><?= e($miniCardTitle); ?></strong>
        <?php if ($miniCardSubtitle !== '') : ?>
            <span><?= e($miniCardSubtitle); ?></span>
        <?php endif; ?>
        <?php if ($miniCardMeta !== '') : ?>
            <span class="meta"><?= e($miniCardMeta); ?></span>
        <?php endif; ?>
    </div>

    <div class="price"><?= e($miniCardPrice); ?></div>
</a>


