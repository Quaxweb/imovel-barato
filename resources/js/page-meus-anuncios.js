/* eslint-disable no-undef */
(function () {
    'use strict';

    var page = document.querySelector('.page-dashboard[data-csrf-token]');
    if (!page) {
        return;
    }

    var csrfToken = (page.getAttribute('data-csrf-token') || '').trim();
    var filtersForm = document.getElementById('form-anuncios-filtros');
    var searchInput = document.getElementById('anuncios-search');
    var sortSelect = document.getElementById('anuncios-sort');
    var listContainer = document.getElementById('anuncios-list-container');
    var totalCount = document.getElementById('anuncios-total-count');
    var quickLinks = Array.prototype.slice.call(document.querySelectorAll('.js-anuncios-quick-link'));
    var activeRequest = null;
    var priceModal = document.getElementById('modal-editar-preco-anuncio');
    var priceModalForm = priceModal ? priceModal.querySelector('.js-form-editar-preco-anuncio') : null;
    var priceModalTitle = priceModal ? priceModal.querySelector('[data-modal-anuncio-titulo]') : null;
    var priceModalImage = priceModal ? priceModal.querySelector('[data-modal-anuncio-imagem]') : null;
    var priceModalImagePlaceholder = priceModal ? priceModal.querySelector('[data-modal-anuncio-imagem-placeholder]') : null;
    var priceModalRef = priceModal ? priceModal.querySelector('[data-modal-anuncio-ref]') : null;
    var priceModalPlanta = priceModal ? priceModal.querySelector('[data-modal-anuncio-planta]') : null;
    var priceModalPrecoAtual = priceModal ? priceModal.querySelector('[data-modal-anuncio-preco-atual]') : null;
    var priceModalInput = priceModal ? priceModal.querySelector('[data-modal-anuncio-preco]') : null;
    var priceModalSubmit = priceModal ? priceModal.querySelector('.js-salvar-preco-anuncio') : null;
    var priceModalIdInput = priceModalForm ? priceModalForm.querySelector('input[name="id_anuncio"]') : null;
    var priceModalTokenInput = priceModalForm ? priceModalForm.querySelector('input[name="csrf_token"]') : null;
    var priceModalReajusteSelect = priceModal ? priceModal.querySelector('select[name="reajuste_mensal"]') : null;
    var priceModalCloseButtons = priceModal ? Array.prototype.slice.call(priceModal.querySelectorAll('.js-close-editar-preco-anuncio')) : [];

    function getAjaxErrorMessage(xhr) {
        var msg = 'Erro ao conectar com o servidor.';

        try {
            var resp = JSON.parse(xhr.responseText);
            if (resp && resp.message) {
                msg = resp.message;
            }
        } catch (ex) {}

        return msg;
    }

    function setButtonLoading(btn, loading) {
        if (!btn) {
            return;
        }

        btn.dataset.loading = loading ? '1' : '0';

        if (loading) {
            btn.classList.add('is-loading');
            btn.setAttribute('disabled', 'disabled');
        } else {
            btn.classList.remove('is-loading');
            btn.removeAttribute('disabled');
        }
    }

    function setListLoading(loading) {
        if (!listContainer) {
            return;
        }

        listContainer.style.opacity = loading ? '0.45' : '1';
        listContainer.setAttribute('aria-busy', loading ? 'true' : 'false');

        if (searchInput) {
            searchInput.disabled = loading;
        }

        if (sortSelect) {
            sortSelect.disabled = loading;
        }

        quickLinks.forEach(function (btn) {
            btn.disabled = loading;
        });
    }

    function getActiveQuickFilter() {
        var activeBtn = document.querySelector('.js-anuncios-quick-link.is-active');
        return activeBtn ? (activeBtn.getAttribute('data-quick-filter') || '').trim() : '';
    }

    function setActiveQuickFilter(activeBtn) {
        quickLinks.forEach(function (btn) {
            var isActive = !!activeBtn && btn === activeBtn;
            btn.classList.toggle('is-active', isActive);
            btn.classList.toggle('is-primary', isActive);
            btn.classList.toggle('is-outlined', !isActive);
        });
    }

    function getStatusMeta(statusValue) {
        if (statusValue === 1) {
            return {
                label: 'Ativo',
                className: 'is-ativo',
                icon: 'check-circle',
                buttonLabel: 'Desativar',
                buttonIcon: 'pause',
                buttonAction: 'desativar'
            };
        }

        if (statusValue === 2) {
            return {
                label: 'Pendente',
                className: 'is-pendente',
                icon: 'clock-o',
                buttonLabel: 'Ativar',
                buttonIcon: 'play',
                buttonAction: 'ativar'
            };
        }

        return {
            label: 'Desativado',
            className: 'is-inativo',
            icon: 'times-circle',
            buttonLabel: 'Ativar',
            buttonIcon: 'play',
            buttonAction: 'ativar'
        };
    }

    function formatCurrencyDisplay(value) {
        var digits = String(value || '').replace(/\D/g, '');

        if (!digits) {
            return '';
        }

        var numberValue = parseInt(digits, 10);

        if (!isFinite(numberValue)) {
            return '';
        }

        return 'R$ ' + numberValue.toLocaleString('pt-BR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });
    }

    function normalizeCurrencyValue(value) {
        var digits = String(value || '').replace(/\D/g, '');

        if (!digits) {
            return '';
        }

        var normalized = parseInt(digits, 10);

        if (!isFinite(normalized) || normalized <= 0) {
            return '';
        }

        return String(normalized);
    }

    function setPriceModalImage(url, title) {
        if (!priceModalImage || !priceModalImagePlaceholder) {
            return;
        }

        var hasImage = !!(url && String(url).trim());

        if (hasImage) {
            priceModalImage.src = url;
            priceModalImage.alt = title ? 'Imagem de ' + title : 'Imagem da planta';
            priceModalImage.hidden = false;
            priceModalImagePlaceholder.hidden = true;
        } else {
            priceModalImage.removeAttribute('src');
            priceModalImage.alt = '';
            priceModalImage.hidden = true;
            priceModalImagePlaceholder.hidden = false;
        }
    }

    function setPriceModalLoading(loading) {
        if (!priceModalForm) {
            return;
        }

        priceModalForm.querySelectorAll('input, button').forEach(function (elm) {
            if (elm === priceModalTokenInput) {
                return;
            }

            elm.disabled = !!loading;
        });

        if (priceModalSubmit) {
            priceModalSubmit.classList.toggle('is-loading', !!loading);
        }
    }

    function closePriceModal() {
        if (!priceModal) {
            return;
        }

        priceModal.classList.remove('is-active');
        priceModal.setAttribute('aria-hidden', 'true');

        if (priceModalIdInput) {
            priceModalIdInput.value = '';
        }

        if (priceModalInput) {
            priceModalInput.value = '';
        }

        if (priceModalReajusteSelect) {
            priceModalReajusteSelect.value = '';
        }

        setPriceModalLoading(false);
        setPriceModalImage('', '');
    }

    function openPriceModal(btn) {
        if (!priceModal || !priceModalForm || !btn) {
            return;
        }

        var card = btn.closest('.anuncio-card');
        if (!card) {
            return;
        }

        var titulo = (card.getAttribute('data-anuncio-titulo') || btn.getAttribute('data-anuncio-titulo') || '').trim();
        var ref = (card.getAttribute('data-anuncio-ref') || btn.getAttribute('data-anuncio-id') || '').trim();
        var planta = (card.getAttribute('data-anuncio-planta') || '').trim();
        var precoAtual = (card.getAttribute('data-anuncio-preco-display') || 'Definir preço').trim();
        var precoRaw = (card.getAttribute('data-anuncio-preco-raw') || '').trim();
        var thumbUrl = (card.getAttribute('data-anuncio-thumb-url') || '').trim();
        var reajusteMensal = (card.getAttribute('data-anuncio-reajuste-mensal') || '').trim();
        var idAnuncio = (card.getAttribute('data-anuncio-id') || btn.getAttribute('data-anuncio-id') || '').trim();
        var token = (btn.getAttribute('data-csrf-token') || csrfToken || '').trim();

        if (!idAnuncio || !token) {
            msgAlert('Não foi possível abrir a edição de preço.', 'error');
            return;
        }

        if (priceModalTitle) {
            priceModalTitle.textContent = titulo || 'Editar preço';
        }

        if (priceModalRef) {
            priceModalRef.textContent = ref || '-';
        }

        if (priceModalPlanta) {
            priceModalPlanta.textContent = planta || '-';
        }

        if (priceModalPrecoAtual) {
            priceModalPrecoAtual.textContent = precoAtual || '-';
        }

        if (priceModalIdInput) {
            priceModalIdInput.value = idAnuncio;
        }

        if (priceModalTokenInput) {
            priceModalTokenInput.value = token;
        }

        if (priceModalInput) {
            priceModalInput.value = formatCurrencyDisplay(precoAtual || precoRaw || '');
        }

        if (priceModalReajusteSelect) {
            priceModalReajusteSelect.value = reajusteMensal || '';
        }

        setPriceModalImage(thumbUrl, titulo);

        priceModal.classList.add('is-active');
        priceModal.setAttribute('aria-hidden', 'false');
    }

    function submitPriceModal(event) {
        if (event) {
            event.preventDefault();
        }

        if (!priceModalForm || !priceModalInput) {
            return;
        }

        if (priceModalForm.dataset.loading === '1') {
            return;
        }

        var idAnuncio = (priceModalIdInput ? priceModalIdInput.value : '').trim();
        var token = (priceModalTokenInput ? priceModalTokenInput.value : csrfToken || '').trim();
        var precoNormalizado = normalizeCurrencyValue(priceModalInput.value);
        var reajusteMensal = priceModalReajusteSelect ? priceModalReajusteSelect.value : '';

        if (!idAnuncio || !token) {
            msgAlert('Não foi possível salvar o preço.', 'error');
            return;
        }

        if (!precoNormalizado) {
            msgAlert('Informe um preço válido.', 'warning');
            return;
        }

        priceModalForm.dataset.loading = '1';
        setPriceModalLoading(true);

        $.ajax({
            type: 'POST',
            url: SERVICES + 'cliente-anuncio-preco.php',
            dataType: 'json',
            data: {
                id_anuncio: idAnuncio,
                csrf_token: token,
                preco: precoNormalizado,
                reajuste_mensal: reajusteMensal,
            },
            success: function (response) {
                if (response && response.status === '1') {
                    closePriceModal();

                    Swal.fire({
                        title: 'Preço atualizado!',
                        text: response.message || 'O valor da planta foi alterado com sucesso.',
                        icon: 'success',
                        confirmButtonText: 'Ok'
                    }).then(function () {
                        loadAnuncios();
                    });
                    return;
                }

                msgAlert((response && response.message) || 'Não foi possível atualizar o preço.', 'error');
            },
            error: function (xhr) {
                msgAlert(getAjaxErrorMessage(xhr), 'error');
            },
            complete: function () {
                priceModalForm.dataset.loading = '0';
                setPriceModalLoading(false);
            }
        });
    }

    function updateStatusCardUI(btn, statusValue) {
        var card = btn.closest('.anuncio-card');
        if (!card) {
            return;
        }

        var meta = getStatusMeta(statusValue);
        var badge = card.querySelector('.js-anuncio-status-badge');

        btn.setAttribute('data-anuncio-status', String(statusValue));
        btn.setAttribute('data-anuncio-acao', meta.buttonAction);
        btn.setAttribute('data-text', meta.buttonLabel);
        btn.setAttribute('title', meta.buttonLabel);

        var btnLabel = btn.querySelector('span');
        if (btnLabel) {
            btnLabel.innerHTML = '<i class="fa fa-' + meta.buttonIcon + ' is-left"></i> ' + meta.buttonLabel;
        }

        if (badge) {
            badge.classList.remove('is-ativo', 'is-pendente', 'is-inativo');
            badge.classList.add(meta.className);
            badge.setAttribute('data-anuncio-status', String(statusValue));
            badge.setAttribute('title', meta.label);
            badge.setAttribute('aria-label', meta.label);

            var badgeIcon = badge.querySelector('i');
            if (badgeIcon) {
                badgeIcon.className = 'fa fa-' + meta.icon;
            }

            var badgeLabel = badge.querySelector('small');
            if (badgeLabel) {
                badgeLabel.textContent = meta.label;
            }
        }
    }

    function updateCardDetailsUI(card, isCollapsed) {
        if (!card) {
            return;
        }

        var hiddenSections = card.querySelectorAll('.anuncio-card__stats, .anuncio-card__image-meta, .anuncio-card__quality');
        var toggleBtn = card.querySelector('.js-toggle-anuncio-card-details');

        card.classList.toggle('is-collapsed', isCollapsed);
        card.setAttribute('data-card-collapsed', isCollapsed ? '1' : '0');

        hiddenSections.forEach(function (section) {
            section.hidden = isCollapsed;
            section.setAttribute('aria-hidden', isCollapsed ? 'true' : 'false');
        });

        if (toggleBtn) {
            toggleBtn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');

            var label = toggleBtn.querySelector('span');
            if (label) {
                label.innerHTML = isCollapsed
                    ? '<i class="fa fa-angle-down is-left"></i> Mostrar mais'
                    : '<i class="fa fa-angle-up is-left"></i> Mostrar menos';
            }
        }
    }

    function toggleCardDetails(btn) {
        var card = btn.closest('.anuncio-card');
        if (!card) {
            return;
        }

        var isCollapsed = card.classList.contains('is-collapsed') || card.getAttribute('data-card-collapsed') === '1';
        updateCardDetailsUI(card, !isCollapsed);
    }

    function bindPriceInputMask(input) {
        if (!input) {
            return;
        }

        input.addEventListener('input', function () {
            this.value = formatCurrencyDisplay(this.value);
        });

        input.addEventListener('blur', function () {
            this.value = formatCurrencyDisplay(this.value);
        });
    }

    function updateSummary(summary) {
        if (!summary) {
            return;
        }

        document.querySelectorAll('[data-summary-key]').forEach(function (elm) {
            var key = elm.getAttribute('data-summary-key') || '';
            if (Object.prototype.hasOwnProperty.call(summary, key)) {
                elm.textContent = parseInt(summary[key], 10) || 0;
            }
        });
    }

    function collectFilters() {
        return {
            search: searchInput ? searchInput.value.trim() : '',
            sort: sortSelect ? (sortSelect.value || 'default') : 'default',
            quick_filter: getActiveQuickFilter()
        };
    }

    function loadAnuncios() {
        if (!listContainer) {
            return;
        }

        if (activeRequest && activeRequest.readyState !== 4) {
            activeRequest.abort();
        }

        var filters = collectFilters();

        setListLoading(true);

        activeRequest = $.ajax({
            type: 'POST',
            url: SERVICES + 'cliente-meus-anuncios-list.php',
            dataType: 'json',
            data: {
                csrf_token: csrfToken,
                search: filters.search,
                sort: filters.sort,
                quick_filter: filters.quick_filter,
            },
            success: function (response) {
                if (response && response.status === '1') {
                    listContainer.innerHTML = response.html || '';

                    if (totalCount) {
                        totalCount.textContent = parseInt(response.total_filtrados, 10) || 0;
                    }

                    updateSummary(response.summary || {});
                    bindListActionHandlers(listContainer);
                    return;
                }

                msgAlert((response && response.message) || 'Não foi possível atualizar a listagem.', 'error');
            },
            error: function (xhr, statusText) {
                if (statusText === 'abort') {
                    return;
                }

                msgAlert(getAjaxErrorMessage(xhr), 'error');
            },
            complete: function () {
                setListLoading(false);
            }
        });
    }

    function deleteAnuncio(btn) {
        var idAnuncio = parseInt(btn.getAttribute('data-anuncio-id'), 10);
        var titulo = (btn.getAttribute('data-anuncio-titulo') || 'esta planta').trim();
        var token = (btn.getAttribute('data-csrf-token') || csrfToken || '').trim();

        if (!idAnuncio || !token) {
            msgAlert('Não foi possível excluir a planta.', 'error');
            return;
        }

        Swal.fire({
            title: 'Excluir planta?',
            html: 'Deseja excluir <strong>' + titulo + '</strong>?<br>Essa ação não pode ser desfeita.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sim, excluir',
            cancelButtonText: 'Cancelar',
            reverseButtons: true,
            scrollbarPadding: false,
        }).then(function (result) {
            if (!result || !result.isConfirmed) {
                return;
            }

            setButtonLoading(btn, true);

            $.ajax({
                type: 'POST',
                url: SERVICES + 'cliente-anuncio-delete.php',
                dataType: 'json',
                data: {
                    id_anuncio: idAnuncio,
                    csrf_token: token,
                },
                success: function (response) {
                    if (response && response.status === '1') {
                        Swal.fire({
                            title: 'Excluído!',
                            text: response.message || 'Planta excluída com sucesso.',
                            icon: 'success',
                            confirmButtonText: 'Ok'
                        }).then(function () {
                            loadAnuncios();
                        });
                        return;
                    }

                    msgAlert((response && response.message) || 'Erro ao excluir a planta.', 'error');
                },
                error: function (xhr) {
                    msgAlert(getAjaxErrorMessage(xhr), 'error');
                },
                complete: function () {
                    setButtonLoading(btn, false);
                }
            });
        });
    }

    function destacarAnuncio(btn) {
        var idAnuncio = parseInt(btn.getAttribute('data-anuncio-id'), 10);
        var titulo = (btn.getAttribute('data-anuncio-titulo') || 'esta planta').trim();
        var token = (btn.getAttribute('data-csrf-token') || csrfToken || '').trim();
        var jaDestacado = (btn.getAttribute('data-anuncio-destaque') || '0') === '1';

        if (!idAnuncio || !token) {
            msgAlert('Não foi possível destacar a planta.', 'error');
            return;
        }

        Swal.fire({
            title: jaDestacado ? 'Remover destaque?' : 'Destacar planta?',
            html: jaDestacado
                ? 'Deseja remover o destaque de <strong>' + titulo + '</strong>?'
                : 'Deseja marcar <strong>' + titulo + '</strong> como planta em destaque?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: jaDestacado ? 'Sim, remover destaque' : 'Sim, destacar',
            cancelButtonText: 'Cancelar',
            reverseButtons: true,
            scrollbarPadding: false,
        }).then(function (result) {
            if (!result || !result.isConfirmed) {
                return;
            }

            setButtonLoading(btn, true);

            $.ajax({
                type: 'POST',
                url: SERVICES + 'cliente-anuncio-destaque.php',
                dataType: 'json',
                data: {
                    id_anuncio: idAnuncio,
                    csrf_token: token,
                },
                success: function (response) {
                    if (response && response.status === '1') {
                        Swal.fire({
                            title: jaDestacado ? 'Destaque removido!' : 'Planta destacada!',
                            text: response.message || (jaDestacado ? 'Destaque removido com sucesso.' : 'Planta destacada com sucesso.'),
                            icon: 'success',
                            confirmButtonText: 'Ok'
                        }).then(function () {
                            loadAnuncios();
                        });
                        return;
                    }

                    msgAlert((response && response.message) || 'Não foi possível destacar a planta.', 'error');
                },
                error: function (xhr) {
                    msgAlert(getAjaxErrorMessage(xhr), 'error');
                },
                complete: function () {
                    setButtonLoading(btn, false);
                }
            });
        });
    }

    function toggleAnuncioStatus(btn) {
        var idAnuncio = parseInt(btn.getAttribute('data-anuncio-id'), 10);
        var titulo = (btn.getAttribute('data-anuncio-titulo') || 'este anúncio').trim();
        var token = (btn.getAttribute('data-csrf-token') || csrfToken || '').trim();
        var statusAtual = parseInt(btn.getAttribute('data-anuncio-status') || '0', 10);
        var acao = (btn.getAttribute('data-anuncio-acao') || '').trim();
        var vaiDesativar = statusAtual === 1 || acao === 'desativar';

        if (!idAnuncio || !token) {
            msgAlert('Não foi possível alterar o status da planta.', 'error');
            return;
        }

        Swal.fire({
            title: vaiDesativar ? 'Desativar planta?' : 'Ativar planta?',
            html: vaiDesativar
                ? 'Deseja desativar <strong>' + titulo + '</strong>?' 
                : 'Deseja ativar <strong>' + titulo + '</strong>?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: vaiDesativar ? 'Sim, desativar' : 'Sim, ativar',
            cancelButtonText: 'Cancelar',
            reverseButtons: true,
            scrollbarPadding: false,
        }).then(function (result) {
            if (!result || !result.isConfirmed) {
                return;
            }

            setButtonLoading(btn, true);

            $.ajax({
                type: 'POST',
                url: SERVICES + 'cliente-anuncio-status.php',
                dataType: 'json',
                data: {
                    id_anuncio: idAnuncio,
                    csrf_token: token,
                },
                success: function (response) {
                    if (response && response.status === '1') {
                        updateStatusCardUI(btn, parseInt(response.status_atual, 10) || (vaiDesativar ? 0 : 1));

                        Swal.fire({
                            title: vaiDesativar ? 'Planta desativada!' : 'Planta ativada!',
                            text: response.message || (vaiDesativar ? 'Planta desativada com sucesso.' : 'Planta ativada com sucesso.'),
                            icon: 'success',
                            confirmButtonText: 'Ok'
                        });
                        return;
                    }

                    msgAlert((response && response.message) || 'Não foi possível alterar o status da planta.', 'error');
                },
                error: function (xhr) {
                    msgAlert(getAjaxErrorMessage(xhr), 'error');
                },
                complete: function () {
                    setButtonLoading(btn, false);
                }
            });
        });
    }

    function bindListActionHandlers(scope) {
        if (!scope) {
            return;
        }

        scope.querySelectorAll('.js-delete-anuncio').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();

                if (btn.dataset.loading === '1') {
                    return;
                }

                deleteAnuncio(btn);
            });
        });

        scope.querySelectorAll('.js-destacar-anuncio').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();

                if (btn.dataset.loading === '1') {
                    return;
                }

                destacarAnuncio(btn);
            });
        });

        scope.querySelectorAll('.js-toggle-anuncio-status').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();

                if (btn.dataset.loading === '1') {
                    return;
                }

                toggleAnuncioStatus(btn);
            });
        });

        scope.querySelectorAll('.js-toggle-anuncio-card-details').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();

                if (btn.dataset.loading === '1') {
                    return;
                }

                toggleCardDetails(btn);
            });
        });

        scope.querySelectorAll('.js-edit-anuncio-preco').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();

                if (btn.dataset.loading === '1') {
                    return;
                }

                openPriceModal(btn);
            });
        });

        scope.querySelectorAll('.js-toggle-more-actions').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                toggleMoreActions(btn);
            });
        });

        scope.querySelectorAll('.js-quality-tooltip').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var wrapper = btn.closest('.quality-tooltip-wrapper');
                if (wrapper) {
                    wrapper.classList.toggle('is-open');
                    btn.setAttribute('aria-expanded', wrapper.classList.contains('is-open') ? 'true' : 'false');
                }
            });
        });
    }

    function toggleMoreActions(btn) {
        var dropdown = btn.parentElement.querySelector('.anuncio-card__actions-dropdown');
        if (!dropdown) {
            return;
        }

        var isOpen = dropdown.classList.contains('is-open');

        // Fecha todos os outros dropdowns primeiro
        document.querySelectorAll('.anuncio-card__actions-dropdown.is-open').forEach(function (el) {
            if (el !== dropdown) {
                el.classList.remove('is-open');
                var otherBtn = el.parentElement.querySelector('.js-toggle-more-actions');
                if (otherBtn) {
                    otherBtn.setAttribute('aria-expanded', 'false');
                }
            }
        });

        dropdown.classList.toggle('is-open', !isOpen);
        btn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
    }

    // Fecha dropdowns e tooltips ao clicar fora
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.anuncio-card__actions-group')) {
            document.querySelectorAll('.anuncio-card__actions-dropdown.is-open').forEach(function (el) {
                el.classList.remove('is-open');
                var btn = el.parentElement.querySelector('.js-toggle-more-actions');
                if (btn) {
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
        }

        if (!e.target.closest('.quality-tooltip-wrapper')) {
            document.querySelectorAll('.quality-tooltip-wrapper.is-open').forEach(function (el) {
                el.classList.remove('is-open');
                var btn = el.querySelector('.js-quality-tooltip');
                if (btn) {
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
        }
    });

    if (priceModalInput) {
        bindPriceInputMask(priceModalInput);
    }

    if (priceModalForm) {
        priceModalForm.addEventListener('submit', submitPriceModal);
    }

    priceModalCloseButtons.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            closePriceModal();
        });
    });

    if (priceModal) {
        priceModal.addEventListener('click', function (e) {
            if (e.target === priceModal) {
                closePriceModal();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && priceModal && priceModal.classList.contains('is-active')) {
            closePriceModal();
        }
    });

    if (filtersForm) {
        filtersForm.addEventListener('submit', function (e) {
            e.preventDefault();
            loadAnuncios();
        });
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            loadAnuncios();
        });
    }

    quickLinks.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();

            if (btn.disabled) {
                return;
            }

            setActiveQuickFilter(btn);
            loadAnuncios();
        });
    });

    bindListActionHandlers(document);
})();
