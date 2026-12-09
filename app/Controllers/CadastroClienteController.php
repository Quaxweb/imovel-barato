<?php

namespace App\Controllers;

require_once APP_MODELS . 'UsuarioPortal.php';
require_once APP_MODELS . 'Cliente.php';
require_once APP . 'Mailers/Class/CadastroClienteMailer.php';
require_once APP_CLASS . 'InputOutputSanitizer.php';

use App\Mailers\CadastroClienteMailer;
use App\Models\Cliente;
use App\Models\UsuarioPortal;

class CadastroClienteController {

    // Toggle rapido para testes: true aplica o cooldown, false permite reenvio sem espera.
    private const RESEND_COOLDOWN_ENABLED = true;
    private const RESEND_COOLDOWN_SECONDS = 300;

    public static function createRegister($payload) {
        $nome       = \Sanitizer::inputSanitizer($payload['nome'] ?? '', 'string');
        $email      = \Sanitizer::inputSanitizer($payload['email'] ?? '', 'string');
        $telefone   = \Sanitizer::inputSanitizer($payload['telefone'] ?? '', 'string');
        $senha      = \Sanitizer::inputSanitizer($payload['senha'] ?? '', 'string');
        $confirmarSenha = \Sanitizer::inputSanitizer($payload['confirmar_senha'] ?? '', 'string');

        $nome       = trim($nome);
        $email      = strtolower(trim($email));
        $telefone   = trim($telefone);
        $senha      = trim($senha);
        $confirmarSenha = trim($confirmarSenha);

        if ($nome === '' || $email === '' || $telefone === '' || $senha === '' || $confirmarSenha === '') {
            return ['status' => '0', 'message' => 'Preencha todos os campos obrigatórios.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['status' => '0', 'message' => 'Informe um e-mail válido.'];
        }

        $telefoneDigits = preg_replace('/\D+/', '', $telefone);
        if (strlen($telefoneDigits) < 10) {
            return ['status' => '0', 'message' => 'Informe um telefone válido com DDD.'];
        }

        if (strlen($senha) < 6) {
            return ['status' => '0', 'message' => 'A senha deve ter no mínimo 6 caracteres.'];
        }

        if ($senha !== $confirmarSenha) {
            return ['status' => '0', 'message' => 'A confirmação da senha não confere.'];
        }

        $clienteExistente = UsuarioPortal::findByEmail($email);

        if (!empty($clienteExistente)) {
            return ['status' => '0', 'message' => 'Este e-mail já está cadastrado.'];
        }

        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

        if ($senhaHash === false) {
            return ['status' => '0', 'message' => 'Não foi possível processar a senha no momento.'];
        }

        $portalSynced = self::syncPortalUserByCliente([
            'nome'    => $nome,
            'email'   => $email,
            'senha'   => $senhaHash,
            'celular' => $telefone,
            'status'  => 0,
        ]);

        if (!$portalSynced || empty($portalSynced['id_usuario'])) {
            return ['status' => '0', 'message' => 'Não foi possível concluir seu cadastro agora.'];
        }

        $idUsuario = (int) $portalSynced['id_usuario'];

        $activationCode = self::buildActivationCode($idUsuario, $email, $senhaHash);
        $idToken = self::encryptIdToken($idUsuario);
        $activationUrl  = route('cadastro-cliente-ativacao') . '?id=' . urlencode($idToken) . '&code=' . $activationCode;

        

        $enviado = CadastroClienteMailer::sendActivation($nome, $email, $activationUrl);

        if (!$enviado) {
            return [
                'status'  => '0',
                'message' => 'Cadastro realizado, mas não foi possível enviar o e-mail de ativação. Tente novamente em instantes.'
            ];
        }

        $tokenEmail = self::encryptEmailToken($email);

        return [
            'status'  => '1',
            'message' => 'Cadastro criado com sucesso. Verifique seu e-mail para ativar sua conta.',
            'u' => $tokenEmail
        ];
    }

    
    public static function activateRegister($id, $code) {

        $idRaw = trim((string) ($id ?? ''));
        $code  = \Sanitizer::inputSanitizer($code ?? '', 'string');

        $id = self::decryptIdToken($idRaw);


        $routeClientSuccess = route('cadastro-cliente-sucesso');


        if ($id <= 0 || $code === '') {
            return ['redirect' => $routeClientSuccess . '?a=0'];
        }

        $cliente = UsuarioPortal::findUsuarioById($id);

        if (!$cliente || empty($cliente->email) || empty($cliente->senha)) {
            return ['redirect' => $routeClientSuccess . '?a=0'];
        }

        $expectedCode = self::buildActivationCode($cliente->id, $cliente->email, $cliente->senha);

        if (!hash_equals($expectedCode, $code)) {
            return ['redirect' => $routeClientSuccess . '?a=0'];
        }

        $tokenEmail = self::encryptEmailToken($cliente->email);

        if ((int) $cliente->status === 1) {
            self::syncPortalActivationStatus((int) $cliente->id, 1, (string) $cliente->email);
            return ['redirect' => $routeClientSuccess . '?a=2&u=' . $tokenEmail];
        }

        self::syncPortalActivationStatus((int) $cliente->id, 1, (string) $cliente->email);

        return ['redirect' => $routeClientSuccess . '?a=1&u=' . $tokenEmail];
    }


    public static function buildActivationCode($idCliente, $email, $senhaHash) {
        return hash_hmac('sha256', $idCliente . '|' . $email . '|' . $senhaHash, HASH);
    }


    public static function encryptEmailToken($email) {
        $key = substr(hash('sha256', HASH), 0, 16);
        $iv  = substr(hash('sha256', SECURITY_HASH), 0, 16);

        $encryptedEmail = openssl_encrypt($email, 'AES-128-CBC', $key, OPENSSL_RAW_DATA, $iv);

        if ($encryptedEmail === false) {
            return '';
        }

        return rtrim(strtr(base64_encode($encryptedEmail), '+/', '-_'), '=');
    }

    public static function decryptEmailToken($token) {
        $token = trim((string) $token);

        if ($token === '') {
            return '';
        }

        $key = substr(hash('sha256', HASH), 0, 16);
        $iv  = substr(hash('sha256', SECURITY_HASH), 0, 16);

        $token   = strtr($token, '-_', '+/');
        $padding = strlen($token) % 4;

        if ($padding > 0) {
            $token .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($token, true);

        if ($decoded === false) {
            return '';
        }

        $emailDecrypted = openssl_decrypt($decoded, 'AES-128-CBC', $key, OPENSSL_RAW_DATA, $iv);

        if ($emailDecrypted === false || !filter_var($emailDecrypted, FILTER_VALIDATE_EMAIL)) {
            return '';
        }

        return strtolower(trim($emailDecrypted));
    }

    public static function resendActivation($tokenEmail) {
        $tokenEmail = \Sanitizer::inputSanitizer($tokenEmail ?? '', 'string');
        $tokenEmail = trim((string) $tokenEmail);

        if ($tokenEmail === '') {
            return ['status' => '0', 'message' => 'Dados de reenvio invalidos.'];
        }

        $email = self::decryptEmailToken($tokenEmail);

        if ($email === '') {
            return ['status' => '0', 'message' => 'Dados de reenvio invalidos.'];
        }

        $cliente = UsuarioPortal::findByEmail($email);

        if (empty($cliente) || empty($cliente->id) || empty($cliente->senha)) {
            return ['status' => '0', 'message' => 'Nao foi possivel reenviar o e-mail de ativacao.'];
        }

        if ((int) $cliente->status === 1) {
            return ['status' => '0', 'message' => 'Sua conta ja esta ativa.'];
        }

        if (strlen((string) $cliente->senha) < 60) {
            return ['status' => '0', 'message' => 'Nao foi possivel processar o reenvio no momento.'];
        }

        $remaining = self::getResendCooldownRemaining($email);

        if ($remaining > 0) {
            $minutes = (int) floor($remaining / 60);
            $seconds = (int) ($remaining % 60);
            return [
                'status'        => '0',
                'message'       => 'Aguarde ' . $minutes . 'm ' . $seconds . 's para reenviar novamente.',
                'retry_after'   => $remaining
            ];
        }

        $activationCode = self::buildActivationCode((int) $cliente->id, $cliente->email, $cliente->senha);
        $idToken = self::encryptIdToken((int) $cliente->id);

        if ($idToken === '') {
            return ['status' => '0', 'message' => 'Nao foi possivel processar o reenvio no momento.'];
        }

        $activationUrl = route('cadastro-cliente-ativacao') . '?id=' . urlencode($idToken) . '&code=' . $activationCode;

        $enviado = CadastroClienteMailer::sendActivation($cliente->nome, $cliente->email, $activationUrl);

        if (!$enviado) {
            return ['status' => '0', 'message' => 'Nao foi possivel reenviar o e-mail de ativacao agora.'];
        }

        self::markResendCooldown($email);

        return ['status' => '1', 'message' => 'E-mail de ativacao reenviado com sucesso.'];
    }

    public static function encryptIdToken($id) {
        $id = (int) $id;

        if ($id <= 0) {
            return '';
        }

        $key = substr(hash('sha256', HASH), 0, 16);
        $iv  = substr(hash('sha256', SECURITY_HASH), 0, 16);

        $encryptedId = openssl_encrypt((string) $id, 'AES-128-CBC', $key, OPENSSL_RAW_DATA, $iv);

        if ($encryptedId === false) {
            return '';
        }

        return rtrim(strtr(base64_encode($encryptedId), '+/', '-_'), '=');
    }

    public static function decryptIdToken($token) {
        $token = trim((string) $token);

        if ($token === '') {
            return 0;
        }

        $key = substr(hash('sha256', HASH), 0, 16);
        $iv  = substr(hash('sha256', SECURITY_HASH), 0, 16);

        $token = strtr($token, '-_', '+/');
        $padding = strlen($token) % 4;

        if ($padding > 0) {
            $token .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($token, true);

        if ($decoded === false) {
            return 0;
        }

        $idDecrypted = openssl_decrypt($decoded, 'AES-128-CBC', $key, OPENSSL_RAW_DATA, $iv);

        if ($idDecrypted === false || !ctype_digit($idDecrypted)) {
            return 0;
        }

        return (int) $idDecrypted;
    }

    private static function getResendCooldownRemaining($email) {
        if (!self::RESEND_COOLDOWN_ENABLED) {
            return 0;
        }

        $filePath = self::getResendCooldownFilePath($email);

        if (!is_file($filePath)) {
            return 0;
        }

        $lastSentAt = (int) @file_get_contents($filePath);

        if ($lastSentAt <= 0) {
            return 0;
        }

        $remaining = self::RESEND_COOLDOWN_SECONDS - (time() - $lastSentAt);
        return ($remaining > 0) ? $remaining : 0;
    }

    private static function markResendCooldown($email) {
        if (!self::RESEND_COOLDOWN_ENABLED) {
            return;
        }

        $filePath = self::getResendCooldownFilePath($email);
        @file_put_contents($filePath, (string) time(), LOCK_EX);
    }

    private static function getResendCooldownFilePath($email) {
        $safeEmail = strtolower(trim((string) $email));
        $dirPath = ROOT . '/temp_file/activation-resend';

        if (!is_dir($dirPath)) {
            @mkdir($dirPath, 0775, true);
        }

        return $dirPath . '/' . hash('sha256', $safeEmail) . '.txt';
    }

    private static function syncPortalUserByCliente(array $clienteData) {
        global $db, $tables;

        $nome    = $db->escape((string) ($clienteData['nome'] ?? ''));
        $email   = strtolower(trim((string) ($clienteData['email'] ?? '')));
        $senha   = (string) ($clienteData['senha'] ?? '');
        $celular = trim((string) ($clienteData['celular'] ?? ''));
        $status  = (int) ($clienteData['status'] ?? 0);

        if ($email === '') {
            return false;
        }

        $portal = UsuarioPortal::findByEmail($email);

        if ($portal) {
            $idUsuario = (int) ($portal->id ?? 0);
            if ($idUsuario <= 0) {
                return false;
            }

            $senhaToUpdate = !empty($portal->senha) ? null : $senha;
            $updated = UsuarioPortal::updateCredentialsById($idUsuario, $nome, $senhaToUpdate);
            if (!$updated) {
                return false;
            }
        } else {
            $arrayPortal = [
                'nome'      => (string) ($clienteData['nome'] ?? ''),
                'email'     => $email,
                'senha'     => $senha,
                'status'    => $status,
            ];

            $idUsuario = UsuarioPortal::create($arrayPortal);
            if ($idUsuario <= 0) {
                return false;
            }
        }

        Cliente::upsertByEmail([
            'nome'       => (string) ($clienteData['nome'] ?? ''),
            'email'      => $email,
            'celular'    => $celular,
            'status'     => $status,
            'atualizado' => date('Y-m-d H:i:s'),
        ]);

        $db->query("INSERT IGNORE INTO {$tables['USUARIOS_PORTAL_ROLES']} (id_usuario, role) VALUES ({$idUsuario}, 'cliente')");

        return [
            'id_usuario' => $idUsuario,
        ];
    }

    private static function syncPortalActivationStatus(int $idUsuario, int $status, string $email): void {
        $idUsuario  = (int) $idUsuario;
        $status     = (int) $status;
        $email      = strtolower(trim($email));

        if ($idUsuario > 0) {
            UsuarioPortal::updateStatusById($idUsuario, $status);

            if ($email !== '') {
                Cliente::updateByEmail($email, [
                    'status'     => $status,
                    'atualizado' => date('Y-m-d H:i:s'),
                ]);
            }
            return;
        }

        if ($email !== '') {
            UsuarioPortal::updateStatusByEmail($email, $status);
            Cliente::updateByEmail($email, [
                'status'     => $status,
                'atualizado' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
