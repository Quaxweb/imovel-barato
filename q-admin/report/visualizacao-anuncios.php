<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;

add_javascript([
    'chart.js',
    'report-visualizacao-anuncios.js'
]);

get_header_gestor();
get_barra_header();
?>

<div class="financeiro-report-page">
    <div class="financeiro-report-filter mt20 mb20">
        <form method="get" class="row">
            <div class="form-group col-md-4">
                <label for="metrica">Métrica</label>
                <select name="metrica" id="metrica" class="form-control input-sm">
                    <?php foreach ($metricasDisponiveis as $valor => $rotulo) : ?>
                        <option value="<?= e($valor); ?>" <?= ($metricaSelecionada === $valor ? 'selected' : ''); ?>><?= e($rotulo); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-md-3">
                <label for="mes_referencia">Filtrar por mês</label>
                <select name="mes_referencia" id="mes_referencia" class="form-control input-sm">
                    <option value="">Todo o período</option>
                    <?php foreach ((array) $qMesesReferencia as $itemMes) : ?>
                        <?php
                        $anoRef = (int) ($itemMes->ano ?? 0);
                        $mesRef = (int) ($itemMes->mes ?? 0);
                        $valorRef = sprintf('%04d-%02d', $anoRef, $mesRef);
                        $labelRef = trim(get_mes(str_pad((string) $mesRef, 2, '0', STR_PAD_LEFT)) . ' / ' . $anoRef);
                        ?>
                        <option value="<?= e($valorRef); ?>" <?= ($mesReferenciaFiltro === $valorRef ? 'selected' : ''); ?>><?= e($labelRef); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-md-5">
                <label>&nbsp;</label>
                <div>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-filter"></i> Filtrar</button>
                    <a href="<?= HTTP_GESTOR; ?>report/visualizacao-anuncios.php" class="btn btn-default btn-sm"><i class="fa fa-eraser"></i> Limpar</a>
                </div>
            </div>
        </form>
    </div>

    <div class="row">
        <div class="col-md-3 col-sm-6">
            <div class="financeiro-report-card">
                <div class="financeiro-report-card__icon"><i class="fa fa-bar-chart"></i></div>
                <div class="financeiro-report-card__content">
                    <strong><?= number_format($resumo['total_periodo'], 0, ',', '.'); ?></strong>
                    <small>Total no período</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="financeiro-report-card financeiro-report-card--pago">
                <div class="financeiro-report-card__icon"><i class="fa fa-calculator"></i></div>
                <div class="financeiro-report-card__content">
                    <strong><?= number_format($resumo['media_por_imovel'], 1, ',', '.'); ?></strong>
                    <small>Média por imóvel</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="financeiro-report-card financeiro-report-card--a-vencer">
                <div class="financeiro-report-card__icon"><i class="fa fa-trophy"></i></div>
                <div class="financeiro-report-card__content">
                    <strong><?= $resumo['top1_total']; ?></strong>
                    <small title="<?= e($resumo['top1_titulo']); ?>">Top 1: #<?= $resumo['top1_id']; ?> - <?= e(mb_strlen($resumo['top1_titulo']) > 20 ? mb_substr($resumo['top1_titulo'], 0, 17) . '...' : $resumo['top1_titulo']); ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="financeiro-report-card financeiro-report-card--vencido">
                <div class="financeiro-report-card__icon"><i class="fa fa-building-o"></i></div>
                <div class="financeiro-report-card__content">
                    <strong><?= $resumo['imoveis_ativos']; ?></strong>
                    <small>Imóveis ativos</small>
                </div>
            </div>
        </div>
    </div>

    <div class="financeiro-report-chart-box mt10">
        <h3 class="mt0 mb20">Top 10 - <?= e($metricasDisponiveis[$metricaSelecionada]); ?></h3>
        <div class="financeiro-report-chart-canvas-wrap" id="viz-anuncios-chart-wrap">
            <canvas id="report-viz-anuncios-chart"></canvas>
            <div class="financeiro-report-chart-empty">Sem dados para o filtro selecionado.</div>
        </div>
    </div>

    <div class="table-responsive mt20">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th data-sorter="false" width="5%">#</th>
                    <th data-sorter="false">Imóvel / Anúncio</th>
                    <th data-sorter="false">Empreendimento</th>
                    <th data-sorter="false">Construtora</th>
                    <th data-sorter="false" class="text-center">Quantidade</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($qTopImoveis)) : ?>
                    <?php $posicao = 1; foreach ($qTopImoveis as $imovel) : ?>
                        <tr>
                            <td class="text-center"><?= $posicao++; ?></td>
                            <td>
                                <a href="<?= HTTP_GESTOR; ?>form/imoveis.php?id=<?= (int) $imovel->id; ?>" target="_blank">
                                    <?= e(trim((string) ('#' . $imovel->id . ' - ' . $imovel->titulo ?? 'Imóvel #' . $imovel->id))); ?>
                                </a>
                            </td>
                            <td><?= e(trim((string) ($imovel->empreendimento_titulo ?? '-'))); ?></td>
                            <td><?= e(trim((string) ($imovel->construtora_nome ?? '-'))); ?></td>
                            <td class="text-center"><strong><?= number_format((int) ($imovel->total ?? 0), 0, ',', '.'); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="5" class="text-center">Nenhum dado encontrado para o filtro selecionado.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script type="application/json" id="report-viz-anuncios-data"><?php echo json_encode($dadosGrafico, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>

<?php get_footer_gestor(); ?>
