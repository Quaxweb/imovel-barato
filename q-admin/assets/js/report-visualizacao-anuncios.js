(function ($) {
    'use strict';

    function getChartPayload() {
        var node = document.getElementById('report-viz-anuncios-data');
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
        var canvas = document.getElementById('report-viz-anuncios-chart');
        var chartWrap = document.getElementById('viz-anuncios-chart-wrap');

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

        var ctx = canvas.getContext('2d');

        // Define altura dinâmica baseada no número de barras
        var barCount = payload.labels.length;
        var chartHeight = Math.max(300, barCount * 45 + 50);
        canvas.parentElement.style.height = chartHeight + 'px';

        // Gera cores gradientes para cada barra
        var backgroundColors = payload.labels.map(function (_, i) {
            var alpha = 0.85 - (i * 0.06);
            return 'rgba(0, 167, 191, ' + Math.max(0.25, alpha) + ')';
        });

        var borderColors = payload.labels.map(function (_, i) {
            var lightness = 55 - (i * 3);
            return 'hsl(188, 100%, ' + Math.max(20, lightness) + '%)';
        });

        var chart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: payload.labels,
                datasets: [{
                    label: payload.metricaLabel || 'Total',
                    data: payload.data,
                    backgroundColor: backgroundColors,
                    borderColor: borderColors,
                    borderWidth: 1,
                    borderRadius: 5,
                }]
            },
            options: {
                indexAxis: 'y',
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
                        backgroundColor: 'rgba(0, 0, 0, 0.85)',
                        titleFont: { size: 13 },
                        bodyFont: { size: 12 },
                        callbacks: {
                            label: function (context) {
                                return ' ' + context.parsed.x + ' ' + (payload.metricaLabel || 'registros');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) {
                                return Number.isInteger(value) ? value : '';
                            }
                        },
                        grid: {
                            color: 'rgba(128, 128, 128, 0.25)'
                        }
                    },
                    y: {
                        grid: {
                            display: false
                            // color: 'rgba(128, 128, 128, 0.25)'
                        },
                        ticks: {
                            font: { size: 11 },
                            callback: function (value, index) {
                                var label = this.getLabelForValue(value);
                                if (label.length > 50) {
                                    return label.substr(0, 47) + '...';
                                }
                                return label;
                            }
                        }
                    }
                },
                // onClick removido: a hit detection do Chart.js em barras horizontais
                // é imprecisa (confunde barras adjacentes no início da barra).
                // Os links para os imóveis estão disponíveis na tabela abaixo do gráfico.
            }
        });
    });
})(jQuery);
