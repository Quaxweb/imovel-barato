<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'GET')
{
	$id_construtora = !empty($_GET['id_construtora']) && is_numeric($_GET['id_construtora'])
		? (int) $_GET['id_construtora']
		: 0;
	$id_construtora_corretor = !empty($_GET['id_construtora_corretor']) && is_numeric($_GET['id_construtora_corretor'])
		? (int) $_GET['id_construtora_corretor']
		: 0;

	if ($id_construtora > 0 || $id_construtora_corretor > 0)
	{
		$where = $id_construtora_corretor > 0
			? "id_construtora_corretor = '{$id_construtora_corretor}'"
			: "id_construtora = '{$id_construtora}'";

		// Get empreendimentos da construtora
		$qEmpreendimentos = $db->get_results("
			SELECT id, titulo, bairro, cidade
			FROM {$tables['EMPREENDIMENTOS']} 
			WHERE {$where}
			ORDER BY titulo ASC
		");

		if ($qEmpreendimentos) {
			$empreendimentos = [];
			foreach ($qEmpreendimentos as $row) {
				$empreendimentos[] = [
					'id' => $row->id,
					'titulo' => $row->titulo,
					'bairro' => trim((string) ($row->bairro ?? '')),
					'cidade' => get_cidade_nome((int) ($row->cidade ?? 0)) ?: ''
				];
			}
			echo json_encode([
				'success' => true, 
				'data' => $empreendimentos
			]);
		} else {
			echo json_encode([
				'success' => true, 
				'data' => []
			]);
		}

	} else {
		echo json_encode([
			'success' => false, 
			'error' => 'ID da construtora não fornecido'
		]);
	}

} else {
	echo json_encode([
		'success' => false, 
		'error' => 'Método não permitido'
	]);
}
