(function($) {
    'use strict';

    $(document).on('click', '.bt-remove-alerta', function(e) {
        e.preventDefault();

        const $btn = $(this);
        const alertaId = parseInt($btn.data('alerta-id'), 10);
        const csrfToken = String($btn.data('csrf-token') || '').trim();
        const alertaLocation = String($btn.data('alerta-location') || '').trim();

        if (!alertaId || !csrfToken) {
            msgAlert('Não foi possível identificar o alerta.', 'error');
            return;
        }

        if ($btn.data('loading') === true) {
            return;
        }

        Swal.fire({
            title: `Deseja excluir o alerta para "${alertaLocation}"?`,
            text: 'Você não receberá mais emails e notificações no aplicativo sobre esta busca.',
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

            $btn.data('loading', true).prop('disabled', true);

            $.ajax({
                type: 'POST',
                url: SERVICES + 'cliente-alerta-delete.php',
                dataType: 'json',
                data: {
                    id_alerta: alertaId,
                    csrf_token: csrfToken
                },
                success: function(response) {
                    if (response && response.status === '1') {
                        msgAlert(response.message || 'Alerta excluído com sucesso.', 'success');

                        $btn.closest('.dashboard-alerta-item').fadeOut(180, function() {
                            $(this).remove();

                            if ($('.dashboard-alertas-grid .dashboard-alerta-item').length === 0) {
                                $('.dashboard-alertas-grid').closest('.dashboard-card.is-full').fadeOut(100, function() {
                                    $('.dashboard-alertas-empty').fadeIn(200);
                                });
                            }
                        });
                        return;
                    }

                    msgAlert((response && response.message) ? response.message : 'Não foi possível excluir o alerta.', 'error');
                },
                error: function(xhr, status) {
                    let message = 'Erro ao excluir alerta. Tente novamente.';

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
        });
    });

})(jQuery);
