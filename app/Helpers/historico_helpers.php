<?php

if (!function_exists('registrar_historico_anunciante')) {
	function registrar_historico_anunciante($idConstrutora, $idConta, $evento, $titulo, $descricao = null, array $dadosExtra = [], $idUsuario = null) {
		global $db, $tables;
		global $idUser;

		$idConstrutora = (int) $idConstrutora;
		$idConta = (int) $idConta;
		if ($idConstrutora <= 0 && $idConta <= 0 || empty($tables['CONSTRUTORAS_HISTORICO'])) {
			return false;
		}

		$idUsuario = $idUsuario !== null ? (int) $idUsuario : (int) ($idUser ?? 0);
		if ($idUsuario <= 0) {
			$idUsuario = null;
		}

		$dadosSerializados = null;
		if (!empty($dadosExtra)) {
			$dadosSerializados = json_encode($dadosExtra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			if ($dadosSerializados === false) {
				$dadosSerializados = null;
			}
		}

		$eventoSql = $db->escape(trim((string) $evento));
		$tituloSql = $db->escape(trim((string) $titulo));
		$descricaoSql = $descricao !== null ? "'" . $db->escape(trim((string) $descricao)) . "'" : 'NULL';
		$idUsuarioSql = $idUsuario !== null ? (int) $idUsuario : 'NULL';
		$dadosExtraSql = $dadosSerializados !== null ? "'" . $db->escape($dadosSerializados) . "'" : 'NULL';
		$idConstrutoraSql = $idConstrutora > 0 ? (string) $idConstrutora : 'NULL';
		$idContaSql = $idConta > 0 ? (string) $idConta : 'NULL';

		return (bool) $db->query("INSERT INTO {$tables['CONSTRUTORAS_HISTORICO']} (id_construtora, id_conta, id_usuario, evento, titulo, descricao, dados_extra) VALUES ({$idConstrutoraSql}, {$idContaSql}, {$idUsuarioSql}, '{$eventoSql}', '{$tituloSql}', {$descricaoSql}, {$dadosExtraSql})");
	}
}

if (!function_exists('registrar_historico_construtora')) {
	function registrar_historico_construtora($idConstrutora, $evento, $titulo, $descricao = null, array $dadosExtra = [], $idUsuario = null) {
		return registrar_historico_anunciante($idConstrutora, 0, $evento, $titulo, $descricao, $dadosExtra, $idUsuario);
	}
}

if (!function_exists('registrar_historico_corretor')) {
	function registrar_historico_corretor($idConta, $evento, $titulo, $descricao = null, array $dadosExtra = [], $idUsuario = null) {
		return registrar_historico_anunciante(0, $idConta, $evento, $titulo, $descricao, $dadosExtra, $idUsuario);
	}
}

if (!function_exists('registrar_historico_financeiro_construtora')) {
	function registrar_historico_financeiro_construtora($idConstrutora, $evento, $titulo, $descricao = null, array $dadosExtra = [], $idUsuario = null, $idFatura = null) {
		global $db, $tables;
		global $idUser;

		$idConstrutora = (int) $idConstrutora;
		if ($idConstrutora <= 0 || empty($tables['CONSTRUTORAS_HISTORICO_FINANCEIRO'])) {
			return false;
		}

		$idUsuario = $idUsuario !== null ? (int) $idUsuario : (int) ($idUser ?? 0);
		if ($idUsuario <= 0) {
			$idUsuario = null;
		}

		$idFatura = $idFatura !== null ? (int) $idFatura : null;

		$dadosSerializados = null;
		if (!empty($dadosExtra)) {
			$dadosSerializados = json_encode($dadosExtra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			if ($dadosSerializados === false) {
				$dadosSerializados = null;
			}
		}

		$eventoSql = $db->escape(trim((string) $evento));
		$tituloSql = $db->escape(trim((string) $titulo));
		$descricaoSql = $descricao !== null ? "'" . $db->escape(trim((string) $descricao)) . "'" : 'NULL';
		$idUsuarioSql = $idUsuario !== null ? (int) $idUsuario : 'NULL';
		$idFaturaSql = $idFatura !== null ? (int) $idFatura : 'NULL';
		$dadosExtraSql = $dadosSerializados !== null ? "'" . $db->escape($dadosSerializados) . "'" : 'NULL';

		return (bool) $db->query("INSERT INTO {$tables['CONSTRUTORAS_HISTORICO_FINANCEIRO']} (id_construtora, id_fatura, id_usuario, evento, titulo, descricao, dados_extra) VALUES ('{$idConstrutora}', {$idFaturaSql}, {$idUsuarioSql}, '{$eventoSql}', '{$tituloSql}', {$descricaoSql}, {$dadosExtraSql})");
	}
}