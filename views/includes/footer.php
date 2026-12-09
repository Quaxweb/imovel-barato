<?php
$pg = $_SEO["permalink"];


$menu1 = [
    [
        'alias'    => 'imoveis',       
        'permalink'=> 'imoveis-na-planta',
        'label'    => 'Buscar Imóveis'
    ],
    [
        'alias'    => 'busque-no-mapa',
        'permalink'=> 'busque-no-mapa',
        'label'    => 'Encontre no Mapa'
    ],
    [
        'alias'    => 'imoveis-lancamentos',
        'permalink'=> 'imoveis-lancamentos',
        'label'    => 'Lançamentos'
    ],
    [
        'alias'    => 'construtoras',
        'permalink'=> ['construtoras', 'construtora'],
        'label'    => 'Construtoras'
    ],
    // [
    //     'alias'    => 'descobrir',
    //     'permalink'=> 'descobrir',
    //     'label'    => 'Descobrir'
    // ],
    [
        'alias'    => 'financiamento',
        'permalink'=> 'financiamento',
        'label'    => 'Financiamento'
    ],
    [
        'alias'    => 'mapa-do-site',
        'permalink'=> 'mapa-do-site',
        'label'    => 'Mapa do site'
    ],
];




$menu2 = [
    [
        'alias'    => 'empresa',       
        'permalink'=> 'institucional',     
        'label'    => 'Sobre nós'
    ],
    [
        'alias'    => 'blog',
        'permalink'=> ['blog', 'post'],
        'label'    => 'Blog'
    ],
    [
        'alias'    => 'contato',
        'permalink'=> 'contato',
        'label'    => 'Fale Conosco'
    ],
    // [
    //     'alias'    => 'contato',
    //     'permalink'=> 'trabalhe-conosco',
    //     'label'    => 'Trabalhe Conosco'
    // ],
    [
        'alias'    => 'politica-de-privacidade',
        'permalink'=> 'politica-de-privacidade',
        'label'    => 'Política de Privacidade'
    ],
    [
        'alias'    => 'termos-de-uso',
        'permalink'=> 'termos-de-uso',
        'label'    => 'Termos de Uso'
    ],
    [
        'alias'    => 'politica-de-cookies',
        'permalink'=> 'politica-de-cookies',
        'label'    => 'Política de Cookies'
    ],
];



$menu3 = [
    [
        'alias'    => 'dashboard-index',
        'permalink'=> 'minha-conta',
        'label'    => 'Área do Anunciante'
    ],
    [
        'alias'    => 'anuncie',
        'permalink'=> 'anuncie',
        'label'    => 'Como Funciona'
    ],
    // [
    //     'alias'    => 'dashboard-meus-empreendimentos',
    //     'permalink'=> 'meus-empreendimentos',
    //     'label'    => 'Cadastrar Empreendimento'
    // ],
];


$menu4 = [
    [
        'alias'    => 'cadastro-cliente',
        'permalink'=> 'cadastro-cliente',
        'label'    => 'Entrar / Criar Conta'
    ],
    [
        'alias'    => 'dashboard-favoritos',
        'permalink'=> 'meus-favoritos',
        'label'    => 'Meus Favoritos'
    ],
];


/*
$menu[] =
    [
        'url'	   => $_param['link-trabalhe-conosco'],
        'label'    => 'Trabalhe Conosco',
        'permalink'=> '',
    ];
*/

# HIDE SECTION 'principais-buscas' IN PAGES WITH 'DASHBOARD' IN URL

$aPagesNotShowSearch = [
    'dashboard', 
    'senha', 
    'obrigado', 
    'busque-no-mapa', 
    'contato', 
    'cadastro-cliente-sucesso',
    'cadastro-cliente',
    'entrar',
    'termos-de-uso',
    'politica-de-privacidade',
    'politica-de-cookies',
    'page-404'
];

if (!array_filter($aPagesNotShowSearch, fn($item) => strpos($_SEO['alias'] ?? '', $item) !== false)) {
    include SECTIONS . 'principais-buscas.php';
}

?>

        </main>


        <footer class="is-relative" <?= $_SEO['alias'] == 'busque-no-mapa' ? 'style="display:none;"' : '' ?>>

            <div class="wrap is-relative">

                <!-- MOBILE -->
                <div class="is-hidden-tablet mb60 mb20-mobile">
                    <?=getImg('logo-direto-na-planta.svg', 'Direto na Planta', 'logo', null, null, null, '204', '33', false, 'Portal de Lançamentos Imobiliários - Direto na Planta'); ?>
                </div>
                <!-- /MOBILE -->








                <div class="columns is-mobile is-multiline is-variable is-4 mt10 mb0">

                    <div class="column is-4-tablet is-12-mobile is-order-3-mobile pr0-tablet">

                        <?=getImg('logo-direto-na-planta-full.svg', 'Direto na Planta', 'logo is-hidden-mobile', null, null, null, '255', '57', false, 'Portal de Lançamentos Imobiliários - Direto na Planta' ); ?>

                        <div class="mt70 mt30-mobile">
                            <p class="mb20 fs-16">Siga-nos nas redes sociais</p>

                            <?php include SECTIONS . "redes-sociais.php"; ?>
                        </div>

                        <!-- <p class="color-primary fs-16 mt70 mt50-mobile">
                            <strong>Liberdade para comprar e investir,</strong><br>
                            diretamente com as principais construtoras.
                        </p> -->

                        <p class="color-primary fs-16 mt70 mt50-mobile">
                            <strong>Liberdade para descobrir e acompanhar</strong><br>
                            lançamentos das principais construtoras.
                        </p>

                    </div>



                    <div class="column is-1-widescreen is-narrow-desktop is-narrow-tablet pl0-tablet pr0-tablet is-hidden-mobile"></div>




                    <div class="column is-3-tablet is-12-mobile mt5 pl80 pl15-mobile is-order-1-mobile">
                        <div class="h3">Explore o Portal</div>

                        <nav class="is-relative mt15" aria-label="Explorar">
                            <?php echo renderMenuFooter($menu1, $pg); ?>
                        </nav>
                    </div>




                    <div class="column is-2-tablet is-12-mobile mt5 is-order-2-mobile">
                        <div class="h3">Institucional</div>

                        <nav class="is-relative mt15" aria-label="Institucional">
                            <?php echo renderMenuFooter($menu2, $pg); ?>
                        </nav>
                    </div>



                    <div class="column is-2-widescreen is-3-desktop is-3-tablet is-12-mobile mt5 mt15-mobile is-order-0-mobile">
                        
                        <div class="h3">Para Anunciantes</div>
                        <nav class="is-relative mt15" aria-label="Para Anunciantes">
                            <?php echo renderMenuFooter($menu3, $pg); ?>
                        </nav>
                      
                        <div class="h3 mt0 mt30-mobile">Para Usuários</div>
                        <nav class="is-relative mt15" aria-label="Para Usuários">
                            <?php echo renderMenuFooter($menu4, $pg); ?>
                        </nav>

                    </div>

                </div>




                <div class="columns is-mobile is-multiline">
                    <div class="column is-5-widescreen is-4-desktop is-4-tablet is-12-mobile"></div>
                        
                    <div class="column is-7-widescreen is-8-desktop is-8-tablet is-12-mobile direitos has-text-centered-mobile pl80 pl15-mobile is-relative">
                        © 2026 . Direto na Planta . <br class="is-hidden-tablet">Todos os direitos reservados .
                        <a href="https://quax.com.br" target="_blank" title="QUAX - Sites & Sistemas" rel="noopener noreferrer">Desenvolvimento QUAX</a>

                        <div class="line-hor bg-primary"></div>
                    </div>
                </div>



            </div> <!-- /WRAP -->

        </footer>


    







        <?php
        if( !IS_LIGHTHOUSE )
        {
            if ( SHOW_BTN_WHATSAPP_FIXED ) include VIEWS . "includes/box-whatsapp.php";

            include SECTIONS . "cookies.php";
            //include VIEWS . "includes/bts-fixed.php";

            include VIEWS . "includes/modal-fale-conosco.php";
        ?>

        <?php } ?>

        <?php echo javascript_enqueue('home','return'); ?>

      

        <!-- INSERT CODE BODY -->
        <?php
        if( !IS_LIGHTHOUSE ) {
            echo $qConfig->incorporar_body;


            # LOADING GOOGLE MAPS API

            # LIST PAGES NEED MAP
            $aPagesLoadMap = [
                'index', 
                'imovel', 
                'imoveis-na-planta', 
                'imoveis-lancamentos',
                'imoveis-destaques',
                'busque-no-mapa',
                'meus-empreendimentos',
                ];

            # Páginas que usam mapa interativo (precisam da lib marker)
            $aPagesNeedMarker = ['imovel', 'busque-no-mapa', 'meus-empreendimentos'];

            $librariesParam = in_array($pg, $aPagesNeedMarker) ? '&libraries=marker' : '';

            if( in_array($pg, $aPagesLoadMap) )
            {
                echo '<script async defer src="https://maps.googleapis.com/maps/api/js?key='.$_param['google-maps-key'].'&loading=async&language=pt&region=br'.$librariesParam.'"></script>';
            }

        }
        ?>




    </body>
</html>