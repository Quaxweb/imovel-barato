<?php

require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require APP_CLASS . 'Class.paginacao-admin.php';

$table_config = [
    'show_check_delete' => false,
    'show_status_switch' => false,
    'size_medium' => false,
];

get_header_gestor();
get_barra_header();
include GESTOR_INCLUDES . 'list-controls.php';

if ($count > 0) {
    $navbar = new Paginator;
    $navbar->items_total = $count;
    $navbar->mid_range = 9;
    $navbar->items_per_page = $items_page;
    $navbar->paginate();

    $query = $db->get_results("SELECT
        ac.id,
        ac.nome,
        ac.status,
        ac.criado,
        p.titulo AS plano_nome,
        p.qtd_construtoras,
        p.qtd_empreendimentos_total,
        p.qtd_destaques_total,
        up.email AS titular_email,
                (SELECT COUNT(*)
                 FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                 WHERE acc.id_conta = ac.id AND acc.status = 1)
                + (SELECT COUNT(*)
                     FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                     WHERE cco.id_conta = ac.id AND cco.status = 1) AS total_construtoras,
        (SELECT COUNT(*)
         FROM {$tables['EMPREENDIMENTOS']} AS e
                 WHERE EXISTS (
                         SELECT 1
                         FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                         WHERE acc.id_conta = ac.id
                             AND acc.id_construtora = e.id_construtora
                             AND acc.status = 1
                 )
                 OR EXISTS (
                         SELECT 1
                         FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                         WHERE cco.id = e.id_construtora_corretor
                             AND cco.id_conta = ac.id
                             AND cco.status = 1
                 )) AS total_empreendimentos,
        (SELECT COUNT(*)
         FROM {$tables['IMOVEIS']} AS i
         INNER JOIN {$tables['EMPREENDIMENTOS']} AS e ON e.id = i.id_empreendimento
                 WHERE i.destaque = 1
                     AND (
                             EXISTS (
                                     SELECT 1
                                     FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                                     WHERE acc.id_conta = ac.id
                                         AND acc.id_construtora = e.id_construtora
                                         AND acc.status = 1
                             )
                             OR EXISTS (
                                     SELECT 1
                                     FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                                     WHERE cco.id = e.id_construtora_corretor
                                         AND cco.id_conta = ac.id
                                         AND cco.status = 1
                             )
                     )) AS total_destaques
    FROM {$tables['ANUNCIANTE_CONTAS']} AS ac
    INNER JOIN {$tables['PLANOS_ANUNCIOS']} AS p ON p.id = ac.id_plano
    LEFT JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu ON acu.id_conta = ac.id AND acu.status = 1
    LEFT JOIN {$tables['USUARIOS_PORTAL']} AS up ON up.id = acu.id_usuario
    ORDER BY ac.criado DESC, ac.id DESC
    {$navbar->limit}") ?: [];
?>

<div class="table-responsive">
    <table class="table table-striped table-hover" data-table="<?= $__TABLE__; ?>">
        <thead>
            <tr>
                <th data-sorter="false">ID</th>
                <th data-sorter="false">Corretor</th>
                <th data-sorter="false">E-mail</th>
                <th data-sorter="false">Plano</th>
                <th data-sorter="false" class="text-center">Construtoras</th>
                <th data-sorter="false" class="text-center">Empreendimentos</th>
                <th data-sorter="false" class="text-center">Destaques</th>
                <th data-sorter="false">Status</th>
                <th class="actions text-center" data-sorter="false">Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($query as $rs) : ?>
            <tr>
                <td><?= (int) $rs->id; ?></td>
                <td><?= e($rs->nome); ?></td>
                <td><?= e($rs->titular_email); ?></td>

                <td>
					<?php if (!empty($rs->plano_nome)): ?>
						<span class="badge-plano badge-plano-<?= (int)$rs->id_plano ?>"><?= e($rs->plano_nome) ?></span>
					<?php else: ?>
						<span class="text-muted">Sem plano</span>
					<?php endif; ?>
				</td>

                <td class="text-center"><span class="badge"><?= (int) $rs->total_construtoras; ?> / <?= (int) $rs->qtd_construtoras; ?></span></td>
                <td class="text-center"><span class="badge"><?= (int) $rs->total_empreendimentos; ?> / <?= (int) $rs->qtd_empreendimentos_total; ?></span></td>
                <td class="text-center"><span class="badge"><?= (int) $rs->total_destaques; ?> / <?= (int) $rs->qtd_destaques_total; ?></span></td>
                <td><?= (int) $rs->status === 1 ? '<span class="label label-success">Ativa</span>' : '<span class="label label-default">Inativa</span>'; ?></td>
                <td class="text-center">
                    <?php btn_edit($rs->id); ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
    echo $navbar->num_pages > 1 ? $navbar->display_pages() : '';
} else {
?>
    <div class="alert alert-warning show">
        <strong>Nenhum corretor cadastrado.</strong>
    </div>
<?php
}

get_footer_gestor();
