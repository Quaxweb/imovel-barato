(function ($) {
	'use strict';

	function getReportPayload() {
		var node = document.getElementById('report-faturamento-data');
		if (!node) {
			return null;
		}

		try {
			return JSON.parse(node.textContent || '{}');
		} catch (error) {
			return null;
		}
	}

	function formatCurrency(value) {
		return new Intl.NumberFormat('pt-BR', {
			style: 'currency',
			currency: 'BRL'
		}).format(Number(value || 0));
	}

	$(function () {
		var payload = getReportPayload();
		var canvas = document.getElementById('report-faturamento-chart');
		var chartWrap = document.getElementById('financeiro-report-chart-wrap');

		if (!canvas || !payload || !Array.isArray(payload.labels) || payload.labels.length === 0) {
			if (chartWrap) {
				chartWrap.classList.add('is-empty');
			}
			return;
		}

		if (typeof Chart === 'undefined') {
			if (chartWrap) {
				chartWrap.classList.add('is-empty');
			}
			return;
		}

		new Chart(canvas, {
			type: 'bar',
			data: {
				labels: payload.labels,
				datasets: [
					{
						label: 'Faturado',
						data: payload.totalFaturado || [],
						backgroundColor: 'rgba(0, 167, 191, 0.22)',
						borderColor: '#00a7bf',
						borderWidth: 1.5,
						yAxisID: 'y'
					},
					{
						label: 'Recebido',
						data: payload.totalPago || [],
						type: 'line',
						backgroundColor: 'rgba(31, 157, 87, 0.16)',
						borderColor: '#1f9d57',
						pointBackgroundColor: '#1f9d57',
						pointBorderColor: '#1f9d57',
						pointRadius: 3,
						tension: 0.35,
						yAxisID: 'y'
					},
					{
						label: 'A vencer',
						data: payload.totalAVencer || [],
						type: 'line',
						backgroundColor: 'rgba(217, 120, 18, 0.12)',
						borderColor: '#d97812',
						pointBackgroundColor: '#d97812',
						pointBorderColor: '#d97812',
						pointRadius: 3,
						tension: 0.35,
						yAxisID: 'y'
					},
					{
						label: 'Vencido',
						data: payload.totalVencido || [],
						type: 'line',
						backgroundColor: 'rgba(201, 48, 44, 0.12)',
						borderColor: '#c9302c',
						pointBackgroundColor: '#c9302c',
						pointBorderColor: '#c9302c',
						pointRadius: 3,
						tension: 0.35,
						yAxisID: 'y'
					}
				]
			},
			options: {
				maintainAspectRatio: false,
				interaction: {
					mode: 'index',
					intersect: false
				},
				plugins: {
					legend: {
						position: 'bottom'
					},
					tooltip: {
						callbacks: {
							label: function (context) {
								return context.dataset.label + ': ' + formatCurrency(context.parsed.y);
							}
						}
					}
				},
				scales: {
					x: {
						grid: {
							color: 'rgba(128, 128, 128, 0.25)'
						}
					},
					y: {
						beginAtZero: true,
						grid: {
							color: 'rgba(128, 128, 128, 0.25)'
						},
						ticks: {
							callback: function (value) {
								return formatCurrency(value);
							}
						}
					}
				}
			}
		});
	});
})(jQuery);
