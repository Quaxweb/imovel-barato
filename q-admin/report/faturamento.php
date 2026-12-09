<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;

add_javascript([
	'chart.js',
	'report-faturamento.js'
]);

get_header_gestor();
get_barra_header();
?>

<div class="financeiro-report-page">
	<div class="financeiro-report-filter mt20 mb20">
		<form method="get" class="row">
			<div class="form-group col-md-4">
				<label for="mes_referencia">Filtrar por mês</label>
				<select name="mes_referencia" id="mes_referencia" class="form-control input-sm">
					<option value="">Todos os meses</option>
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
			<div class="form-group col-md-8">
				<label>&nbsp;</label>
				<div>
					<button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-filter"></i> Filtrar</button>
					<a href="<?= HTTP_GESTOR; ?>report/faturamento.php" class="btn btn-default btn-sm"><i class="fa fa-eraser"></i> Limpar</a>
				</div>
			</div>
		</form>
	</div>

	<div class="row">
		<div class="col-md-3 col-sm-6">
			<div class="financeiro-report-card">
				<div class="financeiro-report-card__icon"><i class="fa fa-bar-chart"></i></div>
				<div class="financeiro-report-card__content">
					<strong>R$ <?= moeda($faturamentoResumo['total_faturado'] ?? 0, 2); ?></strong>
					<small>Total faturado</small>
				</div>
			</div>
		</div>
		<div class="col-md-3 col-sm-6">
			<div class="financeiro-report-card financeiro-report-card--pago">
				<div class="financeiro-report-card__icon"><i class="fa fa-check-circle"></i></div>
				<div class="financeiro-report-card__content">
					<strong>R$ <?= moeda($faturamentoResumo['total_pago'] ?? 0, 2); ?></strong>
					<small>Total recebido</small>
				</div>
			</div>
		</div>
		<div class="col-md-3 col-sm-6">
			<div class="financeiro-report-card financeiro-report-card--a-vencer">
				<div class="financeiro-report-card__icon"><i class="fa fa-clock-o"></i></div>
				<div class="financeiro-report-card__content">
					<strong>R$ <?= moeda($faturamentoResumo['total_a_vencer'] ?? 0, 2); ?></strong>
					<small>Total a vencer</small>
				</div>
			</div>
		</div>
		<div class="col-md-3 col-sm-6">
			<div class="financeiro-report-card financeiro-report-card--vencido">
				<div class="financeiro-report-card__icon"><i class="fa fa-exclamation-triangle"></i></div>
				<div class="financeiro-report-card__content">
					<strong>R$ <?= moeda($faturamentoResumo['total_vencido'] ?? 0, 2); ?></strong>
					<small>Total vencido</small>
				</div>
			</div>
		</div>
	</div>

	<div class="financeiro-report-chart-box mt10">
		<h3 class="mt0 mb20">Evolução mensal</h3>
		<div class="financeiro-report-chart-canvas-wrap" id="financeiro-report-chart-wrap">
			<canvas id="report-faturamento-chart"></canvas>
			<div class="financeiro-report-chart-empty">Sem dados para o filtro selecionado.</div>
		</div>
	</div>

	<div class="table-responsive mt20">
		<table class="table table-striped table-hover">
			<thead>
				<tr>
					<th data-sorter="false">Mês / Ano</th>
					<th data-sorter="false" class="text-center">Qtde. Faturas</th>
					<th data-sorter="false">Total Faturado</th>
					<th data-sorter="false">Total Recebido</th>
					<th data-sorter="false">Total a Vencer</th>
					<th data-sorter="false">Total Vencido</th>
					<th data-sorter="false" class="text-center">Taxa Recebimento</th>
				</tr>
			</thead>
			<tbody>
				<?php if (!empty($qResumoMensal)) : ?>
					<?php foreach ((array) $qResumoMensal as $linha) : ?>
						<?php
						$mesLinha = (int) ($linha->mes ?? 0);
						$anoLinha = (int) ($linha->ano ?? 0);
						$totalFaturadoLinha = (float) ($linha->total_faturado ?? 0);
						$totalPagoLinha = (float) ($linha->total_pago ?? 0);
						$totalAVencerLinha = (float) ($linha->total_a_vencer ?? 0);
						$totalVencidoLinha = (float) ($linha->total_vencido ?? 0);
						$taxaRecebimento = ($totalFaturadoLinha > 0)
							? (($totalPagoLinha / $totalFaturadoLinha) * 100)
							: 0;
						?>
						<tr>
							<td><strong><?= e(trim(get_mes(str_pad((string) $mesLinha, 2, '0', STR_PAD_LEFT)) . ' / ' . $anoLinha)); ?></strong></td>
							<td class="text-center"><?= (int) ($linha->total_faturas ?? 0); ?></td>
							<td>R$ <?= moeda($totalFaturadoLinha, 2); ?></td>
							<td>R$ <?= moeda($totalPagoLinha, 2); ?></td>
							<td>R$ <?= moeda($totalAVencerLinha, 2); ?></td>
							<td>R$ <?= moeda($totalVencidoLinha, 2); ?></td>
							<td class="text-center"><?= number_format($taxaRecebimento, 1, ',', '.'); ?>%</td>
						</tr>
					<?php endforeach; ?>
				<?php else : ?>
					<tr>
						<td colspan="7" class="text-center">Nenhum dado de faturamento encontrado.</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>

<script type="application/json" id="report-faturamento-data"><?php echo json_encode($dadosGraficoFaturamento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>

<?php get_footer_gestor(); ?>
