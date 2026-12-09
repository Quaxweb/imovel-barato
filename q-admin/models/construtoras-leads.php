<?php

$__TABLE__ = 'CONSTRUTORAS_LEADS';

# HEADERS
$_header['titulo'] = 'Construtoras - Leads';
$_header['icon'] = 'filter';

# CLEAN FILTER
if (!empty($_GET['limpar'])) {
    header('Location: ' . pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME));
    exit;
}

$WHERE_LIST = '';
$LEAD_SCOPE_WHERE = $LEAD_SCOPE_WHERE ?? "AND (ac.id IS NULL OR ac.tipo_conta = 'construtora')";
$LEAD_CORRETOR_FILTERS = $LEAD_CORRETOR_FILTERS ?? false;

if (!function_exists('getConstrutorasLeadsEmpreendimentosOptions')) {
    function getConstrutorasLeadsEmpreendimentosOptions($selected = '') {
        global $db, $tables;

        $selected = (string) $selected;
        $empreendimentos = $db->get_results("SELECT e.id, e.titulo
            FROM {$tables['EMPREENDIMENTOS']} e
            INNER JOIN {$tables['CONSTRUTORAS']} c ON c.id = e.id_construtora
            WHERE e.status = 1
              AND c.status = 1
              AND e.id_construtora_corretor IS NULL
            ORDER BY e.titulo ASC, e.id ASC") ?: [];

        $options = [];
        foreach ($empreendimentos as $empreendimento) {
            $id = (string) $empreendimento->id;
            $options[] = '<option value="' . e($id) . '" ' . ($id === $selected ? 'selected="selected"' : '') . '>' . e($empreendimento->titulo) . '</option>';
        }

        return implode("\n", $options);
    }
}

# FILTERS
if (empty($_GET['del']) && empty($_GET['id']) && !empty($_GET)) {
    $filters = [
        'id_empreendimento' => ['field' => 'emp.id', 'operator' => '='],
        'origem'            => ['field' => 'l.origem', 'operator' => '='],
    ];

    if (!$LEAD_CORRETOR_FILTERS) {
        $filters['id_construtora'] = ['field' => 'l.id_construtora', 'operator' => '='];
    }

    $WHERE_LIST = buildWhereClause($filters, $_GET);

    if ($LEAD_CORRETOR_FILTERS && !empty($_GET['id_conta'])) {
        $corretorFilter = trim((string) $_GET['id_conta']);

        if (ctype_digit($corretorFilter) && (int) $corretorFilter > 0) {
            $idContaFilter = (int) $corretorFilter;
            $WHERE_LIST .= " AND (
                l.id_conta = '{$idContaFilter}'
                OR EXISTS (
                    SELECT 1
                    FROM {$tables['CORRETORES_CONSTRUTORAS']} cco_filter
                    WHERE cco_filter.id = l.id_construtora_corretor
                      AND cco_filter.id_conta = '{$idContaFilter}'
                      AND cco_filter.status = 1
                )
            )";
        }
    }
}

# JOINs adicionais (sempre presentes para os filtros funcionarem)
$_JOINS = "
    LEFT JOIN {$tables['IMOVEIS']} i ON i.id = l.id_imovel
    LEFT JOIN {$tables['EMPREENDIMENTOS']} emp ON emp.id = i.id_empreendimento
    LEFT JOIN {$tables['CORRETORES_CONSTRUTORAS']} cco ON cco.id = l.id_construtora_corretor
    LEFT JOIN {$tables['ANUNCIANTE_CONTAS']} ac ON ac.id = COALESCE(l.id_conta, cco.id_conta)
";

# FOR LIST
$count = (int) $db->get_var("SELECT COUNT(l.id) FROM {$tables[$__TABLE__]} l {$_JOINS} WHERE 1=1 {$LEAD_SCOPE_WHERE} {$WHERE_LIST}");

# SET ID
if (!empty($_POST['id'])) {
    $id = $_POST['id'];
} else {
    $id = $_REQUEST['id'] ?? null;
}

$id = $db->sanitize($id);

# DELETE REG
if ($_REQUEST && isset($_REQUEST['delete'])) {
    $db->query("DELETE FROM {$tables[$__TABLE__]} WHERE id='{$id}'");

    # REDIRECT
    header('Location: ' . HTTP_GESTOR . 'list/' . SELF_PAG . '?del=ok');
    exit;
}

if (!empty($id)) {
    $nomeAnuncianteLead = $LEAD_CORRETOR_FILTERS
        ? "COALESCE(NULLIF(ac.nome_fantasia, ''), NULLIF(ac.nome, '')) AS nome_fantasia"
        : "COALESCE(NULLIF(c.nome_fantasia, ''), NULLIF(cco.nome, ''), NULLIF(ac.nome_fantasia, '')) AS nome_fantasia";

    $q = $db->get_row("SELECT l.*,
            {$nomeAnuncianteLead},
            c.razao_social,
            cco.nome AS construtora_corretor_nome,
            ac.nome_fantasia AS conta_nome
        FROM {$tables[$__TABLE__]} l
        LEFT JOIN {$tables['CONSTRUTORAS']} c ON c.id = l.id_construtora
        LEFT JOIN {$tables['CORRETORES_CONSTRUTORAS']} cco ON cco.id = l.id_construtora_corretor
        LEFT JOIN {$tables['ANUNCIANTE_CONTAS']} ac ON ac.id = COALESCE(l.id_conta, cco.id_conta)
        WHERE l.id='{$id}' {$LEAD_SCOPE_WHERE}
        LIMIT 1");
}

if (!empty($_GET['del']) && $_GET['del'] === 'ok') {
    $alertSuccess = true;
    $alertMessage = 'Registro excluído com sucesso!';
}
