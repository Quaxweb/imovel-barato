(function($){
	$(document).ready(function()
	{

        $(".currency").maskMoney({symbol:"R$",decimal:",",thousands:"."});

		var $gratuito = $('#gratuito');
		var $periodoGratuito = $('#periodo_gratuito');
		var $tipoPlano = $('#tipo_plano');
		var $configuracoesCorretor = $('#configuracoes-plano-corretor');

		function atualizarPeriodoGratuito() {
			if (!$gratuito.length || !$periodoGratuito.length) {
				return;
			}

			var ativo = $gratuito.is(':checked');
			$periodoGratuito.prop('disabled', !ativo);

			if (ativo) {
				$periodoGratuito.attr('min', 1);
			} else {
				$periodoGratuito.val('0');
			}
		}

		if ($gratuito.length && $periodoGratuito.length) {
			$gratuito.on('change', atualizarPeriodoGratuito);
			atualizarPeriodoGratuito();
		}

		function atualizarConfiguracoesCorretor() {
			if (!$tipoPlano.length || !$configuracoesCorretor.length) {
				return;
			}

			$configuracoesCorretor.prop('hidden', $tipoPlano.val() !== 'corretor');
		}

		if ($tipoPlano.length && $configuracoesCorretor.length) {
			$tipoPlano.on('change', atualizarConfiguracoesCorretor);
			atualizarConfiguracoesCorretor();
		}

	});
})(window.jQuery);