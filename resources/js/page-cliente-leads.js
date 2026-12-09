(function($) {
    'use strict';

    function initLeadDatepickers() {
        if (typeof $ === 'undefined' || !$.fn || !$.fn.datepicker) {
            return;
        }

        $.datepicker.regional['pt-BR'] = {
            closeText: 'Fechar',
            prevText: 'Anterior',
            nextText: 'Próximo',
            currentText: 'Hoje',
            monthNames: ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'],
            monthNamesShort: ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'],
            dayNames: ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'],
            dayNamesShort: ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'],
            dayNamesMin: ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'],
            weekHeader: 'Sem',
            dateFormat: 'dd/mm/yy',
            firstDay: 0,
            isRTL: false,
            showMonthAfterYear: false,
            yearSuffix: ''
        };

        $.datepicker.setDefaults($.datepicker.regional['pt-BR']);

        var $dateInputs = $('.js-datepicker');

        if (!$dateInputs.length) {
            return;
        }

        if ($.fn.mask) {
            $dateInputs.mask('99/99/9999');
        }

        $dateInputs.datepicker({
            dateFormat: 'dd/mm/yy',
            changeMonth: true,
            changeYear: true,
            yearRange: 'c-80:c+20',
            showAnim: 'fadeIn',
            beforeShow: function(input, inst) {
                window.setTimeout(function() {
                    inst.dpDiv.css('z-index', 1200);
                }, 0);
            }
        });

        var $dateDe = $('#lead-filter-date-de');
        var $dateAte = $('#lead-filter-date-ate');

        function syncDateLimits() {
            var minDate = $dateDe.length ? $dateDe.datepicker('getDate') : null;
            var maxDate = $dateAte.length ? $dateAte.datepicker('getDate') : null;

            if ($dateAte.length) {
                $dateAte.datepicker('option', 'minDate', minDate || null);
            }

            if ($dateDe.length) {
                $dateDe.datepicker('option', 'maxDate', maxDate || null);
            }
        }

        syncDateLimits();

        $dateDe.on('change', syncDateLimits);
        $dateAte.on('change', syncDateLimits);
    }

    $(function() {
        initLeadDatepickers();
    });

})(jQuery);