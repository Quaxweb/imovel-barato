<?php

namespace App\Controllers;

require_once APP_MODELS . 'BaseModel.php';
require_once APP_MODELS . 'UsuarioPortal.php';
require_once APP . 'Mailers/Class/ConstrutoraMailer.php';

use App\Models\BaseModel;
use App\Models\UsuarioPortal;
use App\Mailers\ConstrutoraMailer;

class AssinarContratoController {

    private static function encodeContractId(int $id): string {
        return rtrim(strtr(base64_encode((string) $id), '+/', '-_'), '=');
    }

    private static function decodeContractId(string $encodedId): int {
        $encodedId = trim($encodedId);

        if ($encodedId === '') {
            return 0;
        }

        $padded  = strtr($encodedId, '-_', '+/');
        $padding = strlen($padded) % 4;
        if ($padding > 0) {
            $padded .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($padded, true);
        if ($decoded === false || !ctype_digit($decoded)) {
            return 0;
        }

        return (int) $decoded;
    }

    private static function buildContractToken(int $id, string $criado): string {
        return hash_hmac('sha256', self::encodeContractId($id) . '|' . $criado, HASH);
    }

    private static function denyAccess(string $message = 'Link de assinatura inválido.') : void {
        http_response_code(403);
        die($message);
    }

   

    private static function getClientIp(): string {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

        if ($ip === '') {
            return '';
        }

        return substr($ip, 0, 45);
    }

    private static function syncConstrutoraPortalAccess(int $idConstrutora, object $construtora): ?object {
        global $db, $tables;

        $idConstrutora = (int) $idConstrutora;
        if ($idConstrutora <= 0) {
            return null;
        }

        $email = strtolower(trim((string) ($construtora->email ?? '')));
        if ($email === '') {
            return null;
        }

        $nomePortal = trim((string) ($construtora->nome_fantasia ?? ''));
        if ($nomePortal === '') {
            $nomePortal = trim((string) ($construtora->razao_social ?? ''));
        }
        if ($nomePortal === '') {
            $nomePortal = 'Construtora #' . $idConstrutora;
        }

        $status = (int) ($construtora->status ?? 1);
        $perfilAtual = $db->get_row("SELECT id_usuario FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_construtora = '{$idConstrutora}' LIMIT 1");
        $idUsuarioPortal = $perfilAtual ? (int) ($perfilAtual->id_usuario ?? 0) : 0;

        $usuarioPortal = $idUsuarioPortal > 0 ? UsuarioPortal::findUsuarioById($idUsuarioPortal) : null;
        if (!$usuarioPortal) {
            $usuarioPortal = UsuarioPortal::findByEmail($email);
            if ($usuarioPortal) {
                $idUsuarioPortal = (int) $usuarioPortal->id;
            }
        }

        if (!$usuarioPortal) {
            $idUsuarioPortal = UsuarioPortal::create([
                'nome'   => $nomePortal,
                'email'  => $email,
                'senha'  => null,
                'status' => $status,
            ]);

            if ($idUsuarioPortal <= 0) {
                return null;
            }

            $usuarioPortal = UsuarioPortal::findUsuarioById($idUsuarioPortal);
            if (!$usuarioPortal) {
                return null;
            }
        } else {
            UsuarioPortal::updateCredentialsById((int) $usuarioPortal->id, $nomePortal);
            UsuarioPortal::updateStatusById((int) $usuarioPortal->id, $status);
        }

        $db->query("INSERT IGNORE INTO {$tables['USUARIOS_PORTAL_ROLES']} (id_usuario, role) VALUES ('{$idUsuarioPortal}', 'anunciante')");
        $db->query("DELETE FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_construtora = '{$idConstrutora}' AND id_usuario != '{$idUsuarioPortal}'");

        $perfilExistente = $db->get_row("SELECT id FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_construtora = '{$idConstrutora}' AND id_usuario = '{$idUsuarioPortal}' LIMIT 1");
        if ($perfilExistente && !empty($perfilExistente->id)) {
            $db->update($tables['USUARIOS_ANUNCIANTE_PERFIL'], [
                'id_usuario'     => $idUsuarioPortal,
                'id_construtora' => $idConstrutora,
            ], ['id' => (int) $perfilExistente->id]);
        } else {
            $insertPerfil = $db->insert($tables['USUARIOS_ANUNCIANTE_PERFIL'], [
                'id_usuario'     => $idUsuarioPortal,
                'id_construtora' => $idConstrutora,
            ]);

            if (!$insertPerfil) {
                return null;
            }
        }

        return $usuarioPortal;
    }

    private static function sendConstrutoraWelcomeAccessEmailFromAcceptance(int $idConstrutora, ?object $construtora = null): bool {
        global $db, $tables;

        $idConstrutora = (int) $idConstrutora;
        if ($idConstrutora <= 0) {
            return false;
        }

        if (!$construtora) {
            $construtora = $db->get_row("SELECT id, razao_social, nome_fantasia, email, status FROM {$tables['CONSTRUTORAS']} WHERE id = '{$idConstrutora}' AND status = 1 LIMIT 1");
        }

        if (!$construtora || empty($construtora->email)) {
            return false;
        }

        $usuarioPortal = self::syncConstrutoraPortalAccess($idConstrutora, $construtora);
        if (!$usuarioPortal || empty($usuarioPortal->email)) {
            return false;
        }

        $idUsuarioPortal = (int) ($usuarioPortal->id ?? 0);
        $emailUsuarioPortal = (string) ($usuarioPortal->email ?? '');
        $nomeUsuarioPortal = (string) ($usuarioPortal->nome ?? '');

        $resetToken = build_password_reset_token($idUsuarioPortal, $emailUsuarioPortal, 7200);
        if ($resetToken === '') {
            return false;
        }

        $resetUrl = route('redefinir-senha') . '?token=' . urlencode($resetToken);

        return ConstrutoraMailer::sendWelcomePassword($nomeUsuarioPortal, $emailUsuarioPortal, $resetUrl);
    }

    private static function sendCorretorWelcomeAccessEmailFromAcceptance(int $idConta): bool {
        global $db, $tables;

        $idConta = (int) $idConta;
        if ($idConta <= 0) {
            return false;
        }

        $qConta = $db->get_row("SELECT ac.nome, up.id AS id_usuario, up.nome AS portal_nome, up.email AS portal_email
            FROM {$tables['ANUNCIANTE_CONTAS']} AS ac
            INNER JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu ON acu.id_conta = ac.id AND acu.status = 1
            INNER JOIN {$tables['USUARIOS_PORTAL']} AS up ON up.id = acu.id_usuario
            WHERE ac.id = '{$idConta}' AND ac.tipo_conta = 'corretor' AND ac.status = 1
            LIMIT 1");

        if (!$qConta || empty($qConta->portal_email)) {
            return false;
        }

        $resetToken = build_password_reset_token((int) $qConta->id_usuario, (string) $qConta->portal_email, 7200);
        if ($resetToken === '') {
            return false;
        }

        $resetUrl = route('redefinir-senha') . '?token=' . urlencode($resetToken);
        $nome = trim((string) ($qConta->portal_nome ?? $qConta->nome ?? 'Corretor'));

        return ConstrutoraMailer::sendWelcomePassword($nome, (string) $qConta->portal_email, $resetUrl);
    }

    private static function sendAdminContractAcceptedEmail(object $q, ?object $qConstrutora, ?object $qPlano, string $dataAceite, string $ipUsuario): bool {
        $tipoContratante = strtolower(trim((string) ($q->tipo_contratante ?? '')));
        $ehCorretor = $tipoContratante === 'corretor'
            || (!empty($q->id_conta) && empty($q->id_construtora));
        $tipoContratanteLabel = $ehCorretor ? 'Corretor' : 'Construtora';
        $artigoContratante = $ehCorretor ? 'O corretor' : 'A construtora';
        $destinatarioContratante = $ehCorretor ? 'o corretor' : 'a construtora';

        $nomeConstrutora = trim((string) ($qConstrutora->nome_fantasia ?? $qConstrutora->razao_social ?? $q->razao_social ?? ''));
        if ($nomeConstrutora === '') {
            $nomeConstrutora = $tipoContratanteLabel;
        }

        $emailConstrutora   = trim((string) ($qConstrutora->email ?? $q->email ?? ''));
        $planoNome          = trim((string) ($q->plano_contratado ?? ($qPlano->titulo ?? '')));
        $valorMensal        = trim((string) ($q->valor_mensal ?? ''));
        if ($qPlano && function_exists('buildContractPlanPresentation')) {
            $planoDisplay = buildContractPlanPresentation([
                'plano_contratado' => $planoNome,
                'valor_mensal' => $valorMensal,
            ], $qPlano);

            if (!empty($planoDisplay['is_promocional'])) {
                $valorMensal = (string) ($planoDisplay['valor_mensal_texto'] ?? $valorMensal);
            }
        }
        if (strpos($valorMensal, 'Bonificado durante o período') === 0) {
            $valorMensal = 'Bonificado durante o período promocional';
        }
        $dataAceiteFormatada= $dataAceite !== '' ? data($dataAceite, 'd/m/Y H:i') : data(date('Y-m-d H:i:s'), 'd/m/Y H:i');

        $assunto = 'Contrato aceito - ' . $nomeConstrutora;

        $mensagem = '
            <h2>Contrato aceito</h2>
            <p>' . $artigoContratante . ' abaixo aceitou o contrato enviado pelo portal:</p>
            <ul>
                <li><strong>' . e($tipoContratanteLabel) . ':</strong> ' . e($nomeConstrutora) . '</li>
                <li><strong>Contrato:</strong> #' . (int) $q->id . '</li>
                <li><strong>Plano:</strong> ' . e($planoNome !== '' ? $planoNome : '-') . '</li>
                <li><strong>Valor mensal:</strong> ' . e($valorMensal !== '' ? $valorMensal : '-') . '</li>
                <li><strong>Data do aceite:</strong> ' . e($dataAceiteFormatada) . '</li>
                <li><strong>IP do aceite:</strong> ' . e($ipUsuario !== '' ? $ipUsuario : '-') . '</li>
            </ul>
            <p>O e-mail de boas-vindas com o acesso inicial também foi disparado para ' . $destinatarioContratante . '.</p>
        ';

        return (bool) SendMailAdm($assunto, $mensagem);
    }

    public static function index($viewFile) {
        global $db, $tables;

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $encodedId = trim((string) ($_GET['id'] ?? ''));
        $token = trim((string) ($_GET['token'] ?? ''));

        $id = self::decodeContractId($encodedId);

        $q = null;
        $qConstrutora = null;
        $qPlano = null;

        if ($id <= 0 || $token === '') {
            self::denyAccess();
        }


        if (!function_exists('buildContractDueDate')) {
            function buildContractDueDate(int $diaVencimento): string {
                $diaVencimento = max(1, min(31, $diaVencimento));
                $hoje = new \DateTimeImmutable('today');
                $diaAtual = (int) $hoje->format('j');
                $base = $diaVencimento < $diaAtual ? $hoje->modify('first day of next month') : $hoje;
                $ano = (int) $base->format('Y');
                $mes = (int) $base->format('n');
                $ultimoDia = (int) $base->format('t');
                $diaFinal = min($diaVencimento, $ultimoDia);

                return sprintf('%02d/%02d/%04d', $diaFinal, $mes, $ano);
            }
        }

        if ($id > 0) {
            $q = $db->get_row("SELECT cc.*, cn.razao_social AS construtora_razao_social, cn.nome_fantasia AS construtora_nome_fantasia, ci.nome AS cidade_nome FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc LEFT JOIN {$tables['CONSTRUTORAS']} cn ON cn.id = cc.id_construtora LEFT JOIN {$tables['CIDADES']} ci ON ci.id = cn.cidade WHERE cc.id = '{$id}' LIMIT 1");

            if ($q) {
                $expectedToken = self::buildContractToken((int) $q->id, (string) ($q->criado ?? ''));
                if (!hash_equals($expectedToken, $token)) {
                    self::denyAccess('Token de assinatura inválido.');
                }
            }
        }

        if ($q && !empty($q->id_construtora)) {
            $idConstrutora = (int) $q->id_construtora;
            $qConstrutora = $db->get_row("SELECT c.*, ci.nome AS cidade_nome FROM {$tables['CONSTRUTORAS']} c LEFT JOIN {$tables['CIDADES']} ci ON ci.id = c.cidade WHERE c.id = '{$idConstrutora}' LIMIT 1");
        } elseif ($q && !empty($q->id_conta)) {
            $qConta = $db->get_row("SELECT ac.*, ci.nome AS cidade_nome FROM {$tables['ANUNCIANTE_CONTAS']} AS ac LEFT JOIN {$tables['CIDADES']} AS ci ON ci.id = ac.cidade WHERE ac.id = '" . (int) $q->id_conta . "' AND ac.tipo_conta = 'corretor' LIMIT 1");

            if ($qConta) {
                $qConstrutora = (object) [
                    'razao_social' => (string) ($q->razao_social ?: $qConta->razao_social ?: $qConta->nome),
                    'nome_fantasia' => (string) ($q->nome_fantasia ?: ($qConta->nome_fantasia ?? '')),
                    'nome_responsavel' => (string) ($q->nome_responsavel ?: $qConta->nome_responsavel ?: $qConta->nome),
                    'cargo' => (string) ($q->cargo ?: $qConta->cargo ?: 'Corretor'),
                    'cnpj' => (string) ($q->cnpj ?: $qConta->cnpj ?: ''),
                    'email' => (string) ($q->email ?: $qConta->email ?: ''),
                    'telefone_comercial' => (string) ($q->telefone_comercial ?: $qConta->telefone_comercial ?: ''),
                    'celular' => (string) ($q->celular ?: $qConta->celular ?: ''),
                    'endereco' => (string) ($q->endereco ?: $qConta->endereco ?: ''),
                    'numero' => (string) ($q->numero ?: $qConta->numero ?: ''),
                    'complemento' => (string) ($q->complemento ?: $qConta->complemento ?: ''),
                    'bairro' => (string) ($q->bairro ?: $qConta->bairro ?: ''),
                    'cidade_nome' => (string) ($q->cidade ?: $qConta->cidade_nome ?: ''),
                    'uf' => (string) ($q->uf ?: $qConta->uf ?: ''),
                    'cep' => (string) ($q->cep ?: $qConta->cep ?: ''),
                    'id_plano' => (int) ($qConta->id_plano ?? 0),
                    'dia_vencimento' => (int) ($qConta->dia_vencimento ?? 10),
                ];
            }
        }

        if ($qConstrutora && !empty($qConstrutora->id_plano)) {
	            $qPlano = $db->get_row("SELECT id, titulo, valor, valor_promocional, qtd_empreendimentos, permitir_destaques, gratuito, periodo_gratuito FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '" . (int) $qConstrutora->id_plano . "' LIMIT 1");
        }

        $qModeloAtivo = $db->get_row("SELECT id, titulo, conteudo FROM {$tables['CONTRATOS']} WHERE status = 1 ORDER BY id DESC LIMIT 1");

        $assinaturaConfirmada = !empty($_GET['aceite']) || !empty($_GET['assinada']);
        $ipUsuario = self::getClientIp();
        $assinaturaRegistrada = false;
        $dataAceiteRegistrado = null;

        if (
            $q
            && $_SERVER['REQUEST_METHOD'] === 'POST'
            && (string) ($_POST['acao'] ?? '') === 'aceitar'
        ) {
            $ipUsuario  = self::getClientIp();
            $tokenAssinatura = self::buildContractToken((int) $q->id, (string) ($q->criado ?? ''));
            $dataAceite = date('Y-m-d H:i:s');

            if (!hash_equals($tokenAssinatura, $token)) {
                self::denyAccess('Token de aceite inválido.');
            }

            $escIp = BaseModel::escape($ipUsuario);
            $escToken = BaseModel::escape($token);
            $alvoContrato = !empty($q->id_conta)
                ? "id_conta = '" . (int) $q->id_conta . "' AND tipo_contratante = 'corretor'"
                : "id_construtora = '" . (int) $q->id_construtora . "'";
            $atualizado = $db->query("UPDATE {$tables['CONSTRUTORAS_CONTRATOS']} SET assinado = 1, assinado_em = NOW(), assinatura_ip = '{$escIp}', assinatura_token = '{$escToken}' WHERE id = '" . (int) $q->id . "' AND {$alvoContrato} LIMIT 1");

            if ($atualizado === false) {
                http_response_code(500);
                die('Não foi possível registrar o aceite.');
            }

            if (!empty($q->id_conta)) {
                registrar_historico_corretor(
                    (int) $q->id_conta,
                    'contrato_aceito',
                    'Contrato aceito',
                    'O contrato foi aceito pelo link seguro.',
                    [
                        'id_contrato' => (int) $q->id,
                        'assinado_em' => $dataAceite,
                        'ip_aceite' => $ipUsuario,
                    ]
                );
                $welcomeEmailEnviado = self::sendCorretorWelcomeAccessEmailFromAcceptance((int) $q->id_conta);
            } else {
                registrar_historico_construtora(
                    (int) $q->id_construtora,
                    'contrato_aceito',
                    'Contrato aceito',
                    'O contrato foi aceito pelo link seguro.',
                    [
                        'id_contrato'   => (int) $q->id,
                        'assinado_em'   => $dataAceite,
                        'ip_aceite'     => $ipUsuario,
                    ]
                );

                $welcomeEmailEnviado = self::sendConstrutoraWelcomeAccessEmailFromAcceptance((int) $q->id_construtora, $qConstrutora);
            }

            if ($welcomeEmailEnviado) {
                if (!empty($q->id_conta)) {
                    registrar_historico_corretor(
                        (int) $q->id_conta,
                        'envio_email_acesso',
                        'E-mail de acesso enviado',
                        'O e-mail de boas-vindas com o link de criação de senha foi enviado após a aceitação do contrato.',
                        [
                            'id_contrato' => (int) $q->id,
                            'assinado_em' => $dataAceite,
                            'ip_aceite' => $ipUsuario,
                        ]
                    );
                } else {
                    registrar_historico_construtora(
                        (int) $q->id_construtora,
                    'envio_email_acesso',
                    'E-mail de acesso enviado',
                    'O e-mail de boas-vindas com o link de criação de senha foi enviado após a aceitação do contrato.',
                    [
                        'id_contrato' => (int) $q->id,
                        'assinado_em' => $dataAceite,
                        'ip_aceite'   => $ipUsuario,
                    ]
					);
                }
            }

            self::sendAdminContractAcceptedEmail($q, $qConstrutora, $qPlano, $dataAceite, $ipUsuario);

            $assinaturaRegistrada = true;
            $dataAceiteRegistrado = $dataAceite;
        }

        $dadosContrato = [];

        if ($q) {
            $valorNumerico = (float) str_replace(',', '.', (string) ($q->valor_mensal ?? ''));
            if ($valorNumerico <= 0 && $qPlano) {
                $valorPromocional = (float) ($qPlano->valor_promocional ?? 0);
                $valorBase = $valorPromocional > 0 ? $valorPromocional : (float) ($qPlano->valor ?? 0);
                $q->valor_mensal = number_format($valorBase, 2, ',', '.');
            }

            $toFloat = static function ($value): float {
                if (is_numeric($value)) {
                    return (float) $value;
                }

                $texto = trim((string) $value);
                if ($texto === '') {
                    return 0.0;
                }

                $texto = str_replace('.', '', $texto);
                $texto = str_replace(',', '.', $texto);

                return is_numeric($texto) ? (float) $texto : 0.0;
            };

            $valorPlanoBaseContrato = $toFloat($q->valor_plano_base ?? 0);
            if ($valorPlanoBaseContrato <= 0 && $qPlano) {
                $valorPromocionalPlano = (float) ($qPlano->valor_promocional ?? 0);
                $valorPlanoBaseContrato = $valorPromocionalPlano > 0 ? $valorPromocionalPlano : (float) ($qPlano->valor ?? 0);
            }

            $valorTotalDestaquesContrato = $toFloat($q->valor_total_destaques ?? 0);
            $valorTotalEmpreendimentosAdicionaisContrato = $toFloat($q->valor_total_empreendimentos_adicionais ?? 0);
            $valorMensalTotalContrato = $toFloat($q->valor_total_mensal ?? 0);
            if ($valorMensalTotalContrato <= 0) {
                $valorMensalTotalContrato = $valorPlanoBaseContrato + $valorTotalDestaquesContrato + $valorTotalEmpreendimentosAdicionaisContrato;
            }

            $dadosContrato = [
                'razao_social' => (string) ($q->razao_social ?? ''),
                'nome_fantasia' => (string) ($q->nome_fantasia ?? ''),
                'nome_responsavel' => (string) ($q->nome_responsavel ?? ''),
                'cargo' => trim((string) ($q->cargo ?? '')),
                'plano_contratado' => trim((string) ($q->plano_contratado ?? '')),
                'valor_plano' => number_format($valorPlanoBaseContrato, 2, ',', '.'),
                'valor_mensal' => number_format($valorMensalTotalContrato, 2, ',', '.'),
                'empreendimentos_cadastrados' => trim((string) ($q->empreendimentos_cadastrados ?? '')),
                'destaques_contratados' => trim((string) ($q->destaques_contratados ?? '')),
                'destaques_bonificados' => (string) max(0, (int) ($q->qtd_anuncios_destaques_bonus ?? 0)),
                'empreendimentos_adicionais' => (string) max(0, (int) ($q->qtd_empreendimentos_adicionais ?? 0)),
                'data_vencimento' => trim((string) ($q->data_vencimento ?? '')),
                'cnpj' => (string) ($q->cnpj ?? ''),
                'ie' => (string) ($q->ie ?? ''),
                'email' => (string) ($q->email ?? ''),
                'telefone_comercial' => (string) ($q->telefone_comercial ?? ''),
                'celular' => (string) ($q->celular ?? ''),
                'endereco' => (string) ($q->endereco ?? ''),
                'numero' => (string) ($q->numero ?? ''),
                'complemento' => (string) ($q->complemento ?? ''),
                'bairro' => (string) ($q->bairro ?? ''),
                'cidade' => (string) ($q->cidade ?? ($q->cidade_nome ?? '')),
                'uf' => strtoupper((string) ($q->uf ?? '')),
                'cep' => (string) ($q->cep ?? ''),
                'data_geracao' => !empty($q->criado) ? data($q->criado, 'd/m/Y H:i') : data(date('Y-m-d H:i:s'), 'd/m/Y H:i'),
            ];

            if (empty($dadosContrato['plano_contratado']) && $qPlano) {
                $dadosContrato['plano_contratado'] = (string) ($qPlano->titulo ?? '');
            }

            if (empty($dadosContrato['cargo']) && !empty($qConstrutora->cargo)) {
                $dadosContrato['cargo'] = (string) $qConstrutora->cargo;
            }

            if (empty($dadosContrato['valor_mensal'])) {
                $dadosContrato['valor_mensal'] = number_format($valorMensalTotalContrato, 2, ',', '.');
            }

            if (empty($dadosContrato['empreendimentos_cadastrados']) && $qPlano) {
                $dadosContrato['empreendimentos_cadastrados'] = (string) ((int) ($qPlano->qtd_empreendimentos ?? 0));
            }

            if (empty($dadosContrato['destaques_contratados'])) {
                $dadosContrato['destaques_contratados'] = (string) ((int) ($qConstrutora->qtd_anuncios_destaques ?? 0));
            }

            if (empty($dadosContrato['data_vencimento']) && !empty($qConstrutora->dia_vencimento)) {
                $dadosContrato['data_vencimento'] = buildContractDueDate((int) $qConstrutora->dia_vencimento);
            }

            $planoDisplay  = buildContractPlanPresentation($dadosContrato, $qPlano);
            $dadosContrato = array_merge($dadosContrato, $planoDisplay);

            $dadosContratoConteudo = $dadosContrato;
            $dadosContratoConteudo['plano_contratado'] = (string) ($planoDisplay['plano_contratado_texto'] ?? $dadosContrato['plano_contratado']);
            $dadosContratoConteudo['valor_mensal'] = (string) ($planoDisplay['valor_mensal_texto'] ?? $dadosContrato['valor_mensal']);
            $valorPlanoNumero = (float) str_replace(',', '.', str_replace('.', '', (string) ($dadosContrato['valor_plano'] ?? $dadosContrato['valor_plano_base'] ?? 0)));
            $dadosContratoConteudo['valor_plano'] = 'R$ ' . number_format($valorPlanoNumero, 2, ',', '.');

            // Plano gratuito: não mostrar data de vencimento nos placeholders
            if (!empty($planoDisplay['is_promocional'])) {
                $dadosContratoConteudo['data_vencimento'] = '-';
            }

            $conteudoBase = trim((string) ($qModeloAtivo->conteudo ?? ''));

            if ($conteudoBase === '') {
                $conteudoBase = (string) ($q->conteudo ?? '');
            }

            $q->conteudo = renderTemplatePlaceholders($conteudoBase, $dadosContratoConteudo);

            if ($assinaturaRegistrada && !empty($q->arquivo_pdf)) {
                $arquivoPdfValor  = trim((string) $q->arquivo_pdf);
                $arquivoPdfFisico = resolveContractPdfPhysicalPath($arquivoPdfValor);

                if ($arquivoPdfFisico !== '' && is_file($arquivoPdfFisico)) {
                    $paginaAceiteHtml = buildContractAcceptancePageHtml([
                        'logo_url' => IMG . 'logo-direto-na-planta-full.svg',
                        'nome_construtora' => (string) ($qConstrutora->razao_social ?? ''),
                        'nome_fantasia' => (string) ($q->nome_fantasia ?? ($qConstrutora->nome_fantasia ?? '')),
                        'nome_responsavel' => (string) ($q->nome_responsavel ?? ($qConstrutora->nome_responsavel ?? '')),
                        'cadastro_usuario' => (string) ($q->cadastro_usuario ?? ''),
                        'cadastro_ip' => (string) ($q->cadastro_ip ?? ''),
                        'data_criacao' => (string) ($q->criado ?? ''),
                        'aprovacao_usuario' => (string) ($q->aprovacao_usuario ?? ''),
                        'aprovacao_ip'      => (string) ($q->aprovacao_ip      ?? ''),
                        'aprovado_em'       => (string) ($q->aprovado_em       ?? ''),
                        'assinado_em' => $dataAceiteRegistrado ?? (string) ($q->assinado_em ?? ''),
                        'ip_aceite' => $ipUsuario,
                    ]);

                    $pdfAtualizado = saveContractPdfFile(
                        $dadosContrato,
                        (string) $q->conteudo,
                        $arquivoPdfFisico,
                        IMG . 'logo-direto-na-planta-full.svg',
                        data($dataAceiteRegistrado ?? (string) ($q->assinado_em ?? $q->criado ?? date('Y-m-d H:i:s')), 'd/m/Y'),
                        data($dataAceiteRegistrado ?? (string) ($q->assinado_em ?? $q->criado ?? date('Y-m-d H:i:s')), 'H:i'),
                        $paginaAceiteHtml
                    );

                    if (!$pdfAtualizado) {
                        error_log('Não foi possível atualizar o PDF do contrato aceito: ' . $arquivoPdfFisico);
                    }
                }
            }

        }

        if ($assinaturaRegistrada) {
            $redirectUrl = HTTP . '/aceitar-contrato?id=' . rawurlencode($encodedId) . '&token=' . rawurlencode($token) . '&aceite=1';
            header('Location: ' . $redirectUrl);
            exit;
        }

        if ($assinaturaConfirmada) {
            header('Refresh: 4; url=' . HTTP);
        }

        $dataEmissao = (!empty($q) && !empty($q->criado)) ? (string) $q->criado : date('Y-m-d H:i:s');

        return view($viewFile, [
            'q'             => $q,
            'qConstrutora'  => $qConstrutora,
            'qPlano'        => $qPlano,
            'idAssinatura'  => $encodedId,
            'tokenAssinatura' => $token,
            'assinaturaConfirmada' => $assinaturaConfirmada,
            'ipUsuario'     => $ipUsuario,
            'logoUrl'       => IMG . 'logo-direto-na-planta-full.svg',
            'emissao'       => data($dataEmissao, 'd/m/Y'),
            'horaEmissao'   => data($dataEmissao, 'H:i'),
            'tituloPagina'  => 'Aceitar Contrato',
        ]);

    }
}