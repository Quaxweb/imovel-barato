(function($) {
    'use strict';

    function getEventContext() {
        var $context = $('#imovel-event-context');
        var globalToken = (typeof IMOVEL_EVENT_TOKEN !== 'undefined') ? String(IMOVEL_EVENT_TOKEN || '').trim() : '';

        if (!$context.length) {
            return globalToken ? {
                idImovel: parseInt($('.box-form-interesse [name="id_imovel"]').val() || $('.form-interesse [name="id_imovel"]').val() || '0', 10),
                csrfToken: globalToken,
                endpoint: SERVICES + 'imovel-evento-log.php'
            } : null;
        }

        var idImovel  = parseInt($context.data('imovel-id'), 10);
        var csrfToken = String($context.data('csrf-token') || '').trim();
        var endpoint  = String($context.data('endpoint') || '').trim();

        if (!idImovel || !csrfToken || !endpoint) {
            return null;
        }

        return {
            idImovel: idImovel,
            csrfToken: csrfToken,
            endpoint: endpoint
        };
    }

    function buildPayload(tipoEvento, extraData, origem) {
        var context = getEventContext();
        if (!context) {
            return null;
        }

        var formData = new FormData();
        formData.append('id_imovel', context.idImovel);
        formData.append('tipo_evento', tipoEvento);
        formData.append('csrf_token', context.csrfToken);

        if (origem) {
            formData.append('origem', origem);
        }

        if (extraData && typeof extraData === 'object') {
            formData.append('dados_extra', JSON.stringify(extraData));
        }

        return {
            endpoint: context.endpoint,
            formData: formData,
            idImovel: context.idImovel,
            tipoEvento: tipoEvento
        };
    }

    function sendEvento(tipoEvento, extraData, origem) {
        var payload = buildPayload(tipoEvento, extraData, origem);
        if (!payload) {
            return;
        }

        return fetch(payload.endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            body: payload.formData,
            keepalive: true
        }).then(function(response) {
            return response.json().catch(function() {
                return null;
            });
        }).catch(function() {
            return null;
        });
    }

    function trackPageViewOnce() {
        var context = getEventContext();
        if (!context) {
            return;
        }

        var storageKey = 'imovel-evento-view-' + context.idImovel;

        try {
            if (sessionStorage.getItem(storageKey) === '1') {
                return;
            }
            sessionStorage.setItem(storageKey, '1');
        } catch (error) {
            // Ignora falhas de storage em modo privado ou restrito.
        }

        sendEvento('pagina_imovel', {
            url: window.location.href,
            title: document.title
        });
    }

    function trackPageClickOnce() {
        var context = getEventContext();
        if (!context) {
            return;
        }

        var storageKey = 'imovel-evento-click-' + context.idImovel;

        try {
            if (sessionStorage.getItem(storageKey) === '1') {
                return;
            }
            sessionStorage.setItem(storageKey, '1');
        } catch (error) {
            // Ignora falhas de storage em modo privado ou restrito.
        }

        sendEvento('clique', {
            url: window.location.href,
            title: document.title,
            source: 'pagina-imovel'
        }, 'pagina-imovel');
    }

    function getFormValues($form) {
        return {
            nome: String($form.find('[name="nome"]').val() || '').trim(),
            email: String($form.find('[name="email"]').val() || '').trim(),
            telefone: String($form.find('[name="telefone"]').val() || '').trim(),
            mensagem: String($form.find('[name="mensagem"], [name="pergunta"]').val() || '').trim()
        };
    }

    $(function() {
        trackPageViewOnce();
        trackPageClickOnce();

        // Apenas clique no WhatsApp é contabilizado como evento de clique
        $(document).on('click', '.bt-open-modal-whatsapp', function() {
            sendEvento('clique', {
                text: String($(this).text() || '').trim(),
                className: String(this.className || '').trim()
            }, 'whatsapp');
        });

        $(document).on('submit', '.form-interesse', function() {
            var $form = $(this);
            sendEvento('envio_proposta', getFormValues($form), 'interesse');
        });

        $(document).on('submit', '.form-duvidas', function() {
            // Evento 'pergunta' registrado no submit de .form-finalizacao (evita duplicação)
        });

        $(document).on('submit', '.form-financiamento', function() {
            // Evento 'simulacao' registrado no submit de .form-finalizacao (evita duplicação)
        });

        $(document).on('submit', '.form-finalizacao', function() {
            var $form = $(this);
            var origem = String($('#finalizacao-origem').val() || '').trim();

            if (origem === 'whatsapp') {
                sendEvento('envio_whatsapp', getFormValues($form), 'whatsapp');
                return;
            }

            if (origem === 'duvidas') {
                sendEvento('envio_pergunta', getFormValues($form), 'duvidas');
                return;
            }

            if (origem === 'financiamento') {
                sendEvento('envio_simulacao', {
                    entrada: String($('#financiamento-entrada').val() || '').trim(),
                    prazo_anos: String($('#financiamento-prazo-anos').val() || '').trim(),
                    valor_imovel: String($('#financiamento-valor-imovel').val() || '').trim()
                }, 'financiamento');
                return;
            }
        });
    });
})(jQuery);
