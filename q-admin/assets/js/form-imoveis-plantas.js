$(function() {
	var sugestoes = [
		'Tipo 01',
		'Tipo 02',
		'Tipo 03',
		'Tipo 04',
		'Tipo 05',
		'Cobertura'
	];
	var $input = $('#titulo');

	if (!$input.length) {
		return;
	}

	var $lista = $('<ul>', {
		id: 'titulo-sugestoes',
		class: 'dropdown-menu',
		role: 'listbox'
	}).css({
		boxSizing: 'border-box',
		left: 0,
		maxHeight: '200px',
		minWidth: 0,
		overflowY: 'auto',
		right: 0,
		top: '100%',
		width: '100%'
	});

	$input.attr({
		'autocomplete': 'off',
		'aria-autocomplete': 'list',
		'aria-controls': 'titulo-sugestoes',
		'aria-expanded': 'false'
	});
	$input.wrap('<div class="titulo-sugestoes-container"></div>');
	$input.parent('.titulo-sugestoes-container')
		.css({ position: 'relative', width: '100%' })
		.append($lista);

	function ocultarSugestoes() {
		$lista.hide().empty();
		$input.attr('aria-expanded', 'false').removeAttr('aria-activedescendant');
	}

	function selecionarSugestao($opcao) {
		$input.val($opcao.text());
		ocultarSugestoes();
		$input.focus();
	}

	$input.on('input.sugestoesTitulo', function() {
		var termo = $.trim($input.val()).toLocaleLowerCase();
		$lista.empty();

		if (!termo) {
			ocultarSugestoes();
			return;
		}

		var correspondencias = sugestoes.filter(function(sugestao) {
			return sugestao.toLocaleLowerCase().indexOf(termo) !== -1;
		});

		if (!correspondencias.length) {
			ocultarSugestoes();
			return;
		}

		correspondencias.forEach(function(sugestao, indice) {
			$('<li>', { role: 'presentation' })
				.append($('<a>', {
					href: '#',
					role: 'option',
					id: 'titulo-sugestao-' + indice,
					'aria-selected': 'false',
					text: sugestao
				}))
				.appendTo($lista);
		});

		$lista.show();
		$input.attr('aria-expanded', 'true');
	}).on('blur.sugestoesTitulo', ocultarSugestoes)
		.on('keydown.sugestoesTitulo', function(event) {
			var $opcoes = $lista.find('a[role="option"]');
			var indiceAtivo = $opcoes.index($opcoes.filter('.active'));

			if (!$lista.is(':visible') || !$opcoes.length) {
				if (event.key === 'Escape') {
					ocultarSugestoes();
				}
				return;
			}

			if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
				event.preventDefault();
				indiceAtivo = event.key === 'ArrowDown'
					? (indiceAtivo + 1) % $opcoes.length
					: (indiceAtivo <= 0 ? $opcoes.length - 1 : indiceAtivo - 1);
				$opcoes.removeClass('active').attr('aria-selected', 'false');
				var $opcaoAtiva = $opcoes.eq(indiceAtivo);
				$opcaoAtiva.addClass('active').attr('aria-selected', 'true');
				$input.attr('aria-activedescendant', $opcaoAtiva.attr('id'));
			} else if (event.key === 'Enter' && indiceAtivo >= 0) {
				event.preventDefault();
				selecionarSugestao($opcoes.eq(indiceAtivo));
			} else if (event.key === 'Escape') {
				event.preventDefault();
				ocultarSugestoes();
			}
		});

	$lista.on('mousedown.sugestoesTitulo', 'a[role="option"]', function(event) {
		event.preventDefault();
	}).on('click.sugestoesTitulo', 'a[role="option"]', function(event) {
		event.preventDefault();
		selecionarSugestao($(this));
	});
});
