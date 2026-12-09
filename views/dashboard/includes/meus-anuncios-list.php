<?php

$emptyMessage = $emptyMessage ?? 'Nenhum anúncio encontrado.';
$showCreateButton = !empty($showCreateButton);

if (!empty($qAnuncios)) :
?>
<div class="anuncios-list">
    <?php foreach ($qAnuncios as $anuncio) : ?>
        <?php
        $todasImagens = getImovelImagens((int) ($anuncio->id_empreendimento ?? 0), 999);
        $totalFotos   = is_array($todasImagens) ? count($todasImagens) : ($todasImagens ? 1 : 0);
        $thumbArquivo = is_array($todasImagens) ? ($todasImagens[0]->arquivo ?? '') : $todasImagens;
        $capaArquivo  = trim((string) ($anuncio->imagem_capa_arquivo ?? ''));
        $thumbUrl     = $capaArquivo !== ''
            ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $capaArquivo
            : ($thumbArquivo ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $thumbArquivo : '');
        $precoValor   = !empty($anuncio->preco) ? (string) $anuncio->preco : '';
        $precoLabel   = !empty($anuncio->preco) ? 'R$ ' . moeda($anuncio->preco) : 'Definir preço';

        $cidadeNome   = trim((string) ($anuncio->cidade_nome ?? ''));
        if ($cidadeNome === '') {
            $cidadeNome = get_cidade_nome((int) ($anuncio->cidade ?? 0));
        }

        $uf           = strtoupper(trim((string) ($anuncio->estado ?? '')));
        $localizacao  = trim(implode(' - ', array_filter([$cidadeNome, $uf])));

        $enderecoCompleto = trim(implode(', ', array_filter([
            $anuncio->endereco ?? '',
            $anuncio->numero ?? '',
        ])));
        $enderecoFull = trim(implode(' - ', array_filter([$enderecoCompleto, $localizacao])));
        $temEndereco  = !empty($anuncio->endereco);

        $statusValue  = (int) ($anuncio->status ?? 0);
        if ($statusValue === 1) {
            $statusLabel = 'Ativo';
            $statusClass = 'is-ativo';
            $statusIcon  = 'check-circle';
        } elseif ($statusValue === 2) {
            $statusLabel = 'Pendente';
            $statusClass = 'is-pendente';
            $statusIcon  = 'clock-o';
        } else {
            $statusLabel = 'Desativado';
            $statusClass = 'is-inativo';
            $statusIcon  = 'times-circle';
        }
        $temAlteracoesPendentes = !empty($anuncio->campos_alterados);
        $isDestaque         = ((int) ($anuncio->destaque ?? 0) === 1);
        $toggleStatusLabel  = $statusValue === 1 ? 'Desativar' : 'Ativar';
        $toggleStatusClass  = 'mt0 mb0 js-toggle-anuncio-status';
        $toggleStatusIcon   = $statusValue === 1 ? 'pause' : 'play';
        $toggleStatusAction = $statusValue === 1 ? 'desativar' : 'ativar';

        $destaqueLabel = $isDestaque ? 'Remover destaque' : 'Destacar';
        $destaqueClass  = 'mt0 mb0 js-destacar-anuncio' . ($isDestaque ? ' is-primary is-outlined' : '');

        $preco = !empty($anuncio->preco) ? 'R$ ' . moeda($anuncio->preco) : '-';

        $dataCadastro  = !empty($anuncio->criado) ? data($anuncio->criado) : '-';
        $dataAlterado  = !empty($anuncio->campos_alterados_em)
            ? data($anuncio->campos_alterados_em, 'd/m/Y H:i')
            : (!empty($anuncio->atualizado) ? data($anuncio->atualizado, 'd/m/Y H:i') : '-');

        $urlPublica   = route('imovel', ['permalink' => $anuncio->permalink, 'id_imovel' => $anuncio->id]);
        $urlEditar    = route('dashboard-meus-anuncios-cadastro', ['action' => 'editar', 'id_anuncio' => $anuncio->id]);

        $qualityScore = 0;
        $qualityMax   = 10;
        $pendentes    = [];

        if (!empty($anuncio->titulo))          $qualityScore += 1;     else $pendentes[] = 'Adicione um título.';
        if (!empty($anuncio->preco))           $qualityScore += 1.5;   else $pendentes[] = 'Defina um preço.';
        if ($totalFotos >= 1)                  $qualityScore += 0.5;   else $pendentes[] = 'Cadastre pelo menos 1 foto.';
        if ($totalFotos >= 3)                  $qualityScore += 0.5;   else if ($totalFotos >= 1) $pendentes[] = 'Cadastre mais fotos (mínimo 3).';
        if ($temEndereco)                      $qualityScore += 0.5;   else $pendentes[] = 'Cadastre o endereço.';
        if (!empty($anuncio->numero))          $qualityScore += 0.5;   else $pendentes[] = 'Cadastre o número do endereço.';
        if (mb_strlen(trim((string) ($anuncio->texto_1 ?? ''))) >= 500) $qualityScore += 1; else $pendentes[] = 'Aumente a descrição do empreendimento para 500 caracteres no mínimo.';
        if ((int) ($anuncio->total_videos ?? 0) >= 1) $qualityScore += 1; else $pendentes[] = 'Adicione um vídeo do empreendimento.';
        if (!empty($anuncio->carac_metragem))  $qualityScore += 0.5;   else $pendentes[] = 'Informe a metragem.';
        if (!empty($anuncio->carac_quartos))   $qualityScore += 0.5;   else $pendentes[] = 'Informe o número de quartos.';
        if (!empty($anuncio->carac_banheiros)) $qualityScore += 0.5;   else $pendentes[] = 'Informe o número de banheiros.';
        if (!empty($anuncio->carac_garagens))  $qualityScore += 0.5;   else $pendentes[] = 'Informe o número de vagas de garagem.';
        if (!empty($anuncio->bairro))          $qualityScore += 0.5;   else $pendentes[] = 'Informe o bairro.';
        if (!empty($anuncio->caracteristicas_imovel)) $qualityScore += 1; else $pendentes[] = 'Adicione características do imóvel.';

        $qualityScore = min($qualityScore, $qualityMax);

        if ($qualityScore >= 8) {
            $qualityLabel = 'Excelente';
            $qualityClass = 'is-great';
        } elseif ($qualityScore >= 6) {
            $qualityLabel = 'Bom';
            $qualityClass = 'is-good';
        } elseif ($qualityScore >= 4) {
            $qualityLabel = 'Precisa Melhorar';
            $qualityClass = 'is-medium';
        } else {
            $qualityLabel = 'Incompleto';
            $qualityClass = 'is-low';
        }

        $circunferencia = 169.6;
        $offset = $circunferencia - ($circunferencia * ($qualityScore / $qualityMax));

        $cardsExibidos = (int) ($anuncio->cards_exibidos_total ?? 0);
        $visualizacoesPagina = (int) ($anuncio->pagina_imovel_total ?? 0);
        $ctr = $cardsExibidos > 0 ? number_format(($visualizacoesPagina / $cardsExibidos) * 100, 2, ',', '.') . '%' : '0,00%';

        $stats = [
            ['icon' => 'fa-eye', 'label' => 'Exibições de Cards', 'value' => (int) ($anuncio->cards_exibidos_total ?? 0)],
            ['icon' => 'fa-building', 'label' => 'Visualizações Página do Imóvel', 'value' => (int) ($anuncio->pagina_imovel_total ?? 0)],
            ['icon' => 'fa-mouse-pointer', 'label' => 'Cliques', 'value' => (int) ($anuncio->cliques_total ?? 0)],
            ['icon' => 'fa-percent', 'label' => 'CTR %', 'value' => $ctr],
            ['icon' => 'fa-envelope', 'label' => 'Propostas', 'value' => (int) ($anuncio->propostas_total ?? 0)],
            ['icon' => 'fa-question-circle', 'label' => 'Perguntas', 'value' => (int) ($anuncio->perguntas_total ?? 0)],
            ['icon' => 'fa-usd', 'label' => 'Simular Financiamento', 'value' => (int) ($anuncio->simulacoes_total ?? 0)],
            ['icon' => 'fa-comment', 'label' => 'Lead WhatsApp', 'value' => (int) ($anuncio->leads_whatsapp_total ?? 0)],
        ];
        ?>
        <article class="anuncio-card is-collapsed"
            data-card-collapsed="1"
            data-anuncio-id="<?= (int) $anuncio->id; ?>"
            data-anuncio-titulo="<?= e($anuncio->titulo); ?>"
            data-anuncio-ref="<?= (int) $anuncio->id; ?>"
            data-anuncio-planta="<?= e($anuncio->planta_tipo); ?>"
            data-anuncio-preco-raw="<?= e($precoValor); ?>"
            data-anuncio-preco-display="<?= e($precoLabel); ?>"
            data-anuncio-thumb-url="<?= e($thumbUrl); ?>"
            data-anuncio-reajuste-mensal="<?= e((string) ($anuncio->reajuste_mensal ?? '')); ?>"
        >
            <div class="anuncio-card__image pb0-mobile">
                <div class="anuncio-card__image-wrap">
                    <?php if ($isDestaque) : ?>
                    <span class="anuncio-card__featured-badge">
                        <i class="fa fa-star"></i> Destaque
                    </span>
                    <?php endif; ?>

                    <?php if ($thumbUrl) : ?>
                    <a href="<?= e($urlPublica); ?>" target="_blank">
                        <img src="<?= e($thumbUrl); ?>" alt="<?= e($anuncio->titulo); ?>" loading="lazy">
                    </a>
                    <?php else : ?>
                    <span class="anuncio-card__thumb-placeholder"><i class="fa fa-bullhorn"></i></span>
                    <?php endif; ?>

                    <?php if ($totalFotos > 0) : ?>
                    <span class="anuncio-card__photo-count">
                        <i class="fa fa-picture-o"></i> <?= $totalFotos ?>
                    </span>
                    <?php endif; ?>

                    <div
                        class="anuncio-card__price color-primary fs-16 js-edit-anuncio-preco"
                        role="button"
                        tabindex="0"
                        title="Alterar preço"
                        data-anuncio-id="<?= (int) $anuncio->id; ?>"
                        data-csrf-token="<?= e($csrfAnuncio); ?>"
                    >
                        <span class="anuncio-card__price-label"><?= e($precoLabel); ?></span>
                        <i class="fa fa-pencil anuncio-card__price-icon" aria-hidden="true"></i>
                    </div>
                </div>

                <div class="anuncio-card__image-meta" hidden>
                    <ul class="anuncio-card__meta-list">
                        <li><i class="fa fa-picture-o"></i> <?= $totalFotos ?> foto(s)</li>
                        <li><i class="fa fa-clock-o"></i> Alterado em: <strong><?= e($dataAlterado); ?></strong></li>
                        <li><i class="fa fa-calendar"></i> Cadastrado: <strong><?= e($dataCadastro); ?></strong></li>
                        <li><i class="fa fa-map-marker"></i> Endereço: <strong><?= $temEndereco ? 'Sim' : 'Não'; ?></strong></li>
                    </ul>
                </div>

                <div class="anuncio-card__quality" hidden>
                    <span class="anuncio-card__quality-title">
                        <i class="fa fa-star"></i> Qualidade
                    </span>

                    <div class="quality-ring">
                        <svg viewBox="0 0 60 60">
                            <circle class="quality-ring__bg" cx="30" cy="30" r="27"></circle>
                            <circle class="quality-ring__fill" cx="30" cy="30" r="27"
                                stroke-dasharray="<?= $circunferencia ?>"
                                stroke-dashoffset="<?= $offset ?>"></circle>
                        </svg>
                        <span class="quality-ring__value">
                            <?= number_format($qualityScore, 1, '.', ''); ?><small><?php echo $MOBILE?'/':''; echo $qualityMax; ?></small>
                        </span>
                    </div>
                    <span class="quality-label <?= $qualityClass ?>"><?= e($qualityLabel); ?></span>

                    <?php if (!empty($pendentes)) : ?>
                    <div class="quality-tooltip-wrapper">
                        <button type="button" class="quality-tooltip-btn js-quality-tooltip" aria-label="O que falta para melhorar a nota?" aria-expanded="false">
                            <i class="fa fa-question"></i>
                        </button>
                        <div class="quality-tooltip-content">
                            <p class="quality-tooltip-title">O que falta para melhorar a nota:</p>
                            <ul>
                                <?php foreach ($pendentes as $p) : ?>
                                <li><?= e($p); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="anuncio-card__body">
                <div class="anuncio-card__header">
                    <div class="anuncio-card__info">
                        <span class="anuncio-card__status-badge js-anuncio-status-badge <?= $statusClass ?>" title="<?= e($statusLabel); ?>" aria-label="<?= e($statusLabel); ?>" data-anuncio-status="<?= (int) $statusValue; ?>">
                            <i class="fa fa-<?= e($statusIcon); ?>"></i>
                            <small><?= e($statusLabel); ?></small>
                        </span>

                        <span class="anuncio-card__ref fs-11 ml15-mobile"> Ref. <?= e($anuncio->id); ?></span>

                        <h3 class="mb10 mt15-mobile"><a href="<?= e($urlPublica); ?>"><?= e($anuncio->titulo); ?></a></h3>

                        <div class="columns is-variable is-6 is-multiline mt10 mb0">
                            <div class="column is-6 pb0-mobile">
                                <p class="fs-14"><i class="fa fa-lg fa-object-group color-primary mr5 is-hidden-mobile"></i> Tipo de Planta: <strong class="fs-12 color-primary"><?= e($anuncio->planta_tipo); ?></strong></p>
                            </div>
                            <div class="column pt5-mobile pb5-mobile">
                                <p class="fs-14"><i class="fa fa-lg fa-building-o color-primary mr5 is-hidden-mobile"></i> Empreendimento: <strong class="color-primary"><?= e($anuncio->empreendimento); ?></strong></p>
                            </div>
                        </div>

                        <!-- <p class="anuncio-card__address fs-14 mt5">
                            <i class="fa fa-lg fa-map-marker color-primary"></i>
                            <?//= e($enderecoFull ?: '-'); ?>
                        </p> -->

                        <?php if ($temAlteracoesPendentes) : ?>
                            <div class="mt10">
                                <span class="tag is-warning is-light is-small">Aguardando aprovação</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="anuncio-card__stats" hidden>
                    <?php foreach ($stats as $stat) : ?>
                    <div class="stat-box">
                        <span class="stat-box__icon"><i class="fa <?= $stat['icon'] ?>"></i></span>
                        <span class="stat-box__label"><?= e($stat['label']); ?></span>
                        <span class="stat-box__value"><?= e((string) $stat['value']); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="anuncio-card__actions">
                    <div class="anuncio-card__actions-group">
                        <?php
                        renderBtn([
                            'href'  => $urlEditar,
                            'text'  => 'Editar',
                            'class' => 'is-primary mt0 mb0',
                            'icon'  => 'edit',
                        ]);

                        // Botão "Mais ações" (visível apenas no mobile)
                        renderBtn([
                            'elm'   => 'button',
                            'text'  => 'Mais ações',
                            'class' => 'mt0 mb0 js-toggle-more-actions is-hidden-tablet',
                            'icon'  => 'ellipsis-h',
                            'attrs' => [
                                'type' => 'button',
                                'aria-expanded' => 'false',
                                'aria-haspopup' => 'true',
                            ],
                        ]);
                        ?>

                        <div class="anuncio-card__actions-dropdown">
                            <?php
                            renderBtn([
                                'elm'   => 'button',
                                'text'  => $destaqueLabel,
                                'class' => $destaqueClass,
                                'icon'  => 'star',
                                'attrs' => [
                                    'type' => 'button',
                                    'data-anuncio-id' => (int) $anuncio->id,
                                    'data-anuncio-titulo' => $anuncio->titulo,
                                    'data-csrf-token' => $csrfAnuncio,
                                    'data-anuncio-destaque' => $isDestaque ? '1' : '0',
                                ],
                            ]);

                            renderBtn([
                                'elm'   => 'button',
                                'text'  => $toggleStatusLabel,
                                'class' => $toggleStatusClass,
                                'icon'  => $toggleStatusIcon,
                                'attrs' => [
                                    'type' => 'button',
                                    'data-anuncio-id' => (int) $anuncio->id,
                                    'data-anuncio-titulo' => $anuncio->titulo,
                                    'data-csrf-token' => $csrfAnuncio,
                                    'data-anuncio-status' => $statusValue,
                                    'data-anuncio-acao' => $toggleStatusAction,
                                ],
                            ]);

                            renderBtn([
                                'href'   => $urlPublica,
                                'text'   => 'Ver planta',
                                'class'  => 'mt0 mb0',
                                'icon'   => 'external-link',
                                'target' => '_blank',
                            ]);

                            renderBtn([
                                'elm'   => 'button',
                                'text'  => 'Excluir',
                                'class' => 'mt0 mb0 js-delete-anuncio',
                                'icon'  => 'trash',
                                'attrs' => [
                                    'type' => 'button',
                                    'data-anuncio-id' => (int) $anuncio->id,
                                    'data-anuncio-titulo' => $anuncio->titulo,
                                    'data-csrf-token' => $csrfAnuncio,
                                ],
                            ]);
                            ?>
                        </div>
                    </div>

                    <div class="anuncio-card__actions-toggle mt20-mobile">
                        <?php
                        renderBtn([
                            'elm'   => 'button',
                            'text'  => 'Mostrar mais' . ($MOBILE ? ' detalhes' : ''),
                            'class' => 'mt0 mb0 js-toggle-anuncio-card-details is-light',
                            'icon'  => 'angle-down',
                            'attrs' => [
                                'type' => 'button',
                                'aria-expanded' => 'false',
                            ],
                        ]);
                        ?>
                    </div>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php else : ?>
<div class="dashboard-card">
    <div class="card-empty">
        <i class="fa fa-bullhorn"></i>
        <p><?= e($emptyMessage); ?></p>
        <?php if ($showCreateButton) : ?>
            <?php
            renderBtn([
                'href'  => route('dashboard-meus-anuncios-cadastro', ['action' => 'adicionar']),
                'text'  => 'Criar novo anúncio',
                'class' => 'is-primary mb0',
                'icon'  => 'plus',
            ]);
            ?>
        <?php endif; ?>


        <?php if (!$temEmpreendimentos) : ?>
            <?php
            renderBtn([
                'href'  => $empreendimentoCadastroUrl,
                'text'  => 'Novo empreendimento',
                'class' => 'is-primary mb0',
                'icon'  => 'building-o',
            ]);
            ?>
        <?php endif; ?>




    </div>
</div>
<?php endif; ?>