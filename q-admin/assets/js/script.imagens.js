(function($){
	$(document).ready(function() {

		// SELECIONAR TODAS IMAGENS
		$('input#selecionar-todas').change(function() {
			var categoria	= $(this).val();
			var checkboxes	= $('.lista-imagens.'+categoria).find(':checkbox');

			if ( $(this).prop('checked') ) {
				$('.lista-imagens.'+categoria).find('div#thumb').addClass('checked');
				checkboxes.prop('checked', true);
			} else {
				$('.lista-imagens.'+categoria).find('div#thumb').removeClass('checked');
				checkboxes.prop('checked', false);
			}
		});

		// ADD CLASS AO CHECAR
		function check_img() {
			$('input.checkbox').change(function() {
				if ( $(this).prop('checked') ) {
					$(this).parents('div#thumb').addClass('checked');
				} else {
					$(this).parents('div#thumb').removeClass('checked');
				}
			});
		}

		// CHAMANDO FUNÇÃO
		check_img();
		
		// ATIVANDO IMAGEM
		function ativa_img() {
			$('.caption .ativar').on('click', function() {
				let thisElement = $(this);
				let thisID		= $(this).parents('.thumbnail').attr('data-thumb-id');
				let tabela		= $('input[name=tabela_img]').val();
				
				let data =  {
					id: thisID,
					action: 'ativa_desativa',
					tabela_img: tabela
				};

				$.getJSON(HTTP_GESTOR + 'ajax/ajax-image-functions.php', data, function(json) {
					switch(json.status) {
						case 'desativado':
							thisElement.removeClass('ativo').addClass('desativo');
							showNotify('Imagem desativada com sucesso!');
						break;
						
						case 'ativado':
							thisElement.removeClass('desativo').addClass('ativo');
							showNotify('Imagem ativada com sucesso!');
						break;
						
						case 'login-expired':
							loginExpired();
						break;
					}
				});
			});
		}

		// CHAMANDO FUNÇÃO
		ativa_img();
		
		function configurarSugestoesLegenda() {
			var sugestoes = [
				'Academia',
				'Academia Externa',
				'Bar',
				'Bar da Piscina',
				'Bicicletário',
				'Brinquedoteca',
				'Cobertura',
				'Confraria',
				'Coworking',
				'Crossfit',
				'Embasamento',
				'Estúdio de Pilates',
				'Espaço Beauty',
				'Espaço Game',
				'Espaço Gourmet',
				'Espaço Kids',
				'Espaço Pet',
				'Espaço Teen',
				'Espaço Zen',
				'Fachada',
				'Fireplace',
				'Fitness',
				'Garagem',
				'Hall de entrada',
				'Jardim',
				'Lavanderia',
				'Living',
				'Localização',
				'Lounge',
				'Mercadinho',
				'Mini Mercado',
				'Oficina',
				'Piscina',
				'Piscina Adulto',
				'Piscina Aquecida',
				'Piscina Infantil',
				'Playground',
				'Praça',
				'Pub',
				'Quadra Poliesportiva',
				'Quadra de Beach Tênis',
				'Quadra de Padel',
				'Quiosque',
				'Rooftop',
				'Sacada',
				'Sala de Jogos',
				'Sala de Massagem',
				'Sala de Reuniões',
				'Salão de Festas',
				'Salão de Festas Kids',
				'Salão de Jogos',
				'Sauna',
				'Solarium',
				'Spa',
				'Studio',
				'Suíte',
				'Terraço',
				'Vista aérea',
				'Wine Bar'
			];
			var $input = $('#form-legenda #legenda');
			var $lista = $('#legenda-sugestoes');

			if (!$input.length || !$lista.length) {
				return;
			}

			function ocultarSugestoes() {
				$lista.hide().empty();
				$input.attr('aria-expanded', 'false').removeAttr('aria-activedescendant');
			}

			function selecionarSugestao($opcao) {
				$input.val($opcao.text());
				ocultarSugestoes();
				$input.focus();
			}

			$input.off('.sugestoesLegenda')
				.on('input.sugestoesLegenda', function() {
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
								id: 'legenda-sugestao-' + indice,
								'aria-selected': 'false',
								text: sugestao
							}))
							.appendTo($lista);
					});

					$lista.show();
					$input.attr('aria-expanded', 'true');
				})
				.on('blur.sugestoesLegenda', ocultarSugestoes)
				.on('keydown.sugestoesLegenda', function(event) {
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

						var listaBounds = $lista[0].getBoundingClientRect();
						var opcaoBounds = $opcaoAtiva[0].getBoundingClientRect();
						if (opcaoBounds.top < listaBounds.top) {
							$lista.scrollTop($lista.scrollTop() - (listaBounds.top - opcaoBounds.top));
						} else if (opcaoBounds.bottom > listaBounds.bottom) {
							$lista.scrollTop($lista.scrollTop() + (opcaoBounds.bottom - listaBounds.bottom));
						}
					} else if (event.key === 'Enter' && indiceAtivo >= 0) {
						event.preventDefault();
						selecionarSugestao($opcoes.eq(indiceAtivo));
					} else if (event.key === 'Escape') {
						event.preventDefault();
						ocultarSugestoes();
					}
				});

			$lista.off('.sugestoesLegenda')
				.on('mousedown.sugestoesLegenda', 'a[role="option"]', function(event) {
					event.preventDefault();
				})
				.on('click.sugestoesLegenda', 'a[role="option"]', function(event) {
					event.preventDefault();
					selecionarSugestao($(this));
				});
		}

		var legendaRequest = null;
		var legendaRequestId = 0;

		function legenda() {
			configurarSugestoesLegenda();

			// GET LEGENDA IMAGEM
			var $formLegenda = $('#form-legenda');
			var $inputLegenda = $formLegenda.find('#legenda');
			var $loadingLegenda = $('#legenda-loading');
			var $erroLegenda = $('#legenda-error');
			var $botaoSalvarLegenda = $formLegenda.find('button[type="submit"]');
			var $modalLegenda = $('#modal-legenda');

			$modalLegenda.off('shown.bs.modal.focoLegenda').on('shown.bs.modal.focoLegenda', function() {
				$inputLegenda.trigger('focus');
			});

			$('.caption .legenda').off('click.carregarLegenda').on('click.carregarLegenda', function() {
				var thisID = $(this).parents('.thumbnail').attr('data-thumb-id');
				var tabela = $('input[name=tabela_img]').val();
				var requestId = ++legendaRequestId;
				var legendaDigitadaDuranteCarga = false;

				if (legendaRequest) {
					legendaRequest.abort();
					legendaRequest = null;
				}

				$formLegenda.find('input[name="id_img"]').val(thisID);
				$inputLegenda.val('').prop('disabled', false).attr('aria-busy', 'true');
				$inputLegenda.off('input.legendaCarregando').on('input.legendaCarregando', function() {
					legendaDigitadaDuranteCarga = true;
				});
				$('#legenda-sugestoes').hide().empty();
				$inputLegenda.attr('aria-expanded', 'false').removeAttr('aria-activedescendant');
				$loadingLegenda.show();
				$erroLegenda.hide();
				$botaoSalvarLegenda.prop('disabled', true);

				function finalizarCarregamento() {
					$loadingLegenda.hide();
					$inputLegenda.removeAttr('aria-busy').off('input.legendaCarregando');
					$botaoSalvarLegenda.prop('disabled', false);
				}

				legendaRequest = $.getJSON(HTTP_GESTOR + 'ajax/ajax-image-functions.php', {
					id: thisID,
					action: 'get_legenda',
					tabela_img: tabela
				});

				legendaRequest.done(function(json) {
					if (requestId !== legendaRequestId ||
						String($formLegenda.find('input[name="id_img"]').val()) !== String(thisID)) {
						return;
					}

					legendaRequest = null;
					finalizarCarregamento();

					if (!json || json.error !== 'false') {
						$erroLegenda.show();
						return;
					}

					if (!legendaDigitadaDuranteCarga) {
						$inputLegenda.val(json.legenda || '');
					}
				}).fail(function(xhr, status) {
					if (requestId !== legendaRequestId || status === 'abort') {
						return;
					}

					legendaRequest = null;
					finalizarCarregamento();
					$erroLegenda.show();
				});
			});

			// SET LEGENDA IMAGEM
			$formLegenda.off('submit.salvarLegenda').on('submit.salvarLegenda', function(event) {
				event.preventDefault();

				$.ajax({
					type: "GET",
					url: HTTP_GESTOR + 'ajax/ajax-image-functions.php',
					data: $(this).serialize(),
					dataType: 'json',
					success: function(json) {
						if (json.status === 'login-expired') {
							loginExpired();
							return;
						}

						if (!json || json.error !== 'false') {
							showNotify((json && json.message) || 'Não foi possível salvar a legenda.', 'error');
							return;
						}

						if (json.legenda != null && json.legenda !== '')
						{
							$('.thumbnail[data-thumb-id="'+json.id_img+'"] a.legenda').removeClass('desativo').addClass('ativo');
						}
						else
						{
							$('.thumbnail[data-thumb-id="'+json.id_img+'"] a.legenda').removeClass('ativo').addClass('desativo');
						}

						showNotify('Legenda atualizada com sucesso!');
					},
					error: function() {
						showNotify('Não foi possível salvar a legenda. Tente novamente.', 'error');
					}
				});
			});
		}

		// CHAMANDO FUNÇÃO
		legenda();

		// SETAR CAPA
		function seta_capa() {
			$('.caption .capa').on('click', function() {
				let thisElement = $(this);
				let thisID		= $(this).parents('.thumbnail').attr('data-thumb-id');
				let categoria	= $(this).parents('.thumbnail').attr('data-thumb-categoria');
				let tabela		= $('input[name=tabela_img]').val();

				let data =  {
					id: thisID,
					action: 'set_capa',
					categoria: categoria,
					tabela_img: tabela
				};
				
				$.getJSON(HTTP_GESTOR + 'ajax/ajax-image-functions.php', data, function(json) {
					if (json.status == 'setada')
					{
						$('.lista-imagens.'+categoria+' .capa').each(function()
						{
							$(this).removeClass('ativo').addClass('desativo');
						});

						thisElement.removeClass('desativo').addClass('ativo');

						showNotify('Capa setada com sucesso!');
					}

					if( json.status == 'login-expired' ) loginExpired();
				});
			});
		}

		// CHAMANDO FUNÇÃO
		seta_capa();

		// DELETAR IMAGEM
		function del_img() {
			$('.caption .del').on('click', function() {
				let thisElement   = $(this);
				let thisID 		  = $(this).parents('.thumbnail').attr('data-thumb-id');
				let galID 		  = $(this).parents('.thumbnail').attr('data-thumb-id-galeria');
				// var categoria 	= $(this).parents('.thumbnail').attr('data-thumb-categoria');
				let tabela 		  = $('input[name=tabela_img]').val();
				let http_path_img = $('input[name=http_path_img]').val();
				let root_path_img = $('input[name=root_path_img]').val();


				Swal.fire({
		            title: 'Atenção?',
					text: "Você realmente deseja excluir?",
		            icon: 'warning',
		            showCancelButton: true,
					confirmButtonColor: '#37ba6b',
					cancelButtonColor: '#d9534f',
					confirmButtonText: 'Sim',
					focusConfirm: true,
				}).then((result) => {
					if (result.value)
					{
						let data =  {
							id: thisID,
							id_galeria: galID,
							action: 'deletar',
							tabela_img: tabela,
							http_path_img: http_path_img,
							root_path_img: root_path_img
						};

						$.getJSON(HTTP_GESTOR + 'ajax/ajax-image-functions.php', data);
						thisElement.parents('#thumb').remove();

						showNotify('Imagen(s) deletada(s) com sucesso!');
		            }else{
		            	return false;
		            }
				});

			});
		}

		// CHAMANDO FUNÇÃO
		del_img();

		// DELETAR IMAGENS SELECIONADAS
		$('a.del-imagem').on('click', function(event) {
			let categoria	  = $(this).attr('data-categoria');
			let checkeds	  = $('.lista-imagens.'+categoria+' input[type=checkbox]:checked').length;
			let tabela		  = $('input[name=tabela_img]').val();
			let root_path_img = $('input[name=root_path_img]').val();

			if (checkeds > 0)
			{

				Swal.fire({
		            title: 'Atenção?',
					text: "Você realmente deseja excluir?",
		            icon: 'warning',
		            showCancelButton: true,
					confirmButtonColor: '#37ba6b',
					cancelButtonColor: '#d9534f',
					confirmButtonText: 'Sim',
					focusConfirm: true,
				}).then((result) => {
					if (result.value)
					{

						$('.lista-imagens.'+categoria+' input[type=checkbox]:checked').each(function() {
							let thisElement = $(this);
							let thisID 		= thisElement.val();

							let data =  {
								id: thisID,
								action: 'deletar',
								tabela_img: tabela,
								root_path_img: root_path_img
							};

							thisElement.parents('#thumb').animate({opacity: 0}, 'fast', function()
							{
								$.getJSON(HTTP_GESTOR + "ajax/ajax-image-functions.php", data);
								thisElement.parents('#thumb').remove();

								showNotify('Imagen(s) deletada(s) com sucesso!');

								$('input#selecionar-todas').attr('checked', false);
							});
						});

		            }else{
		            	return false;
		            }
				});

			}
		});





		// ROTATE IMAGEM
		function rotate_img() {
			$('.caption .rotate').on('click', function() {
				let thisElement = $(this);
				let thisID 		= $(this).parents('.thumbnail').attr('data-thumb-id');
				let tabela 		= $('input[name=tabela_img]').val();

				let data =  {
					id: thisID,
					action: 'rotate',
					tabela_img: tabela
				};

				$.getJSON(HTTP_GESTOR + 'ajax/ajax-image-functions.php', data, function(json) {

					if (json.file != '')
					{
						thisElement.parents('.thumbnail').find('img').attr('src',json.file+'?v='+(Math.random()*100) );

						showNotify('Imagem rotacionada com sucesso!');			
					}

					if( json.status == 'login-expired' ) loginExpired();
				});

			});
		}

		// CHAMANDO FUNÇÃO
		rotate_img();







		// MODAL UPLOAD CATEGORIA
		$('button.modal-btn').on('click', function(event) {
			var categoria = $(this).attr('data-categoria');
			$('input[name=cat_imagens]').val(categoria);
		});

		// CLOSE MODAL UPLOAD
		$('#modal-upload .close, .modal-backdrop, .modal').click(function(event) {
			$('#modal-upload').find('.center').fadeIn();
			$('#modal-upload').find('.list-group').html('');
		});

		// UPLOAD DE IMAGENS
		var ul = $('#upload ul');

		// BOTAO SIMULANDO INPUT
		$('#drop a').on('click', function(){
			$(this).parent().find('input').click();
		});

		// INICIALIZANDO UPLOAD
		$('#upload').fileupload({
			//formData: { 'id': $('input[name=id]').val() },
			url: HTTP_GESTOR + 'ajax/ajax-image-upload.php',
			sequentialUploads: true,
			// Zona dropdown
			dropZone: $('#drop'),
			// Função chamada ao adicionar arquivo
			add: function (e, data) {
				var tpl = $('<li class="list-group-item working"><p></p><span class="glyphicon glyphicon-remove"></span><div class="progress"><div class="progress-bar" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div></div></li>');

				function removeProcessingThumb() {
					var processingThumb = data.context.data('processing-thumb');
					if (processingThumb && processingThumb.length) {
						processingThumb.remove();
					}
					data.context.removeData('processing-thumb');
				}

				// Inserindo nome e tamanho do arquivo
				tpl.find('p').text(data.files[0].name).append('<i>' + formatFileSize(data.files[0].size) + '</i>');
				// FadeOut no texto e botão
				data.context = $('.center').fadeOut();
				// Inserindo itens na lista
				data.context = tpl.appendTo(ul);
				// Clique no icone
				tpl.find('span').click(function() {
					if(tpl.hasClass('working')){
						tpl.fadeOut(function() {
							tpl.remove();
							$('.center').fadeIn();
						});
						jqXHR.abort();
					} else {
						tpl.fadeOut(function(){
							tpl.remove();
							$('.center').fadeIn();
						});
					}
				});

				// Categoria do galeria e ID da galeria
				data.formData = { 
					'id': $('input[name=id]').val(), 
					'categoria': $('input[name=cat_imagens]').val(), 
					'tabela': $('input[name=tabela]').val() , 
					'tabela_img': $('input[name=tabela_img]').val(), 
					'http_path_img': $('input[name=http_path_img]').val(),
					'root_path_img': $('input[name=root_path_img]').val(),
				};

				// Upload
				var jqXHR = data.submit()
					.success(function (result, textStatus, jqXHR){
						let json 	= JSON.parse(result);
						let status 	= json['status'];

						if (status == 'error') {
							data.context.find('span').removeClass('glyphicon-ok').addClass('glyphicon-remove');
							data.context.find('.progress-bar').addClass('progress-bar-danger');
						}

						if( json.status == 'login-expired' ) loginExpired();
					})
					.complete(function (result, textStatus, jqXHR){
						let json 			= JSON.parse(result);
						let status 			= json['status'];
						let id 				= json['id'];
						let nome 			= json['nome'];
						let categoria 		= json['categoria'];
						let http_path_img 	= json['http_path_img'];

						// console.log(http_path_img);

						if (status == 'success') {
							var processingThumb = data.context.data('processing-thumb');
							var newThumb = listThumbnails(id, nome, categoria, http_path_img);
							if (processingThumb && processingThumb.length) {
								processingThumb.replaceWith(newThumb);
							}
							data.context.removeData('processing-thumb');

							seta_capa();
							check_img();
							ativa_img();
							del_img();
							legenda();
							rotate_img();
						} else {
							removeProcessingThumb();
						}
					});
			},
			progress: function(e, data){
				// Calculando progresso
				var progress = parseInt(data.loaded / data.total * 100, 10);
				// Barra de progresso
				data.context.find('.progress-bar').css({ width: progress + '%' }).change();
				if(progress == 100){
					data.context.find('span').removeClass('glyphicon-remove').addClass('glyphicon-ok');
					data.context.find('.progress-bar').addClass('progress-bar-success');
					data.context.removeClass('working');
					var processingThumb = data.context.data('processing-thumb');
					if (!processingThumb) {
						data.context.data('processing-thumb', addProcessingThumbnail(data.formData.categoria));
					}
				}
			},
			fail: function(e, data){
				// Erro no upload
				data.context.find('span').removeClass('glyphicon-ok').addClass('glyphicon-remove');
				data.context.find('.progress-bar').addClass('progress-bar-danger');
				data.context.addClass('error');
				var processingThumb = data.context.data('processing-thumb');
				if (processingThumb && processingThumb.length) {
					processingThumb.remove();
				}
				data.context.removeData('processing-thumb');
			}
		});

		// DROP ARQUIVOS
		$(document).on('drop dragover', function(e) {
			e.preventDefault();
		});

		// FORMATANDO TAMAHO DAS IMAGENS
		function formatFileSize(bytes) {
			if (typeof bytes !== 'number') {
				return '';
			}
			if (bytes >= 1000000000) {
				return (bytes / 1000000000).toFixed(2) + ' GB';
			}
			if (bytes >= 1000000) {
				return (bytes / 1000000).toFixed(2) + ' MB';
			}
			return (bytes / 1000).toFixed(2) + ' KB';
		}

		// ORDER IMAGES
		$('.lista-imagens').each(function() {
			$(this).sortable({
				stop: function(event, ui) {
					let tabela		= $('input[name=tabela_img]').val();
					let classes		= $(this).attr('class');
					let categoria	= classes.split(' ').slice(0)[1];
					let scripts		= new Array();
					
					order = $('.lista-imagens.'+categoria).find('div#thumb').map(function(index, obj) {
						let item = $(obj);
						item.val(index + 1);
						scripts.push(item.children().attr('data-thumb-id') + '=' + (index + 1));
					});

					let message = '';
					for (let i=0; i < order.length; i++) {
						message = message + order[i];
						message = message + ' ';
					}

					let data =  {
						data: scripts,
						action: 'ordenar',
						tabela: tabela
					};

					$.post(HTTP_GESTOR + 'ajax/ajax-image-functions.php', data, function(json) {
						if (json.status == 'sucesso')
						{
							showNotify('Ordenação realizada com sucesso!');
						} else {
							showNotify('Desculpe, houve um erro interno!', 'error');
						}
					},'json');
				}
			}).disableSelection();
		});




		// LISTANDO THUMBS
		function listThumbnails(id, nome, categoria, path_img) {
			var gallery = $('.lista-imagens.'+categoria);
			gallery.append('<div id="thumb" class="col-xs-6 col-sm-4 col-md-3 col-lg-2">'+
													'<div class="thumbnail" data-thumb-id="'+id+'" data-thumb-categoria="'+categoria+'">'+
														'<a href="'+path_img+'/lg-'+nome+'" data-lightbox="'+categoria+'">'+
															'<img src="'+path_img+'/tb-'+nome+'" />'+
														'</a>'+
														'<div class="caption">'+
															'<div class="pull-left">'+
																'<a class="ativar ativo"><span class="fa fa-check"></span></a>'+
																'<a class="legenda desativo" data-toggle="modal" data-target="#modal-legenda"><span class="fa fa-comment-o"></span></a>'+
																'<a class="capa desativo"><span class="fa fa-star"></span></a>'+
																'<a class="del"><span class="fa fa-trash"></span></a>'+
																'<a class="rotate"><span class="glyphicon glyphicon-refresh"></span></a>'+
															'</div>'+
															'<div class="pull-right">'+
																'<label><input class="checkbox" type="checkbox" name="imagens[]" value="'+id+'" ></label>'+
															'</div>'+
														'</div>'+
													'</div>'+
												'</div>');
			return gallery.children('div#thumb').last();
		}

		function addProcessingThumbnail(categoria) {
			var gallery = $('.lista-imagens').filter(function() {
				return $(this).hasClass(categoria);
			}).first();

			if (!gallery.length) {
				return null;
			}

			var thumb = $('<div>', {
				class: 'col-xs-6 col-sm-4 col-md-3 col-lg-2 upload-processing-thumb'
			});
			var card = $('<div>', {
				class: 'thumbnail upload-processing-card',
				role: 'status',
				'aria-live': 'polite'
			});
			var preview = $('<div>', { class: 'upload-processing-preview' });

			$('<span>', {
				class: 'fa fa-spinner fa-spin',
				'aria-hidden': 'true'
			}).appendTo(preview);
			$('<p>', {
				class: 'upload-processing-label'
			}).text('Processando imagem...').appendTo(card);

			return thumb.append(card.prepend(preview)).appendTo(gallery);
		}

	});

})(window.jQuery);