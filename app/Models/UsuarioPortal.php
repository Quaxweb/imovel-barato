<?php

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';

class UsuarioPortal extends BaseModel {

    public static function getTable() {
        global $tables;
        return $tables['USUARIOS_PORTAL'];
    }

    public static function findUsuarioById(int $id) {
        if ($id <= 0) {
            return null;
        }

        return self::find(self::getTable())
            ->select('id, nome, email, senha, status')
            ->where('id', $id)
            ->first();
    }

    public static function findByEmail(string $email) {
        $email = strtolower(trim($email));
        if ($email === '') {
            return null;
        }

        return self::find(self::getTable())
            ->select('id, nome, email, senha, status')
            ->where('email', $email)
            ->first();
    }

    public static function findAuthByEmail(string $email) {
        $email = strtolower(trim($email));
        if ($email === '') {
            return null;
        }

        return self::find(self::getTable())
            ->select('id, senha')
            ->where('email', $email)
            ->first();
    }

    public static function updateProfile(int $idUsuario, array $data): bool {
        global $db;

        if ($idUsuario <= 0 || empty($data)) {
            return false;
        }

        return $db->update(self::getTable(), $data, ['id' => $idUsuario]) !== false;
    }

    public static function create(array $data) {
        global $db;

        if (empty($data)) {
            return 0;
        }

        $insert = $db->insert(self::getTable(), $data);
        if ($insert === false) {
            return 0;
        }

        return (int) $db->lastInsertId();
    }

    public static function updateCredentialsById(int $idUsuario, string $nome, ?string $senhaHash = null): bool {
        global $db;

        if ($idUsuario <= 0) {
            return false;
        }

        $updateData = [
            'nome' => $nome,
        ];

        if ($senhaHash !== null && $senhaHash !== '') {
            $updateData['senha'] = $senhaHash;
        }

        return (bool) $db->update(self::getTable(), $updateData, ['id' => $idUsuario]);
    }

    public static function updateStatusById(int $idUsuario, int $status): bool {
        global $db;

        if ($idUsuario <= 0) {
            return false;
        }

        return (bool) $db->update(self::getTable(), [
            'status' => $status,
        ], ['id' => $idUsuario]);
    }

    public static function updateStatusByEmail(string $email, int $status): bool {
        global $db;

        $email = strtolower(trim($email));
        if ($email === '') {
            return false;
        }

        return (bool) $db->update(self::getTable(), [
            'status' => $status,
        ], ['email' => $email]);
    }
}
