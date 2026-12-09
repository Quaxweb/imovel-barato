(function($){
    $(document).ready(function()
    {

        // SET MASK
        $(".currency").maskMoney({symbol:"R$", decimal:",", thousands:".", precision:0});

        $('.metragem').mask('999999');





        function setEmpreendimentoSelecionado(idEmpreendimento) {
            $('#id_empreendimento').val(idEmpreendimento || '');
        }

        var ultimoTituloSugerido = '';

        function atualizarTituloSugerido($selectEmpreendimento) {
            var $titulo = $('#titulo_id');
            var $opcao = $selectEmpreendimento && $selectEmpreendimento.length
                ? $selectEmpreendimento.find('option:selected')
                : $();
            var quartos = $('#carac_quartos').val();
            var suites = $('#carac_suites').val();
            var bairro = String($opcao.attr('data-bairro') || '').trim();
            var cidade = String($opcao.attr('data-cidade') || '').trim();
            var tituloSugerido = '';

            if (quartos !== null && quartos !== undefined && suites !== null && suites !== undefined && (bairro || cidade)) {
                var tipo = $('#cobertura').val() === '1' ? 'Cobertura' : 'Apartamento';
                var descricaoQuartos = quartos === '0' ? '' : quartos + (quartos === '1' ? ' quarto' : ' quartos');
                var descricaoSuites = suites === '0' ? '' : suites + (suites === '1' ? ' suíte' : ' suítes');

                if (suites === '0') {
                    if (quartos === '0') {
                        descricaoQuartos = '';
                    }
                } else if (tipo === 'Cobertura' || quartos !== suites) {
                    descricaoQuartos += ' sendo ' + descricaoSuites;
                } else {
                    descricaoQuartos = descricaoSuites;
                }

                tituloSugerido = tipo + (descricaoQuartos ? ' ' + descricaoQuartos : '');

                if (bairro) {
                    tituloSugerido += ' no bairro ' + bairro;
                }
                if (cidade) {
                    tituloSugerido += ' em ' + cidade;
                }
            }

            var valorAtual = String($titulo.val() || '').trim();
            if (valorAtual !== '' && valorAtual !== ultimoTituloSugerido) {
                return;
            }

            $titulo.val(tituloSugerido);
            ultimoTituloSugerido = tituloSugerido;
        }

        // GET LOGO CONSTRUTORA
        $('.js-vinculo-tradicional .select-construtora').change(function(e){

            let ID = $(this).val();

            // Load logo da construtora
            $.ajax({
                type: "POST",
                url: HTTP_GESTOR + "ajax/ajax-get-img-construtora.php",
                data: { id: ID },
                dataType: 'json'
            })
            .done(function(data) {

                const container = $('.logo-construtora');
                
                if (data.img) {
                    const imgSrc = HTTP + '/uploads/imagens/' + data.img;

                    let img = container.find('img');

                    if (img.length) {
                        img.attr('src', imgSrc);
                    } else {
                        img = $('<img>').attr('src', imgSrc).attr('alt', 'Logo da construtora').attr('class', 'animation_right animated');
                        container.empty().append(img);
                    }
                }
                else
                {
                    container.find('img').remove();
                }
                
            })
            .fail(function(textStatus, errorThrown) {
                console.error("Erro:", textStatus, errorThrown);
            });

            // Load empreendimentos da construtora
            loadEmpreendimentos(ID);
                
        });


        // LOAD EMPREENDIMENTOS BY CONSTRUTORA
        function loadEmpreendimentos(id_construtora) {
            
            const $selectEmpreendimento = $('.js-vinculo-tradicional .select-empreendimento');
            
            // Reset select
            $selectEmpreendimento.html('<option value="">Carregando...</option>');
            $selectEmpreendimento.prop('disabled', true);

            if (!id_construtora) {
                $selectEmpreendimento.html('<option value="">Selecione uma construtora primeiro</option>');
                return;
            }

            $.ajax({
                type: "GET",
                url: HTTP_GESTOR + "ajax/ajax-get-empreendimentos.php",
                data: { id_construtora: id_construtora },
                dataType: 'json'
            })
            .done(function(response) {
                
                $selectEmpreendimento.prop('disabled', false);

                if (response.success && response.data.length > 0) {
                    
                    let options = '<option value="">Selecione</option>';
                    
                    response.data.forEach(function(empreendimento) {
                        options += $('<option>')
                            .val(empreendimento.id)
                            .text(empreendimento.titulo)
                            .attr('data-bairro', empreendimento.bairro || '')
                            .attr('data-cidade', empreendimento.cidade || '')
                            .prop('outerHTML');
                    });
                    
                    $selectEmpreendimento.html(options);
                    
                    // Restore initial value if exists (edit mode)
                    const initialValue = $selectEmpreendimento.data('initial-value');
                    if (initialValue) {
                        $selectEmpreendimento.val(initialValue);
                        setEmpreendimentoSelecionado(initialValue);
                        atualizarTituloSugerido($selectEmpreendimento);
                    }
                    
                } else {
                    $selectEmpreendimento.html('<option value="">Nenhum empreendimento encontrado</option>');
                }
                
            })
            .fail(function(xhr, textStatus, errorThrown) {
                console.error("Erro ao carregar empreendimentos:", textStatus, errorThrown);
                $selectEmpreendimento.prop('disabled', false);
                $selectEmpreendimento.html('<option value="">Erro ao carregar empreendimentos</option>');
            });
        }

        $('.js-vinculo-tradicional .select-empreendimento').on('change', function () {
            setEmpreendimentoSelecionado($(this).val());
        });


        // Load empreendimentos on page load if construtora is already selected
        const initialConstrutoraId = $('.js-vinculo-tradicional .select-construtora').val();
        if (initialConstrutoraId) {
            loadEmpreendimentos(initialConstrutoraId);
        }

        function loadConstrutorasCorretor(idConta) {
            const $selectConstrutora = $('.select-construtora-corretor');
            const $selectEmpreendimento = $('.select-empreendimento-corretor');

            $selectConstrutora.html('<option value="">Carregando...</option>').prop('disabled', true);
            $selectEmpreendimento.html('<option value="">Selecione uma construtora primeiro</option>').prop('disabled', true);

            if (!idConta) {
                $selectConstrutora.html('<option value="">Selecione um corretor primeiro</option>');
                return;
            }

            $.ajax({
                type: 'GET',
                url: HTTP_GESTOR + 'ajax/ajax-get-construtoras-corretor.php',
                data: { id_conta: idConta },
                dataType: 'json'
            }).done(function (response) {
                $selectConstrutora.prop('disabled', false);

                if (response.success && response.data.length > 0) {
                    let options = '<option value="">Selecione</option>';
                    response.data.forEach(function (construtora) {
                        options += $('<option>').val(construtora.id).text(construtora.nome).prop('outerHTML');
                    });
                    $selectConstrutora.html(options);

                    const initialValue = $selectConstrutora.data('initial-value');
                    if (initialValue) {
                        $selectConstrutora.val(initialValue).trigger('change');
                    }
                } else {
                    $selectConstrutora.html('<option value="">Nenhuma construtora encontrada</option>');
                }
            }).fail(function () {
                $selectConstrutora.prop('disabled', false).html('<option value="">Erro ao carregar construtoras</option>');
            });
        }

        function loadEmpreendimentosCorretor(idConstrutoraCorretor) {
            const $selectEmpreendimento = $('.select-empreendimento-corretor');

            $selectEmpreendimento.html('<option value="">Carregando...</option>').prop('disabled', true);

            if (!idConstrutoraCorretor) {
                $selectEmpreendimento.html('<option value="">Selecione uma construtora primeiro</option>');
                return;
            }

            $.ajax({
                type: 'GET',
                url: HTTP_GESTOR + 'ajax/ajax-get-empreendimentos.php',
                data: { id_construtora_corretor: idConstrutoraCorretor },
                dataType: 'json'
            }).done(function (response) {
                $selectEmpreendimento.prop('disabled', false);

                if (response.success && response.data.length > 0) {
                    let options = '<option value="">Selecione</option>';
                    response.data.forEach(function (empreendimento) {
                        options += $('<option>')
                            .val(empreendimento.id)
                            .text(empreendimento.titulo)
                            .attr('data-bairro', empreendimento.bairro || '')
                            .attr('data-cidade', empreendimento.cidade || '')
                            .prop('outerHTML');
                    });
                    $selectEmpreendimento.html(options);

                    const initialValue = $selectEmpreendimento.data('initial-value');
                    if (initialValue) {
                        $selectEmpreendimento.val(initialValue);
                        setEmpreendimentoSelecionado(initialValue);
                        atualizarTituloSugerido($selectEmpreendimento);
                    }
                } else {
                    $selectEmpreendimento.html('<option value="">Nenhum empreendimento encontrado</option>');
                }
            }).fail(function () {
                $selectEmpreendimento.prop('disabled', false).html('<option value="">Erro ao carregar empreendimentos</option>');
            });
        }

        $('.select-corretor').on('change', function () {
            loadConstrutorasCorretor($(this).val());
        });

        $('.select-construtora-corretor').on('change', function () {
            loadEmpreendimentosCorretor($(this).val());
        });

        $('.select-empreendimento-corretor').on('change', function () {
            setEmpreendimentoSelecionado($(this).val());
            atualizarTituloSugerido($(this));
        });

        $('.js-vinculo-tradicional .select-empreendimento').on('change', function () {
            atualizarTituloSugerido($(this));
        });

        $('#carac_quartos, #carac_suites, #cobertura').on('change', function () {
            var idEmpreendimento = String($('#id_empreendimento').val() || '');
            var $selectEmpreendimento = $('.select-empreendimento, .select-empreendimento-corretor').filter(function () {
                return String($(this).val() || '') === idEmpreendimento && idEmpreendimento !== '';
            }).first();

            atualizarTituloSugerido($selectEmpreendimento);
        });

        const initialContaCorretorId = $('.select-corretor').val();
        if (initialContaCorretorId) {
            loadConstrutorasCorretor(initialContaCorretorId);
        }

        function applyStatusSelectColor(selectElement) {
            if (!selectElement || !selectElement.length) {
                return;
            }

            var value = String(selectElement.val() || '');
            var colors = {
                '1': { border: '#3c763d', color: '#2f6b32' },
                '2': { border: '#8a6d3b', color: '#8a6d3b' },
                '0': { border: '#a94442', color: '#a94442' }
            };

            var selectedColor = colors[value] || { border: '', color: '' };
            selectElement.css({
                borderColor: selectedColor.border,
                color: selectedColor.color
            });
        }

        var $statusSelect = $('.js-status-select');
        if ($statusSelect.length) {
            applyStatusSelectColor($statusSelect);
            $statusSelect.on('change', function () {
                applyStatusSelectColor($(this));
            });
        }

        $(document).on('click', 'a.js-aplicar-alteracoes', function(e) {
            e.preventDefault();

            var href = $(this).attr('href');

            Swal.fire({
                title: 'Aplicar alterações pendentes?',
                text: 'Os valores salvos em análise serão aplicados ao anúncio e o cliente será notificado por e-mail.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#37ba6b',
                confirmButtonText: 'Sim, aplicar',
                cancelButtonText: 'Cancelar',
                cancelButtonColor: '#d9534f',
                focusconfirm: true,
            }).then(function(result) {
                if (result && (result.value || result.isConfirmed)) {
                    window.location.href = href;
                }
            });
        });

        $(document).on('click', 'a.js-rejeitar-alteracoes', function(e) {
            e.preventDefault();

            var href = $(this).attr('href');

            Swal.fire({
                title: 'Rejeitar alterações pendentes?',
                text: 'As alterações serão descartadas e o cliente será notificado por e-mail.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d9534f',
                confirmButtonText: 'Sim, rejeitar',
                cancelButtonText: 'Cancelar',
                cancelButtonColor: '#5d5d5d',
                focusconfirm: true,
            }).then(function(result) {
                if (result && (result.value || result.isConfirmed)) {
                    window.location.href = href;
                }
            });
        });
















        // INPUT SLIDE
        
        var total = 0;
        var numItemsSlide = $('.range-value').length;


        function ranges() {
            $('.tab-pane .range').each(function() {
                $(this).slider({
                    range: 'min',
                    value: $(this).parent().prev().val().replace('%',''),
                    min: 0,
                    max: 100,
                    slide: function( event, ui ) { $(this).parent().prev().val( ui.value + '%'); }
                });

                $(this).parent().val( $(this).slider('value') + '%' );

                total = Number(total) + Number( $(this).parent().prev().val().replace('%','') );
            });

            // TOTAL RANGE
            $('.tab-pane .total').slider({
                range: 'min',
                value: total / numItemsSlide,
                min: 0,
                max: 100,
                slide: function( event, ui ) { $('.tab-pane .range-total').val( ui.value + '%'); }
            });

            $('.tab-pane .range-total').val( $('.tab-pane .total').slider('value') + '%' );
        }


        // CHAMANDO FUNÇÃO
        ranges();



        // ---------------------------------------------------------------
        // CAPA SELECTOR — grid de imagens do empreendimento
        // ---------------------------------------------------------------
        var $capaGrid = $('#capa-selector-grid');
        if ($capaGrid.length) {
            (function () {
                var $grid = $capaGrid;
                var $input = $('#input-imagem_capa_id');
                var ajaxUrl = $grid.data('ajax-url') || '';
                var uploadThumbBase = $grid.data('upload-thumb-base') || '';
                var selectedCapaId = parseInt($input.val() || '0', 10) || 0;

                function escapeHtml(value) {
                    return String(value || '').replace(/[&<>'"]/g, function (character) {
                        var map = {
                            '&': '&amp;',
                            '<': '&lt;',
                            '>': '&gt;',
                            "'": '&#39;',
                            '"': '&quot;'
                        };
                        return map[character] || character;
                    });
                }

                function syncSelection(id) {
                    selectedCapaId = parseInt(id || '0', 10) || 0;
                    $input.val(selectedCapaId > 0 ? selectedCapaId : '');

                    $grid.find('.capa-selector-item').each(function () {
                        var $item = $(this);
                        var itemId = parseInt($item.data('capa-img-id') || '0', 10) || 0;
                        $item.toggleClass('is-selected', selectedCapaId > 0 && itemId === selectedCapaId);
                    });
                }

                function bindGridItems() {
                    $grid = $('#capa-selector-grid');
                    if (!$grid.length) {
                        return;
                    }

                    $grid.find('.capa-selector-item').off('.capaSelector').on('click.capaSelector', function () {
                        var itemId = parseInt($(this).data('capa-img-id') || '0', 10) || 0;

                        if (selectedCapaId === itemId) {
                            syncSelection(0);
                            return;
                        }

                        syncSelection(itemId);
                    }).on('keydown.capaSelector', function (event) {
                        if (event.key === 'Enter' || event.key === ' ') {
                            event.preventDefault();
                            $(this).trigger('click');
                        }
                    });
                }

                function renderGrid(items) {
                    var html = '';

                    if (!items || !items.length) {
                        $grid.html('<div class="alert alert-info capa-selector-empty">Nenhuma imagem ativa encontrada para este empreendimento.</div>');
                        syncSelection(0);
                        return;
                    }

                    items.forEach(function (item) {
                        var itemId = parseInt(item.id || '0', 10) || 0;
                        var arquivo = String(item.arquivo || '');
                        var legenda = String(item.legenda || '');
                        var label = legenda !== '' ? legenda : 'Imagem ' + itemId;
                        var isSelected = selectedCapaId > 0 && itemId === selectedCapaId;

                        html += '<div class="capa-selector-item' + (isSelected ? ' is-selected' : '') + '" data-capa-img-id="' + itemId + '" role="button" tabindex="0" title="' + escapeHtml(label) + '">';
                        html += '<div class="capa-selector-item__check"><i class="fa fa-check"></i></div>';
                        html += '<figure class="image is-4by3">';
                        if (arquivo !== '') {
                            html += '<img src="' + uploadThumbBase + encodeURIComponent(arquivo) + '" alt="' + escapeHtml(label) + '">';
                        } else {
                            html += '<div class="has-text-centered" style="padding: 40px 10px;">Sem imagem</div>';
                        }
                        html += '</figure>';
                        html += '</div>';
                    });

                    $grid.html(html);
                    bindGridItems();
                    syncSelection(selectedCapaId);
                }

                function loadEmpreendimentoImages(idEmpreendimento) {
                    selectedCapaId = 0;
                    $input.val('');

                    if (!idEmpreendimento) {
                        $grid.html('<div class="alert alert-info capa-selector-empty">Selecione um empreendimento para carregar as imagens disponíveis.</div>');
                        return;
                    }

                    $grid.html('<div class="alert alert-info capa-selector-empty">Carregando imagens...</div>');

                    $.ajax({
                        type: 'GET',
                        url: ajaxUrl,
                        dataType: 'json',
                        data: { id_empreendimento: idEmpreendimento }
                    })
                    .done(function (response) {
                        renderGrid(response && response.data ? response.data : []);
                    })
                    .fail(function () {
                        $grid.html('<div class="alert alert-danger capa-selector-empty">Não foi possível carregar as imagens do empreendimento.</div>');
                    });
                }

                bindGridItems();
                $(document).on('change', '.select-empreendimento, .select-empreendimento-corretor', function () {
                    loadEmpreendimentoImages($(this).val());
                });
            })();
        }


        // ---------------------------------------------------------------
        // TAB 5 — Alterações Pendentes
        // ---------------------------------------------------------------
        (function () {
            var $aplicarBtn = $('.js-aplicar-alteracoes-pendentes');
            var $rejeitarBtn = $('.js-rejeitar-alteracoes-pendentes');
            var $rejeicaoArea = $('.js-rejeicao-alteracoes-area');
            var $enviarRejeicaoBtn = $('.js-enviar-rejeicao-alteracoes');
            var $motivoInput = $('#motivo_rejeicao');
            var $selecionarTodos = $('.js-toggle-campos-alterados');
            var $checkboxes = $('.js-campo-alteracao');

            function getCamposSelecionados() {
                return $checkboxes.filter(':checked').map(function () {
                    return this.value;
                }).get();
            }

            function updateSelecionarTodosState() {
                if (!$selecionarTodos.length) {
                    return;
                }

                var totalMarcados = getCamposSelecionados().length;
                $selecionarTodos.prop('checked', totalMarcados === $checkboxes.length);
                $selecionarTodos.prop('indeterminate', totalMarcados > 0 && totalMarcados < $checkboxes.length);
            }

            function buildHrefWithSelection(href, camposSelecionados, motivo) {
                var params = [];

                camposSelecionados.forEach(function (campo) {
                    params.push('campos_alterados_selecionados[]=' + encodeURIComponent(campo));
                });

                if (motivo) {
                    params.push('motivo_rejeicao=' + encodeURIComponent(motivo));
                }

                if (params.length === 0) {
                    return href;
                }

                return href + (href.indexOf('?') >= 0 ? '&' : '?') + params.join('&');
            }

            if ($selecionarTodos.length) {
                $selecionarTodos.on('change', function () {
                    $checkboxes.prop('checked', this.checked);
                    updateSelecionarTodosState();
                });
            }

            $checkboxes.on('change', updateSelecionarTodosState);

            updateSelecionarTodosState();

            if ($aplicarBtn.length) {
                $aplicarBtn.on('click', function (event) {
                    event.preventDefault();

                    var href = $(this).attr('href');
                    var camposSelecionados = getCamposSelecionados();

                    if (!camposSelecionados.length) {
                        Swal.fire({
                            title: 'Selecione ao menos um campo',
                            text: 'Marque os itens que deseja processar antes de aplicar as alterações.',
                            icon: 'warning',
                            confirmButtonText: 'OK',
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Aplicar alterações pendentes?',
                        text: 'Os valores salvos em análise serão aplicados ao anúncio e o cliente será notificado por e-mail.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#37ba6b',
                        confirmButtonText: 'Sim, aplicar',
                        cancelButtonText: 'Cancelar',
                        cancelButtonColor: '#d9534f',
                        focusconfirm: true,
                    }).then(function (result) {
                        if (result && (result.value || result.isConfirmed)) {
                            window.location.href = buildHrefWithSelection(href, camposSelecionados);
                        }
                    });
                });
            }

            if ($rejeitarBtn.length) {
                $rejeitarBtn.on('click', function (event) {
                    event.preventDefault();

                    if ($rejeicaoArea.length) {
                        $rejeicaoArea.prop('hidden', false);
                    }

                    if ($motivoInput.length) {
                        $motivoInput.focus();
                    }
                });
            }

            if ($enviarRejeicaoBtn.length) {
                $enviarRejeicaoBtn.on('click', function (event) {
                    event.preventDefault();

                    var motivo = $motivoInput.length ? $motivoInput.val().trim() : '';
                    var camposSelecionados = getCamposSelecionados();
                    var form = this.form || document.getElementById('form');
                    var actionUrl = $(this).data('action-url') || '';

                    if (!camposSelecionados.length) {
                        Swal.fire({
                            title: 'Selecione ao menos um campo',
                            text: 'Marque os itens que deseja processar antes de rejeitar as alterações.',
                            icon: 'warning',
                            confirmButtonText: 'OK',
                        });
                        return;
                    }

                    if (!motivo) {
                        Swal.fire({
                            title: 'Informe o motivo da rejeição',
                            text: 'Preencha o campo de motivo antes de rejeitar as alterações.',
                            icon: 'warning',
                            confirmButtonText: 'OK',
                        });
                        if ($motivoInput.length) {
                            $motivoInput.focus();
                        }
                        return;
                    }

                    Swal.fire({
                        title: 'Rejeitar alterações pendentes?',
                        text: 'As alterações serão descartadas e o cliente será notificado por e-mail.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d9534f',
                        confirmButtonText: 'Sim, rejeitar',
                        cancelButtonText: 'Cancelar',
                        cancelButtonColor: '#5d5d5d',
                        focusconfirm: true,
                    }).then(function (result) {
                        if (result && (result.value || result.isConfirmed)) {
                            if (form && actionUrl) {
                                form.setAttribute('action', actionUrl);
                            }

                            if (form) {
                                HTMLFormElement.prototype.submit.call(form);
                            }
                        }
                    });
                });
            }
        })();

        // ---------------------------------------------------------------
        // TAB 6 — Imagens Pendentes
        // ---------------------------------------------------------------
        (function () {
            var $aprovarBtns = $('.js-aprovar-imagem-pendente');
            var $rejeitarBtns = $('.js-rejeitar-imagem-pendente');

            function buildHref(baseHref, extraParams) {
                var params = [];
                Object.keys(extraParams || {}).forEach(function (key) {
                    if (extraParams[key] !== undefined && extraParams[key] !== null && String(extraParams[key]) !== '') {
                        params.push(encodeURIComponent(key) + '=' + encodeURIComponent(extraParams[key]));
                    }
                });

                if (!params.length) {
                    return baseHref;
                }

                return baseHref + (baseHref.indexOf('?') >= 0 ? '&' : '?') + params.join('&');
            }

            $aprovarBtns.on('click', function (event) {
                event.preventDefault();

                var href = $(this).attr('href') || '';

                Swal.fire({
                    title: 'Aprovar imagem pendente?',
                    text: 'A imagem será aplicada ao anúncio imediatamente.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#37ba6b',
                    confirmButtonText: 'Sim, aprovar',
                    cancelButtonText: 'Cancelar',
                    cancelButtonColor: '#d9534f',
                    focusconfirm: true,
                }).then(function (result) {
                    if (result && (result.value || result.isConfirmed)) {
                        window.location.href = href;
                    }
                });
            });

            $rejeitarBtns.on('click', function (event) {
                event.preventDefault();

                var href = $(this).data('action-url') || '';

                Swal.fire({
                    title: 'Rejeitar imagem pendente?',
                    input: 'textarea',
                    inputPlaceholder: 'Informe o motivo da rejeição',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d9534f',
                    confirmButtonText: 'Sim, rejeitar',
                    cancelButtonText: 'Cancelar',
                    cancelButtonColor: '#5d5d5d',
                    focusconfirm: true,
                    preConfirm: function (motivo) {
                        if (!motivo || !String(motivo).trim()) {
                            Swal.showValidationMessage('Informe o motivo da rejeição.');
                            return false;
                        }

                        return String(motivo).trim();
                    },
                }).then(function (result) {
                    if (result && (result.value || result.isConfirmed)) {
                        var motivo = result.value || '';
                        window.location.href = buildHref(href, { motivo_rejeicao: motivo });
                    }
                });
            });
        })();

    });
})(window.jQuery);