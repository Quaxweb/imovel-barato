(function($){
	$(document).ready(function() {
		function getSubmitButton($form) {
			var $button = $form.find('button[type="submit"], button.btn, .btn-send, a.btn').first();
			return $button.length ? $button : $form.find('button, a').first();
		}

		function setButtonLoading($button, loading) {
			if (!$button || !$button.length) {
				return '';
			}

			if (loading) {
				return $button.prop('disabled', true).addClass('is-loading').html();
			}

			return $button.prop('disabled', false).removeClass('is-loading').html();
		}

		function updateCsrfToken($form, response) {
			if (!response || !response.csrf_token) {
				return;
			}

			var $csrfToken = $form.find('input[name="csrf_token"]');
			$csrfToken.val(response.csrf_token);
			$csrfToken.each(function () {
				this.defaultValue = response.csrf_token;
			});
		}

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


		var resetMessageHideTimer = null;

		function prepareResetMessageBox($messageBox) {
			if (!$messageBox.length) {
				return;
			}

			$messageBox.css({
				overflow: 'hidden',
				transition: 'opacity 180ms ease, transform 180ms ease, max-height 180ms ease, margin-top 180ms ease, padding 180ms ease',
				opacity: '0',
				transform: 'translateY(-8px)'
			});
		}

		function animateResetMessageIn($messageBox) {
			if (!$messageBox.length) {
				return;
			}

			window.requestAnimationFrame(function() {
				$messageBox.css({
					opacity: '1',
					transform: 'translateY(0)'
				});
			});
		}

		function animateResetMessageOut($messageBox, callback) {
			if (!$messageBox.length) {
				if (typeof callback === 'function') {
					callback();
				}
				return;
			}

			$messageBox.css({
				opacity: '0',
				transform: 'translateY(-8px)'
			});

			window.clearTimeout(resetMessageHideTimer);
			resetMessageHideTimer = window.setTimeout(function() {
				if (typeof callback === 'function') {
					callback();
				}
			}, 180);
		}
		function togglePasswordVisibility(buttonElement) {
			var $btn = $(buttonElement);
			var targetSelector = $btn.data('target');
			var $field = $btn.closest('.password-field');
			var $input = targetSelector ? $(targetSelector) : $field.find('.password-field__input').first();

			if (!$input.length) {
				return;
			}

			var isPassword = $input.attr('type') === 'password';
			$input.attr('type', isPassword ? 'text' : 'password');

			var $icon = $btn.find('i');
			if (isPassword) {
				$icon.removeClass('fa-eye').addClass('fa-eye-slash');
				$btn.attr('aria-label', 'Ocultar senha').attr('title', 'Ocultar senha');
			} else {
				$icon.removeClass('fa-eye-slash').addClass('fa-eye');
				$btn.attr('aria-label', 'Mostrar senha').attr('title', 'Mostrar senha');
			}
		}

		function bindPasswordToggleButtons($form) {
			var buttons = $form.find('.js-password-toggle').toArray();
			buttons.forEach(function(button) {
				button.addEventListener('click', function(event) {
					event.preventDefault();
					event.stopPropagation();
					togglePasswordVisibility(button);
				});
			});
		}

		function showResetMessage($form, message, type) {
			var $messageBox = $form.find('#reset-password-message');
			if (!$messageBox.length) {
				return;
			}

			window.clearTimeout(resetMessageHideTimer);
			var messageType = type || 'warning';
			prepareResetMessageBox($messageBox);
			$messageBox
				.removeClass('is-hidden is-success is-warning is-danger is-info is-light')
				.addClass('is-' + messageType)
				.html(escapeHtml(message || ''));

			$messageBox[0].offsetHeight;
			animateResetMessageIn($messageBox);
		}

		function clearResetMessage($form) {
			var $messageBox = $form.find('#reset-password-message');
			if (!$messageBox.length) {
				return;
			}

			window.clearTimeout(resetMessageHideTimer);
			animateResetMessageOut($messageBox, function() {
				$messageBox
					.addClass('is-hidden')
					.removeClass('is-success is-warning is-danger is-info is-light')
					.empty()
					.css({
						opacity: '0',
						transform: 'translateY(-8px)'
					});
			});
		}

		function populateResetTokenFromUrl($form) {
			var $resetToken = $form.find('input[name="reset_token"]');
			if (!$resetToken.length) {
				return;
			}

			try {
				var params = new URLSearchParams(window.location.search || '');
				var token = params.get('token');
				if (token) {
					$resetToken.val(decodeURIComponent(token));
				}
			} catch (error) {
				// Sem suporte a URLSearchParams, mantém o valor atual.
			}
		}

		function bindForgotPasswordForm() {
			var $form = $('#form-esquei-minha-senha');
			if (!$form.length) {
				return;
			}

			$form.on('submit', function(e) {
				e.preventDefault();

				var email = $.trim($form.find('input[name="email"]').val() || '');
				if (!email) {
					showResetMessage($form, 'Informe o e-mail cadastrado.', 'warning');
					return;
				}

				var $button = getSubmitButton($form);
				var originalHtml = setButtonLoading($button, true);

				$.ajax({
					type: 'POST',
					url: SERVICES + 'cliente-senha-recuperar.php',
					dataType: 'json',
					data: {
						email: email,
						csrf_token: $.trim($form.find('input[name="csrf_token"]').val() || '')
					}
				})
				.done(function(response) {
					showResetMessage($form, (response && response.message) ? response.message : 'Enviado com sucesso.', 'success');
					$form[0].reset();
					updateCsrfToken($form, response);
				})
				.fail(function(xhr) {
					if (xhr && xhr.responseJSON) {
						updateCsrfToken($form, xhr.responseJSON);
					}
					var message = 'Não foi possível processar sua solicitação.';
					if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
						message = xhr.responseJSON.message;
					}
					showResetMessage($form, message, 'warning');
				})
				.always(function() {
					$button.prop('disabled', false).removeClass('is-loading').html(originalHtml);
				});
			});
		}

		function bindResetPasswordForm() {
			var $form = $('#form-redefinir-senha');
			if (!$form.length) {
				return;
			}

			bindPasswordToggleButtons($form);
			populateResetTokenFromUrl($form);
			clearResetMessage($form);

			$form.on('submit', function(e) {
				e.preventDefault();
				clearResetMessage($form);

				var token = $.trim($form.find('input[name="reset_token"]').val() || '');
				var senha = $.trim($form.find('input[name="senha"]').val() || '');
				var confirmarSenha = $.trim($form.find('input[name="confirmar_senha"]').val() || '');

				if (!token) {
					showResetMessage($form, 'O link de redefinição é inválido ou expirou.', 'danger');
					return;
				}

				if (!senha || !confirmarSenha) {
					showResetMessage($form, 'Preencha e confirme a nova senha.', 'warning');
					return;
				}

				if (senha.length <= 8) {
					showResetMessage($form, 'A nova senha deve ter mais de 8 caracteres.', 'warning');
					return;
				}

				if (senha !== confirmarSenha) {
					showResetMessage($form, 'As senhas não conferem.', 'warning');
					return;
				}

				var $button 	 = getSubmitButton($form);
				var originalHtml = setButtonLoading($button, true);

				$.ajax({
					type: 'POST',
					url: SERVICES + 'cliente-senha-redefinir.php',
					dataType: 'json',
					data: {
						reset_token: token,
						senha: senha,
						confirmar_senha: confirmarSenha,
						csrf_token: $.trim($form.find('input[name="csrf_token"]').val() || '')
					}
				})
				.done(function(response) {
					updateCsrfToken($form, response);
					showResetMessage($form, (response && response.message) ? response.message : 'Senha redefinida com sucesso.', 'success');
					var redirect = (response && response.redirect) ? response.redirect : (HTTP + '/entrar');
					setTimeout(function() {
						window.location.href = redirect;
					}, 3000);
				})
				.fail(function(xhr) {
					if (xhr && xhr.responseJSON) {
						updateCsrfToken($form, xhr.responseJSON);
					}
					var message = 'Não foi possível redefinir a senha.';
					if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
						message = xhr.responseJSON.message;
					}
					showResetMessage($form, message, 'danger');
				})
				.always(function() {
					$button.prop('disabled', false).removeClass('is-loading').html(originalHtml);
				});
			});
		}

		bindForgotPasswordForm();
		bindResetPasswordForm();
	});

})(window.jQuery);