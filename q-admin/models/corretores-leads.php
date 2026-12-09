<?php

$LEAD_SCOPE_WHERE = "AND ac.tipo_conta = 'corretor'";
$LEAD_CORRETOR_FILTERS = true;

require __DIR__ . '/construtoras-leads.php';

$_header['titulo'] = 'Corretores - Leads';

if (!function_exists('getCorretoresOptions')) {
	function getCorretoresOptions($selected = '') {
		global $db, $tables;

		$selected = (string) $selected;
		$options = [];
		$corretores = $db->get_results("SELECT ac.id AS option_value,
				COALESCE(NULLIF(ac.nome_fantasia, ''), ac.nome) AS nome
			FROM {$tables['ANUNCIANTE_CONTAS']} ac
			WHERE ac.status = 1
			  AND ac.tipo_conta = 'corretor'
			  AND EXISTS (
				  SELECT 1
				  FROM {$tables['CONSTRUTORAS_LEADS']} l
				  LEFT JOIN {$tables['CORRETORES_CONSTRUTORAS']} cco
					  ON cco.id = l.id_construtora_corretor
				  WHERE l.id_conta = ac.id OR cco.id_conta = ac.id
			  )
			ORDER BY nome ASC, ac.id ASC") ?: [];

		foreach ($corretores as $corretor) {
			$value = (string) $corretor->option_value;
			$options[] = '<option value="' . e($value) . '" ' . ($value === $selected ? 'selected="selected"' : '') . '>' . e($corretor->nome) . '</option>';
		}

		return implode("\n", $options);
	}
}

if (!function_exists('getCorretoresEmpreendimentosOptions')) {
	function getCorretoresEmpreendimentosOptions($selected = '') {
		global $db, $tables;

		$selected = (string) $selected;
		$empreendimentos = $db->get_results("SELECT DISTINCT e.id, e.titulo
			FROM {$tables['EMPREENDIMENTOS']} e
			WHERE e.status = 1
			  AND (
				  EXISTS (
					  SELECT 1
					  FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} acc
					  INNER JOIN {$tables['ANUNCIANTE_CONTAS']} ac ON ac.id = acc.id_conta
					  WHERE acc.id_construtora = e.id_construtora
						AND acc.status = 1
						AND ac.status = 1
						AND ac.tipo_conta = 'corretor'
				  )
				  OR EXISTS (
					  SELECT 1
					  FROM {$tables['CORRETORES_CONSTRUTORAS']} cco
					  INNER JOIN {$tables['ANUNCIANTE_CONTAS']} ac ON ac.id = cco.id_conta
					  WHERE cco.id = e.id_construtora_corretor
						AND cco.status = 1
						AND ac.status = 1
						AND ac.tipo_conta = 'corretor'
				  )
			  )
			ORDER BY e.titulo ASC, e.id ASC") ?: [];

		$options = [];
		foreach ($empreendimentos as $empreendimento) {
			$id = (string) $empreendimento->id;
			$options[] = '<option value="' . e($id) . '" ' . ($id === $selected ? 'selected="selected"' : '') . '>' . e($empreendimento->titulo) . '</option>';
		}

		return implode("\n", $options);
	}
}