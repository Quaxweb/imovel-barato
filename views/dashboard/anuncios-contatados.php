<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_cliente_contato'])) {
    $_SESSION['csrf_cliente_contato'] = bin2hex(random_bytes(32));
}

$csrfClienteContato = $_SESSION['csrf_cliente_contato'];


add_style([
    'css/dashboard.min.css',
]);

add_javascript([
    'page-cliente-anuncios-contatados.js',
]);


$_SEO['title'] = $_SEO['page-title'] . ' - ' .TITLE_SHORT;

get_header();
?>

<div class="page-dashboard page-dashboard-contatados">

    <?php include INCLUDES . 'dashboard-sidebar.php'; ?>

    <main class="dashboard-main">

        <div class="dashboard-page-header">
            <h1>Anúncios Contatados</h1>
            <p>Os anúncios em que você já demonstrou interesse.</p>
        </div>

        <?php if (!empty($qAnunciosContatados)) : ?>
            <div class="columns is-multiline is-variable is-2 dashboard-contatados-grid">
                <?php foreach ($qAnunciosContatados as $contato) : ?>
                    <?php
                    $thumbArquivo = getImovelImagens((int) ($contato->id_empreendimento ?? 0), 1, (int) ($contato->id_imovel ?? 0));
                    $thumbUrl     = $thumbArquivo ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $thumbArquivo : '';

                    $cidadeNome  = get_cidade_nome((int) $contato->cidade);
                    $uf          = strtoupper(trim((string) ($contato->estado ?? '')));
                    $localizacao = trim(implode(' / ', array_filter([$cidadeNome, $uf])));

                    $origem      = trim((string) ($contato->origem ?? 'form-interesse'));
                    $origemLabel = in_array($origem, ['mensagem-card', 'fale-conosco-card'], true)
                        ? 'Mensagem Card'
                        : mb_convert_case(str_replace(['-', '_'], ' ', $origem), MB_CASE_TITLE, 'UTF-8');
                    $contatoRespondido = (int) ($contato->respondido ?? 0) === 1;

                    $contatoEm  = !empty($contato->contato_em) ? data($contato->contato_em) : '-';
                    $urlImovel  = route('imovel', ['permalink' => $contato->permalink, 'id_imovel' => $contato->id_imovel]);
                    ?>



                    <div class="column is-4-fullhd is-6-widescreen is-6-desktop is-12-tablet dashboard-contato-item">
                        <article class="contatado-card">
                            <div class="contatado-card__main">
                                <a href="<?= e($urlImovel); ?>" class="contatado-card__thumb">
                                    <?php if ($thumbUrl) : ?>
                                        <img src="<?= e($thumbUrl); ?>" alt="<?= e($contato->titulo); ?>" loading="lazy">
                                    <?php else : ?>
                                        <span class="contatado-card__thumb-placeholder"><i class="fa fa-building-o"></i></span>
                                    <?php endif; ?>
                                </a>

                                <div class="contatado-card__content">
                                    <h3 class="has-min-height"><a href="<?= e($urlImovel); ?>"><?= e($contato->titulo); ?> por R$ <?= moeda($contato->preco); ?></a></h3>
                                    <p class="contatado-card__empreendimento"><?= e((string) ($contato->empreendimento ?? '')); ?></p>
                                    <p class="contatado-card__local"><?= e($localizacao !== '' ? $localizacao : '-'); ?></p>
                                    <!-- <p class="contatado-card__price"></p> -->
                                    <p class="contatado-card__meta fs-12">Contatado em <?= e($contatoEm); ?></p>
                                    <span class="contatado-card__tag"><?= e($origemLabel); ?></span>
                                </div>
                            </div>

                            <div class="contatado-card__footer">

                                <div class="columns is-mobile is-vcentered is-variable is-1">

                                    <div class="column is-6">
                                        <?php if (!$contatoRespondido) : ?>
                                            <p class="contatado-card__question">O anunciante já entrou em contato?</p>
                                        <?php else : ?>
                                            <p class="contatado-card__question is-success is-inline-status" style="color:#2f9e44;"><i class="fa fa-check-circle fa-lg mr5" aria-hidden="true"></i> Marcado como respondido</p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="column is-3 contato-status-column">
                                        <?php if (!$contatoRespondido) : 
                                            renderBtn([
                                                'elm'   => 'button',
                                                'text'  => 'Sim',
                                                'class' => 'is-green button w100 mt0 mb0 bt-resolver-contato',
                                                'icon'  => 'thumbs-o-up',
                                                'attrs' => [
                                                    'type' => 'button',
                                                    'data-contato-id' => (int) $contato->id,
                                                    'data-csrf-token' => $csrfClienteContato,
                                                    'data-contato-titulo' => (string) $contato->titulo,
                                                ],
                                            ]);
                                        endif; ?>
                                    </div>

                                    <div class="column is-3">
                                        <?php
                                        renderBtn([
                                            'elm'   => 'button',
                                            'text'  => 'Excluir',
                                            'class' => 'button btn w100 mt0 mb0 bt-remove-contato',
                                            'icon'  => 'trash',
                                            'attrs' => [
                                                'type' => 'button',
                                                'data-contato-id' => (int) $contato->id,
                                                'data-csrf-token' => $csrfClienteContato,
                                                'data-contato-titulo' => (string) $contato->titulo,
                                            ],
                                        ]);
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="dashboard-card dashboard-contatados-empty" style="display:none">
                <div class="card-empty">
                    <i class="fa fa-comments-o"></i>
                    <p>Você ainda não entrou em contato com nenhum anúncio.</p>
                    <?php
                    renderBtn([
                        'href'  => route('imoveis'),
                        'text'  => 'Explorar Imóveis',
                        'class' => 'is-primary button',
                    ]);
                    ?>
                </div>
            </div>
        <?php else : ?>
            <div class="dashboard-card">
                <div class="card-empty">
                    <i class="fa fa-comments-o"></i>
                    <p>Você ainda não entrou em contato com nenhum anúncio.</p>
                    <?php
                    renderBtn([
                        'href'  => route('imoveis'),
                        'text'  => 'Explorar Imóveis',
                        'class' => 'is-primary button',
                    ]);
                    ?>
                </div>
            </div>
        <?php endif; ?>

    </main>

</div>

<?php get_footer(); ?>

