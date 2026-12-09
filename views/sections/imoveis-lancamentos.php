<?php
$qImoveisLancamentos = getImoveisLancamentos(40);

# PRELOAD IMAGES EMP IN RESULTS - BEST PERFORMANCE (LIMIT 5 IMAGES EMP)
$empreendimentosIds = array_unique(array_column((array)$qImoveisLancamentos, 'id_empreendimento'));

$imagesEmpCacheLancamentos = preloadImagensImoveis($empreendimentosIds, 5, $qImoveisLancamentos);

// Salva cache geral e substitui temporariamente para os cards desta seção
$savedImagesEmpCache = isset($imagesEmpCache) ? $imagesEmpCache : null;
$imagesEmpCache = $imagesEmpCacheLancamentos;

?>

<section class="section-imoveis is-relative z-index-0">
    <div class="wrap is-relative">

        <h2 class="mb10">Novos lançamentos</h2>
        <p class="fs-20 fs-20-mobile">Empreendimentos recém-lançados<br class="is-hidden-tablet"> na região</p>


        <div class="swiper slide-imoveis swiper-imoveis mt50 mt30-tablet mt20-mobile mb90">
			
	 		<div class="swiper-wrapper">
                <?php foreach ($qImoveisLancamentos as $rs) { 
                    echo '<div class="swiper-slide">';
                    include SECTIONS . 'card-imovel.php';
                    echo '</div>';
                } ?>
			</div>


            <div class="swiper-button-prev outer-prev"></div>
	 		<div class="swiper-button-next outer-next"></div>
            <div class="swiper-scrollbar"></div>


            <?php
            if (count($qImoveisLancamentos ?? []) > 0) {
                if ($MOBILE || count($qImoveisLancamentos ?? []) > 3) {
                    renderBtn([
                        'href'   => route('imoveis-lancamentos'),
                        'text'   => 'Ver todos',
                        'class'  => 'is-primary btn-all mt0 mb0',
                        'target' => '_blank',
                        'attrs'  => ['rel' => 'noopener']
                    ]);
                }
            }
            ?>

		</div>

    </div>
</section>
<?php
// Restaura o cache geral que foi salvo antes de sobrescrever
if ($savedImagesEmpCache !== null) {
    $imagesEmpCache = $savedImagesEmpCache;
}
?>