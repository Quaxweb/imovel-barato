(function () {
    'use strict';

    var form = document.querySelector('[data-corretor-form]');
    var wrapper = document.querySelector('[data-corretor-form-wrap]');
    var openButton = document.querySelector('[data-corretor-open]');
    var closeButton = document.querySelector('[data-corretor-close]');

    if (!form || !wrapper) {
        return;
    }

    function normalizeMessage(message) {
        return String(message || 'Não foi possível concluir a operação.').replace(/<br\s*\/?\s*>/gi, '\n');
    }

    function showError(message) {
        var text = normalizeMessage(message);
        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                icon: 'error',
                title: 'Não foi possível cadastrar',
                text: text,
            });
            return;
        }

        window.alert(text);
    }

    function showSuccess(message, redirect) {
        var options = {
            icon: 'success',
            title: 'Construtora cadastrada',
            text: normalizeMessage(message),
        };

        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire(options).then(function () {
                window.location.href = redirect || window.location.href;
            });
            return;
        }

        window.location.href = redirect || window.location.href;
    }

    if (openButton) {
        openButton.addEventListener('click', function () {
            wrapper.classList.remove('is-hidden');
            var firstInput = form.querySelector('input[name="nome_fantasia"]');
            if (firstInput) {
                firstInput.focus();
            }
        });
    }

    if (closeButton) {
        closeButton.addEventListener('click', function () {
            wrapper.classList.add('is-hidden');
            form.reset();
        });
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();

        var submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
        }

        fetch(SERVICES + 'cliente-construtora-save.php', {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
        })
            .then(function (response) {
                return response.json().then(function (json) {
                    return {
                        ok: response.ok,
                        json: json,
                    };
                });
            })
            .then(function (result) {
                if (!result.ok || !result.json || result.json.status !== '1') {
                    showError(result.json && result.json.message);
                    return;
                }

                showSuccess(result.json.message, result.json.redirect);
            })
            .catch(function () {
                showError('Não foi possível comunicar com o servidor. Tente novamente.');
            })
            .finally(function () {
                if (submitButton) {
                    submitButton.disabled = false;
                }
            });
    });
})();