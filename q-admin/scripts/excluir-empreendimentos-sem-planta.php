<?php
/*
|--------------------------------------------------------------------------
| Exclui empreendimentos sem nenhuma planta/unidade vinculada
|--------------------------------------------------------------------------
| Remove o empreendimento, a galeria de imagens (com os arquivos físicos)
| e os vídeos dos empreendimentos que não têm registros em IMOVEIS.
|
| Uso (navegador):
|   .../q-admin/scripts/excluir-empreendimentos-sem-planta.php?key=CHAVE              -> simulação
|   .../q-admin/scripts/excluir-empreendimentos-sem-planta.php?key=CHAVE&executar=1   -> exclui de fato
|
| CHAVE = md5(HASH . 'empreendimentos-sem-planta') — exibida na tela de erro em localhost.
| Faça backup do banco e de uploads/imoveis antes de executar.
*/

require __DIR__ . '/../../app/config.php';

@set_time_limit(0);
header('Content-Type: text/html; charset=utf-8');

$chave = md5(HASH . 'empreendimentos-sem-planta');
if (($_GET['key'] ?? '') !== $chave) {
	http_response_code(403);
	exit('Acesso negado.' . (LOCALHOST ? " Use ?key={$chave}" : ''));
}

$executar = !empty($_GET['executar']);
$T = $tables;
$dirImagens = ROOT_UPLOADS_IMOVEIS; // imagens de empreendimentos ficam em uploads/imoveis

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

$totalEmpAntes = (int) $db->get_var("SELECT COUNT(*) FROM {$T['EMPREENDIMENTOS']}");

$empreendimentos = $db->get_results("
	SELECT e.id, e.titulo
	FROM {$T['EMPREENDIMENTOS']} e
	WHERE NOT EXISTS (SELECT 1 FROM {$T['IMOVEIS']} i WHERE i.id_empreendimento = e.id)
	ORDER BY e.titulo
") ?: [];
$idsEmp = array_map(fn($r) => (int) $r->id, $empreendimentos);

$stats = [
	'empreendimentos'  => count($idsEmp),
	'galeria'          => 0,
	'arquivos_galeria' => 0,
	'videos'           => 0,
];

if ($idsEmp) {
	$in = implode(',', $idsEmp);

	$galeria = $db->get_results("SELECT id, arquivo FROM {$T['EMPREENDIMENTOS_IMG']} WHERE id_galeria IN ({$in})") ?: [];
	$stats['galeria'] = count($galeria);
	foreach ($galeria as $g) {
		apagarArquivos($dirImagens, (string) $g->arquivo, $executar, $stats['arquivos_galeria']);
	}

	$stats['videos'] = (int) $db->get_var("SELECT COUNT(*) FROM {$T['EMPREENDIMENTOS_VIDEOS']} WHERE id_empreendimento IN ({$in})");

	if ($executar) {
		$db->query('START TRANSACTION');
		$db->query("DELETE FROM {$T['EMPREENDIMENTOS_IMG']} WHERE id_galeria IN ({$in})");
		$db->query("DELETE FROM {$T['EMPREENDIMENTOS_VIDEOS']} WHERE id_empreendimento IN ({$in})");
		$db->query("DELETE FROM {$T['EMPREENDIMENTOS']} WHERE id IN ({$in})");
		$db->query('COMMIT');
	}
}

$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<meta charset="utf-8">
<title>Excluir empreendimentos sem planta</title>
<style>body{font:15px/1.5 system-ui,sans-serif;max-width:860px;margin:30px auto;padding:0 16px}table{border-collapse:collapse;width:100%}td,th{border:1px solid #ddd;padding:6px 10px;text-align:left}th{background:#f4f4f4}.sim{background:#fff3cd;padding:10px}.ok{background:#d4edda;padding:10px}</style>

<h1>Empreendimentos sem planta vinculada</h1>
<p class="<?= $executar ? 'ok' : 'sim' ?>">
	<?= $executar ? '<b>EXECUTADO</b>: registros e arquivos excluídos.' : '<b>SIMULAÇÃO</b>: nada foi excluído. Adicione <code>&amp;executar=1</code> na URL para excluir.' ?>
</p>

<table>
	<tr><th>Empreendimentos cadastrados (antes)</th><td><?= $totalEmpAntes ?></td></tr>
	<tr><th>Empreendimentos sem planta excluídos</th><td><?= $stats['empreendimentos'] ?></td></tr>
	<tr><th>Imagens de galeria excluídas</th><td><?= $stats['galeria'] ?> (<?= $stats['arquivos_galeria'] ?> arquivos, todas as variações tb-/lg-/webp)</td></tr>
	<tr><th>Vídeos excluídos</th><td><?= $stats['videos'] ?></td></tr>
</table>

<?php if ($empreendimentos): ?>
<h2>Empreendimentos</h2>
<table>
	<tr><th>ID</th><th>Empreendimento</th></tr>
	<?php foreach ($empreendimentos as $e): ?>
	<tr><td><?= (int) $e->id ?></td><td><?= $h($e->titulo) ?></td></tr>
	<?php endforeach; ?>
</table>
<?php endif; ?>
