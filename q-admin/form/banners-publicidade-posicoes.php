<?php
require __DIR__ . '/../config.php';
require_once APP_MODELS . 'BannerPublicidade.php';


# HEADERS
$_header['titulo'] = 'Posições dos Banners de Publicidade';
$_header['icon']   = 'picture-o';


get_header_gestor();
get_barra_header();
?>


<div id="buttons">
    <div class="pull-left"></div>
    <div class="pull-right">
        <?php
        btn_add('banners-publicidade.php');
        btn_back('banners-publicidade.php');
        ?>
    </div>
</div>

<br>

<?php echo buildBannerPosicoesVisualHtml(); ?>


<?php get_footer_gestor(); ?>
