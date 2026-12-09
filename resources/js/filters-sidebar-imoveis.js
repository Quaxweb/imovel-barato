var countResultsImoveis = 0;

// Guarda title e description originais da página para restaurar quando remover filtros
var originalPageTitle       = document.title || '';
var originalMetaDescription = '';
(function() {
    var metaDesc = document.querySelector('meta[name="description"]');
    if (metaDesc) {
        originalMetaDescription = metaDesc.getAttribute('content') || '';
    }
})();

jQuery.easing.easeInOutCubic = function (p) {
    return p < 0.5
        ? 4 * p * p * p
        : 1 - Math.pow(-2 * p + 2, 3) / 2;
};

jQuery(document).ready(function($)
{
    function isMobileFiltersLayout() {
        return typeof IS_MOBILE !== 'undefined' && !!IS_MOBILE;
    }

    function getAppliedFiltersCount() {
        const filterData = collectCurrentFilterData();
        let count = 0;

        // console.log('Filter Data:', filterData);

        ['tipo_imovel', 'diferenciais', 'caracteristicas', 'estagio-obra'].forEach(function(field) {
            const value = String(filterData[field] || '').trim();

            if (value) {
                count += value.split('-').filter(Boolean).length;
            }
        });

        ['preco-min', 'preco-max', 'area-min', 'area-max', 'quartos', 'banheiros', 'garagens'].forEach(function(field) {
            if (String(filterData[field] || '').trim()) {
                count += 1;
            }
        });


        return count;
    }

    function updateMobileFiltersButtonCount() {
        const $button = $('section.section-imoveis .btn-open-filters').first();
        const $count = $button.find('.btn-open-filters__count');

        if ($button.length === 0 || $count.length === 0) {
            return;
        }

        if (!isMobileFiltersLayout()) {
            $count.addClass('is-hidden').text('');
            return;
        }

        const total = getAppliedFiltersCount();

        if (total > 0) {
            $count.text(total > 99 ? '99+' : String(total)).removeClass('is-hidden');
        } else {
            $count.addClass('is-hidden').text('');
        }
    }

    function openMobileFiltersModal() {
        const $modal = $('section.section-imoveis .filters-modal-mobile');

        if ($modal.length === 0) {
            return;
        }

        $modal.addClass('is-active').attr('aria-hidden', 'false');
        $('body').addClass('filters-mobile-open');
    }

    function closeMobileFiltersModal() {
        const $modal = $('section.section-imoveis .filters-modal-mobile');

        if ($modal.length === 0) {
            return;
        }

        $modal.removeClass('is-active').attr('aria-hidden', 'true');
        $('body').removeClass('filters-mobile-open');
    }

    function applyMobileFilters() {
        closeMobileFiltersModal();
        updateMobileFiltersButtonCount();

        if (typeof window.filterImoveis === 'function') {
            window.filterImoveis();
        }
    }

    function closeTypeBox() {
        const $boxType = $('aside.box-filters .box-type');
        const $arrowDown = $('aside.box-filters .arrow-down');

        $boxType.removeClass('is-active');
        $arrowDown.removeClass('is-active');
    }

    $('aside.box-filters .count-cat').remove();

    function closeDifferentialsBox() {
        const $boxDifferentials = $('aside.box-filters .box-diferenciais');
        const $arrowDownDifferentials = $('aside.box-filters .arrow-down-diferenciais');

        $boxDifferentials.removeClass('is-active');
        $arrowDownDifferentials.removeClass('is-active');
    }
    
    // SET MASK
    $(".currency").maskMoney({
        prefix:"R$ ", 
        thousands:".",
        precision: 0,
    });

    $(".area").maskMoney({
        prefix:"", 
        thousands:".",
        precision: 0,
    });

    


    //const $searchFormLocation = $('aside.box-filters .form-location');



    // CHECKBOX TYPE CHANGE SIDEBAR FILTER
    $('aside.box-filters .box-type .box-select-into .box-checkboxs input[type="checkbox"]').on('change', function() {
        const $checkbox = $(this);
        const $item = $checkbox.closest('.item');
        const text 	= $item.find('label span').text();
        const value = $checkbox.val();

        // ADD OR REMOVE ACTIVE CLASS
        if ($checkbox.is(':checked')) {
            $item.addClass('is-active');
            addTypeTag(value, text);
        } else {
            $item.removeClass('is-active');
            removeTypeTag(value);
        }

        // CALL FILTER AFTER CHANGE
        callFilter();

        // CLOSE BOX AFTER OPTION CHANGE
        closeTypeBox();
    });

    $('aside.box-filters .input-diferenciais').on('click', function() {
        const $box = $('aside.box-filters .box-diferenciais');
        const $arrow = $('aside.box-filters .arrow-down-diferenciais');

        $box.toggleClass('is-active');
        $arrow.toggleClass('is-active');
    });

    $('aside.box-filters .box-diferenciais .box-select-into .box-checkboxs input[type="checkbox"]').on('change', function() {
        const $checkbox = $(this);
        const $item = $checkbox.closest('.item');
        const text = String($checkbox.data('text') || '').trim();
        const value = $checkbox.val();
        const $checkedBoxes = $('aside.box-filters .box-diferenciais .box-checkboxs input[type="checkbox"]:checked');
        const checkedCount = $checkedBoxes.length;
        const $countDifferentials = $('aside.box-filters .count-diferenciais');

        if ($checkbox.is(':checked')) {
            $item.addClass('is-active');
            addDifferentialTag(value, text);
        } else {
            $item.removeClass('is-active');
            removeDifferentialTag(value);
        }

        if (checkedCount > 1) {
            $countDifferentials.addClass('is-active').text('+' + (checkedCount - 1));
        } else {
            $countDifferentials.removeClass('is-active').text('');
        }

        callFilter();
        closeDifferentialsBox();
    });

    function addDifferentialTag(value, text) {
        const $list = $('aside.box-filters .list-diferenciais');

        if ($list.find(`[data-value="${value}"]`).length > 0) {
            return;
        }

        const tagHtml = `
            <div class="tag" data-value="${value}">
                <span class="type">${text}</span>
                <span class="bt-remove"><i class="fa fa-times-circle"></i></span>
            </div>
        `;

        $list.append(tagHtml);

        if ($list.find('.tag').length > 0) {
            $list.addClass('is-active');
        }
    }

    function removeDifferentialTag(value) {
        const $list = $('aside.box-filters .list-diferenciais');
        $list.find(`[data-value="${value}"]`).remove();

        if ($list.find('.tag').length === 0) {
            $list.removeClass('is-active');
        }
    }

    $(document).on('click', 'aside.box-filters .list-diferenciais .tag .bt-remove', function(e) {
        e.preventDefault();
        e.stopPropagation();

        const $tag  = $(this).closest('.tag');
        const value = $tag.data('value');
        const $list = $('aside.box-filters .list-diferenciais');

        const $checkbox = $(`aside.box-filters .box-diferenciais .box-checkboxs input[type="checkbox"][value="${value}"]`);
        $checkbox.prop('checked', false);
        $checkbox.closest('.item').removeClass('is-active');
        $tag.remove();

        if ($list.find('.tag').length === 0) {
            $list.removeClass('is-active');
        }

        const remainingChecked = $('aside.box-filters .box-diferenciais .box-checkboxs input[type="checkbox"]:checked').length;
        const $countDifferentials = $('aside.box-filters .count-diferenciais');
        if (remainingChecked > 1) {
            $countDifferentials.addClass('is-active').text('+' + (remainingChecked - 1));
        } else {
            $countDifferentials.removeClass('is-active').text('');
        }

        callFilter();
    });

    // CLOSE TYPE BOX WHEN CLICKING OUTSIDE IT
    $(document).on('click', function(e) {
        const $target = $(e.target);

        if (
            $target.closest('aside.box-filters .input-type').length > 0 ||
            $target.closest('aside.box-filters .box-type').length > 0 ||
            $target.closest('aside.box-filters .input-diferenciais').length > 0 ||
            $target.closest('aside.box-filters .box-diferenciais').length > 0
        ) {
            return;
        }

        closeTypeBox();
        closeDifferentialsBox();
    });


    // ADD TYPE TAG
    function addTypeTag(value, text) {
        const $listTypes = $('aside.box-filters .list-categoria');
        
        // Verifica se a tag já existe
        if ($listTypes.find(`[data-value="${value}"]`).length > 0) {
            return;
        }

        const tagHtml = `
            <div class="tag" data-value="${value}">
                <span class="type">${text}</span>
                <span class="bt-remove"><i class="fa fa-times-circle"></i></span>
            </div>
        `;

        $listTypes.append(tagHtml);
        
        // Adiciona classe is-active se houver conteúdo
        if ($listTypes.find('.tag').length > 0) {
            $listTypes.addClass('is-active');
        }
    }

    function collectFilterValues(selector) {
        const values = [];

        $(selector + ' input[type="checkbox"]:checked').each(function() {
            values.push($(this).val());
        });

        return values;
    }


    // REMOVE TYPE TAG
    function removeTypeTag(value) {
        const $listTypes = $('aside.box-filters .list-categoria');
        $listTypes.find(`[data-value="${value}"]`).remove();
        
        // Remove classe is-active se estiver vazio
        if ($listTypes.find('.tag').length === 0) {
            $listTypes.removeClass('is-active');
        }
    }


    // REMOVE TYPE TAG ON CLICK X
    $(document).on('click', 'aside.box-filters .list-categoria .tag .bt-remove', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const $tag  = $(this).closest('.tag');
        const value = $tag.data('value');

        const $listTypes = $('aside.box-filters .list-categoria');

        // Desmarcar checkbox correspondente
        const $checkbox = $(`aside.box-filters .box-checkboxs input[type="checkbox"][value="${value}"]`);
        $checkbox.prop('checked', false);
        
        // Remover classe is-active do item
        $checkbox.closest('.item').removeClass('is-active');
        
        // Remover tag
        $tag.remove();

        // Remove classe is-active se estiver vazio
        if ($listTypes.find('.tag').length === 0) {
            $listTypes.removeClass('is-active');
        }

        // CALL FILTER AFTER REMOVE
        callFilter();
    });



    // CHECK IF PRICE MAX IS GREATER THAN PRICE MIN
	$('aside.box-filters .input.preco-min, aside.box-filters .input.preco-max').on('blur keypress', function(e) {
		// Se for keypress, só executa se for Enter (código 13)
		if (e.type === 'keypress' && e.which !== 13) {
			return;
		}

		// Se for Enter, remove o foco do campo
		if (e.type === 'keypress' && e.which === 13) {
			$(this).blur();
			return;
		}

		const $minInput = $('aside.box-filters .input.preco-min');
		const $maxInput = $('aside.box-filters .input.preco-max');
		const $errorMsg = $('aside.box-filters .msg-error-preco');
		const minValue  = parseInt($minInput.val().replace(/\D/g, '')) || 0;
		const maxValue  = parseInt($maxInput.val().replace(/\D/g, '')) || 0;

		if (maxValue > 0 && maxValue < minValue) {
			$errorMsg.removeClass('is-hidden');
		} else {
			$errorMsg.addClass('is-hidden');
			// CALL FILTER IF VALUES ARE VALID
			callFilter();
		}
	});


	// CHECK IF AREA MAX IS GREATER THAN AREA MIN
	$('aside.box-filters .input.area-min, aside.box-filters .input.area-max').on('blur keypress', function(e) {
		// Se for keypress, só executa se for Enter (código 13)
		if (e.type === 'keypress' && e.which !== 13) {
			return;
		}

		// Se for Enter, remove o foco do campo
		if (e.type === 'keypress' && e.which === 13) {
			$(this).blur();
			return;
		}

		const $minInput = $('aside.box-filters .input.area-min');
		const $maxInput = $('aside.box-filters .input.area-max');
		const $errorMsg = $('aside.box-filters .msg-error-area');
		const minValue  = parseInt($minInput.val().replace(/\D/g, '')) || 0;
		const maxValue  = parseInt($maxInput.val().replace(/\D/g, '')) || 0;

		if (maxValue > 0 && maxValue < minValue) {
			$errorMsg.removeClass('is-hidden');
		} else {
			$errorMsg.addClass('is-hidden');
			// CALL FILTER IF VALUES ARE VALID
			callFilter();
		}
	});


    // SET ACTIVE BTNS GROUP
    $(document).on('click', 'aside.box-filters .group-btns .button', function(e) {
		e.preventDefault();
		const $btn  = $(this);
		const name  = $btn.data('name');
		const value = $btn.data('value');

		// CHECK IF BUTTON IS ALREADY ACTIVE (TOGGLE)
		if ($btn.hasClass('is-active')) {
			// TURN OFF - REMOVE ACTIVE CLASS
			$btn.removeClass('is-active');
			// CLEAR HIDDEN INPUT VALUE
			$(`#input-${name}`).val('');
		} else {
			// TURN ON - SET VALUE TO HIDDEN INPUT
			$(`#input-${name}`).val(value);
			
			// REMOVE ACTIVE CLASS FROM ALL BUTTONS WITH THE SAME NAME
			$btn.siblings(`button[data-name="${name}"]`).removeClass('is-active');
			
			// ADD ACTIVE CLASS TO CLICKED BUTTON
			$btn.addClass('is-active');
		}

		// CALL FILTER AFTER CHANGE
		callFilter();
	});



    
    // CHECKBOX ESTAGIO-OBRA CHANGE SIDEBAR FILTER
    $('aside.box-filters input[name="estagio-obra[]"]').on('change', function(e) {
        
        // GET ALL CHECKED ESTAGIO-OBRA
        const estagioValues = [];
        $('aside.box-filters input[name="estagio-obra[]"]:checked').each(function() {
            estagioValues.push($(this).val());
        });

        // UPDATE INPUT WITH VALUES SEPARATED BY -
        $('#input-estagio-obra').val(estagioValues.join('-'));

        // CALL FILTER AFTER CHANGE
        callFilter();
    });



    // CHECKBOX CHARACTERISTICS CHANGE SIDEBAR FILTER
    $('aside.box-filters .carac-imovel input[type="checkbox"]').on('change', function(e) {

        // GET ALL CHECKED CARACTERISTICAS
        const selectedValues = [];
        $('aside.box-filters .carac-imovel input[type="checkbox"]:checked').each(function() {
            selectedValues.push($(this).val());
        });

        // UPDATE INPUT WITH VALUES SEPARATED BY +
        $('#input-carac').val(selectedValues.join('-'));

        // CALL FILTER AFTER CHANGE
        callFilter();
    });




    // PAGINATION CHANGE BY NUMBERS
    $(document).on('click', '.list-imoveis .pagination a.pagination-link', function(e) {
        e.preventDefault();

        const page = $(this).data('page');
        $('#input-page').val(page);

        // SET ACTIVE CLASS
        $('.list-imoveis .pagination a.pagination-link').removeClass('is-active');
        $(this).addClass('is-active');

        // CALL FILTER AFTER CHANGE
        callFilter();
    });


    // PAGINATION PREVIOUS BUTTON
    $(document).on('click', '.list-imoveis .pagination a.pagination-previous:not(.is-pointer-off)', function(e) {
        e.preventDefault();

        const currentPage = parseInt($('#input-page').val()) || 1;
        const prevPage = Math.max(1, currentPage - 1);
        
        $('#input-page').val(prevPage);

        // SET ACTIVE CLASS ON THE NEW PAGE NUMBER
        $('.list-imoveis .pagination a.pagination-link').removeClass('is-active');
        $(`.list-imoveis .pagination a.pagination-link[data-page="${prevPage}"]`).addClass('is-active');

        // CALL FILTER AFTER CHANGE
        callFilter();
    });


    // PAGINATION NEXT BUTTON
    $(document).on('click', '.list-imoveis .pagination a.pagination-next:not(.is-pointer-off)', function(e) {
        e.preventDefault();

        const currentPage = parseInt($('#input-page').val()) || 1;
        const nextPage = currentPage + 1;
        
        $('#input-page').val(nextPage);

        // SET ACTIVE CLASS ON THE NEW PAGE NUMBER
        $('.list-imoveis .pagination a.pagination-link').removeClass('is-active');
        $(`.list-imoveis .pagination a.pagination-link[data-page="${nextPage}"]`).addClass('is-active');

        // CALL FILTER AFTER CHANGE
        callFilter();
    });



    // ORDER CHANGE
    $('.list-imoveis .ordenacao').on('change', function() {
        if (isMobileFiltersLayout()) {
            if (typeof window.filterImoveis === 'function') {
                window.filterImoveis();
            }
            return;
        }

        // CALL FILTER AFTER CHANGE
        callFilter();
    });




    function formatCurrencyBr(value) {
        const amount = parseInt(value, 10) || 0;

        if (amount <= 0) {
            return '';
        }

        return 'R$ ' + amount.toLocaleString('pt-BR');
    }


    function collectCurrentFilterData(locationData = null) {
        const tipos_imovel = [];
        const categoriasTexto = [];
        const $checkedBoxes = $('aside.box-filters .box-type .box-select-into .box-checkboxs input[type="checkbox"]:checked');

        $checkedBoxes.each(function() {
            tipos_imovel.push($(this).val());

            const text = $(this).closest('.item').find('label span').text().trim();
            if (text) {
                categoriasTexto.push(text);
            }
        });

        const caracteristicas = [];
        $('aside.box-filters .carac-imovel input[type="checkbox"]:checked').each(function() {
            const label = $(this).closest('span').find('label span').text().trim();
            if (label) {
                caracteristicas.push(label);
            }
        });

        const filterData = {
            tipo_imovel:       tipos_imovel.join('-'),
            categoriasTexto:   categoriasTexto,
            diferenciais:      collectFilterValues('aside.box-filters .box-diferenciais').join('-'),
            'preco-min':       $('aside.box-filters .input.preco-min').val().replace(/\D/g, ''),
            'preco-max':       $('aside.box-filters .input.preco-max').val().replace(/\D/g, ''),
            'area-min':        $('aside.box-filters .input.area-min').val().replace(/\D/g, ''),
            'area-max':        $('aside.box-filters .input.area-max').val().replace(/\D/g, ''),
            quartos:           $('#input-quartos').val() || '',
            banheiros:         $('#input-banheiros').val() || '',
            garagens:          $('#input-garagens').val() || '',
            caracteristicas:   $('#input-carac').val() || '',
            caracteristicasTxt: caracteristicas,
            'estagio-obra':    $('#input-estagio-obra').val() || '',
            destaque:          $('#input-destaque').val() || '',
            page:              $('#input-page').val() || '',
            ordem:             $('.ordenacao').val() || '',
            url:               ''
        };

        if (locationData) {
            if (locationData.estado) filterData.estado = locationData.estado;
            if (locationData.cidade) filterData.cidade = locationData.cidade;
            if (locationData.bairro) filterData.bairro = locationData.bairro;
            if (locationData.rua)    filterData.rua = locationData.rua;
            else if (locationData.q) filterData.rua = locationData.q;
        } else {
            const $input = $('#input-location-autocomplete');

            if ($input.length > 0) {
                filterData.estado = $input.attr('data-estado') || '';
                filterData.cidade = $input.attr('data-cidade') || '';
                filterData.bairro = $input.attr('data-bairro') || '';
                filterData.rua    = $input.attr('data-rua') || '';
            }
        }

        return filterData;
    }


    function formatLocationToken(value) {
        const text = String(value || '').trim();

        if (!text) {
            return '';
        }

        if (text.length <= 2) {
            return text.toUpperCase();
        }

        return text
            .replace(/[-_]+/g, ' ')
            .toLowerCase()
            .replace(/\b\w/g, function(char) {
                return char.toUpperCase();
            });
    }


    function getFriendlyLocationText(filterData) {
        const $input = $('#input-location-autocomplete');
        const inputValue  = String($input.val() || '').trim();
        const placeholder = String($input.attr('placeholder') || '').trim();

        if (inputValue && inputValue.toLowerCase() !== 'digite bairro, rua ou cidade') {
            return inputValue;
        }

        if (placeholder && placeholder.toLowerCase() !== 'digite bairro, rua ou cidade') {
            return placeholder;
        }

        const locationParts = [];

        if (filterData.rua) {
            locationParts.push(formatLocationToken(filterData.rua));
        } else if (filterData.bairro) {
            locationParts.push(formatLocationToken(filterData.bairro));
        }

        if (filterData.cidade) {
            locationParts.push(formatLocationToken(filterData.cidade));
        }

        if (filterData.estado) {
            locationParts.push(formatLocationToken(filterData.estado));
        }

        return locationParts.join(', ');
    }


    function buildAlertaResumo(filterData) {
        const result = {
            tipo: 'Todos os imóveis',
            localizacao: 'Nenhuma informação definida',
            preco: 'Nenhuma informação definida',
            qbv: 'Nenhuma informação definida',
            caracteristicas: 'Nenhuma informação definida',
            hasLocation: false
        };

        if (Array.isArray(filterData.categoriasTexto) && filterData.categoriasTexto.length > 0) {
            result.tipo = filterData.categoriasTexto.join(', ');
        }

        const hasNormalizedLocation = [filterData.rua, filterData.bairro, filterData.cidade, filterData.estado]
            .map(function(item) { return String(item || '').trim(); })
            .filter(Boolean)
            .length > 0;

        const friendlyLocation = getFriendlyLocationText(filterData);

        if (hasNormalizedLocation && friendlyLocation) {
            result.localizacao = friendlyLocation;
            result.hasLocation = true;
        } else {
            result.localizacao = 'Não é possível criar um alerta sem definir uma localização';
        }

        const precoMin = parseInt(filterData['preco-min'], 10) || 0;
        const precoMax = parseInt(filterData['preco-max'], 10) || 0;

        if (precoMin > 0 || precoMax > 0) {
            if (precoMin > 0 && precoMax > 0) {
                result.preco = 'De ' + formatCurrencyBr(precoMin) + ' até ' + formatCurrencyBr(precoMax);
            } else if (precoMin > 0) {
                result.preco = 'A partir de ' + formatCurrencyBr(precoMin);
            } else {
                result.preco = 'Até ' + formatCurrencyBr(precoMax);
            }
        }

        const qbvPartes = [];

        if (parseInt(filterData.quartos, 10) > 0) {
            qbvPartes.push(filterData.quartos + ' quarto(s)');
        }

        if (parseInt(filterData.banheiros, 10) > 0) {
            qbvPartes.push(filterData.banheiros + ' banheiro(s)');
        }

        if (parseInt(filterData.garagens, 10) > 0) {
            qbvPartes.push(filterData.garagens + ' vaga(s)');
        }

        if (qbvPartes.length > 0) {
            result.qbv = qbvPartes.join(' | ');
        }

        if (Array.isArray(filterData.caracteristicasTxt) && filterData.caracteristicasTxt.length > 0) {
            result.caracteristicas = filterData.caracteristicasTxt.join(', ');
        }

        return result;
    }


    function setAlertaModalData(filterData) {
        const resumo = buildAlertaResumo(filterData);
        const $modal = $('#modal-alerta-imoveis');
        const $btnCriar = $modal.find('.bt-criar-alerta-imoveis');

        $('#alerta-resumo-tipo').text(resumo.tipo);

        $('#alerta-resumo-localizacao')
            .text(resumo.localizacao)
            .toggleClass('is-invalid', !resumo.hasLocation);

        $('#alerta-resumo-preco').text(resumo.preco);
        $('#alerta-resumo-qbv').text(resumo.qbv);
        $('#alerta-resumo-carac').text(resumo.caracteristicas);

        $btnCriar.prop('disabled', !resumo.hasLocation);
        $btnCriar.data('filter-data', filterData);
    }


    function openAlertaModal() {
        const filterData = collectCurrentFilterData();
        setAlertaModalData(filterData);

        $('#modal-alerta-imoveis').addClass('is-active').attr('aria-hidden', 'false');
    }


    function closeAlertaModal() {
        $('#modal-alerta-imoveis').removeClass('is-active').attr('aria-hidden', 'true');
    }


    $(document).on('click', '.bt-open-alerta-imoveis', function(e) {
        e.preventDefault();
        openAlertaModal();
    });


    $(document).on('click', '.bt-close-alerta-imoveis', function(e) {
        e.preventDefault();
        closeAlertaModal();
    });


    $(document).on('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAlertaModal();
        }
    });


    $(document).on('click', '.bt-criar-alerta-imoveis', function(e) {
        e.preventDefault();

        const $btn = $(this);
        const csrfToken = String($btn.data('csrf-token') || '').trim();
        const filterData = $btn.data('filter-data') || collectCurrentFilterData();
        const resumo = buildAlertaResumo(filterData);

        if (!IS_CLIENT_LOGGED) {
            closeAlertaModal();
            openBoxEntrar();
            return;
        }

        if (!resumo.hasLocation) {
            msgAlert('Não é possível criar um alerta sem definir uma localização.', 'warning');
            return;
        }

        if (!csrfToken) {
            msgAlert('Sessão inválida. Atualize a página e tente novamente.', 'warning');
            return;
        }

        if ($btn.data('loading') === true) {
            return;
        }

        const payload = {
            csrf_token: csrfToken,
            tipo_imovel: filterData.tipo_imovel || filterData.categoria || '',
            estado: filterData.estado || '',
            cidade: filterData.cidade || '',
            bairro: filterData.bairro || '',
            rua: filterData.rua || '',
            preco_min: filterData['preco-min'] || '',
            preco_max: filterData['preco-max'] || '',
            quartos_min: filterData.quartos || '',
            banheiros_min: filterData.banheiros || '',
            garagens_min: filterData.garagens || '',
            caracteristicas: filterData.caracteristicas || '',
            nome_alerta: resumo.localizacao
        };

        $btn.data('loading', true).prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: SERVICES + 'cliente-alerta-create.php',
            dataType: 'json',
            data: payload,
            success: function(response) {
                if (response && response.status === '1') {
                    closeAlertaModal();
                    msgAlert(response.message || 'Alerta criado com sucesso.', 'success');
                    return;
                }

                if (response && response.require_login === '1') {
                    closeAlertaModal();
                    openBoxEntrar();
                    return;
                }

                msgAlert((response && response.message) ? response.message : 'Não foi possível criar o alerta.', 'error');
            },
            error: function(xhr, status) {
                let message = 'Erro ao criar alerta. Tente novamente.';

                if (status === 'timeout') {
                    message = 'A requisição demorou muito. Tente novamente.';
                } else if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                } else if (xhr && xhr.status >= 500) {
                    message = 'Erro no servidor. Tente novamente mais tarde.';
                }

                msgAlert(message, 'error');
            },
            complete: function() {
                $btn.data('loading', false);

                const latestFilterData = collectCurrentFilterData();
                const latestResumo = buildAlertaResumo(latestFilterData);
                $btn.prop('disabled', !latestResumo.hasLocation);
            }
        });
    });




    /**
     * Limpa todos os filtros do sidebar e recarrega os imóveis
     */
    function clearAllFilters() {
        const $form = $('aside.box-filters form');

        // Limpar inputs de texto de localização
        $form.find('input[type="text"]').each(function() {
            if ($(this).attr('name') === 'tipo_imovel_input') {
                $(this).val('Tipo de Imóvel');
            } else if ($(this).attr('name') === 'tipo_diferencial') {
                $(this).val('Diferenciais');
            } else {
                $(this).val('');
            }
        });

        // Limpar inputs hidden
        $form.find('input[type="hidden"]').each(function() {
            const name = $(this).attr('name');
            // Preservar destaque e page (serão resetados abaixo)
            if (name !== 'destaque') {
                $(this).val('');
            }
        });
        $('#input-page').val(1);

        // Desmarcar checkboxes e remover is-active
        $form.find('input[type="checkbox"]').prop('checked', false).closest('.item').removeClass('is-active');

        // Remover tags de categoria e diferenciais
        $('aside.box-filters .list-categoria').html('').removeClass('is-active');
        $('aside.box-filters .list-diferenciais').html('').removeClass('is-active');

        // Remover is-active dos botões de quantidade
        $('aside.box-filters .group-btns .button').removeClass('is-active');

        // Limpar data-value do input de localização
        $('#input-location-autocomplete')
            .val('')
            .attr('placeholder', 'Digite bairro, rua ou cidade')
            .removeAttr('data-estado')
            .removeAttr('data-cidade')
            .removeAttr('data-bairro')
            .removeAttr('data-rua');
        $('aside.box-filters .bt-close').removeClass('is-active');

        // Atualizar contador mobile
        updateMobileFiltersButtonCount();

        // Fechar modal mobile se estiver aberto
        if (isMobileFiltersLayout()) {
            closeMobileFiltersModal();
        }

        // Recarregar resultados
        if (typeof window.filterImoveis === 'function') {
            window.filterImoveis();
        }
    }

    $(document).on('click', 'aside.box-filters .btn-limpar-filtros-sidebar', function(e) {
        e.preventDefault();
        clearAllFilters();
    });


    /**
    * DEBOUNCE FILTER CALL
    * Prevents multiple calls in short time
    */
    let filterTimeout;
    function callFilter() {
        if (isMobileFiltersLayout()) {
            return;
        }

        clearTimeout(filterTimeout);
        filterTimeout = setTimeout(() => {
            if (typeof window.filterImoveis === 'function') {
                window.filterImoveis();
            }
        }, 300); // Wait 300ms after last change
    }



    /**
    * UPDATE URL BASED ON FILTER DATA
    * @param {Object} filterData - Filter data object
    * @returns {string} - New URL
    */
    function updateUrl(filterData) {
        const isDestaquesPage = String(filterData.destaque || '') === '1' || window.location.pathname.indexOf('/imoveis-destaques') !== -1;
        let newUrl = isDestaquesPage ? window.location.pathname : ROUTE_IMOVEIS;
        const queryParams = [];

        // ADD LOCATION TO URL PATH
        if (filterData.estado) { newUrl += '/' + filterData.estado.toLowerCase(); }
        if (filterData.cidade) { newUrl += '/' + createSlug(filterData.cidade); }
        if (filterData.bairro) { newUrl += '/' + createSlug(filterData.bairro); }

        // ADD STREET AS QUERY PARAMETER
        if (filterData.rua) { queryParams.push('rua=' + encodeURIComponent(createSlug(filterData.rua))); }

        // ADD OTHER FILTERS AS QUERY PARAMETERS
        if (filterData.tipo_imovel || filterData.categoria) {
            queryParams.push('tipo_imovel=' + encodeURIComponent(filterData.tipo_imovel || filterData.categoria));
        }

        if (filterData.diferenciais) { queryParams.push('diferenciais=' + encodeURIComponent(filterData.diferenciais)); }
		
        if (filterData['preco-min']) { queryParams.push('preco-min=' + filterData['preco-min']); }
        if (filterData['preco-max']) { queryParams.push('preco-max=' + filterData['preco-max']); }

        if (filterData['area-min']) { queryParams.push('area-min=' + filterData['area-min']); }
        if (filterData['area-max']) { queryParams.push('area-max=' + filterData['area-max']); }

        if (filterData.quartos) { queryParams.push('quartos=' + filterData.quartos); }
        if (filterData.banheiros) { queryParams.push('banheiros=' + filterData.banheiros); }
        if (filterData.garagens) { queryParams.push('garagens=' + filterData.garagens); }

        if (filterData.caracteristicas) { queryParams.push('carac=' + encodeURIComponent(filterData.caracteristicas)); }
        if (filterData['estagio-obra']) { queryParams.push('estagio-obra=' + encodeURIComponent(filterData['estagio-obra'])); }

        if( filterData.page && filterData.page > 1 ) {
            queryParams.push('page=' + filterData.page);
        }

        // ONLY ADD ORDER IF NOT EMPTY AND NOT DEFAULT VALUE
        if (filterData.ordem && filterData.ordem !== 'relevantes') { 
            queryParams.push('ordem=' + encodeURIComponent(filterData.ordem)); 
        }

        // ADD QUERY PARAMETERS TO URL
        if (queryParams.length > 0) {
            newUrl += '?' + queryParams.join('&');
        }

        // UPDATE BROWSER URL WITHOUT RELOAD
        window.history.pushState({}, '', newUrl);

        return newUrl;
    }



    /**
    * FUNCTION GLOBAL FILTER IMOVEIS
    * @param {Object} locationData - Location data from autocomplete
    */
    window.filterImoveis = async function(locationData) {
        const filterData = collectCurrentFilterData(locationData);

        // UPDATE URL
        filterData.url = updateUrl(filterData);


        // SCROLL TO TOP (SMOOTH)
        
        let timerEffect = 0;

        if (window.pageYOffset > 0) {
            // window.scrollTo({
            //     top: 0,
            //     behavior: 'smooth'
            // });

            timerEffect = 0;

            $('html, body').animate({
                scrollTop: 0
            }, {duration: timerEffect, easing: 'easeInOutCubic'});

            // RESET ASIDE FIXED/BOTTOM CLASS
            setTimeout(function() {
                $('aside.box-filters').removeClass('is-fixed is-bottom');
            }, 1000);
        }


        // PREPARE AJAX DATA (REMOVE EMPTY VALUES)
        const ajaxData = {};
        for (const key in filterData) {
            if (filterData[key]) {
                ajaxData[key] = filterData[key];
            }
        }

        ajaxData.mobile = isMobileFiltersLayout();




        const $listImoveisResults = $('.list-imoveis-results');

        try {
            // GET SKELETON TEMPLATE
            const $skeletonCard = $('.card-imovel-skeleton').first();
            
            if ($skeletonCard.length > 0) {
                // CLONE SKELETON
                const skeletonHtml = $skeletonCard.prop('outerHTML');
                const loadingHtml  = skeletonHtml.repeat(countResultsImoveis > 0 ? countResultsImoveis : 10);
                
                // REPLACE CONTENT WITH SKELETONS
                $listImoveisResults.html(loadingHtml);
            }

            $('#title-page').addClass('skeleton');
            $('#price-range').addClass('skeleton');


            $('aside.box-filters').addClass('is-loading');


            // AJAX REQUEST TO GET FILTERED IMOVEIS
            const response = await $.ajax({
                type: 'GET',
                url: `${SERVICES}get-imoveis-filters.php`,
                data: ajaxData,
                dataType: 'json'
            });

            
            countResultsImoveis = response.total;

            // UPDATE LIST WITH NEW HTML
            setTimeout(function() {
                $listImoveisResults.html(response.html);
                
                // UPDATE PAGINATION
                // Remove paginação existente para evitar que a paginação
                // antiga continue visível quando não há mais páginas (ex: filtro reduziu para 1 página)
                $('.list-imoveis > .pagination').remove();
                if (response.pagination) {
                    $('.list-imoveis').append(response.pagination);
                }
                
                $('#title-page').removeClass('skeleton').text(response.titleLocation);
                $('#price-range').removeClass('skeleton').text(response.priceRange);
                $('aside.box-filters').removeClass('is-loading');

                // Atualiza meta title e description da página
                if (response.metaTitle) {
                    document.title = response.metaTitle;
                } else {
                    document.title = originalPageTitle;
                }
                if (response.metaDescription) {
                    var metaDesc = document.querySelector('meta[name="description"]');
                    if (metaDesc) {
                        metaDesc.setAttribute('content', response.metaDescription);
                    }
                } else {
                    var metaDesc = document.querySelector('meta[name="description"]');
                    if (metaDesc && originalMetaDescription) {
                        metaDesc.setAttribute('content', originalMetaDescription);
                    }
                }

                // RE-ACTIVATE GALLERY THUMBS
			    activeGalleryThumbs();

                document.dispatchEvent(new CustomEvent('imovel:cards-updated', {
                    detail: { total: response.total || 0 }
                }));

            }, timerEffect);

        } catch (error) {
            msgAlert('Erro ao filtrar imóveis. Tente novamente.');
        } finally {}

        updateMobileFiltersButtonCount();
    };






	/**
	* STICKY SIDEBAR - STOP AT SECTION KEYWORDS
	*/
    let stickySidebarState = null;

    function applyStickySidebarState($aside, $listImoveis, nextState) {
        if (stickySidebarState === nextState) {
            return;
        }

        $aside.removeClass('is-fixed is-bottom');
        $listImoveis.removeClass('offset-top');

        if (nextState === 'fixed') {
            $aside.addClass('is-fixed');
            $listImoveis.addClass('offset-top');
        } else if (nextState === 'bottom') {
            $aside.addClass('is-bottom');
        }

        stickySidebarState = nextState;
    }
	
	function handleStickySidebar() {
		const $aside = $('aside.box-filters');
		const $listImoveis = $('.list-imoveis');
        const $sectionKeywords  = $('.section-keywords').first();
        const $fallbackBoundary = $('footer').first();
        const $stopElement = $sectionKeywords.length > 0 ? $sectionKeywords : $fallbackBoundary;

        if ($aside.length === 0 || $stopElement.length === 0) {
			return;
		}

		const asideHeight 		 = $aside.outerHeight();
        const sectionKeywordsTop = $stopElement.offset().top;
		const windowScrollTop 	 = $(window).scrollTop();
		const headerOffset 		 = IS_MOBILE ? 65 : 75; // Altura do header/espaço do topo

		// Calcula a posição onde o aside deve parar (antes da section-keywords)
		const stopPosition = sectionKeywordsTop - asideHeight - 245; // 245px de margem
        let nextState = 'normal';

        if (IS_MOBILE) {
            if (windowScrollTop > headerOffset) {
                nextState = 'fixed';
            }
        } else if (windowScrollTop >= stopPosition) {
            // Chegou na section-keywords/fim do conteúdo - para de scrollar
            nextState = 'bottom';
        } else if (windowScrollTop > headerOffset) {
            // Ainda está scrollando - fica fixed
            nextState = 'fixed';
        }

        applyStickySidebarState($aside, $listImoveis, nextState);
	}

	// Executa ao carregar a página
	handleStickySidebar();
    updateMobileFiltersButtonCount();

	// Executa durante o scroll
	$(window).on('scroll', function() {
		handleStickySidebar();
	});

	// Executa ao redimensionar a janela
	$(window).on('resize', function() {
		handleStickySidebar();
        updateMobileFiltersButtonCount();
	});

    $(document).on('click', 'section.section-imoveis .btn-open-filters', function(e) {
        e.preventDefault();

        const $modal = $('section.section-imoveis .filters-modal-mobile');

        if ($modal.hasClass('is-active')) {
            closeMobileFiltersModal();
        } else {
            openMobileFiltersModal();
        }
    });

    $(document).on('click', 'section.section-imoveis .bt-close-filters-mobile', function(e) {
        e.preventDefault();

        if (!isMobileFiltersLayout()) {
            return;
        }

        closeMobileFiltersModal();
    });

    $(document).on('click', 'section.section-imoveis .btn-search-filters, section.section-imoveis #btn-search-filters', function(e) {
        if (!isMobileFiltersLayout()) {
            return;
        }

        e.preventDefault();
        applyMobileFilters();
    });

    $(document).on('submit', 'section.section-imoveis .form-filters', function(e) {
        if (!isMobileFiltersLayout()) {
            return;
        }

        e.preventDefault();
        applyMobileFilters();
    });





    /**
     * PREVENT SCROLL PROPAGATION FROM SIDEBAR
     */
    // $('aside.box-filters').on('wheel', function(e) {
    //     e.preventDefault();
    //     e.stopPropagation();

    //     const sidebar = this;
    //     const delta   = e.originalEvent.deltaY;
        
    //     // Aplica o scroll manualmente no sidebar
    //     sidebar.scrollTop += (delta/1);

    //     // $(sidebar).stop().animate({
    //     //     scrollTop: sidebar.scrollTop + (delta * 1.0) // Multiplica por 0.5 para suavizar
    //     // }, 50, 'linear' ); // 50ms de animação linear

    //     return false;
    // });



    


});


// ACTIVATE GALLERY THUMBS
activeGalleryThumbs = function() {

	var swiper = new Swiper(".slide-thumbs", {
		slidesPerView: 1,
		spaceBetween: 0,
		speed: 500,
		navigation: {
			nextEl: ".card-imovel .inner-next",
			prevEl: ".card-imovel .inner-prev",
		},
		nested: true
	});
}