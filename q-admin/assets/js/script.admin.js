
const time_out_alert = 4000;

function showNotify(text, icon='success') {

	Swal.fire({
		toast: true,
		position: 'top-end',
		icon: icon,
		title: text,
		showConfirmButton: false,
		showCloseButton: true,
		timer: time_out_alert,
		hideClass: {
			popup: 'animation_out_right animated'
		}
	});

}


function loginExpired() {

	showNotify('A sessão expirou. Faça o login no sistema.', 'error', 3000);
	
	let urlFull  	= window.location.href;
	let onlyPage 	= urlFull.replace(HTTP_GESTOR, '');
	let encodePage 	= btoa(onlyPage);

	setTimeout(function(){ window.location.href = HTTP_GESTOR+"login.php?redirect="+encodePage; }, 4000);
}


(function($){
	$(document).ready(function() {

		// DELETAR
		$('button[name="delete"], a.deletar').click(function(e)
		{	
			e.preventDefault();

	        var target = $(this);
	        var href = null;
	        var form = null;

	        if (target.is("a")) href = target.attr("href");
	        else if (target.is("button:submit")) form = target.closest("form");
	        else if (target.is("button")) href = target.attr("href") || target.attr("value");


	        Swal.fire({
	            title: 'Atenção?',
				text: "Você realmente deseja excluir?",
	            icon: 'warning',
	            showCancelButton: true,
				confirmButtonColor: '#37ba6b',
				confirmButtonText: 'Sim',
				cancelButtonText: 'Não',
				cancelButtonColor: '#d9534f',
				focusconfirm: true,
			}).then((result) => {
				if (result.value)
				{
					if (href){
						window.location.href = href;
					}
	            	else if (form){
	            		form.submit();
	            	}
	            }else{
	            	return false;
	            }
			});
		});

		// MENU CURRENT CONTROL
		$('#sidebar nav ul li').hover(
			function() {
				$(this).addClass('current');
			}, function() {
				$(this).removeClass('current');
			}
		);

		var url			= $(location).attr('href');
		var pageID		= url.split('/').slice(-1)[0];
		var fullPage	= pageID.split('?').slice(0)[0];
		var page		= fullPage.split('-').slice(0)[1];
		if (page) var father = page.split('.').slice(0)[0];

		// $('#sidebar nav ul li a').each(function()
		// {
		// 	var href = $(this).attr('href');
		// 	if ( ('list-'+father+'.php') == href) {
		// 		$(this).parent().addClass('active');
		// 		$(this).parent().parent().parent().addClass('active');
		// 	} else if ( ('list-'+father+'s.php') == href) {
		// 		$(this).parent().parent().parent().addClass('active');
		// 		if (father == 'categoria') {
		// 			$(this).parent().addClass('active');
		// 		}
		// 	} else if ( href == fullPage ) {
		// 		$(this).parent().addClass('active');
		// 	}
		// });

		// SUB MENU CONTROL
		$('#sidebar nav ul li a').each(function()
		{
			if ( $(this).hasClass('dropdown') )
			{
				$(this).click(function() {
					$(this).next().slideToggle('fast');
					$(this).parent().toggleClass('active');
				});

				$(this).next().children().each(function(index, el) {
					if ( $(this).hasClass('active') ) {
						$(this).parent().css('display', 'block');
					}
				});
			}
		});
		

		$( ".showMenu" ).click( function(e) {
			e.preventDefault();

			if( $(this).hasClass('closed') )
			{
				$(this).removeClass('closed');
				$("#sidebar").removeClass('closed');
				$("#main").removeClass('expand');

				$("#sidebar .titulo-menu").delay(400).fadeIn(300);
			}else{
				$(this).addClass('closed');
				$("#sidebar").addClass('closed');
				$("#main").addClass('expand');

				$("#sidebar .titulo-menu").hide(300);
				$("#sidebar ul ul").hide(300);
			}
		});

		// ALERT OUTS
		$('.alert').hide();

		// TABLE SORT
		$('table').tablesorter({
			sortReset: true,
			sortRestart: true
		}); 

		// DISABLE TABS ALERTS
		$( ".nav-tabs .disable" ).click( () => {
			showNotify('Salve primeiro para depois editar esta aba.', 'warning');
		});

		// CLOSE BUTTON
		$('.alert button.close').click( (e) => {
			e.preventDefault();
			$(this).parent().fadeOut();
		});

		// DELETAR
		$("a.delete").click( () => {
			if(confirm('Você realmente deseja excluir?')) return true;
			else return false;	
		});

		// DATEPICKER
		$(".datepicker").datepicker({
			defaultDate: +7,
			dateFormat: 'dd/mm/yy',
			changeMonth: true,
			changeYear: true,
			dayNames: ['Domingo','Segunda','Terça','Quarta','Quinta','Sexta','Sábado','Domingo'],
			dayNamesMin: ['D','S','T','Q','Q','S','S','D'],
			dayNamesShort: ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb','Dom'],
			monthNames: ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'],
			monthNamesShort: ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez']
		});

		
		// GERAR PERMALINK
		$("#titulo").change(function(){
			thisValue = $(this).val();

			if (thisValue) {
				$.getJSON(HTTP_GESTOR + 'ajax/ajax-clear-string.php',{string: thisValue, tabela: $('input[id="tabela"]').val(), lang: ''} ,function(value) {
					if(value.error == 'false') $("#permalink").val(value.string);
				});
			}
		});


		$("#titulo_pt").change(function(){
			thisValue = $(this).val();

			if (thisValue) {
				$.getJSON(HTTP_GESTOR + 'ajax/ajax-clear-string.php',{string: thisValue, tabela: $('input[id="tabela"]').val(), lang: 'pt'} ,function(value) {
					if(value.error == 'false') $("#permalink_pt").val(value.string);
				});
			}
		});



		// SELECT ESTADO/CIDADE
		$('form #estado').change(function(){
			var valueState = $(this).val();
			$.ajax({
				type: "POST",
				url: HTTP_GESTOR +"ajax/ajax-cidades.php",
				data: "estado="+valueState,
				beforeSend: function() {
					$("form #cidade").empty();
					$("form #cidade").html('<option>Carregando, aguarde...</option>');
				},
				success: function(txt) {
					$("form #cidade").empty();
					$("form #cidade").html(txt);
				},
				error: function(txt) {
					$("form #cidade").html('<option value="">Selecione</option>');
					alert('Desculpe, houve um erro interno.');
				}
			});
		});






		// ACTIVE THEME DARK
		function applyThemeState(isDark) {
			$('html').toggleClass('theme-dark', isDark);
			$('body').toggleClass('theme-dark', isDark);
			$('html').attr('data-theme', isDark ? 'dark' : 'light');
			$('body').attr('data-theme', isDark ? 'dark' : 'light');
			$('.toggle-theme').toggleClass('is-dark-active', isDark);
			$('.toggle-theme').find('.fa').toggleClass('fa-sun-o', isDark);
			$('.toggle-theme').find('.fa').toggleClass('fa-moon-o', !isDark);
		}

		if (localStorage.theme == "dark")
		{
			applyThemeState(true);
		}
		
		$('.toggle-theme').click( () => {
			var isDarkNow = !$('html').hasClass('theme-dark');
			localStorage.setItem('theme', isDarkNow ? 'dark' : 'light');
			applyThemeState(isDarkNow);
			// console.log(localStorage.theme);
		});



		// FIXED BAR BUTTONS
		$(window).scroll(function()
		{
			if( $('form #buttons').length > 0 )
			{
				if( $(window).scrollTop() > 105 ){
		   			$('#buttons').addClass('is-fixed');
		   			$('.page-header').addClass('is-mb');
				}else{
					$('#buttons').removeClass('is-fixed');
					$('.page-header').removeClass('is-mb');
				}
			}
		});



		// SELECIONAR TODOS REGISTROS
		$('input#select-all').change(function() {
			var checkboxes = $('.table').find('.input-check-table:checkbox');

			if ( $(this).prop('checked') )
			{
				$('.table').find('tr').addClass('checked');
				checkboxes.prop('checked', true);
				checkboxes.addClass('checked');
			} else {
				$('.table').find('tr').removeClass('checked');
				checkboxes.prop('checked', false);
				checkboxes.removeClass('checked');
			}
		});




		// MARCAR LINHA AO SELECIONAR CHECKBOX
		$('.input-check-table').change(function() {
			if ( $(this).prop('checked') )
			{
				$(this).addClass('checked');
			} else {
				$(this).removeClass('checked');
			}
		});






		// DELETAR SELECIONADOS
		$('.deletar-check').on('click', function(e)
		{
			e.preventDefault();

			let $checked = $('.table .input-check-table:checked');
			let checkeds = $checked.length;
			let tabela	 = $('.table').attr('data-table');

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
					focusCancel: true,
				}).then(async (result) => {
					if (!result.value) return false;

					let successes = 0;
					let failures  = 0;
					let promises  = [];

					$checked.each(function() {
						let thisElement = $(this);
						let thisID = thisElement.val();

						// Cria uma promise que resolve quando a requisição terminar
						let p = new Promise((resolve) => {
							// anima a linha antes da requisição
							thisElement.parents('tr').animate({opacity: 0}, 'fast', function() {
								$.ajax({
									type: "POST",
									url: HTTP_GESTOR + "ajax/ajax-delete-check.php",
									data: { id: thisID, tabela: tabela },
									dataType: 'json'
								}).done(function(response) {
									if (response && response.error == 'false') {
										thisElement.parents('tr').remove();
										successes++;
										resolve({ ok: true });
									} else {
										// restaura a opacidade da linha em caso de falha
										thisElement.parents('tr').animate({opacity: 1}, 'fast');
										failures++;
										resolve({ ok: false, code: response && response.code ? response.code : null });
									}
								}).fail(function() {
									thisElement.parents('tr').animate({opacity: 1}, 'fast');
									failures++;
									resolve({ ok: false });
								});
							});
						});

						promises.push(p);
					});

					// Aguarda todas as requisições terminarem
					await Promise.all(promises);

					// Desmarca o select-all
					$('input#select-all').prop('checked', false);

					// Mostra apenas uma notificação agregada
					if (successes > 0 && failures === 0) {
						showNotify('Registro(s) excluído(s) com sucesso!');
					} else if (successes > 0 && failures > 0) {
						showNotify(successes + ' excluído(s). ' + failures + ' não foi(ram) excluído(s).', 'warning');
					} else {
						showNotify('Não possível excluir o(s) registro(s)!', 'error');
					}
				});
			}
			else
			{
				showNotify('Nenhum item selecionado.', 'warning');
			}
		});




		// CHECK STATUS LIST TABLE
		$('.ckeck-status-list-table').on('click', function(e)
		{
			let ID    = $(this).data('id');
			let table = $('.table').attr('data-table');

			if ( $(this).prop('checked') )
			{
				new_value = 1;
			} else {
				new_value = 0;
			}

			$.ajax({
				type: "POST",
				url: HTTP_GESTOR + "ajax/ajax-update-status.php",
				data: { id: ID, table: table, value: new_value },
				dataType: 'json',
				success: function(response) {
					if( response.error == 'false' )
					{
						if(response.value == 1){
							showNotify('Registro ativado com sucesso!');
						}else{
							showNotify('Registro desativado com sucesso!');
						}
					}else{
						showNotify('Não possível salvar o registro!', 'error');
					}
				},
				error: function(txt) {
					showNotify('Não possível salvar o registro!', 'error');
				}
			});

		});

		

	});

})(window.jQuery);



function delay(ms) {
	return new Promise(resolve => setTimeout(resolve, ms));
}

async function createGraphic(obj, data, type='doughnut', legend=true) {
	await delay(1000);

	let colorScale;
	let colorGrid;

	if(localStorage.theme == 'dark')
	{
		colorScale = '#BBB';
		colorGrid  = 'rgba(255,255,255,0.10)';
	}else{
		colorScale = '#555';
		colorGrid  = '#EEE';
	}

	if(type=='doughnut')
	{
		colorGrid  = 'rgba(0,0,0,0)';
		colorScale = 'rgba(0,0,0,0)';
	}
		


	new Chart(obj, {
    	type: type,
    	data: data,
    	options: {

			cutout: '75%',

	        plugins: {
	            legend: {
	                display: legend,
	                labels: {
	                    color: 'rgb(196, 196, 224)',
	                    padding: 20,
	                },
	                position: 'bottom',
	            },
	        },
	        animation: {
	        	duration: 3000
	        },
	        scales: {
		        x: {
			        ticks: {
			        	color: colorScale,
			        },
			        grid: {
			        	color: colorGrid,
			        },
					border: {
				        display: false
        			}
			    },
			    y: {
			        ticks: {
			        	color: colorScale,
			        },
			        grid: {
			        	color: colorGrid,
			        },
					border: {
				        display: false  // <-- remove a borda do eixo X
        			}
			    }
		    },
	    }
  	});

}