<?php

add_style([
    'css/dashboard.min.css',
]);

// add_javascript([
//     'page-dxashboard-cliente.js',
// ]);

$_SEO['title'] = $_SEO['page-title'] . ' - ' .TITLE_SHORT;

$isAnunciante           = !empty($cliente->is_anunciante);
$empreendimentosRecentes= $qEmpreendimentosRecentes ?? [];
$anunciosRecentes       = $qAnunciosRecentes ?? [];
$dashboardConstrutoraStats = isset($dashboardConstrutoraStats) && is_array($dashboardConstrutoraStats) ? $dashboardConstrutoraStats : [];
$showConstrutoraStats   = $isAnunciante && !empty($dashboardConstrutoraStats['enabled']);
$isCorretor             = !empty($isCorretor);
$corretorMasterCotas    = is_array($corretorMasterCotas ?? null) ? $corretorMasterCotas : [];

get_header();
?>

<div class="page-dashboard">

    <?php include INCLUDES . 'dashboard-sidebar.php'; ?>

    <main class="dashboard-main">

        <div class="dashboard-page-header">
            <h1>Olá, <?= e($cliente->nome_exibicao ?? $cliente->nome); ?>!</h1>
            <p>Bem-vindo à sua área exclusiva no <span class="color-primary">Direto na Planta.</span></p>
        </div>

        <?php if ($isAnunciante && ($cadastroIncompleto ?? false)) : ?>
            <div class="dashboard-notification">
                <i class="fa fa-exclamation-triangle"></i>
                <span>Preencha todas as informações de cadastro.</span>
                <a href="<?= route('dashboard-perfil'); ?>">Ir para Meus Dados</a>
            </div>
        <?php endif; ?>

        <?php if ($isCorretor && !empty($corretorMasterCotas)) : ?>
        <div class="dashboard-stats dashboard-stats--master">
            <div class="stat-card">
                <div class="stat-icon is-favorites"><i class="fa fa-building-o"></i></div>
                <div class="stat-info">
                    <strong><?= (int) ($corretorMasterCotas['uso']['construtoras'] ?? 0); ?> / <?= (int) ($corretorMasterCotas['limites']['construtoras'] ?? 0); ?></strong>
                    <span>Construtoras</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon is-plants"><i class="fa fa-th-large"></i></div>
                <div class="stat-info">
                    <strong><?= (int) ($corretorMasterCotas['uso']['empreendimentos'] ?? 0); ?> / <?= (int) ($corretorMasterCotas['limites']['empreendimentos'] ?? 0); ?></strong>
                    <span>Empreendimentos</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon is-leads"><i class="fa fa-star-o"></i></div>
                <div class="stat-info">
                    <strong><?= (int) ($corretorMasterCotas['uso']['destaques'] ?? 0); ?> / <?= (int) ($corretorMasterCotas['limites']['destaques'] ?? 0); ?></strong>
                    <span>Destaques</span>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="dashboard-stats">
            <?php if ($showConstrutoraStats) : ?>
                <a href="<?= route('dashboard-meus-anuncios'); ?>" class="stat-card">
                    <div class="stat-icon is-plants"><i class="fa fa-object-group"></i></div>
                    <div class="stat-info">
                        <strong><?= (int) ($dashboardConstrutoraStats['plants_total'] ?? 0); ?></strong>
                        <span>Plantas / Anúncios</span>
                    </div>
                </a>

                <a href="<?= route('dashboard-leads'); ?>" class="stat-card">
                    <div class="stat-icon is-leads"><i class="fa fa-envelope-open-o"></i></div>
                    <div class="stat-info">
                        <strong><?= (int) ($dashboardConstrutoraStats['leads_total'] ?? 0); ?></strong>
                        <span>Leads</span>
                    </div>
                </a>

                <a href="<?= route('dashboard-financeiro'); ?>" class="stat-card stat-card--plan">
                    <div class="stat-icon is-favorites"><i class="fa fa-id-card"></i></div>
                    <div class="stat-info stat-info--plan">
                        <strong><?= e('Plano ' . trim((string) ($dashboardConstrutoraStats['plan_name'] ?? 'Não informado'))); ?></strong>
                        <span><?= e((string) ($dashboardConstrutoraStats['plan_due_text'] ?? 'Vencimento não definido')); ?></span>
                    </div>
                </a>
            <?php else : ?>
                <a href="<?= route('dashboard-favoritos'); ?>" class="stat-card">
                    <div class="stat-icon is-favorites"><i class="fa fa-heart"></i></div>
                    <div class="stat-info">
                        <strong><?= (int) $totalFavoritos; ?></strong>
                        <span>Favoritos</span>
                    </div>
                </a>

                <a href="<?= route('dashboard-alertas'); ?>" class="stat-card">
                    <div class="stat-icon is-alerts"><i class="fa fa-bell"></i></div>
                    <div class="stat-info">
                        <strong><?= (int) $totalAlertasAtivos; ?></strong>
                        <span>Alertas Ativos</span>
                    </div>
                </a>

                <a href="<?= route('dashboard-anuncios-contatados'); ?>" class="stat-card">
                    <div class="stat-icon is-contacts"><i class="fa fa-envelope-o"></i></div>
                    <div class="stat-info">
                        <strong><?= (int) $totalAnunciosContatados; ?></strong>
                        <span>Anúncios Contatados</span>
                    </div>
                </a>
            <?php endif; ?>
        </div>

        

        <div class="dashboard-grid">
            <?php if ($isAnunciante) : ?>
                <div class="dashboard-card">
                    <div class="card-head">
                        <h3>Empreendimentos Cadastrados</h3>
                        <a href="<?= route('dashboard-meus-empreendimentos'); ?>">Ver todos</a>
                    </div>

                    <?php if (!empty($empreendimentosRecentes)) : ?>
                        <div class="card-body">
                            <div class="favoritos-recentes-list">
                                <?php foreach ($empreendimentosRecentes as $empreendimento) : ?>
                                    <?php
                                    $thumbArquivo = getImovelImagens((int) ($empreendimento->id ?? 0), 1);
                                    $thumbUrl = $thumbArquivo ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $thumbArquivo : '';
                                    $qtdAnuncios = (int) ($empreendimento->total_imoveis ?? 0);
                                    $statusTexto = ((int) ($empreendimento->status ?? 0) === 1) ? 'Publicado' : 'Inativo';
                                    $miniCardClass = '';
                                    $miniCardLink = route('dashboard-meus-empreendimentos-cadastro', array_filter([
                                        'action' => 'editar',
                                        'id_emp' => $empreendimento->id,
                                        'id_construtora' => $isCorretor ? (int) ($empreendimento->id_construtora ?? 0) : null,
                                    ], static fn ($value) => $value !== null && $value !== ''));
                                    $miniCardTitle = $empreendimento->titulo;
                                    $miniCardSubtitle = trim((string) ($empreendimento->bairro ?? '') . (!empty($empreendimento->cidade) ? ' - ' . get_cidade_nome((int) $empreendimento->cidade) : ''));
                                    $miniCardMeta = $statusTexto;
                                    $miniCardPrice = $qtdAnuncios . ' anúncio(s)';
                                    $miniCardBadgeIcon = 'building-o';
                                    $miniCardThumbUrl = $thumbUrl;
                                    $miniCardThumbPlaceholderIcon = 'building-o';
                                    ?>
                                    <?php include INCLUDES . 'dashboard-mini-card.php'; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else : ?>
                        <div class="card-empty">
                            <i class="fa fa-building-o"></i>
                            <p>Você ainda não tem empreendimentos cadastrados.</p>
                            <?php
                            renderBtn([
                                'href'  => route('dashboard-meus-empreendimentos-cadastro', ['action' => 'adicionar']),
                                'text'  => 'Cadastrar empreendimento',
                                'class' => 'is-primary button',
                            ]);
                            ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="dashboard-card">
                    <div class="card-head">
                        <h3>Plantas / Anúncios Cadastrados</h3>
                        <a href="<?= route('dashboard-meus-anuncios'); ?>">Ver todos</a>
                    </div>

                    <?php if (!empty($anunciosRecentes)) : ?>
                        <div class="card-body">
                            <div class="favoritos-recentes-list">
                                <?php foreach ($anunciosRecentes as $anuncio) : ?>
                                    <?php
                                    $capaArquivo = trim((string) ($anuncio->imagem_capa_arquivo ?? ''));
                                    $thumbArquivo = $capaArquivo !== '' ? $capaArquivo : getImovelImagens((int) ($anuncio->id_empreendimento ?? 0), 1);
                                    $thumbUrl = $thumbArquivo ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $thumbArquivo : '';
                                    $statusTexto = ((int) ($anuncio->status ?? 0) === 1) ? 'Ativo' : 'Inativo';
                                    $miniCardClass = '';
                                    $miniCardLink = route('dashboard-meus-anuncios-cadastro', ['action' => 'editar', 'id_anuncio' => $anuncio->id]);
                                    $miniCardTitle = $anuncio->titulo;
                                    $miniCardSubtitle = (string) ($anuncio->empreendimento ?? '');
                                    $miniCardMeta = $statusTexto . ' - Ref. ' . $anuncio->id;
                                    $miniCardPrice = !empty($anuncio->preco) ? 'R$ ' . moeda($anuncio->preco) : '-';
                                    $miniCardBadgeIcon = 'bullhorn';
                                    $miniCardThumbUrl = $thumbUrl;
                                    $miniCardThumbPlaceholderIcon = 'building-o';
                                    ?>
                                    <?php include INCLUDES . 'dashboard-mini-card.php'; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else : ?>
                        <div class="card-empty">
                            <i class="fa fa-bullhorn"></i>
                            <p>Você ainda não tem anúncios cadastrados.</p>
                            <?php
                            renderBtn([
                                'href'  => route('dashboard-meus-anuncios-cadastro', ['action' => 'adicionar']),
                                'text'  => 'Criar novo anúncio',
                                'class' => 'is-primary button',
                            ]);
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else : ?>
                <div class="dashboard-card">
                    <div class="card-head">
                        <h3>Favoritos Recentes</h3>
                        <a href="<?= route('dashboard-favoritos'); ?>">Ver todos</a>
                    </div>

                    <?php if (!empty($favoritosRecentes)) : ?>
                        <div class="card-body">
                            <div class="favoritos-recentes-list">
                                <?php foreach ($favoritosRecentes as $favorito) : ?>
                                    <?php
                                    $thumbArquivo   = getImovelImagens((int) ($favorito->id_empreendimento ?? 0), 1);
                                    $thumbUrl       = $thumbArquivo ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $thumbArquivo : '';
                                    $favoritadoEm   = !empty($favorito->favoritado_em) ? data($favorito->favoritado_em) : '';
                                    $miniCardClass  = '';
                                    $miniCardLink   = route('imovel', ['permalink' => $favorito->permalink, 'id_imovel' => $favorito->id]);
                                    $miniCardTitle  = $favorito->titulo;
                                    $miniCardSubtitle = (string) ($favorito->empreendimento ?? '');
                                    $miniCardMeta   = $favoritadoEm ? 'Adicionado em ' . $favoritadoEm : '';
                                    $miniCardPrice  = 'R$ ' . moeda($favorito->preco);
                                    $miniCardBadgeIcon  = 'heart';
                                    $miniCardThumbUrl   = $thumbUrl;
                                    $miniCardThumbPlaceholderIcon = 'building-o';
                                    ?>
                                    <?php include INCLUDES . 'dashboard-mini-card.php'; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else : ?>
                        <div class="card-empty">
                            <i class="fa fa-heart-o"></i>
                            <p>Você ainda não tem imóveis favoritos.</p>
                            <?php
                            renderBtn([
                                'href'  => route('imoveis'),
                                'text'  => 'Explorar Imóveis',
                                'class' => 'is-primary button',
                            ]);
                            ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="dashboard-card">
                    <div class="card-head">
                        <h3>Anúncios Contatados</h3>
                        <a href="<?= route('dashboard-anuncios-contatados'); ?>">Ver todos</a>
                    </div>

                    <?php if (!empty($anunciosContatadosRecentes)) : ?>
                        <div class="card-body">
                            <div class="favoritos-recentes-list">
                                <?php foreach ($anunciosContatadosRecentes as $contatado) : ?>
                                    <?php
                                    $thumbArquivo   = getImovelImagens((int) ($contatado->id_empreendimento ?? 0), 1, (int) ($contatado->id ?? 0));
                                    $thumbUrl       = $thumbArquivo ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $thumbArquivo : '';
                                    $contatoEm      = !empty($contatado->contato_em) ? data($contatado->contato_em) : '';
                                    $miniCardClass  = 'is-contact';
                                    $miniCardLink   = route('imovel', ['permalink' => $contatado->permalink, 'id_imovel' => $contatado->id]);
                                    $miniCardTitle  = $contatado->titulo;
                                    $miniCardSubtitle = (string) ($contatado->empreendimento ?? '');
                                    $miniCardMeta   = $contatoEm ? 'Contato em ' . $contatoEm : '';
                                    $miniCardPrice  = 'R$ ' . moeda($contatado->preco);
                                    $miniCardBadgeIcon  = 'envelope-o';
                                    $miniCardThumbUrl   = $thumbUrl;
                                    $miniCardThumbPlaceholderIcon = 'building-o';
                                    ?>
                                    <?php include INCLUDES . 'dashboard-mini-card.php'; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else : ?>
                        <div class="card-empty">
                            <i class="fa fa-comments-o"></i>
                            <p>Você ainda não entrou em contato com nenhum anúncio.</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>

    </main>

</div>

<?php get_footer(); ?>
