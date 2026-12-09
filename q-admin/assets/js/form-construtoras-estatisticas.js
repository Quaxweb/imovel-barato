(function ($) {
	'use strict';

	/**
	 * Obtém os dados do gráfico a partir do elemento <script type="application/json">.
	 */
	function getChartPayload() {
		var node = document.getElementById('chart-cards-mensal-construtora-data');
		if (!node) {
			return null;
		}

		try {
			return JSON.parse(node.textContent || '{}');
		} catch (error) {
			return null;
		}
	}

	$(function () {
		var payload = getChartPayload();
		var canvas = document.getElementById('chart-cards-mensal-construtora');

		if (!canvas || !payload || !Array.isArray(payload.labels) || payload.labels.length === 0) {
			return;
		}

		if (typeof Chart === 'undefined') {
			return;
		}

		// Calcula passo sugerido para o eixo Y (múltiplo de 5, mínimo 1)
		var maxValue = Math.max.apply(null, payload.data.concat([1]));
		var stepSize = Math.max(1, Math.ceil(maxValue / 8 / 5) * 5);

		new Chart(canvas, {
			type: 'line',
			data: {
				labels: payload.labels,
				datasets: [{
					label: 'Exibições de Cards',
					data: payload.data,
					backgroundColor: 'rgba(0, 167, 191, 0.15)',
					borderColor: '#00a7bf',
					borderWidth: 2,
					fill: 'start',
					tension: 0.4,
					pointBackgroundColor: '#00a7bf',
					pointBorderColor: '#fff',
					pointBorderWidth: 2,
					pointRadius: 4,
					pointHoverRadius: 6,
				}]
			},
			options: {
				maintainAspectRatio: false,
				interaction: {
					mode: 'index',
					intersect: false
				},
				plugins: {
					legend: {
						display: false
					},
					tooltip: {
						backgroundColor: 'rgba(0, 0, 0, 0.8)',
						titleFont: { size: 13 },
						bodyFont: { size: 12 },
						callbacks: {
							label: function (context) {
								return ' ' + context.parsed.y + ' exibições';
							}
						}
					}
				},
				scales: {
					x: {
						grid: {
							display: false
						},
						ticks: {
							maxRotation: 45,
							font: { size: 11 }
						}
					},
					y: {
						beginAtZero: true,
						ticks: {
							stepSize: stepSize,
							callback: function (value) {
								return Number.isInteger(value) ? value : '';
							}
						},
						grid: {
							color: 'rgba(0, 0, 0, 0.06)'
						}
					}
				}
			}
		});
	});
})(jQuery);
