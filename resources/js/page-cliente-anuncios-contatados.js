(function($) {
    'use strict';

    const CONTATO_ACTIONS_ENDPOINT = SERVICES + 'cliente-contato-actions.php';

    function getFeedbackButtonColors(nota) {
        const primaryColor = getComputedStyle(document.documentElement)
            .getPropertyValue('--primary-color')
            .trim() || '#c31230';

        switch (nota) {
            case 'bom':
                return {
                    background: '#d89400',
                    borderColor: '#d89400',
                    color: '#ffffff'
                };

            case 'otimo':
                return {
                    background: '#28a745',
                    borderColor: '#28a745',
                    color: '#ffffff'
                };

            case 'ruim':
            default:
                return {
                    background: primaryColor,
                    borderColor: primaryColor,
                    color: '#ffffff'
                };
        }
    }

    function openFeedbackModal() {
        let notaSelecionada = '';

        const html = [
            '<div class="cliente-feedback-box">',
            '  <p class="mt10 mb5 has-text-weight-bold">O que você achou do atendimento?</p>',
            '  <div class="cliente-feedback-notas mb10 is-flex" style="gap:8px;justify-content:center;">',
            '    <button type="button" class="button btn bt-feedback-nota mt20 mb20" data-nota="ruim"><i class="fa fa-thumbs-o-down"></i> Ruim</button>',
            '    <button type="button" class="button btn is-orange bt-feedback-nota mt20 mb20" data-nota="bom"><i class="fa fa-check"></i> Bom</button>',
            '    <button type="button" class="button btn is-green bt-feedback-nota mt20 mb20" data-nota="otimo"> <i class="fa fa-thumbs-o-up"></i> Ótimo</button>',
            '  </div>',
            '  <p class="mb10 fs-14">Caso queira, escreva em que poderiam melhorar.</p>',
            '  <textarea id="feedback-observacao" class="input bg-ll-gray w100" rows="4" placeholder="Escreva aqui (opcional)"></textarea>',
            '</div>'
        ].join('');

        return Swal.fire({
            title: 'Avaliar atendimento',
            html: html,
            showCancelButton: true,
            confirmButtonText: 'Enviar avaliação',
            cancelButtonText: 'Fechar',
            reverseButtons: true,
            scrollbarPadding: false,
            didOpen: function() {
                const $popup = $(Swal.getPopup());

                $popup.find('.bt-feedback-nota').on('click', function() {
                    notaSelecionada = String($(this).data('nota') || '').trim();
                    const activeColors = getFeedbackButtonColors(notaSelecionada);

                    $popup.find('.bt-feedback-nota').css({
                        opacity: 0.8,
                        background: '',
                        borderColor: '',
                        color: ''
                    });

                    $(this).css({
                        opacity: 1,
                        background: activeColors.background,
                        borderColor: activeColors.borderColor,
                        color: activeColors.color
                    });
                });
            },
            preConfirm: function() {
                const observacao = String($('#feedback-observacao').val() || '').trim();

                if (!notaSelecionada) {
                    Swal.showValidationMessage('Selecione uma opção: Ruim, Bom ou Ótimo.');
                    return false;
                }

                return {
                    nota: notaSelecionada,
                    observacao: observacao
                };
            }
        }).then(function(result) {
            if (!result || !result.isConfirmed) {
                return {
                    enviada: false,
                    nota: '',
                    observacao: ''
                };
            }

            return {
                enviada: true,
                nota: String((result.value && result.value.nota) || '').trim(),
                observacao: String((result.value && result.value.observacao) || '').trim()
            };
        });
    }

    function setContatoAsRespondido($btn, successMessage) {
        msgAlert(successMessage, 'success');

        const $footer = $btn.closest('.contatado-card').find('.contatado-card__footer');
        const statusHtml = '<p class="contatado-card__question is-success is-inline-status" style="color:#2f9e44;"><i class="fa fa-check-circle fa-lg mr5" aria-hidden="true"></i> Marcado como respondido</p>';

        const $question = $footer.find('.contatado-card__question').first();
        if ($question.length) {
            $question.replaceWith(statusHtml);
        } else {
            $footer.find('.columns > .column').first().html(statusHtml);
        }

        const $simColumn = $btn.closest('.contato-status-column');
        if ($simColumn.length) {
            $simColumn.empty();
        }
    }

    function removeContatoCard($btn, successMessage) {
        msgAlert(successMessage, 'success');

        $btn.closest('.dashboard-contato-item').fadeOut(180, function() {
            $(this).remove();

            if ($('.dashboard-contatados-grid .dashboard-contato-item').length === 0) {
                $('.dashboard-contatados-grid').fadeOut(100, function() {
                    $('.dashboard-contatados-empty').fadeIn(200);
                });
            }
        });
    }

    function submitContatoAction($btn, action, onSuccess, extraData) {
        const contatoId = parseInt($btn.data('contato-id'), 10);
        const csrfToken = String($btn.data('csrf-token') || '').trim();

        if (!contatoId || !csrfToken) {
            msgAlert('Não foi possível identificar o contato.', 'error');
            return;
        }

        if ($btn.data('loading') === true) {
            return;
        }

        $btn.data('loading', true).prop('disabled', true);
        

        const payload = $.extend({
            id_contato: contatoId,
            csrf_token: csrfToken,
            action: action
        }, (extraData && typeof extraData === 'object') ? extraData : {});

        $.ajax({
            type: 'POST',
            url: CONTATO_ACTIONS_ENDPOINT,
            dataType: 'json',
            data: payload,
            success: function(response) {
                if (response && response.status === '1') {
                    if (action === 'resolved') {
                        setContatoAsRespondido($btn, response.message || 'Contato marcado como respondido.');

                        if (extraData && extraData.avaliacao_nota) {
                            msgAlert('Avaliação enviada com sucesso. Obrigado pelo feedback!', 'success');
                        }
                    } else {
                        removeContatoCard($btn, response.message || 'Contato removido da lista.');
                    }

                    if (typeof onSuccess === 'function') {
                        onSuccess(response);
                    }

                    return;
                }

                msgAlert((response && response.message) ? response.message : 'Não foi possível atualizar o contato.', 'error');
            },
            error: function(xhr, status) {
                let message = 'Erro ao atualizar contato. Tente novamente.';

                if (status === 'timeout') {
                    message = 'A requisição demorou muito. Tente novamente.';
                } else if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                } else if (xhr && xhr.status >= 500) {
                    message = 'Erro no servidor. Tente novamente mais tarde.';
                }

                msgAlert(message, 'error');
            },
            complete: function() {
                $btn.data('loading', false).prop('disabled', false);
            }
        });
    }

    $(document).on('click', '.bt-resolver-contato', function(e) {
        e.preventDefault();

        const $btn   = $(this);
        const titulo = String($btn.data('contato-titulo') || 'este anúncio').trim();

        Swal.fire({
            title: `Confirmar contato para "${titulo}"?`,
            text: 'Ao confirmar, este anúncio será marcado como respondido.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sim, já entrou em contato',
            cancelButtonText: 'Cancelar',
            reverseButtons: true,
            scrollbarPadding: false
        }).then(function(result) {
            const isConfirmed = Boolean(result && (result.isConfirmed || result.value === true));
            if (!isConfirmed) {
                return;
            }

            openFeedbackModal().then(function(feedback) {
                const extraData = {};

                if (feedback && feedback.enviada) {
                    extraData.avaliacao_nota = feedback.nota;
                    extraData.avaliacao_comentario = feedback.observacao;
                }

                submitContatoAction($btn, 'resolved', null, extraData);
            });
        });
    });

    $(document).on('click', '.bt-remove-contato', function(e) {
        e.preventDefault();

        const $btn   = $(this);
        const titulo = String($btn.data('contato-titulo') || 'este anúncio').trim();

        Swal.fire({
            title: `Deseja excluir o contato para "${titulo}"?`,
            text: 'Este anúncio será removido da sua lista de contatos realizados.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Excluir',
            cancelButtonText: 'Cancelar',
            reverseButtons: true,
            scrollbarPadding: false
        }).then(function(result) {
            const isConfirmed = Boolean(result && (result.isConfirmed || result.value === true));
            if (!isConfirmed) {
                return;
            }

            submitContatoAction($btn, 'delete');
        });
    });

})(jQuery);
