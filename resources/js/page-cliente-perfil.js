/**
 * Page Cliente Perfil - Formulário de Atualização de Perfil
 */

(function ($) {
    'use strict';

    const messages = {
        error:      'Erro ao atualizar perfil. Tente novamente.',
        success:    'Dados atualizados com sucesso!',
        networkError: 'Erro ao conectar com o servidor. Tente novamente.',
        timeout:    'A requisição demorou muito. Tente novamente.',
        serverError: 'Erro no servidor. Tente novamente mais tarde.'
    };

    var selectEstado = document.getElementById('select-uf');
    var selectCidade = document.getElementById('select-cidade');
    var perfilNotificationBox = document.getElementById('perfil-notification-box');
    var perfilNotificationContent = perfilNotificationBox ? perfilNotificationBox.querySelector('.perfil-notification-box__content') : null;
    var perfilNotificationClose = perfilNotificationBox ? perfilNotificationBox.querySelector('.delete') : null;

    function clearPerfilNotification() {
        if (!perfilNotificationBox) {
            return;
        }

        perfilNotificationBox.classList.add('is-hidden');
        perfilNotificationBox.classList.remove('is-success', 'is-warning', 'is-danger', 'is-info');
        perfilNotificationBox.removeAttribute('data-type');

        if (perfilNotificationContent) {
            perfilNotificationContent.textContent = '';
        }
    }

    /**
     * Scroll suave até o elemento, compensando a altura do header fixo.
     * Usa setTimeout para garantir que o DOM estabilizou após remover is-hidden.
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

    function showPerfilNotification(message, type) {
        if (!perfilNotificationBox || !perfilNotificationContent) {
            if (typeof msgAlert === 'function') {
                msgAlert(message, type);
            }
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

        perfilNotificationBox.classList.remove('is-hidden', 'is-success', 'is-warning', 'is-danger', 'is-info');
        perfilNotificationBox.classList.add(className);
        perfilNotificationBox.setAttribute('data-type', normalizedType);
        perfilNotificationContent.textContent = String(message || '');
        scrollToNotification(perfilNotificationBox);
    }

    if (perfilNotificationClose) {
        perfilNotificationClose.addEventListener('click', clearPerfilNotification);
    }


    function bindTabs() {
        document.querySelectorAll('.dashboard-tab').forEach(function (tab) {
            tab.addEventListener('click', function (e) {
                e.preventDefault();

                var target = this.getAttribute('data-tab');

                document.querySelectorAll('.dashboard-tab').forEach(function (item) {
                    item.classList.remove('is-active');
                });

                document.querySelectorAll('.dashboard-tab-content').forEach(function (content) {
                    content.classList.remove('is-active');
                });

                this.classList.add('is-active');

                var el = document.getElementById(target);
                if (el) {
                    el.classList.add('is-active');
                }
            });
        });
    }

    function bindPasswordToggles() {
        document.addEventListener('click', function (e) {
            var button = e.target.closest('.js-password-toggle');

            if (!button) {
                return;
            }

            // Evita submit do form quando o botão não possui type="button".
            e.preventDefault();
            e.stopPropagation();

            var target  = button.getAttribute('data-target');
            var input   = target ? document.querySelector(target) : null;

            if (!input) {
                return;
            }

            var isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');
            button.setAttribute('aria-label', isPassword ? 'Ocultar senha' : 'Mostrar senha');
            button.setAttribute('title', isPassword ? 'Ocultar senha' : 'Mostrar senha');
        }, true);
    }

    function bindLogoPreview() {
        var inputLogo = document.getElementById('input-logotipo');
        var previewBox = document.getElementById('logo-preview');

        if (!inputLogo || !previewBox) {
            return;
        }

        inputLogo.addEventListener('change', function () {
            var file = this.files && this.files[0] ? this.files[0] : null;

            if (!file) {
                previewBox.innerHTML = '';
                return;
            }

            if (!file.type || file.type.indexOf('image/') !== 0) {
                previewBox.innerHTML = '<p class="fs-12 color-danger">Selecione uma imagem válida.</p>';
                return;
            }

            var objectUrl = window.URL.createObjectURL(file);

            previewBox.innerHTML =
                '<p class="fs-12 color-d-gray mb5">Pré-visualização</p>' +
                '<div class="box-logo has-text-centered waypoint animation_bottom">' +
                    '<img src="' + objectUrl + '" alt="Pré-visualização da logo"/>' +
                '</div>';

            var previewImage = previewBox.querySelector('img');
            if (previewImage) {
                previewImage.onload = function () {
                    window.URL.revokeObjectURL(objectUrl);
                };
            }
        });
    }

    function bindLogoDelete() {
        document.querySelectorAll('.js-remove-logo').forEach(function (button) {
            button.addEventListener('click', function () {
                button.classList.add('is-loading');

                var form = document.getElementById('form-perfil-geral');
                if (!form) {
                    button.classList.remove('is-loading');
                    return;
                }

                Swal.fire({
                    title: 'Excluir logo?',
                    text: 'Essa ação não pode ser desfeita.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sim, excluir',
                    cancelButtonText: 'Cancelar'
                }).then(function (result) {
                    if (!result.isConfirmed) {
                        button.classList.remove('is-loading');
                        return;
                    }

                    var formData = new FormData(form);
                    formData.set('action', 'remover_logotipo');

                    var csrfInput = form.querySelector('input[name="csrf_token"]');
                    if (csrfInput && csrfInput.value) {
                        formData.set('csrf_token', csrfInput.value);
                    }

                    $.ajax({
                        type: 'POST',
                        url: SERVICES + 'cliente-perfil-update.php',
                        data: formData,
                        dataType: 'json',
                        processData: false,
                        contentType: false,
                        timeout: 15000,
                        complete: function () {
                            button.classList.remove('is-loading');
                        },
                        success: function (response) {
                            if (response && response.status === '1') {
                                showPerfilNotification(response.message || 'Logo removida com sucesso!', 'success');
                                setTimeout(function () {
                                    window.location.reload();
                                }, 600);
                            } else {
                                showPerfilNotification(response.message || messages.error, 'error');
                            }
                        },
                        error: function (xhr, status, error) {
                            console.error('Erro na requisição:', error);

                            var errorMessage = messages.error;

                            if (status === 'timeout') {
                                errorMessage = messages.timeout;
                            } else if (xhr.status >= 500) {
                                errorMessage = messages.serverError;
                            } else if (xhr.status >= 400 && xhr.responseJSON) {
                                errorMessage = xhr.responseJSON.message || errorMessage;
                            } else if (status === 'error') {
                                errorMessage = messages.networkError;
                            }

                            showPerfilNotification(errorMessage, 'error');
                        }
                    });
                });
            });
        });
    }

    function bindCidadeSelect() {

        if (!selectEstado || !selectCidade) {
            return;
        }

        selectEstado.addEventListener('change', function () {
            var uf = (this.value || '').trim();

            if (!uf) {
                selectCidade.innerHTML = '<option value="">Selecione o estado primeiro</option>';
                return;
            }

            selectCidade.innerHTML = '<option value="">Carregando...</option>';

            var formData = new FormData();
            formData.append('estado', uf);

            fetch(SERVICES + 'get-cidades.php', {
                method: 'POST',
                body: formData
            })
                .then(function (response) {
                    return response.text();
                })
                .then(function (html) {
                    selectCidade.innerHTML = html || '<option value="">Selecione a cidade</option>';
                })
                .catch(function () {
                    selectCidade.innerHTML = '<option value="">Erro ao carregar cidades</option>';
                });
        });
    }

    function validatePasswordFields($form) {
        var $senhaAtual = $form.find('#input-senha-atual');
        var $novaSenha  = $form.find('#input-nova-senha');
        var $confirmarSenha = $form.find('#input-confirmar-senha');

        var senhaAtualPreenchida     = $senhaAtual.val().trim().length > 0;
        var novaSenhaPreenchida      = $novaSenha.val().trim().length > 0;
        var confirmarSenhaPreenchida = $confirmarSenha.val().trim().length > 0;

        if (!senhaAtualPreenchida && !novaSenhaPreenchida && !confirmarSenhaPreenchida) {
            return true;
        }

        if (!senhaAtualPreenchida) {
            showPerfilNotification('Senha atual é obrigatória para alterar a senha.', 'warning');
            return false;
        }

        if (!novaSenhaPreenchida) {
            showPerfilNotification('Nova senha é obrigatória.', 'warning');
            return false;
        }

        if (!confirmarSenhaPreenchida) {
            showPerfilNotification('Confirmação de senha é obrigatória.', 'warning');
            return false;
        }

        if ($novaSenha.val().trim().length < 8) {
            showPerfilNotification('Nova senha deve ter mínimo 8 caracteres.', 'warning');
            return false;
        }

        if ($novaSenha.val() !== $confirmarSenha.val()) {
            showPerfilNotification('As novas senhas não conferem.', 'warning');
            return false;
        }

        return true;
    }

    function bindForms() {
        $('.dashboard-form').each(function () {
            var $form = $(this);

            if ($form.data('perfil-bound')) {
                return;
            }

            $form.data('perfil-bound', true);

            $form.on('submit', function (e) {
                e.preventDefault();

                var formType = ($form.find('input[name="form_tipo"]').val() || 'geral').trim();

                if (formType === 'senha' && !validatePasswordFields($form)) {
                    return false;
                }

                var formData        = new FormData(this);
                var $btnSubmit      = $form.find('button[type="submit"]');
                var originalText    = $btnSubmit.html();

                $btnSubmit.prop('disabled', true);
                $btnSubmit.html('<i class="fa fa-spinner fa-spin"></i> Salvando...');

                $.ajax({
                    type: 'POST',
                    url: SERVICES + 'cliente-perfil-update.php',
                    data: formData,
                    dataType: 'json',
                    processData: false,
                    contentType: false,
                    timeout: 15000,
                    success: function (response) {
                        if (response && response.status === '1') {
                            showPerfilNotification(response.message || messages.success, 'success');

                            if (formType === 'senha') {
                                $form.find('input[type="password"]').val('');
                            } else if (hasLogoUpload($form)) {
                                setTimeout(function () {
                                    window.location.reload();
                                }, 700);
                            } else {
                                $form.find('input[type="file"]').val('');
                            }
                        } else {
                            showPerfilNotification(response.message || messages.error, 'error');
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error('Erro na requisição:', error);

                        var errorMessage = messages.error;

                        if (status === 'timeout') {
                            errorMessage = messages.timeout;
                        } else if (xhr.status >= 500) {
                            errorMessage = messages.serverError;
                        } else if (xhr.status >= 400 && xhr.responseJSON) {
                            errorMessage = xhr.responseJSON.message || errorMessage;
                        } else if (status === 'error') {
                            errorMessage = messages.networkError;
                        }

                        showPerfilNotification(errorMessage, 'error');
                    },
                    complete: function () {
                        $btnSubmit.prop('disabled', false).html(originalText);
                    }
                });

                return false;
            });
        });
    }

    bindTabs();
    bindPasswordToggles();
    bindLogoPreview();
    bindLogoDelete();
    bindCidadeSelect();
    bindForms();

    function hasLogoUpload($form) {
        var input = $form && $form.length ? $form.find('#input-logotipo').get(0) : null;
        return !!(input && input.files && input.files.length > 0 && input.files[0].size > 0);
    }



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

                if (data.bairro && inputBairro)         inputBairro.value = data.bairro;
                if (data.logradouro && inputEndereco)   inputEndereco.value = data.logradouro;

                // Preencher cidade após as options serem carregadas
                if (data.localidade && selectCidade) {
                    // Aguarda o carregamento das cidades (via fetch no change do estado)
                    var tentativas = 0;
                    var intervalo = setInterval(function () {
                        tentativas++;
                        var selecionou = selecionarCidadePorNome(data.localidade);
                        if (selecionou || tentativas > 20) {
                            clearInterval(intervalo);
                        }
                    }, 200);
                }
            })
            .catch(function () {
                setCepLoading(false);
                msgAlert('Erro ao consultar CEP. Verifique sua conexão.', 'error');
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

})(jQuery);