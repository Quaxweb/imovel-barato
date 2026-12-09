<?php

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';

class ImovelEvento extends BaseModel {

    public static function getTable() {
        global $tables;
        return $tables['IMOVEIS_EVENTOS'];
    }

    public static function findByImovel(int $idImovel, int $limit = 50) {
        $idImovel   = (int) $idImovel;
        $limit      = (int) $limit;

        if ($idImovel <= 0) {
            return [];
        }

        $query = self::find(self::getTable())
            ->where('id_imovel', $idImovel)
            ->orderBy('criado', 'desc');

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->get() ?: [];
    }

    public static function create(array $data): int {
        global $db;

        if (empty($data['id_imovel']) || empty($data['tipo_evento'])) {
            return 0;
        }

        $insertData = [
            'id_imovel'     => (int) $data['id_imovel'],
            'id_usuario'    => !empty($data['id_usuario']) ? (int) $data['id_usuario'] : null,
            'tipo_evento'   => trim((string) $data['tipo_evento']),
            'origem'        => isset($data['origem']) ? trim((string) $data['origem']) : null,
            'sessao_id'     => isset($data['sessao_id']) ? trim((string) $data['sessao_id']) : null,
            // 'ip'            => isset($data['ip']) ? trim((string) $data['ip']) : null,
            'dados_extra'   => isset($data['dados_extra']) ? (is_array($data['dados_extra']) ? json_encode($data['dados_extra']) : (string) $data['dados_extra']) : null,
        ];

        $insert = $db->insert(self::getTable(), $insertData);
        if ($insert === false) {
            return 0;
        }

        return (int) $db->lastInsertId();
    }

    public static function logEvent(int $idImovel, string $tipoEvento, array $data = []): int {
        $idImovel   = (int) $idImovel;
        $tipoEvento = trim($tipoEvento);

        if ($idImovel <= 0 || $tipoEvento === '') {
            return 0;
        }

        return self::create(array_merge($data, [
            'id_imovel'     => $idImovel,
            'tipo_evento'   => $tipoEvento,
        ]));
    }
}
