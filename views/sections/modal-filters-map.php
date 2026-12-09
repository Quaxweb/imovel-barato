<?php

// Prepare characteristics checkboxes HTML
$htmlCaracCheck_1 = getImovelItensCaracteristicasCheck(null, 'carac_imovel', 1, false, true);
$htmlCaracCheck_2 = getImovelItensCaracteristicasCheck(null, 'carac_imovel', 2, false, true);
$htmlCaracCheck_3 = getImovelItensCaracteristicasCheck(null, 'carac_imovel', 3, false, true);
$htmlCaracCheck_4 = getImovelItensCaracteristicasCheck(null, 'carac_imovel', 4, false, true);

$diferenciaisLabels = [
    'lancamentos' => 'Lançamentos',
    'valor_abaixo_mercado' => 'Ótimo preço',
    'para_investidor' => 'Para investidor',
    'alto_interesse' => 'Alto interesse',
];

$selectedDiferenciais = preg_split('/[-,]+/', (string) ($_GET['diferenciais'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
$selectedDiferenciais = array_values(array_filter(array_map('trim', $selectedDiferenciais)));
$selectedDiferenciais = array_values(array_filter($selectedDiferenciais, function ($item) use ($diferenciaisLabels) {
    return isset($diferenciaisLabels[$item]);
}));
?>

<div id="modal-filters" class="box-filters busque-no-mapa section-search mt0 <?= !$MOBILE ? 'bg-gradient' : '' ?> radius-md animation_bottom animated">
    
    <div class="modal-card has-text-left">

        <form id="form-filters-map" class="form-filters form-location pl0-mobile pr0-mobile pt0-mobile pt0-mobile" onsubmit="return false;">

            <div class="filters-modal-mobile__head is-hidden-tablet">
                <strong class="color-primary fs-22">Filtros</strong>

                <button type="button" class="bt-close-filters-mobile color-primary" aria-label="Fechar filtros">
                    <i class="fa fa-lg fa-times"></i>
                </button>
            </div>

            <div class="filters-modal-mobile__content modal-card-body">



                


                
                <div class="columns is-multiline is-variable is-2 xmb0">

                    <div class="column is-6 pb0">

                        <!-- CATEGORY -->
                        <div class="field mt0">
                            <div class="control category">
                                <input type="text" name="tipo_imovel_input" value="" placeholder="Tipo de Imóvel" class="input input-type is-aside-filter radius-sm is-clickable" readonly>

                                <div class="icon-right is-pointer-off"><i class="fa fa-angle-down fa-2x arrow-down color-primary"></i></div>


                                <div class="box-select box-type <?= !$MOBILE ? 'bg-white' : 'bg-l-gray'?> radius-md is-clipped">
                                    <div class="box-type-mobile-head is-hidden-tablet">
                                        <div class="box-type-mobile-title color-primary"> Selecionar tipos </div>

                                        <button type="button" class="icon-right bt-close-type-mobile color-primary mr5" aria-label="Fechar tipos"><i class="fa fa-lg fa-times is-block"></i></button>
                                    </div>

                                    <div class="box-select-into">
                                        <div class="box-checkboxs"> <?=getImovelCategoriasCheck('tipo_imovel'); ?> </div>
                                    </div>

                                    <div class="box-type-mobile-footer">
                                        <button type="button" class="btn is-primary w100  bt-apply-type-mobile">Continuar</button>
                                    </div>
                                </div>
                            </div>

                            <div class="list-types list-categoria mt10"></div>
                        </div>

                    </div>


                    


                    <div class="column is-6 pb0">

                        <!-- DIFFERENTIALS -->
                        <div class="field mt0">
                            <div class="control diff">
                                <input type="text" name="tipo_diferencial" value="Diferenciais" class="input input-diferenciais is-aside-filter radius-sm is-clickable" readonly>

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
                    
                    </div>






                    <div class="column is-6 pb0">

                        <!-- ESTAGIO DA OBRA -->
                        <div class="field mt0">
                            <p class="label mb0">Estágio da obra</p>

                            <div class="columns is-mobile box-checkboxs vert fs-14 mt0 mb0">
                                <div class="column is-6 pb0 pr5-tablet">
                                    <span>
                                        <input name="estagio-obra[]" id="estagio_obra_1" value="1" type="checkbox" <?php echo (isset($_GET['estagio-obra']) && in_array('1', explode('-', $_GET['estagio-obra'])) ? 'checked' : ''); ?> />
                                        <label class="fa" for="estagio_obra_1"><span><?= getImovelEstagioObra(1) ?> </span></label>
                                    </span>
                                </div>

                                <div class="column is-6 pb0 pl5">
                                    <span>
                                        <input name="estagio-obra[]" id="estagio_obra_2" value="2" type="checkbox" <?php echo (isset($_GET['estagio-obra']) && in_array('2', explode('-', $_GET['estagio-obra'])) ? 'checked' : ''); ?> />
                                        <label class="fa" for="estagio_obra_2"><span><?= getImovelEstagioObra(2) ?> </span></label>
                                    </span>
                                </div>
                            </div>
                        </div>

                    </div>



                    <div class="column is-6 pb0">

                        <!-- PRICE RANGE -->
                        <div class="field mt0">
                            <div class="columns is-mobile is-variable is-2-widescreen is-1-tablet mb0">
                                <div class="column is-6">
                                    <p class="label">Preços à partir de</p>
                                    <div class="control">
                                        <input type="text" name="preco-min" placeholder="R$ 0" class="input preco-min currency" autocomplete="off">
                                    </div>
                                </div>

                                <div class="column is-6">
                                    <p class="label">Até</p>
                                    <div class="control">
                                        <input type="text" name="preco-max" placeholder="R$ 0" class="input preco-max currency" autocomplete="off">
                                    </div>
                                </div>
                            </div>
                            <p class="msg-error-preco fs-14 color-primary is-hidden mt10">O valor máximo deve ser maior que o valor mínimo.</p>
                        </div>

                    </div>

                </div>








                <div class="columns mb0 is-variable is-4">

                    <!-- BEDROOMS -->
                    <div class="column is-4 pb5">

                        <div class="field mt0">
                            <p class="label">Quartos</p>
                            <div class="control">
                                <div class="row spacing group-btns">
                                    <?php echo renderQuantityButtons('quartos', null); ?>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- BATHROOMS -->
                    <div class="column is-4 pb5">

                        <div class="field mt0">
                            <p class="label">Banheiros</p>
                            <div class="control">
                                <div class="row spacing group-btns">
                                    <?php echo renderQuantityButtons('banheiros', null); ?>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- GARAGES -->
                    <div class="column is-4 pb5">

                        <div class="field mt0">
                            <p class="label">Vagas de garagem</p>
                            <div class="control">
                                <div class="row spacing group-btns">
                                    <?php echo renderQuantityButtons('garagens', null); ?>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>


                

                


                <!-- AREA RANGE -->
                <div class="field mt20">
                    <div class="columns is-mobile is-variable is-2 mb0">
                        <div class="column is-6">
                            <p class="label">Área útil (m²) de</p>
                            <div class="control">
                                <input type="text" name="area-min" placeholder="0 m²" class="input area area-min" autocomplete="off">
                            </div>
                        </div>

                        <div class="column is-6">
                            <p class="label">Até</p>
                            <div class="control">
                                <input type="text" name="area-max" placeholder="0 m²" class="input area area-max" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <p class="msg-error-area fs-12 color-primary is-hidden xmt10">O valor de área máxima deve ser maior que a área mínima.</p>
                </div>








                <!-- FEATURES -->

                <p class="label mb10">Características</p>

                <?php if( $htmlCaracCheck_1 ){ ?>
                <div class="field carac-imovel mt10 fs-15">
                    <div class="accor-item">
                        <div class="accor-title">
                            <span>Apartamento</span>
                            <i class="fa fa-angle-down"></i>
                        </div>

                        <?php echo $htmlCaracCheck_1; ?>
                    </div>
                </div>
                <hr class="is-dark mt10 mb10">
                <?php } ?>


                <?php if( $htmlCaracCheck_2 ){ ?>
                <div class="field carac-imovel mt10 fs-15">
                    <div class="accor-item">
                        <div class="accor-title">
                            <span>O Empreendimento</span>
                            <i class="fa fa-angle-down"></i>
                        </div>

                        <?php echo $htmlCaracCheck_2; ?>
                    </div>
                </div>
                <hr class="is-dark mt10 mb10">
                <?php } ?>


                <?php if( $htmlCaracCheck_3 ){ ?>
                <div class="field carac-imovel mt10 fs-15">
                    <div class="accor-item">
                        <div class="accor-title">
                            <span>Lazer e Esporte</span>
                            <i class="fa fa-angle-down"></i>
                        </div>

                        <?php echo $htmlCaracCheck_3; ?>
                    </div>
                </div>
                <hr class="is-dark mt10 mb10">
                <?php } ?>


                <?php if( $htmlCaracCheck_4 ){ ?>
                <div class="field carac-imovel mt10 fs-15">
                    <div class="accor-item">
                        <div class="accor-title">
                            <span>Segurança</span>
                            <i class="fa fa-angle-down"></i>
                        </div>

                        <?php echo $htmlCaracCheck_4; ?>
                    </div>
                </div>
                <hr class="is-dark mt10 mb10">
                <?php } ?>


                <!-- Hidden fields for location -->
                <input type="hidden" name="estado" id="filter-estado" value="<?=e($_GET['estado'] ?? ''); ?>">
                <input type="hidden" name="cidade" id="filter-cidade" value="<?=e($_GET['cidade'] ?? ''); ?>">
                <input type="hidden" name="bairro" id="filter-bairro">
                <input type="hidden" name="rua"    id="filter-rua">

                <input type="hidden" name="quartos"   id="filter-quartos">
                <input type="hidden" name="banheiros" id="filter-banheiros">
                <input type="hidden" name="garagens"  id="filter-garagens">

                <input type="hidden" name="caracteristicas" id="input-carac" value="">

            </div><!-- /.filters-modal-mobile__content -->


            <div class="filters-modal-mobile__foot <?= $MOBILE ? 'bg-white' : 'mt30' ?>">
                <div class="columns is-mobile is-variable is-2 mb0">
                    <div class="column pt0 pb0">
                        <div class="btn is-primary mt0 mb0 w100" onclick="BusqueMapaApp.applyFilters()">Aplicar Filtros</div>
                    </div>
                    <div class="column pt0 pb0">
                        <div class="btn mt0 mb0 w100" onclick="BusqueMapaApp.clearAllFilters()">Limpar Filtros</div>
                    </div>
                </div>
            </div>

        </form>

    </div>
</div>