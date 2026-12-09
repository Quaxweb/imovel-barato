var swiper = new Swiper(".swiper-depoimentos", {
	spaceBetween: 70,
	speed: 1000,
	navigation: {
		nextEl: ".swiper-depoimentos .outer-next",
		prevEl: ".swiper-depoimentos .outer-prev",
	},
    breakpoints: {
        320: { slidesPerView: 1 },
        768: { slidesPerView: 2 },
        1024: { slidesPerView: 3 }
    }
});


(function($){
	$(document).ready(function()
	{
		var $formContato 	= $('#form-contato');
		var $inputPlanoNome = $('#plano');
		var $inputPlanoId 	= $('#id_plano');
		var $inputNome 		= $('#nome');
		var $inputConstrutora 	  = $('#construtora');
		var $planoSelecionadoBox  = $('#plano-selecionado-box');
		var $planoSelecionadoNome = $('#plano-selecionado-nome');

		function showSelectedPlan(planoNome) {
			var nome = String(planoNome || '').trim();
			if (!nome) return;

			$planoSelecionadoNome.text(nome);
			$planoSelecionadoBox.stop(true, true).fadeIn(200);
		}

		$(document).on('click', '.btn-contrate-plano', function() {
			var $btn 	  = $(this);
			var planoId   = $btn.data('plano-id') || '';
			var planoNome = $btn.data('plano-nome') || '';

			$inputPlanoId.val(planoId);
			$inputPlanoNome.val(planoNome);
			showSelectedPlan(planoNome);
		});

		// SEND FORM
		$formContato.submit(function(e) {
			e.preventDefault();

			var nome  = $inputNome.val().trim();
			var plano = $inputPlanoNome.val().trim() || 'não informado';
			var construtora = $inputConstrutora.val().trim();

			const mensagemWhats = `Olá, me chamo (${nome}), sou da construtora (${construtora}) e acabei de solicitar informações sobre o plano (${plano}) e gostaria de conhecer melhor o portal.`;

			const mensagemCodificada = encodeURIComponent(mensagemWhats);

			sendForm(this, 'send-anuncie.php', 'anuncie-obrigado?text=' + mensagemCodificada).catch(function(err) {
				console.error('Erro ao enviar formulário:', err);
			});
		});

	});

})(window.jQuery);