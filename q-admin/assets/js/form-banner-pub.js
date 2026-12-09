    
    var selectPosicao 	= document.getElementById('posicao');
    var hintDuplo 		= document.querySelector('.js-banner-duplo-hint');
    var configRow 		= document.querySelector('.js-banner-cliente-config-row');
    var filtrosImoveis 	= document.querySelector('.js-banner-cliente-imoveis-filtros');
    var linkCol 		= document.querySelector('.js-banner-cliente-link-col');
    var linkField 		= document.querySelector('.js-banner-cliente-link-field');
    var destinoField 	= document.querySelector('.js-banner-cliente-destino-field');
    var selectCidade 	= document.getElementById('filtro_cidade');
    var selectBairro 	= document.getElementById('filtro_bairro');

    function atualizarBairros(resetValue) {
        if (!selectCidade || !selectBairro) {
            return;
        }

        var cidade  = selectCidade.value;
        var options = selectBairro.querySelectorAll('option');

        options.forEach(function(option) {
            if (!option.value) {
                option.hidden = false;
                return;
            }

            option.hidden = cidade === '' || option.getAttribute('data-cidade') !== cidade;
        });

        selectBairro.disabled = cidade === '';

        if (resetValue || selectBairro.disabled || (selectBairro.selectedOptions[0] && selectBairro.selectedOptions[0].hidden)) {
            selectBairro.value = '';
        }
    }

    function atualizarCamposImagem() {
        var posicao = selectPosicao.value;
        var isDuplo = posicao === posicaoDuplo;
        var isImoveis = posicao === posicaoImoveis;
        var dimensao = dimensoes[posicao] || dimensoes[Object.keys(dimensoes)[0]];

        if (hintDuplo) {
            hintDuplo.style.display = isDuplo ? '' : 'none';
        }

        if (filtrosImoveis) {
            filtrosImoveis.style.display = isImoveis ? '' : 'none';
            filtrosImoveis.classList.toggle('is-imoveis', isImoveis);
        }

        if (configRow) {
            configRow.classList.toggle('is-imoveis', isImoveis);
        }

        if (linkCol) {
            linkCol.classList.toggle('col-md-7', isImoveis);
            linkCol.classList.toggle('col-md-12', !isImoveis);
        }

        if (linkField) {
            linkField.classList.toggle('col-md-12', isImoveis);
            linkField.classList.toggle('col-md-9', !isImoveis);
        }

        if (destinoField) {
            destinoField.classList.toggle('col-md-12', isImoveis);
            destinoField.classList.toggle('col-md-3', !isImoveis);
            destinoField.classList.toggle('banner-cliente-link-destino', isImoveis);
        }

        document.querySelectorAll('.js-banner-upload').forEach(function(uploadBox) {
            var tipo = uploadBox.getAttribute('data-type');
            var help = uploadBox.querySelector('.help-block');

            if (help && dimensao[tipo]) {
                help.textContent = 'A imagem deve ter ' + dimensao[tipo].width + 'x' + dimensao[tipo].height + 'px para a posição selecionada.';
            }
        });
    }

    if (selectPosicao) {
        selectPosicao.addEventListener('change', atualizarCamposImagem);
        atualizarCamposImagem();
    }

    if (selectCidade) {
        selectCidade.addEventListener('change', function() {
            atualizarBairros(true);
        });

        atualizarBairros(false);
    }






(function () {
    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.js-gerar-relatorio-banner') : null;
        if (!btn) { return; }
        e.preventDefault();

        var id     = btn.getAttribute('data-id');
        var url     = btn.getAttribute('data-url');
        var inicio = btn.getAttribute('data-inicio') || '';
        var fim     = btn.getAttribute('data-fim') || '';

        function abrir(i, f) {
            var finalUrl = url + '?id=' + encodeURIComponent(id);
            if (i && f) {
                finalUrl += '&inicio=' + encodeURIComponent(i) + '&fim=' + encodeURIComponent(f);
            }
            window.open(finalUrl, '_blank');
        }

        // Fallback caso o SweetAlert2 não esteja disponível
        if (typeof Swal === 'undefined') {
            abrir(inicio, fim);
            return;
        }

        Swal.fire({
            title: 'Gerar relatório do banner',
            html:
                '<p style="font-size:13px; margin:10px 0 30px;">Selecione o per&iacute;odo que ser&aacute; somado no bloco <b>Desempenho do per&iacute;odo</b>. O hist&oacute;rico mensal continua sendo exibido normalmente.</p>' +
                '<div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;text-align:left;">' +
                    '<div><label style="display:block;font-size:12px;font-weight:bold;margin-bottom:4px;">Data in&iacute;cio</label>' +
                    '<input type="date" id="rel-inicio" class="swal2-input" style="margin:0;width:170px;" value="' + inicio + '"></div>' +
                    '<div><label style="display:block;font-size:12px;font-weight:bold;margin-bottom:4px;">Data fim</label>' +
                    '<input type="date" id="rel-fim" class="swal2-input" style="margin:0;width:170px;" value="' + fim + '"></div>' +
                '</div>',
            showCancelButton: true,
            confirmButtonText: 'Gerar PDF',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#ff2c50',
            focusConfirm: false,
            preConfirm: function () {
                var i = document.getElementById('rel-inicio').value;
                var f = document.getElementById('rel-fim').value;
                if (!i || !f) { Swal.showValidationMessage('Informe as duas datas.'); return false; }
                if (i > f) { Swal.showValidationMessage('A data início deve ser anterior à data fim.'); return false; }
                return { inicio: i, fim: f };
            }
        }).then(function (result) {
            if (result && result.value) {
                abrir(result.value.inicio, result.value.fim);
            }
        });
    });
})();