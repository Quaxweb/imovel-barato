(function($){
    $(document).ready(function(){
        var $box = $('#box-resend-activation');
        var $button = $('.btn-resent');

        if (!$box.length || !$button.length) {
            return;
        }

        $button.on('click', function(e){
            e.preventDefault();

            var token = $.trim($box.data('token') || '');

            if (!token) {
                msgAlert('Nao foi possivel processar o reenvio.');
                return;
            }

            $button.addClass('is-loading');

            $.ajax({
                type: 'POST',
                url: SERVICES + 'cliente-resend-register.php',
                data: { u: token },
                dataType: 'json'
            })
            .done(function(json){
                if (json && json.message) {
                    msgAlert(json.message);
                    return;
                }

                msgAlert('Nao foi possivel processar sua solicitacao.');
            })
            .fail(function(){
                msgAlert('Erro ao reenviar e-mail de ativacao. Tente novamente.');
            })
            .always(function(){
                $button.removeClass('is-loading');
            });
        });
    });
})(window.jQuery);

