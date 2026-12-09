(function () {
	'use strict';

	function normalize(value) {
		return String(value || '')
			.toLocaleLowerCase()
			.normalize('NFD')
			.replace(/[\u0300-\u036f]/g, '');
	}

	document.addEventListener('DOMContentLoaded', function () {
		var fields = document.querySelectorAll('[data-list-search]');

		Array.prototype.forEach.call(fields, function (field) {
			var table = document.getElementById(field.getAttribute('data-list-search'));
			if (!table) {
				console.error('Tabela não encontrada para o campo de pesquisa:', field);
				return;
			}

			var rows = table.querySelectorAll('tbody tr:not([data-search-no-results]):not([data-search-empty])');
			var emptyState = table.querySelector('[data-search-empty]');
			var noResults = table.querySelector('[data-search-no-results]');
			var clearButton = document.querySelector('[data-list-search-clear="' + field.id + '"]');

			function filterRows() {
				var query = normalize(field.value.trim());
				var visibleRows = 0;

				Array.prototype.forEach.call(rows, function (row) {
					var matches = normalize(row.textContent).indexOf(query) !== -1;
					row.hidden = !matches;
					if (matches) {
						visibleRows++;
					}
				});

				if (emptyState) {
					emptyState.hidden = query.length > 0;
				}
				if (noResults) {
					noResults.hidden = query.length === 0 || visibleRows > 0;
				}
			}

			field.addEventListener('input', filterRows);
			if (clearButton) {
				clearButton.addEventListener('click', function () {
					field.value = '';
					filterRows();
					field.focus();
				});
			}
		});
	});
})();
