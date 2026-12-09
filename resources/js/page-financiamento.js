jQuery(document).ready(function($)
{


    // Format number (1.234)
    function formatCurrency(value) {
        return Math.round(value)
            .toString()
            .replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }



    // NOTIFICATION INLINE (substitui msgAlert / SweetAlert)

    var $formNotification      = $('#form-financiamento-notification');
    var $formNotificationText  = $formNotification.find('.form-financiamento-notification__content');
    var $formNotificationClose = $formNotification.find('.delete');
    var formNotificationTimer  = null;

    function clearFormNotification() {
        if (!$formNotification.length) return;

        if (formNotificationTimer) {
            clearTimeout(formNotificationTimer);
            formNotificationTimer = null;
        }

        $formNotification.addClass('is-hidden');
        $formNotification.removeClass('is-success is-warning is-danger is-info');
        $formNotificationText.text('');
    }

    function showFormNotification(message, type) {
        if (!$formNotification.length || !$formNotificationText.length) return;

        var normalizedType = (type || 'info').toString().toLowerCase();
        var className = 'is-info';

        if (normalizedType === 'success') {
            className = 'is-success';
        } else if (normalizedType === 'warning') {
            className = 'is-warning';
        } else if (normalizedType === 'error' || normalizedType === 'danger') {
            className = 'is-danger';
        }

        if (formNotificationTimer) {
            clearTimeout(formNotificationTimer);
            formNotificationTimer = null;
        }

        $formNotification.removeClass('is-hidden is-success is-warning is-danger is-info');
        $formNotification.addClass(className);
        $formNotificationText.text(String(message || ''));

        // Auto-hide após 6 segundos
        formNotificationTimer = setTimeout(function () {
            clearFormNotification();
        }, 15000);

        // Scroll suave até a notificação (compensa header fixo via scroll-margin-top CSS)
        $formNotification[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // Fechar ao clicar no botão delete
    if ($formNotificationClose.length) {
        $formNotificationClose.on('click', function () {
            clearFormNotification();
        });
    }



    // SET MASK

    $(".currency").maskMoney({
        prefix:"", 
        thousands:".",
        precision: 0,
    });

    $('.telefone').mask('(99) 99999-9999');
    $('#cpf').mask('999.999.999-99');
    $('#dt-nascimento').mask('00/00/0000');




    // FINANCING - SELECT INSTALLMENTS

    $('#form-financiamento .qtd-parcelas').on('click', function() {
        const $btn  = $(this);
        const value = $btn.data('value');

        $('#form-financiamento .qtd-parcelas').removeClass('is-active');

        $btn.addClass('is-active');

        $('#quantidade-parcelas').val(value);
    });


    // TOGGLE USAR FGTS
    $('#usar-fgts').on('change', function() {
        if ($(this).is(':checked')) {
            $('#valor-fgts').prop('disabled', false);
        } else {
            $('#valor-fgts').prop('disabled', true).val('');
        }
    });



    $('.btn-next-step-1').on('click', function () {
        
        let valorFgts = 0
        const valorTotal = parseFloat( $('#valor-total-imovel').val().replace(/\./g, '') );
        let valorEntrada = parseFloat( $('#valor-entrada').val().replace(/\./g, '') );
        const saldoFinanciamento = valorTotal - valorEntrada;

     
        // VALIDATE: valorEntrada cannot exceed imovel value
        if ( valorEntrada > valorTotal ) {
            valorEntrada = valorTotal;

            $('#valor-entrada').val( formatCurrency(valorEntrada) );

            showFormNotification(`O valor da entrada não pode ser maior que o valor do imóvel: R$ ${formatCurrency(valorTotal)}`, 'warning');
        }


        // VALIDATE: valorEntrada + valorFgts cannot exceed imovel value
        if( $('#usar-fgts').is(':checked') ){

            valorFgts = parseFloat( $('#valor-fgts').val().replace(/\./g, '') );

            if ( (valorEntrada + valorFgts) > valorTotal ) {
                const maxValorFgts = valorTotal - valorEntrada;
                valorFgts = maxValorFgts;

                $('#valor-fgts').val( formatCurrency(maxValorFgts) );

                showFormNotification(`A soma do valor da entrada com o valor do FGTS não pode ser maior que o valor do imóvel: R$ ${formatCurrency(valorTotal)}`, 'warning');
            }

            const novoSaldoFinanciamento = saldoFinanciamento - valorFgts;
            
            $('#saldo-financiamento-disabled').val( 'R$ ' + formatCurrency(novoSaldoFinanciamento) );
        }
        else {
            $('#saldo-financiamento-disabled').val( 'R$ ' + formatCurrency(saldoFinanciamento) );
        }

        const valorEntradaTotal = valorEntrada + valorFgts;

        $('#valor-entrada-disabled').val( 'R$ ' + formatCurrency(valorEntradaTotal) );
        $('#valor-imovel-disabled').val(  'R$ ' + $('#valor-total-imovel').val() );

    });








    // NAVEGAÇÃO ENTRE STEPS

    let currentStep  = 1;
    const totalSteps = $('#form-financiamento [class^="step-"]').length;

    // Função para validar campos do step atual
    function validateCurrentStep() {
        let isValid = true;
        const $currentStepDiv = $('#form-financiamento .step-' + currentStep);

        // Remove todas as classes .required primeiro
        $currentStepDiv.find('input').removeClass('required');

        // Valida inputs obrigatórios (exceto hidden e disabled)
        $currentStepDiv.find('input:not([type="hidden"]):not(:disabled)').each(function() {
            const $field = $(this);
            const value  = $field.val().trim();

            // Verifica se o campo está vazio
            if (value === '' || value === null) {
                $field.addClass('required');
                isValid = false;
            }
        });

        if (!isValid) {
            showFormNotification('Por favor, preencha todos os campos.', 'warning');
        }

        return isValid;
    }

    // Remove classe .required ao digitar
    $('#form-financiamento').on('input change', 'input', function() {
        $(this).removeClass('required');
    });

    // Função para atualizar o step
    function updateStep(stepNumber) {
        if (stepNumber < 1 || stepNumber > totalSteps) return;

        currentStep = stepNumber;

        $('#form-financiamento [class^="step-"]').removeClass('is-active');
        $('#form-financiamento .step-' + currentStep).addClass('is-active');

        $('.step-current').text(currentStep);
    }

    function focusFirstFieldOfStep(stepNumber) {
        const $step = $('#form-financiamento .step-' + stepNumber);

        if ($step.length === 0) {
            return;
        }

        const $firstField = $step.find('input:not([type="hidden"]):not(:disabled), select:not(:disabled), textarea:not(:disabled)').first();

        if ($firstField.length === 0) {
            return;
        }

        setTimeout(function() {
            $firstField.trigger('focus');
        }, 50);
    }

    // BUTTON NEXT STEP
    $('#form-financiamento').on('click', '.btn-next', function (e) {
        e.preventDefault();
        
        if( currentStep == '4' ){

            // Validação de e-mail (formato)
            const email = $('#form-financiamento .step-4 input[type="email"]').val().trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
            if (email && !emailRegex.test(email)) {
                $('#form-financiamento .step-4 input[type="email"]').addClass('required');
                showFormNotification('Por favor, insira um e-mail válido.', 'warning');
                return;
            }

        }


        // Valida antes de avançar
        if (validateCurrentStep()) {
            const nextStep = currentStep + 1;
            updateStep(nextStep);
            focusFirstFieldOfStep(nextStep);
        }
    });

    // BUTTON PREV STEP
    $('#form-financiamento').on('click', '.btn-prev', function (e) {
        e.preventDefault();
        updateStep(currentStep - 1);
    });





    // SUBMIT FORM

    $('#form-financiamento').on('submit', function(e) {
        e.preventDefault();

        let valid = validateCurrentStep();

        if (valid) {
            sendForm(this, 'send-financiamento.php')
                .then(function(data) {
                    // Volta para o step 1
                    updateStep(1);
                })
                .catch(function(error) {
                    console.error('Erro ao enviar:', error);
                });
        }

    });


});