(function($){
	$(document).ready(function()
	{
		const $form = $('#form-register');
		let registerMessageHideTimer = null;

		function isValidEmail(email) {
			return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
		}

		function onlyDigits(value) {
			return (value || '').replace(/\D/g, '');
		}

		function getFormData() {
			return {
				nome: 	$.trim($('#text-nome').val()),
				email: 	$.trim($('#text-email').val()).toLowerCase(),
				telefone: $.trim($('#text-telefone').val()),
				senha: 	$.trim($('#text-senha').val()),
				confirmar_senha: $.trim($('#text-confirmar-senha').val()),
				origem: $.trim($('#text-origem').val()) || 'cadastro-cliente'
			};
		}

		function prepareRegisterMessageBox($messageBox) {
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

		function animateRegisterMessageIn($messageBox) {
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

		function animateRegisterMessageOut($messageBox, callback) {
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

			window.clearTimeout(registerMessageHideTimer);
			registerMessageHideTimer = window.setTimeout(function() {
				if (typeof callback === 'function') {
					callback();
				}
			}, 180);
		}

		function showRegisterMessage(message, type) {
			var $messageBox = $('#register-password-message');
			if (!$messageBox.length) {
				return;
			}

			window.clearTimeout(registerMessageHideTimer);

			var messageType = type || 'warning';
			prepareRegisterMessageBox($messageBox);
			$messageBox
				.removeClass('is-hidden is-success is-warning is-danger is-info is-light')
				.addClass('is-light is-' + messageType)
				.html(String(message || '').replace(/[&<>'"]/g, function(char) {
					return {
						'&': '&amp;',
						'<': '&lt;',
						'>': '&gt;',
						'"': '&quot;',
						"'": '&#39;'
					}[char];
				}));

			$messageBox[0].offsetHeight;
			animateRegisterMessageIn($messageBox);
		}

		function clearRegisterMessage() {
			var $messageBox = $('#register-password-message');
			if (!$messageBox.length) {
				return;
			}

			window.clearTimeout(registerMessageHideTimer);
			animateRegisterMessageOut($messageBox, function() {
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

		function bindPasswordToggleButtons($scope) {
			$scope.find('.js-password-toggle').each(function() {
				this.addEventListener('click', function(event) {
					event.preventDefault();
					event.stopPropagation();
					togglePasswordVisibility(this);
				});
			});
		}

		function validateForm(data) {
			if (!data.nome || !data.email || !data.telefone || !data.senha || !data.confirmar_senha) {
				showRegisterMessage('Preencha todos os campos obrigatórios.', 'warning');
				return false;
			}

			if (data.nome.length < 3) {
				showRegisterMessage('Informe seu nome completo.', 'warning');
				return false;
			}

			if (!isValidEmail(data.email)) {
				showRegisterMessage('Informe um e-mail válido.', 'warning');
				return false;
			}

			if (onlyDigits(data.telefone).length < 10) {
				showRegisterMessage('Informe um telefone/WhatsApp válido com DDD.', 'warning');
				return false;
			}

			if (data.senha.length <= 8) {
				showRegisterMessage('A senha deve ter mais de 8 caracteres.', 'warning');
				return false;
			}

			if (data.senha !== data.confirmar_senha) {
				showRegisterMessage('A confirmação de senha não confere.', 'warning');
				return false;
			}

			return true;
		}

		bindPasswordToggleButtons($form);
		clearRegisterMessage();

		$form.on('submit', function(e) {
			e.preventDefault();
			clearRegisterMessage();

			const data = getFormData();

			if (!validateForm(data)) {
				return;
			}

			const $button = $form.find('.btn-send');
			$button.addClass('is-loading');

			$.ajax({
				type: 'POST',
				url: SERVICES + 'cliente-create-register.php',
				data: data,
				dataType: 'json'
			})
			.done(function(json) {
				if (json && json.status === '1') {
					const tokenEmail = encodeURIComponent(json.u || '');
					window.location.href = HTTP + '/cadastro-cliente-sucesso?u=' + tokenEmail;
					return;
				}

				showRegisterMessage((json && json.message) ? json.message : 'Não foi possível concluir o cadastro.', 'danger');
			})
			.fail(function() {
				showRegisterMessage('Ocorreu um erro ao efetuar o cadastro. Tente novamente.', 'danger');
			})
			.always(function() {
				$button.removeClass('is-loading');
			});
		});



		// openBoxEntrar();

		$('.bt-open-login').on('click', function(e){
			e.preventDefault();

			if (typeof window.openBoxEntrar === 'function') {
				window.openBoxEntrar();
				return;
			}

			$('.open-box-entrar').first().trigger('click');
		});



	});

})(window.jQuery);
