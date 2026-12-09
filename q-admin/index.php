<?php
require __DIR__ . "/config.php";


# GET DATABASE --------------------------------------------------------------------------------------------------- 

$contConstrutoras  	= $db->get_var("SELECT COUNT(id) FROM ".$tables['CONSTRUTORAS']." WHERE status = '1'");
$contEmpreendimentosPendentes = (int) $db->get_var("SELECT COUNT(id) FROM ".$tables['EMPREENDIMENTOS']." WHERE status = '2'");
$contEmpreendimentosAlteracoesPendentes = (int) $db->get_var("SELECT COUNT(id) FROM ".$tables['EMPREENDIMENTOS']." WHERE COALESCE(TRIM(campos_alterados), '') <> '' AND campos_alterados <> '[]'");

if (strtolower(trim((string) ($categoriaUser ?? ''))) === 'master') {

	$contPlantas			= $db->get_var("SELECT COUNT(id) FROM ".$tables['IMOVEIS']." WHERE status = '1'");
	$contPlantasPendentes	= $db->get_var("SELECT COUNT(id) FROM ".$tables['IMOVEIS']." WHERE status = '2'");
	$contPlantasDesativadas = (int) $db->get_var("SELECT COUNT(id) FROM ".$tables['IMOVEIS']." WHERE status = '0'");
	$contAlteracoesCamposPendentes = (int) $db->get_var("SELECT COUNT(id) FROM ".$tables['IMOVEIS']." WHERE campos_alterados IS NOT NULL AND campos_alterados <> '' AND campos_alterados <> '[]'");
	$contImagensPendentes = 0;

	if (!empty($tables['IMOVEIS_IMAGENS_PENDENTES'])) {
		$contImagensPendentes = (int) $db->get_var("SELECT COUNT(id) FROM ".$tables['IMOVEIS_IMAGENS_PENDENTES']." WHERE status_aprovacao = '2'");
	}

	$contAlteracoesPendentes = $contAlteracoesCamposPendentes + $contImagensPendentes;
	$contConstrutorasPeriodoGratuitoProximo = (int) $db->get_var(
		"SELECT COUNT(DISTINCT c.id) FROM {$tables['CONSTRUTORAS']} c WHERE 1=1 " . getConstrutorasPeriodoGratuitoProximoWhere()
	);
	$contConstrutorasConteudoDesativado = (int) $db->get_var(
		"SELECT COUNT(DISTINCT c.id) FROM {$tables['CONSTRUTORAS']} c WHERE 1=1 " . getConstrutorasConteudoDesativadoWhere()
	);

}

$qContratosPendentesAprovacao = $db->get_results("SELECT 
		cc.id,
		cc.titulo,
		cc.aprovado,
		cc.criado,
		cc.id_construtora,
		cn.nome_fantasia,
		cn.razao_social
	FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
	INNER JOIN {$tables['CONSTRUTORAS']} cn ON cn.id = cc.id_construtora
	WHERE cc.aprovado IS NULL OR cc.aprovado <> 1
	ORDER BY cc.criado DESC, cc.id DESC
	LIMIT 5") ?: [];

$contFaturasPendentesGeracao = get_faturas_pendentes_geracao_count();

$qFaturasPendentesGeracao = $db->get_results("SELECT
		c.id,
		c.nome_fantasia,
		c.razao_social,
		c.criado,
		p.titulo AS plano_nome
	FROM {$tables['CONSTRUTORAS']} c
	LEFT JOIN {$tables['PLANOS_ANUNCIOS']} p ON p.id = c.id_plano
	WHERE (p.gratuito IS NULL OR p.gratuito <> 1)
		AND EXISTS (
			SELECT 1
			FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
			WHERE cc.id_construtora = c.id
				AND cc.assinado_em IS NOT NULL
				AND cc.assinado_em <> '0000-00-00 00:00:00'
			LIMIT 1
		)
		AND NOT EXISTS (
			SELECT 1
			FROM {$tables['CONSTRUTORAS_FATURAS']} f
			WHERE f.id_construtora = c.id
			LIMIT 1
		)
	ORDER BY c.criado DESC, c.id DESC
	LIMIT 5") ?: [];

# -----------------------------------------------------------------------------------------------------------------


if ( $_GET['error'] ) {
	$alertFail 	  = true;
	$alertMessage = 'Atenção, você tentou acessar uma página sem permissão!';
}

$_header['titulo'] = 'Dashboard - Início';
$_header['icon']   = 'television';


if( !empty(GOOGLE_ANALYTICS_PROPERTY_ID) ) add_javascript(["chart.js", "script-analytics.js"]);


get_header_gestor();
get_barra_header();


echo '<div class="row dashboard-admin-cards mt40">';

# colors available => [ green, red, blue, yellow, purple ]
# icons => https://fontawesome.com/v4/icons/

get_card_dashboard($contConstrutoras, 'Construtoras próprias ativas', 'check-circle', 'blue', 6, HTTP_GESTOR . 'list/construtoras.php?status=1', ['featured' => true, 'badge' => 'Ativo']);

get_card_dashboard($contEmpreendimentosPendentes, 'Empreendimentos pendentes', 'clock-o', 'yellow', 3, HTTP_GESTOR . 'list/empreendimentos.php?status=2', ['featured' => true, 'badge' => 'Pendente']);

get_card_dashboard($contEmpreendimentosAlteracoesPendentes, 'Alterações pendentes (Emp)', 'pencil-square-o', 'red', 3, HTTP_GESTOR . 'list/empreendimentos-pendentes.php', ['featured' => true, 'badge' => 'Pendente']);

if (strtolower(trim((string) ($categoriaUser ?? ''))) === 'master') {
	?>
	</div>
	
	<div class="row dashboard-admin-cards mt10">
	<?php
	$contPlantasTotal = (int) $db->get_var("SELECT COUNT(id) FROM ".$tables['IMOVEIS']);
	get_card_dashboard($contPlantasTotal, 'Plantas totais', 'file-text-o', 'purple', 3, HTTP_GESTOR . 'list/imoveis.php', ['featured' => true, 'badge' => 'Resumo']);
	get_card_dashboard($contPlantas, 'Plantas publicadas', 'eye', 'green', 3, HTTP_GESTOR . 'list/imoveis.php?status=1', ['featured' => true, 'badge' => 'Ativo']);
	get_card_dashboard($contPlantasPendentes, 'Plantas pendentes', 'clock-o', 'yellow', 3, HTTP_GESTOR . 'list/imoveis.php?status=2', ['featured' => true, 'badge' => 'Pendente']);
	get_card_dashboard($contAlteracoesPendentes, 'Alterações pendentes', 'pencil-square-o', 'red', 3, HTTP_GESTOR . 'list/imoveis-pendentes.php', ['featured' => true, 'badge' => 'Pendente']);
	?>
	</div>
	<?php
}

if (strtolower(trim((string) ($categoriaUser ?? ''))) !== 'master') {
	?>
	</div>
	<?php
}

if (strtolower(trim((string) ($categoriaUser ?? ''))) === 'master') {
	$contContratosPendentesAprovacao = get_contratos_pendentes_aprovacao_count();
	?>
	<div class="row mt20">
		<div class="col-xs-12 col-md-8 col-lg-6">
			<div class="dashboard-contract-card waypoint animation_bottom_d1 animated <?= !empty($qContratosPendentesAprovacao) ? '' : 'is-empty'; ?>">
				<div class="dashboard-contract-card__header">
					<div>
						<span class="dashboard-contract-card__eyebrow">Ação pendente</span>
						<h3 class="dashboard-contract-card__title">Contratos sem aprovação</h3>
					</div>
					<span class="dashboard-contract-card__count"><?= (int) $contContratosPendentesAprovacao; ?></span>
				</div>

				<?php if (!empty($qContratosPendentesAprovacao)) : ?>
					<div class="dashboard-contract-card__body">
						<p class="dashboard-contract-card__text">Últimos contratos gerados que ainda aguardam aprovação gerencial.</p>
						<div class="dashboard-contract-card__list">
							<?php foreach ($qContratosPendentesAprovacao as $contratoPendente) : ?>
								<?php
									$idConstrutora = (int) ($contratoPendente->id_construtora ?? 0);
									$nomeConstrutora = trim((string) ($contratoPendente->nome_fantasia ?? ''));
									if ($nomeConstrutora === '') {
										$nomeConstrutora = trim((string) ($contratoPendente->razao_social ?? ''));
									}
									if ($nomeConstrutora === '') {
										$nomeConstrutora = 'Construtora';
									}

									$linkContrato = HTTP_GESTOR . 'form/contratos.php?id=' . $idConstrutora;
									$tituloContrato = trim((string) ($contratoPendente->titulo ?? ''));
									if ($tituloContrato === '') {
										$tituloContrato = 'Contrato sem título';
									}
								?>
								<a href="<?= e($linkContrato); ?>" class="dashboard-contract-card__item">
									<div class="dashboard-contract-card__item-left">
										<strong><?= e($nomeConstrutora); ?></strong>
										<span><?= e($tituloContrato); ?></span>
									</div>
									<div class="dashboard-contract-card__item-right">
										<span class="dashboard-contract-card__badge">Pendente</span>
										<?php if (!empty($contratoPendente->criado)) : ?>
											<small><?= e(data($contratoPendente->criado, DATETIME_FORMAT)); ?></small>
										<?php endif; ?>
									</div>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php else : ?>
					<div class="dashboard-contract-card__body">Nenhum contrato pendente de aprovação no momento.</div>
				<?php endif; ?>
			</div>
		</div>

		<div class="col-xs-12 col-md-8 col-lg-6">
			<div class="dashboard-contract-card waypoint animation_bottom_d1 animated <?= !empty($qFaturasPendentesGeracao) ? '' : 'is-empty'; ?>">
				<div class="dashboard-contract-card__header">
					<div>
						<span class="dashboard-contract-card__eyebrow">Ação pendente</span>
						<h3 class="dashboard-contract-card__title">Geração de Faturas</h3>
					</div>
					<span class="dashboard-contract-card__count"><?= (int) $contFaturasPendentesGeracao; ?></span>
				</div>

				<?php if (!empty($qFaturasPendentesGeracao)) : ?>
					<div class="dashboard-contract-card__body">
						<p class="dashboard-contract-card__text">Construtoras com plano pago, contrato aceito e sem faturas cadastradas.</p>
						<div class="dashboard-contract-card__list">
							<?php foreach ($qFaturasPendentesGeracao as $construtoraPendente) : ?>
								<?php
									$idConstrutoraPendente = (int) ($construtoraPendente->id ?? 0);
									$nomeConstrutoraPendente = trim((string) ($construtoraPendente->nome_fantasia ?? ''));
									if ($nomeConstrutoraPendente === '') {
										$nomeConstrutoraPendente = trim((string) ($construtoraPendente->razao_social ?? ''));
									}
									if ($nomeConstrutoraPendente === '') {
										$nomeConstrutoraPendente = 'Construtora';
									}

									$planoNomePendente = trim((string) ($construtoraPendente->plano_nome ?? 'Sem plano'));
									$linkFinanceiro = HTTP_GESTOR . 'form/financeiro.php?id=' . $idConstrutoraPendente;
								?>
								<a href="<?= e($linkFinanceiro); ?>" class="dashboard-contract-card__item">
									<div class="dashboard-contract-card__item-left">
										<strong><?= e($nomeConstrutoraPendente); ?></strong>
										<span><?= e($planoNomePendente); ?></span>
									</div>
									<div class="dashboard-contract-card__item-right">
										<span class="dashboard-contract-card__badge">Gerar fatura</span>
									</div>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php else : ?>
					<div class="dashboard-contract-card__body">Nenhuma construtora pendente de geração de fatura no momento.</div>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div class="row dashboard-admin-cards mt20">
		<?php
		get_card_dashboard($contPlantasDesativadas, 'Plantas desativadas', 'ban', 'red', 4, HTTP_GESTOR . 'list/imoveis.php?status=0', ['featured' => true, 'badge' => 'Desativada']);
		get_card_dashboard($contConstrutorasPeriodoGratuitoProximo, 'Construtoras que desativarão em 10 dias', 'clock-o', 'yellow', 4, HTTP_GESTOR . 'list/construtoras.php?situacao_conteudo=periodo_gratuito_10_dias', ['featured' => true, 'badge' => 'Plano fundador']);
		get_card_dashboard($contConstrutorasConteudoDesativado, 'Construtoras desativadas', 'building-o', 'red', 4, HTTP_GESTOR . 'list/construtoras.php?situacao_conteudo=conteudo_desativado', ['featured' => true, 'badge' => 'Conteúdo inativo']);
		?>
	</div>
	<?php
}
?>


<?php if( !empty(GOOGLE_ANALYTICS_PROPERTY_ID) ) { ?>

<div class="g-analytics mt60 mb100 waypoint animation_bottom_d1 animated">
	<div class="box-loading"><span class="waypoint animation_scale animated fa fa-bar-chart"></span> Carregando informações de acesso, aguarde...</div>
</div>

<?php } ?>



<?php get_footer_gestor(); ?>