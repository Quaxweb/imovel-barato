<?php

$tipoImovelSelecionado = $_GET['tipo_imovel'] ?? $_GET['categoria'] ?? null;

// Prepare characteristics checkboxes HTML
$htmlCaracCheck_1 = getImovelItensCaracteristicasCheck( $_GET["carac"] ?? null , 'carac_imovel', 1, false);
$htmlCaracCheck_2 = getImovelItensCaracteristicasCheck( $_GET["carac"] ?? null , 'carac_imovel', 2, false);
$htmlCaracCheck_3 = getImovelItensCaracteristicasCheck( $_GET["carac"] ?? null , 'carac_imovel', 3, false);
$htmlCaracCheck_4 = getImovelItensCaracteristicasCheck( $_GET["carac"] ?? null , 'carac_imovel', 4, false);


add_javascript([
    'jquery.maskMoney.min.js',
	'filters-sidebar-imoveis.js', 
]);
?>

<aside class="box-filters section-search mt0 mb20-mobile">

    <div class="is-flex is-justify-content-space-between is-align-items-center mb20 is-hidden-mobile">
        <h3 class="mb0 color-primary has-text-weight-bold">Filtros</h3>

        <div class="btn-limpar-filtros-sidebar fs-14 color-primary is-clickable" role="button" aria-label="Limpar filtros" title="Limpar filtros">
            <i class="fa fa-trash-o mr5"></i>Limpar filtros
        </div>
    </div>

    <form class="form-filters form-location bg-gradient" method="GET" action="<?=route('imoveis'); ?>">

        <p class="fs-20 is-hidden-mobile">Imóveis em</p>

        <div class="field mt10 mt0-mobile is-relative mb0-mobile">

            <div class="control has-icons-left control-location">
                <label for="input-location-autocomplete" class="sr-only">Localização</label>
                <input 
                    type="text" 
                    name="localizacao" 
                    placeholder="<?=($addressComplete ? $addressComplete : 'Digite bairro, rua ou cidade'); ?>" 
                    class="pl35 pr40 pl30-mobile pr25-mobile input-location radius-sm" 
                    id="input-location-autocomplete" 
                    autocomplete="off" 
                    data-value=""
                    data-estado="<?=$_GET["estado"];?>"
                    data-cidade="<?=$_GET["cidade"];?>"
                    data-bairro="<?=$_GET["bairro"];?>"
                    data-rua="<?=$_GET["rua"];?>"
                >

                <span class="icon is-left"> <i class="fa fa-search color-primary"></i> </span>
                <span class="icon-right bt-close <?=(!empty($_GET["cidade"]) ? 'is-active' : ''); ?>" ><?php echo get_svg_close(); ?></span>
            </div>




            <!-- ONLY MOBILE -->

            <div class="btn is-primary w100 mt0 mb0 btn-open-filters is-hidden-tablet">
                <i class="fa fa-tasks"></i> Filtros
                <span class="btn-open-filters__count bg-white color-primary is-hidden"></span>
            </div>

            <!-- /ONLY MOBILE -->




            <div class="box-select box-location <?= $MOBILE ? 'bg-l-gray' : 'bg-white' ?> radius-md is-clipped">

                <div class="box-location-mobile-head is-hidden-tablet">
                    <div class="box-location-mobile-title color-primary"> Selecionar localização </div>

                    <button type="button" class="icon-right bt-close-mobile color-primary mr5"><i class="fa fa-lg fa-times is-block"></i></button>
                </div>

                <div class="box-location-mobile-search is-hidden-tablet">
                    <div class="control has-icons-right is-relative">
                        <label for="input-location-autocomplete-mobile" class="sr-only">Localização</label>
                        <input
                            type="text"
                            name="location_mobile_input"
                            placeholder="Digite bairro, rua ou cidade"
                            class="input-location input-location-mobile radius-sm pr25"
                            id="input-location-autocomplete-mobile"
                            autocomplete="off"
                            data-value=""
                        >

                        <span class="icon is-right icon-search-mobile"> <?php echo get_svg_search(); ?> </span>
                    </div>
                </div>


                <div class="box-select-into">
                    <div class="my-location color-primary mt10 mb15 ml0 is-clickable is-hidden-tablet" role="button" aria-label="Próximo a mim">
                        <i class="fa fa-lg fa-map-marker mr5"></i> Próximo a mim
                    </div>

                    <ul class="autocomplete-results location-results" id="location-results">
                        <?php include INCLUDES . 'location-most-searched.php'; ?>
                    </ul>
                </div>
            </div>

        </div>

        <div class="my-location mt10 ml5 fs-16 is-clickable is-hidden-mobile" aria-label="Próximo a mim" role="button">
            <i class="fa fa-map-marker mr5 color-primary"></i> Próximo a mim
        </div>


        





        <div class="filters-modal-mobile">

            <div class="filters-modal-mobile__head is-hidden-tablet">
                <strong class="color-primary fs-22">Filtros</strong>

                <button type="button" class="bt-close-filters-mobile color-primary" aria-label="Fechar filtros">
                    <i class="fa fa-lg fa-times"></i>
                </button>
            </div>





            <div class="filters-modal-mobile__content">

                <!-- CATEGORY -->

                <div class="field mt10-mobile">
                    <div class="control category">
                        <input type="text" name="tipo_imovel_input" value="Tipo de Imóvel" class="input input-type is-aside-filter radius-sm is-clickable" readonly aria-label="Tipo de Imóvel">

                        <div class="icon-right is-pointer-off"><i class="fa fa-angle-down fa-2x arrow-down color-primary"></i></div>

                        <div class="box-select box-type <?= !$MOBILE ? 'bg-white' : 'bg-l-gray'?> radius-md is-clipped">
                            <div class="box-type-mobile-head is-hidden-tablet">
                                <div class="box-type-mobile-title color-primary"> Selecionar tipos </div>

                                <button type="button" class="icon-right bt-close-type-mobile color-primary mr5" aria-label="Fechar tipos"><i class="fa fa-lg fa-times is-block"></i></button>
                            </div>

                            <div class="box-select-into">
                                <div class="box-checkboxs"> <?=getImovelCategoriasCheck('tipo_imovel', $tipoImovelSelecionado); ?> </div>
                            </div>

                            <div class="box-type-mobile-footer">
                                <button type="button" class="btn is-primary w100  bt-apply-type-mobile">Continuar</button>
                            </div>
                        </div>
                    </div>

                    <div class="list-types list-categoria mt10">
                        <?php

                        $selectedCategories = preg_split('/[,-]+/', (string) $tipoImovelSelecionado, -1, PREG_SPLIT_NO_EMPTY);

                        foreach ($selectedCategories as $catId) {
                            if ($catId) {
                                $catData = getImovelCategoria($catId);
                                if ($catData) {

                                    echo '<div class="tag" data-value="' . $catId . '">
                                        <span class="type">' . $catData . '</span>
                                        <span class="bt-remove"><i class="fa fa-times-circle"></i></span>
                                    </div>';
                                }
                            }
                        }
                        ?>
                    </div>
                </div>

                





                <!-- DIFFERENTIALS -->
                <?php
                $diferenciaisLabels = [
                    // 'destaques' => 'Destaques',
                    'lancamentos' => 'Lançamentos',
                    'valor_abaixo_mercado' => 'Ótimo preço',
                    'para_investidor' => 'Para investidor',
                    'alto_interesse'  => 'Alto interesse',
                ];

                $selectedDiferenciais = preg_split('/[-,]+/', (string) ($_GET['diferenciais'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
                $selectedDiferenciais = array_values(array_filter(array_map('trim', $selectedDiferenciais)));
                $selectedDiferenciais = array_values(array_filter($selectedDiferenciais, function ($item) use ($diferenciaisLabels) {
                    return isset($diferenciaisLabels[$item]);
                }));
                $countDiferenciais = count($selectedDiferenciais ?? []);
                ?>

                <div class="field mt10">
                    <div class="control diff">
                        <input type="text" name="tipo_diferencial" value="Diferenciais" class="input input-diferenciais is-aside-filter radius-sm is-clickable" readonly aria-label="Diferenciais">

                        <div class="icon-right is-pointer-off"><i class="fa fa-angle-down fa-2x arrow-down-diferenciais color-primary"></i></div>

                        <div class="box-select box-diferenciais bg-white radius-md is-clipped">
                            <div class="box-select-into">
                                <div class="box-checkboxs"><?= getImovelDiferenciaisCheck('diferenciais', $_GET['diferenciais'] ?? null); ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="list-types list-diferenciais mt10 <?= !empty($selectedDiferenciais) ? 'is-active' : ''; ?>">
                        <?php foreach ($selectedDiferenciais as $diferencial) : ?>
                            <div class="tag" data-value="<?= e($diferencial); ?>">
                                <span class="type"><?= e($diferenciaisLabels[$diferencial]); ?></span>
                                <span class="bt-remove"><i class="fa fa-times-circle"></i></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>










                <!-- ESTAGIO DA OBRA -->

                <div class="field mt10">
                    <p class="label mb0">Estágio da obra</p>

                    <div class="columns is-mobile is-multiline box-checkboxs vert <?= $MOBILE ? 'fs-12' : 'fs-14'?> mb0 estagio-obra">
                        <div class="column is-4 pb0 pr0">
                            <span>
                                <input name="estagio-obra[]" id="estagio_obra_1" value="1" type="checkbox" <?php echo (isset($_GET["estagio-obra"]) && in_array('1', explode('-', $_GET["estagio-obra"])) ? 'checked' : ''); ?> />
                                <label class="fa" for="estagio_obra_1"><span><?= getImovelEstagioObra(1) ?> </span></label>
                            </span>
                        </div>

                        <div class="column is-4 pb0 pl10 pr0">
                            <span>
                                <input name="estagio-obra[]" id="estagio_obra_2" value="2" type="checkbox" <?php echo (isset($_GET["estagio-obra"]) && in_array('2', explode('-', $_GET["estagio-obra"])) ? 'checked' : ''); ?> />
                                <label class="fa" for="estagio_obra_2"><span><?= getImovelEstagioObra(2) ?> </span></label>
                            </span>
                        </div>

                        <div class="column is-4 pb0 pl10 pr0">
                            <span>
                                <input name="estagio-obra[]" id="estagio_obra_3" value="3" type="checkbox" <?php echo (isset($_GET["estagio-obra"]) && in_array('3', explode('-', $_GET["estagio-obra"])) ? 'checked' : ''); ?> />
                                <label class="fa" for="estagio_obra_3"><span><?= getImovelEstagioObra(3) ?> </span></label>
                            </span>
                        </div>
                    </div>
                    
                </div>  




                <!-- PRICE RANGE -->

                <div class="field mt10">
                    <div class="columns is-mobile is-variable is-2-widescreen is-1-tablet mb0">
                        <div class="column is-6">
                            <label for="preco-min" class="label">Preços à partir de</label>
                            <div class="control">
                                <input type="text" name="preco-min" id="preco-min" placeholder="R$ 0" class="input preco-min currency" value="<?=$_GET["preco-min"];?>" autocomplete="off">
                            </div>
                        </div>

                        <div class="column is-6">
                            <label for="preco-max" class="label">Até</label>
                            <div class="control">
                                <input type="text" name="preco-max" id="preco-max" placeholder="R$ 0" class="input preco-max currency" value="<?=$_GET["preco-max"];?>" autocomplete="off">
                            </div>
                        </div>
                    </div>

                    <p class="msg-error-preco fs-14 color-primary is-hidden animation_bottom"> O valor máximo deve ser maior que o valor mínimo. </p>
                </div>





            
                

                <!-- BEDROOMS -->

                <div class="field mt10">
                    <p class="label">Quartos</p>
                    <div class="control">
                        <div class="row spacing group-btns">
                            <?php echo renderQuantityButtons('quartos', $_GET["quartos"] ?? null); ?>
                        </div>
                    </div>
                </div>


                <!-- BATHROOMS -->

                <div class="field mt20">
                    <p class="label">Banheiros</p>
                    <div class="control">
                        <div class="row spacing group-btns">
                            <?php echo renderQuantityButtons('banheiros', $_GET["banheiros"] ?? null); ?>
                        </div>
                    </div>
                </div>


                <!-- GARAGES -->

                <div class="field mt20">
                    <p class="label">Vagas de garagem</p>
                    <div class="control">
                        <div class="row spacing group-btns">
                            <?php echo renderQuantityButtons('garagens', $_GET["garagens"] ?? null); ?>
                        </div>
                    </div>
                </div>


                










                <!-- AREA RANGE -->

                <div class="field">
                    <div class="columns is-mobile is-variable is-2 mb0">
                        <div class="column is-6">
                            <label for="area-min" class="label">Área útil (m²) de</label>
                            <div class="control">
                                <input type="text" name="area-min" id="area-min" placeholder="0 m²" class="input area area-min" value="<?=$_GET["area-min"];?>" autocomplete="off">
                            </div>
                        </div>

                        <div class="column is-6">
                            <label for="area-max" class="label">Até</label>
                            <div class="control">
                                <input type="text" name="area-max" id="area-max" placeholder="0 m²" class="input area area-max" value="<?=$_GET["area-max"];?>" autocomplete="off">
                            </div>
                        </div>
                    </div>

                    <p class="msg-error-area fs-14 color-primary is-hidden animation_bottom"> O valor máximo deve ser maior que o valor mínimo. </p>
                </div>








                

                <!-- FEATURES -->

                <?php if( $htmlCaracCheck_1 ){ ?>
                <hr class="is-dark mt20 mb25">
                <div class="field carac-imovel mt15 fs-15">
                    <p class="label">O Apartamento</p>
                    <?php echo $htmlCaracCheck_1; ?>
                </div>
                <?php } ?>
            

                <?php if( $htmlCaracCheck_2 ){ ?>
                <hr class="is-dark mt20 mb25">
                <div class="field carac-imovel mt15 fs-15">
                    <p class="label">O Empreendimento</p>
                    <?php echo $htmlCaracCheck_2; ?>
                </div>
                <?php } ?>


                <?php if( $htmlCaracCheck_3 ){ ?>
                <hr class="is-dark mt20 mb25">
                <div class="field carac-imovel mt15 fs-15">
                    <p class="label">Lazer e Esporte</p>
                    <?php echo $htmlCaracCheck_3; ?>
                </div>
                <?php } ?>


                <?php if( $htmlCaracCheck_4 ){ ?>
                <hr class="is-dark mt20 mb25">
                <div class="field carac-imovel mt15 fs-15">
                    <p class="label">Segurança</p>
                    <?php echo $htmlCaracCheck_4; ?>
                </div>
                <?php } ?>


            </div>


            <div class="filters-modal-mobile__foot bg-white">
                <div class="columns is-mobile is-variable is-2 mb0 mt0">
                    <div class="column pt0 pb0">
                        <?php
                        renderBtn([
                            'elm'   => "button",
                            'type'  => 'button',
                            'text'  => 'Aplicar Filtros',
                            'class' => 'btn-search-filters is-primary w100 mt0 mb0 is-hidden-tablet',
                            'id'    => 'btn-search-filters',
                        ]);
                        ?>
                    </div>
                    <div class="column pt0 pb0">
                        <?php
                        renderBtn([
                            'elm'   => "button",
                            'type'  => 'button',
                            'text'  => 'Limpar',
                            'class' => 'btn-limpar-filtros-sidebar w100 mt0 mb0 is-hidden-tablet',
                        ]);
                        ?>
                    </div>
                </div>
            </div>

        </div>




        <input type="hidden" name="carac" id="input-carac" value="<?=$_GET["carac"];?>">

        <input type="hidden" name="quartos"      id="input-quartos"      value="<?=$_GET["quartos"] ?? '';?>" >
        <input type="hidden" name="banheiros"    id="input-banheiros"    value="<?=$_GET["banheiros"] ?? '';?>" >
        <input type="hidden" name="garagens"     id="input-garagens"     value="<?=$_GET["garagens"] ?? '';?>" >
        <input type="hidden" name="estagio_obra" id="input-estagio-obra" value="<?=$_GET["estagio_obra"] ?? '';?>" >
        <input type="hidden" name="destaque"     id="input-destaque"     value="<?=(($_SEO['alias'] ?? '') === 'imoveis-destaques' || (!empty($_GET['destaque']) && (int) $_GET['destaque'] === 1)) ? 1 : ''; ?>" >

        <input type="hidden" name="page"         id="input-page"         value="<?=$_GET["page"] ?? 1;?>" >

    </form>


</aside>