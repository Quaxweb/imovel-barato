<?php

namespace App\Controllers;

use App\Models\BaseModel;
use App\Models\Imovel;
use App\Models\Empreendimento;
use App\Models\Construtora;
use App\Models\UsuarioPortal;
use App\Models\ImovelVisitado;
use App\Models\ConstrutoraLead;
use App\Models\CorretorConstrutora;

require_once APP_MODELS . 'BaseModel.php';
require_once APP_MODELS . 'Imovel.php';
require_once APP_MODELS . 'Empreendimento.php';
require_once APP_MODELS . 'Construtora.php';
require_once APP_MODELS . 'UsuarioPortal.php';
require_once APP_MODELS . 'ImovelVisitado.php';
require_once APP_MODELS . 'ConstrutoraLead.php';
require_once APP_MODELS . 'CorretorConstrutora.php';
require_once APP_CLASS . 'Class.anuncianteContext.php';

class DashboardClienteController {

    private static function getLeadFinalidadeOptions(): array {
        return [
            'mensagem' => 'Mensagem',
            'duvida' => 'Dúvida',
            'financiamento' => 'Financiamento',
            'whatsapp' => 'WhatsApp',
            'pagina-construtora' => 'Página da Construtora',
        ];
    }

    private static function parseLeadFilterDate(?string $dateValue): ?\DateTimeImmutable {
        $dateValue = trim((string) $dateValue);

        if ($dateValue === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!d/m/Y', $dateValue);
        $errors = \DateTimeImmutable::getLastErrors();

        if (!$date instanceof \DateTimeImmutable) {
            return null;
        }

        if (!empty($errors['warning_count']) || !empty($errors['error_count'])) {
            return null;
        }

        if ($date->format('d/m/Y') !== $dateValue) {
            return null;
        }

        return $date;
    }

    private static function getAuthenticatedLogin(): \LoginUsuario {
        if (!class_exists('LoginUsuario', false)) {
            require_once APP_CLASS . 'Class.loginUsuario.php';
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $login = new \LoginUsuario();

        if (!$login->usuarioLogado()) {
            header('Location: ' . route('entrar'));
            exit;
        }

        return $login;
    }

    private static function getDashboardOverviewData(int $idCliente): array {
        global $db, $tables;

        $totalFavoritos     = 0;
        $totalAlertasAtivos = 0;
        $totalAnunciosContatados = 0;
        $favoritosRecentes  = [];
        $anunciosContatadosRecentes = [];

        if ($idCliente > 0) {
            $totalFavoritos = (int) $db->get_var("SELECT COUNT(*) FROM {$tables['USUARIOS_PORTAL_FAVORITOS']} WHERE id_usuario = '{$idCliente}'");

            $totalAlertasAtivos = (int) $db->get_var("SELECT COUNT(*) FROM {$tables['USUARIOS_PORTAL_ALERTAS']} WHERE id_usuario = '{$idCliente}' AND ativo = 1");

            $totalAnunciosContatados = (int) $db->get_var("SELECT COUNT(*) FROM {$tables['USUARIOS_PORTAL_CONTATADOS']} WHERE id_usuario = '{$idCliente}'");

            $favoritosRecentes = BaseModel::find($tables['USUARIOS_PORTAL_FAVORITOS'] . ' AS cf')
                ->select('i.id, i.titulo, i.permalink, i.preco, i.id_empreendimento, e.titulo AS empreendimento, cf.criado AS favoritado_em')
                ->join(Imovel::getTable() . ' AS i', 'i.id = cf.id_imovel', 'INNER')
                ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
                ->where('cf.id_usuario', $idCliente)
                ->where('i.status', 1)
                ->orderBy('cf.criado', 'desc')
                ->limit(4)
                ->get() ?: [];

            $anunciosContatadosRecentes = BaseModel::find($tables['USUARIOS_PORTAL_CONTATADOS'] . ' AS cc')
                ->select('i.id, i.titulo, i.permalink, i.preco, i.id_empreendimento, e.titulo AS empreendimento, cc.criado AS contato_em')
                ->join(Imovel::getTable() . ' AS i', 'i.id = cc.id_imovel', 'INNER')
                ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
                ->where('cc.id_usuario', $idCliente)
                ->where('i.status', 1)
                ->orderBy('cc.criado', 'desc')
                ->limit(4)
                ->get() ?: [];
        }

        return [
            'totalFavoritos'             => $totalFavoritos,
            'totalAlertasAtivos'         => $totalAlertasAtivos,
            'totalAnunciosContatados'    => $totalAnunciosContatados,
            'favoritosRecentes'          => $favoritosRecentes,
            'anunciosContatadosRecentes' => $anunciosContatadosRecentes,
        ];
    }

    private static function buildContractDueDateLabel(int $diaVencimento): string {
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

    private static function buildPromotionalEndDateLabel(string $dataAceite, int $meses = 3): string {
        $dataAceite = trim($dataAceite);

        if ($dataAceite === '') {
            return '-';
        }

        try {
            $dataBase = new \DateTimeImmutable($dataAceite);
        } catch (\Exception $e) {
            return '-';
        }

        return $dataBase->modify('+' . max(1, $meses) . ' months')->format('d/m/Y');
    }

    private static function buildInvoiceDisplayPeriod(string $vencimento): array {
        $vencimento = trim($vencimento);

        if ($vencimento === '') {
            return [
                'inicio' => '-',
                'fim' => '-',
            ];
        }

        $dataInicio = \DateTimeImmutable::createFromFormat('Y-m-d', $vencimento)
            ?: \DateTimeImmutable::createFromFormat('d/m/Y', $vencimento);

        if (!$dataInicio) {
            return [
                'inicio' => '-',
                'fim' => '-',
            ];
        }

        $dataFim = $dataInicio->modify('+1 month')->modify('-1 day');

        return [
            'inicio' => $dataInicio->format('d/m/Y'),
            'fim' => $dataFim->format('d/m/Y'),
        ];
    }

    private static function getFavoritosPageData(int $idCliente): array {
        global $tables;

        $qFavoritos = [];

        return [
            'qFavoritos' => $qFavoritos,
        ];
    }

    private static function getAlertasPageData(int $idCliente): array {
        global $tables;

        $qAlertas = [];

        if ($idCliente > 0) {
            $qAlertas = BaseModel::find($tables['USUARIOS_PORTAL_ALERTAS'] . ' AS ca')
                ->select('
                    ca.id, 
                    ca.nome_alerta, 
                    ca.estado, 
                    ca.cidade, 
                    ca.bairro, 
                    ca.rua, 
                    ca.preco_min, 
                    ca.preco_max, 
                    ca.quartos_min, 
                    ca.banheiros_min, 
                    ca.garagens_min, 
                    ca.caracteristicas, 
                    ca.ativo, 
                    ca.criado
                ')
                ->where('ca.id_usuario', $idCliente)
                ->orderBy('ca.criado', 'desc')
                ->get() ?: [];
        }

        return [
            'qAlertas' => $qAlertas,
        ];
    }

    private static function getAnunciosContatadosPageData(int $idCliente): array {
        global $tables;

        $qAnunciosContatados = [];

        if ($idCliente > 0) {
            $qAnunciosContatados = BaseModel::find($tables['USUARIOS_PORTAL_CONTATADOS'] . ' AS cc')
                ->select('
                    cc.id, 
                    cc.id_imovel, 
                    cc.origem, 
                    cc.respondido, 
                    cc.criado AS contato_em, 
                    i.titulo, 
                    i.permalink, 
                    i.preco, 
                    i.id_empreendimento, 
                    e.titulo AS empreendimento, 
                    e.cidade, 
                    e.estado
                ')
                ->join(Imovel::getTable() . ' AS i', 'i.id = cc.id_imovel', 'INNER')
                ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
                ->where('cc.id_usuario', $idCliente)
                ->where('i.status', 1)
                ->orderBy('cc.criado', 'desc')
                ->get() ?: [];
        }

        return [
            'qAnunciosContatados' => $qAnunciosContatados,
        ];
    }

    private static function getVisitadosPageData(int $idCliente): array {
        $qVisitados = [];

        if ($idCliente > 0) {
            $qVisitados = ImovelVisitado::getRecentByUser($idCliente, 30) ?: [];
        }

        return [
            'qVisitados' => $qVisitados,
        ];
    }

    private static function getLeadsPageData(int $idUsuario): array {
        global $db, $tables;

        $idConstrutora = 0;
        $qConstrutora = null;
        $qLeads = [];
        $leadFilters = [
            'referencia' => '',
            'finalidade' => '',
            'data_de' => '',
            'data_ate' => '',
        ];

        $referenciaFiltro = mb_substr(trim(strip_tags((string) ($_GET['referencia'] ?? ''))), 0, 80);
        $finalidadeFiltro = trim((string) ($_GET['finalidade'] ?? ''));
        $dataDeFiltro = self::parseLeadFilterDate($_GET['data_de'] ?? '');
        $dataAteFiltro = self::parseLeadFilterDate($_GET['data_ate'] ?? '');
        $leadFinalidadeOptions = self::getLeadFinalidadeOptions();
        $finalidadesPermitidas = array_keys($leadFinalidadeOptions);

        if (!in_array($finalidadeFiltro, $finalidadesPermitidas, true)) {
            $finalidadeFiltro = '';
        }

        if ($dataDeFiltro instanceof \DateTimeImmutable && $dataAteFiltro instanceof \DateTimeImmutable && $dataDeFiltro > $dataAteFiltro) {
            [$dataDeFiltro, $dataAteFiltro] = [$dataAteFiltro, $dataDeFiltro];
        }

        if ($referenciaFiltro !== '') {
            $leadFilters['referencia'] = $referenciaFiltro;
        }

        if ($finalidadeFiltro !== '') {
            $leadFilters['finalidade'] = $finalidadeFiltro;
        }

        if ($dataDeFiltro instanceof \DateTimeImmutable) {
            $leadFilters['data_de'] = $dataDeFiltro->format('d/m/Y');
        }

        if ($dataAteFiltro instanceof \DateTimeImmutable) {
            $leadFilters['data_ate'] = $dataAteFiltro->format('d/m/Y');
        }

        $leadFiltersQuery = [
            'referencia' => $referenciaFiltro,
            'finalidade' => $finalidadeFiltro,
            'data_de' => $dataDeFiltro instanceof \DateTimeImmutable ? $dataDeFiltro->format('Y-m-d') : '',
            'data_ate' => $dataAteFiltro instanceof \DateTimeImmutable ? $dataAteFiltro->format('Y-m-d') : '',
        ];

        $anuncianteContext = new \AnuncianteContext((int) $idUsuario);
        $contaCorretor = $anuncianteContext->getContaCorretor();

        if ($idUsuario > 0) {
            $idConstrutora = (int) $db->get_var("SELECT id_construtora FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_usuario = '{$idUsuario}' AND id_construtora IS NOT NULL LIMIT 1");
        }

        if ($contaCorretor) {
            $nomeFantasia = trim((string) ($contaCorretor->nome_fantasia ?? ''));
            $qConstrutora = (object) [
                'id' => (int) $contaCorretor->id,
                'nome_fantasia' => $nomeFantasia !== '' ? $nomeFantasia : 'Conta Corretor',
                'razao_social' => (string) (($contaCorretor->razao_social ?? '') ?: 'Conta Corretor'),
            ];
            $qLeads = ConstrutoraLead::getByConta((int) $contaCorretor->id, 150, $leadFiltersQuery);
        } elseif ($idConstrutora > 0) {
            $qConstrutora = $db->get_row("SELECT id, nome_fantasia, razao_social FROM {$tables['CONSTRUTORAS']} WHERE id = '{$idConstrutora}' LIMIT 1");
            $qLeads = ConstrutoraLead::getByConstrutora($idConstrutora, 150, $leadFiltersQuery);
        }

        $agora = new \DateTimeImmutable('now');
        $limiteRecentes = $agora->modify('-7 days');
        $leadsUltimos7 = 0;
        $leadsComMensagem = 0;

        foreach ($qLeads as $lead) {
            if (trim((string) ($lead->mensagem ?? '')) !== '') {
                $leadsComMensagem++;
            }

            $criado = trim((string) ($lead->criado ?? ''));
            if ($criado !== '') {
                try {
                    $criadoEm = new \DateTimeImmutable($criado);
                    if ($criadoEm >= $limiteRecentes) {
                        $leadsUltimos7++;
                    }
                } catch (\Exception $exception) {
                    // Datas inválidas não entram no resumo.
                }
            }
        }

        return [
            'idConstrutora' => $idConstrutora,
            'qConstrutora' => $qConstrutora,
            'qLeads' => $qLeads,
            'leadFinalidadeOptions' => $leadFinalidadeOptions,
            'leadFilters' => $leadFilters,
            'leadFiltersActive' => in_array(true, array_map(static function ($value) {
                return trim((string) $value) !== '';
            }, $leadFilters), true),
            'totalLeads' => count($qLeads ?? []),
            'leadsUltimos7' => $leadsUltimos7,
            'leadsComMensagem' => $leadsComMensagem,
        ];
    }

    private static function getFinanceiroPageData(int $idUsuario): array {
        global $db, $tables;

        $idConstrutora = 0;
        $qConstrutora = null;
        $qPlano = null;
        $qConfigPrecos = null;
        $qContrato = null;
        $qFaturas = [];
        $temDadosCobrancaPorFatura = false;
        $qFaturasFinanceiro = [];
        $valorMensalDetalhe = '';

        $anuncianteContext = new \AnuncianteContext((int) $idUsuario);
        $contaCorretor = $anuncianteContext->getContaCorretor();

        if ($contaCorretor) {
            $idContaCorretor = (int) ($contaCorretor->id ?? 0);
            $nomeFantasia = trim((string) ($contaCorretor->nome_fantasia ?? ''));
            $nomeConta = $nomeFantasia;
            $qConstrutora = (object) [
                    'id' => $idContaCorretor,
                    'nome_fantasia' => $nomeConta,
                    'razao_social' => (string) ($contaCorretor->razao_social ?? $contaCorretor->nome ?? ''),
                    'dia_vencimento' => (int) ($contaCorretor->dia_vencimento ?? 0),
                    'id_plano' => (int) ($contaCorretor->id_plano ?? 0),
                    'qtd_anuncios_destaques' => (int) ($contaCorretor->qtd_destaques_total ?? 0),
                    'qtd_anuncios_destaques_bonus' => (int) ($contaCorretor->gratuito ?? 0) === 1
                        ? (int) ($contaCorretor->qtd_destaques_total ?? 0)
                        : 0,
                    'qtd_empreendimentos_adicionais' => 0,
                ];

            $qPlano = $db->get_row("SELECT id, titulo, valor, valor_promocional, qtd_empreendimentos_total AS qtd_empreendimentos, qtd_destaques_total AS qtd_anuncios_destaques, permitir_destaques, gratuito, periodo_gratuito FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '" . (int) ($contaCorretor->id_plano ?? 0) . "' LIMIT 1");
            $qConfigPrecos = $db->get_row("SELECT valor_destaque_anuncio, valor_empreendimento_adicional FROM {$tables['CONFIG']} WHERE id = 1 LIMIT 1");

            $qContrato = $db->get_row("SELECT cc.*, ac.nome_fantasia AS conta_nome, ac.dia_vencimento AS conta_dia_vencimento FROM {$tables['CONSTRUTORAS_CONTRATOS']} AS cc LEFT JOIN {$tables['ANUNCIANTE_CONTAS']} AS ac ON ac.id = cc.id_conta WHERE cc.id_conta = '{$idContaCorretor}' AND cc.tipo_contratante = 'corretor' ORDER BY cc.criado DESC, cc.id DESC LIMIT 1");

            $temIdContaFatura = (int) $db->get_var("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$tables['CONSTRUTORAS_FATURAS']}' AND COLUMN_NAME = 'id_conta'") > 0;
            $temDadosCobrancaPorFatura = (int) $db->get_var("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$tables['CONSTRUTORAS_FATURAS']}' AND COLUMN_NAME = 'dados_cobranca'") > 0;
            if ($temIdContaFatura) {
                $selectFaturas = 'id, valor, vencimento, status_pagamento, pago_em, link_pagamento';
                if ($temDadosCobrancaPorFatura) {
                    $selectFaturas .= ', dados_cobranca';
                }
                $qFaturas = $db->get_results("SELECT {$selectFaturas} FROM {$tables['CONSTRUTORAS_FATURAS']} WHERE id_conta = '{$idContaCorretor}' ORDER BY ano DESC, mes DESC, id DESC") ?: [];
            }

            $qtdDestaques = max(0, (int) ($qConstrutora->qtd_anuncios_destaques ?? 0));
            $qtdDestaquesBonus = max(0, (int) ($qConstrutora->qtd_anuncios_destaques_bonus ?? 0));
            $qtdDestaquesCobrados = max($qtdDestaques - $qtdDestaquesBonus, 0);
            $qtdEmpreendimentosAdicionais = 0;
            $valorDestaqueUnitario = (float) ($qConfigPrecos->valor_destaque_anuncio ?? 0);
            $valorEmpreendimentoAdicionalUnitario = (float) ($qConfigPrecos->valor_empreendimento_adicional ?? 0);
            $planoCorretorGratuito = (int) ($qPlano->gratuito ?? $contaCorretor->gratuito ?? 0) === 1;
            $valorPlanoBase = $planoCorretorGratuito
                ? 0.0
                : (float) (($qPlano->valor_promocional ?? 0) > 0 ? $qPlano->valor_promocional : ($qPlano->valor ?? 0));
            $valorTotalDestaques = $qtdDestaquesCobrados * $valorDestaqueUnitario;
            $valorTotalEmpreendimentosAdicionais = 0.0;
            $valorMensalTotalCalculado = $valorPlanoBase + $valorTotalDestaques;
        }

        if ($idUsuario > 0) {
            $idConstrutora = (int) $db->get_var("SELECT id_construtora FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_usuario = '{$idUsuario}' AND id_construtora IS NOT NULL LIMIT 1");
        }

        if ($idConstrutora > 0) {
            $qConstrutora = $db->get_row("SELECT c.*, ci.nome AS cidade_nome FROM {$tables['CONSTRUTORAS']} AS c LEFT JOIN {$tables['CIDADES']} AS ci ON ci.id = c.cidade WHERE c.id = '{$idConstrutora}' LIMIT 1");

            if ($qConstrutora && !empty($qConstrutora->id_plano)) {
                $qPlano = $db->get_row("SELECT id, titulo, valor, valor_promocional, qtd_empreendimentos, permitir_destaques, gratuito, periodo_gratuito FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '" . (int) $qConstrutora->id_plano . "' LIMIT 1");
            }

            $qConfigPrecos = $db->get_row("SELECT valor_destaque_anuncio, valor_empreendimento_adicional FROM {$tables['CONFIG']} WHERE id = 1 LIMIT 1");

            $qContrato = $db->get_row("SELECT cc.*, cn.razao_social AS construtora_razao_social, cn.nome_fantasia AS construtora_nome_fantasia, ci.nome AS cidade_nome FROM {$tables['CONSTRUTORAS_CONTRATOS']} AS cc LEFT JOIN {$tables['CONSTRUTORAS']} AS cn ON cn.id = cc.id_construtora LEFT JOIN {$tables['CIDADES']} AS ci ON ci.id = cn.cidade WHERE cc.id_construtora = '{$idConstrutora}' AND (cc.tipo_contratante = 'construtora' OR cc.tipo_contratante IS NULL OR cc.tipo_contratante = '') ORDER BY cc.criado DESC, cc.id DESC LIMIT 1");

            $temDadosCobrancaPorFatura = (int) $db->get_var("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$tables['CONSTRUTORAS_FATURAS']}' AND COLUMN_NAME = 'dados_cobranca'") > 0;
            $selectFaturas = 'id, valor, vencimento, status_pagamento, pago_em, link_pagamento';
            if ($temDadosCobrancaPorFatura) {
                $selectFaturas .= ', dados_cobranca';
            }
            $qFaturas = $db->get_results("SELECT {$selectFaturas} FROM {$tables['CONSTRUTORAS_FATURAS']} WHERE id_construtora = '{$idConstrutora}' ORDER BY ano DESC, mes DESC, id DESC") ?: [];

            $qtdDestaques = max(0, (int) ($qConstrutora->qtd_anuncios_destaques ?? 0));
            $qtdDestaquesBonus = max(0, (int) ($qConstrutora->qtd_anuncios_destaques_bonus ?? 0));
            $qtdDestaquesCobrados = max($qtdDestaques - $qtdDestaquesBonus, 0);
            $qtdEmpreendimentosAdicionais = max(0, (int) ($qConstrutora->qtd_empreendimentos_adicionais ?? 0));
            $valorDestaqueUnitario = (float) ($qConfigPrecos->valor_destaque_anuncio ?? 0);
            $valorEmpreendimentoAdicionalUnitario = (float) ($qConfigPrecos->valor_empreendimento_adicional ?? 0);

            $valorPlanoBase = 0.0;
            if ($qPlano) {
                $valorPromocionalPlano = (float) ($qPlano->valor_promocional ?? 0);
                $valorPlanoBase = $valorPromocionalPlano > 0 ? $valorPromocionalPlano : (float) ($qPlano->valor ?? 0);
            }

            $valorTotalDestaques = $qtdDestaquesCobrados * $valorDestaqueUnitario;
            $valorTotalEmpreendimentosAdicionais = $qtdEmpreendimentosAdicionais * $valorEmpreendimentoAdicionalUnitario;
            $valorMensalTotalCalculado = $valorPlanoBase + $valorTotalDestaques + $valorTotalEmpreendimentosAdicionais;

        }

        foreach ($qFaturas as $fatura) {
            $vencimentoBruto = trim((string) ($fatura->vencimento ?? ''));
            $vencimentoLabelFatura = '-';

            if ($vencimentoBruto !== '') {
                $vencimentoObj = \DateTimeImmutable::createFromFormat('Y-m-d', $vencimentoBruto)
                    ?: \DateTimeImmutable::createFromFormat('d/m/Y', $vencimentoBruto);

                if ($vencimentoObj instanceof \DateTimeImmutable) {
                    $vencimentoLabelFatura = $vencimentoObj->format('d/m/Y');
                }
            }

            $statusPago = ((int) ($fatura->status_pagamento ?? 1) === 2) || !empty($fatura->pago_em);
            $statusLabel = $statusPago ? 'Pago' : 'Em aberto';
            $statusClass = $statusPago ? 'is-success' : 'is-warning';

            $periodo = self::buildInvoiceDisplayPeriod($vencimentoBruto);
            $descricao = 'Veiculação de anúncios no portal.<br>Período de exibição: ' . $periodo['inicio'] . ' até ' . $periodo['fim'];

            $dadosCobrancaFatura = [];
            if ($temDadosCobrancaPorFatura) {
                $dadosCobrancaFatura = json_decode((string) ($fatura->dados_cobranca ?? ''), true);
                if (!is_array($dadosCobrancaFatura)) {
                    $dadosCobrancaFatura = [];
                }
            }

            $valorPlanoBaseFatura = (float) ($dadosCobrancaFatura['valor_plano_base'] ?? 0);
            $qtdDestaquesCobradosFatura = max(0, (int) ($dadosCobrancaFatura['qtd_destaques_cobrados'] ?? 0));
            $valorTotalDestaquesFatura = (float) ($dadosCobrancaFatura['valor_total_destaques'] ?? 0);
            $qtdEmpreendimentosAdicionaisFatura = max(0, (int) ($dadosCobrancaFatura['qtd_empreendimentos_adicionais'] ?? 0));
            $valorTotalEmpreendimentosAdicionaisFatura = (float) ($dadosCobrancaFatura['valor_total_empreendimentos_adicionais'] ?? 0);

            if ($valorPlanoBaseFatura > 0) {
                $descricao .= '<br>Valor do plano: R$ ' . moeda($valorPlanoBaseFatura, 2);
            }

            if ($qtdDestaquesCobradosFatura > 0) {
                $descricao .= '<br>' . str_pad((string) $qtdDestaquesCobradosFatura, 2, '0', STR_PAD_LEFT) . ' Destaques cobrados: R$ ' . moeda($valorTotalDestaquesFatura, 2);
            }

            if ($qtdEmpreendimentosAdicionaisFatura > 0) {
                $descricao .= '<br>' . str_pad((string) $qtdEmpreendimentosAdicionaisFatura, 2, '0', STR_PAD_LEFT) . ' Empreendimentos adicionais: R$ ' . moeda($valorTotalEmpreendimentosAdicionaisFatura, 2);
            }

            $qFaturasFinanceiro[] = [
                'id'             => (int) ($fatura->id ?? 0),
                'vencimento'     => $vencimentoLabelFatura,
                'valor'          => 'R$ ' . moeda((float) ($fatura->valor ?? 0), 2),
                'status'         => $statusLabel,
                'statusClass'    => $statusClass,
                'descricao'      => $descricao,
                'link_pagamento' => trim((string) ($fatura->link_pagamento ?? '')),
                'acao_label'     => $statusPago ? 'Ver Nota Fiscal' : 'Pagar',
            ];
        }

        $planoNome = trim((string) ($qContrato->plano_contratado ?? ''));
        if ($planoNome === '' && !empty($qPlano->titulo)) {
            $planoNome = (string) $qPlano->titulo;
        }

        $condicaoComercial = '';
        $planoPromocional = $qPlano && (
            (int) ($qPlano->gratuito ?? 0) === 1
            || (int) ($qPlano->id ?? 0) === 1
        );
        $periodoPromocional = $qPlano ? (int) ($qPlano->periodo_gratuito ?? 0) : 0;

        if ($planoPromocional) {
			$condicaoComercial = 'Condição Comercial: Promocional';
			if ($periodoPromocional > 0) {
				$condicaoComercial .= ' - ' . $periodoPromocional . ' Meses';
			}
        }

        $valorMensal = trim((string) ($qContrato->valor_mensal ?? ''));
        $valorMensalContrato = 0.0;
        if ($valorMensal !== '') {
            $valorMensalLimpo = preg_replace('/\s+/', '', $valorMensal);
            if (strpos((string) $valorMensalLimpo, ',') !== false) {
                $valorMensalContrato = (float) str_replace(',', '.', str_replace('.', '', (string) $valorMensalLimpo));
            } else {
                $valorMensalContrato = (float) $valorMensalLimpo;
            }
        }

        if (!isset($valorMensalTotalCalculado)) {
            $valorMensalTotalCalculado = $valorMensalContrato;
            $valorPlanoBase = $valorMensalContrato;
            $valorDestaqueUnitario = 0.0;
            $valorEmpreendimentoAdicionalUnitario = 0.0;
            $qtdDestaques = 0;
            $qtdDestaquesBonus = 0;
            $qtdDestaquesCobrados = 0;
            $qtdEmpreendimentosAdicionais = 0;
            $valorTotalDestaques = 0.0;
            $valorTotalEmpreendimentosAdicionais = 0.0;
        }

        $valorMensalTexto = $valorMensalTotalCalculado > 0 ? 'R$ ' . moeda($valorMensalTotalCalculado, 2) : '-';
        if ($planoPromocional && $valorMensalTotalCalculado <= 0) {
            $valorMensalTexto = 'Gratuito';
        }

       
        if ($planoPromocional && $valorMensalTotalCalculado <= 0) {
            $valorMensalDetalhe = 'Bonificado durante o período promocional';
        }

        $diaVencimento = (int) ($qConstrutora->dia_vencimento ?? ($qContrato->conta_dia_vencimento ?? 0));
        $dataVencimento = trim((string) ($qContrato->data_vencimento ?? ''));
        $dataAceiteContrato = trim((string) ($qContrato->assinado_em ?? $qContrato->criado ?? ''));
        $vencimentoLabel = 'Próximo vencimento';

        if ($planoPromocional && $periodoPromocional > 0) {
            $vencimentoLabel = 'Término do período promocional';
            $dataVencimento = self::buildPromotionalEndDateLabel($dataAceiteContrato, $periodoPromocional);
        } elseif ($planoPromocional) {
            $vencimentoLabel = 'Sem vencimento';
            $dataVencimento = '-';
        } elseif ($dataVencimento === '' && $diaVencimento > 0) {
            $dataVencimento = self::buildContractDueDateLabel($diaVencimento);
        } elseif ($dataVencimento !== '') {
            $dataVencimentoObj = \DateTimeImmutable::createFromFormat('d/m/Y', $dataVencimento) ?: \DateTimeImmutable::createFromFormat('Y-m-d', $dataVencimento);

            if ($dataVencimentoObj instanceof \DateTimeImmutable) {
                $dataVencimento = $dataVencimentoObj->format('d/m/Y');
                if ($diaVencimento <= 0) {
                    $diaVencimento = (int) $dataVencimentoObj->format('j');
                }
            }
        }

        $arquivoPdf = trim((string) ($qContrato->arquivo_pdf ?? ''));
        $contratoDownloadUrl = '';
        $contratoDownloadId = '';
        $contratoDownloadToken = '';
        $contratoPdfExiste = false;

        if ($arquivoPdf !== '') {
            $arquivoPdfRelativo = ltrim($arquivoPdf, '/\\');
            $contratoPdfExiste = resolveContractPdfPhysicalPath($arquivoPdf) !== '';
            $contratoDownloadUrl = buildConstrutoraContractDownloadUrl((int) ($qContrato->id ?? 0), (string) ($qContrato->criado ?? ''));

            if ($contratoPdfExiste && (int) ($qContrato->id ?? 0) > 0) {
                $contratoDownloadId = rtrim(strtr(base64_encode((string) ((int) $qContrato->id)), '+/', '-_'), '=');
                $contratoDownloadToken = buildContractAccessToken((int) ($qContrato->id ?? 0), (string) ($qContrato->criado ?? ''));
            }
        }

        return [
            'idConstrutora' => $idConstrutora,
            'qConstrutora' => $qConstrutora,
            'qPlano' => $qPlano,
            'qContrato' => $qContrato,
            'planoNome' => $planoNome,
            'condicaoComercial' => $condicaoComercial,
            'valorMensalResumo' => $valorMensalTexto,
            'valorMensalDetalhe' => $valorMensalDetalhe,
            'valorPlanoBaseResumo' => 'R$ ' . moeda((float) $valorPlanoBase, 2),
            'qtdDestaquesResumo' => (int) $qtdDestaques,
            'qtdDestaquesBonificadosResumo' => (int) $qtdDestaquesBonus,
            'qtdDestaquesCobradosResumo' => (int) $qtdDestaquesCobrados,
            'valorDestaquesResumo' => 'R$ ' . moeda((float) $valorTotalDestaques, 2),
            'qtdEmpreendimentosAdicionaisResumo' => (int) $qtdEmpreendimentosAdicionais,
            'valorEmpreendimentosAdicionaisResumo' => 'R$ ' . moeda((float) $valorTotalEmpreendimentosAdicionais, 2),
            'diaVencimento' => $diaVencimento > 0 ? (string) $diaVencimento : '-',
            'vencimentoLabel' => $vencimentoLabel,
            'dataVencimento' => $dataVencimento !== '' ? $dataVencimento : '-',
            'contratoDownloadUrl' => $contratoDownloadUrl,
            'contratoPdfUrl' => $contratoDownloadUrl,
            'contratoDownloadId' => $contratoDownloadId,
            'contratoDownloadToken' => $contratoDownloadToken,
            'contratoPdfExiste' => $contratoPdfExiste,
            'qFaturasFinanceiro' => $qFaturasFinanceiro,
        ];
    }

    private static function getAnuncianteEmpreendimentosPageData(int $idUsuario): array {
        global $db, $tables;

        $qEmpreendimentos = [];
        $idUsuario = (int) $idUsuario;
        $anuncianteContext = new \AnuncianteContext($idUsuario);
        $contaCorretor = $anuncianteContext->getContaCorretor();
        $idConstrutora = $anuncianteContext->getConstrutoraAtivaId((int) ($_GET['id_construtora'] ?? 0));
        $qConstrutorasConta = $contaCorretor
            ? \App\Models\AnuncianteConta::getConstrutoras((int) $contaCorretor->id)
            : [];

        if ($contaCorretor) {
            $qEmpreendimentos = BaseModel::find(Empreendimento::getTable() . ' AS e')
                ->select(" 
                    e.id,
                    e.titulo,
                    e.permalink,
                    e.categoria,
                    e.estagio_obra,
                    e.bairro,
                    e.cidade,
                    e.estado,
                    e.id_construtora,
                    e.id_construtora_corretor,
                    e.status,
                    e.atualizado,
                    c.permalink AS construtora_permalink,
                    c.nome_fantasia AS construtora_nome,
                    cco.nome AS construtora_corretor_nome,
                    (SELECT COUNT(*) FROM {$tables['IMOVEIS']} i WHERE i.id_empreendimento = e.id AND i.status = 1) AS total_imoveis
                ")
                ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
                ->join($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco', 'cco.id = e.id_construtora_corretor', 'LEFT')
                ->whereRaw("(
                    EXISTS (
                        SELECT 1
                        FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                        WHERE acc.id_conta = " . (int) $contaCorretor->id . "
                          AND acc.id_construtora = e.id_construtora
                          AND acc.status = 1
                    )
                    OR EXISTS (
                        SELECT 1
                        FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco_auth
                        WHERE cco_auth.id = e.id_construtora_corretor
                          AND cco_auth.id_conta = " . (int) $contaCorretor->id . "
                          AND cco_auth.status = 1
                    )
                )")
                ->orderBy('e.id', 'desc')
                ->get() ?: [];
        } elseif ($idConstrutora > 0) {
            $qEmpreendimentos = BaseModel::find(Empreendimento::getTable() . ' AS e')
                ->select(" 
                    e.id,
                    e.titulo,
                    e.permalink,
                    e.categoria,
                    e.estagio_obra,
                    e.bairro,
                    e.cidade,
                    e.estado,
                    e.id_construtora,
                    e.status,
                    e.atualizado,
                    c.permalink AS construtora_permalink,
                    (SELECT COUNT(*) FROM {$tables['IMOVEIS']} i WHERE i.id_empreendimento = e.id AND i.status = 1) AS total_imoveis
                ")
                ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
                ->where('e.id_construtora', $idConstrutora)
                ->orderBy('e.id', 'desc')
                ->get() ?: [];
        }

        $qtdEmpreendimentosPlano = 0;
        if ($contaCorretor) {
            $cotasCorretor = $anuncianteContext->getCotas();
            $qtdEmpreendimentosPlano = (int) ($cotasCorretor['limites']['empreendimentos'] ?? 0);
            $totalEmpreendimentos = (int) ($cotasCorretor['uso']['empreendimentos'] ?? 0);
        } elseif ($idConstrutora > 0) {
            $limitesEmpreendimentos = $db->get_row("
                SELECT
                    IFNULL(p.qtd_empreendimentos, 0) AS qtd_empreendimentos_plano,
                    IFNULL(c.qtd_empreendimentos_adicionais, 0) AS qtd_empreendimentos_adicionais
                FROM {$tables['CONSTRUTORAS']} AS c
                LEFT JOIN {$tables['PLANOS_ANUNCIOS']} AS p ON p.id = c.id_plano
                WHERE c.id = '{$idConstrutora}'
                LIMIT 1
            ");

            $qtdEmpreendimentosPlano = max(0, (int) ($limitesEmpreendimentos->qtd_empreendimentos_plano ?? 0))
                + max(0, (int) ($limitesEmpreendimentos->qtd_empreendimentos_adicionais ?? 0));
        }

        $totalEmpreendimentos = $contaCorretor
            ? $totalEmpreendimentos
            : count($qEmpreendimentos ?? []);
        $podeAdicionarEmpreendimento = $qtdEmpreendimentosPlano > 0 && $totalEmpreendimentos < $qtdEmpreendimentosPlano;

        return [
            'qEmpreendimentos' => $qEmpreendimentos,
            'qtdEmpreendimentosPlano' => $qtdEmpreendimentosPlano,
            'totalEmpreendimentos' => $totalEmpreendimentos,
            'podeAdicionarEmpreendimento' => $podeAdicionarEmpreendimento,
            'qConstrutorasConta' => $qConstrutorasConta,
            'qtdConstrutorasPlano' => $contaCorretor
                ? (int) ($cotasCorretor['limites']['construtoras'] ?? 0)
                : 0,
            'isCorretor' => (bool) $contaCorretor,
        ];
    }

    private static function getCorretorConstrutoraCadastroPageData(int $idUsuario, string $action): array {
        $anuncianteContext = new \AnuncianteContext((int) $idUsuario);
        $contaCorretor = $anuncianteContext->getContaCorretor();

        if (!$contaCorretor) {
            header('Location: ' . route('dashboard-meus-empreendimentos'));
            exit;
        }

        $cotasCorretor = $anuncianteContext->getCotas() ?: [];
        $limiteConstrutoras = (int) ($cotasCorretor['limites']['construtoras'] ?? 0);
        $totalConstrutoras = (int) ($cotasCorretor['uso']['construtoras'] ?? 0);

        if ($action === 'adicionar' && $limiteConstrutoras <= $totalConstrutoras) {
            header('Location: ' . route('dashboard-meus-empreendimentos') . '?bloqueio=limite_construtoras');
            exit;
        }

        $qConstrutora = null;
        if ($action === 'editar') {
            $idConstrutora = (int) ($_GET['id'] ?? 0);
            $qConstrutora = BaseModel::find(CorretorConstrutora::getTable())
                ->select('id, id_conta, nome, permalink, logotipo, descricao, status')
                ->where('id', $idConstrutora)
                ->where('id_conta', (int) $contaCorretor->id)
                ->where('status', 1)
                ->first();

            if (!$qConstrutora) {
                header('Location: ' . route('dashboard-minhas-construtoras'));
                exit;
            }
        }

        return [
            'isCorretor' => true,
            'qtdConstrutorasPlano' => $limiteConstrutoras,
            'totalConstrutoras' => $totalConstrutoras,
            'action' => $action,
            'qCorretorConstrutora' => $qConstrutora,
        ];
    }

    private static function getCorretorConstrutorasPageData(int $idUsuario): array {
        $anuncianteContext = new \AnuncianteContext((int) $idUsuario);
        $contaCorretor = $anuncianteContext->getContaCorretor();

        if (!$contaCorretor) {
            header('Location: ' . route('dashboard-meus-empreendimentos'));
            exit;
        }

        $cotasCorretor = $anuncianteContext->getCotas() ?: [];

        return [
            'isCorretor' => true,
            'qCorretorConstrutoras' => CorretorConstrutora::getByConta((int) $contaCorretor->id),
            'qtdConstrutorasPlano' => (int) ($cotasCorretor['limites']['construtoras'] ?? 0),
            'totalConstrutoras' => (int) ($cotasCorretor['uso']['construtoras'] ?? 0),
        ];
    }

    private static function getAnuncianteMeusAnunciosPageData(int $idUsuario): array {
        global $db, $tables;

        $qAnuncios = Imovel::getAnuncianteDashboardLista($idUsuario);
        $anunciosSummary = Imovel::getAnuncianteDashboardResumo($idUsuario);
        $anuncianteContext = new \AnuncianteContext((int) $idUsuario);
        $contaCorretor = $anuncianteContext->getContaCorretor();

        $idConstrutora = 0;
        if ($idUsuario > 0) {
            $idConstrutora = (int) $db->get_var(" 
                SELECT id_construtora
                FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']}
                WHERE id_usuario = '{$idUsuario}'
                  AND id_construtora IS NOT NULL
                LIMIT 1
            ");
        }

        $temEmpreendimentos = false;
        if ($contaCorretor) {
            $temEmpreendimentos = (int) $db->get_var("SELECT COUNT(*)
                FROM {$tables['EMPREENDIMENTOS']} AS e
                                WHERE e.status = 1
                                    AND (
                                        EXISTS (
                                                SELECT 1
                                                FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                                                WHERE acc.id_conta = " . (int) $contaCorretor->id . "
                                                    AND acc.id_construtora = e.id_construtora
                                                    AND acc.status = 1
                                        )
                                        OR EXISTS (
                                                SELECT 1
                                                FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                                                WHERE cco.id = e.id_construtora_corretor
                                                    AND cco.id_conta = " . (int) $contaCorretor->id . "
                                                    AND cco.status = 1
                                        )
                                    )") > 0;
        } elseif ($idConstrutora > 0) {
            $temEmpreendimentos = (int) $db->get_var(" 
                SELECT COUNT(*)
                FROM {$tables['EMPREENDIMENTOS']}
                WHERE id_construtora = '{$idConstrutora}'
                  AND status = 1
            ") > 0;
        }

        return [
            'qAnuncios'         => $qAnuncios,
            'anunciosSummary' => $anunciosSummary,
            'temEmpreendimentos' => $temEmpreendimentos,
        ];
    }

    private static function getAnuncianteHomePageData(int $idUsuario): array {
        global $db, $tables;

        $idConstrutora = 0;
        $qEmpreendimentosRecentes = [];
        $qAnunciosRecentes = [];
        $dashboardConstrutoraStats = [
            'enabled' => false,
            'plants_total' => 0,
            'leads_total' => 0,
            'plan_name' => 'Plano não informado',
            'plan_due_text' => 'Vencimento não definido',
        ];

        $anuncianteContext = new \AnuncianteContext((int) $idUsuario);
        $contaCorretor = $anuncianteContext->getContaCorretor();

        if ($idUsuario > 0) {
            $idConstrutora = (int) $db->get_var(" 
                SELECT id_construtora
                FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']}
                WHERE id_usuario = '{$idUsuario}'
                  AND id_construtora IS NOT NULL
                LIMIT 1
            ");
        }

        if ($contaCorretor) {
            $idConta = (int) $contaCorretor->id;
            $anunciosSummary = Imovel::getAnuncianteDashboardResumo($idUsuario);
            $totalLeadsRecebidos = (int) $db->get_var("SELECT COUNT(*)
                FROM {$tables['CONSTRUTORAS_LEADS']} AS cl
                                WHERE cl.id_conta = {$idConta}
                                     OR EXISTS (
                                             SELECT 1
                                             FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                                             WHERE acc.id_conta = {$idConta}
                                                 AND acc.id_construtora = cl.id_construtora
                                                 AND acc.status = 1
                                     )
                                     OR EXISTS (
                                             SELECT 1
                                             FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                                             WHERE cco.id = cl.id_construtora_corretor
                                                 AND cco.id_conta = {$idConta}
                                     )");

            $dashboardConstrutoraStats = [
                'enabled' => true,
                'plants_total' => (int) ($anunciosSummary['ativos'] ?? 0),
                'leads_total' => $totalLeadsRecebidos,
                'plan_name' => (string) ($contaCorretor->plano_nome ?? 'Plano de Corretor'),
                'plan_due_text' => (int) ($contaCorretor->gratuito ?? 0) === 1 ? 'Gratuito' : 'Cobrança mensal',
            ];

            $cadastroIncompleto = (int) $db->get_var("SELECT COUNT(*)
                FROM {$tables['CONSTRUTORAS']} AS c
                INNER JOIN {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc ON acc.id_construtora = c.id
                WHERE acc.id_conta = {$idConta}
                  AND acc.status = 1
                  AND (TRIM(COALESCE(c.logotipo, '')) = '' OR TRIM(COALESCE(c.descricao, '')) = '' OR TRIM(COALESCE(c.site, '')) = '')") > 0;

            $qEmpreendimentosRecentes = BaseModel::find(Empreendimento::getTable() . ' AS e')
                ->select(" 
                    e.id,
                    e.titulo,
                    e.bairro,
                    e.cidade,
                    e.id_construtora,
                    e.status,
                    c.nome_fantasia AS construtora_nome,
                    (SELECT COUNT(*) FROM {$tables['IMOVEIS']} i WHERE i.id_empreendimento = e.id AND i.status = 1) AS total_imoveis
                ")
                ->join($tables['ANUNCIANTE_CONTAS_CONSTRUTORAS'] . ' AS acc', 'acc.id_construtora = e.id_construtora', 'INNER')
                ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
                ->where('acc.id_conta', $idConta)
                ->where('acc.status', 1)
                ->orderBy('e.criado', 'DESC')
                ->limit(3)
                ->get() ?: [];

            $qAnunciosRecentes = BaseModel::find(Imovel::getTable() . ' AS i')
                ->select(" 
                    i.id,
                    i.titulo,
                    i.preco,
                    i.referencia,
                    i.id_empreendimento,
                    i.imagem_capa,
                    i.status,
                    e.titulo AS empreendimento,
                    c.nome_fantasia AS construtora_nome,
                    COALESCE(ei.arquivo, '') AS imagem_capa_arquivo
                ")
                ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
                ->join($tables['ANUNCIANTE_CONTAS_CONSTRUTORAS'] . ' AS acc', 'acc.id_construtora = e.id_construtora', 'INNER')
                ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
                ->join($tables['EMPREENDIMENTOS_IMG'] . ' AS ei', 'ei.id = i.imagem_capa', 'LEFT')
                ->where('acc.id_conta', $idConta)
                ->where('acc.status', 1)
                ->orderBy('i.criado', 'DESC')
                ->limit(3)
                ->get() ?: [];
        } elseif ($idConstrutora > 0) {
            $anunciosSummary = Imovel::getAnuncianteDashboardResumo($idUsuario);
            $financeiroResumo = self::getFinanceiroPageData($idUsuario);
            $totalLeadsRecebidos = (int) $db->get_var("SELECT COUNT(*) FROM {$tables['CONSTRUTORAS_LEADS']} WHERE id_construtora = '{$idConstrutora}'");
            $planoNome = trim((string) ($financeiroResumo['planoNome'] ?? ''));
            $dataVencimento = trim((string) ($financeiroResumo['dataVencimento'] ?? ''));
            $vencimentoLabel = trim((string) ($financeiroResumo['vencimentoLabel'] ?? ''));
            $vencimentoLabelNormalizado = mb_strtolower($vencimentoLabel, 'UTF-8');
            $textoVencimento = 'Vencimento não definido';

            if ($planoNome === '') {
                $planoNome = 'Plano não informado';
            }

            if ($dataVencimento !== '' && $dataVencimento !== '-') {
                $textoVencimento = $vencimentoLabelNormalizado === 'término do período promocional'
                    ? 'Término em ' . $dataVencimento
                    : 'Vence em ' . $dataVencimento;
            }

            $dashboardConstrutoraStats = [
                'enabled' => true,
                'plants_total' => (int) ($anunciosSummary['ativos'] ?? 0),
                'leads_total' => $totalLeadsRecebidos,
                'plan_name' => $planoNome,
                'plan_due_text' => $textoVencimento,
            ];

            // Verifica se a construtora tem dados de cadastro incompletos (logo, descrição, site)
            $construtoraCadastro = $db->get_row("
                SELECT logotipo, descricao, site
                FROM {$tables['CONSTRUTORAS']}
                WHERE id = '{$idConstrutora}'
                LIMIT 1
            ");

            $cadastroIncompleto = false;
            if ($construtoraCadastro) {
                $logoVazio     = trim((string) ($construtoraCadastro->logotipo ?? '')) === '';
                $descricaoVazia = trim((string) ($construtoraCadastro->descricao ?? '')) === '';
                $siteVazio     = trim((string) ($construtoraCadastro->site ?? '')) === '';
                $cadastroIncompleto = $logoVazio || $descricaoVazia || $siteVazio;
            }

            $qEmpreendimentosRecentes = BaseModel::find(Empreendimento::getTable() . ' AS e')
                ->select(" 
                    e.id,
                    e.titulo,
                    e.bairro,
                    e.cidade,
                    e.id_construtora,
                    e.status,
                    (SELECT COUNT(*) FROM {$tables['IMOVEIS']} i WHERE i.id_empreendimento = e.id AND i.status = 1) AS total_imoveis
                ")
                ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
                ->where('e.id_construtora', $idConstrutora)
                ->orderBy('e.criado', 'DESC')
                ->limit(3)
                ->get() ?: [];

            $qAnunciosRecentes = BaseModel::find(Imovel::getTable() . ' AS i')
                ->select(" 
                    i.id,
                    i.titulo,
                    i.preco,
                    i.referencia,
                    i.id_empreendimento,
                    i.imagem_capa,
                    i.status,
                    e.titulo AS empreendimento,
                    COALESCE(ei.arquivo, '') AS imagem_capa_arquivo
                ")
                ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
                ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
                ->join($tables['EMPREENDIMENTOS_IMG'] . ' AS ei', 'ei.id = i.imagem_capa', 'LEFT')
                ->where('e.id_construtora', $idConstrutora)
                ->orderBy('i.criado', 'DESC')
                ->limit(3)
                ->get() ?: [];
        }

        return [
            'temEmpreendimentos'      => !empty($qEmpreendimentosRecentes),
            'qEmpreendimentosRecentes' => $qEmpreendimentosRecentes,
            'qAnunciosRecentes'       => $qAnunciosRecentes,
            'dashboardConstrutoraStats' => $dashboardConstrutoraStats,
            'cadastroIncompleto'       => $cadastroIncompleto ?? false,
            'isCorretor'         => (bool) $contaCorretor,
            'corretorMasterCotas'      => $contaCorretor ? $anuncianteContext->getCotas() : null,
        ];
    }

    private static function getAnuncioCadastroPageData(int $idUsuario, string $action): array {
        global $db, $tables;

        $idAnuncio = (int) ($_GET['id_anuncio'] ?? 0);
        $anuncianteContext = new \AnuncianteContext((int) $idUsuario);
        $contaCorretor = $anuncianteContext->getContaCorretor();
        $idConstrutora = $anuncianteContext->getConstrutoraAtivaId((int) ($_GET['id_construtora'] ?? 0));
        $qConstrutorasConta = $contaCorretor
            ? \App\Models\AnuncianteConta::getConstrutoras((int) $contaCorretor->id)
            : [];

        if ($action === 'editar' && $contaCorretor && $idAnuncio > 0) {
            $construtoraDoAnuncio = BaseModel::find(Imovel::getTable() . ' AS i')
                ->select('e.id_construtora, e.id_construtora_corretor')
                ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
                ->where('i.id', $idAnuncio)
                ->first();

            $idConstrutoraAnuncio = (int) ($construtoraDoAnuncio->id_construtora ?? 0);
            if ($idConstrutoraAnuncio > 0 && $anuncianteContext->podeAcessarConstrutora($idConstrutoraAnuncio)) {
                $idConstrutora = $idConstrutoraAnuncio;
            }
        }

        $qAnuncio = null;
        $qEmpVinculado = null;

        if ($action === 'adicionar') {
            $idEmpreendimento = (int) ($_GET['id_emp'] ?? 0);

            if ($idEmpreendimento <= 0) {
                header('Location: ' . route('dashboard-meus-empreendimentos'));
                exit;
            }

            if ($contaCorretor) {
                $qEmpVinculado = BaseModel::find(Empreendimento::getTable() . ' AS e')
                    ->select('e.id, e.titulo')
                    ->where('e.id', $idEmpreendimento)
                    ->whereRaw("(
                        EXISTS (
                            SELECT 1
                            FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                            WHERE acc.id_conta = " . (int) $contaCorretor->id . "
                              AND acc.id_construtora = e.id_construtora
                              AND acc.status = 1
                        )
                        OR EXISTS (
                            SELECT 1
                            FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                            WHERE cco.id = e.id_construtora_corretor
                              AND cco.id_conta = " . (int) $contaCorretor->id . "
                              AND cco.status = 1
                        )
                    )")
                    ->first();
            } elseif ($idConstrutora > 0) {
                $qEmpVinculado = BaseModel::find(Empreendimento::getTable())
                    ->select('id, titulo')
                    ->where('id', $idEmpreendimento)
                    ->where('id_construtora', $idConstrutora)
                    ->first();
            }

            if (!$qEmpVinculado) {
                header('Location: ' . route('dashboard-meus-empreendimentos'));
                exit;
            }
        }

        if ($action === 'editar') {
            if ($idAnuncio > 0 && ($idConstrutora > 0 || $contaCorretor)) {
                // Verifica que o an├║ncio pertence a um empreendimento da construtora
                $qAnuncio = BaseModel::find(Imovel::getTable() . ' AS i')
                    ->select('i.*, e.titulo AS empreendimento')
                    ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
                    ->where('i.id', $idAnuncio);

                if ($contaCorretor) {
                    $qAnuncio->whereRaw("(
                        EXISTS (
                            SELECT 1
                            FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                            WHERE acc.id_conta = " . (int) $contaCorretor->id . "
                              AND acc.id_construtora = e.id_construtora
                              AND acc.status = 1
                        )
                        OR EXISTS (
                            SELECT 1
                            FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                            WHERE cco.id = e.id_construtora_corretor
                              AND cco.id_conta = " . (int) $contaCorretor->id . "
                              AND cco.status = 1
                        )
                    )");
                } else {
                    $qAnuncio->where('e.id_construtora', $idConstrutora);
                }

                $qAnuncio = $qAnuncio->first();

                if ($qAnuncio) {
                    $qAnuncioImagens = BaseModel::find($tables['IMOVEIS_PLANTAS'])
                        ->select('id, imagem, titulo')
                        ->where('status', 1)
                        ->where('id_imovel', $idAnuncio)
                        ->orderBy('ordem', 'ASC')
                        ->get() ?: [];

                    $qImagensPendentes = BaseModel::find($tables['IMOVEIS_IMAGENS_PENDENTES'])
                        ->select('id, id_imovel, id_imovel_planta, tipo_imagem, acao, arquivo_atual, arquivo_novo, legenda, dados_extra, criado')
                        ->where('id_imovel', $idAnuncio)
                        ->where('status_aprovacao', 2)
                        ->orderBy('criado', 'DESC')
                        ->get() ?: [];

                    $qImagensPendentesPlantas = [];

                    foreach ($qImagensPendentes as $pendenciaImagem) {
                        $pendenciaImagem->dados_extra_array = [];

                        if (!empty($pendenciaImagem->dados_extra)) {
                            $dadosExtra = json_decode((string) $pendenciaImagem->dados_extra, true);
                            if (is_array($dadosExtra)) {
                                $pendenciaImagem->dados_extra_array = $dadosExtra;
                            }
                        }

                        $pendenciaImagem->legenda = trim((string) ($pendenciaImagem->legenda ?? ''));
                        if ($pendenciaImagem->legenda === '' && !empty($pendenciaImagem->dados_extra_array['titulo_novo'])) {
                            $pendenciaImagem->legenda = trim((string) $pendenciaImagem->dados_extra_array['titulo_novo']);
                        }

                        $arquivoPreview = trim((string) ($pendenciaImagem->arquivo_novo ?? ''));
                        if ($arquivoPreview === '') {
                            $arquivoPreview = trim((string) ($pendenciaImagem->arquivo_atual ?? ''));
                        }

                        $pendenciaImagem->preview_arquivo = $arquivoPreview;
                        $pendenciaImagem->preview_url = $arquivoPreview !== '' ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $arquivoPreview : '';

                        if ((string) ($pendenciaImagem->tipo_imagem ?? '') === 'planta' && (string) ($pendenciaImagem->acao ?? '') !== 'excluir') {
                            $qImagensPendentesPlantas[] = $pendenciaImagem;
                        }
                    }

                    $formatoPlantaAtual = (string) ($qAnuncio->formato_planta ?? '');

                    if ($formatoPlantaAtual === 'simples') {
                        $formatoPlantaAtual = 'planta_tipo';
                    } elseif ($formatoPlantaAtual === 'duplex_triplex') {
                        $formatoPlantaAtual = count($qAnuncioImagens ?? []) <= 2 ? 'duplex' : 'triplex';
                    }

                    if (!in_array($formatoPlantaAtual, ['planta_tipo', 'duplex', 'triplex'], true)) {
                        $quantidadeImagens = count($qAnuncioImagens ?? []);
                        $formatoPlantaAtual = $quantidadeImagens <= 1 ? 'planta_tipo' : ($quantidadeImagens === 2 ? 'duplex' : 'triplex');
                    }

                    $qAnuncio->formato_planta = $formatoPlantaAtual;
                }
            }

            if (!$qAnuncio) {
                header('Location: ' . route('dashboard-meus-anuncios'));
                exit;
            }
        }

        // Carregar imagens da galeria do empreendimento para o seletor de capa
        $idEmpParaGaleria = $qAnuncio ? (int) ($qAnuncio->id_empreendimento ?? 0) : (int) ($qEmpVinculado->id ?? 0);
        $qEmpImagens = [];
        if ($idEmpParaGaleria > 0) {
            $qEmpImagens = BaseModel::find($tables['EMPREENDIMENTOS_IMG'])
                ->select('id, arquivo, legenda')
                ->where('id_galeria', $idEmpParaGaleria)
                ->where('ativo', 1)
                ->orderBy('ordem', 'ASC')
                ->get() ?: [];
        }

        // Histórico de reajustes de preço aplicados neste imóvel
        $reajustesHistorico = [];
        if ($action === 'editar' && $qAnuncio && !empty($qAnuncio->id)) {
            $reajustesHistorico = $db->get_results("
                SELECT id, valor_anterior, valor_reajustado, percentual, indice, criado
                FROM {$tables['REAJUSTES_APLICADOS']}
                WHERE id_imovel = " . (int) $qAnuncio->id . "
                ORDER BY criado DESC
            ") ?: [];
        }

        return [
            'action'                    => $action,
            'qAnuncio'                  => $qAnuncio,
            'qEmpVinculado'             => $qEmpVinculado,
            'qAnuncioImagens'           => $qAnuncioImagens ?? [],
            'qEmpImagens'               => $qEmpImagens,
            'qImagensPendentesPlantas'  => $qImagensPendentesPlantas ?? [],
            'idConstrutora'             => $idConstrutora,
            'qConstrutorasConta'        => $qConstrutorasConta,
            'isCorretor'          => (bool) $contaCorretor,
            'reajustesHistorico'        => $reajustesHistorico,
        ];
    }

    private static function getPerfilPageData(int $idUsuario): array {
        global $db, $tables;

        $idUsuario = (int) $idUsuario;
        $idConstrutora = 0;
        $qConstrutora = null;
        $isCorretor = false;

        $anuncianteContext = new \AnuncianteContext($idUsuario);
        $contaCorretor = $anuncianteContext->getContaCorretor();

        if ($contaCorretor) {
            $isCorretor = true;
            $qConstrutora = (object) [
                'id' => (int) ($contaCorretor->id ?? 0),
                'razao_social' => (string) ($contaCorretor->razao_social ?? $contaCorretor->nome ?? ''),
                'nome_fantasia' => (string) ($contaCorretor->nome_fantasia ?? ''),
                'nome_responsavel' => (string) ($contaCorretor->nome_responsavel ?? $contaCorretor->nome ?? ''),
                'cnpj' => (string) ($contaCorretor->cnpj ?? ''),
                'creci' => (string) ($contaCorretor->creci ?? ''),
                'celular' => (string) ($contaCorretor->celular ?? ''),
                'email_propostas' => '',
                'email_cobranca' => '',
                'endereco' => (string) ($contaCorretor->endereco ?? ''),
                'numero' => (string) ($contaCorretor->numero ?? ''),
                'bairro' => (string) ($contaCorretor->bairro ?? ''),
                'complemento' => (string) ($contaCorretor->complemento ?? ''),
                'cidade' => (int) ($contaCorretor->cidade ?? 0),
                'uf' => (string) ($contaCorretor->uf ?? ''),
                'cep' => (string) ($contaCorretor->cep ?? ''),
                'site' => (string) ($contaCorretor->site ?? ''),
                'descricao' => (string) ($contaCorretor->descricao ?? ''),
                'logotipo' => (string) ($contaCorretor->logotipo ?? ''),
                'status' => (int) ($contaCorretor->status ?? 1),
            ];
        }

        if (!$isCorretor && $idUsuario > 0) {
            $idConstrutora = (int) $db->get_var(
                "SELECT id_construtora
                 FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']}
                 WHERE id_usuario = '{$idUsuario}'
                   AND id_construtora IS NOT NULL
                 LIMIT 1"
            );
        }

        if ($idConstrutora > 0) {
            $qConstrutora = BaseModel::find(Construtora::getTable() . ' AS c')
                ->select('c.id, c.razao_social, c.nome_fantasia, c.nome_responsavel, c.cnpj, c.celular, c.email, c.email_cobranca, c.email_propostas, c.endereco, c.numero, c.bairro, c.complemento, c.cidade, c.uf, c.cep, c.site, c.descricao, c.logotipo, c.status')
                ->where('c.id', $idConstrutora)
                ->first();
        }

        return [
            'idConstrutora' => $idConstrutora,
            'qConstrutora'  => $qConstrutora,
            'isCorretor' => $isCorretor,
        ];
    }

    private static function getEmpreendimentoCadastroPageData(int $idUsuario, string $action): array {
        global $db, $tables;

        $idEmp = (int) ($_GET['id_emp'] ?? 0);
        $anuncianteContext = new \AnuncianteContext((int) $idUsuario);
        $contaCorretor = $anuncianteContext->getContaCorretor();
        $idConstrutoraSolicitada = (int) ($_GET['id_construtora'] ?? 0);
        $idConstrutora = $anuncianteContext->getConstrutoraAtivaId($idConstrutoraSolicitada);
        $qConstrutorasConta = $contaCorretor
            ? \App\Models\AnuncianteConta::getConstrutoras((int) $contaCorretor->id)
            : [];
        $qCorretorConstrutoras = $contaCorretor
            ? \App\Models\CorretorConstrutora::getByConta((int) $contaCorretor->id)
            : [];

        $qEmpreendimento = null;

        $qtdEmpreendimentosPlano     = 0;
        $totalEmpreendimentos        = 0;
        $podeAdicionarEmpreendimento = true;

        if ($contaCorretor) {
            $cotasCorretor = $anuncianteContext->getCotas();
            $qtdEmpreendimentosPlano = (int) ($cotasCorretor['limites']['empreendimentos'] ?? 0);
            $totalEmpreendimentos = (int) ($cotasCorretor['uso']['empreendimentos'] ?? 0);
            $podeAdicionarEmpreendimento = $qtdEmpreendimentosPlano > $totalEmpreendimentos;
        } elseif ($idConstrutora > 0) {
            $limitesEmpreendimentos = $db->get_row("
                SELECT
                    IFNULL(p.qtd_empreendimentos, 0) AS qtd_empreendimentos_plano,
                    IFNULL(c.qtd_empreendimentos_adicionais, 0) AS qtd_empreendimentos_adicionais
                FROM {$tables['CONSTRUTORAS']} AS c
                LEFT JOIN {$tables['PLANOS_ANUNCIOS']} AS p ON p.id = c.id_plano
                WHERE c.id = '{$idConstrutora}'
                LIMIT 1
            ");

            $qtdEmpreendimentosPlano = max(0, (int) ($limitesEmpreendimentos->qtd_empreendimentos_plano ?? 0))
                + max(0, (int) ($limitesEmpreendimentos->qtd_empreendimentos_adicionais ?? 0));

            $totalEmpreendimentos = (int) $db->get_var("
                SELECT COUNT(*)
                FROM {$tables['EMPREENDIMENTOS']}
                WHERE id_construtora = '{$idConstrutora}'
            ");

            $podeAdicionarEmpreendimento = $qtdEmpreendimentosPlano > 0 && $totalEmpreendimentos < $qtdEmpreendimentosPlano;
        }

        if ($action === 'adicionar' && !$podeAdicionarEmpreendimento) {
            header('Location: ' . route('dashboard-meus-empreendimentos') . '?bloqueio=limite_plano');
            exit;
        }

        if ($action === 'editar')
        {
            if ($idEmp > 0 && ($idConstrutora > 0 || $contaCorretor))
            {
                $qEmpreendimento = BaseModel::find(Empreendimento::getTable())
                    ->where('id', $idEmp)
                    ->first();

                $empreendimentoAutorizado = $qEmpreendimento
                    && ($contaCorretor
                        ? in_array((int) ($qEmpreendimento->id_construtora_corretor ?? 0), array_map(static function ($construtora) {
                            return (int) ($construtora->id ?? 0);
                        }, $qCorretorConstrutoras), true)
                        : (int) ($qEmpreendimento->id_construtora ?? 0) === $idConstrutora);

                if (!$empreendimentoAutorizado) {
                    $qEmpreendimento = null;
                }

                if ($qEmpreendimento) {
                    # GET EMPREENDIMENTO GALLERY
                    $qEmpreendimentoGaleria = Empreendimento::getImagens($idEmp);

                    # GET PLANTAS / IMOVEIS DO EMPREENDIMENTO
                    $qPlantas = BaseModel::find(Imovel::getTable() . ' AS i')
                        ->select(" 
                            i.id,
                            i.titulo,
                            i.permalink,
                            i.planta_tipo,
                            i.preco,
                            i.status,
                            i.campos_alterados,
                            i.referencia,
                            i.id_empreendimento,
                            i.imagem_capa,
                            COALESCE(ei.arquivo, '') AS imagem_capa_arquivo,
                            (
                                SELECT imagem
                                FROM {$tables['IMOVEIS_PLANTAS']}
                                WHERE id_imovel = i.id
                                  AND status = 1
                                ORDER BY ordem ASC, id ASC
                                LIMIT 1
                            ) AS planta_imagem
                        ")
                        ->join($tables['EMPREENDIMENTOS_IMG'] . ' AS ei', 'ei.id = i.imagem_capa', 'LEFT')
                        ->where('i.id_empreendimento', $idEmp)
                        ->orderBy('i.id', 'ASC')
                        ->get() ?: [];

                    # GET EMPREENDIMENTO VIDEOS
                    $qEmpreendimentoVideos = BaseModel::find($tables['EMPREENDIMENTOS_VIDEOS'])
                        ->where('id_empreendimento', $idEmp)
                        ->where('status', 1)
                        ->orderBy('ordem', 'ASC')
                        ->get();
                }
            }

            if (!$qEmpreendimento) {
                header('Location: ' . route('dashboard-meus-empreendimentos'));
                exit;
            }
        }

        return [
            'action'                    => $action,
            'qEmpreendimento'           => $qEmpreendimento,
            'qEmpreendimentoGaleria'    => $qEmpreendimentoGaleria ?? [],
            'qPlantas'                  => $qPlantas ?? [],
            'qEmpreendimentoVideos'     => $qEmpreendimentoVideos ?? [],
            'idConstrutora'             => $idConstrutora,
            'nomeConstrutora'           => self::getConstrutoraNome($idConstrutora),
            'qtdEmpreendimentosPlano'   => $qtdEmpreendimentosPlano,
            'totalEmpreendimentos'      => $totalEmpreendimentos,
            'podeAdicionarEmpreendimento' => $podeAdicionarEmpreendimento,
            'qConstrutorasConta'        => $qConstrutorasConta,
            'qCorretorConstrutoras'     => $qCorretorConstrutoras,
            'isCorretor'          => (bool) $contaCorretor,
        ];
    }


    private static function getConstrutoraNome(int $idConstrutora): string {
        if ($idConstrutora <= 0) return '';

        global $db, $tables;

        $row = $db->get_row("SELECT nome_fantasia, razao_social FROM {$tables['CONSTRUTORAS']} WHERE id = '{$idConstrutora}' LIMIT 1");
        if (!$row) return '';

        $nome = trim((string) ($row->nome_fantasia ?? ''));
        if ($nome === '') $nome = trim((string) ($row->razao_social ?? ''));

        return $nome;
    }





    public static function index($viewFile) {
        $loginCliente   = self::getAuthenticatedLogin();
        $clienteId      = $loginCliente->getId();
        $overview       = self::getDashboardOverviewData($clienteId);

        if ($viewFile === 'dashboard/alertas-de-imoveis.php') {
            $overview = array_merge($overview, self::getAlertasPageData($clienteId));
        }

        if ($viewFile === 'dashboard/anuncios-contatados.php') {
            $overview = array_merge($overview, self::getAnunciosContatadosPageData($clienteId));
        }

        if ($viewFile === 'dashboard/cliente-visitados.php') {
            $overview = array_merge($overview, self::getVisitadosPageData($clienteId));
        }

        if ($viewFile === 'dashboard/financeiro.php') {
            if (!$loginCliente->isAnunciante()) {
                header('Location: ' . route('dashboard-index'));
                exit;
            }

            $overview = array_merge($overview, self::getFinanceiroPageData($clienteId));
        }

        if ($viewFile === 'dashboard/leads.php') {
            if (!$loginCliente->isAnunciante()) {
                header('Location: ' . route('dashboard-index'));
                exit;
            }

            $overview = array_merge($overview, self::getLeadsPageData($clienteId));
        }

        if ($viewFile === 'dashboard/meus-empreendimentos.php') {
            $overview = array_merge($overview, self::getAnuncianteEmpreendimentosPageData($clienteId));
        }

        if ($viewFile === 'dashboard/meus-empreendimentos-cadastro.php') {
            $action = $_GET['action'] ?? '';

            if ($action === 'adicionar' || $action === 'editar') {
                $overview = array_merge($overview, self::getEmpreendimentoCadastroPageData($clienteId, $action));
            } else {
                header('Location: ' . route('dashboard-meus-empreendimentos'));
                exit;
            }
        }

        if ($viewFile === 'dashboard/corretor-construtoras.php') {
            $overview = array_merge($overview, self::getCorretorConstrutorasPageData($clienteId));
        }

        if ($viewFile === 'dashboard/corretor-construtora-cadastro.php') {
            $action = $_GET['action'] ?? '';

            if (!in_array($action, ['adicionar', 'editar'], true)) {
                header('Location: ' . route('dashboard-minhas-construtoras'));
                exit;
            }

            $overview = array_merge($overview, self::getCorretorConstrutoraCadastroPageData($clienteId, $action));
        }

        if ($viewFile === 'dashboard/meus-anuncios.php') {
            $overview = array_merge($overview, self::getAnuncianteMeusAnunciosPageData($clienteId));
        }

        if ($viewFile === 'dashboard/meus-anuncios-cadastro.php') {
            $action = $_GET['action'] ?? '';

            if ($action === 'adicionar' || $action === 'editar') {
                $overview = array_merge($overview, self::getAnuncioCadastroPageData($clienteId, $action));
            } else {
                header('Location: ' . route('dashboard-meus-anuncios'));
                exit;
            }
        }

        if ($viewFile === 'dashboard/favoritos.php' || $viewFile === 'dashboard/cliente-favoritos.php') {
            $overview = array_merge($overview, self::getFavoritosPageData($clienteId));
        }

        if ($viewFile === 'dashboard/perfil.php') {
            $overview = array_merge($overview, self::getPerfilPageData($clienteId));
        }

        if ($loginCliente->isAnunciante()) {
            $loginCliente->loadPlanoAnunciante();

            if ($viewFile === 'dashboard/cliente-index.php') {
                $overview = array_merge($overview, self::getAnuncianteHomePageData($clienteId));
            }
        }

        $cliente = $loginCliente->toObject();
        $overview['clientePrimeiroNome'] = (string) ($cliente->primeiro_nome ?? '');

        if ($viewFile === 'dashboard/perfil.php') {
            $clienteDB = UsuarioPortal::findUsuarioById($clienteId);

            if ($clienteDB) {
                $cliente->nome      = (string) $clienteDB->nome;
                $cliente->email     = (string) $clienteDB->email;
            }
        }

        return view($viewFile, array_merge(['cliente' => $cliente], $overview));
    }
}
