(function($){
	$(document).ready(function()
	{
		$(".currency").maskMoney({symbol:"R$", decimal:",", thousands:"."});

		function runCronAjax($btn, titulo, textoConfirmacao, renderResumo, opcoes) {
			opcoes = opcoes || {};
			var cronUrl = String($btn.data('cron-url') || '');
			if (!cronUrl) {
				Swal.fire('Erro', 'URL do cron nao configurada.', 'error');
				return;
			}

			Swal.fire({
				title: titulo,
				text: textoConfirmacao,
				icon: opcoes.confirmationIcon || 'warning',
				showCancelButton: true,
				confirmButtonText: opcoes.confirmButtonText || 'Sim, executar',
				cancelButtonText: 'Cancelar'
			}).then(function (result) {
				if (!(result && (result.isConfirmed || result.value === true))) {
					return;
				}

				$btn.prop('disabled', true);
				Swal.fire({
					title: opcoes.loadingTitle || 'Executando...',
					text: opcoes.loadingText || 'Aguarde a rotina finalizar.',
					allowOutsideClick: false,
					onOpen: function () {
						Swal.showLoading();
					}
				});

				$.ajax({
					type: 'GET',
					url: cronUrl,
					dataType: 'json',
					timeout: 180000,
					success: function (response) {
						if (!(response && response.status === '1')) {
							Swal.fire('Erro', (response && response.message) ? response.message : 'Nao foi possivel executar a rotina.', 'error');
							return;
						}

						var stats = response.stats || {};
						var hasDisplayItems = Array.isArray(response.display_items);
						var hasCompactLines = Array.isArray(response.display_lines);
						var lines = hasCompactLines
							? response.display_lines
							: (Array.isArray(response.lines) ? response.lines : []);
						var resumo = renderResumo(stats);

						var detalhe = '';
						if (hasDisplayItems) {
							var legenda = '<div style="display:flex;gap:20px;align-items:center;margin:2px 0 14px;font-size:13px;">'
								+ '<span style="display:inline-flex;align-items:center;gap:6px;color:#75b798;font-weight:600;">'
								+ '<span style="width:10px;height:10px;border-radius:50%;background:#198754;"></span>Adicionado</span>'
								+ '<span style="display:inline-flex;align-items:center;gap:6px;color:#ea868f;font-weight:600;">'
								+ '<span style="width:10px;height:10px;border-radius:50%;background:#dc3545;"></span>Removido</span>'
								+ '</div>';
							var itensHtml = response.display_items.map(function (item, index) {
								function escaparHtml(valor) {
									return String(valor == null ? '' : valor)
										.replace(/&/g, '&amp;')
										.replace(/</g, '&lt;')
										.replace(/>/g, '&gt;')
										.replace(/"/g, '&quot;')
										.replace(/'/g, '&#39;');
								}

								if (item.tipo === 'info') {
									return '<div style="color:#adb5bd;font-size:12px;line-height:1.6;padding:10px 6px;'
										+ (index < response.display_items.length - 1 ? 'border-bottom:1px solid #343a40;' : '') + '">'
										+ escaparHtml(item.texto || '') + '</div>';
								}

								var cor = item.tipo === 'adicionado'
									? '#75b798'
									: (item.tipo === 'removido' ? '#ea868f' : '#adb5bd');
								var id = escaparHtml(item.id || '');
								var titulo = escaparHtml(item.titulo || 'Imóvel sem título');
								var valor = item.valor ? ' · R$ ' + escaparHtml(item.valor) : '';
								var percentual = item.tipo === 'adicionado' && item.percentual
									? ' · ' + escaparHtml(item.percentual) + ' abaixo'
									: '';
								var qtdComparaveis = Number(item.qtd_comparaveis || 0);
								var qtdEmpreendimentos = Number(item.qtd_empreendimentos || 0);
								var comparacao = item.tipo === 'adicionado' && qtdComparaveis > 0
									? ' | Comparação ' + escaparHtml(qtdComparaveis) + ' imóveis de '
										+ escaparHtml(qtdEmpreendimentos) + ' empreendimentos'
									: '';
								var url = String(item.url || '');
								var link = url
									? (item.tipo === 'adicionado' ? ' | ' : ' · ')
										+ '<a href="' + escaparHtml(url) + '" target="_blank" rel="noopener noreferrer" style="color:#6ea8fe;font-weight:600;">[ VER ]</a>'
									: '';

								return '<div style="white-space:pre-wrap;overflow-wrap:anywhere;padding:12px 8px;color:' + cor + ';font-size:13px;line-height:1.7;'
									+ (index < response.display_items.length - 1 ? 'border-bottom:1px solid #343a40;' : '') + '">'
									+ '<strong>#' + id + '</strong>' + percentual + ' | ' + titulo + valor + comparacao + link + '</div>';
							}).join('');
							detalhe = '<hr style="border:0;border-top:1px solid #343a40;margin:14px 0;">' + legenda
								+ '<div style="text-align:left;max-height:220px;overflow:auto;border:1px solid #343a40;border-radius:6px;padding:8px 14px;">'
								+ itensHtml + '</div>';
						} else if (lines.length) {
							var texto = lines.join('\n')
								.replace(/&/g, '&amp;')
								.replace(/</g, '&lt;')
								.replace(/>/g, '&gt;');
							var caixaStyle = hasCompactLines
								? 'text-align:left;max-height:220px;overflow:auto;border:1px solid #badbcc;border-radius:6px;padding:10px;'
								: 'text-align:left;max-height:260px;overflow:auto;';
							var textoStyle = hasCompactLines
								? 'white-space:pre-wrap;margin:0;color:#198754 !important;background:transparent;border:0;'
								: 'white-space:pre-wrap;margin:0;';
							detalhe = '<hr><div style="' + caixaStyle + '"><pre style="' + textoStyle + '">' + texto + '</pre></div>';
						}

						Swal.fire({
							title: opcoes.resultTitle || 'Rotina executada',
							icon: opcoes.resultIcon || 'success',
							html: resumo + detalhe,
							width: opcoes.resultWidth || 780,
							onOpen: function (popup) {
								if (opcoes.resultWidth) {
									popup.style.setProperty('width', opcoes.resultWidth + 'px', 'important');
								}
								if (opcoes.resultMaxWidth) {
									popup.style.setProperty('max-width', opcoes.resultMaxWidth, 'important');
								}
								if (opcoes.resultTitleMarginBottom) {
									var tituloResultado = popup.querySelector('.swal2-title');
									if (tituloResultado) {
										tituloResultado.style.marginBottom = opcoes.resultTitleMarginBottom;
									}
								}
							}
						});
					},
					error: function (xhr) {
						var msg = 'Erro ao executar a rotina.';
						try {
							var resp = JSON.parse(xhr.responseText);
							if (resp && resp.message) {
								msg = resp.message;
							}
						} catch (ex) {}
						Swal.fire('Erro', msg, 'error');
					},
					complete: function () {
						$btn.prop('disabled', false);
					}
				});
			});
		}

		$(document).on('click', '.js-run-cron-inadimplencia', function (event) {
			event.preventDefault();

			var $btn = $(this);
			runCronAjax($btn, 'Executar rotina agora?', 'A rotina vai desativar anúncios de construtoras inadimplentes.', function (stats) {
				return 'Construtoras processadas: <strong>' + (stats.total_construtoras_processadas || 0) + '</strong><br>'
					+ 'Anúncios desativados: <strong>' + (stats.total_anuncios_desativados || 0) + '</strong>';
			});
		});

		$(document).on('click', '.js-run-cron-alertas-imoveis', function (event) {
			event.preventDefault();

			var $btn = $(this);
			runCronAjax($btn, 'Executar rotina de alertas agora?', 'A rotina vai enviar e-mails somente quando houver novos imóveis para os alertas criados.', function (stats) {
				return 'Alertas lidos: <strong>' + (stats.total_alertas_lidos || 0) + '</strong><br>'
					+ 'Alertas com novidades: <strong>' + (stats.total_alertas_com_novidades || 0) + '</strong><br>'
					+ 'E-mails enviados: <strong>' + (stats.total_emails_enviados || 0) + '</strong><br>'
					+ 'Novos imóveis notificados: <strong>' + (stats.total_imoveis_novos_notificados || 0) + '</strong>';
			});
		});

		$(document).on('click', '.js-run-cron-empreendimentos-entregues', function (event) {
			event.preventDefault();

			var $btn = $(this);
			runCronAjax($btn, 'Executar rotina agora?', 'A rotina vai desativar anúncios de empreendimentos entregues há mais de 90 dias.', function (stats) {
				return 'Construtoras processadas: <strong>' + (stats.total_construtoras_processadas || 0) + '</strong><br>'
					+ 'Empreendimentos processados: <strong>' + (stats.total_empreendimentos_processados || 0) + '</strong><br>'
					+ 'Anúncios desativados: <strong>' + (stats.total_anuncios_desativados || 0) + '</strong>';
			});
		});

		$(document).on('click', '.js-run-cron-valor-abaixo-mercado', function (event) {
			event.preventDefault();

			var $btn = $(this);
			runCronAjax($btn, 'Avaliar valores dos imóveis?', 'A rotina atualizará o indicador de imóveis abaixo do mercado com base em anúncios comparáveis.', function (stats) {
				return '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:12px 38px;text-align:left;margin-bottom:8px;">'
					+ '<span style="display:inline-flex;align-items:baseline;gap:5px;padding:4px 0;white-space:nowrap;">Analisados: <strong>' + (stats.total_imoveis_avaliados || 0) + '</strong></span>'
					+ '<span style="display:inline-flex;align-items:baseline;gap:5px;padding:4px 0;white-space:nowrap;">Com indicador agora: <strong>' + (stats.total_imoveis_indicados || 0) + '</strong></span>'
					+ '<span style="display:inline-flex;align-items:baseline;flex-wrap:wrap;column-gap:20px;row-gap:6px;padding:4px 0;">'
					+ '<span>Incluídos: <strong>' + (stats.total_imoveis_marcados || 0) + '</strong></span>'
					+ '<span>Removidos: <strong>' + (stats.total_imoveis_desmarcados || 0) + '</strong></span></span>'
					+ '<span style="display:inline-flex;align-items:baseline;gap:5px;padding:4px 0;white-space:nowrap;">Sem comparáveis suficientes (mín. 5): <strong>'
					+ (stats.total_sem_amostra || 0) + '</strong></span></div>';
			}, {
				resultWidth: 1200,
				resultMaxWidth: '90%',
				resultTitleMarginBottom: '24px'
			});
		});

		$(document).on('click', '.js-simular-valor-abaixo-mercado', function (event) {
			event.preventDefault();

			var $btn = $(this);
			runCronAjax(
				$btn,
				'Simular avaliação de Ótimo Preço?',
				'A avaliação será executada apenas para prévia. Nenhum indicador será alterado.',
				function (stats) {
					return '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:12px 38px;text-align:left;margin-bottom:8px;">'
						+ '<span style="display:inline-flex;align-items:baseline;gap:5px;padding:4px 0;white-space:nowrap;">Analisados: <strong>' + (stats.total_imoveis_avaliados || 0) + '</strong></span>'
						+ '<span style="display:inline-flex;align-items:baseline;flex-wrap:wrap;column-gap:20px;row-gap:6px;padding:4px 0;">'
						+ '<span>Seriam incluídos: <strong>' + (stats.total_imoveis_marcados || 0) + '</strong></span>'
						+ '<span>Seriam removidos: <strong>' + (stats.total_imoveis_desmarcados || 0) + '</strong></span></span>'
						+ '<span style="display:inline-flex;align-items:baseline;flex-wrap:wrap;gap:5px;padding:4px 0;">Sem amostra suficiente (mín. 5 empreendimentos): <strong>'
						+ (stats.total_sem_amostra || 0) + '</strong></span></div>';
				},
				{
					confirmationIcon: 'question',
					confirmButtonText: 'Simular agora',
					loadingTitle: 'Simulando...',
					loadingText: 'Aguarde a simulação finalizar. Nenhuma alteração será aplicada.',
					resultTitle: 'Resultado da simulação',
					resultIcon: 'info',
					resultWidth: 1200,
					resultMaxWidth: '90%',
					resultTitleMarginBottom: '24px'
				}
			);
		});

		$(document).on('click', '.js-reset-valor-abaixo-mercado', function (event) {
			event.preventDefault();

			var $btn = $(this);
			$btn.prop('disabled', true);

			Swal.fire({
				title: 'Limpar o indicador de todos os imóveis?',
				text: 'O indicador de Ótimo Preço será definido como 0 em todos os imóveis. A ação não pode ser desfeita.',
				icon: 'warning',
				showCancelButton: true,
				confirmButtonText: 'Sim, limpar todos',
				cancelButtonText: 'Cancelar'
			}).then(function (result) {
				if (!(result && (result.isConfirmed || result.value === true))) {
					$btn.prop('disabled', false);
					return;
				}

				var form = $btn.closest('form').get(0);
				if (!form) {
					$btn.prop('disabled', false);
					Swal.fire('Erro', 'Não foi possível localizar o formulário de configurações.', 'error');
					return;
				}

				$('<input>', {
					type: 'hidden',
					name: 'reset_valor_abaixo_mercado',
					value: '1'
				}).appendTo(form);
				HTMLFormElement.prototype.submit.call(form);
			});
		});

		// Botão Gerar llms.txt — confirmação com SweetAlert
		$(document).on('click', '.js-gerar-llms-txt', function (event) {
			event.preventDefault();
			var url = $(this).attr('href');

			Swal.fire({
				title: 'Gerar llms.txt?',
				text: 'O arquivo llms.txt será gerado na raiz do site com a lista de páginas públicas.',
				icon: 'info',
				showCancelButton: true,
				confirmButtonText: 'Sim, gerar',
				cancelButtonText: 'Cancelar'
			}).then(function (result) {
				if (result.isConfirmed || result.value === true) {
					window.location.href = url;
				}
			});
		});

		// Botão Gerar robots.txt — confirmação com SweetAlert
		$(document).on('click', '.js-gerar-robots-txt', function (event) {
			event.preventDefault();
			var url = $(this).attr('href');

			Swal.fire({
				title: 'Gerar robots.txt?',
				text: 'O arquivo robots.txt será gerado na raiz do site para orientar mecanismos de busca.',
				icon: 'info',
				showCancelButton: true,
				confirmButtonText: 'Sim, gerar',
				cancelButtonText: 'Cancelar'
			}).then(function (result) {
				if (result.isConfirmed || result.value === true) {
					window.location.href = url;
				}
			});
		});

		// Botão gerar sitemap oficial — confirmação e resumo da execução
		$(document).on('click', '.js-gerar-sitemap-beta', function (event) {
			event.preventDefault();
			var $btn = $(this);
			var url = $btn.attr('href');

			Swal.fire({
				title: 'Gerar sitemap oficial?',
				text: 'O sitemap.xml será recriado com as URLs públicas atuais.',
				icon: 'info',
				showCancelButton: true,
				confirmButtonText: 'Sim, gerar',
				cancelButtonText: 'Cancelar'
			}).then(function (result) {
				if (!(result && (result.isConfirmed || result.value === true))) {
					return;
				}

				$btn.addClass('disabled').attr('aria-disabled', 'true');
				Swal.fire({
					title: 'Gerando sitemap...',
					text: 'Aguarde a consulta dos imóveis e empreendimentos.',
					allowOutsideClick: false,
					didOpen: function () {
						Swal.showLoading();
					}
				});

				$.ajax({
					type: 'GET',
					url: url,
					dataType: 'json',
					timeout: 180000,
					success: function (response) {
						if (!(response && response.ok)) {
							Swal.fire('Erro', 'O sitemap oficial não pôde ser gerado.', 'error');
							return;
						}

						var resumo = 'URLs no sitemap: <strong>' + response.total_beta + '</strong><br>'
							+ 'URLs mantidas: <strong>' + response.mantidas + '</strong><br>'
							+ 'URLs ausentes: <strong>' + response.ausentes_no_beta + '</strong><br>'
							+ 'URLs novas: <strong>' + response.novas_no_beta + '</strong>';

						Swal.fire({
							title: 'Sitemap oficial gerado',
							icon: 'success',
							html: resumo,
							confirmButtonText: 'OK'
						});
					},
					error: function (xhr) {
						var mensagem = 'Erro ao gerar o sitemap oficial.';
						try {
							var resposta = JSON.parse(xhr.responseText);
							if (resposta && resposta.message) {
								mensagem = resposta.message;
							}
						} catch (ex) {}
						Swal.fire('Erro', mensagem, 'error');
					},
					complete: function () {
						$btn.removeClass('disabled').removeAttr('aria-disabled');
					}
				});
			});
		});

	});
})(window.jQuery);