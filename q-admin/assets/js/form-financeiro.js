(function ($) {
	$(document).ready(function () {
		$('.currency').maskMoney({ symbol: 'R$', decimal: ',', thousands: '.' });

		var financeiroAjaxUrl = HTTP_GESTOR + 'ajax/ajax-financeiro-fatura.php';
		var construtoraId = parseInt($('#id').val(), 10) || 0;
		var $selectPlano = $('#id_plano');
		var $inputQtdDestaques = $('#qtd_anuncios_destaques');
		var $inputQtdDestaquesBonus = $('#qtd_anuncios_destaques_bonus');
		var $inputQtdEmpreendimentosAdicionais = $('#qtd_empreendimentos_adicionais');
		var $helpQtdDestaques = $('#qtd-destaques-help');
		var $previewBox = $('#financeiro-total-preview');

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

		function planoSelecionadoPermiteEmpreendimentoAdicional() {
			if (!$selectPlano.length) return 0;

			var $option = $selectPlano.find('option:selected');
			if (!$option.length) return 0;

			var permite = parseInt($option.data('permite-empreendimento-adicional'), 10);
			return !isNaN(permite) && permite > 0;
		}

		function limitarQtdDestaquesAoPlano() {
			if (!$inputQtdDestaques.length) return;

			var permiteDestaques = planoSelecionadoPermiteDestaques();
			var atual = parseInt($inputQtdDestaques.val(), 10);
			if (isNaN(atual) || atual < 0) atual = 0;

			if (!permiteDestaques) {
				$inputQtdDestaques.val(0).prop('disabled', true).removeAttr('max');
				if ($inputQtdDestaquesBonus.length) {
					$inputQtdDestaquesBonus.val(0);
				}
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

		function limitarEmpreendimentosAdicionaisAoPlano() {
			if (!$inputQtdEmpreendimentosAdicionais.length) return;

			var permiteEmpreendimentoAdicional = planoSelecionadoPermiteEmpreendimentoAdicional();
			var atual = parseInt($inputQtdEmpreendimentosAdicionais.val(), 10);
			if (isNaN(atual) || atual < 0) atual = 0;

			if (!permiteEmpreendimentoAdicional) {
				$inputQtdEmpreendimentosAdicionais.val(0).prop('disabled', true).removeAttr('max');
				return;
			}

			$inputQtdEmpreendimentosAdicionais.val(atual).prop('disabled', false).removeAttr('max');
		}

		function toNumber(value) {
			var parsed = parseFloat(String(value || '0').replace(',', '.'));
			return isNaN(parsed) ? 0 : parsed;
		}

		function toInt(value) {
			var parsed = parseInt(value, 10);
			return isNaN(parsed) || parsed < 0 ? 0 : parsed;
		}

		function formatCurrencyBR(value) {
			var numeric = toNumber(value);
			return 'R$ ' + numeric.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
		}

		function updateFinanceiroPreview() {
			if (!$previewBox.length) return;

			var $option = $selectPlano.find('option:selected');
			var valorPlano = toNumber($option.data('valor-plano'));
			var valorDestaqueUnitario = toNumber($previewBox.data('valor-destaque-unitario'));
			var valorEmpAdicionalUnitario = toNumber($previewBox.data('valor-empreendimento-adicional-unitario'));

			var qtdDestaques = toInt($inputQtdDestaques.val());
			var qtdBonus = toInt($inputQtdDestaquesBonus.val());
			var qtdDestaquesCobrados = Math.max(qtdDestaques - qtdBonus, 0);
			var qtdEmpAdicionais = toInt($inputQtdEmpreendimentosAdicionais.val());

			var valorDestaques = qtdDestaquesCobrados * valorDestaqueUnitario;
			var valorEmpAdicionais = qtdEmpAdicionais * valorEmpAdicionalUnitario;
			var valorTotal = valorPlano + valorDestaques + valorEmpAdicionais;

			$('#financeiro-preview-valor-plano').text(formatCurrencyBR(valorPlano));
			$('#financeiro-preview-valor-destaques').text(formatCurrencyBR(valorDestaques));
			$('#financeiro-preview-qtd-destaques-cobrados').text(qtdDestaquesCobrados);
			$('#financeiro-preview-valor-empreendimentos').text(formatCurrencyBR(valorEmpAdicionais));
			$('#financeiro-preview-qtd-empreendimentos-adicionais').text(qtdEmpAdicionais);
			$('#financeiro-preview-total').text(formatCurrencyBR(valorTotal));

			var $valorInput = $('#financeiro-valor');
			if ($valorInput.length) {
				$valorInput.val(valorTotal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
			}
		}

		if ($selectPlano.length) {
			$selectPlano.on('change', function () {
				syncSelectPlanoCor();
				limitarQtdDestaquesAoPlano();
				limitarEmpreendimentosAdicionaisAoPlano();
				updateFinanceiroPreview();
			});
			syncSelectPlanoCor();
			limitarQtdDestaquesAoPlano();
			limitarEmpreendimentosAdicionaisAoPlano();
			updateFinanceiroPreview();
		}

		if ($inputQtdDestaques.length) {
			$inputQtdDestaques.attr({ min: 0, step: 1 }).on('input blur', function () {
				limitarQtdDestaquesAoPlano();
				updateFinanceiroPreview();
			});
		}

		if ($inputQtdDestaquesBonus.length) {
			$inputQtdDestaquesBonus.attr({ min: 0, step: 1 }).on('input blur', function () {
				updateFinanceiroPreview();
			});
		}

		if ($inputQtdEmpreendimentosAdicionais.length) {
			$inputQtdEmpreendimentosAdicionais.attr({ min: 0, step: 1 }).on('input blur', function () {
				updateFinanceiroPreview();
			});
		}

		function updateResumo(resumo) {
			if (!resumo) return;
			if (typeof resumo.total !== 'undefined') $('#financeiro-total').text(resumo.total);
			if (typeof resumo.pagas !== 'undefined') $('#financeiro-pagas').text(resumo.pagas);
			if (typeof resumo.a_vencer !== 'undefined') $('#financeiro-a-vencer').text(resumo.a_vencer);
			if (typeof resumo.vencidas !== 'undefined') $('#financeiro-vencidas').text(resumo.vencidas);
		}

		function replaceOrInsertRow(rowHtml, prepend) {
			if (!rowHtml) return;
			var $row = $(rowHtml);
			var $tbody = $('#financeiro-faturas-tbody');
			var $empty = $tbody.find('[data-empty-row]');
			if ($empty.length) $empty.remove();
			if (prepend) {
				$tbody.prepend($row);
				return;
			}
			var rowId = $row.attr('id');
			if (rowId) {
				var $current = $('#' + rowId);
				if ($current.length) {
					$current.replaceWith($row);
					return;
				}
			}
			$tbody.prepend($row);
		}

		function readFaturaFormData() {
			return {
				acao: 'create',
				id_construtora: construtoraId,
				mes: $('#financeiro-mes').val(),
				ano: $('#financeiro-ano').val(),
				valor: $('#financeiro-valor').val(),
				link_pagamento: $('#financeiro-link-pagamento').val()
			};
		}

		$('#btn-financeiro-criar-fatura').on('click', function (event) {
			event.preventDefault();

			var payload = readFaturaFormData();
			if (!payload.mes || !payload.ano || !payload.valor || !payload.link_pagamento) {
				Swal.fire('Atenção', 'Preencha mês, ano, valor e link de pagamento.', 'warning');
				return;
			}

			var $btn = $(this);
			$btn.prop('disabled', true).addClass('is-loading');

			$.ajax({
				type: 'POST',
				url: financeiroAjaxUrl,
				dataType: 'json',
				data: payload,
				success: function (response) {
					if (response && response.status === '1') {
						replaceOrInsertRow(response.row_html, true);
						updateResumo(response.resumo);
						$('#financeiro-link-pagamento').val('');
						Swal.fire('Sucesso', response.message || 'Fatura criada com sucesso.', 'success');
						return;
					}

					Swal.fire('Erro', (response && response.message) ? response.message : 'Não foi possível criar a fatura.', 'error');
				},
				error: function (xhr) {
					var msg = 'Erro ao conectar com o servidor.';
					try {
						var resp = JSON.parse(xhr.responseText);
						if (resp.message) msg = resp.message;
					} catch (ex) {}
					Swal.fire('Erro', msg, 'error');
				},
				complete: function () {
					$btn.prop('disabled', false).removeClass('is-loading');
				}
			});
		});

		$(document).on('click', '.js-financeiro-marcar-pago', function (event) {
			event.preventDefault();

			var idFatura = $(this).data('id-fatura');
			var $btn = $(this);
			if (!idFatura) return;

			Swal.fire({
				title: 'Marcar como paga?',
				text: 'Esta ação atualiza o status da fatura.',
				icon: 'warning',
				showCancelButton: true,
				confirmButtonText: 'Sim, marcar',
				cancelButtonText: 'Cancelar'
			}).then(function (result) {
				if (!(result && (result.isConfirmed || result.value === true))) return;

				$btn.prop('disabled', true);
				$.ajax({
					type: 'POST',
					url: financeiroAjaxUrl,
					dataType: 'json',
					data: {
						acao: 'mark_paid',
						id_construtora: construtoraId,
						id_fatura: idFatura
					},
					success: function (response) {
						if (response && response.status === '1') {
							replaceOrInsertRow(response.row_html, false);
							updateResumo(response.resumo);
							Swal.fire('Sucesso', response.message || 'Fatura marcada como paga.', 'success');
							return;
						}

						Swal.fire('Erro', (response && response.message) ? response.message : 'Não foi possível atualizar a fatura.', 'error');
					},
					error: function (xhr) {
						var msg = 'Erro ao conectar com o servidor.';
						try {
							var resp = JSON.parse(xhr.responseText);
							if (resp.message) msg = resp.message;
						} catch (ex) {}
						Swal.fire('Erro', msg, 'error');
					},
					complete: function () {
						$btn.prop('disabled', false);
					}
				});
			});
		});

		$(document).on('click', '.js-financeiro-enviar-link', function (event) {
			event.preventDefault();

			var idFatura = $(this).data('id-fatura');
			var $btn = $(this);
			if (!idFatura) return;

			Swal.fire({
				title: 'Enviar link de pagamento?',
				text: 'O link será enviado para o e-mail de cobrança da construtora.',
				icon: 'question',
				showCancelButton: true,
				confirmButtonText: 'Enviar',
				cancelButtonText: 'Cancelar'
			}).then(function (result) {
				if (!(result && (result.isConfirmed || result.value === true))) return;

				$btn.prop('disabled', true);
				$.ajax({
					type: 'POST',
					url: financeiroAjaxUrl,
					dataType: 'json',
					data: {
						acao: 'send_link',
						id_construtora: construtoraId,
						id_fatura: idFatura
					},
					success: function (response) {
						if (response && response.status === '1') {
							replaceOrInsertRow(response.row_html, false);
							updateResumo(response.resumo);
							Swal.fire('Sucesso', response.message || 'Link enviado com sucesso.', 'success');
							return;
						}

						Swal.fire('Erro', (response && response.message) ? response.message : 'Não foi possível enviar o link.', 'error');
					},
					error: function (xhr) {
						var msg = 'Erro ao conectar com o servidor.';
						try {
							var resp = JSON.parse(xhr.responseText);
							if (resp.message) msg = resp.message;
						} catch (ex) {}
						Swal.fire('Erro', msg, 'error');
					},
					complete: function () {
						$btn.prop('disabled', false);
					}
				});
			});
		});

		$(document).on('click', '.js-financeiro-lembrete-vencimento', function (event) {
			event.preventDefault();

			var idFatura = $(this).data('id-fatura');
			var $btn = $(this);
			if (!idFatura) return;

			Swal.fire({
				title: 'Enviar lembrete de vencimento?',
				text: 'Um e-mail de lembrete será enviado para a construtora.',
				icon: 'question',
				showCancelButton: true,
				confirmButtonText: 'Enviar',
				cancelButtonText: 'Cancelar'
			}).then(function (result) {
				if (!(result && (result.isConfirmed || result.value === true))) return;

				$btn.prop('disabled', true);
				$.ajax({
					type: 'POST',
					url: financeiroAjaxUrl,
					dataType: 'json',
					data: {
						acao: 'send_reminder',
						id_construtora: construtoraId,
						id_fatura: idFatura
					},
					success: function (response) {
						if (response && response.status === '1') {
							replaceOrInsertRow(response.row_html, false);
							updateResumo(response.resumo);
							Swal.fire('Sucesso', response.message || 'Lembrete enviado com sucesso.', 'success');
							return;
						}

						Swal.fire('Erro', (response && response.message) ? response.message : 'Não foi possível enviar o lembrete.', 'error');
					},
					error: function (xhr) {
						var msg = 'Erro ao conectar com o servidor.';
						try {
							var resp = JSON.parse(xhr.responseText);
							if (resp.message) msg = resp.message;
						} catch (ex) {}
						Swal.fire('Erro', msg, 'error');
					},
					complete: function () {
						$btn.prop('disabled', false);
					}
				});
			});
		});

		$(document).on('click', '.js-financeiro-excluir-fatura', function (event) {
			event.preventDefault();

			var idFatura = $(this).data('id-fatura');
			var $btn = $(this);
			if (!idFatura) return;

			Swal.fire({
				title: 'Excluir fatura?',
				text: 'Esta ação remove a fatura e registra no histórico.',
				icon: 'warning',
				showCancelButton: true,
				confirmButtonText: 'Sim, excluir',
				cancelButtonText: 'Cancelar'
			}).then(function (result) {
				if (!(result && (result.isConfirmed || result.value === true))) return;

				$btn.addClass('disabled').css('pointer-events', 'none');
				$.ajax({
					type: 'POST',
					url: financeiroAjaxUrl,
					dataType: 'json',
					data: {
						acao: 'delete',
						id_construtora: construtoraId,
						id_fatura: idFatura
					},
					success: function (response) {
						if (response && response.status === '1') {
							$('#financeiro-fatura-' + idFatura).remove();
							updateResumo(response.resumo);

							var $tbody = $('#financeiro-faturas-tbody');
							if ($tbody.find('tr').length === 0) {
								$tbody.append('<tr data-empty-row><td colspan="7" class="text-center">Nenhuma fatura cadastrada.</td></tr>');
							}

							Swal.fire('Sucesso', response.message || 'Fatura excluída com sucesso.', 'success');
							return;
						}

						Swal.fire('Erro', (response && response.message) ? response.message : 'Não foi possível excluir a fatura.', 'error');
					},
					error: function (xhr) {
						var msg = 'Erro ao conectar com o servidor.';
						try {
							var resp = JSON.parse(xhr.responseText);
							if (resp.message) msg = resp.message;
						} catch (ex) {}
						Swal.fire('Erro', msg, 'error');
					},
					complete: function () {
						$btn.removeClass('disabled').css('pointer-events', '');
					}
				});
			});
		});
	});
})(window.jQuery);
