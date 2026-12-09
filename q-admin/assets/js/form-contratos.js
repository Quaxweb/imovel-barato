(function ($) {
	'use strict';

	function showContractNotify(message, type) {
		if (typeof showNotify === 'function') {
			showNotify(message, type || 'success');
		}
	}

	function gerarContratoContratante(tipoContratante, idContratante, $button) {
		if (!idContratante) {
			showContractNotify(tipoContratante === 'corretor' ? 'Salve a conta antes de gerar o contrato.' : 'Salve a construtora antes de gerar o contrato.', 'warning');
			return;
		}

		var originalHtml = $button.html();
		$button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Gerando...');

		Swal.fire({
			title: 'Gerando contrato, aguarde...',
			allowOutsideClick: false,
			allowEscapeKey: false,
			showConfirmButton: false,
			didOpen: function () {
				Swal.showLoading();
			}
		});

		$.ajax({
			url: HTTP_GESTOR + 'ajax/ajax-gerar-contrato-construtora.php',
			type: 'POST',
			dataType: 'json',
			data: {
				tipo_contratante: tipoContratante,
				id_construtora: tipoContratante === 'construtora' ? idContratante : 0,
				id_conta: tipoContratante === 'corretor' ? idContratante : 0
			}
		}).done(function (response) {
			Swal.close();

			if (response && !response.error) {
				showContractNotify(response.message || 'Contrato gerado com sucesso!');
				setTimeout(function () {
					window.location.href = response.redirect || (HTTP_GESTOR + 'form/contratos.php?id=' + idContratante + '&tab=1');
				}, 900);
				return;
			}

			showContractNotify((response && response.message) ? response.message : 'Não foi possível gerar o contrato.', 'error');
		}).fail(function () {
			Swal.close();
			showContractNotify('Erro ao gerar contrato.', 'error');
		}).always(function () {
			$button.prop('disabled', false).html(originalHtml);
		});
	}

	$(function () {
		$(document).on('click', '.js-gerar-contrato', function (e) {
			e.preventDefault();

			var $button = $(this);
			var tipoContratante = String($button.data('tipo-contratante') || 'construtora');
			var idContratante = tipoContratante === 'corretor'
				? $button.data('id-conta')
				: $button.data('id-construtora');

			Swal.fire({
				title: 'Gerar contrato?',
				text: 'O contrato será criado com os dados atuais do cliente e ficará disponível para impressão.',
				icon: 'warning',
				showCancelButton: true,
				confirmButtonText: 'Sim, gerar',
				cancelButtonText: 'Cancelar',
				reverseButtons: true
			}).then(function (result) {
				if (result && (result.isConfirmed || result.value === true)) {
					gerarContratoContratante(tipoContratante, idContratante, $button);
				}
			});
		});

		$(document).on('click', '.js-approve-contrato', function (e) {
			e.preventDefault();

			var href = $(this).attr('href');
			Swal.fire({
				title: 'Aprovar contrato?',
				text: 'Esta ação registrará a aprovação manual do contrato pelo administrador.',
				icon: 'question',
				showCancelButton: true,
				confirmButtonText: 'Sim, aprovar',
				cancelButtonText: 'Cancelar',
				reverseButtons: true
			}).then(function (result) {
				if (result && (result.isConfirmed || result.value === true)) {
					window.location.href = href;
				}
			});
		});

		$(document).on('click', 'a.btn-send-contract-acceptance-link', function (e) {
			e.preventDefault();

			var href = $(this).attr('href');
			Swal.fire({
				title: 'Enviar link de aceite do contrato?',
				text: 'O e-mail com o link seguro de aceite será enviado para a construtora.',
				icon: 'question',
				showCancelButton: true,
				confirmButtonColor: '#37ba6b',
				confirmButtonText: 'Sim, enviar',
				cancelButtonText: 'Cancelar',
				cancelButtonColor: '#d9534f',
				focusConfirm: true
			}).then(function (result) {
				if (result && (result.value || result.isConfirmed)) {
					window.location.href = href;
				}
			});
		});
	});
})(window.jQuery);
