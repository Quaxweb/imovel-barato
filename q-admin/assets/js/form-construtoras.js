(function($){
	$(document).ready(function()
	{

		$('#telefone_comercial').mask('(99) 9999-9999');
		$('#celular').mask('(99) 99999-9999');
		$('#cep').mask('99999-999');
		$('#cnpj').mask('99.999.999/9999-99');

		var $cep = $('#cep');
		var $estado = $('#estado');
		var $cidade = $('#cidade');
		var $bairro = $('#bairro');
		var $endereco = $('#endereco');
		var $spinner = $('#cep-spinner');
		var cityTimer = null;

		function setLoading(show) {
			if ($spinner.length) {
				$spinner.css('display', show ? 'inline-block' : 'none');
			}
		}

		function selecionarCidadePorNome(nomeCidade) {
			if (!$cidade.length || !nomeCidade) return false;

			var nome = String(nomeCidade).toLowerCase();
			var selected = false;

			$cidade.find('option').each(function() {
				if (String($(this).text()).toLowerCase() === nome) {
					$cidade.val($(this).val());
					selected = true;
					return false;
				}
			});

			return selected;
		}

		function consultarCepComFallback(cep) {
			function consultar(url) {
				return fetch(url).then(function(response) {
					if (!response.ok) {
						throw new Error('Falha ao consultar o CEP.');
					}
					return response.json();
				});
			}

			return consultar('https://viacep.com.br/ws/' + cep + '/json/')
				.catch(function() {
					return null;
				})
				.then(function(data) {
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
			var cepLimpo = String(cep || '').replace(/\D/g, '');
			if (cepLimpo.length !== 8) return;

			setLoading(true);

			consultarCepComFallback(cepLimpo)
				.then(function(data) {
					if (!data || data.erro || !data.localidade) {
						setLoading(false);
						Swal.fire({
							icon: 'warning',
							title: 'CEP não encontrado',
							text: 'Não foi possível localizar o CEP ' + cepLimpo.replace(/(\d{5})(\d{3})/, '$1-$2') + '. Verifique e tente novamente.',
							confirmButtonText: 'OK'
						});
						return;
					}

					if (data.bairro) {
						data.bairro = data.bairro.replace(/^Praia Brava de .+$/i, 'Praia Brava');
					}

					if (data.uf && $estado.length) {
						$estado.val(String(data.uf).toLowerCase()).trigger('change');
					}

					if (data.bairro && $bairro.length) {
						$bairro.val(data.bairro);
					}

					if (data.logradouro && $endereco.length) {
						$endereco.val(data.logradouro);
					}

					if (data.localidade && $cidade.length) {
						var tentativas = 0;
						if (cityTimer) {
							clearInterval(cityTimer);
						}

						cityTimer = setInterval(function() {
							tentativas++;
							if (selecionarCidadePorNome(data.localidade) || tentativas > 20) {
								clearInterval(cityTimer);
								cityTimer = null;
								setLoading(false);
							}
						}, 200);
					} else {
						setLoading(false);
					}
				})
				.catch(function() {
					setLoading(false);
					Swal.fire({
						icon: 'error',
						title: 'Erro na consulta',
						text: 'Não foi possível consultar o CEP. Verifique sua conexão.',
						confirmButtonText: 'OK'
					});
				});
		}

		var $selectPlano = $('#id_plano');
		var $inputQtdDestaques = $('#qtd_anuncios_destaques');
		var $helpQtdDestaques = $('#qtd-destaques-help');

		function syncSelectPlanoCor() {
			$selectPlano.removeClass('select-plano-1 select-plano-2 select-plano-3 select-plano-4 select-plano-5');
			var val = parseInt($selectPlano.val(), 10);
			if (val >= 1 && val <= 5) {
				$selectPlano.addClass('select-plano-' + val);
			}
		}

		function planoSelecionadoPermiteDestaques() {
			if (!$selectPlano.length) return 0;

			var $option = $selectPlano.find('option:selected');
			if (!$option.length) return 0;

			var permite = parseInt($option.data('permite-destaques'), 10);
			return !isNaN(permite) && permite > 0;
		}

		function limitarQtdDestaquesAoPlano() {
			if (!$inputQtdDestaques.length) return;

			var permiteDestaques = planoSelecionadoPermiteDestaques();
			var atual = parseInt($inputQtdDestaques.val(), 10);
			if (isNaN(atual) || atual < 0) atual = 0;

			if (!permiteDestaques) {
				$inputQtdDestaques.val(0).prop('disabled', true).removeAttr('max');
				if ($helpQtdDestaques.length) {
					$helpQtdDestaques.text('Este plano não permite destaques.');
				}
				return;
			}

			$inputQtdDestaques.val(atual).prop('disabled', false).removeAttr('max');
			if ($helpQtdDestaques.length) {
				$helpQtdDestaques.text('');
			}
		}

		if ($selectPlano.length) {
			$selectPlano.on('change', function() {
				syncSelectPlanoCor();
				limitarQtdDestaquesAoPlano();
			});
			syncSelectPlanoCor();
			limitarQtdDestaquesAoPlano();
		}

		if ($inputQtdDestaques.length) {
			$inputQtdDestaques.attr({ min: 0, step: 1 }).on('input blur', function() {
				limitarQtdDestaquesAoPlano();
			});
		}

		$(document).on('click', 'a.btn-resend-welcome-email', function(e) {
			e.preventDefault();

			var $button = $(this);
			var href = $button.attr('href');

			Swal.fire({
				title: 'Enviar e-mail de acesso?',
				text: 'O link de criação de senha será enviado para a construtora.',
				icon: 'question',
				showCancelButton: true,
				confirmButtonColor: '#37ba6b',
				confirmButtonText: 'Sim, enviar',
				cancelButtonText: 'Cancelar',
				cancelButtonColor: '#d9534f',
				focusconfirm: true,
			}).then(function(result) {
				if (result && (result.value || result.isConfirmed)) {
					window.location.href = href;
				}
			});
		});

		$(document).on('click', 'a.btn-send-contract-acceptance-link', function(e) {
			e.preventDefault();

			var $button = $(this);
			var href = $button.attr('href');

			Swal.fire({
				title: 'Enviar link de aceite do contrato?',
				text: 'O e-mail com o link seguro de aceite será enviado para a construtora.',
				icon: 'question',
				showCancelButton: true,
				confirmButtonColor: '#37ba6b',
				confirmButtonText: 'Sim, enviar',
				cancelButtonText: 'Cancelar',
				cancelButtonColor: '#d9534f',
				focusconfirm: true,
			}).then(function(result) {
				if (result && (result.value || result.isConfirmed)) {
					window.location.href = href;
				}
			});
		});

		if ($cep.length) {
			$cep.on('input', function() {
				var v = String($(this).val() || '').replace(/\D/g, '').substring(0, 8);
				if (v.length > 5) {
					v = v.substring(0, 5) + '-' + v.substring(5);
				}
				$(this).val(v);

				if (v.length === 9) {
					buscarCep(v);
				}
			});
		}

	});

	// Teste de envio de e-mail
	var btnTeste = document.getElementById('btn-teste-email');
	if (btnTeste) {
		btnTeste.addEventListener('click', function () {
			var email = document.getElementById('teste-email-destino').value.trim();
			var idConstrutora = document.getElementById('id').value;
			var resultado = document.getElementById('teste-email-resultado');
			var spinner = document.getElementById('teste-email-spinner');

			if (!email) {
				Swal.fire({
					icon: 'warning',
					title: 'Atenção',
					text: 'Informe um e-mail de destino.',
				});
				return;
			}

			btnTeste.disabled = true;
			spinner.style.display = 'inline-block';
			resultado.style.display = 'none';
			resultado.innerHTML = '';

			$.ajax({
				type: 'POST',
				url: HTTP_GESTOR + 'ajax/ajax-teste-email-construtora.php',
				dataType: 'json',
				data: {
					id_construtora: idConstrutora,
					email: email
				},
				success: function (response) {
					spinner.style.display = 'none';
					btnTeste.disabled = false;

					var html = '';
					var isSuccess = response.status === '1';
					var alertClass = isSuccess ? 'alert-success' : 'alert-danger';
					var iconClass = isSuccess ? 'fa-check-circle' : 'fa-times-circle';
					var title = isSuccess ? 'Sucesso!' : 'Falha!';

					html += '<strong><i class="fa ' + iconClass + '"></i> ' + title + '</strong><br>';
					html += response.message || '';

					// Detalhes do erro (se houver)
					if (!isSuccess && response.erro) {
						html += '<br><br><strong>Motivo:</strong> ' + response.erro;
					}
					if (!isSuccess && response.detalhes_erro && response.detalhes_erro.length) {
						html += '<br><br><strong>Diagnóstico:</strong><ul style="margin:5px 0 0 20px;">';
						response.detalhes_erro.forEach(function(item) {
							html += '<li>' + item + '</li>';
						});
						html += '</ul>';
					}

					// Informações da tentativa
					if (response.detalhes) {
						html += '<br><hr style="margin:12px 0;"><strong>Informações da tentativa:</strong>';
						html += '<table style="margin-top:5px; border-collapse:collapse; width:100%; font-size:13px;">';
						html += '<tr><td style="padding:3px 8px; border:1px solid #ddd; font-weight:bold;">Servidor SMTP</td><td style="padding:3px 8px; border:1px solid #ddd;">' + (response.detalhes.servidor || '-') + '</td></tr>';
						html += '<tr><td style="padding:3px 8px; border:1px solid #ddd; font-weight:bold;">Usuário</td><td style="padding:3px 8px; border:1px solid #ddd;">' + (response.detalhes.usuario || '-') + '</td></tr>';
						html += '<tr><td style="padding:3px 8px; border:1px solid #ddd; font-weight:bold;">E-mail de envio</td><td style="padding:3px 8px; border:1px solid #ddd;">' + (response.detalhes.email_envio || '-') + '</td></tr>';
						html += '<tr><td style="padding:3px 8px; border:1px solid #ddd; font-weight:bold;">Construtora</td><td style="padding:3px 8px; border:1px solid #ddd;">' + (response.detalhes.construtora || '-') + '</td></tr>';
						html += '<tr><td style="padding:3px 8px; border:1px solid #ddd; font-weight:bold;">Data/Hora</td><td style="padding:3px 8px; border:1px solid #ddd;">' + (response.detalhes.data || '-') + '</td></tr>';
						if (response.detalhes.resumo_smtp) {
							html += '<tr><td style="padding:3px 8px; border:1px solid #ddd; font-weight:bold;">Status SMTP</td><td style="padding:3px 8px; border:1px solid #ddd;">' + response.detalhes.resumo_smtp + '</td></tr>';
						}
						html += '</table>';
					}

					// Log completo do servidor (sempre disponível no debug)
					if (response.debug && response.debug.phpmailer_debug) {
						html += '<br><hr style="margin:12px 0;">';
						html += '<a href="#" class="toggle-phpmailer-log" style="font-size:13px; color:#555;">';
						html += '<i class="fa fa-chevron-right"></i> Ver log completo do servidor</a>';
						html += '<pre class="phpmailer-log-content" style="display:none; margin-top:8px; font-size:11px; max-height:300px; overflow:auto; background:#f5f5f5; padding:8px; border-radius:4px; white-space:pre-wrap;">';
						html += response.debug.phpmailer_debug + '</pre>';
					}

					resultado.className = 'mt20 alert ' + alertClass;
					resultado.innerHTML = html;
					resultado.style.display = 'block';

					// Toggle para mostrar/esconder log
					var toggle = resultado.querySelector('.toggle-phpmailer-log');
					if (toggle) {
						toggle.addEventListener('click', function(e) {
							e.preventDefault();
							var log = resultado.querySelector('.phpmailer-log-content');
							if (log) {
								var isHidden = log.style.display === 'none';
								log.style.display = isHidden ? 'block' : 'none';
								toggle.querySelector('i').className = isHidden ? 'fa fa-chevron-down' : 'fa fa-chevron-right';
							}
						});
					}
				},
				error: function (jqXHR) {
					spinner.style.display = 'none';
					btnTeste.disabled = false;

					var html = '<strong><i class="fa fa-times-circle"></i> Erro de comunicação!</strong><br>';

					try {
						var err = JSON.parse(jqXHR.responseText);
						html += err.message || 'Erro desconhecido.';

						if (err.erro) {
							html += '<br><br><strong>Motivo:</strong> ' + err.erro;
						}
						if (err.detalhes_erro && err.detalhes_erro.length) {
							html += '<br><br><strong>Diagnóstico:</strong><ul style="margin:5px 0 0 20px;">';
							err.detalhes_erro.forEach(function(item) {
								html += '<li>' + item + '</li>';
							});
							html += '</ul>';
						}

						if (err.detalhes) {
							html += '<br><hr style="margin:12px 0;"><strong>Informações da tentativa:</strong>';
							html += '<table style="margin-top:5px; border-collapse:collapse; width:100%; font-size:13px;">';
							html += '<tr><td style="padding:3px 8px; border:1px solid #ddd; font-weight:bold;">Servidor SMTP</td><td style="padding:3px 8px; border:1px solid #ddd;">' + (err.detalhes.servidor || '-') + '</td></tr>';
							html += '<tr><td style="padding:3px 8px; border:1px solid #ddd; font-weight:bold;">E-mail</td><td style="padding:3px 8px; border:1px solid #ddd;">' + (err.detalhes.email_envio || '-') + '</td></tr>';
							html += '<tr><td style="padding:3px 8px; border:1px solid #ddd; font-weight:bold;">Data/Hora</td><td style="padding:3px 8px; border:1px solid #ddd;">' + (err.detalhes.data || '-') + '</td></tr>';
							html += '</table>';
						}

						if (err.debug && err.debug.phpmailer_debug) {
							html += '<br><hr style="margin:12px 0;">';
							html += '<a href="#" class="toggle-phpmailer-log" style="font-size:13px; color:#555;">';
							html += '<i class="fa fa-chevron-right"></i> Ver log completo do servidor</a>';
							html += '<pre class="phpmailer-log-content" style="display:none; margin-top:8px; font-size:11px; max-height:300px; overflow:auto; background:#f5f5f5; padding:8px; border-radius:4px; white-space:pre-wrap;">';
							html += err.debug.phpmailer_debug + '</pre>';
						}
					} catch (e) {
						html += 'Erro de comunicação com o servidor.';
					}

					resultado.className = 'mt20 alert alert-danger';
					resultado.innerHTML = html;
					resultado.style.display = 'block';

					// Toggle para log
					var toggle = resultado.querySelector('.toggle-phpmailer-log');
					if (toggle) {
						toggle.addEventListener('click', function(e) {
							e.preventDefault();
							var log = resultado.querySelector('.phpmailer-log-content');
							if (log) {
								var isHidden = log.style.display === 'none';
								log.style.display = isHidden ? 'block' : 'none';
								toggle.querySelector('i').className = isHidden ? 'fa fa-chevron-down' : 'fa fa-chevron-right';
							}
						});
					}
				}
			});
		});
	}

})(window.jQuery);