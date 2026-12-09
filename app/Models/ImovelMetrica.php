<?php

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';

class ImovelMetrica extends BaseModel {

    public static function getTable() {
        global $tables;
        return $tables['IMOVEIS_METRICAS'];
    }

    public static function findByImovel(int $idImovel) {
        $idImovel = (int) $idImovel;
        if ($idImovel <= 0) {
            return null;
        }

        return self::find(self::getTable())
            ->where('id_imovel', $idImovel)
            ->first();
    }

    public static function createForImovel(int $idImovel): int {
        global $db;

        $idImovel = (int) $idImovel;
        if ($idImovel <= 0) {
            return 0;
        }

        $exists = self::findByImovel($idImovel);
        if ($exists) {
            return (int) $exists->id;
        }

        $insert = $db->insert(self::getTable(), [
            'id_imovel' => $idImovel,
            'cards_exibidos_total' => 0,
            'pagina_imovel_total' => 0,
            'cliques_total' => 0,
            'propostas_total' => 0,
            'perguntas_total' => 0,
            'simulacoes_total' => 0,
            'leads_whatsapp_total' => 0,
            'criado' => date('Y-m-d H:i:s'),
            'atualizado' => date('Y-m-d H:i:s'),
        ]);

        if ($insert === false) {
            return 0;
        }

        return (int) $db->lastInsertId();
    }

    public static function incrementField(int $idImovel, string $field, int $amount = 1): bool {
        global $db;

        $idImovel = (int) $idImovel;
        $amount = (int) $amount;
        if ($idImovel <= 0 || $amount <= 0) {
            return false;
        }

        $allowedFields = [
            'cards_exibidos_total',
            'pagina_imovel_total',
            'cliques_total',
            'propostas_total',
            'perguntas_total',
            'simulacoes_total',
            'leads_whatsapp_total',
        ];

        if (!in_array($field, $allowedFields, true)) {
            return false;
        }

        $existing = self::findByImovel($idImovel);
        if (!$existing) {
            $createdId = self::createForImovel($idImovel);
            if ($createdId <= 0) {
                return false;
            }
        }

        $fieldEscaped = preg_replace('/[^a-z0-9_]/i', '', $field);
        $table = self::getTable();

        $sql = "UPDATE {$table}
                SET {$fieldEscaped} = {$fieldEscaped} + " . (int) $amount . ",
                    atualizado = '" . $db->escape(date('Y-m-d H:i:s')) . "'
                WHERE id_imovel = " . (int) $idImovel . "
                LIMIT 1";

        return (bool) $db->query($sql);
    }

    public static function updateTotals(int $idImovel, array $data): bool {
        global $db;

        $idImovel = (int) $idImovel;
        if ($idImovel <= 0 || empty($data)) {
            return false;
        }

        $allowedFields = [
            'cards_exibidos_total',
            'pagina_imovel_total',
            'cliques_total',
            'propostas_total',
            'perguntas_total',
            'simulacoes_total',
            'leads_whatsapp_total',
        ];

        $setParts = [];
        foreach ($data as $field => $value) {
            if (!in_array($field, $allowedFields, true)) {
                continue;
            }

            $fieldEscaped = preg_replace('/[^a-z0-9_]/i', '', $field);
            $setParts[] = "{$fieldEscaped} = " . (int) $value;
        }

        if (empty($setParts)) {
            return false;
        }

        $setParts[] = "atualizado = '" . $db->escape(date('Y-m-d H:i:s')) . "'";

        $sql = "UPDATE " . self::getTable() . "
                SET " . implode(', ', $setParts) . "
                WHERE id_imovel = " . (int) $idImovel . "
                LIMIT 1";

        return (bool) $db->query($sql);
    }
}
