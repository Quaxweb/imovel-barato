(function ($) {
    'use strict';

    $(function () {
        const endpoint = HTTP + '/app/Live/live.php';
        let fingerprintAnterior = null;
        let timer = null;
        let recarregando = false;
        let intervalo = 2000;

        function verificarAlteracoes() {
            $.ajax({
                type: 'GET',
                url: endpoint,
                dataType: 'text',
                cache: false,
                timeout: 5000
            })
                .done(function (resposta) {
                    const fingerprintAtual = String(resposta).trim();
                    if (!fingerprintAtual) {
                        intervalo = Math.min(intervalo * 2, 30000);
                        console.warn('O watcher retornou uma assinatura vazia.');
                        return;
                    }

                    intervalo = 2000;
                    if (fingerprintAnterior !== null && fingerprintAnterior !== fingerprintAtual) {
                        recarregando = true;
                        if (timer !== null) {
                            clearTimeout(timer);
                        }
                        window.location.reload();
                        return;
                    }

                    fingerprintAnterior = fingerprintAtual;
                })
                .fail(function (_xhr, status) {
                    intervalo = Math.min(intervalo * 2, 30000);
                    console.warn('Falha ao consultar o watcher:', status);
                })
                .always(function () {
                    if (!recarregando) {
                        timer = setTimeout(verificarAlteracoes, intervalo);
                    }
                });
        }

        verificarAlteracoes();
    });
})(jQuery);
