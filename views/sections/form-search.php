<section class="section-search is-simple-search is-relative z-index-1 mb30 pt0 pb0">
	<div class="wrap">

        <div class="columns">
            <div class="column is-12 pt30 pb30 pt40-mobile is-relative">

                <div class="bg bg-primary"></div>

                <form autocomplete="off" aria-label="Formulário de busca de imóveis" class="form-location is-relative">
                    <div class="columns is-vcentered is-mobile is-multiline">

                        <div class="column is-narrow-tablet is-10-mobile pr10-mobile title-search">
                            <h3 class="color-white mb0">Encontre o seu imóvel</h3>
                        </div>

                        <div class="column is-2-mobile is-hidden-tablet has-text-right pt5">
                            <i class="fa fa-2x fa-chevron-down color-white bt-open-down"></i>
                        </div>

                        

                        <div class="column is-4-tablet is-12-mobile is-relative pt0-mobile pb10-mobile">

                            <div class="control has-icons-right is-relative">
                                <input 
                                    type="text" 
                                    name="localizacao" 
                                    placeholder="Digite bairro, rua ou cidade" 
                                    class="input-location radius-sm" 
                                    id="input-location-autocomplete" 
                                    autocomplete="off" 
                                    data-value=""
                                    <?= $MOBILE ? 'readonly' : '' ?>
                                >

                                <span class="icon is-right icon-search is-active"> <?php echo get_svg_search(); ?> </span>
                                <span class="icon-right bt-close"><?php echo get_svg_close(); ?></span>
                            </div>

                            <div class="form-error animation_bottom"><i class="fa fa-exclamation-circle" ></i> Informe uma localização</div>



                            <div class="box-select box-location bg-l-gray radius-md is-clipped">

                                <div class="box-location-mobile-head is-hidden-tablet">
                                    <div class="box-location-mobile-title color-primary"> Selecionar localização </div>

                                    <button type="button" class="icon-right bt-close-mobile color-primary mr5" aria-label="Fechar localização"><i class="fa fa-lg fa-times is-block"></i></button>
                                </div>

                                <div class="box-location-mobile-search is-hidden-tablet">
                                    <div class="control has-icons-right is-relative">
                                        <input
                                            type="text"
                                            name="location_mobile_input"
                                            placeholder="Digite bairro, rua ou cidade"
                                            class="input-location input-location-mobile radius-sm"
                                            id="input-location-autocomplete-mobile"
                                            autocomplete="off"
                                            data-value=""
                                        >

                                        <span class="icon is-right icon-search-mobile"> <?php echo get_svg_search(); ?> </span>
                                    </div>
                                </div>

                                <div class="box-select-into">

                                    <div class="my-location color-primary mt10 mb15 ml5 ml0-mobile is-clickable">
                                        <i class="fa fa-lg fa-map-marker mr5"></i> Próximo a mim
                                    </div>


                                    <ul class="autocomplete-results location-results" id="location-results">
                                        <?php include INCLUDES . 'location-most-searched.php'; ?>
                                    </ul>

                                </div>
                            </div>

                        </div>



                        <div class="column is-3-tablet is-12-mobile is-relative pr0 pr12-mobile pt0-mobile">

                            <div class="is-relative">
                                <input type="text" name="tipo_imovel_input" value="Tipo de Imóvel" class="input-type radius-sm is-clickable color-d-gray" readonly aria-label="Tipo de Imóvel">

                                <div class="icon-right is-pointer-off"><i class="fa fa-angle-down fa-2x arrow-down color-primary"></i></div>
                            </div>

                            <div class="count-cat animation_bottom">+0</div>

                            <div class="box-select box-type bg-l-gray radius-md is-clipped">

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



                        <input type="hidden" name="userLat"  value="" id="input-userLat">
                        <input type="hidden" name="userLon"  value="" id="input-userLon">


                        <div class="column is-narrow-tablet is-12-mobile has-text-centered-mobile pl20 pl12-mobile pb0-mobile pt0-mobile">
                            <?php
                                renderBtn([
                                    'href'      => route('imoveis'),
                                    'class'     => 'btn is-secondary is-hover-white mt0 mb0 w100-mobile',
                                    'id'        => 'btn-search',
                                    'data_text' => 'Buscar',
                                    'text'      => 'Buscar'
                                ]);
                            ?>
                        </div>
                    </div>
                </form>

            </div>
        </div>

	</div>
</section>