/**
 * Anúncio Cadastro - Dashboard
 * Tabs, gallery, form validation & AJAX submit
 */


(function () {
    'use strict';

    // =========================================================================
    // MÁSCARAS
    // =========================================================================

    // Máscara de preço (R$ 0.000)
    var inputPreco = document.getElementById('input-preco');
    
    if (inputPreco) {
        inputPreco.addEventListener('input', function () {
            var v = this.value.replace(/\D/g, '');
            if (v === '') { this.value = ''; return; }

            v = parseInt(v, 10).toLocaleString('pt-BR');
            this.value = 'R$ ' + v;
        });
    }

    // Máscara de metragem (apenas números)
    var inputMetragem = document.getElementById('input-carac_metragem') || document.getElementById('input-metragem');
    if (inputMetragem) {
        function sanitizeMetragemValue() {
            inputMetragem.value = String(inputMetragem.value || '').replace(/\D/g, '');
        }

        inputMetragem.addEventListener('input', function () {
            sanitizeMetragemValue();
        });

        inputMetragem.addEventListener('keydown', function (e) {
            var allowedKeys = [
                'Backspace', 'Delete', 'Tab', 'Enter', 'Escape', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown',
                'Home', 'End'
            ];

            if (allowedKeys.indexOf(e.key) !== -1 || e.ctrlKey || e.metaKey) {
                return;
            }

            if (!/^[0-9]$/.test(e.key)) {
                e.preventDefault();
            }
        });

        inputMetragem.addEventListener('paste', function (e) {
            var pastedText = (e.clipboardData || window.clipboardData).getData('text');
            if (/\D/.test(pastedText)) {
                e.preventDefault();
                inputMetragem.value = String(pastedText || '').replace(/\D/g, '');
            }
        });

        sanitizeMetragemValue();
    }

    var anuncioNotificationBox = document.getElementById('anuncio-notification-box');
    var anuncioNotificationContent = anuncioNotificationBox ? anuncioNotificationBox.querySelector('.anuncio-notification-box__content') : null;
    var anuncioNotificationClose = anuncioNotificationBox ? anuncioNotificationBox.querySelector('.delete') : null;
    var anuncioNotificationTimer = null;

    function clearAnuncioNotification() {
        if (!anuncioNotificationBox) {
            return;
        }

        anuncioNotificationBox.classList.add('is-hidden');
        anuncioNotificationBox.classList.remove('is-success', 'is-warning', 'is-danger', 'is-info');
        anuncioNotificationBox.removeAttribute('data-type');

        if (anuncioNotificationContent) {
            anuncioNotificationContent.textContent = '';
        }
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
        if (!anuncioNotificationBox || !anuncioNotificationContent) {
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

        if (anuncioNotificationTimer) {
            clearTimeout(anuncioNotificationTimer);
            anuncioNotificationTimer = null;
        }

        anuncioNotificationBox.classList.remove('is-hidden', 'is-success', 'is-warning', 'is-danger', 'is-info');
        anuncioNotificationBox.classList.add(className);
        anuncioNotificationBox.setAttribute('data-type', normalizedType);
        anuncioNotificationContent.textContent = String(message || '');

        if (anuncioNotificationClose) {
            anuncioNotificationClose.onclick = function () {
                clearAnuncioNotification();
            };
        }

        scrollToNotification(anuncioNotificationBox);
    }

    if (anuncioNotificationClose) {
        anuncioNotificationClose.addEventListener('click', clearAnuncioNotification);
    }

    // Contador de caracteres do título
    var inputTitulo = document.getElementById('input-titulo');
    var titleCharCounter = document.getElementById('title-char-counter');
    var titleMinNotice = document.getElementById('title-min-notice');
    var inputPlantaTipo = document.getElementById('input-planta_tipo');
    var plantaTipoCharCounter = document.getElementById('planta_tipo-char-counter');

    function updateTitleCounter() {
        if (!inputTitulo || !titleCharCounter) {
            return;
        }

        var currentLength = (inputTitulo.value || '').length;
        var minCaracteres = typeof TITULO_MIN_CARACTERES === 'number' ? TITULO_MIN_CARACTERES : 25;
        var maxCaracteres = typeof TITULO_MAX_CARACTERES === 'number' ? TITULO_MAX_CARACTERES : 110;
        var hasMinimum = currentLength >= minCaracteres;

        titleCharCounter.textContent = currentLength + '/' + maxCaracteres;
        titleCharCounter.classList.toggle('has-text-danger', !hasMinimum);
        titleCharCounter.classList.toggle('has-text-info', hasMinimum);

        if (titleMinNotice) {
            titleMinNotice.classList.toggle('is-collapsed', hasMinimum);
        }
    }

    if (inputTitulo) {
        inputTitulo.addEventListener('input', updateTitleCounter);
        updateTitleCounter();
    }

    function updatePlantaTipoCounter() {
        if (!inputPlantaTipo || !plantaTipoCharCounter) {
            return;
        }

        var currentLength = (inputPlantaTipo.value || '').length;
        var maxCaracteres = typeof PLANTA_TIPO_MAX_CARACTERES === 'number' ? PLANTA_TIPO_MAX_CARACTERES : 35;

        plantaTipoCharCounter.textContent = currentLength + '/' + maxCaracteres;
        plantaTipoCharCounter.classList.toggle('has-text-danger', currentLength > maxCaracteres);
        plantaTipoCharCounter.classList.toggle('has-text-info', currentLength <= maxCaracteres);
    }

    if (inputPlantaTipo) {
        inputPlantaTipo.addEventListener('input', updatePlantaTipoCounter);
        updatePlantaTipoCounter();
    }

    // Regra de consistencia: quartos nao pode ser menor que suites.
    var selectQuartos = document.getElementById('select-quartos');
    var selectSuites = document.getElementById('select-suites');

    function syncQuartosFromSuites(showNotice) {
        if (!selectQuartos || !selectSuites) {
            return;
        }

        var quartos = parseInt(selectQuartos.value || '0', 10) || 0;
        var suites = parseInt(selectSuites.value || '0', 10) || 0;

        if (suites > 0 && quartos < suites) {
            selectQuartos.value = String(suites);

            if (showNotice) {
                msgAlert('Quartos foi ajustado para ' + suites + ' porque toda suíte conta como quarto.', 'info');
            }
        }
    }

    if (selectSuites) {
        selectSuites.addEventListener('change', function () {
            syncQuartosFromSuites(true);
        });
    }

    if (selectQuartos) {
        selectQuartos.addEventListener('change', function () {
            syncQuartosFromSuites(true);
        });
    }

    syncQuartosFromSuites(false);



    // =========================================================================
    // SELETOR DE IMAGEM DE CAPA (galeria do empreendimento)
    // =========================================================================
    var capaSelectorGrid   = document.getElementById('capa-selector-grid');
    var capaIdInput        = document.getElementById('input-imagem_capa_id');
    var selectedCapaId     = typeof IMAGEM_CAPA_ID !== 'undefined' ? parseInt(IMAGEM_CAPA_ID, 10) || 0 : 0;

    function updateCapaInputValue(id) {
        selectedCapaId = id || 0;
        if (capaIdInput) {
            capaIdInput.value = String(selectedCapaId);
        }
    }

    if (capaSelectorGrid) {
        capaSelectorGrid.querySelectorAll('.capa-selector-item').forEach(function (item) {
            item.addEventListener('click', function () {
                var imgId = parseInt(this.getAttribute('data-capa-img-id') || '0', 10);

                if (selectedCapaId === imgId) {
                    // Desselecionar
                    this.classList.remove('is-selected');
                    updateCapaInputValue(0);
                    return;
                }

                // Desselecionar anterior
                capaSelectorGrid.querySelectorAll('.capa-selector-item.is-selected').forEach(function (el) {
                    el.classList.remove('is-selected');
                });

                // Selecionar novo
                this.classList.add('is-selected');
                updateCapaInputValue(imgId);
            });

            item.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.click();
                }
            });
        });
    }

    // Placeholder para var coverInput (removido) evitar erros em refs externas
    var coverInput = null;


    // =========================================================================
    // GALLERY UPLOADER
    // =========================================================================
    var galleryFiles     = [];
    var galleryInput     = document.getElementById('input-imagens');
    var galleryPreview   = document.getElementById('gallery-preview');
    var galleryEmpty     = document.getElementById('gallery-empty');
    var galleryCount     = document.getElementById('gallery-count');
    var galleryMax       = document.getElementById('gallery-max');
    var galleryLimitMsg  = document.getElementById('gallery-limit-message');
    var formatoPlantaSelect = document.getElementById('select-formato-planta');
    var counterPlantas   = document.querySelector('.counter-plantas');
    var galleryCaptionModal = document.getElementById('modal-editar-legenda-anuncio');
    var galleryCaptionForm = galleryCaptionModal ? galleryCaptionModal.querySelector('.js-form-editar-legenda-anuncio') : null;
    var galleryCaptionTitle = galleryCaptionModal ? galleryCaptionModal.querySelector('[data-modal-legenda-titulo]') : null;
    var galleryCaptionImage = galleryCaptionModal ? galleryCaptionModal.querySelector('[data-modal-legenda-imagem]') : null;
    var galleryCaptionImagePlaceholder = galleryCaptionModal ? galleryCaptionModal.querySelector('[data-modal-legenda-imagem-placeholder]') : null;
    var galleryCaptionRef = galleryCaptionModal ? galleryCaptionModal.querySelector('[data-modal-legenda-ref]') : null;
    var galleryCaptionLegend = galleryCaptionModal ? galleryCaptionModal.querySelector('[data-modal-legenda-valor-atual]') : null;
    var galleryCaptionInput = galleryCaptionModal ? galleryCaptionModal.querySelector('[data-modal-legenda-input]') : null;
    var galleryCaptionIdInput = galleryCaptionForm ? galleryCaptionForm.querySelector('input[name="image_id"]') : null;
    var galleryCaptionLocalIndexInput = galleryCaptionForm ? galleryCaptionForm.querySelector('input[name="local_index"]') : null;
    var galleryCaptionTokenInput = galleryCaptionForm ? galleryCaptionForm.querySelector('input[name="csrf_token"]') : null;
    var galleryCaptionCloseButtons = galleryCaptionModal ? Array.prototype.slice.call(galleryCaptionModal.querySelectorAll('.js-close-editar-legenda-anuncio')) : [];
    var galleryCaptionSubmitButton = galleryCaptionModal ? galleryCaptionModal.querySelector('.js-salvar-legenda-anuncio') : null;

    function getGalleryMaxImages() {
        var formato = formatoPlantaSelect ? formatoPlantaSelect.value : 'simples';
        if (formato === 'simples' || formato === 'planta_tipo') return 1;
        if (formato === 'duplex') return 2;
        return 3;
    }

    function getGalleryLimitMessage(maxImages) {
        if (maxImages === 1) {
            return 'Planta tipo permite 1 imagem.';
        }

        if (maxImages === 2) {
            return 'Duplex permite até 2 imagens.';
        }

        return 'Triplex permite até 3 imagens.';
    }

    function updateGalleryLimitInfo() {
        var maxImages = getGalleryMaxImages();

        if (galleryMax) {
            galleryMax.textContent = maxImages;
        }

        if (galleryLimitMsg) {
            galleryLimitMsg.textContent = getGalleryLimitMessage(maxImages);
        }
    }

    function trimGalleryToLimit(maxImages) {
        var deferred = $.Deferred();

        if (galleryFiles.length <= maxImages) {
            deferred.resolve(false);
            return deferred.promise();
        }

        galleryFiles = galleryFiles.slice(0, maxImages);
        syncFileInput();
        renderGallery();
        deferred.resolve(true);
        return deferred.promise();
    }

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
        if (galleryCount)    galleryCount.textContent = total;
        if (counterPlantas) {
            counterPlantas.textContent = total;
            counterPlantas.classList.toggle('is-active', total > 0);
        }
        if (galleryEmpty)   galleryEmpty.style.display   = total === 0 ? 'flex' : 'none';
        if (galleryPreview) galleryPreview.style.display  = total > 0  ? 'grid' : 'none';
    }

    function renderGallery() {
        if (!galleryPreview) return;
        galleryPreview.innerHTML = '';

        galleryFiles.forEach(function (item, index) {
            var isPending = !!item.isPending;
            var card = document.createElement('div');
            card.className = 'gallery-item';
            card.setAttribute('draggable', isPending ? 'false' : 'true');
            card.setAttribute('data-index', index);
            card.setAttribute('data-image-id', item.id || '');
            card.setAttribute('data-image-titulo', item.titulo || '');
            var legenda = String(item.titulo || '').trim() || 'Sem legenda';

            card.innerHTML =
                (isPending ? '<div class="gallery-item__status tag is-warning is-light mb10">Pendente</div>' : '') +
                (item.isExisting ? '<input type="hidden" name="imagens_existentes[]" value="' + item.arquivo + '" />' : '') +
                '<div class="gallery-item__img" style="transform:rotate(' + (item.rotation || 0) + 'deg)">' +
                    '<img src="' + item.dataUrl + '" alt="Imagem ' + (index + 1) + '" />' +
                    (isPending ? '' : '<div class="gallery-item__actions">' +
                        '<button type="button" class="gallery-btn" data-action="edit-title" title="Alterar legenda"><i class="fa fa-pencil"></i></button>' +
                        '<button type="button" class="gallery-btn" data-action="rotate" title="Rotacionar"><i class="fa fa-rotate-right"></i></button>' +
                        '<button type="button" class="gallery-btn is-danger" data-action="remove" title="Excluir"><i class="fa fa-trash"></i></button>' +
                    '</div>') +
                '</div>' +
                '<div class="gallery-item__caption bg-ll-gray" title="' + legenda + '">' + legenda + '</div>';

            if (!isPending) {
                card.querySelectorAll('.gallery-btn').forEach(function (btn) {
                    btn.addEventListener('click', function (e) {
                        e.stopPropagation();
                        var action = this.getAttribute('data-action');
                        if (action === 'remove')  removeGalleryItem(index);
                        if (action === 'rotate')  rotateGalleryItem(index);
                        if (action === 'edit-title') openGalleryCaptionModal(index);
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
                    var toIndex   = index;
                    if (fromIndex !== toIndex) {
                        var moved = galleryFiles.splice(fromIndex, 1)[0];
                        galleryFiles.splice(toIndex, 0, moved);
                        syncFileInput();
                        renderGallery();
                    }
                });
            }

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
            galleryFiles.splice(index, 1);
            syncFileInput();
            renderGallery();
            return;
        }

        var imagemId = parseInt(item.id || 0, 10);
        if (!imagemId) {
            galleryFiles.splice(index, 1);
            syncFileInput();
            renderGallery();
            return;
        }

        Swal.fire({
            title: 'Remover imagem?',
            text: 'A imagem será removida ao salvar o formulário.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d9534f',
            confirmButtonText: 'Remover',
            cancelButtonText: 'Cancelar',
            cancelButtonColor: '#37ba6b',
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }

            galleryFiles.splice(index, 1);
            syncFileInput();
            renderGallery();
            msgAlert('Imagem removida. Salve para confirmar.', 'success');
        });
    }

    function rotateGalleryItem(index) {
        galleryFiles[index].rotation = ((galleryFiles[index].rotation || 0) + 90) % 360;
        renderGallery();
    }

    function setGalleryCaptionLoading(loading) {
        if (!galleryCaptionForm) {
            return;
        }

        galleryCaptionForm.querySelectorAll('input, button').forEach(function (elm) {
            if (elm === galleryCaptionTokenInput) {
                return;
            }

            elm.disabled = !!loading;
        });

        if (galleryCaptionSubmitButton) {
            galleryCaptionSubmitButton.classList.toggle('is-loading', !!loading);
        }
    }

    function closeGalleryCaptionModal() {
        if (!galleryCaptionModal) {
            return;
        }

        galleryCaptionModal.classList.remove('is-active');
        galleryCaptionModal.setAttribute('aria-hidden', 'true');

        if (galleryCaptionIdInput) {
            galleryCaptionIdInput.value = '';
        }

        if (galleryCaptionLocalIndexInput) {
            galleryCaptionLocalIndexInput.value = '';
        }

        if (galleryCaptionInput) {
            galleryCaptionInput.value = '';
        }

        setGalleryCaptionLoading(false);
    }

    function openGalleryCaptionModal(index) {
        if (!galleryCaptionModal || !galleryCaptionForm) {
            return;
        }

        var item = galleryFiles[index];
        if (!item) {
            msgAlert('Não foi possível editar a legenda desta imagem.', 'error');
            return;
        }

        if (galleryCaptionImage) {
            var hasImage = !!(item.dataUrl && String(item.dataUrl).trim());
            galleryCaptionImage.src = hasImage ? item.dataUrl : '';
            galleryCaptionImage.alt = 'Imagem da planta';
            galleryCaptionImage.hidden = !hasImage;
        }

        if (galleryCaptionImagePlaceholder) {
            galleryCaptionImagePlaceholder.hidden = !!(item.dataUrl && String(item.dataUrl).trim());
        }

        if (galleryCaptionIdInput) {
            galleryCaptionIdInput.value = item.id ? String(item.id) : '';
        }

        if (galleryCaptionLocalIndexInput) {
            galleryCaptionLocalIndexInput.value = String(index);
        }

        if (galleryCaptionTokenInput) {
            galleryCaptionTokenInput.value = CSRF_TOKEN;
        }

        if (galleryCaptionInput) {
            galleryCaptionInput.value = item.titulo || '';
        }

        galleryCaptionModal.classList.add('is-active');
        galleryCaptionModal.setAttribute('aria-hidden', 'false');

        window.setTimeout(function () {
            if (galleryCaptionInput) {
                galleryCaptionInput.focus();
            }
        }, 40);
    }

    function saveGalleryCaption(event) {
        if (event) {
            event.preventDefault();
        }

        if (!galleryCaptionForm || !galleryCaptionInput) {
            return;
        }

        if (galleryCaptionForm.dataset.loading === '1') {
            return;
        }

        var imagemId = parseInt(galleryCaptionIdInput ? galleryCaptionIdInput.value : '0', 10);
        var localIndex = parseInt(galleryCaptionLocalIndexInput ? galleryCaptionLocalIndexInput.value : '-1', 10);
        var legenda = String(galleryCaptionInput.value || '').trim();

        if (!imagemId && localIndex >= 0) {
            if (!galleryFiles[localIndex]) {
                msgAlert('Não foi possível identificar a imagem.', 'error');
                return;
            }

            galleryFiles[localIndex].titulo = legenda;
            renderGallery();
            closeGalleryCaptionModal();
            msgAlert('Legenda definida para a imagem. Salve para confirmar.', 'success');
            return;
        }

        if (!imagemId) {
            msgAlert('Não foi possível identificar a imagem.', 'error');
            return;
        }

        galleryCaptionForm.dataset.loading = '1';
        setGalleryCaptionLoading(true);

        $.ajax({
            type: 'POST',
            url: SERVICES + 'cliente-anuncio-imagem-update.php',
            dataType: 'json',
            data: {
                id_anuncio: ANUNCIO_ID,
                csrf_token: CSRF_TOKEN,
                image_id: imagemId,
                titulo: legenda
            },
            success: function (response) {
                if (response && response.status === '1') {
                    galleryFiles.forEach(function (item) {
                        if (parseInt(item.id || 0, 10) === imagemId) {
                            item.titulo = legenda;
                        }
                    });

                    renderGallery();
                    closeGalleryCaptionModal();
                    msgAlert(response.message || 'Legenda atualizada com sucesso.', 'success');
                    return;
                }

                msgAlert((response && response.message) || 'Não foi possível alterar a legenda.', 'error');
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
                galleryCaptionForm.dataset.loading = '0';
                setGalleryCaptionLoading(false);
            }
        });
    }

    function syncFileInput() {
        var dt = new DataTransfer();
        galleryFiles.forEach(function (item) {
            if (!item.isExisting) dt.items.add(item.file);
        });
        galleryInput.files = dt.files;
    }

    function getSelectedEmpreendimentoId() {
        var field = document.querySelector('input[name="id_empreendimento"]');
        return field ? (parseInt(field.value || '0', 10) || 0) : 0;
    }

    if (galleryInput) {
        galleryInput.addEventListener('change', function () {
            var files = Array.from(this.files);
            var maxImages = getGalleryMaxImages();
            var espaco = maxImages - galleryFiles.length;
            if (espaco <= 0) {
                msgAlert('O formato selecionado permite no máximo ' + maxImages + ' imagem(ns).', 'warning');
                this.value = '';
                return;
            }

            if (files.length > espaco) {
                msgAlert('Você pode adicionar apenas mais ' + espaco + ' imagem(ns) neste formato.', 'warning');
            }

            var novos = files.slice(0, espaco);
            this.value = '';

            var carregados = 0;
            novos.forEach(function (file) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    galleryFiles.push({ file: file, dataUrl: e.target.result, rotation: 0 });
                    carregados++;
                    if (carregados === novos.length) {
                        syncFileInput();
                        renderGallery();
                    }
                };
                reader.readAsDataURL(file);
            });
        });
    }

    if (formatoPlantaSelect) {
        formatoPlantaSelect.addEventListener('change', function () {
            updateGalleryLimitInfo();

            trimGalleryToLimit(getGalleryMaxImages()).done(function (trimmed) {
                if (trimmed) {
                    msgAlert('O formato selecionado permite menos imagens. Mantivemos apenas as imagens permitidas.', 'warning');
                }
            });
        });
    }

    updateGalleryLimitInfo();
    updateGalleryCounter();

    if (galleryCaptionInput) {
        galleryCaptionInput.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeGalleryCaptionModal();
            }
        });
    }

    if (galleryCaptionForm) {
        galleryCaptionForm.addEventListener('submit', saveGalleryCaption);
    }

    galleryCaptionCloseButtons.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            closeGalleryCaptionModal();
        });
    });

    if (galleryCaptionModal) {
        galleryCaptionModal.addEventListener('click', function (e) {
            if (e.target === galleryCaptionModal) {
                closeGalleryCaptionModal();
            }
        });
    }

    // Inicializa a galeria com imagens existentes (modo edição)
    if (typeof EXISTING_GALLERY_IMAGES !== 'undefined' && EXISTING_GALLERY_IMAGES.length > 0) {
        EXISTING_GALLERY_IMAGES.forEach(function (img) {
                galleryFiles.push({
                id: img.id || 0,
                dataUrl: img.dataUrl,
                arquivo: img.arquivo,
                titulo: img.legenda || img.titulo || '',
                isExisting: true,
                rotation: 0
            });
        });
        renderGallery();
    }


    // =========================================================================
    // FORM VALIDATION & SUBMISSION (AJAX)
    // =========================================================================
    var formAnuncio = document.getElementById('form-anuncio');
    var btnSubmit   = formAnuncio ? formAnuncio.querySelector('button[type="submit"]') : null;

    function clearFieldErrors() {
        document.querySelectorAll('.field-error-msg').forEach(function (el) {
            el.style.display = 'none';
        });
        document.querySelectorAll('.input-error').forEach(function (el) {
            el.classList.remove('input-error');
        });
    }

    function markFieldError(fieldId) {
        var field = document.getElementById(fieldId);
        if (!field) return null;

        field.classList.add('input-error');

        var formGroup = field.closest('.form-group') || field.closest('.column');
        if (formGroup) {
            var errMsg = formGroup.querySelector('.field-error-msg');
            if (errMsg) errMsg.style.display = 'inline';
        }
        return field;
    }

    function markEmpreendimentoError() {
        var wrapper = document.getElementById('field-empreendimento');
        if (!wrapper) return null;

        var errMsg = wrapper.querySelector('.field-error-msg');
        if (errMsg) errMsg.style.display = 'inline';

        var hiddenField = document.querySelector('input[name="id_empreendimento"]');
        if (hiddenField) hiddenField.classList.add('input-error');

        return wrapper;
    }

    function validateForm() {
        clearFieldErrors();
        var firstErrorField = null;
        var validationMessage = '';

        var rules = [
            { id: 'id_empreendimento', check: function () { return (document.querySelector('input[name="id_empreendimento"]') || {}).value !== ''; }, markFn: markEmpreendimentoError },
            { id: 'input-titulo',           check: function () { return (document.getElementById('input-titulo') || {}).value.trim() !== ''; } },
            { id: 'input-preco',            check: function () { return (document.getElementById('input-preco') || {}).value.trim() !== ''; } },
            { id: 'input-planta_tipo',      check: function () { return (document.getElementById('input-planta_tipo') || {}).value.trim() !== ''; } },
            { id: 'select-formato-planta',  check: function () { return (document.getElementById('select-formato-planta') || {}).value !== ''; } },
            { id: 'input-carac_metragem',   check: function () { return (document.getElementById('input-carac_metragem') || {}).value.trim() !== ''; } },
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

        if (galleryFiles.length > getGalleryMaxImages()) {
            hasErrors = true;
            validationMessage = 'O formato da planta selecionado permite no máximo ' + getGalleryMaxImages() + ' imagem(ns).';
            if (!firstErrorField && formatoPlantaSelect) {
                firstErrorField = formatoPlantaSelect;
            }
        }

        return { valid: !hasErrors, firstErrorField: firstErrorField, message: validationMessage };
    }

    function scrollToField(el) {
        if (!el) return;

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
        if (progressWrapper) progressWrapper.style.display = show ? 'block' : 'none';
        if (!show) setUploadProgress(0);
    }

    function redirectAfterAlert(url, delay) {
        setTimeout(function () {
            if (url) {
                window.location.replace(url);
            }
        }, typeof delay === 'number' ? delay : 250);
    }

    function buildReloadUrl(url) {
        if (!url) {
            return '';
        }

        return url;
    }

    if (formAnuncio) {
        formAnuncio.addEventListener('submit', function (e) {
            e.preventDefault();

            var result = validateForm();
            if (!result.valid) {
                scrollToField(result.firstErrorField);
                msgAlert(result.message || 'Preencha todos os campos obrigatórios.', 'warning');
                return;
            }

            setSubmitLoading(true);
            showUploadProgress(true);
            if (progressLabel) progressLabel.textContent = 'Enviando...';

            formAnuncio.querySelectorAll('input[data-imagem-legenda="1"]').forEach(function (input) {
                input.parentNode.removeChild(input);
            });

            galleryFiles.forEach(function (item) {
                if (item.isExisting) {
                    return;
                }

                var legendaInput = document.createElement('input');
                legendaInput.type = 'hidden';
                legendaInput.name = 'imagens_legendas[]';
                legendaInput.value = String(item.titulo || '').trim();
                legendaInput.setAttribute('data-imagem-legenda', '1');
                formAnuncio.appendChild(legendaInput);
            });

            var formData = new FormData(formAnuncio);

            $.ajax({
                type: 'POST',
                url: SERVICES + 'cliente-anuncio-save.php',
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
                                progressLabel.textContent = 'Processando...';
                            }
                        }
                    });
                    return xhr;
                },
                success: function (response) {
                    if (response && response.status === '1') {
                        setUploadProgress(100);
                        Swal.fire({
                            title: 'Sucesso!',
                            text: response.message || (!IS_EDITING ? 'Planta cadastrada com sucesso!' : 'Planta alterada com sucesso!'),
                            icon: 'success',
                            confirmButtonText: 'Ok'
                        }).then(function () {
                            redirectAfterAlert(buildReloadUrl(response.redirect || ''));
                        });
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

})();
