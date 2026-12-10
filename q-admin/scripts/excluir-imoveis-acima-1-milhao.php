<?php
/*
|--------------------------------------------------------------------------
| Exclui imóveis (plantas/unidades) com preço acima de R$ 1.000.000
|--------------------------------------------------------------------------
| Remove o imóvel, suas plantas baixas (adm_imoveis_plantas) com os arquivos
| de imagem, a galeria do imóvel e os registros dependentes.
|
| Uso (navegador):
|   .../q-admin/scripts/excluir-imoveis-acima-1-milhao.php?key=CHAVE              -> simulação
|   .../q-admin/scripts/excluir-imoveis-acima-1-milhao.php?key=CHAVE&executar=1   -> exclui de fato
|
| CHAVE = md5(HASH . 'limite-1-milhao') — exibida na tela de erro em localhost.
| Faça backup do banco e de uploads/imoveis antes de executar.
*/

require __DIR__ . '/../../app/config.php';

@set_time_limit(0);
header('Content-Type: text/html; charset=utf-8');

const PRECO_LIMITE = 1000000;

$chave = md5(HASH . 'limite-1-milhao');
if (($_GET['key'] ?? '') !== $chave) {
	http_response_code(403);
	exit('Acesso negado.' . (LOCALHOST ? " Use ?key={$chave}" : ''));
}

$executar = !empty($_GET['executar']);
$T = $tables;
$dirImoveis = ROOT_UPLOADS_IMOVEIS;

/** Variações geradas pelo upload: original, tb-, sm-, md-, lg- e .webp/.jpg/.png */
function arquivosDaImagem(string $arquivo): array {
	$arquivo = trim($arquivo);
	if ($arquivo === '') return [];
	$base = pathinfo($arquivo, PATHINFO_FILENAME);
	$nomes = array_unique([$arquivo, "{$base}.webp", "{$base}.jpg", "{$base}.jpeg", "{$base}.png"]);
	$lista = [];
	foreach (['', 'tb-', 'sm-', 'md-', 'lg-'] as $pfx) {
		foreach ($nomes as $n) $lista[] = $pfx . $n;
	}
	return $lista;
}

function apagarArquivos(string $dir, string $arquivo, bool $executar, int &$contador): void {
	foreach (arquivosDaImagem($arquivo) as $f) {
		if (is_file($dir . $f)) {
			$contador++;
			if ($executar) @unlink($dir . $f);
		}
	}
}

# Empreendimentos que hoje têm imóveis
$empComImoveisAntes = (int) $db->get_var("SELECT COUNT(DISTINCT id_empreendimento) FROM {$T['IMOVEIS']} WHERE id_empreendimento IS NOT NULL");

$imoveis = $db->get_results("SELECT id, id_empreendimento, titulo, preco FROM {$T['IMOVEIS']} WHERE preco > " . PRECO_LIMITE) ?: [];
$idsImoveis = array_map(fn($r) => (int) $r->id, $imoveis);
$idsEmpAfetados = array_values(array_unique(array_filter(array_map(fn($r) => (int) $r->id_empreendimento, $imoveis))));

$stats = [
	'imoveis'               => count($idsImoveis),
	'plantas_baixas'        => 0, // registros em adm_imoveis_plantas
	'plantas_baixas_com_img'=> 0,
	'arquivos_plantas'      => 0, // arquivos físicos (todas as variações)
	'galeria'               => 0,
	'arquivos_galeria'      => 0,
];

if ($idsImoveis) {
	$in = implode(',', $idsImoveis);

	$plantas = $db->get_results("SELECT id, imagem FROM {$T['IMOVEIS_PLANTAS']} WHERE id_imovel IN ({$in})") ?: [];
	$stats['plantas_baixas'] = count($plantas);
	foreach ($plantas as $p) {
		if (trim((string) $p->imagem) === '') continue;
		$stats['plantas_baixas_com_img']++;
		apagarArquivos($dirImoveis, (string) $p->imagem, $executar, $stats['arquivos_plantas']);
	}

	$galeria = $db->get_results("SELECT id, arquivo FROM {$T['IMOVEIS_IMG']} WHERE id_galeria IN ({$in})") ?: [];
	$stats['galeria'] = count($galeria);
	foreach ($galeria as $g) {
		apagarArquivos($dirImoveis, (string) $g->arquivo, $executar, $stats['arquivos_galeria']);
	}

	if ($executar) {
		$db->query('START TRANSACTION');
		$db->query("DELETE FROM {$T['IMOVEIS_PLANTAS']} WHERE id_imovel IN ({$in})");
		$db->query("DELETE FROM {$T['IMOVEIS_IMG']} WHERE id_galeria IN ({$in})");
		$db->query("DELETE FROM {$T['IMOVEIS_METRICAS']} WHERE id_imovel IN ({$in})");
		$db->query("DELETE FROM {$T['IMOVEIS_EVENTOS']} WHERE id_imovel IN ({$in})");
		$db->query("DELETE FROM {$T['IMOVEIS_IMAGENS_PENDENTES']} WHERE id_imovel IN ({$in})");
		$db->query("DELETE FROM {$T['USUARIOS_PORTAL_IMOVEIS_VISITADOS']} WHERE id_imovel IN ({$in})");
		$db->query("DELETE FROM {$T['IMOVEIS']} WHERE id IN ({$in})");
		$db->query('COMMIT');
	}
}

# Empreendimentos afetados que ficaram sem nenhum imóvel
$empSemImovel = [];
if ($idsEmpAfetados) {
	$inEmp = implode(',', $idsEmpAfetados);
	$filtroRestantes = $idsImoveis ? 'AND i.id NOT IN (' . implode(',', $idsImoveis) . ')' : '';
	$empSemImovel = $db->get_results("
		SELECT e.id, e.titulo
		FROM {$T['EMPREENDIMENTOS']} e
		WHERE e.id IN ({$inEmp})
		  AND NOT EXISTS (SELECT 1 FROM {$T['IMOVEIS']} i WHERE i.id_empreendimento = e.id {$filtroRestantes})
		ORDER BY e.titulo
	") ?: [];
}

$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<meta charset="utf-8">
<title>Excluir imóveis acima de R$ 1 milhão</title>
<style>body{font:15px/1.5 system-ui,sans-serif;max-width:860px;margin:30px auto;padding:0 16px}table{border-collapse:collapse;width:100%}td,th{border:1px solid #ddd;padding:6px 10px;text-align:left}th{background:#f4f4f4}.sim{background:#fff3cd;padding:10px}.ok{background:#d4edda;padding:10px}</style>

<h1>Imóveis acima de R$ <?= number_format(PRECO_LIMITE, 0, ',', '.') ?></h1>
<p class="<?= $executar ? 'ok' : 'sim' ?>">
	<?= $executar ? '<b>EXECUTADO</b>: registros e arquivos excluídos.' : '<b>SIMULAÇÃO</b>: nada foi excluído. Adicione <code>&amp;executar=1</code> na URL para excluir.' ?>
</p>

<table>
	<tr><th>Imóveis (plantas/unidades) excluídos</th><td><?= $stats['imoveis'] ?></td></tr>
	<tr><th>Plantas baixas excluídas (cadastros)</th><td><?= $stats['plantas_baixas'] ?> (<?= $stats['plantas_baixas_com_img'] ?> com imagem)</td></tr>
	<tr><th>Arquivos de imagem de plantas baixas excluídos</th><td><?= $stats['arquivos_plantas'] ?> (todas as variações tb-/lg-/webp)</td></tr>
	<tr><th>Imagens de galeria de imóveis excluídas</th><td><?= $stats['galeria'] ?> (<?= $stats['arquivos_galeria'] ?> arquivos)</td></tr>
	<tr><th>Empreendimentos com imóveis antes</th><td><?= $empComImoveisAntes ?></td></tr>
	<tr><th>Empreendimentos que ficaram sem imóvel</th><td><?= count($empSemImovel) ?></td></tr>
</table>

<?php if ($empSemImovel): ?>
<h2>Empreendimentos sem imóvel</h2>
<table>
	<tr><th>ID</th><th>Empreendimento</th></tr>
	<?php foreach ($empSemImovel as $e): ?>
	<tr><td><?= (int) $e->id ?></td><td><?= $h($e->titulo) ?></td></tr>
	<?php endforeach; ?>
</table>
<?php endif; ?>
