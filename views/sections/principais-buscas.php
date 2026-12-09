<?php
$principaisBuscas = getPrincipaisBuscas();
?>

<?php if ( !empty($principaisBuscas) ): ?>
<section class="section-keywords pt30 pt80-mobile">
    <div class="wrap is-relative pb5">

        <h2 class="mb0">Principais buscas</h2>


        <div class="columns is-multiline fs-16 mt30 mt20-tablet mt20-mobile">
            <?php foreach ($principaisBuscas as $busca): 

                $url = HTTP . '/' . $busca['url_completa'];
                
                $displayText = $busca['label_full'] ?? $busca['text'] ?? '';
            ?>
                <div class="column is-4 pt10-mobile pb0">
                    <a href="<?= e($url) ?>" title="<?= e($displayText); ?>"><?= e($displayText); ?></a>
                </div>
            <?php endforeach; ?>
        </div>


        <div class="is-relative mt50">
            <div class="line-hor"></div>
        </div>

    </div>
</section>
<?php endif; ?>
