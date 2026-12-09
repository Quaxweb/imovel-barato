(function () {
    'use strict';

    var form = document.getElementById('form-corretor-construtora');
    var nomeInput = document.getElementById('corretor-construtora-nome');
    var actionInput = form ? form.querySelector('input[name="action"]') : null;
    var notificationBox = document.getElementById('corretor-construtora-notification-box');
    var notificationContent = notificationBox ? notificationBox.querySelector('.corretor-construtora-notification-box__content') : null;

    if (!form) {
        return;
    }

    function showNotification(message, type) {
        if (!notificationBox || !notificationContent) {
            return;
        }

        notificationBox.classList.remove('is-hidden', 'is-success', 'is-danger', 'is-warning', 'is-info');
        notificationBox.classList.add(type === 'success' ? 'is-success' : type === 'warning' ? 'is-warning' : 'is-danger');
        notificationContent.textContent = String(message || 'Não foi possível concluir o cadastro.');
    }

    function showError(message) {
        var texto = String(message || 'Não foi possível concluir o cadastro.').replace(/<br\s*\/?\s*>/gi, '\n');

        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                icon: 'error',
                title: 'Não foi possível salvar',
                text: texto,
            });
        } else {
            showNotification(texto, 'error');
        }
    }

    function showSuccess(message, redirect) {
        var isEditing = actionInput && actionInput.value === 'editar';
        var options = {
            icon: 'success',
            title: isEditing ? 'Construtora atualizada' : 'Construtora cadastrada',
            text: String(message || (isEditing ? 'Construtora atualizada com sucesso.' : 'Construtora cadastrada com sucesso.')),
            confirmButtonText: 'Continuar',
        };

        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire(options).then(function () {
                window.location.href = redirect || window.location.href;
            });
            return;
        }

        window.location.href = redirect || window.location.href;
    }

    function removeLogo(button) {
        if (!window.Swal || typeof window.Swal.fire !== 'function') {
            return;
        }

        window.Swal.fire({
            title: 'Excluir logo?',
            text: 'Essa ação não pode ser desfeita.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sim, excluir',
            cancelButtonText: 'Cancelar',
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }

            button.disabled = true;
            var data = new FormData(form);
            data.set('action', 'remover_logotipo');

            fetch(SERVICES + 'cliente-corretor-construtora-save.php', {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
            })
                .then(function (response) {
                    return response.json().then(function (json) {
                        return { ok: response.ok, json: json };
                    });
                })
                .then(function (result) {
                    if (!result.ok || !result.json || result.json.status !== '1') {
                        showError(result.json && result.json.message ? result.json.message : 'Não foi possível remover a logo.');
                        return;
                    }

                    window.Swal.fire({
                        icon: 'success',
                        title: 'Logo removida',
                        text: result.json.message,
                        confirmButtonText: 'Continuar',
                    }).then(function () {
                        window.location.reload();
                    });
                })
                .catch(function () {
                    showError('Não foi possível comunicar com o servidor. Tente novamente.');
                })
                .finally(function () {
                    button.disabled = false;
                });
        });
    }

    var removeLogoButton = form.querySelector('.js-remove-logo');
    if (removeLogoButton) {
        removeLogoButton.addEventListener('click', function () {
            removeLogo(removeLogoButton);
        });
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();

        var submitButton = document.getElementById('btn-salvar-corretor-construtora');
        var nome = nomeInput ? nomeInput.value.trim() : '';

        if (!nome) {
            showError('Informe o nome da construtora.');
            return;
        }

        if (submitButton) {
            submitButton.disabled = true;
            submitButton.classList.add('is-loading');
        }

        var controller = typeof AbortController === 'function' ? new AbortController() : null;
        var timeoutId = controller ? window.setTimeout(function () {
            controller.abort();
        }, 30000) : null;

        fetch(SERVICES + 'cliente-corretor-construtora-save.php', {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            signal: controller ? controller.signal : undefined,
        })
            .then(function (response) {
                return response.text().then(function (text) {
                    var json = null;

                    try {
                        json = JSON.parse(text);
                    } catch (error) {
                        console.error('Resposta inválida do endpoint de construtora:', text);
                    }

                    return { ok: response.ok, status: response.status, json: json };
                });
            })
            .then(function (result) {
                if (!result.ok || !result.json || result.json.status !== '1') {
                    showError(
                        result.json && result.json.message
                            ? result.json.message
                            : 'O servidor retornou uma resposta inválida (HTTP ' + result.status + ').'
                    );
                    return;
                }

                showSuccess(result.json.message, result.json.redirect);
            })
            .catch(function (error) {
                if (error && error.name === 'AbortError') {
                    showError('O servidor demorou mais de 30 segundos para responder. Tente novamente.');
                    return;
                }

                showError('Não foi possível comunicar com o servidor. Tente novamente.');
            })
            .finally(function () {
                if (timeoutId) {
                    window.clearTimeout(timeoutId);
                }

                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.classList.remove('is-loading');
                }
            });
    });
})();