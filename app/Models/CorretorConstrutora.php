<?php

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';

class CorretorConstrutora extends BaseModel {

    public static function getTable(): string {
        global $tables;
        return $tables['CORRETORES_CONSTRUTORAS'];
    }

    public static function getByConta(int $idConta): array {
        if ($idConta <= 0) {
            return [];
        }

        return self::find(self::getTable())
            ->select('id, id_conta, nome, permalink, logotipo, descricao, status, criado, atualizado')
            ->where('id_conta', $idConta)
            ->where('status', 1)
            ->orderBy('nome', 'ASC')
            ->get() ?: [];
    }

    public static function countActiveByConta(int $idConta): int {
        if ($idConta <= 0) {
            return 0;
        }

        return (int) self::getVar(
            "SELECT COUNT(*) FROM " . self::getTable() . " WHERE id_conta = " . (int) $idConta . " AND status = 1"
        );
    }
}