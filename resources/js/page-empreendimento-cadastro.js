/**
 * Empreendimento Cadastro - Dashboard
 * Tabs, dynamic cidade select, Google Maps geocoding
 */
(function () {
    'use strict';

    // =========================================================================
    // CAMPOS DE DATA (MÁSCARA + DATEPICKER)
    // =========================================================================

    $('#input-data_entrega').mask('99/99/9999');
    $('#input-data_lancamento').mask('99/99/9999');

    function initDatepickers() {
        if (typeof $ === 'undefined' || !$.fn || !$.fn.datepicker) {
            return;
        }

        // Regionalização pt-BR para calendário
        $.datepicker.regional['pt-BR'] = {
            closeText: 'Fechar',
            prevText: 'Anterior',
            nextText: 'Próximo',
            currentText: 'Hoje',
            monthNames: ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'],
            monthNamesShort: ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'],
            dayNames: ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'],
            dayNamesShort: ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'],
            dayNamesMin: ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'],
            weekHeader: 'Sem',
            dateFormat: 'dd/mm/yy',
            firstDay: 0,
            isRTL: false,
            showMonthAfterYear: false,
            yearSuffix: ''
        };

        $.datepicker.setDefaults($.datepicker.regional['pt-BR']);

        $('.js-datepicker').datepicker({
            dateFormat: 'dd/mm/yy',
            changeMonth: true,
            changeYear: true,
            yearRange: 'c-80:c+20',
            showAnim: 'fadeIn'
        });
    }

    initDatepickers();

    var inputDataLancamento = document.getElementById('input-data_lancamento');



    // =========================================================================
    // COUNTER DE CARACTERES - DESCRIÇÃO
    // =========================================================================
    var inputTexto      = document.getElementById('input-texto');
    var inputTextoCount = document.getElementById('input-texto-count');

    function updateTextoCounter() {
        if (!inputTexto || !inputTextoCount) return;
        inputTextoCount.textContent = inputTexto.value.length;
    }

    if (inputTexto) {
        inputTexto.addEventListener('input', updateTextoCounter);
        updateTextoCounter();
    }

    var empreendimentoNotificationBox = document.getElementById('empreendimento-notification-box');
    var empreendimentoNotificationContent = empreendimentoNotificationBox ? empreendimentoNotificationBox.querySelector('.empreendimento-notification-box__content') : null;
    var empreendimentoNotificationTimer = null;
    var NOTIFICATION_AUTO_HIDE_MS = 8000; // tempo em ms para auto-esconder a notificação

    function clearEmpreendimentoNotification() {
        if (empreendimentoNotificationTimer) {
            clearTimeout(empreendimentoNotificationTimer);
            empreendimentoNotificationTimer = null;
        }

        if (!empreendimentoNotificationBox) {
            return;
        }

        // Se já está escondido ou já está fazendo fade-out, não faz nada
        if (empreendimentoNotificationBox.classList.contains('is-hidden') ||
            empreendimentoNotificationBox.classList.contains('is-fading-out')) {
            return;
        }

        // Mede a altura real e congela como max-height inline
        var realHeight = empreendimentoNotificationBox.scrollHeight;
        empreendimentoNotificationBox.style.maxHeight = realHeight + 'px';
        // Força reflow para registrar o valor inicial da transição
        empreendimentoNotificationBox.offsetHeight;

        // Inicia fade-out + colapso
        empreendimentoNotificationBox.classList.add('is-fading-out');
        // Remove o inline — o max-height:0 do CSS assume, transitando do valor real
        empreendimentoNotificationBox.style.maxHeight = '';

        // Após a transição CSS, esconde de fato
        setTimeout(function () {
            empreendimentoNotificationBox.classList.add('is-hidden');
            empreendimentoNotificationBox.classList.remove('is-success', 'is-warning', 'is-danger', 'is-info', 'is-gen-ia', 'is-fading-out');
            empreendimentoNotificationBox.removeAttribute('data-type');

            if (empreendimentoNotificationContent) {
                empreendimentoNotificationContent.textContent = '';
            }
        }, 520); // um pouco maior que o transition de 0.5s
    }

    /**
     * Scroll suave até o elemento, compensando a altura do header fixo.
     * Usa setTimeout para garantir que o DOM estabilizou (ex.: após remover is-hidden
     * ou após o SweetAlert fechar).
     */
    function scrollToNotification(el, delay) {
        if (!el) return;
        var wait = (typeof delay === 'number') ? delay : 300;
        setTimeout(function () {
            var header = document.querySelector('header');
            var headerHeight = header ? header.offsetHeight : 95;
            var top = el.getBoundingClientRect().top + window.pageYOffset - headerHeight - 20;
            window.scrollTo({ top: top, behavior: 'smooth' });
        }, wait);
    }

    function msgAlert(message, type) {
        if (!empreendimentoNotificationBox || !empreendimentoNotificationContent) {
            return;
        }

        var normalizedType = (type || 'info').toString().toLowerCase();
        var className = 'is-info';

        if (normalizedType === 'success') {
            className = 'is-success';
        } else if (normalizedType === 'warning') {
            className = 'is-warning';
        } else if (normalizedType === 'error' || normalizedType === 'danger') {
            className = 'is-danger';
        }

        // Limpa timer anterior se existir
        if (empreendimentoNotificationTimer) {
            clearTimeout(empreendimentoNotificationTimer);
            empreendimentoNotificationTimer = null;
        }

        empreendimentoNotificationBox.classList.remove('is-hidden', 'is-fading-out', 'is-success', 'is-warning', 'is-danger', 'is-info', 'is-gen-ia');
        empreendimentoNotificationBox.classList.add(className);
        empreendimentoNotificationBox.setAttribute('data-type', normalizedType);
        empreendimentoNotificationContent.textContent = String(message || '');

        scrollToNotification(empreendimentoNotificationBox);

        // Auto-esconder após o tempo configurado
        empreendimentoNotificationTimer = setTimeout(function () {
            clearEmpreendimentoNotification();
        }, NOTIFICATION_AUTO_HIDE_MS);
    }

    var pendingEmpreendimentoNoticeKey = 'dashboardEmpreendimentoCadastroNotice';

    function setPendingEmpreendimentoNotice(message, type) {
        try {
            sessionStorage.setItem(pendingEmpreendimentoNoticeKey, JSON.stringify({
                message: message,
                type: type || 'info'
            }));
        } catch (ex) {}
    }

    function consumePendingEmpreendimentoNotice() {
        try {
            var raw = sessionStorage.getItem(pendingEmpreendimentoNoticeKey) || '';
            if (!raw) {
                return null;
            }

            sessionStorage.removeItem(pendingEmpreendimentoNoticeKey);
            return JSON.parse(raw);
        } catch (ex) {
            return null;
        }
    }

    var pendingNotice = consumePendingEmpreendimentoNotice();
    if (pendingNotice && pendingNotice.message) {
        msgAlert(pendingNotice.message, pendingNotice.type || 'info');
    }

    var inputTitulo = document.getElementById('input-titulo');
    var btnIaEmpreendimento = document.getElementById('btn-ia-empreendimento');

    var iaButtonAnimationToken = 0;
    var iaButtonTypingTimer = null;
    var iaButtonDelayTimer = null;
    var iaButtonFinishTimer = null;

    function getIaButtonSpan() {
        return btnIaEmpreendimento ? btnIaEmpreendimento.querySelector('span') : null;
    }

    function clearIaButtonTimers() {
        if (iaButtonTypingTimer) {
            window.clearTimeout(iaButtonTypingTimer);
            iaButtonTypingTimer = null;
        }

        if (iaButtonDelayTimer) {
            window.clearTimeout(iaButtonDelayTimer);
            iaButtonDelayTimer = null;
        }

        if (iaButtonFinishTimer) {
            window.clearTimeout(iaButtonFinishTimer);
            iaButtonFinishTimer = null;
        }
    }

    function setIaButtonLabel(text) {
        var span = getIaButtonSpan();
        if (span) {
            span.textContent = text;
        }
    }

    function typeIaButtonLabel(text, speed, token) {
        return new Promise(function (resolve) {
            var span = getIaButtonSpan();
            if (!span) {
                resolve();
                return;
            }

            var fullText = String(text || '');
            var index = 0;

            span.textContent = '';

            var step = function () {
                if (token !== iaButtonAnimationToken) {
                    resolve();
                    return;
                }

                span.textContent = fullText.slice(0, index);

                if (index >= fullText.length) {
                    resolve();
                    return;
                }

                index += 1;
                iaButtonTypingTimer = window.setTimeout(step, speed);
            };

            step();
        });
    }

    function resetIaButtonState() {
        iaButtonAnimationToken += 1;
        clearIaButtonTimers();

        if (!btnIaEmpreendimento) {
            return;
        }

        btnIaEmpreendimento.disabled = false;
        btnIaEmpreendimento.classList.remove('is-loading', 'is-large', 'is-completing');
        setIaButtonLabel('IA');
    }

    function startIaButtonLoadingSequence() {
        if (!btnIaEmpreendimento) {
            return 0;
        }

        iaButtonAnimationToken += 1;
        var token = iaButtonAnimationToken;

        clearIaButtonTimers();

        btnIaEmpreendimento.disabled = true;
        btnIaEmpreendimento.classList.remove('is-completing');
        btnIaEmpreendimento.classList.add('is-large');
        setIaButtonLabel('');

        iaButtonDelayTimer = window.setTimeout(function () {
            if (token !== iaButtonAnimationToken) {
                return;
            }

            typeIaButtonLabel('Pesquisando...', 55, token).then(function () {
                if (token !== iaButtonAnimationToken) {
                    return;
                }

                btnIaEmpreendimento.classList.add('is-loading');
            });
        }, 180);

        return token;
    }

    function finishIaButtonLoadingSequence() {
        if (!btnIaEmpreendimento) {
            return;
        }

        var token = iaButtonAnimationToken;
        clearIaButtonTimers();

        btnIaEmpreendimento.classList.add('is-completing');
        btnIaEmpreendimento.classList.remove('is-loading');

        typeIaButtonLabel('Pronto', 65, token).then(function () {
            if (token !== iaButtonAnimationToken) {
                return;
            }

            iaButtonFinishTimer = window.setTimeout(function () {
                if (token !== iaButtonAnimationToken) {
                    return;
                }

                typeIaButtonLabel('IA', 65, token).then(function () {
                    if (token !== iaButtonAnimationToken) {
                        return;
                    }

                    btnIaEmpreendimento.disabled = false;
                    btnIaEmpreendimento.classList.remove('is-loading', 'is-large', 'is-completing');
                    setIaButtonLabel('IA');
                });
            }, 3000);
        });
    }

    function setFieldValue(fieldId, value) {
        var field = document.getElementById(fieldId);
        if (!field || typeof value === 'undefined' || value === null) {
            return;
        }

        var normalized = String(value).trim();
        if (normalized === '') {
            return;
        }

        field.value = normalized;
    }

    function setCheckedInput(inputId, checked) {
        var input = document.getElementById(inputId);
        if (!input) {
            return;
        }

        input.checked = !!checked;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }


    // =========================================================================
    // COUNTER DE CARACTERÍSTICAS (dentro de tab-geral agora)
    // =========================================================================

    document.querySelectorAll('input[name="caracteristicas_imovel[]"]').forEach(function (input) {
        input.addEventListener('change', function () {});
    });


    // =========================================================================
    // TABS
    // =========================================================================
    function setActiveTabParam(tabId) {
        if (!history || !history.replaceState) {
            return;
        }

        var url = new URL(window.location.href);

        if (tabId === 'tab-midia') {
            url.searchParams.set('tab', 'midia');
        } else if (tabId === 'tab-plantas') {
            url.searchParams.set('tab', 'plantas');
        } else {
            url.searchParams.delete('tab');
        }

        url.hash = '';
        history.replaceState(null, '', url.toString());
    }

    function getActiveTabId() {
        var activeTab = document.querySelector('.dashboard-tabs .dashboard-tab.is-active');
        return activeTab ? (activeTab.getAttribute('data-tab') || 'tab-geral') : 'tab-geral';
    }

    var btnUpdateEmpreendimento = document.getElementById('btn-update-empreendimento');
    var btnDeleteEmpreendimento = document.querySelector('.js-delete-empreendimento');
    var wizardProgress = document.getElementById('wizard-progress');
    var wizardStepLabel = document.getElementById('wizard-step-label');
    var wizardSteps = Array.prototype.slice.call(document.querySelectorAll('.dashboard-wizard-step'));

    function getWizardActiveTabIndex(tabId) {
        if (tabId === 'tab-midia') {
            return 2;
        }

        if (tabId === 'tab-plantas') {
            return 3;
        }

        return 1;
    }

    function getCurrentMidiaCount() {
        var imgCount = Array.isArray(galleryFiles) ? galleryFiles.length : 0;
        var videoCount = Array.isArray(videosData) ? videosData.length : 0;

        return imgCount + videoCount;
    }

    function getWizardCompletedCount() {
        var total = 0;

        if (IS_EDITING) {
            total++;
        }

        if (getCurrentMidiaCount() > 0) {
            total++;
        }

        if (typeof TOTAL_PLANTAS === 'number' && TOTAL_PLANTAS > 0) {
            total++;
        }

        return total;
    }

    function updateWizardState(tabId) {
        if (!wizardSteps.length) {
            return;
        }

        var activeIndex = getWizardActiveTabIndex(tabId);
        var completedCount = getWizardCompletedCount();
        var progressValue = Math.round((completedCount / 3) * 100);

        if (wizardProgress) {
            wizardProgress.style.width = progressValue + '%';
            wizardProgress.setAttribute('aria-valuenow', String(progressValue));
        }

        if (wizardStepLabel) {
            wizardStepLabel.textContent = 'Etapa ' + activeIndex + ' de 3';
        }

        wizardSteps.forEach(function (step) {
            var stepTab = step.getAttribute('data-wizard-tab') || 'tab-geral';
            var stepIndex = getWizardActiveTabIndex(stepTab);
            var isDone = (stepIndex === 1 && IS_EDITING) || (stepIndex === 2 && getCurrentMidiaCount() > 0) || (stepIndex === 3 && typeof TOTAL_PLANTAS === 'number' && TOTAL_PLANTAS > 0);
            var isDisabled = step.classList.contains('is-disabled');

            step.classList.toggle('is-complete', isDone);
            step.classList.toggle('is-disabled', isDisabled);
        });
    }

    function updateUpdateButtonVisibility(tabId) {
        if (!btnUpdateEmpreendimento) {
            return;
        }

        var shouldHide = tabId !== 'tab-geral';
        btnUpdateEmpreendimento.classList.toggle('is-hidden', shouldHide);
        btnUpdateEmpreendimento.setAttribute('aria-hidden', shouldHide ? 'true' : 'false');
    }

    function updateDeleteButtonVisibility(tabId) {
        if (!btnDeleteEmpreendimento) {
            return;
        }

        var shouldHide = tabId !== 'tab-geral';
        btnDeleteEmpreendimento.classList.toggle('is-hidden', shouldHide);
    }

    document.querySelectorAll('.dashboard-tabs .dashboard-tab').forEach(function (tab) {
        tab.addEventListener('click', function (e) {
            e.preventDefault();

            // Bloqueia aba mídia se desabilitada (novo cadastro)
            if (this.classList.contains('is-disabled')) {
                var targetTab = this.getAttribute('data-tab');
                var mensagem = targetTab === 'tab-plantas'
                    ? 'Salve o empreendimento primeiro para adicionar plantas.'
                    : 'Salve o empreendimento primeiro para adicionar imagens.';
                msgAlert(mensagem, 'warning');
                return;
            }

            var target = this.getAttribute('data-tab');

            // Deactivate all tabs & contents
            document.querySelectorAll('.dashboard-tab').forEach(function (t) { t.classList.remove('is-active'); });
            document.querySelectorAll('.dashboard-tab-content').forEach(function (c) { c.classList.remove('is-active'); });

            // Activate clicked tab & target content
            this.classList.add('is-active');
            var el = document.getElementById(target);
            if (el) el.classList.add('is-active');

            setActiveTabParam(target);
            updateUpdateButtonVisibility(target);
            updateDeleteButtonVisibility(target);
            updateWizardState(target);
        });
    });

    var btnGoToPlantas = document.querySelector('.js-go-tab-plantas');
    if (btnGoToPlantas) {
        btnGoToPlantas.addEventListener('click', function (e) {
            e.preventDefault();

            var tabPlantas = document.querySelector('.dashboard-tabs .dashboard-tab[data-tab="tab-plantas"]');
            if (tabPlantas) {
                tabPlantas.click();
            }
        });
    }

    var activeTab = document.querySelector('.dashboard-tab.is-active');
    var activeTabId = activeTab ? activeTab.getAttribute('data-tab') : 'tab-geral';
    updateUpdateButtonVisibility(activeTabId);
    updateDeleteButtonVisibility(activeTabId);
    updateWizardState(activeTabId);


    // =========================================================================
    // MÁSCARA CEP (00000-000) + Busca ViaCEP
    // =========================================================================
    var inputCep = document.getElementById('input-cep');

    if (inputCep) {
        // Máscara: permite apenas dígitos e insere o hífen automaticamente
        inputCep.addEventListener('input', function () {
            var v = this.value.replace(/\D/g, '').substring(0, 8);
            if (v.length > 5) {
                v = v.substring(0, 5) + '-' + v.substring(5);
            }
            this.value = v;

            // Quando completar 9 chars (00000-000), busca o CEP
            if (v.length === 9) {
                buscarCep(v);
            }
        });
    }

    function setCepLoading(show) {
        var spinner = document.getElementById('cep-spinner');
        if (spinner) spinner.style.display = show ? 'flex' : 'none';
    }

    function consultarCepComFallback(cep) {
        function consultar(url) {
            return fetch(url).then(function (response) {
                if (!response.ok) {
                    throw new Error('Falha ao consultar o CEP.');
                }
                return response.json();
            });
        }

        return consultar('https://viacep.com.br/ws/' + cep + '/json/')
            .catch(function () {
                return null;
            })
            .then(function (data) {
                if (data && !data.erro && data.localidade) {
                    return data;
                }
                if (cep === '88340000') {
                    return { cep: '88340-000', localidade: 'Camboriú', uf: 'SC' };
                }
                return consultar('https://consultadecep.com/ws/' + cep + '/json/');
            });
    }

    function buscarCep(cep) {
        var cepLimpo = cep.replace(/\D/g, '');
        if (cepLimpo.length !== 8) return;

        setCepLoading(true);

        consultarCepComFallback(cepLimpo)
            .then(function (data) {
                setCepLoading(false);

                if (!data || data.erro || !data.localidade) {
                    msgAlert('CEP não encontrado. Verifique e tente novamente.', 'warning');
                    return;
                }

                // Normaliza bairros com sufixo regional (ex.: "Praia Brava de Itajaí" → "Praia Brava")
                if (data.bairro) {
                    data.bairro = data.bairro.replace(/^Praia Brava de .+$/i, 'Praia Brava');
                }

                // Preencher estado (values do select são minúsculos, ViaCEP retorna maiúsculo)
                if (data.uf && selectEstado) {
                    selectEstado.value = data.uf.toLowerCase();
                    // Dispara change para carregar as cidades
                    selectEstado.dispatchEvent(new Event('change'));
                }

                // console.log('Dados CEP:', data);

                // Preencher bairro e endereço
                var inputBairro   = document.getElementById('input-bairro');
                var inputEndereco = document.getElementById('input-endereco');

                if (data.bairro && inputBairro)     inputBairro.value = data.bairro;
                if (data.logradouro && inputEndereco) inputEndereco.value = data.logradouro;

                // Preencher cidade após as options serem carregadas
                if (data.localidade && selectCidade) {
                    // Aguarda o carregamento das cidades (via fetch no change do estado)
                    var tentativas = 0;
                    var intervalo = setInterval(function () {
                        tentativas++;
                        var selecionou = selecionarCidadePorNome(data.localidade);
                        if (selecionou || tentativas > 20) {
                            clearInterval(intervalo);
                            scheduleGeocode();
                        }
                    }, 200);
                } else {
                    scheduleGeocode();
                }
            })
            .catch(function () {
                setCepLoading(false);
            }
        );
    }

    function selecionarCidadePorNome(nomeCidade) {
        if (!selectCidade || !nomeCidade) return false;
        var nome = nomeCidade.toLowerCase();
        for (var i = 0; i < selectCidade.options.length; i++) {
            if (selectCidade.options[i].text.toLowerCase() === nome) {
                selectCidade.selectedIndex = i;
                return true;
            }
        }
        return false;
    }

    function selecionarCidadePorNomeAssincrono(nomeCidade, tentativasMax) {
        return new Promise(function (resolve) {
            var tentativas = 0;
            var limite = typeof tentativasMax === 'number' ? tentativasMax : 20;
            var intervalo = setInterval(function () {
                tentativas++;

                if (selecionarCidadePorNome(nomeCidade)) {
                    clearInterval(intervalo);
                    resolve(true);
                    return;
                }

                if (tentativas >= limite) {
                    clearInterval(intervalo);
                    resolve(false);
                }
            }, 220);
        });
    }


    // =========================================================================
    // DYNAMIC CIDADES (estado → cidade)
    // =========================================================================
    var selectEstado = document.getElementById('select-estado');
    var selectCidade = document.getElementById('select-cidade');

    if (selectEstado && selectCidade) {
        selectEstado.addEventListener('change', function () {
            var estado = this.value;
            selectCidade.innerHTML = '<option value="">Carregando...</option>';

            if (!estado) {
                selectCidade.innerHTML = '<option value="">Selecione o estado primeiro</option>';
                return;
            }

            var formData = new FormData();
            formData.append('estado', estado);

            fetch(SERVICES + 'get-cidades.php', {
                method: 'POST',
                body: formData
            })
            .then(function (res) { return res.text(); })
            .then(function (html) {
                selectCidade.innerHTML = html;
            })
            .catch(function () {
                selectCidade.innerHTML = '<option value="">Erro ao carregar cidades</option>';
            });
        });
    }

    function setFieldValueGenIa(fieldId, value) {
        var field = document.getElementById(fieldId);
        if (!field || typeof value === 'undefined' || value === null) {
            return false;
        }

        var normalized = String(value).trim();
        if (normalized === '') {
            return false;
        }

        field.value = normalized;
        field.classList.add('gen-ia');
        return true;
    }

    function clearGenIaClasses() {
        document.querySelectorAll('.gen-ia').forEach(function (el) {
            el.classList.remove('gen-ia');
        });
    }

    function preencherCamposComIa(data) {
        if (!data || typeof data !== 'object') {
            return;
        }

        clearGenIaClasses();

        setCheckedInput('Apartamento_16', true);

        setFieldValueGenIa('input-incorporacao', data.incorporacao);
        setFieldValueGenIa('input-texto', data.descricao);
        setFieldValueGenIa('input-cep', data.cep);
        setFieldValueGenIa('input-bairro', data.bairro);
        setFieldValueGenIa('input-endereco', data.endereco);
        setFieldValueGenIa('input-numero', data.numero);

        updateTextoCounter();

        var estado = String(data.estado || '').trim().toLowerCase();
        var cidade = String(data.cidade || '').trim();
        var estadoAplicado = false;

        if (selectEstado && estado) {
            selectEstado.value = estado;
            selectEstado.dispatchEvent(new Event('change'));
            estadoAplicado = true;
        }

        var finalizar = function () {
            scheduleGeocode();
        };

        if (cidade) {
            if (estadoAplicado) {
                selecionarCidadePorNomeAssincrono(cidade, 25).then(function (selecionou) {
                    if (!selecionou) {
                        msgAlert('A IA sugeriu a cidade "' + cidade + '", mas não encontrei essa opção na lista do estado selecionado.', 'warning');
                    }
                    finalizar();
                });
            } else if (!selecionarCidadePorNome(cidade)) {
                msgAlert('A IA sugeriu a cidade "' + cidade + '", mas não foi possível selecionar automaticamente.', 'warning');
                finalizar();
            } else {
                finalizar();
            }
        } else {
            finalizar();
        }
    }

    if (btnIaEmpreendimento) {
        btnIaEmpreendimento.addEventListener('click', function () {
            var titulo = inputTitulo ? String(inputTitulo.value || '').replace(/\s+/g, ' ').trim() : '';

            if (titulo.length > 160) {
                titulo = titulo.substring(0, 160).trim();
                if (inputTitulo) {
                    inputTitulo.value = titulo;
                }
            }

            if (titulo.length < 3) {
                msgAlert('Informe o nome do empreendimento para buscar os dados com IA.', 'warning');
                if (inputTitulo && inputTitulo.focus) {
                    inputTitulo.focus();
                }
                return;
            }

            startIaButtonLoadingSequence();

            var nomeConstrutora = '';
            if (typeof CONSTRUTORA_NOME !== 'undefined' && CONSTRUTORA_NOME) {
                nomeConstrutora = String(CONSTRUTORA_NOME).replace(/\s+/g, ' ').trim();
                if (nomeConstrutora.length > 120) {
                    nomeConstrutora = nomeConstrutora.substring(0, 120).trim();
                }
            }

            var payload = {
                titulo: titulo,
                csrf_token: CSRF_TOKEN,
                nome_construtora: nomeConstrutora,
                id_construtora: (typeof CONSTRUTORA_ID !== 'undefined' ? CONSTRUTORA_ID : 0),
                id_construtora_corretor: (document.getElementById('id_construtora_corretor') || {}).value || 0
            };

            $.ajax({
                type: 'POST',
                url: SERVICES + 'cliente-empreendimento-ai-search.php',
                data: payload,
                dataType: 'json',
                timeout: 45000,
                success: function (response) {
                    if (response && response.status === '1' && response.data) {
                        preencherCamposComIa(response.data);

                        // Notificação IA
                        if (empreendimentoNotificationBox && empreendimentoNotificationContent) {
                            // Cancela qualquer timer de auto-hide pendente
                            if (empreendimentoNotificationTimer) {
                                clearTimeout(empreendimentoNotificationTimer);
                                empreendimentoNotificationTimer = null;
                            }
                            empreendimentoNotificationBox.classList.remove('is-hidden', 'is-fading-out', 'is-success', 'is-warning', 'is-danger', 'is-info', 'is-gen-ia');
                            empreendimentoNotificationBox.classList.add('is-gen-ia', 'is-small');
                            empreendimentoNotificationContent.textContent = 'Informações localizadas. Confira os textos abaixo.';
                            scrollToNotification(empreendimentoNotificationBox, 100);
                        }

                        finishIaButtonLoadingSequence();
                    } else {
                        resetIaButtonState();
                        msgAlert((response && response.message) || 'Não foi possível gerar sugestões com IA agora.', 'warning');
                    }
                },
                error: function (xhr) {
                    resetIaButtonState();

                    var msg = 'Falha ao conectar com o serviço de IA.';
                    try {
                        var resp = JSON.parse(xhr.responseText);
                        if (resp.message) {
                            msg = resp.message;
                        }
                    } catch (ex) {}
                    msgAlert(msg, 'error');
                }
            });
        });
    }


    // =========================================================================
    // GALLERY UPLOADER
    // =========================================================================
    var MAX_IMAGES       = 30;
    var galleryUploadInProgress = false;
    var galleryUploadBatchSeq = 0;
    var galleryFiles     = [];  // { file, dataUrl, rotation }
    var galleryInput     = document.getElementById('input-imagens');
    var galleryPreview   = document.getElementById('gallery-preview');
    var galleryEmpty     = document.getElementById('gallery-empty');
    var galleryCount     = document.getElementById('gallery-count');
    var counterMidia     = document.querySelector('.counter-midia');
    var galleryCoverId   = 0;

    document.querySelectorAll('[data-file-input]').forEach(function (trigger) {
        trigger.addEventListener('click', function (e) {
            var inputId = this.getAttribute('data-file-input');
            var input = inputId ? document.getElementById(inputId) : null;

            if (!input) {
                return;
            }

            e.preventDefault();
            input.click();
        });

        trigger.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.click();
            }
        });
    });

    function updateGalleryCounter() {
        var total = galleryFiles.length;
        if (galleryCount)  galleryCount.textContent = total;
        if (counterMidia) {
            var midiaCount = getCurrentMidiaCount();
            counterMidia.textContent = midiaCount;
            counterMidia.classList.toggle('is-active', midiaCount > 0);
        }
        if (galleryEmpty)   galleryEmpty.style.display = total === 0 ? 'flex' : 'none';
        if (galleryPreview) galleryPreview.style.display = total > 0 ? 'grid' : 'none';

        updateWizardState(getActiveTabId());
    }

    function renderGallery() {
        if (!galleryPreview) return;
        galleryPreview.innerHTML = '';

        galleryFiles.forEach(function (item, index) {
            var isCover = galleryCoverId > 0
                ? parseInt(item.id || 0, 10) === galleryCoverId
                : (item.isCover === true || index === 0);

            var card = document.createElement('div');
            card.className = 'gallery-item' + (isCover ? ' is-cover' : '');
            card.setAttribute('draggable', 'true');
            card.setAttribute('data-index', index);

            card.innerHTML =
                (item.isExisting ? '<input type="hidden" name="imagens_existentes[]" value="' + item.arquivo + '" />' : '') +
                '<div class="gallery-item__img" style="transform:rotate(' + (item.rotation || 0) + 'deg)">' +
                    '<img src="' + item.dataUrl + '" alt="Imagem ' + (index + 1) + '" />' +
                '</div>' +
                (isCover ? '<span class="gallery-item__badge"><i class="fa fa-star"></i> Capa</span>' : '') +
                '<div class="gallery-item__actions">' +
                    '<button type="button" class="gallery-btn" data-action="rotate" title="Rotacionar"><i class="fa fa-rotate-right"></i></button>' +
                    (!isCover ? '<button type="button" class="gallery-btn" data-action="cover" title="Tornar capa"><i class="fa fa-star"></i></button>' : '') +
                    '<button type="button" class="gallery-btn is-danger" data-action="remove" title="Excluir"><i class="fa fa-trash"></i></button>' +
                '</div>';

            // Actions — lê data-index dinamicamente (não usa closure) para
            // que funcione mesmo após remoções sem re-renderizar a galeria
            card.querySelectorAll('.gallery-btn').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    var action = this.getAttribute('data-action');
                    var currentIndex = parseInt(this.closest('.gallery-item').getAttribute('data-index'), 10);
                    if (isNaN(currentIndex)) return;
                    if (action === 'remove')  removeGalleryItem(currentIndex);
                    if (action === 'rotate')  rotateGalleryItem(currentIndex);
                    if (action === 'cover')   setCoverGalleryItem(currentIndex);
                });
            });

            // Drag & Drop
            card.addEventListener('dragstart', function (e) {
                e.dataTransfer.setData('text/plain', index);
                this.classList.add('is-dragging');
            });
            card.addEventListener('dragend', function () {
                this.classList.remove('is-dragging');
            });
            card.addEventListener('dragover', function (e) {
                e.preventDefault();
                this.classList.add('is-dragover');
            });
            card.addEventListener('dragleave', function () {
                this.classList.remove('is-dragover');
            });
            card.addEventListener('drop', function (e) {
                e.preventDefault();
                this.classList.remove('is-dragover');
                var fromIndex = parseInt(e.dataTransfer.getData('text/plain'), 10);
                var toIndex   = parseInt(this.getAttribute('data-index'), 10);
                if (!isNaN(fromIndex) && !isNaN(toIndex) && fromIndex !== toIndex) {
                    var moved = galleryFiles.splice(fromIndex, 1)[0];
                    galleryFiles.splice(toIndex, 0, moved);
                    galleryCoverId = 0;
                    galleryFiles.forEach(function (galleryItem) {
                        galleryItem.isCover = false;
                    });
                    if (galleryFiles[0]) {
                        galleryFiles[0].isCover = true;
                    }
                    syncFileInput();
                    renderGallery();
                }
            });

            galleryPreview.appendChild(card);
        });

        updateGalleryCounter();
    }

    function removeGalleryItem(index) {
        var item = galleryFiles[index];
        if (!item) {
            return;
        }

        if (!item.isExisting) {
            animateRemoveGalleryItem(index, function () {
                msgAlert('Imagem removida da seleção.', 'success');
            });
            return;
        }

        var imagemId = parseInt(item.id || 0, 10);
        if (!imagemId) {
            animateRemoveGalleryItem(index, function () {
                msgAlert('Imagem removida da seleção.', 'success');
            });
            return;
        }

        Swal.fire({
            title: 'Excluir imagem?',
            text: 'Essa ação não pode ser desfeita.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d9534f',
            confirmButtonText: 'Sim, excluir',
            cancelButtonText: 'Cancelar',
            cancelButtonColor: '#37ba6b'
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }

            var formData = new FormData();
            formData.append('id_empreendimento', EMPREENDIMENTO_ID);
            formData.append('image_id', imagemId);
            formData.append('csrf_token', CSRF_TOKEN);

            $.ajax({
                type: 'POST',
                url: SERVICES + 'cliente-empreendimento-imagem-delete.php',
                data: formData,
                dataType: 'json',
                processData: false,
                contentType: false,
                timeout: 120000,
                success: function (response) {
                    if (response && response.status === '1') {
                        animateRemoveGalleryItem(index, function () {
                            msgAlert(response.message || 'Imagem excluída com sucesso.', 'success');
                        });
                    } else {
                        msgAlert(response.message || 'Não foi possível excluir a imagem.', 'error');
                    }
                },
                error: function (xhr) {
                    var msg = 'Erro ao conectar com o servidor.';
                    try {
                        var resp = JSON.parse(xhr.responseText);
                        if (resp.message) msg = resp.message;
                    } catch (ex) {}
                    msgAlert(msg, 'error');
                }
            });
        });
    }

    /**
     * Anima a saída do card na galeria e remove do DOM sem re-renderizar tudo.
     * Apenas atualiza data-index dos cards seguintes e o contador.
     */
    function animateRemoveGalleryItem(index, onDone) {
        var card = galleryPreview ? galleryPreview.querySelector('.gallery-item[data-index="' + index + '"]') : null;
        var removedItem = galleryFiles[index];

        function finish() {
            galleryFiles.splice(index, 1);
            syncFileInput();

            if (removedItem && ((galleryCoverId > 0 && parseInt(removedItem.id || 0, 10) === galleryCoverId) || removedItem.isCover === true)) {
                galleryCoverId = 0;
                galleryFiles.forEach(function (galleryItem) {
                    galleryItem.isCover = false;
                });
                if (galleryFiles[0]) {
                    galleryFiles[0].isCover = true;
                }
                renderGallery();
                if (typeof onDone === 'function') onDone();
                return;
            }

            // Remove o card do DOM
            if (card && card.parentNode) {
                card.parentNode.removeChild(card);
            }

            // Atualiza data-index dos cards restantes (shift pra baixo após o removido)
            if (galleryPreview) {
                var remaining = galleryPreview.querySelectorAll('.gallery-item');
                remaining.forEach(function (c) {
                    var currentIdx = parseInt(c.getAttribute('data-index'), 10);
                    if (!isNaN(currentIdx) && currentIdx > index) {
                        c.setAttribute('data-index', currentIdx - 1);
                    }
                });

                // Se removeu o índice 0, o novo índice 0 vira capa
                if (index === 0 && remaining.length > 0) {
                    var newCover = remaining[0];
                    newCover.classList.add('is-cover');
                    // Adiciona badge de capa se não existir
                    if (!newCover.querySelector('.gallery-item__badge')) {
                        var badge = document.createElement('span');
                        badge.className = 'gallery-item__badge';
                        badge.innerHTML = '<i class="fa fa-star"></i> Capa';
                        newCover.appendChild(badge);
                    }
                    // Remove botão "tornar capa" do novo cover
                    var coverBtn = newCover.querySelector('.gallery-btn[data-action="cover"]');
                    if (coverBtn) coverBtn.remove();
                }
            }

            updateGalleryCounter();
            if (typeof onDone === 'function') onDone();
        }

        if (!card) {
            finish();
            return;
        }

        card.classList.add('is-removing');
        setTimeout(finish, 350);
    }

    function rotateGalleryItem(index) {
        galleryFiles[index].rotation = ((galleryFiles[index].rotation || 0) + 90) % 360;
        renderGallery();
    }

    function setCoverGalleryItem(index) {
        index = parseInt(index, 10);
        if (isNaN(index) || index <= 0 || index >= galleryFiles.length) {
            return;
        }

        var item = galleryFiles[index];
        if (!item) {
            return;
        }

        var previousCoverId = galleryCoverId;
        var previousCoverItem = galleryFiles.find(function (galleryItem) {
            return galleryCoverId > 0
                ? parseInt(galleryItem.id || 0, 10) === galleryCoverId
                : galleryItem.isCover === true;
        });

        galleryCoverId = parseInt(item.id || 0, 10);
        galleryFiles.forEach(function (galleryItem) {
            galleryItem.isCover = galleryItem === item;
        });
        syncFileInput();
        renderGallery();

        if (!item.isExisting || !item.id) {
            msgAlert('Imagem definida como capa. A alteração será gravada ao atualizar o empreendimento.', 'success');
            return;
        }

        var formData = new FormData();
        formData.append('id_empreendimento', EMPREENDIMENTO_ID);
        formData.append('image_id', parseInt(item.id, 10));
        formData.append('csrf_token', CSRF_TOKEN);

        $.ajax({
            type: 'POST',
            url: SERVICES + 'cliente-empreendimento-imagem-capa.php',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            timeout: 120000,
            success: function (response) {
                if (response && response.status === '1') {
                    msgAlert(response.message || 'Imagem definida como capa.', 'success');
                    return;
                }

                galleryCoverId = previousCoverId;
                galleryFiles.forEach(function (galleryItem) {
                    galleryItem.isCover = galleryItem === previousCoverItem;
                });
                syncFileInput();
                renderGallery();
                msgAlert((response && response.message) || 'Não foi possível definir a imagem como capa.', 'error');
            },
            error: function (xhr) {
                galleryCoverId = previousCoverId;
                galleryFiles.forEach(function (galleryItem) {
                    galleryItem.isCover = galleryItem === previousCoverItem;
                });
                syncFileInput();
                renderGallery();

                var message = 'Erro ao conectar com o servidor.';
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.message) message = response.message;
                } catch (ex) {}
                msgAlert(message, 'error');
            }
        });
    }

    // Reconstrói o FileList do input a partir do array (apenas novos arquivos)
    function syncFileInput() {
        var dt = new DataTransfer();
        galleryFiles.forEach(function (item) {
            if (!item.isExisting) dt.items.add(item.file);
        });
        galleryInput.files = dt.files;
    }

    function removeGalleryTempBatch(batchId) {
        galleryFiles = galleryFiles.filter(function (item) {
            return item.uploadBatchId !== batchId;
        });
        syncFileInput();
        renderGallery();
    }

    function finalizeGalleryBatch(batchId, uploadedImages) {
        var createdImages = Array.isArray(uploadedImages) ? uploadedImages : [];

        // Modifica os itens no próprio array (evita duplicação por compartilhamento de referências)
        var batchIndex = 0;
        for (var i = 0; i < galleryFiles.length; i++) {
            var item = galleryFiles[i];
            if (item.uploadBatchId !== batchId) continue;

            var createdImage = createdImages[batchIndex] || null;

            item.isExisting = true;
            item.id = createdImage && createdImage.id ? createdImage.id : (item.id || 0);
            item.arquivo = createdImage && createdImage.arquivo ? createdImage.arquivo : (item.arquivo || '');
            item.dataUrl = createdImage && createdImage.dataUrl ? createdImage.dataUrl : (item.dataUrl || '');
            if (item.isCover && item.id) {
                galleryCoverId = parseInt(item.id, 10);
            }
            delete item.file;
            delete item.uploadBatchId;
            batchIndex++;
        }

        syncFileInput();
        renderGallery();
    }

    function uploadGalleryBatch(files, batchId) {
        if (!files || !files.length) {
            return;
        }

        if (!EMPREENDIMENTO_ID || Number(EMPREENDIMENTO_ID) <= 0) {
            msgAlert('Salve o empreendimento primeiro para enviar imagens.', 'warning');
            removeGalleryTempBatch(batchId);
            return;
        }

        galleryUploadInProgress = true;
        showUploadProgress(true);
        if (progressLabel) progressLabel.innerHTML = '<i class="fa fa-refresh fa-spin mr5"></i> Enviando imagens...';

        var formData = new FormData();
        formData.append('id_empreendimento', EMPREENDIMENTO_ID);
        formData.append('csrf_token', CSRF_TOKEN);

        // Chave única para tracking de progresso do processamento server-side
        var uploadKey = 'emp_' + EMPREENDIMENTO_ID + '_' + Date.now() + '_' + Math.random().toString(36).substr(2, 10);
        formData.append('upload_key', uploadKey);

        files.forEach(function (file) {
            formData.append('imagens[]', file);
        });

        // Polling do progresso de processamento (server-side)
        // Usa setTimeout recursivo (não setInterval) para evitar
        // empilhamento de requisições e cancelamentos pelo navegador.
        var processingPollTimer = null;
        var processingPollStopped = false;

        function scheduleNextPoll() {
            if (processingPollStopped) return;

            processingPollTimer = setTimeout(function () {
                $.ajax({
                    type: 'GET',
                    url: SERVICES + 'cliente-empreendimento-imagem-progress.php?key=' + encodeURIComponent(uploadKey),
                    dataType: 'json',
                    timeout: 5000
                }).then(function (resp) {
                    if (processingPollStopped) return;

                    if (resp && resp.total > 0) {
                        // Mapeia: upload (0-90%) + processamento (90-100%)
                        var processingPct = Math.round((resp.processed / resp.total) * 10);
                        var totalPct = Math.min(100, 90 + processingPct);
                        setUploadProgress(totalPct);

                        if (progressLabel) {
                            progressLabel.innerHTML = '<i class="fa fa-refresh fa-spin mr5"></i> Processando ' + resp.processed + ' de ' + resp.total + ' imagens...';
                        }

                        if (resp.done) {
                            stopProcessingPoll();
                            setUploadProgress(100);
                            if (progressLabel) {
                                progressLabel.innerHTML = '<i class="fa fa-check mr5"></i> Finalizando...';
                            }
                            return;
                        }
                    }

                    // Agenda próxima consulta
                    scheduleNextPoll();
                }).fail(function () {
                    if (processingPollStopped) return;
                    // Silencia erros e tenta de novo
                    scheduleNextPoll();
                });
            }, 1000);
        }

        function startProcessingPoll() {
            if (processingPollTimer) return; // já iniciado
            processingPollStopped = false;
            scheduleNextPoll();
        }

        function stopProcessingPoll() {
            processingPollStopped = true;
            if (processingPollTimer) {
                clearTimeout(processingPollTimer);
                processingPollTimer = null;
            }
        }

        $.ajax({
            type: 'POST',
            url: SERVICES + 'cliente-empreendimento-imagem.php',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            timeout: 300000,
            xhr: function () {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function (evt) {
                    if (evt.lengthComputable) {
                        // Upload ocupa 0-90% da barra
                        var pct = Math.round((evt.loaded / evt.total) * 90);
                        setUploadProgress(pct);
                        if (pct >= 90 && progressLabel) {
                            progressLabel.innerHTML = '<i class="fa fa-refresh fa-spin mr5"></i> Processando imagens...';
                            startProcessingPoll();
                        }
                    }
                });
                return xhr;
            },
            success: function (response) {
                stopProcessingPoll();
                setUploadProgress(100);

                if (progressLabel) {
                    progressLabel.innerHTML = '<i class="fa fa-check mr5"></i> Concluído!';
                }

                if (response && response.status === '1') {
                    finalizeGalleryBatch(batchId, response.images || []);
                    msgAlert(response.message || 'Imagens enviadas com sucesso.', 'success');

                    // Pequena pausa para o usuário ver 100% antes de esconder
                    setTimeout(function () {
                        showUploadProgress(false);
                    }, 800);
                    return;
                }

                removeGalleryTempBatch(batchId);
                msgAlert(response.message || 'Não foi possível enviar as imagens.', 'error');
                setTimeout(function () {
                    showUploadProgress(false);
                }, 800);
            },
            error: function (xhr) {
                stopProcessingPoll();
                setUploadProgress(100);
                removeGalleryTempBatch(batchId);
                var msg = 'Erro ao conectar com o servidor.';
                try {
                    var resp = JSON.parse(xhr.responseText);
                    if (resp.message) msg = resp.message;
                } catch (ex) {}
                msgAlert(msg, 'error');
                setTimeout(function () {
                    showUploadProgress(false);
                }, 800);
            },
            complete: function () {
                stopProcessingPoll();
                galleryUploadInProgress = false;
                // Não esconde aqui — success/error já tratam com delay
            }
        });
    }

    if (galleryInput) {
        galleryInput.addEventListener('change', function () {
            var files = Array.from(this.files);
            var espaco = MAX_IMAGES - galleryFiles.length;
            if (espaco <= 0) return;

            var novos = files.slice(0, espaco);
            if (!novos.length) return;

            var batchId = ++galleryUploadBatchSeq;

            var carregados = 0;
            novos.forEach(function (file) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    galleryFiles.push({ file: file, dataUrl: e.target.result, rotation: 0, uploadBatchId: batchId });
                    carregados++;
                    if (carregados === novos.length) {
                        syncFileInput();
                        renderGallery();
                        uploadGalleryBatch(novos, batchId);
                    }
                };
                reader.readAsDataURL(file);
            });
        });
    }

    updateGalleryCounter();

    // Inicializa a galeria com imagens existentes (modo edição)
    if (typeof EXISTING_GALLERY_IMAGES !== 'undefined' && EXISTING_GALLERY_IMAGES.length > 0) {
        EXISTING_GALLERY_IMAGES.forEach(function (img) {
            galleryFiles.push({
                id: img.id || 0,
                dataUrl: img.dataUrl,
                arquivo: img.arquivo,
                isExisting: true,
                isCover: galleryFiles.length === 0,
                rotation: 0
            });
        });
        if (galleryFiles[0] && galleryFiles[0].id) {
            galleryCoverId = parseInt(galleryFiles[0].id, 10);
        }
        renderGallery();
    }


    // =========================================================================
    // GOOGLE MAPS - Geocoding automático ao preencher endereço
    // =========================================================================
    var map, marker;
    var mapContainer   = document.getElementById('mapa-empreendimento');
    var inputLatitude  = document.getElementById('input-latitude');
    var inputLongitude = document.getElementById('input-longitude');
    var geocodeTimer   = null;

    function getEnderecoCompleto() {
        var endereco   = (document.getElementById('input-endereco') || {}).value || '';
        var numero     = (document.getElementById('input-numero') || {}).value || '';
        var bairro     = (document.getElementById('input-bairro') || {}).value || '';
        var cidadeEl   = document.getElementById('select-cidade') || {};
        var cidadeText = cidadeEl.selectedIndex > 0 ? cidadeEl.options[cidadeEl.selectedIndex].text : '';
        var estado     = (document.getElementById('select-estado') || {}).value || '';

        var parts = [endereco, numero, bairro, cidadeText, estado].filter(Boolean);
        return parts.join(', ') + ', Brasil';
    }

    function isEnderecoSuficiente() {
        var estado   = (document.getElementById('select-estado') || {}).value || '';
        var cidadeEl = document.getElementById('select-cidade') || {};
        var cidade   = cidadeEl.selectedIndex > 0 ? cidadeEl.value : '';
        var endereco = (document.getElementById('input-endereco') || {}).value || '';

        return estado !== '' && cidade !== '' && endereco.length >= 3;
    }

    function initMap(lat, lng) {
        if (typeof google === 'undefined' || !google.maps || !google.maps.Map || !mapContainer) return;

        mapContainer.innerHTML = '';
        mapContainer.style.display = 'block';

        var position = { lat: lat, lng: lng };

        map = new google.maps.Map(mapContainer, {
            center: position,
            zoom: 16,
            mapId: GOOGLE_MAP_ID,
            mapTypeControl: false,
            streetViewControl: false,
        });

        google.maps.importLibrary('marker').then(function (lib) {
            marker = new lib.AdvancedMarkerElement({
                position: position,
                map: map,
                gmpDraggable: true,
            });

            marker.addListener('dragend', function () {
                var pos = marker.position;
                inputLatitude.value  = pos.lat.toFixed(8);
                inputLongitude.value = pos.lng.toFixed(8);
            });
        });
    }

    function updateMap(lat, lng) {
        if (inputLatitude)  inputLatitude.value  = lat.toFixed(8);
        if (inputLongitude) inputLongitude.value = lng.toFixed(8);

        if (map && marker) {
            var pos = { lat: lat, lng: lng };
            map.setCenter(pos);
            marker.position = pos;
        } else {
            initMap(lat, lng);
        }
    }

    function geocodeEndereco() {
        if (!isEnderecoSuficiente()) return;
        if (typeof google === 'undefined' || !google.maps || !google.maps.Geocoder) return;

        var address = getEnderecoCompleto();
        if (!address || address.length < 10) return;

        var geocoder = new google.maps.Geocoder();
        geocoder.geocode({ address: address }, function (results, status) {
            if (status === 'OK' && results[0]) {
                var loc = results[0].geometry.location;
                updateMap(loc.lat(), loc.lng());
            }
        });
    }

    // Dispara geocoding com debounce após alteração nos campos de endereço
    function scheduleGeocode() {
        clearTimeout(geocodeTimer);
        geocodeTimer = setTimeout(geocodeEndereco, 800);
    }

    // Campos que disparam a geocodificação automática
    var camposEndereco = ['input-endereco', 'input-numero', 'input-bairro', 'input-cep'];

    camposEndereco.forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('input', scheduleGeocode);
    });

    // Selects disparam no change
    ['select-estado', 'select-cidade'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('change', scheduleGeocode);
    });

    // Se já existem coordenadas (edição), inicializa o mapa
    // A API é carregada via footer (async defer), aguarda estar disponível
    if (inputLatitude && inputLongitude) {
        var existingLat = parseFloat(inputLatitude.value);
        var existingLng = parseFloat(inputLongitude.value);
        if (!isNaN(existingLat) && !isNaN(existingLng) && existingLat !== 0) {
            (function waitGoogleMaps() {
                if (typeof google !== 'undefined' && google.maps && google.maps.Map) {
                    initMap(existingLat, existingLng);
                } else {
                    setTimeout(waitGoogleMaps, 150);
                }
            })();
        }
    }


    // =========================================================================
    // FORM VALIDATION & SUBMISSION (AJAX)
    // =========================================================================
    var formEmpreendimento = document.getElementById('form-empreendimento');
    var btnSubmit = formEmpreendimento ? formEmpreendimento.querySelector('button[type="submit"]') : null;

    // Limpa todas as marcações de erro
    function clearFieldErrors() {
        document.querySelectorAll('.field-error-msg').forEach(function (el) {
            el.style.display = 'none';
        });
        document.querySelectorAll('.input-error').forEach(function (el) {
            el.classList.remove('input-error');
        });
    }

    // Marca um campo como inválido e retorna o elemento (para scroll)
    function markFieldError(fieldId) {
        var field = document.getElementById(fieldId);
        if (!field) return null;

        field.classList.add('input-error');

        // Encontra o label-irmão com .field-error-msg
        var formGroup = field.closest('.form-group') || field.closest('.column');
        if (formGroup) {
            var errMsg = formGroup.querySelector('.field-error-msg');
            if (errMsg) errMsg.style.display = 'inline';
        }
        return field;
    }

    // Marca o grupo de checkboxes (categoria) como erro
    function markCategoriaError() {
        var wrapper = document.getElementById('field-categoria');
        if (!wrapper) return null;

        var errMsg = wrapper.querySelector('.field-error-msg');
        if (errMsg) errMsg.style.display = 'inline';
        return wrapper;
    }

    // Marca o grupo de radios (estágio obra) como erro
    function markEstagioError() {
        var wrapper = document.getElementById('field-estagio');
        if (!wrapper) return null;

        var errMsg = wrapper.querySelector('.field-error-msg');
        if (errMsg) errMsg.style.display = 'inline';
        return wrapper;
    }

    function isEstagioNaPlanta() {
        return !!document.querySelector('input[name="estagio_obra"][value="1"]:checked');
    }

    function syncDataLancamentoField() {
        if (!inputDataLancamento) return;

        var isRequired = isEstagioNaPlanta();
        inputDataLancamento.required = isRequired;
        inputDataLancamento.disabled = !isRequired;
        inputDataLancamento.setAttribute('aria-disabled', isRequired ? 'false' : 'true');

        if (!isRequired) {
            inputDataLancamento.value = '';
            inputDataLancamento.classList.remove('input-error');

            var formGroup = inputDataLancamento.closest('.form-group');
            if (formGroup) {
                var errMsg = formGroup.querySelector('.field-error-msg');
                if (errMsg) errMsg.style.display = 'none';
            }
        }
    }

    document.querySelectorAll('input[name="estagio_obra"]').forEach(function (input) {
        input.addEventListener('change', syncDataLancamentoField);
    });

    syncDataLancamentoField();

    function isValidDateBR(value) {
        if (!/^\d{2}\/\d{2}\/\d{4}$/.test(value)) {
            return false;
        }

        var parts = value.split('/');
        var day = parseInt(parts[0], 10);
        var month = parseInt(parts[1], 10);
        var year = parseInt(parts[2], 10);
        var date = new Date(year, month - 1, day);

        return date.getFullYear() === year &&
            date.getMonth() === month - 1 &&
            date.getDate() === day;
    }

    function validateForm() {
        clearFieldErrors();
        var firstErrorField = null;

        var rules = [
            { id: 'id_construtora_corretor', check: function () {
                var field = document.getElementById('id_construtora_corretor');
                return !field || field.disabled || field.value.trim() !== '';
            } },
            { id: 'input-titulo',    check: function () { return (document.getElementById('input-titulo') || {}).value.trim() !== ''; } },
            { id: 'input-incorporacao', check: function () { return (document.getElementById('input-incorporacao') || {}).value.trim() !== ''; } },
            { id: 'categoria',       check: function () { return document.querySelectorAll('input[name="categoria[]"]:checked').length > 0; }, markFn: markCategoriaError },
            { id: 'input-cep',       check: function () { return (document.getElementById('input-cep') || {}).value.trim() !== ''; } },
            { id: 'select-estado',   check: function () { return (document.getElementById('select-estado') || {}).value.trim() !== ''; } },
            { id: 'select-cidade',   check: function () { return (document.getElementById('select-cidade') || {}).value.trim() !== ''; } },
            { id: 'input-bairro',    check: function () { return (document.getElementById('input-bairro') || {}).value.trim() !== ''; } },
            { id: 'input-endereco',  check: function () { return (document.getElementById('input-endereco') || {}).value.trim() !== ''; } },
            { id: 'estagio_obra',    check: function () { return document.querySelectorAll('input[name="estagio_obra"]:checked').length > 0; }, markFn: markEstagioError },
            { id: 'input-data_entrega', check: function () {
                var field = document.getElementById('input-data_entrega') || {};
                var value = (field.value || '').trim();
                return value !== '' && isValidDateBR(value);
            } },
            { id: 'input-data_lancamento', check: function () {
                if (!isEstagioNaPlanta()) {
                    return true;
                }

                var field = document.getElementById('input-data_lancamento') || {};
                var value = (field.value || '').trim();
                return value !== '' && isValidDateBR(value);
            } },
        ];

        var hasErrors = false;

        rules.forEach(function (rule) {
            if (!rule.check()) {
                hasErrors = true;
                var el;
                if (rule.markFn) {
                    el = rule.markFn();
                } else {
                    el = markFieldError(rule.id);
                }
                if (!firstErrorField && el) {
                    firstErrorField = el;
                }
            }
        });

        return { valid: !hasErrors, firstErrorField: firstErrorField };
    }

    function scrollToField(el) {
        if (!el) return;

        // Garante que a aba Geral esteja visível
        var tabGeral = document.querySelector('[data-tab="tab-geral"]');
        if (tabGeral) tabGeral.click();

        setTimeout(function () {
            // Calcula posição com offset do header fixo
            var header = document.querySelector('header');
            var headerHeight = header ? header.offsetHeight : 95;
            var top = el.getBoundingClientRect().top + window.pageYOffset - headerHeight - 20;
            window.scrollTo({ top: top, behavior: 'smooth' });
            if (el.focus) el.focus();
        }, 100);
    }

    function setSubmitLoading(loading) {
        if (!btnSubmit) return;
        if (loading) {
            btnSubmit.classList.add('is-loading');
            btnSubmit.disabled = true;
        } else {
            btnSubmit.classList.remove('is-loading');
            btnSubmit.disabled = false;
        }
    }

    // Progress bar helpers
    var progressWrapper = document.getElementById('upload-progress');
    var progressBar     = document.getElementById('upload-progress-bar');
    var progressPercent = document.getElementById('upload-progress-percent');
    var progressLabel   = document.querySelector('.upload-progress__label');

    function setUploadProgress(percent) {
        if (progressBar)     progressBar.style.width = percent + '%';
        if (progressPercent) progressPercent.textContent = percent + '%';
    }

    function showUploadProgress(show) {
        if (!progressWrapper) return;
        if (show) {
            progressWrapper.classList.add('is-visible');
        } else {
            progressWrapper.classList.remove('is-visible');
            setUploadProgress(0);
        }
    }

    function redirectAfterAlert(url, delay) {
        setTimeout(function () {
            if (url) {
                window.location.href = url;
            } else {
                window.location.reload();
            }
        }, typeof delay === 'number' ? delay : 250);
    }

    if (formEmpreendimento) {
        formEmpreendimento.addEventListener('submit', function (e) {
            e.preventDefault();

            if (galleryUploadInProgress) {
                msgAlert('Aguarde o envio das imagens finalizar antes de atualizar o empreendimento.', 'warning');
                return;
            }

            var result = validateForm();
            if (!result.valid) {
                scrollToField(result.firstErrorField);
                msgAlert('Preencha todos os campos obrigatórios.', 'warning');
                return;
            }

            setSubmitLoading(true);
            showUploadProgress(true);
            if (progressLabel) progressLabel.innerHTML = '<i class="fa fa-refresh fa-spin mr5"></i> Enviando...';

            var formData = new FormData(formEmpreendimento);
            var imagensExistentesOrdenadas = galleryFiles.filter(function (item) {
                return item.isExisting && item.arquivo;
            });

            imagensExistentesOrdenadas.sort(function (firstItem, secondItem) {
                var firstIsCover = galleryCoverId > 0
                    ? parseInt(firstItem.id || 0, 10) === galleryCoverId
                    : firstItem.isCover === true;
                var secondIsCover = galleryCoverId > 0
                    ? parseInt(secondItem.id || 0, 10) === galleryCoverId
                    : secondItem.isCover === true;

                return Number(secondIsCover) - Number(firstIsCover);
            });

            formData.delete('imagens_existentes[]');
            imagensExistentesOrdenadas.forEach(function (item) {
                formData.append('imagens_existentes[]', item.arquivo);
            });

            $.ajax({
                type: 'POST',
                url: SERVICES + 'cliente-empreendimento-save.php',
                data: formData,
                dataType: 'json',
                processData: false,
                contentType: false,
                timeout: 120000,
                xhr: function () {
                    var xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener('progress', function (evt) {
                        if (evt.lengthComputable) {
                            var pct = Math.round((evt.loaded / evt.total) * 100);
                            setUploadProgress(pct);
                            if (pct >= 100 && progressLabel) {
                                progressLabel.innerHTML = '<i class="fa fa-refresh fa-spin mr5"></i> Processando...';
                            }
                        }
                    });
                    return xhr;
                },
                success: function (response) {
                    if (response && response.status === '1') {
                        setUploadProgress(100);

                        function buildRedirectWithTab(url, tabName) {
                            var finalUrl = url || window.location.href;
                            if (!finalUrl) {
                                return finalUrl;
                            }

                            var hasQuery = finalUrl.indexOf('?') !== -1;
                            var hasHash = finalUrl.indexOf('#') !== -1;
                            var separator = hasQuery ? '&' : '?';

                            if (hasHash) {
                                finalUrl = finalUrl.split('#')[0];
                            }

                            return finalUrl + separator + 'tab=' + encodeURIComponent(tabName);
                        }

                        if (!IS_EDITING) {
                            var redirectUrl = response.redirect || '';
                            if (redirectUrl) {
                                redirectUrl += (redirectUrl.indexOf('?') !== -1 ? '&' : '?') + 'tab=midia';
                            }

                            setPendingEmpreendimentoNotice('Agora cadastre as imagens do empreendimento.', 'success');
                            redirectAfterAlert(redirectUrl, 0);
                        } else {
                            var redirectUrlEdit = response.redirect || '';
                            if (TOTAL_PLANTAS === 0) {
                                redirectUrlEdit = buildRedirectWithTab(redirectUrlEdit, 'plantas');
                            }

                            Swal.fire({
                                title: 'Sucesso!',
                                html: TOTAL_PLANTAS === 0
                                    ? 'Empreendimento atualizado com sucesso!<br>Agora você já pode cadastrar suas plantas.'
                                    : (response.message || 'Empreendimento atualizado com sucesso!'),
                                icon: 'success',
                                confirmButtonText: TOTAL_PLANTAS === 0 ? 'Prosseguir' : 'Ok'
                            }).then(function () {
                                redirectAfterAlert(redirectUrlEdit);
                            });
                        }
                    } else {
                        msgAlert(response.message || 'Erro ao salvar.', 'error');
                    }
                },
                error: function (xhr) {
                    var msg = 'Erro ao conectar com o servidor.';
                    try {
                        var resp = JSON.parse(xhr.responseText);
                        if (resp.message) msg = resp.message;
                    } catch (ex) {}
                    msgAlert(msg, 'error');
                },
                complete: function () {
                    setSubmitLoading(false);
                    showUploadProgress(false);
                }
            });
        });
    }

    var btnDeleteEmpreendimento = document.querySelector('.js-delete-empreendimento');

    if (btnDeleteEmpreendimento) {
        btnDeleteEmpreendimento.addEventListener('click', function (e) {
            e.preventDefault();

            var empreendimentoId = this.getAttribute('data-empreendimento-id');
            var csrfToken = this.getAttribute('data-csrf-token') || CSRF_TOKEN;

            Swal.fire({
                title: 'Excluir empreendimento?',
                text: 'Essa ação não pode ser desfeita.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d9534f',
                confirmButtonText: 'Sim, excluir',
                cancelButtonText: 'Cancelar',
                cancelButtonColor: '#37ba6b',
            }).then(function (result) {
                if (!result.isConfirmed && !result.value) {
                    return;
                }

                var formData = new FormData();
                formData.append('id_empreendimento', empreendimentoId || EMPREENDIMENTO_ID);
                formData.append('csrf_token', csrfToken);

                $.ajax({
                    type: 'POST',
                    url: SERVICES + 'cliente-empreendimento-delete.php',
                    data: formData,
                    dataType: 'json',
                    processData: false,
                    contentType: false,
                    timeout: 120000,
                    success: function (response) {
                        if (response && response.status === '1') {
                            Swal.fire({
                                title: 'Sucesso!',
                                text: response.message || 'Empreendimento excluído com sucesso!',
                                icon: 'success',
                                confirmButtonText: 'Ok'
                            }).then(function () {
                                redirectAfterAlert(response.redirect);
                            });
                        } else {
                            msgAlert(response.message || 'Não foi possível excluir o empreendimento.', 'error');
                        }
                    },
                    error: function (xhr) {
                        var msg = 'Erro ao conectar com o servidor.';
                        try {
                            var resp = JSON.parse(xhr.responseText);
                            if (resp.message) msg = resp.message;
                        } catch (ex) {}
                        msgAlert(msg, 'error');
                    }
                });
            });
        });
    }

    var btnDeletePlantas = document.querySelectorAll('.js-delete-planta');

    if (btnDeletePlantas && btnDeletePlantas.length) {
        btnDeletePlantas.forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();

                var plantaId = this.getAttribute('data-planta-id');
                var empreendimentoId = this.getAttribute('data-empreendimento-id');
                var csrfToken = this.getAttribute('data-csrf-token') || CSRF_TOKEN;

                Swal.fire({
                    title: 'Excluir planta?',
                    text: 'Essa ação não pode ser desfeita.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d9534f',
                    confirmButtonText: 'Sim, excluir',
                    cancelButtonText: 'Cancelar',
                    cancelButtonColor: '#37ba6b',
                }).then(function (result) {
                    if (!result.isConfirmed && !result.value) {
                        return;
                    }

                    var formData = new FormData();
                    formData.append('id_planta', plantaId || 0);
                    formData.append('id_empreendimento', empreendimentoId || EMPREENDIMENTO_ID);
                    formData.append('csrf_token', csrfToken);

                    $.ajax({
                        type: 'POST',
                        url: SERVICES + 'cliente-empreendimento-planta-delete.php',
                        data: formData,
                        dataType: 'json',
                        processData: false,
                        contentType: false,
                        timeout: 120000,
                        success: function (response) {
                            if (response && response.status === '1') {
                                Swal.fire({
                                    title: 'Sucesso!',
                                    text: response.message || 'Planta excluída com sucesso!',
                                    icon: 'success',
                                    confirmButtonText: 'Ok'
                                }).then(function () {
                                    redirectAfterAlert(response.redirect || window.location.href);
                                });
                            } else {
                                msgAlert(response.message || 'Não foi possível excluir a planta.', 'error');
                            }
                        },
                        error: function (xhr) {
                            var msg = 'Erro ao conectar com o servidor.';
                            try {
                                var resp = JSON.parse(xhr.responseText);
                                if (resp.message) msg = resp.message;
                            } catch (ex) {}
                            msgAlert(msg, 'error');
                        }
                    });
                });
            });
        });
    }


    // =========================================================================
    // VÍDEOS - MULTI-VIDEO MANAGEMENT (AJAX)
    // =========================================================================
    var videosList      = document.getElementById('videos-list');
    var videosEmpty     = document.getElementById('videos-empty');
    var btnAddVideo     = document.getElementById('btn-add-video');
    var inputVideoUrl   = document.getElementById('input-video-url');
    var videoLoading    = document.getElementById('video-loading');
    var videosData      = []; // { id, video }

    function getVideoEmbedUrl(code) {
        // YouTube codes are alphanumeric+dash, Vimeo are numeric
        if (/^\d+$/.test(code)) {
            return 'https://player.vimeo.com/video/' + code;
        }
        return 'https://www.youtube.com/embed/' + code;
    }

    function getVideoThumb(code) {
        if (/^\d+$/.test(code)) {
            return ''; // Vimeo thumbs need API call; use embed instead
        }
        return 'https://img.youtube.com/vi/' + code + '/mqdefault.jpg';
    }

    function updateVideosCounter() {
        var total = videosData.length;
        if (counterMidia) {
            var imgCount = galleryFiles.length;
            counterMidia.textContent = imgCount + total;
            counterMidia.classList.toggle('is-active', (imgCount + total) > 0);
        }
        if (videosEmpty) videosEmpty.style.display = total > 0 ? 'flex' : 'none';
        if (videosList)  videosList.style.display   = total > 0 ? 'grid' : 'none';

        updateWizardState(getActiveTabId());
    }

    function renderVideos() {
        if (!videosList) return;
        videosList.innerHTML = '';

        videosData.forEach(function (vid, index) {
            var card = document.createElement('div');
            card.className = 'video-card';

            var thumb = getVideoThumb(vid.video);

            card.innerHTML =
                '<div class="video-card__preview">' +
                    (thumb
                        ? '<img src="' + thumb + '" alt="Video" />'
                        : '<iframe src="' + getVideoEmbedUrl(vid.video) + '" frameborder="0" allowfullscreen></iframe>'
                    ) +
                '</div>' +
                '<div class="video-card__actions">' +
                    '<button type="button" class="gallery-btn is-danger btn-delete-video" data-index="' + index + '" title="Excluir">' +
                        '<i class="fa fa-trash"></i>' +
                    '</button>' +
                '</div>';

            card.querySelector('.btn-delete-video').addEventListener('click', function () {
                deleteVideo(index);
            });

            videosList.appendChild(card);
        });

        updateVideosCounter();
    }

    function addVideo() {
        if (!inputVideoUrl) return;
        var url = inputVideoUrl.value.trim();

        if (!url) {
            msgAlert('Informe a URL do vídeo.', 'warning');
            return;
        }

        if (videoLoading) videoLoading.style.display = 'inline';
        if (btnAddVideo) btnAddVideo.disabled = true;

        var formData = new FormData();
        formData.append('action', 'salvar');
        formData.append('video_url', url);
        formData.append('id_empreendimento', EMPREENDIMENTO_ID);
        formData.append('csrf_token', CSRF_TOKEN);

        $.ajax({
            type: 'POST',
            url: SERVICES + 'cliente-empreendimento-video.php',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            timeout: 15000,
            success: function (response) {
                if (response && response.status === '1' && response.video) {
                    videosData.push({ id: response.video.id, video: response.video.video });
                    inputVideoUrl.value = '';
                    renderVideos();
                    msgAlert(response.message || 'Vídeo adicionado!', 'success');
                } else {
                    msgAlert(response.message || 'Erro ao adicionar vídeo.', 'error');
                }
            },
            error: function (xhr) {
                var msg = 'Erro ao conectar com o servidor.';
                try {
                    var resp = JSON.parse(xhr.responseText);
                    if (resp.message) msg = resp.message;
                } catch (ex) {}
                msgAlert(msg, 'error');
            },
            complete: function () {
                if (videoLoading) videoLoading.style.display = 'none';
                if (btnAddVideo) btnAddVideo.disabled = false;
            }
        });
    }

    function deleteVideo(index) {
        var vid = videosData[index];
        if (!vid) return;

        Swal.fire({
            title: 'Remover vídeo?',
            text: 'Essa ação não pode ser desfeita.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sim, remover',
            cancelButtonText: 'Cancelar'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            var formData = new FormData();
            formData.append('action', 'deletar');
            formData.append('video_id', vid.id);
            formData.append('id_empreendimento', EMPREENDIMENTO_ID);
            formData.append('csrf_token', CSRF_TOKEN);

            $.ajax({
                type: 'POST',
                url: SERVICES + 'cliente-empreendimento-video.php',
                data: formData,
                dataType: 'json',
                processData: false,
                contentType: false,
                timeout: 15000,
                success: function (response) {
                    if (response && response.status === '1') {
                        videosData.splice(index, 1);
                        renderVideos();
                        msgAlert(response.message || 'Vídeo removido.', 'success');
                    } else {
                        msgAlert(response.message || 'Erro ao remover vídeo.', 'error');
                    }
                },
                error: function () {
                    msgAlert('Erro ao conectar com o servidor.', 'error');
                }
            });
        });
    }

    // Bind events
    if (btnAddVideo) {
        btnAddVideo.addEventListener('click', addVideo);
    }

    if (inputVideoUrl) {
        inputVideoUrl.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                addVideo();
            }
        });
    }

    // Carrega vídeos existentes (modo edição)
    if (typeof EXISTING_VIDEOS !== 'undefined' && EXISTING_VIDEOS.length > 0) {
        EXISTING_VIDEOS.forEach(function (v) {
            videosData.push({ id: v.id, video: v.video });
        });
        renderVideos();
    } else {
        updateVideosCounter();
    }

})();
