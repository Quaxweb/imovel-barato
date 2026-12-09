<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_cliente_alerta'])) {
    $_SESSION['csrf_cliente_alerta'] = bin2hex(random_bytes(32));
}

$csrfClienteAlerta = $_SESSION['csrf_cliente_alerta'];


add_style([
    'css/dashboard.min.css',
]);

add_javascript([
    'page-cliente-alertas.js',
]);


$_SEO['title'] = $_SEO['page-title'] . ' - ' .TITLE_SHORT;

get_header();
?>

<div class="page-dashboard page-dashboard-alertas">

    <?php include INCLUDES . 'dashboard-sidebar.php'; ?>

    <main class="dashboard-main">

        <div class="dashboard-page-header">
            <h1>Alertas de Imóveis</h1>
            <p>Alertas que você criou para acompanhar novos imóveis.</p>
        </div>

        <?php if (!empty($qAlertas)) : ?>
            <div class="dashboard-card is-full">
                <div class="card-head">
                    <h3>Meus Alertas</h3>
                </div>

                <div class="card-body">
                    <div class="columns is-multiline dashboard-alertas-grid">
                        <?php foreach ($qAlertas as $alerta) : ?>
                            <?php
                            $cidadeLabels = [
                                'itajai' => 'Itajaí',
                                'balneario-camboriu' => 'Balneário Camboriú',
                                'navegantes' => 'Navegantes',
                                'itapema' => 'Itapema',
                                'balneario-picarras' => 'Balneário Piçarras',
                                'penha' => 'Penha',
                                'bombinhas' => 'Bombinhas',
                                'porto-belo' => 'Porto Belo',
                                'camboriu' => 'Camboriú',
                                'barra-velha' => 'Barra Velha',
                                'ilhota' => 'Ilhota',
                                'florianopolis' => 'Florianópolis',
                                'gaspar' => 'Gaspar',
                                'blumenau' => 'Blumenau',
                                'brusque' => 'Brusque',
                            ];

                            $slugToLabel = static function ($value, array $dictionary = []) {
                                $raw = trim((string) $value);
                                if ($raw === '') {
                                    return '';
                                }

                                $key = strtolower($raw);
                                if (isset($dictionary[$key])) {
                                    return $dictionary[$key];
                                }

                                $text = str_replace(['_', '-'], ' ', $raw);
                                return mb_convert_case($text, MB_CASE_TITLE, 'UTF-8');
                            };

                            $nomeAlerta = trim((string) ($alerta->nome_alerta ?? ''));
                            $tituloAlerta = $nomeAlerta !== '' ? $nomeAlerta : 'Alerta #' . (int) ($alerta->id ?? 0);

                            $localPartes = array_filter([
                                $slugToLabel($alerta->bairro ?? ''),
                                $slugToLabel($alerta->cidade ?? '', $cidadeLabels),
                                trim((string) (strtoupper($alerta->estado) ?? '')),
                            ], static function ($item) {
                                return $item !== '';
                            });

                            $localizacao = !empty($localPartes)
                                ? implode(' - ', $localPartes)
                                : 'Localização não definida';

                            $filtros = [];
                            if (!empty($alerta->preco_min) || !empty($alerta->preco_max)) {
                                $precoMin = !empty($alerta->preco_min) ? 'R$ ' . moeda($alerta->preco_min) : 'Sem mínimo';
                                $precoMax = !empty($alerta->preco_max) ? 'R$ ' . moeda($alerta->preco_max) : 'Sem máximo';
                                $filtros[] = 'Preço: ' . $precoMin . ' até ' . $precoMax;
                            }

                            if (!empty($alerta->quartos_min)) {
                                $filtros[] = 'Quartos: ' . (int) $alerta->quartos_min;
                            }

                            if (!empty($alerta->banheiros_min)) {
                                $filtros[] = 'Banheiros: ' . (int) $alerta->banheiros_min;
                            }

                            if (!empty($alerta->garagens_min)) {
                                $filtros[] = 'Garagens: ' . (int) $alerta->garagens_min;
                            }

                            $filtrosDetalhados = !empty($filtros)
                                ? $filtros
                                : ['Sem filtros adicionais'];

                            $statusAtivo = (int) ($alerta->ativo ?? 0) === 1;
                            $statusTexto = $statusAtivo ? 'Ativo' : 'Inativo';
                            $criadoEm = !empty($alerta->criado) ? data($alerta->criado) : '-';

                            $cidadeConfirmacao = $slugToLabel($alerta->cidade ?? '', $cidadeLabels);
                            $ufConfirmacao = strtolower(trim((string) ($alerta->estado ?? '')));
                            $estadoConfirmacao = '';
                            if ($ufConfirmacao !== '' && function_exists('get_estado_nome')) {
                                $estadoConfirmacao = (string) get_estado_nome($ufConfirmacao);
                            }
                            if ($estadoConfirmacao === '' && !empty($alerta->estado)) {
                                $estadoConfirmacao = strtoupper((string) $alerta->estado);
                            }

                            $localizacaoConfirmacao = trim(implode(' - ', array_filter([
                                $cidadeConfirmacao,
                                $estadoConfirmacao,
                            ], static function ($item) {
                                return trim((string) $item) !== '';
                            })));

                            if ($localizacaoConfirmacao === '') {
                                $localizacaoConfirmacao = $localizacao;
                            }

                            // Path segments: estado / cidade / bairro (bairro só vai quando não tem rua)
                            $pathParams = [];
                            if (!empty($alerta->estado)) {
                                $pathParams['estado'] = strtolower(trim((string) $alerta->estado));
                            }
                            if (!empty($alerta->cidade)) {
                                $pathParams['cidade'] = trim((string) $alerta->cidade);
                            }
                            if (empty($alerta->rua) && !empty($alerta->bairro)) {
                                $pathParams['bairro'] = trim((string) $alerta->bairro);
                            }

                            // Query params: rua (quando existe) + filtros numéricos
                            $getParams = [];
                            if (!empty($alerta->rua)) {
                                $getParams['rua'] = trim((string) $alerta->rua);
                            }
                            if (!empty($alerta->preco_min)) {
                                $getParams['preco-min'] = (int) $alerta->preco_min;
                            }
                            if (!empty($alerta->preco_max)) {
                                $getParams['preco-max'] = (int) $alerta->preco_max;
                            }
                            if (!empty($alerta->quartos_min)) {
                                $getParams['quartos'] = (int) $alerta->quartos_min;
                            }
                            if (!empty($alerta->banheiros_min)) {
                                $getParams['banheiros'] = (int) $alerta->banheiros_min;
                            }
                            if (!empty($alerta->garagens_min)) {
                                $getParams['garagens'] = (int) $alerta->garagens_min;
                            }
                            if (!empty($alerta->caracteristicas)) {
                                $getParams['carac'] = (string) $alerta->caracteristicas;
                            }

                            $urlImoveis = route('imoveis', $pathParams);
                            if (!empty($getParams)) {
                                $urlImoveis .= '?' . http_build_query($getParams);
                            }
                            ?>

                            <div class="column is-4-widescreen is-6-desktop is-12-tablet dashboard-alerta-item">
                                <article class="alerta-card<?= $statusAtivo ? '' : ' is-inativo'; ?>">
                                    <div class="alerta-card__head">
                                        <h4><?= e($tituloAlerta); ?></h4>
                                        <span class="alerta-card__status"><?= $statusTexto; ?></span>
                                    </div>

                                    <div class="alerta-card__body">
                                        <p><i class="fa fa-map-marker"></i> <?= e($localizacao); ?></p>
                                        <?php foreach ($filtrosDetalhados as $filtroItem) : ?>
                                            <p><i class="fa fa-sliders"></i> <?= e($filtroItem); ?></p>
                                        <?php endforeach; ?>
                                        <p><i class="fa fa-clock-o"></i> Criado em <?= e($criadoEm); ?></p>
                                    </div>

                                    <div class="alerta-card__footer">
                                        <div class="columns is-mobile is-variable is-1">
                                            <div class="column is-7">
                                                <?php
                                                renderBtn([
                                                    'href'   => $urlImoveis,
                                                    'text'   => 'Ver Imóveis',
                                                    'class'  => 'is-primary button w100 mt0 mb0',
                                                    'icon'   => 'search',
                                                    'target' => '_blank',
                                                ]);
                                                ?>
                                            </div>

                                            <div class="column is-5">

                                                <?php
                                                renderBtn([
                                                    'elm'   => 'button',
                                                    'text'  => 'Excluir',
                                                    'class' => 'button bt-remove-alerta w100 mt0 mb0',
                                                    'icon'  => 'trash',
                                                    'attrs' => [
                                                        'data-alerta-id' => (int) $alerta->id,
                                                        'data-csrf-token' => e($csrfClienteAlerta),
                                                        'data-alerta-location' => e($localizacaoConfirmacao),
                                                        'type' => 'button',
                                                    ],
                                                ]);
                                                ?>

                                                <!-- <button
                                                    type="button"
                                                    class="button btn w100 mt0 mb0 bt-remove-alerta"
                                                    data-alerta-id="<?= (int) $alerta->id; ?>"
                                                    data-csrf-token="<?= e($csrfClienteAlerta); ?>"
                                                    data-alerta-location="<?= e($localizacaoConfirmacao); ?>"
                                                >
                                                    <i class="fa fa-trash mr5" aria-hidden="true"></i> Excluir
                                                </button> -->
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="dashboard-card dashboard-alertas-empty" style="display:none">
                <div class="card-empty">
                    <i class="fa fa-bell-o"></i>
                    <p>Você ainda não criou alertas de imóveis.</p>
                    <?php
                    renderBtn([
                        'href'  => route('imoveis'),
                        'text'  => 'Encontrar Imóveis',
                        'class' => 'is-primary button',
                    ]);
                    ?>
                </div>
            </div>

        <?php else : ?>
            <div class="dashboard-card">
                <div class="card-empty">
                    <i class="fa fa-bell-o"></i>
                    <p>Você ainda não criou alertas de imóveis.</p>
                    <?php
                    renderBtn([
                        'href'  => route('imoveis'),
                        'text'  => 'Encontrar Imóveis',
                        'class' => 'is-primary button',
                    ]);
                    ?>
                </div>
            </div>
        <?php endif; ?>

    </main>

</div>

<?php get_footer(); ?>

