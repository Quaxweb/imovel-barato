<?php

/*
|--------------------------------------------------------------------------
| SET BASE MODEL
|--------------------------------------------------------------------------
*/

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';


class Cliente extends BaseModel {

    public static function getTable() {
        global $tables;
        return $tables['CLIENTES'];
    }

    public static function findClienteById($id) {
        global $db;

        $id = (int) $id;
        if ($id <= 0) {
            return null;
        }

        return $db->get_row("SELECT id, nome, email, celular, status, criado, atualizado FROM " . self::getTable() . " WHERE id = '{$id}' LIMIT 1");
    }

    public static function findByEmailOrUsuario($email) {
        global $db;

        $email = trim((string) $email);
        if ($email === '') {
            return null;
        }

        $emailEscaped = $db->escape($email);

        return $db->get_row("SELECT id, nome, email, celular, status, criado, atualizado FROM " . self::getTable() . " WHERE email = '{$emailEscaped}' LIMIT 1");
    }

    public static function findByEmail(string $email) {
        return self::findByEmailOrUsuario($email);
    }

    public static function create($data) {
        global $db;

        $db->hide_errors();
        $insert = @$db->insert(self::getTable(), $data);
        $db->show_errors();

        if ($insert === false) {
            return false;
        }

        return (int) $db->lastInsertId();
    }

    public static function activate($id) {
        global $db;

        $id = (int) $id;
        if ($id <= 0) {
            return false;
        }

        $arrayUpdate = [
            'status'    => 1,
            'atualizado' => date('Y-m-d H:i:s')
        ];

        return $db->update(self::getTable(), $arrayUpdate, ['id' => $id]);
    }

    public static function updateProfile(int $id, array $data): bool {
        global $db;

        if ($id <= 0 || empty($data)) {
            return false;
        }

        return (bool) $db->update(self::getTable(), $data, ['id' => $id]);
    }

    public static function updateByEmail(string $email, array $data): bool {
        global $db;

        $email = strtolower(trim($email));
        if ($email === '' || empty($data)) {
            return false;
        }

        return (bool) $db->update(self::getTable(), $data, ['email' => $email]);
    }

    public static function upsertByEmail(array $data): int {
        global $db;

        $email = strtolower(trim((string) ($data['email'] ?? '')));
        if ($email === '') {
            return 0;
        }

        $existing = self::findByEmail($email);
        if ($existing && !empty($existing->id)) {
            $updateData = $data;
            unset($updateData['email']);

            if (!empty($updateData)) {
                $db->update(self::getTable(), $updateData, ['email' => $email]);
            }

            return (int) $existing->id;
        }

        $insertData = $data;
        $insertData['email'] = $email;

        $insert = $db->insert(self::getTable(), $insertData);
        if ($insert === false) {
            return 0;
        }

        return (int) $db->lastInsertId();
    }

}