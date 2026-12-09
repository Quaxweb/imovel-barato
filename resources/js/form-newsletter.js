jQuery(document).ready(function($)
{

    // BUTTON NEXT STEP

    $('.section-newsletter .box-form .btn-next').on('click', function () {
        let valid = true;
    
        $('.section-newsletter .box-form .step-1 input').removeClass('required');
    
        $('.step-1 input').each(function () {
            if ($(this).val().trim() === '') {
                $(this).addClass('required');
                valid = false;
            }
        });

        // Validação de e-mail (formato)
        const email = $('.section-newsletter .box-form .step-1 input[type="email"]').val().trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      
        if (email && !emailRegex.test(email)) {
            $('.section-newsletter .box-form .step-1 input[type="email"]').addClass('required');
            valid = false;
        }

        if (valid)
        {
            $('.section-newsletter .box-form .step-1').fadeOut(300, function () {
                $(this).removeClass('is-active');
        
                $('.section-newsletter .box-form .step-2').addClass('is-active');
                $('.section-newsletter .header-form .st-2').removeClass('is-gray color-root');
            });
        }
    });


    // BTN CHECK OPTION GROUP

    $('.section-newsletter .option-group .bt').on('click', function () {
        const value = $(this).data('value');
        const group = $(this).closest('.option-group');
        const targetInput = group.data('target');
    
        group.find('.bt').removeClass('is-selected');
        $(this).addClass('is-selected');
    
        $(targetInput).val(value);
    
        group.removeClass('invalid-group');
    });



    // SUBMIT FORM

    $('.section-newsletter #form-newsletter').submit(function(e) {

        let valid = true;
    
        $('.option-group').each(function () {
            const inputSelector = $(this).data('target');
            const value = $(inputSelector).val();
        
            if (!value) {
                $(this).addClass('invalid-group');
                valid = false;
            }
        });
    
        if (!valid) {
            e.preventDefault();
        }
        else{

            e.preventDefault();

            sendForm(this, 'send-newsletter.php')
                .then(function(data) {

                    $('.section-newsletter .option-group .bt').removeClass('is-selected');
                    $('.section-newsletter .option-group').removeClass('invalid-group');

                    $('.section-newsletter .box-form .step-1 input').removeClass('required');
                    $('.section-newsletter .box-form .step-1').addClass('is-active').fadeIn();

                    $('.section-newsletter .box-form .step-2').removeClass('is-active');
                    $('.section-newsletter .header-form .st-2').addClass('is-gray color-root');

                    $('input[type="hidden"]').val('');

                })
                .catch(function(error) {});

        }

    });






    

    // AUTOCOMPLETE DE CIDADES COM AJAX

    let selectedIndex = -1;
    let ajaxRequest   = null;

    // Input de cidade
    $('#cidade-input').on('input', function() {
        const query = $(this).val().trim();
        const $results = $('#cidade-results');
        
        if (query.length < 2) {
            $results.empty().removeClass('active');
            selectedIndex = -1;
            
            // Cancelar requisição anterior se existir
            if (ajaxRequest) {
                ajaxRequest.abort();
            }
            return;
        }

        // Cancelar requisição anterior
        if (ajaxRequest) {
            ajaxRequest.abort();
        }

        // Mostrar loading
        $results.html('<li style="cursor: default; color: #999;">Carregando...</li>').addClass('active');

        let __URL = HTTP + '/app/Http/services/get-cidades-full.php';

        // Fazer requisição AJAX
        ajaxRequest = $.ajax({
            url: __URL,
            method: 'POST',
            data: { q: query },
            dataType: 'json',
            success: function(cidades) {
                if (cidades.length > 0) {
                    const html = cidades
                        .map(item => `<li data-cidade="${item.cidade}" data-estado="${item.estado}">
                            ${item.cidade} - ${item.estado}
                        </li>`)
                        .join('');
                    $results.html(html).addClass('active');
                    selectedIndex = -1;
                } else {
                    $results.html('<li style="cursor: default; color: #999;">Nenhuma cidade encontrada</li>').addClass('active');
                }
            },
            error: function(xhr) {
                if (xhr.statusText !== 'abort') {
                    $results.html('<li style="cursor: default; color: #999;">Erro ao buscar cidades</li>').addClass('active');
                }
            }
        });
    });

    // Selecionar cidade ao clicar
    $(document).on('click', '#cidade-results li[data-cidade]', function() {
        const cidade = $(this).data('cidade');
        const estado = $(this).data('estado');
        $('#cidade-input').val(`${cidade} - ${estado}`);
        $('#cidade-results').empty().removeClass('active');
        selectedIndex = -1;
    });

    // Navegação com teclado
    $('#cidade-input').on('keydown', function(e) {
        const $items = $('#cidade-results li[data-cidade]');
        
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            selectedIndex = Math.min(selectedIndex + 1, $items.length - 1);
            updateSelection($items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            selectedIndex = Math.max(selectedIndex - 1, -1);
            updateSelection($items);
        } else if (e.key === 'Enter' && selectedIndex >= 0) {
            e.preventDefault();
            $items.eq(selectedIndex).trigger('click');
        } else if (e.key === 'Escape') {
            $('#cidade-results').removeClass('active');
            selectedIndex = -1;
        }
    });

    function updateSelection($items) {
        $items.removeClass('selected');
        if (selectedIndex >= 0) {
            $items.eq(selectedIndex).addClass('selected');
            $items.eq(selectedIndex)[0].scrollIntoView({ block: 'nearest' });
        }
    }

    // Fechar ao clicar fora
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#cidade-input, #cidade-results').length) {
            $('#cidade-results').removeClass('active');
            selectedIndex = -1;
        }
    });

});