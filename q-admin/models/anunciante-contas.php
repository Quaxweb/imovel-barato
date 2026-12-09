<?php

$__TABLE__ = 'ANUNCIANTE_CONTAS';

$_header['titulo'] = 'Corretores';
$_header['icon'] = 'briefcase';

$count = (int) $db->get_var("SELECT COUNT(id) FROM {$tables[$__TABLE__]}");

$id = !empty($_POST['id']) ? $_POST['id'] : ($_REQUEST['id'] ?? 0);
$id = (int) $db->sanitize($id);

if (!function_exists('sendCorretorWelcomeAccessEmail')) {
    function sendCorretorWelcomeAccessEmail(int $idConta): array {
        global $db, $tables;

        $idConta = (int) $idConta;
        if ($idConta <= 0) {
            return ['status' => false, 'message' => 'Corretor inválido.'];
        }

        $qConta = $db->get_row("SELECT
            ac.id,
            ac.nome,
            acu.id_usuario,
            up.nome AS portal_nome,
            up.email AS portal_email,
            (
                SELECT COUNT(*)
                FROM {$tables['CONSTRUTORAS_CONTRATOS']} AS cc
                WHERE cc.id_conta = ac.id
                  AND cc.tipo_contratante = 'corretor'
                  AND cc.aprovado = 1
                  AND cc.assinado = 1
            ) AS contrato_aceito
        FROM {$tables['ANUNCIANTE_CONTAS']} AS ac
        LEFT JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu ON acu.id_conta = ac.id AND acu.status = 1
        LEFT JOIN {$tables['USUARIOS_PORTAL']} AS up ON up.id = acu.id_usuario
        WHERE ac.id = '{$idConta}'
          AND ac.tipo_conta = 'corretor'
        LIMIT 1");

        if (!$qConta || empty($qConta->id_usuario)) {
            return ['status' => false, 'message' => 'Titular do corretor não encontrado.'];
        }

        if ((int) ($qConta->contrato_aceito ?? 0) !== 1) {
            return ['status' => false, 'message' => 'O e-mail de acesso só pode ser enviado após a aprovação e o aceite do contrato.'];
        }

        $email = trim((string) ($qConta->portal_email ?? ''));
        if ($email === '') {
            return ['status' => false, 'message' => 'O titular não possui e-mail cadastrado.'];
        }

        $resetToken = build_password_reset_token((int) $qConta->id_usuario, $email, 7200);
        if ($resetToken === '') {
            return ['status' => false, 'message' => 'Não foi possível gerar o link de acesso.'];
        }

        $resetUrl = route('redefinir-senha') . '?token=' . urlencode($resetToken);
        $nome = trim((string) ($qConta->portal_nome ?? $qConta->nome ?? 'Corretor'));
        $enviado = \App\Mailers\ConstrutoraMailer::sendWelcomePassword($nome, $email, $resetUrl);

        return $enviado
            ? ['status' => true, 'message' => 'E-mail de acesso enviado com sucesso.']
            : ['status' => false, 'message' => 'Não foi possível enviar o e-mail de acesso.'];
    }
}

if ($id > 0 && !empty($_GET['send_welcome'])) {
    $resultadoEmailAcesso = sendCorretorWelcomeAccessEmail($id);
    $alertSuccess = !empty($resultadoEmailAcesso['status']);
    $alertFail = !$alertSuccess;
    $alertMessage = (string) ($resultadoEmailAcesso['message'] ?? '');
}

if ($_POST && isset($_POST['submit'])) {
    require APP_CLASS . 'Class.validacao.php';

    $nome = trim(strip_tags((string) ($_POST['nome'] ?? '')));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $senha = (string) ($_POST['senha'] ?? '');
    $idPlano = (int) ($_POST['id_plano'] ?? 0);
    $status = !empty($_POST['status']) ? 1 : 0;
    $razaoSocial = trim(strip_tags((string) ($_POST['razao_social'] ?? '')));
    $nomeFantasia = trim(strip_tags((string) ($_POST['nome_fantasia'] ?? '')));
    $nomeResponsavel = $nome;
    $cargo = 'Corretor(a)';
    $cnpj = trim(strip_tags((string) ($_POST['cnpj'] ?? '')));
    $creci = trim(strip_tags((string) ($_POST['creci'] ?? '')));
    $ie = trim(strip_tags((string) ($_POST['ie'] ?? '')));
    $telefoneComercial = trim(strip_tags((string) ($_POST['telefone_comercial'] ?? '')));
    $celular = trim(strip_tags((string) ($_POST['celular'] ?? '')));
    $diaVencimento = max(1, min(31, (int) ($_POST['dia_vencimento'] ?? 10)));
    $endereco = trim(strip_tags((string) ($_POST['endereco'] ?? '')));
    $numero = trim(strip_tags((string) ($_POST['numero'] ?? '')));
    $complemento = trim(strip_tags((string) ($_POST['complemento'] ?? '')));
    $bairro = trim(strip_tags((string) ($_POST['bairro'] ?? '')));
    $cidade = max(0, (int) ($_POST['cidade'] ?? 0));
    $uf = strtoupper(substr(trim(strip_tags((string) ($_POST['uf'] ?? ''))), 0, 2));
    $cep = trim(strip_tags((string) ($_POST['cep'] ?? '')));
    $logotipo = '';
    $site = trim(strip_tags((string) ($_POST['site'] ?? '')));
    $descricao = trim(strip_tags((string) ($_POST['descricao'] ?? '')));
    $errors = [];

    if ($nome === '') {
        $errors[] = 'Nome do corretor é obrigatório.';
    }

    if ($nomeResponsavel === '') {
        $nomeResponsavel = $nome;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'E-mail inválido.';
    }

    $qPlanoSelecionado = $idPlano > 0
        ? $db->get_row("SELECT id, titulo, tipo_plano FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '{$idPlano}' AND status = 1 LIMIT 1")
        : null;

    if (!$qPlanoSelecionado || (string) ($qPlanoSelecionado->tipo_plano ?? '') !== 'corretor') {
        $errors[] = 'Selecione um plano de corretor ativo.';
    }

    if ($id <= 0 && strlen($senha) < 6) {
        $errors[] = 'A senha deve ter pelo menos 6 caracteres.';
    }

    $contaAtual = $id > 0
        ? $db->get_row("SELECT ac.*, acu.id_usuario, up.email AS usuario_email FROM {$tables['ANUNCIANTE_CONTAS']} AS ac LEFT JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu ON acu.id_conta = ac.id AND acu.status = 1 LEFT JOIN {$tables['USUARIOS_PORTAL']} AS up ON up.id = acu.id_usuario WHERE ac.id = '{$id}' LIMIT 1")
        : null;

    if ($contaAtual) {
        $logotipo = trim((string) ($contaAtual->logotipo ?? ''));
    }

    if ($id > 0 && !$contaAtual) {
            $errors[] = 'Corretor não encontrado.';
    }

    if ($id <= 0) {
        $emailEscaped = $db->escape($email);
        $emailExistente = $db->get_var("SELECT id FROM {$tables['USUARIOS_PORTAL']} WHERE email = '{$emailEscaped}' LIMIT 1");
        if ((int) $emailExistente > 0) {
            $errors[] = 'Este e-mail já pertence a um usuário do portal. Informe um novo e-mail para o corretor.';
        }
    } elseif ($contaAtual && $email !== strtolower(trim((string) ($contaAtual->usuario_email ?? '')))) {
        $errors[] = 'O e-mail do titular não pode ser alterado nesta tela.';
    }

    if (empty($errors)) {
        $db->query('START TRANSACTION');

        if ($id <= 0) {
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
            $insertUsuario = $db->insert($tables['USUARIOS_PORTAL'], [
                'nome' => $nome,
                'email' => $email,
                'senha' => $senhaHash,
                'status' => $status,
            ]);

            if ($insertUsuario === false) {
                $db->query('ROLLBACK');
                $alertFail = true;
                $alertMessage = 'Não foi possível criar o usuário do portal.';
            } else {
                $idUsuarioPortal = (int) $db->lastInsertId();
                $db->query("INSERT IGNORE INTO {$tables['USUARIOS_PORTAL_ROLES']} (id_usuario, role) VALUES ('{$idUsuarioPortal}', 'anunciante')");

                $insertConta = $db->insert($tables[$__TABLE__], [
                    'nome' => $nome,
                    'razao_social' => $razaoSocial !== '' ? $razaoSocial : $nome,
                    'nome_fantasia' => $nomeFantasia,
                    'nome_responsavel' => $nomeResponsavel,
                    'cargo' => $cargo,
                    'cnpj' => $cnpj,
                    'creci' => $creci,
                    'ie' => $ie,
                    'telefone_comercial' => $telefoneComercial,
                    'celular' => $celular,
                    'dia_vencimento' => $diaVencimento,
                    'endereco' => $endereco,
                    'numero' => $numero,
                    'complemento' => $complemento,
                    'bairro' => $bairro,
                    'cidade' => $cidade,
                    'uf' => $uf,
                    'cep' => $cep,
                    'logotipo' => $logotipo,
                    'site' => $site,
                    'descricao' => $descricao,
                    'tipo_conta' => 'corretor',
                    'id_plano' => $idPlano,
                    'status' => $status,
                ]);

                if ($insertConta === false) {
                    $db->query('ROLLBACK');
                    $alertFail = true;
                    $alertMessage = 'Não foi possível criar o corretor.';
                } else {
                    $id = (int) $db->lastInsertId();
                    $insertVinculo = $db->insert($tables['ANUNCIANTE_CONTAS_USUARIOS'], [
                        'id_conta' => $id,
                        'id_usuario' => $idUsuarioPortal,
                        'papel' => 'titular',
                        'status' => 1,
                    ]);

                    if ($insertVinculo === false) {
                        $db->query('ROLLBACK');
                        $alertFail = true;
                        $alertMessage = 'Não foi possível vincular o titular à conta.';
                    } else {
                        $db->query('COMMIT');
                        registrar_historico_corretor($id, 'corretor_cadastrado', 'Corretor cadastrado', 'Novo corretor cadastrado no painel administrativo.', [
                            'id_conta' => $id,
                            'id_plano' => $idPlano,
                        ], (int) ($idUser ?? 0) ?: null);
                        $alertSuccess = true;
                        $alertMessage = 'Corretor criado com sucesso.';
                    }
                }
            }
        } else {
            $updateConta = $db->update($tables[$__TABLE__], [
                'nome' => $nome,
                'razao_social' => $razaoSocial !== '' ? $razaoSocial : $nome,
                'nome_fantasia' => $nomeFantasia,
                'nome_responsavel' => $nomeResponsavel,
                'cargo' => $cargo,
                'cnpj' => $cnpj,
                'creci' => $creci,
                'ie' => $ie,
                'telefone_comercial' => $telefoneComercial,
                'celular' => $celular,
                'dia_vencimento' => $diaVencimento,
                'endereco' => $endereco,
                'numero' => $numero,
                'complemento' => $complemento,
                'bairro' => $bairro,
                'cidade' => $cidade,
                'uf' => $uf,
                'cep' => $cep,
                'logotipo' => $logotipo,
                'site' => $site,
                'descricao' => $descricao,
                'id_plano' => $idPlano,
                'status' => $status,
            ], ['id' => $id]);

            $idUsuarioPortal = (int) ($contaAtual->id_usuario ?? 0);
            $updateUsuarioData = [
                'nome' => $nome,
                'status' => $status,
            ];

            if ($senha !== '') {
                if (strlen($senha) < 6) {
                    $updateUsuarioData = [];
                    $updateConta = false;
                } else {
                    $updateUsuarioData['senha'] = password_hash($senha, PASSWORD_DEFAULT);
                }
            }

            $updateUsuario = $idUsuarioPortal > 0 && !empty($updateUsuarioData)
                ? $db->update($tables['USUARIOS_PORTAL'], $updateUsuarioData, ['id' => $idUsuarioPortal])
                : false;

            if ($updateConta === false || $updateUsuario === false) {
                $db->query('ROLLBACK');
                $alertFail = true;
                $alertMessage = 'Não foi possível atualizar o corretor.';
            } else {
                $db->query('COMMIT');
                if ((int) ($contaAtual->id_plano ?? 0) !== $idPlano) {
                    registrar_historico_corretor($id, 'alteracao_plano', 'Alteração de plano', 'O plano do corretor foi alterado no painel administrativo.', [
                        'plano_anterior' => (int) ($contaAtual->id_plano ?? 0),
                        'plano_novo' => $idPlano,
                    ], (int) ($idUser ?? 0) ?: null);
                }
                $alertSuccess = true;
                $alertMessage = 'Corretor atualizado com sucesso.';
            }
        }
    } elseif (!empty($errors)) {
        $alertFail = true;
        $alertMessage = implode('<br>', $errors);
    }
}

if ($id > 0 && $_POST && isset($_POST['submit'])) {
    $prefix = 'corretor';

    if (!empty($_POST['nome'])) {
        $prefix = substr(clean_string($_POST['nome']), 0, 40);
    }

    upload_save_img_basic('logotipo', 'logo-' . $prefix, 400, 400, 'fit', 90, $id, $__TABLE__);
    $_GET['del_img'] = 0;
}

if ($id > 0 && !empty($_GET['del_img']) && isset($_GET['field']) && $_GET['field'] === 'logotipo') {
    deleteImg($id, $__TABLE__, 'logotipo');
    $db->update($tables[$__TABLE__], ['logotipo' => null], ['id' => $id]);
    $alertSuccess = true;
    $alertMessage = 'Imagem excluída com sucesso!';
}

if ($id > 0) {
    $q = $db->get_row("SELECT
        ac.*,
        p.titulo AS plano_nome,
        p.tipo_plano,
        acu.id_usuario,
        up.nome AS titular_nome,
        up.email AS titular_email,
        (SELECT COUNT(*) FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc WHERE acc.id_conta = ac.id AND acc.status = 1) AS total_construtoras
    FROM {$tables['ANUNCIANTE_CONTAS']} AS ac
    INNER JOIN {$tables['PLANOS_ANUNCIOS']} AS p ON p.id = ac.id_plano
    LEFT JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu ON acu.id_conta = ac.id AND acu.status = 1
    LEFT JOIN {$tables['USUARIOS_PORTAL']} AS up ON up.id = acu.id_usuario
    WHERE ac.id = '{$id}'
    LIMIT 1");

    if ($q && !empty($q->nome)) {
        $nomePlanoHeader = trim((string) ($q->plano_nome ?? ''));
        $tituloFormularioCorretor = 'Corretor' . $separador . $q->nome . ($nomePlanoHeader !== '' ? ' &nbsp; <small>[ ' . $nomePlanoHeader . ' ]</small>' : '');
    }
}

$tituloFormularioCorretor = $tituloFormularioCorretor ?? 'Novo Corretor';

$qContratosConta = [];
$qConstrutoras = [];
$qItens = [];
$qAnuncios = [];
$qContaEstatisticas = (object) [
    'cards_exibidos_total' => 0,
    'pagina_imovel_total' => 0,
    'cliques_total' => 0,
    'propostas_total' => 0,
    'perguntas_total' => 0,
    'simulacoes_total' => 0,
    'leads_whatsapp_total' => 0,
];
$dadosGraficoCardsMensalConta = [
    'labels' => [],
    'data' => [],
    'totalMax' => 0,
];
$ctrConta = 0;

if ($id > 0) {
    $qConstrutoras = $db->get_results("SELECT
        'tradicional' AS tipo_vinculo,
        c.id AS id_construtora,
        0 AS id_construtora_corretor,
        c.razao_social,
        c.nome_fantasia,
        c.permalink,
        c.logotipo,
        c.status,
        acc.status AS vinculo_status,
        (
            SELECT COUNT(*)
            FROM {$tables['EMPREENDIMENTOS']} AS e_count
            WHERE e_count.id_construtora = c.id
        ) AS total_empreendimentos
    FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
    INNER JOIN {$tables['CONSTRUTORAS']} AS c ON c.id = acc.id_construtora
    WHERE acc.id_conta = '{$id}'
    UNION ALL
    SELECT
        'auxiliar' AS tipo_vinculo,
        0 AS id_construtora,
        cco.id AS id_construtora_corretor,
        cco.nome AS razao_social,
        cco.nome AS nome_fantasia,
        cco.permalink,
        cco.logotipo,
        cco.status,
        cco.status AS vinculo_status,
        (
            SELECT COUNT(*)
            FROM {$tables['EMPREENDIMENTOS']} AS e_count
            WHERE e_count.id_construtora_corretor = cco.id
        ) AS total_empreendimentos
    FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
    WHERE cco.id_conta = '{$id}'
    ORDER BY nome_fantasia ASC, tipo_vinculo ASC") ?: [];

    $qItens = $db->get_results("SELECT
        e.*,
        COALESCE(cco.nome, c.nome_fantasia) AS construtora_nome,
        (
            SELECT COUNT(*)
            FROM {$tables['IMOVEIS']} AS i_count
            WHERE i_count.id_empreendimento = e.id
        ) AS total_anuncios,
        (SELECT arquivo FROM {$tables['EMPREENDIMENTOS_IMG']} ei WHERE ei.id_galeria = e.id AND ei.ativo = 1 ORDER BY ei.ordem ASC LIMIT 1) AS thumb_arquivo
    FROM {$tables['EMPREENDIMENTOS']} AS e
    LEFT JOIN {$tables['CONSTRUTORAS']} AS c ON c.id = e.id_construtora
    LEFT JOIN {$tables['CORRETORES_CONSTRUTORAS']} AS cco ON cco.id = e.id_construtora_corretor
    WHERE EXISTS (
        SELECT 1
        FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
        WHERE acc.id_conta = '{$id}'
          AND acc.id_construtora = e.id_construtora
          AND acc.status = 1
    )
    OR EXISTS (
        SELECT 1
        FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco_auth
        WHERE cco_auth.id = e.id_construtora_corretor
          AND cco_auth.id_conta = '{$id}'
          AND cco_auth.status = 1
    )
    ORDER BY e.status DESC, e.criado DESC, e.id DESC") ?: [];

    $qAnuncios = $db->get_results("SELECT
        i.id,
        i.titulo,
        i.permalink,
        i.referencia,
        i.preco,
        i.destaque,
        i.status,
        i.carac_metragem,
        i.planta_tipo,
        i.imagem_capa,
        e.titulo AS empreendimento,
        COALESCE(
            CASE WHEN i.imagem_capa > 0 THEN ei.arquivo END,
            (SELECT arquivo FROM {$tables['EMPREENDIMENTOS_IMG']} WHERE id_galeria = i.id_empreendimento AND ativo = 1 ORDER BY ordem ASC, id ASC LIMIT 1)
        ) AS thumb_arquivo,
        (SELECT COUNT(*) FROM {$tables['IMOVEIS_PLANTAS']} WHERE id_imovel = i.id) AS qtd_plantas
    FROM {$tables['IMOVEIS']} AS i
    INNER JOIN {$tables['EMPREENDIMENTOS']} AS e ON e.id = i.id_empreendimento
    LEFT JOIN {$tables['EMPREENDIMENTOS_IMG']} AS ei ON ei.id = i.imagem_capa
    WHERE EXISTS (
        SELECT 1
        FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
        WHERE acc.id_conta = '{$id}'
          AND acc.id_construtora = e.id_construtora
          AND acc.status = 1
    )
    OR EXISTS (
        SELECT 1
        FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco_auth
        WHERE cco_auth.id = e.id_construtora_corretor
          AND cco_auth.id_conta = '{$id}'
          AND cco_auth.status = 1
    )
    ORDER BY i.id DESC") ?: [];

    $qContratosConta = $db->get_results("SELECT id, titulo, aprovado, aprovado_em, assinado, assinado_em, criado, cadastro_usuario, aprovacao_usuario FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id_conta = '{$id}' AND tipo_contratante = 'corretor' ORDER BY criado DESC, id DESC") ?: [];
    $qHistorico = $db->get_results("SELECT h.id, h.id_conta, h.id_usuario, h.evento, h.titulo, h.descricao, h.dados_extra, h.criado, u.nome_completo AS usuario_nome FROM {$tables['CONSTRUTORAS_HISTORICO']} h LEFT JOIN {$tables['USUARIOS']} u ON u.id = h.id_usuario WHERE h.id_conta = '{$id}' ORDER BY h.criado DESC, h.id DESC") ?: [];
    $escopoEmpreendimentoContaSql = "(
        EXISTS (
            SELECT 1
            FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc_stats
            WHERE acc_stats.id_conta = '{$id}'
              AND acc_stats.id_construtora = e_stats.id_construtora
              AND acc_stats.status = 1
        )
        OR EXISTS (
            SELECT 1
            FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco_stats
            WHERE cco_stats.id = e_stats.id_construtora_corretor
              AND cco_stats.id_conta = '{$id}'
              AND cco_stats.status = 1
        )
    )";

    $qStatsDb = $db->get_row("SELECT
        (SELECT COUNT(*)
         FROM {$tables['IMOVEIS_EVENTOS']} AS ev
         INNER JOIN {$tables['IMOVEIS']} AS i_stats ON i_stats.id = ev.id_imovel
         INNER JOIN {$tables['EMPREENDIMENTOS']} AS e_stats ON e_stats.id = i_stats.id_empreendimento
         WHERE ev.tipo_evento = 'card_exibido'
           AND {$escopoEmpreendimentoContaSql}) AS cards_exibidos_total,
        SUM(COALESCE(m_stats.pagina_imovel_total, 0)) AS pagina_imovel_total,
        SUM(COALESCE(m_stats.cliques_total, 0)) AS cliques_total,
        SUM(COALESCE(m_stats.propostas_total, 0)) AS propostas_total,
        SUM(COALESCE(m_stats.perguntas_total, 0)) AS perguntas_total,
        SUM(COALESCE(m_stats.simulacoes_total, 0)) AS simulacoes_total,
        SUM(COALESCE(m_stats.leads_whatsapp_total, 0)) AS leads_whatsapp_total
    FROM {$tables['IMOVEIS_METRICAS']} AS m_stats
    INNER JOIN {$tables['IMOVEIS']} AS i_stats ON i_stats.id = m_stats.id_imovel
    INNER JOIN {$tables['EMPREENDIMENTOS']} AS e_stats ON e_stats.id = i_stats.id_empreendimento
    WHERE {$escopoEmpreendimentoContaSql}") ?: $qContaEstatisticas;

    if ($qStatsDb) {
        $qContaEstatisticas = $qStatsDb;
    }

    $qEventosMensaisConta = $db->get_results("SELECT
        DATE_FORMAT(ev.criado, '%Y-%m') AS mes_ano,
        COUNT(*) AS total
    FROM {$tables['IMOVEIS_EVENTOS']} AS ev
    INNER JOIN {$tables['IMOVEIS']} AS i_stats ON i_stats.id = ev.id_imovel
    INNER JOIN {$tables['EMPREENDIMENTOS']} AS e_stats ON e_stats.id = i_stats.id_empreendimento
    WHERE ev.tipo_evento = 'card_exibido'
      AND {$escopoEmpreendimentoContaSql}
    GROUP BY mes_ano
    ORDER BY mes_ano ASC
    LIMIT 24") ?: [];

    $totalMaximo = 0;
    foreach ($qEventosMensaisConta as $evento) {
        [$ano, $mes] = explode('-', (string) ($evento->mes_ano ?? ''));
        $nomeMes = get_mes(str_pad($mes, 2, '0', STR_PAD_LEFT));
        $dadosGraficoCardsMensalConta['labels'][] = trim($nomeMes . '/' . $ano);
        $dadosGraficoCardsMensalConta['data'][] = (int) $evento->total;
        $totalMaximo = max($totalMaximo, (int) $evento->total);
    }
    $dadosGraficoCardsMensalConta['totalMax'] = $totalMaximo;

    $ctrConta = ((int) ($qContaEstatisticas->cards_exibidos_total ?? 0) > 0)
        ? ((int) ($qContaEstatisticas->pagina_imovel_total ?? 0) / (int) $qContaEstatisticas->cards_exibidos_total) * 100
        : 0;
}

$qPlanosCorretor = $db->get_results("SELECT id, titulo, gratuito, valor, valor_promocional FROM {$tables['PLANOS_ANUNCIOS']} WHERE status = 1 AND tipo_plano = 'corretor' ORDER BY titulo ASC") ?: [];
