/**
 * Form de Login do Header
 * 
 * Valida e envia o formulário de login via AJAX para o serviço cliente-login.php
 */

jQuery(document).ready(function($) {

    // Handler global para reaproveitar em qualquer campo de senha da aplicação.
    window.togglePasswordFieldVisibility = function(buttonElement) {
        const $btn = $(buttonElement);
        const targetSelector = $btn.data('target');
        const $field = $btn.closest('.password-field');
        const $input = targetSelector ? $(targetSelector) : $field.find('.password-field__input').first();

        if (!$input.length) {
            return;
        }

        const isPassword = $input.attr('type') === 'password';
        $input.attr('type', isPassword ? 'text' : 'password');

        const $icon = $btn.find('i');
        if (isPassword) {
            $icon.removeClass('fa-eye').addClass('fa-eye-slash');
            $btn.attr('aria-label', 'Ocultar senha').attr('title', 'Ocultar senha');
        } else {
            $icon.removeClass('fa-eye-slash').addClass('fa-eye');
            $btn.attr('aria-label', 'Mostrar senha').attr('title', 'Mostrar senha');
        }
    };

    $(document).on('click', '.js-password-toggle', function(e) {
        e.preventDefault();
        window.togglePasswordFieldVisibility(this);
    });

    function escapeHtml(str) {
        return String(str).replace(/[&<>'"]/g, function(char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[char];
        });
    }

    /**
     * Renderiza uma mensagem de falha no form
     * 
     * @param {string} message Mensagem a exibir
     */
    function showErrorMessage(message) {
        // Remove mensagem anterior se existir
        $('#form-header-login .error-message').remove();

        const safeMessage = escapeHtml(message || 'Erro ao processar a requisição.');
        
        // Cria e insere a nova mensagem de erro
        const errorHtml = `<div class="error-message waypoint animation_bottom animated radius-md mb15 fs-14 pd15 color-primary" style="background: rgba(255, 44, 80, 0.1); border-left: 3px solid var(--primary-color);">
            ${safeMessage}
        </div>`;
        
        $('#form-header-login').prepend(errorHtml);
    }

    /**
     * Remove mensagens de erro do form
     */
    function clearErrorMessage() {
        $('#form-header-login .error-message').remove();
    }

    /**
     * Trata o submit do form de login
     */
    $('#form-header-login').on('submit', function(e) {
        e.preventDefault();

        clearErrorMessage();

        const $form = $(this);
        const $submitBtn = $form.find('.js-login-submit').first();
        const originalBtnText = $submitBtn.text();

        // Pega os valores dos campos
        const email = $form.find('input[name="dp_email"]').val().trim();
        const senha = $form.find('input[name="dp_senha"]').val().trim();
        const csrfToken = $form.find('input[name="csrf_token"]').val();

        // Validação básica client-side
        if (!email || !senha) {
            showErrorMessage('Por favor, preencha todos os campos.');
            return false;
        }

        if (!isValidEmail(email)) {
            showErrorMessage('E-mail inválido.');
            return false;
        }

        if (!csrfToken) {
            showErrorMessage('Não foi possível validar a sessão. Recarregue a página e tente novamente.');
            return false;
        }

        // Desabilita o botão e mostra carregamento
        $submitBtn.prop('disabled', true).text('Entrando...');

        // Envia via AJAX
        $.ajax({
            type: 'POST',
            url: SERVICES + 'cliente-login.php',
            data: {
                dp_email: email,
                dp_senha: senha,
                csrf_token: csrfToken,
                lembrar: 1
            },
            dataType: 'json',
            timeout: 10000,
            success: function(response) {
                if (response.status === '1') {
                    // Login bem-sucedido
                    clearErrorMessage();
                    
                    // Redireciona para o dashboard
                    if (response.redirect) {
                        window.location.href = response.redirect;
                    }
                } else {
                    // Erro retornado pelo servidor
                    showErrorMessage(response.message || 'Erro ao fazer login. Tente novamente.');
                    $submitBtn.prop('disabled', false).text(originalBtnText);
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro na requisição:', error);
                
                let errorMsg = 'Erro ao conectar com o servidor. Tente novamente.';
                
                if (status === 'timeout') {
                    errorMsg = 'A requisição demorou muito. Tente novamente.';
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.responseText) {
                    try {
                        const parsed = JSON.parse(xhr.responseText);
                        if (parsed && parsed.message) {
                            errorMsg = parsed.message;
                        }
                    } catch (e) {
                        // Mantém a mensagem padrão quando a resposta não é JSON válido.
                    }
                } else if (xhr.status >= 500) {
                    errorMsg = 'Erro no servidor. Tente novamente mais tarde.';
                }
                
                showErrorMessage(errorMsg);
                $submitBtn.prop('disabled', false).text(originalBtnText);
            }
        });

        return false;
    });

    /**
     * Valida formato de e-mail
     * 
     * @param {string} email E-mail a validar
     * @returns {boolean}
     */
    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

});