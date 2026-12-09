<?php

namespace App\Controllers;

require_once APP_MODELS . 'UsuarioPortal.php';
require_once APP_MODELS . 'Cliente.php';
require_once APP_MODELS . 'Construtora.php';
require_once APP_MODELS . 'AnuncianteConta.php';
require_once APP_MODELS . 'BaseModel.php';
require_once APP . 'Mailers/Class/PerfilClienteMailer.php';
require_once APP_CLASS . 'InputOutputSanitizer.php';

use App\Mailers\PerfilClienteMailer;
use App\Models\BaseModel;
use App\Models\Cliente;
use App\Models\Construtora;
use App\Models\AnuncianteConta;
use App\Models\UsuarioPortal;

class PerfilClienteController {

    private static function payloadHas(array $payload, string $key): bool {
        return array_key_exists($key, $payload);
    }

    private static function payloadText(array $payload, string $key, string $fallback = ''): string {
        if (!self::payloadHas($payload, $key)) {
            return $fallback;
        }

        return trim((string) \Sanitizer::inputSanitizer($payload[$key] ?? '', 'string'));
    }

    private static function payloadInt(array $payload, string $key, int $fallback = 0): int {
        if (!self::payloadHas($payload, $key)) {
            return $fallback;
        }

        $valor = trim((string) \Sanitizer::inputSanitizer($payload[$key] ?? '', 'string'));
        return $valor === '' ? 0 : (int) $valor;
    }

    private static function normalizeSiteValue(string $site, string $currentSite = ''): array {
        $site = trim($site);
        $currentSite = trim($currentSite);

        if ($site === '') {
            return ['value' => '', 'valid' => true];
        }

        if (filter_var($site, FILTER_VALIDATE_URL)) {
            return ['value' => $site, 'valid' => true];
        }

        $normalized = 'https://' . ltrim($site, '/');
        if (filter_var($normalized, FILTER_VALIDATE_URL)) {
            return ['value' => $normalized, 'valid' => true];
        }

        if ($currentSite !== '' && $site === $currentSite) {
            return ['value' => $currentSite, 'valid' => true];
        }

        return ['value' => $site, 'valid' => false];
    }

    private static function getConstrutoraById(int $idConstrutora) {
        if ($idConstrutora <= 0) {
            return null;
        }

        return Construtora::find(Construtora::getTable() . ' AS c')
            ->select('c.id, c.endereco, c.numero, c.bairro, c.complemento, c.cidade, c.uf, c.cep, c.celular, c.site, c.email_cobranca, c.email_propostas, c.descricao, c.logotipo')
            ->where('c.id', $idConstrutora)
            ->first();
    }

    private static function getConstrutoraIdByUsuario(int $idUsuario): int {
        if ($idUsuario <= 0) {
            return 0;
        }

        global $tables;

        $perfil = BaseModel::find($tables['USUARIOS_ANUNCIANTE_PERFIL'])
            ->select('id_construtora')
            ->where('id_usuario', $idUsuario)
            ->whereRaw('id_construtora IS NOT NULL')
            ->first();

        return (int) ($perfil->id_construtora ?? 0);
    }

    private static function getContaCorretorByUsuario(int $idUsuario): ?object {
        return AnuncianteConta::findActiveByUsuario((int) $idUsuario);
    }

    private static function usuarioEhAnunciante(int $idUsuario): bool {
        if ($idUsuario <= 0) {
            return false;
        }

        global $tables;

        $perfil = BaseModel::find($tables['USUARIOS_PORTAL_ROLES'])
            ->select('id')
            ->where('id_usuario', $idUsuario)
            ->where('role', 'anunciante')
            ->first();

        return !empty($perfil);
    }

    private static function getClienteCelular(string $email): string {
        $email = strtolower(trim($email));

        if ($email === '') {
            return '';
        }

        $cliente = Cliente::findByEmail($email);
        return trim((string) ($cliente->celular ?? ''));
    }

    private static function deleteConstrutoraLogoFiles(string $arquivoLogo): void {
        $arquivoLogo = trim($arquivoLogo);

        if ($arquivoLogo === '') {
            return;
        }

        $baseName = pathinfo($arquivoLogo, PATHINFO_FILENAME);
        if ($baseName === '') {
            return;
        }

        $extensoes = array_unique([
            pathinfo($arquivoLogo, PATHINFO_EXTENSION),
            'webp',
            'jpg',
            'jpeg',
            'png',
            'gif',
            'svg',
        ]);

        foreach ($extensoes as $extensao) {
            $extensao = trim((string) $extensao);
            if ($extensao === '') {
                continue;
            }

            @unlink(ROOT_UPLOADS_IMG . $baseName . '.' . $extensao);
        }
    }

    private static function deleteConstrutoraLogo(int $idConstrutora): bool {
        $idConstrutora = (int) $idConstrutora;
        if ($idConstrutora <= 0) {
            return false;
        }

        $construtoraAtual = self::getConstrutoraById($idConstrutora);
        if (!$construtoraAtual) {
            return false;
        }

        self::deleteConstrutoraLogoFiles((string) ($construtoraAtual->logotipo ?? ''));

        return BaseModel::update(Construtora::getTable(), [
            'logotipo' => null,
        ], $idConstrutora) !== false;
    }

    private static function updateConstrutoraProfile(int $idConstrutora, array $payload): bool {
        $idConstrutora = (int) $idConstrutora;
        if ($idConstrutora <= 0) {
            return true;
        }

        $construtoraAtual = self::getConstrutoraById($idConstrutora);

        $siteAtual = (string) ($construtoraAtual->site ?? '');
        $siteNormalizado = self::normalizeSiteValue(self::payloadText($payload, 'site', $siteAtual), $siteAtual);
        if (!$siteNormalizado['valid']) {
            return false;
        }

        $updateData = [
            'nome_responsavel' => self::payloadText($payload, 'nome_responsavel', (string) ($construtoraAtual->nome_responsavel ?? '')),
            'celular'          => self::payloadText($payload, 'celular', (string) ($construtoraAtual->celular ?? '')),
            'endereco'         => self::payloadText($payload, 'endereco', (string) ($construtoraAtual->endereco ?? '')),
            'numero'           => self::payloadText($payload, 'numero', (string) ($construtoraAtual->numero ?? '')),
            'bairro'           => self::payloadText($payload, 'bairro', (string) ($construtoraAtual->bairro ?? '')),
            'complemento'      => self::payloadText($payload, 'complemento', (string) ($construtoraAtual->complemento ?? '')),
            'cidade'           => self::payloadInt($payload,  'cidade', (int) ($construtoraAtual->cidade ?? 0)),
            'uf'               => self::payloadText($payload, 'uf', (string) ($construtoraAtual->uf ?? '')),
            'cep'              => self::payloadText($payload, 'cep', (string) ($construtoraAtual->cep ?? '')),
            'site'             => (string) $siteNormalizado['value'],
            'email_cobranca'   => self::payloadText($payload, 'email_cobranca', (string) ($construtoraAtual->email_cobranca ?? '')),
            'email_propostas'  => self::payloadText($payload, 'email_propostas', (string) ($construtoraAtual->email_propostas ?? '')),
            'descricao'        => self::payloadText($payload, 'descricao', (string) ($construtoraAtual->descricao ?? '')),
        ];

        if ($updateData['email_cobranca'] !== '' && !filter_var($updateData['email_cobranca'], FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if ($updateData['email_propostas'] !== '' && !filter_var($updateData['email_propostas'], FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $updated = BaseModel::update(Construtora::getTable(), $updateData, $idConstrutora);
        if ($updated === false) {
            return false;
        }

        if (!empty($_FILES['logotipo']['name'] ?? '')) {
            if (!upload_save_img_basic('logotipo', 'logo-construtora-' . $idConstrutora, 400, 400, 'fit', 90, $idConstrutora, Construtora::getTable())) {
                return false;
            }
        }

        return true;
    }

    private static function updateCorretorProfile(int $idUsuario, int $idConta, array $payload): bool {
        $idConta = (int) $idConta;
        if ($idConta <= 0) {
            return false;
        }

        $contaAtual = self::getContaCorretorByUsuario((int) $idUsuario);
        if (!$contaAtual || (int) ($contaAtual->id ?? 0) !== $idConta) {
            return false;
        }

        $siteAtual = (string) ($contaAtual->site ?? '');
        $siteNormalizado = self::normalizeSiteValue(self::payloadText($payload, 'site', $siteAtual), $siteAtual);
        if (!$siteNormalizado['valid']) {
            return false;
        }

        $nomeCorretor = self::payloadText($payload, 'nome_responsavel', (string) ($contaAtual->nome_responsavel ?? $contaAtual->nome ?? ''));
        $updateData = [
            'nome'              => $nomeCorretor,
            'nome_responsavel'  => $nomeCorretor,
            'creci'            => self::payloadText($payload, 'creci', (string) ($contaAtual->creci ?? '')),
            'celular'          => self::payloadText($payload, 'celular', (string) ($contaAtual->celular ?? '')),
            'endereco'         => self::payloadText($payload, 'endereco', (string) ($contaAtual->endereco ?? '')),
            'numero'           => self::payloadText($payload, 'numero', (string) ($contaAtual->numero ?? '')),
            'bairro'           => self::payloadText($payload, 'bairro', (string) ($contaAtual->bairro ?? '')),
            'complemento'      => self::payloadText($payload, 'complemento', (string) ($contaAtual->complemento ?? '')),
            'cidade'           => self::payloadInt($payload, 'cidade', (int) ($contaAtual->cidade ?? 0)),
            'uf'               => self::payloadText($payload, 'uf', (string) ($contaAtual->uf ?? '')),
            'cep'              => self::payloadText($payload, 'cep', (string) ($contaAtual->cep ?? '')),
            'site'             => (string) $siteNormalizado['value'],
            'descricao'        => self::payloadText($payload, 'descricao', (string) ($contaAtual->descricao ?? '')),
        ];

        if ($updateData['nome_responsavel'] !== '' && (strlen($updateData['nome_responsavel']) < 3 || strlen($updateData['nome_responsavel']) > 190)) {
            return false;
        }

        if (strlen($updateData['celular']) > 20) {
            return false;
        }

        if (strlen($updateData['creci']) > 30) {
            return false;
        }

        $updated = BaseModel::update(AnuncianteConta::getTable(), $updateData, $idConta);
        if ($updated === false) {
            return false;
        }

        if (!empty($_FILES['logotipo']['name'] ?? '')) {
            if (!upload_save_img_basic('logotipo', 'logo-corretor-' . $idConta, 400, 400, 'fit', 90, $idConta, AnuncianteConta::getTable())) {
                return false;
            }
        }

        return true;
    }

    public static function updateProfile(int $idUsuario, string $emailAtual, array $payload): array {
        $usuarioDB = UsuarioPortal::findUsuarioById($idUsuario);
        if (!$usuarioDB) {
            return ['status' => '0', 'message' => 'Usuário não encontrado no sistema.'];
        }

        $construtoraAtualizada = null;
        $contaCorretor = self::getContaCorretorByUsuario($idUsuario);

        $action = trim((string) ($payload['action'] ?? ''));
        if ($action === 'remover_logotipo') {
            if ($contaCorretor) {
                self::deleteConstrutoraLogoFiles((string) ($contaCorretor->logotipo ?? ''));

                if (BaseModel::update(AnuncianteConta::getTable(), ['logotipo' => null], (int) $contaCorretor->id) === false) {
                    return ['status' => '0', 'message' => 'Não foi possível remover a logo.'];
                }

                return [
                    'status'  => '1',
                    'message' => 'Logo removida com sucesso!',
                    'data'    => [
                        'nome'    => (string) $usuarioDB->nome,
                        'celular' => (string) ($contaCorretor->celular ?? ''),
                    ],
                ];
            }

            $idConstrutora = self::getConstrutoraIdByUsuario($idUsuario);

            if ($idConstrutora <= 0) {
                return ['status' => '0', 'message' => 'Construtora não encontrada.'];
            }

            if (!self::deleteConstrutoraLogo($idConstrutora)) {
                return ['status' => '0', 'message' => 'Não foi possível remover a logo.'];
            }

            $construtoraAtual = self::getConstrutoraById($idConstrutora);

            return [
                'status'  => '1',
                'message' => 'Logo removida com sucesso!',
                'data'    => [
                    'nome'    => (string) $usuarioDB->nome,
                    'celular' => (string) ($construtoraAtual->celular ?? ''),
                ],
            ];
        }

        $formTipo = trim((string) ($payload['form_tipo'] ?? 'geral'));

        if ($formTipo === 'senha') {
            $senhaAtual     = trim((string) ($payload['senha_atual'] ?? ''));
            $novaSenha      = trim((string) ($payload['nova_senha'] ?? ''));
            $confirmarSenha = trim((string) ($payload['confirmar_nova_senha'] ?? ''));

            if ($senhaAtual === '') {
                return ['status' => '0', 'message' => 'Senha atual é obrigatória para alterar a senha.'];
            }

            if ($novaSenha === '') {
                return ['status' => '0', 'message' => 'Nova senha é obrigatória.'];
            }

            if ($novaSenha !== $confirmarSenha) {
                return ['status' => '0', 'message' => 'As novas senhas não conferem.'];
            }

            if (strlen($novaSenha) < 8) {
                return ['status' => '0', 'message' => 'Nova senha deve ter mínimo 8 caracteres.'];
            }

            if (strlen($novaSenha) > 255) {
                return ['status' => '0', 'message' => 'Nova senha é muito longa.'];
            }

            if (empty($usuarioDB->senha) || !password_verify($senhaAtual, (string) $usuarioDB->senha)) {
                return ['status' => '0', 'message' => 'Senha atual incorreta.'];
            }

            $senhaHash = password_hash($novaSenha, PASSWORD_DEFAULT);
            if ($senhaHash === false) {
                return ['status' => '0', 'message' => 'Não foi possível processar a nova senha.'];
            }

            $atualizado = UsuarioPortal::updateProfile($idUsuario, [
                'senha' => $senhaHash,
            ]);

            if (!$atualizado) {
                return ['status' => '0', 'message' => 'Erro ao atualizar a senha. Tente novamente.'];
            }

            PerfilClienteMailer::sendProfileUpdated((string) $usuarioDB->nome, $emailAtual);

            return [
                'status'  => '1',
                'message' => 'Senha atualizada com sucesso!',
                'data'    => [
                    'nome'    => (string) $usuarioDB->nome,
                    'celular' => self::getClienteCelular((string) $usuarioDB->email),
                ],
            ];
        }

        $nomePortal          = trim((string) \Sanitizer::inputSanitizer($payload['nome'] ?? '', 'string'));
        $nomeResponsavel     = trim((string) \Sanitizer::inputSanitizer($payload['nome_responsavel'] ?? '', 'string'));
        $celular             = trim((string) \Sanitizer::inputSanitizer($payload['celular'] ?? '', 'string'));

        $ehAnunciante = self::usuarioEhAnunciante($idUsuario);

        if (!$ehAnunciante && $nomePortal === '') {
            return ['status' => '0', 'message' => 'Nome é obrigatório.'];
        }

        if (!$ehAnunciante && (strlen($nomePortal) < 3 || strlen($nomePortal) > 190)) {
            return ['status' => '0', 'message' => 'Nome deve ter entre 3 e 190 caracteres.'];
        }

        if ($ehAnunciante && $nomeResponsavel !== '' && (strlen($nomeResponsavel) < 3 || strlen($nomeResponsavel) > 190)) {
            return ['status' => '0', 'message' => 'Nome do responsável deve ter entre 3 e 190 caracteres.'];
        }

        if ($celular !== '' && strlen($celular) > 20) {
            return ['status' => '0', 'message' => 'Telefone/Celular inválido.'];
        }

        $usuarioAtualizado = $usuarioDB;

        if (!$ehAnunciante) {
            $updateData = [
                'nome'    => $nomePortal,
            ];

            $atualizado = UsuarioPortal::updateProfile($idUsuario, $updateData);
            if (!$atualizado) {
                return ['status' => '0', 'message' => 'Erro ao atualizar dados. Tente novamente.'];
            }

            if (!Cliente::upsertByEmail([
                'nome'       => $nomePortal,
                'email'      => (string) $usuarioDB->email,
                'celular'    => $celular,
                'status'     => (int) ($usuarioDB->status ?? 1),
            ])) {
                return ['status' => '0', 'message' => 'Dados atualizados, mas não foi possível salvar o celular do cliente.'];
            }

            $usuarioAtualizado = UsuarioPortal::findUsuarioById($idUsuario);
            if (!$usuarioAtualizado) {
                return ['status' => '0', 'message' => 'Dados atualizados, mas não foi possível recarregar o usuário.'];
            }
        }

        $idConstrutora = self::getConstrutoraIdByUsuario($idUsuario);
        if ($contaCorretor) {
            if (!self::updateCorretorProfile($idUsuario, (int) $contaCorretor->id, $payload)) {
                return ['status' => '0', 'message' => 'Dados salvos, mas não foi possível atualizar o cadastro do corretor.'];
            }

            $contaAtualizada = self::getContaCorretorByUsuario($idUsuario);
            if ($contaAtualizada) {
                $celular = (string) ($contaAtualizada->celular ?? $celular);
            }
        } elseif ($idConstrutora > 0) {
            if (!self::updateConstrutoraProfile($idConstrutora, $payload)) {
                return ['status' => '0', 'message' => 'Dados salvos, mas não foi possível atualizar a construtora.'];
            }

            $construtoraAtualizada = self::getConstrutoraById($idConstrutora);
            if ($construtoraAtualizada) {
                $celular = (string) ($construtoraAtualizada->celular ?? $celular);
            }
        }

        PerfilClienteMailer::sendProfileUpdated((string) $usuarioAtualizado->nome, $emailAtual);

        return [
            'status'  => '1',
            'message' => 'Perfil atualizado com sucesso!',
            'data'    => [
                'nome'    => (string) $usuarioAtualizado->nome,
                'celular' => $contaCorretor
                    ? $celular
                    : ($ehAnunciante && $idConstrutora > 0
                        ? (string) ($construtoraAtualizada->celular ?? $celular)
                        : self::getClienteCelular((string) $usuarioAtualizado->email)),
            ],
        ];
    }
}
