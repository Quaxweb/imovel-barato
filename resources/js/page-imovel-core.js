/**
 * page-imovel.js (Principal)
 * Core functionality for property detail page
 * 
 * Lazy-loaded modules:
 * - page-imovel-lazy.js (same-address properties and neighborhood announcements)
 * - page-imovel-maps.js (similar properties map)
 * - page-imovel-proximidades.js (nearby places map)
 */


// Icon for maps (use var to allow redeclaration across modules)
var ICON_PIN = ASSETS + 'img/icons/pin-logo.png';

(function($){
	$(document).ready(function()
	{

		// PAGE URL - Populate hidden fields on all forms
		$('input[name="page_url"]').val(window.location.href);


		// DESCRIPTION BOX - EXPAND / COLLAPSE 
		$('.btn-expand-descricao').on('click', function() {
			const $box  = $('.box-descricao');
			const $icon = $(this).find('i');
			const $textExpand = $(this).find('.text-expand');
			
			if ($box.hasClass('is-expanded')) {
				$box.css('max-height', '').removeClass('is-expanded');
				$icon.css('transform', 'rotate(0deg) translateY(0)');
				$textExpand.html("Mostrar descrição completa");
			} else {
				$box.css("max-height", `${$box.prop("scrollHeight")}px`).addClass('is-expanded');
				$icon.css('transform', 'rotate(180deg) translateY(-2px)');
				$textExpand.html("Ocultar descrição");
			}
		});



		// PROXIMIDADES BOX - EXPAND / COLLAPSE
		$('.prox-item .btn-expanded-prox, .prox-item .cat').on('click', function() {
			const $box  = $('.list-items', $(this).closest('.prox-item'));
			const $icon = $('i', $(this).closest('.prox-item'));
			
			if ($box.hasClass('is-expanded')) {
				$box.css('max-height', '').removeClass('is-expanded');
				$icon.css('transform', 'rotate(0deg)');
			} else {
				$box.css("max-height", `${$box.prop("scrollHeight")}px`).addClass('is-expanded');
				$icon.css('transform', 'rotate(180deg)');
			}
		});



		// QUICK QUESTIONS - SELECT/DESELECT MULTIPLE
		$('.section-duvidas .btn-quest').on('click', function() {
			const $btn = $(this);
			const $textarea = $('.form-duvidas .textarea');
			const questionText = $btn.text().trim();
			
			if ($btn.hasClass('is-primary')) {
				// Deselect: remove class and text
				$btn.removeClass('is-primary');
				
				// Remove this specific question from textarea
				let currentText = $textarea.val();
				currentText = currentText.replace(questionText, '').replace(/\s+/g, ' ').trim();
				$textarea.val(currentText);
			} else {
				// Select: add class and append text
				$btn.addClass('is-primary');
				
				// Append question to textarea
				let currentText = $textarea.val().trim();
				if (currentText) {
					$textarea.val(currentText + ' ' + questionText);
				} else {
					$textarea.val(questionText);
				}
			}
		});



		// FINANCING - SELECT INSTALLMENTS
		$('.form-financiamento .prazo-anos').on('click', function() {
			const $btn  = $(this);
			const value = $btn.data('value');
			
			$('.form-financiamento .prazo-anos').removeClass('is-active');
			
			$btn.addClass('is-active');
			
			$('#financiamento-prazo-anos').val(value);
		});



		// STICKY FORM - FIXED ON SCROLL
		const $formInteresse   = $('.box-form-interesse');
		const $sideLeft 	   = $('.side-left');
		const isMobileViewport = window.matchMedia('(max-width: 576px)').matches;
		
		if ($formInteresse.length) {
			if (isMobileViewport) {
				$formInteresse.removeClass('is-fixed is-bottom').addClass('is-mobile-collapsed');

				let _scrollLockY = 0;

				const setMobileFormInteresseState = (isOpen) => {
					$formInteresse.toggleClass('is-mobile-open', isOpen);
					$formInteresse.toggleClass('is-mobile-collapsed', !isOpen);
					if (isOpen) {
						_scrollLockY = window.scrollY || window.pageYOffset;
						document.body.style.top = '-' + _scrollLockY + 'px';
						document.body.classList.add('is-modal-mobile-open');
					} else {
						document.body.classList.remove('is-modal-mobile-open');
						document.body.style.top = '';
						window.scrollTo(0, _scrollLockY);
					}
				};

				setMobileFormInteresseState(false);

				$(document).on('click', '.btn-abrir-form-interesse', function(e) {
					e.preventDefault();
					setMobileFormInteresseState(true);
				});

				$(document).on('click', '.box-form-interesse-mobile-close', function(e) {
					e.preventDefault();
					e.stopPropagation();
					setMobileFormInteresseState(false);
				});
			} else if ($sideLeft.length) {
				const formOffsetTop  = $formInteresse.offset().top;
				const fixedTopOffset = 90; // Distance from top when fixed
				
				$(window).on('scroll', function() {
					const scrollTop  = $(window).scrollTop();
					const formHeight = $formInteresse.outerHeight();
					const sideLeftBottom = $sideLeft.offset().top + $sideLeft.outerHeight();
					
					// Calculate where the bottom of the form would be when fixed
					const formBottomPosition = scrollTop + fixedTopOffset + formHeight;
					
					// Check if form should be fixed (90px from top)
					if (scrollTop >= (formOffsetTop - fixedTopOffset)) {
						
						// Check if form bottom aligns with side-left bottom
						if (formBottomPosition >= sideLeftBottom) {
							$formInteresse.removeClass('is-fixed').addClass('is-bottom');
						} else {
							$formInteresse.removeClass('is-bottom').addClass('is-fixed');
						}
					} else {
						$formInteresse.removeClass('is-fixed is-bottom');
					}
				});
			}
		}



		// NOTIFICATION INLINE (substitui msgAlert / SweetAlert no financiamento)

		var $imovelFinNotif      = $('#imovel-financiamento-notification');
		var $imovelFinNotifText  = $imovelFinNotif.find('.imovel-financiamento-notification__content');
		var $imovelFinNotifClose = $imovelFinNotif.find('.delete');
		var imovelFinNotifTimer  = null;

		function clearImovelFinanciamentoNotification() {
			if (!$imovelFinNotif.length) return;

			if (imovelFinNotifTimer) {
				clearTimeout(imovelFinNotifTimer);
				imovelFinNotifTimer = null;
			}

			$imovelFinNotif.addClass('is-hidden');
			$imovelFinNotif.removeClass('is-success is-warning is-danger is-info');
			$imovelFinNotifText.text('');
		}

		function showImovelFinanciamentoNotification(message, type) {
			if (!$imovelFinNotif.length || !$imovelFinNotifText.length) return;

			var normalizedType = (type || 'info').toString().toLowerCase();
			var className = 'is-info';

			if (normalizedType === 'success') {
				className = 'is-success';
			} else if (normalizedType === 'warning') {
				className = 'is-warning';
			} else if (normalizedType === 'error' || normalizedType === 'danger') {
				className = 'is-danger';
			}

			if (imovelFinNotifTimer) {
				clearTimeout(imovelFinNotifTimer);
				imovelFinNotifTimer = null;
			}

			$imovelFinNotif.removeClass('is-hidden is-success is-warning is-danger is-info');
			$imovelFinNotif.addClass(className);
			$imovelFinNotifText.text(String(message || ''));

			// Auto-hide após 6 segundos
			imovelFinNotifTimer = setTimeout(function () {
				clearImovelFinanciamentoNotification();
			}, 15000);

			// Scroll suave até a notificação (compensa header fixo via scroll-margin-top CSS)
			$imovelFinNotif[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
		}

		// Fechar ao clicar no botão delete
		if ($imovelFinNotifClose.length) {
			$imovelFinNotifClose.on('click', function () {
				clearImovelFinanciamentoNotification();
			});
		}



		// FINANCING - VALIDATE DOWN PAYMENT AND CALCULATE

		function validateImovelFinanciamentoEntrada() {
			const $input = $('#financiamento-entrada');
			const valorImovel = parseFloat($('#financiamento-valor-imovel').val());

			// Parse value from formatted currency (remove R$, dots and replace comma with dot)
			let valorEntrada = $input.val().replace(/[R$\s]/g, '').replace(/\./g, '').replace(',', '.');
			valorEntrada = parseFloat(valorEntrada) || 0;

			// Validate: minimum 5% of property value
			const minEntrada = valorImovel * 0.05;

			if (valorEntrada < minEntrada) {
				valorEntrada = minEntrada;
				$input.val(formatCurrency(valorEntrada));
				showImovelFinanciamentoNotification(`O valor mínimo de entrada é 5% do valor do imóvel: R$ ${formatCurrency(minEntrada)}`, 'warning');
				return { isValid: false, valorEntrada: valorEntrada };
			}

			// Validate: cannot exceed property value
			if (valorEntrada > valorImovel) {
				valorEntrada = valorImovel;
				$input.val(formatCurrency(valorEntrada));
				showImovelFinanciamentoNotification(`O valor da entrada não pode ser maior que o valor do imóvel: R$ ${formatCurrency(valorImovel)}`, 'warning');
				return { isValid: false, valorEntrada: valorEntrada };
			}

			return { isValid: true, valorEntrada: valorEntrada };
		}

		$('#financiamento-entrada').on('blur', function() {
			const result = validateImovelFinanciamentoEntrada();

			$('#financiamento-entrada').val(formatCurrency(result.valorEntrada));

			const valorImovel = parseFloat($('#financiamento-valor-imovel').val());
			const valorFinanciar = valorImovel - result.valorEntrada;
			$('#financiamento-valor-financiar').text('R$ ' + formatCurrency(valorFinanciar));
		});




		// FUNCTION TO SWITCH TABS IN MODAL
		function switchModalTabGallery(tabName) {
			$('.modal-fullscreen.gallery .tabs-modal .tab').removeClass('is-active');
			$(`.modal-fullscreen.gallery .tabs-modal .tab[data-tab="${tabName}"]`).addClass('is-active');
			$('.modal-fullscreen.gallery .tab-content').hide().removeClass('is-active');
			const $targetTab = $(`.modal-fullscreen.gallery .tab-${tabName}`);
			$targetTab.fadeIn(300, function() {
				if (tabName === 'map' && typeof initMapImovelGallery === 'function') {
					initMapImovelGallery();
				}

				if (typeof google !== 'undefined' && google.maps && typeof resizeImovelGalleryMap === 'function') {
					setTimeout(function() {
						resizeImovelGalleryMap();
					}, 80);
				}
			}).addClass('is-active');

		}

		let _modalScrollLockY = 0;

		function openImovelModal($modal) {
			$('#imovel-modals-overlay').addClass('is-active').attr('aria-hidden', 'false');
			$modal.addClass('is-active');
			// Scroll-lock compatível com iOS Safari
			_modalScrollLockY = window.scrollY || window.pageYOffset;
			document.body.style.top = '-' + _modalScrollLockY + 'px';
			document.body.classList.add('is-modal-fullscreen-open');
		}
		window.openImovelModal = openImovelModal;

		function closeImovelModal($modal) {
			$modal.removeClass('is-active');

			if (!$('.modal-fullscreen.is-active').length) {
				$('#imovel-modals-overlay').removeClass('is-active').attr('aria-hidden', 'true');
				// Restaurar scroll ao fechar o último modal
				document.body.classList.remove('is-modal-fullscreen-open');
				document.body.style.top = '';
				window.scrollTo(0, _modalScrollLockY);
			}
		}
		window.closeImovelModal = closeImovelModal;


		// MODAL GALLERY - TABS (GALLERY / MAP)
		$('.modal-fullscreen.gallery .tabs-modal .tab').on('click', function(e) {
			e.preventDefault();
			const tabTarget = $(this).data('tab');
			switchModalTabGallery(tabTarget);
		});


		// SHOW MODAL GALLERY - Opens with gallery tab
		$('.btn-open-modal-gallery').on('click', function(e) {
			e.preventDefault();
			openImovelModal($('.modal-fullscreen.gallery'));
			switchModalTabGallery('gallery');
		});

		// SHOW MODAL MAP - Opens with map tab
		$('.btn-open-modal-map').on('click', function(e) {
			e.preventDefault();
			openImovelModal($('.modal-fullscreen.gallery'));
			switchModalTabGallery('map');
		});

		// CLOSE MODAL GALLERY
		$('.modal-fullscreen.gallery .bt-close-modal').on('click', function() {
			closeImovelModal($('.modal-fullscreen.gallery'));
		});


		// CLOSE MODAL PROXIMIDADES
		$('.modal-fullscreen.proximidades .bt-close-modal').on('click', function() {
			if (typeof closeProximidadesModal === 'function') {
				closeProximidadesModal();
			} else {
				closeImovelModal($('.modal-fullscreen.proximidades'));
			}
		});

		$('#imovel-modals-overlay').on('click', function() {
			closeImovelModal($('.modal-fullscreen.gallery'));
			if (typeof closeProximidadesModal === 'function') {
				closeProximidadesModal();
			} else {
				closeImovelModal($('.modal-fullscreen.proximidades'));
			}
		});


		
		// SEND FORM INTERESSE
		$('.form-interesse').submit(function(e) {
			e.preventDefault();
			sendForm(this, 'send-interesse.php').catch(console.error);
		});


		const LEAD_FORM_STORAGE_KEY = 'imovelLeadFormData';

		function getLeadFormData() {
			try {
				const raw = sessionStorage.getItem(LEAD_FORM_STORAGE_KEY);
				if (!raw) {
					return { nome: '', email: '', telefone: '' };
				}

				const parsed = JSON.parse(raw);
				return {
					nome: String(parsed.nome || '').trim(),
					email: String(parsed.email || '').trim(),
					telefone: String(parsed.telefone || '').trim()
				};
			} catch (error) {
				return { nome: '', email: '', telefone: '' };
			}
		}

		function saveLeadFormData(data) {
			const normalized = {
				nome: String(data.nome || '').trim(),
				email: String(data.email || '').trim(),
				telefone: String(data.telefone || '').trim()
			};

			try {
				sessionStorage.setItem(LEAD_FORM_STORAGE_KEY, JSON.stringify(normalized));
			} catch (error) {
				// Ignore storage failures (private mode, blocked storage, etc.)
			}
		}

		function getLeadFieldValue(fieldName) {
			const $field = $(`input[name="${fieldName}"]`).filter(':visible').first();
			if ($field.length) {
				return String($field.val() || '').trim();
			}

			return String($(`input[name="${fieldName}"]`).first().val() || '').trim();
		}

		function preloadLeadDataFromPage() {
			const existingData = getLeadFormData();
			const fallbackData = {
				nome: existingData.nome || getLeadFieldValue('nome'),
				email: existingData.email || getLeadFieldValue('email'),
				telefone: existingData.telefone || getLeadFieldValue('telefone')
			};

			saveLeadFormData(fallbackData);
		}

		function syncLeadDataToForms() {
			const data = getLeadFormData();

			if (data.nome) {
				$('input[name="nome"]').each(function() {
					if (!String($(this).val() || '').trim()) {
						$(this).val(data.nome);
					}
				});
			}

			if (data.email) {
				$('input[name="email"]').each(function() {
					if (!String($(this).val() || '').trim()) {
						$(this).val(data.email);
					}
				});
			}

			if (data.telefone) {
				$('input[name="telefone"]').each(function() {
					if (!String($(this).val() || '').trim()) {
						$(this).val(data.telefone);
					}
				});
			}
		}

		function bindLeadDataStorage() {
			$(document).on('input change blur', 'input[name="nome"], input[name="email"], input[name="telefone"]', function() {
				const data = getLeadFormData();
				const fieldName = String($(this).attr('name') || '').trim();
				const fieldValue = String($(this).val() || '').trim();

				if (fieldName === 'nome') {
					data.nome = fieldValue;
				}
				if (fieldName === 'email') {
					data.email = fieldValue;
				}
				if (fieldName === 'telefone') {
					data.telefone = fieldValue;
				}

				saveLeadFormData(data);
			});
		}

		function clearLeadDataOnLeave() {
			$(window).on('pagehide beforeunload', function() {
				try {
					sessionStorage.removeItem(LEAD_FORM_STORAGE_KEY);
				} catch (error) {
					// Ignore storage failures
				}
			});
		}

		/**
		 * Aplica (ou reaplica) a máscara de telefone em todos os campos .telefone.
		 * Necessário porque syncLeadDataToForms() preenche valores via .val()
		 * após a máscara já ter sido aplicada no DOM ready, e o plugin jQuery Mask
		 * não formata automaticamente valores setados programaticamente.
		 * Também usado ao abrir modais Fancybox com campos de telefone.
		 */
		function applyPhoneMask() {
			if (typeof $.fn.mask === 'function') {
				$('.telefone').mask('(99) 99999-9999');
			}
		}

		preloadLeadDataFromPage();
		syncLeadDataToForms();
		applyPhoneMask();
		bindLeadDataStorage();
		clearLeadDataOnLeave();


		function toggleDenunciaFields(showFields) {
			const $fields = $('#finalizacao-denuncia-fields');
			const $motivo = $('#finalizacao-denuncia-motivo');
			const $descricao = $('#finalizacao-denuncia-descricao');

			if (showFields) {
				$fields.removeClass('is-hidden');
				$motivo.prop('required', true);
				$descricao.prop('required', true);
				return;
			}

			$fields.addClass('is-hidden');
			$motivo.prop('required', false).val('');
			$descricao.prop('required', false).val('');
		}

		function clearFinalizacaoTelefoneError() {
			$('#modal-finalizacao .form-phone-error').addClass('is-hidden').text('');
		}


		// SEND FORM DUVIDAS - Interceptar e abrir modal de finalização
		$('.form-duvidas').submit(function(e) {
			e.preventDefault();
			syncLeadDataToForms();
			
			const pergunta = $(this).find('[name="pergunta"]').val();
			
			// Preencher modal de finalização
			$('#finalizacao-txt-modal').text('O anunciante será informado sobre suas dúvidas.');
			$('#finalizacao-btn-enviar').text('Enviar perguntas');

			$('#finalizacao-mensagem').val(pergunta);
			$('#finalizacao-origem').val('duvidas');
			$('#finalizacao-dados-adicionais').val('');
			toggleDenunciaFields(false);
			clearFinalizacaoTelefoneError();
			
			// Abrir modal
			Fancybox.show([{ src: '#modal-finalizacao', type: 'inline' }], { autoFocus: false });
			setTimeout(() => { const el = document.activeElement; el && el.blur(); }, 50);
			setTimeout(applyPhoneMask, 100);
		});


		// SEND FORM FINANCIAMENTO - Interceptar e abrir modal de finalização
		$('.form-financiamento').submit(function(e) {
			e.preventDefault();
			syncLeadDataToForms();

			// Validar entrada antes de abrir o modal
			var entradaValidation = validateImovelFinanciamentoEntrada();
			if (!entradaValidation.isValid) {
				return;
			}

			// Atualiza campo e valor a financiar com o valor validado
			$('#financiamento-entrada').val(formatCurrency(entradaValidation.valorEntrada));
			var valorImovelNum = parseFloat($('#financiamento-valor-imovel').val());
			var valorFinanciarNum = valorImovelNum - entradaValidation.valorEntrada;
			$('#financiamento-valor-financiar').text('R$ ' + formatCurrency(valorFinanciarNum));
			
			function parseMoneyValue(value) {
				const raw = String(value || '').replace(/R\$\s?/g, '').trim();

				if (raw === '') {
					return 0;
				}

				if (raw.includes(',')) {
					return parseFloat(raw.replace(/\./g, '').replace(',', '.')) || 0;
				}

				const lastPart = raw.split('.').pop() || '';
				if (raw.includes('.') && lastPart.length === 3) {
					return parseFloat(raw.replace(/\./g, '')) || 0;
				}

				return parseFloat(raw) || 0;
			}

			const valorImovel = formatCurrency(Math.round(parseMoneyValue($('#financiamento-valor-imovel').val())));
			const valorEntrada = formatCurrency(Math.round(parseMoneyValue($('#financiamento-entrada').val())));
			const valorFinanciar = formatCurrency(Math.round(parseMoneyValue($('#financiamento-valor-financiar').text())));
			const prazoAnos = $('#financiamento-prazo-anos').val();
			
			const dadosFinanciamento = {
				valorImovel: valorImovel,
				valorEntrada: valorEntrada,
				valorFinanciar: valorFinanciar,
				prazoAnos: prazoAnos
			};
			
			const mensagem = `Simulação de Financiamento\nValor do imóvel: R$ ${valorImovel}\nEntrada: R$ ${valorEntrada}\nValor a financiar: R$ ${valorFinanciar}\nPrazo: ${prazoAnos} anos`;
			
			// Preencher modal de finalização
			$('#finalizacao-txt-modal').text('O anunciante será informado sobre seu interesse em financiamento para que ele possa buscar as melhores condições.');
			$('#finalizacao-btn-enviar').text('Continuar e ver parcelas');

			$('#finalizacao-mensagem').val(mensagem);
			$('#finalizacao-origem').val('financiamento');
			$('#finalizacao-dados-adicionais').val(JSON.stringify(dadosFinanciamento));
			toggleDenunciaFields(false);
			clearFinalizacaoTelefoneError();
			
			// Abrir modal
			Fancybox.show([{ src: '#modal-finalizacao', type: 'inline' }], { autoFocus: false });
			setTimeout(() => { const el = document.activeElement; el && el.blur(); }, 50);
			setTimeout(applyPhoneMask, 100);
		});


		// BTN DENUNCIAR - Abrir modal de finalização
		$('.btn-denunciar').on('click', function(e) {
			e.preventDefault();
			syncLeadDataToForms();
			
			// Preencher modal de finalização
			$('#finalizacao-txt-modal').text('Encontrou alguma irregularidade neste anúncio? Nos informe para que possamos tomar as providências necessárias.');
			$('#finalizacao-btn-enviar').text('Enviar denúncia');

			$('#finalizacao-mensagem').val('Denúncia de anúncio');
			$('#finalizacao-origem').val('denuncia');
			$('#finalizacao-dados-adicionais').val('');
			toggleDenunciaFields(true);
			clearFinalizacaoTelefoneError();
			
			// Abrir modal
			Fancybox.show([{ src: '#modal-finalizacao', type: 'inline' }], { autoFocus: false });
			setTimeout(() => { const el = document.activeElement; el && el.blur(); }, 50);
			setTimeout(applyPhoneMask, 100);
		});


		// BTN WHATSAPP - Abrir modal de finalização com dados para WhatsApp
		$('.bt-open-modal-whatsapp').on('click', function(e) {
			e.preventDefault();
			syncLeadDataToForms();

			// Preencher modal de finalização
			$('#finalizacao-txt-modal').html('Informe seus dados para conversar pelo <span class="color-green has-text-weight-bold"><i class="fa fa-whatsapp"></i> WhatsApp</span>');
			$('#finalizacao-btn-enviar').text('Iniciar conversa pelo WhatsApp');

			$('#finalizacao-mensagem').val('');
			$('#finalizacao-origem').val('whatsapp');
			$('#finalizacao-dados-adicionais').val('');
			toggleDenunciaFields(false);
			clearFinalizacaoTelefoneError();
			
			// Abrir modal
			Fancybox.show([{ src: '#modal-finalizacao', type: 'inline' }], { autoFocus: false });
			setTimeout(() => { const el = document.activeElement; el && el.blur(); }, 50);
			setTimeout(applyPhoneMask, 100);
		});


		// SEND FORM FINALIZACAO - Switch para escolher destino
		$('.form-finalizacao').submit(function(e) {
			e.preventDefault();
			
			const $form  = $(this);
			const origem = $('#finalizacao-origem').val();
			const $formInteresse = $('.form-interesse').first();

			const whatsappData = {
				nome: String($form.find('[name="nome"]').val() || $formInteresse.find('[name="nome"]').val() || '').trim(),
				construtoraFone: String($('#construtora_fone').val() || $formInteresse.find('[name="construtora_fone"]').val() || '').trim(),
				imovelId: String($formInteresse.find('[name="id_imovel"]').val() || '').trim(),
				pageUrl: window.location.href
			};

			if (origem === 'denuncia') {
				const motivoDenuncia = String($('#finalizacao-denuncia-motivo').val() || '').trim();
				const descricaoDenuncia = String($('#finalizacao-denuncia-descricao').val() || '').trim();

				if (!motivoDenuncia || !descricaoDenuncia) {
					msgAlert('Selecione o problema no anúncio e descreva a denúncia.', 'warning');
					return;
				}

				$('#finalizacao-mensagem').val(`Problema no anúncio: ${motivoDenuncia}\nDescrição: ${descricaoDenuncia}`);
			}

			
			// Switch para escolher endpoint baseado na origem
			let endpoint = '';
			switch(origem) {
				case 'duvidas'		: endpoint = 'send-duvidas.php'; 		break;
				case 'financiamento': endpoint = 'send-imovel-financiamento.php'; 	break;
				case 'denuncia'		: endpoint = 'send-denuncia.php';  		break;
				case 'whatsapp'		: endpoint = 'send-interesse.php';		break;
				default				: endpoint = 'send-interesse.php';
			}

			
			
			// ─── WHATSAPP: abre imediatamente, AJAX em paralelo ───
			if (origem === 'whatsapp') {
				if (typeof isValidTelefoneField === 'function' && !isValidTelefoneField(this)) {
					return;
				}

				const nome 		 = whatsappData.nome;
				const imovelId 	 = whatsappData.imovelId;
				const pageUrl 	 = whatsappData.pageUrl;
				const construtoraFone = whatsappData.construtoraFone;

				if (!nome || !construtoraFone || !imovelId) {
					msgAlert('Não foi possível abrir o WhatsApp. Verifique nome e dados do imóvel.', 'warning');
					return;
				}

				const codigoImovel    = String(imovelId).padStart(4, '0');
				const mensagemWhats   = `Olá, me chamo ${nome} e tenho interesse neste imóvel que vi no Direto na Planta. Obrigado!!\n${pageUrl}\nDireto na Planta - ID: #${codigoImovel}`;
				const mensagemCodificada = encodeURIComponent(mensagemWhats);
				const telefoneLimpo   = construtoraFone.replace(/\D/g, '');

				if (!telefoneLimpo) {
					msgAlert('Número de WhatsApp da construtora não encontrado.', 'warning');
					return;
				}

				const urlWhatsApp = `https://wa.me/${telefoneLimpo}?text=${mensagemCodificada}`;
				const ua = navigator.userAgent.toLowerCase();
				const isMobile = /android|iphone|ipad|ipod/i.test(ua);

				// ── MOBILE: <a> click simulado → Universal Link confiável ──
				// window.location.href nem sempre é tratado como gesto do
				// usuário para Universal Links no iOS, fazendo o Safari mostrar
				// o prompt "Abrir no WhatsApp?" repetidamente.
				// Criar um <a> e programar o click é tratado como interação
				// direta do usuário, eliminando o prompt (mesmo comportamento
				// do VivaReal, Chaves na Mão e outros portais).
				if (isMobile) {
					const link = document.createElement('a');
					link.href = urlWhatsApp;
					link.rel = 'noopener noreferrer';
					document.body.appendChild(link);
					link.click();
					document.body.removeChild(link);
				}

				// ── DESKTOP: window.open (sempre funcionou bem) ──
				else {
					const whatsappPopup = window.open(urlWhatsApp, '_blank');
					if (!whatsappPopup || whatsappPopup.closed) {
						window.location.href = urlWhatsApp;
					}
				}

				// Envia o lead em background (não bloqueia a abertura)
				sendForm(this, endpoint)
					.then(() => {
						Fancybox.close();
						$form[0].reset();
						toggleDenunciaFields(false);
					})
					.catch(console.error);

				return;
			}

			// ─── DEMAIS ORIGENS: comportamento padrão (aguarda AJAX) ───
			sendForm(this, endpoint)
				.then(() => {
					// Close fancybox on success
					Fancybox.close();
					$form[0].reset();

					// Limpar também os forms originais
					if ($('.form-duvidas')[0]) {
						$('.form-duvidas')[0].reset();
					}
					if ($('.form-financiamento')[0]) {
						$('.form-financiamento')[0].reset();
					}

					toggleDenunciaFields(false);
				})
				.catch(console.error);

		});

		
	});

})(window.jQuery);
