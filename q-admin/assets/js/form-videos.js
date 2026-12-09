/**
 * Gerenciamento de Vídeos - Empreendimentos
 */

(function($) {
    
    // Variáveis globais
    let ID_EMPREENDIMENTO = 0;
    const AJAX_VIDEO = HTTP_GESTOR + 'ajax/ajax-videos.php';

    $(document).ready(function() {
        
        // Obter ID do empreendimento do campo hidden
        const $idEmpreendimento = $('#id');
        if ($idEmpreendimento.length) {
            ID_EMPREENDIMENTO = parseInt($idEmpreendimento.val());
            loadVideos();
        }

        // Event: Botão Salvar Vídeo
        $('#btn_salvar_video').on('click', function(e) {
            e.preventDefault();
            saveVideo();
        });

        // Event: Enter no campo URL
        $('#video_url').on('keypress', function(e) {
            if (e.keyCode === 13) {
                e.preventDefault();
                saveVideo();
            }
        });

        // Event: Botão Deletar (delegado)
        $(document).on('click', '.btn-delete-video', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const videoId = $btn.data('video-id');
            deleteVideo(videoId, $btn);
        });
    });

    /**
     * Salvar novo vídeo via AJAX
     */
    function saveVideo() {
        const videoUrl = $.trim($('#video_url').val());

        if (!videoUrl) {
            showNotify('Por favor, insira uma URL de vídeo', 'warning');
            return;
        }

        // Show loading
        $('#videos_loading').show();
        $('#videos_error').hide();

        $.ajax({
            url: AJAX_VIDEO,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'salvar',
                id_empreendimento: ID_EMPREENDIMENTO,
                video: videoUrl,
                titulo: 'Vídeo ' + new Date().toLocaleDateString()
            },
            success: function(response) {
                $('#videos_loading').hide();

                if (response.success) {
                    // Limpar campo
                    $('#video_url').val('').focus();
                    
                    // Recarregar lista
                    loadVideos();
                    
                    // Notificação de sucesso
                    showNotify('Vídeo adicionado com sucesso!');
                } else {
                    showNotify(response.message || 'Erro ao salvar vídeo', 'danger');
                }
            },
            error: function(xhr, status, error) {
                $('#videos_loading').hide();
                showNotify('Erro na requisição: ' + error, 'danger');
                console.error('AJAX Error:', xhr, status, error);
            }
        });
    }

    /**
     * Carregar lista de vídeos
     */
    function loadVideos() {
        $.ajax({
            url: AJAX_VIDEO,
            type: 'GET',
            dataType: 'json',
            data: {
                action: 'listar',
                id_empreendimento: ID_EMPREENDIMENTO
            },
            success: function(response) {
                if (response.success && response.videos) {
                    renderVideos(response.videos);
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar vídeos:', error);
            }
        });
    }

    /**
     * Renderizar lista de vídeos
     */
    function renderVideos(videos) {
        const $container = $('.list-videos');
        $container.empty();

        if (videos.length === 0) {
            $container.html(
                '<div class="alert alert-info">' +
                '<i class="glyphicon glyphicon-info-sign"></i> ' +
                'Nenhum vídeo cadastrado ainda.' +
                '</div>'
            );
            return;
        }

        let html = '<div class="videos-grid">';

        videos.forEach(function(video) {
            const videoEmbed = getEmbedUrl(video.video, getVideoServer(video.video));
            
            html += `
                <div class="video-item card form-control input-sm waypoint animation_bottom animated" data-video-id="${video.id}">
                    <div class="video-thumbnail">
                        <iframe 
                            width="100%" 
                            height="180" 
                            src="${videoEmbed}" 
                            frameborder="0" 
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                            allowfullscreen>
                        </iframe>
                    </div>
                    <div class="video-info card-body">
                        <small class="text-muted">ID: ${video.video}</small>
                        <div class="video-actions mt10">
                            <button class="btn btn-sm btn-danger btn-delete-video" data-video-id="${video.id}">
                                <i class="fa fa-trash"></i> Deletar
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });

        html += '</div>';
        $container.html(html);
    }

    /**
     * Deletar vídeo
     */
    function deleteVideo(videoId, $btn) {
        Swal.fire({
            title: 'Atenção?',
            text: "Você realmente deseja excluir este vídeo?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#37ba6b',
            cancelButtonColor: '#d9534f',
            confirmButtonText: 'Sim',
            cancelButtonText: 'Não',
            focusConfirm: true,
        }).then((result) => {
            if (result.value) {
                // Usuário confirmou - executar AJAX
                $btn.prop('disabled', true).html('<i class="fa fa-refresh spin"></i>');

                $.ajax({
                    url: AJAX_VIDEO,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'deletar',
                        id_empreendimento: ID_EMPREENDIMENTO,
                        video_id: videoId
                    },
                    success: function(response) {
                        if (response.success) {
                            loadVideos();
                            showNotify('Vídeo deletado com sucesso!');
                        } else {
                            $btn.prop('disabled', false).html('<i class="fa fa-trash"></i> Deletar');
                            showNotify(response.message || 'Erro ao deletar vídeo', 'error');
                        }
                    },
                    error: function(xhr, status, error) {
                        $btn.prop('disabled', false).html('<i class="fa fa-trash"></i> Deletar');
                        showNotify('Erro na requisição: ' + error, 'error');
                    }
                });
            } else {
                // Usuário cancelou - não fazer nada
                return false;
            }
        });
    }

    /**
     * Obter servidor do vídeo (YouTube ou Vimeo)
     * Detecta pelo padrão do código
     */
    function getVideoServer(videoCode) {
        // YouTube tem IDs que começam com letras/números
        // Vimeo tem apenas números
        return /^\d+$/.test(videoCode) ? 'vimeo' : 'youtube';
    }

    /**
     * Gerar URL de embed do vídeo
     */
    function getEmbedUrl(videoCode, servidor) {
        if (servidor === 'vimeo') {
            return `https://player.vimeo.com/video/${videoCode}`;
        }
        // YouTube padrão
        return `https://www.youtube.com/embed/${videoCode}?rel=0`;
    }

    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }


})(jQuery);