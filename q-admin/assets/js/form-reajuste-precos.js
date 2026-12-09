/**
 * Reajuste de Preços - Formulário
 * Máscara decimal e validação de limite para o campo percentual.
 */
$(function () {
	// Máscara decimal para percentual
	$('.mask-percentual').maskMoney({
		symbol: '',
		decimal: ',',
		precision: 2,
		thousands: '',
		showSymbol: false
	});

	// Validação de limite (0 a 5)
	$('.mask-percentual').on('blur', function () {
		var raw = $(this).val() || '';
		var num = parseFloat(raw.replace(',', '.'));
		if (!isNaN(num) && (num < 0 || num > 5)) {
			$(this).val('');
			showNotify('O percentual deve estar entre 0,00 e 5,00.', 'warning');
		}
	});

	// Toggle visual dos checks customizados
	$('.reajuste-check-option input[type="radio"]').on('change', function () {
		$('.reajuste-check-option').removeClass('is-active');
		$(this).closest('.reajuste-check-option').addClass('is-active');
	});

	// Confirmação antes de aplicar reajuste
	var $form = $('#form');
	var indice = $form.data('indice') || '';
	var reajusteConfirmado = false;
	var formEl = $form.get(0) || null;

	$form.on('submit', function (e) {
		// Se já passou pela confirmação, segue submit normal
		if (reajusteConfirmado) {
			reajusteConfirmado = false;
			return;
		}

		var acao = $('input[name="acao_reajuste"]:checked').val();

		if (acao !== 'aplicar' || !indice) {
			return;
		}

		e.preventDefault();

		$.getJSON(HTTP_GESTOR + 'ajax/ajax-reajuste-count.php', { indice: indice })
			.done(function (resp) {
				if (resp.error) {
					showNotify(resp.message || 'Erro ao verificar imóveis.', 'error');
					return;
				}

				var total = resp.total || 0;

				if (total === 0) {
					Swal.fire({
						title: 'Nenhum imóvel encontrado',
						html: '<p>Nenhum imóvel com reajuste <strong>' + indice + '</strong> foi encontrado.</p>' +
							  '<p class="fs-14 color-d-gray">O registro será salvo, mas nenhum imóvel será reajustado.</p>',
						icon: 'info',
						showCancelButton: true,
						confirmButtonColor: '#37ba6b',
						cancelButtonColor: '#d9534f',
						confirmButtonText: 'Salvar mesmo assim',
						cancelButtonText: 'Cancelar'
					}).then(function (result) {
						if (result.value) {
							// Aguarda a animação de saída do SweetAlert antes de submeter
							setTimeout(function () {
								$form.off('submit');
								HTMLFormElement.prototype.submit.call($form[0]);
							}, 300);
						}
					});
					return;
				}

				var percentualRaw = $('.mask-percentual').val() || '0';
				var percentualNum = parseFloat(percentualRaw.replace(',', '.')) || 0;

				Swal.fire({
					title: 'Aplicar reajuste?',
					html: '<p>' + total + ' imóveis com reajuste <strong>' + indice + '</strong> serão afetados.</p>' +
						  '<p class="fs-14 color-d-gray">Percentual: <strong>' + percentualNum.toFixed(2).replace('.', ',') + '%</strong></p>',
					icon: 'question',
					showCancelButton: true,
					confirmButtonColor: '#37ba6b',
					cancelButtonColor: '#d9534f',
					confirmButtonText: 'Sim, aplicar reajuste',
					cancelButtonText: 'Cancelar'
				}).then(function (result) {
					if (result.value) {
						// Aguarda a animação de saída do SweetAlert antes de submeter
						setTimeout(function () {
							$form.off('submit');
							HTMLFormElement.prototype.submit.call($form[0]);
						}, 300);
					}
				});
			})
			.fail(function () {
				showNotify('Erro ao conectar com o servidor.', 'error');
			});
	});
});
