<?php

require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require_once GESTOR_CLASS . 'imageUploadComponent.php';
add_javascript([
    'jquery.maskedinput.min.js',
    'form-construtoras.js',
    'form-anunciante-contas.js',
    'jquery.lightbox.min.js',
    'chart.js',
    'form-construtoras-estatisticas.js',
]);

add_style([
    'css/lightbox.css',
]);

$_header['titulo'] = $tituloFormularioCorretor;

$nomeAtual = $_POST['nome'] ?? ($q->nome ?? '');
$emailAtual = $_POST['email'] ?? ($q->titular_email ?? '');
$razaoSocialAtual = $_POST['razao_social'] ?? ($q->razao_social ?? '');
$nomeFantasiaAtual = $_POST['nome_fantasia'] ?? ($q->nome_fantasia ?? '');
$nomeResponsavelAtual = $_POST['nome_responsavel'] ?? ($q->nome_responsavel ?? $nomeAtual);
$cargoAtual = 'Corretor(a)';
$cnpjAtual = $_POST['cnpj'] ?? ($q->cnpj ?? '');
$creciAtual = $_POST['creci'] ?? ($q->creci ?? '');
$telefoneComercialAtual = $_POST['telefone_comercial'] ?? ($q->telefone_comercial ?? '');
$celularAtual = $_POST['celular'] ?? ($q->celular ?? '');
$diaVencimentoAtual = $_POST['dia_vencimento'] ?? ($q->dia_vencimento ?? 10);
$enderecoAtual = $_POST['endereco'] ?? ($q->endereco ?? '');
$numeroAtual = $_POST['numero'] ?? ($q->numero ?? '');
$complementoAtual = $_POST['complemento'] ?? ($q->complemento ?? '');
$bairroAtual = $_POST['bairro'] ?? ($q->bairro ?? '');
$cidadeAtual = $_POST['cidade'] ?? ($q->cidade ?? 0);
$ufAtual = $_POST['uf'] ?? ($q->uf ?? '');
$cepAtual = $_POST['cep'] ?? ($q->cep ?? '');
$logotipoAtual = $_POST['logotipo'] ?? ($q->logotipo ?? '');
$siteAtual = $_POST['site'] ?? ($q->site ?? '');
$descricaoAtual = $_POST['descricao'] ?? ($q->descricao ?? '');
$idPlanoAtual = (int) ($_POST['id_plano'] ?? ($q->id_plano ?? 0));
$statusAtual = array_key_exists('status', $_POST) ? (int) $_POST['status'] : (int) ($q->status ?? 1);

get_header_gestor();
get_barra_header();
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
    <div id="buttons">
        <div class="pull-left">
            <?php btn_save(); ?>
            <?php if ($q) : ?>
                <?php btn_resend_welcome_email(HTTP_GESTOR . 'form/anunciante-contas.php?id=' . (int) $q->id . '&send_welcome=1'); ?>
            <?php endif; ?>
        </div>
        <div class="pull-right">
            <?php if ($q) : ?>
                <a class="btn btn-sm btn-warning" href="<?= HTTP_GESTOR . 'form/contratos.php?tipo=corretor&id_conta=' . (int) $q->id; ?>">
                    <i class="fa fa-file-text"></i> Gerenciar Contrato
                </a>
            <?php endif; ?>
            <?php btn_add(); ?>
            <?php btn_back(); ?>
        </div>
    </div>

    <ul id="tab-nav" class="nav nav-tabs">
        <?php get_tab_item('1', 'Geral'); ?>
        <?php if ($q) : ?>
            <?php get_tab_item('2', 'Construtoras (' . count($qConstrutoras ?? []) . ')', $q); ?>
            <?php get_tab_item('3', 'Empreendimentos (' . count($qItens ?? []) . ')', $q); ?>
            <?php get_tab_item('4', 'Plantas / Anúncios (' . count($qAnuncios ?? []) . ')', $q); ?>
            <?php get_tab_item('5', 'Histórico (' . count($qHistorico ?? []) . ')', $q); ?>
            <?php get_tab_item('6', 'Estatísticas', $q); ?>
            <?php get_tab_item('7', 'Teste de envio', $q); ?>
        <?php endif; ?>
    </ul>

    <div class="tab-content">
        <div id="tab1" class="tab-pane <?= (($_GET['tab'] ?? '') === '' || ($_GET['tab'] ?? '') === '1') ? 'active' : ''; ?> animation_bottom animated">
            <fieldset>
                <div class="row">
                    <div class="form-group col-md-2">
                        <?php get_checkbox_switch('status', 'Status', $statusAtual); ?>
                    </div>
                    <?php if ($q) : ?>
                    <div class="form-group col-md-2">
                        <?php get_input_text('id', 'ID', $q->id, '', null, null, true); ?>
                    </div>
                    <div class="form-group col-md-3">
                        <?php get_input_text('criado', 'Cadastrada em', data($q->criado), '', null, null, true); ?>
                    </div>
                    <div class="form-group col-md-3">
                        <?php get_input_text('atualizado', 'Atualizada em', data($q->atualizado), '', null, null, true); ?>
                    </div>
                    <?php endif; ?>
                </div>

                <h3 class="mt40">Informações Cadastrais</h3>
                <div class="row mt20">
                    <div class="form-group col-md-5">
                        <?php get_input_text('nome', 'Nome do Corretor', $nomeAtual, 'required'); ?>
                    </div>
                    <div class="form-group col-md-4">
                        <?php get_input_text('email', 'E-mail de acesso', $emailAtual, 'required', 'email', null, (bool) $q); ?>
                    </div>
                    <div class="form-group col-md-3">
                        <?php get_input_text('senha', $q ? 'Nova senha (opcional)' : 'Senha de acesso', '', null, 'password'); ?>
                    </div>
                </div>

                <div class="row mt20">
                    <div class="form-group col-md-6"> <?php get_input_text('razao_social', 'Razão Social', $razaoSocialAtual); ?> </div>
                    <div class="form-group col-md-6"> <?php get_input_text('nome_fantasia', 'Nome Fantasia', $nomeFantasiaAtual); ?> </div>
                </div>

                <div class="row mt20">
                    <div class="form-group col-md-3"> <?php get_input_text('cnpj', 'CNPJ', $cnpjAtual); ?> </div>
                    <div class="form-group col-md-3"> <?php get_input_text('creci', 'CRECI', $creciAtual); ?> </div>
                </div>

                <div class="row mt20">
                    <div class="form-group col-md-3"> <?php get_input_text('telefone_comercial', 'Telefone Comercial', $telefoneComercialAtual); ?> </div>
                    <div class="form-group col-md-3"> <?php get_input_text('celular', 'Celular / WhatsApp', $celularAtual); ?> </div>
                </div>

                <h3 class="mt40">Plano / Financeiro</h3>
                <div class="row mt20">
                    <div class="form-group col-md-4">
                        <label for="id_plano">Plano de Anúncio *</label>
                        <select name="id_plano" id="id_plano" class="form-control input-lg" required>
                            <option value="">Selecione</option>
                            <?php foreach ($qPlanosCorretor as $plano) : ?>
                                <option value="<?= (int) $plano->id; ?>" <?= $idPlanoAtual === (int) $plano->id ? 'selected' : ''; ?>><?= e($plano->titulo); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label for="dia_vencimento">Dia de Vencimento</label>
                        <select name="dia_vencimento" id="dia_vencimento" class="form-control input-lg" required>
                            <?php foreach ([1, 5, 10, 15, 20, 25] as $diaVencimento) : ?>
                                <option value="<?= $diaVencimento; ?>" <?= (int) $diaVencimentoAtual === $diaVencimento ? 'selected' : ''; ?>><?= $diaVencimento; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <p class="help-block mt30">As cotas da conta vêm do plano selecionado. O acesso ao portal só será liberado após aprovação e aceite do contrato.</p>
                    </div>
                </div>

                <h3 class="mt40">Endereço</h3>
                <div class="row mt20">
                    <div class="form-group col-md-2">
                        <label for="cep">CEP</label>
                        <div style="position:relative;">
                            <?php get_input_text('cep', null, $cepAtual); ?>
                            <span id="cep-spinner" style="display:none; position:absolute; right:10px; top:50%; transform:translateY(-50%); font-size:12px; color:#999;">Buscando...</span>
                        </div>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="estado">Estado</label>
                        <select class="form-control input-sm" name="uf" id="estado">
                            <option value="">Selecione</option>
                            <?php get_estado($ufAtual); ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="cidade">Cidade</label>
                        <select class="form-control input-sm" name="cidade" id="cidade">
                            <option value="">Selecione</option>
                            <?php if ($ufAtual !== '') : ?><?php get_cidades($ufAtual, $cidadeAtual); ?><?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4"> <?php get_input_text('bairro', 'Bairro', $bairroAtual); ?> </div>
                </div>
                <div class="row">
                    <div class="form-group col-md-4"> <?php get_input_text('endereco', 'Endereço', $enderecoAtual); ?> </div>
                    <div class="form-group col-md-2"> <?php get_input_text('numero', 'Número', $numeroAtual); ?> </div>
                    <div class="form-group col-md-2"> <?php get_input_text('complemento', 'Complemento', $complementoAtual); ?> </div>
                </div>

                <h3 class="mt40">Sobre o corretor</h3>
                <div class="row mt20">
                    <div class="form-group col-md-12"> <?php get_input_text_link('site', 'Site', $siteAtual); ?> </div>

                    <div class="form-group col-md-7">
                        <?php get_input_textarea('descricao', 'Descrição', stripslashes($descricaoAtual), null, null, null, null, 15); ?>
                    </div>

                    <div class="mt20 form-group col-md-5">
                        <div class="well">
                            <?php
                            $imgUpload = new ImageUploadComponent('logotipo', 'Logotipo', $logotipoAtual);
                            $imgUpload->setObs('A imagem será redimensionada para no máximo 400px de largura.');
                            $imgUpload->setWidthHtml(400);
                            $imgUpload->render();
                            ?>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="nome_responsavel" value="<?= e($nomeAtual); ?>" />
                <input type="hidden" name="cargo" value="Corretor(a)" />
                <input type="hidden" name="id" value="<?= (int) ($id ?? 0); ?>" />
                <input type="hidden" name="action" value="<?= $id ? 'alterar' : 'adicionar'; ?>" />
            </fieldset>
        </div>












        <?php if ($q) : ?>
        <div id="tab2" class="tab-pane <?= ($_GET['tab'] ?? '') === '2' ? 'active' : ''; ?> animation_bottom animated">
            <h3>Construtoras</h3>

            <div id="buttons">
                <div class="account-list-actions">
                    <a class="btn btn-sm btn-primary" href="<?= e(HTTP_GESTOR . 'form/corretores-construtoras.php?id_conta=' . (int) $q->id); ?>">
                        <span class="fa fa-plus"></span> Adicionar Novo
                    </a>
                    <div class="account-list-search">
                        <input type="search" class="form-control" id="pesquisa-construtoras" data-list-search="tabela-construtoras" placeholder="Pesquisar construtoras..." aria-label="Pesquisar construtoras">
                        <button type="button" class="btn btn-sm btn-default" data-list-search-clear="pesquisa-construtoras">Limpar</button>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table id="tabela-construtoras" class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th data-sorter="false">Tipo</th>
                            <th data-sorter="false">Empreendimentos</th>
                            <th data-sorter="false">Permalink</th>
                            <th data-sorter="false">Status</th>
                            <th data-sorter="false" class="actions text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($qConstrutoras)) : ?>
                        <?php foreach ($qConstrutoras as $construtora) : ?>
                            <?php $construtoraTradicional = ($construtora->tipo_vinculo ?? '') === 'tradicional'; ?>
                            <tr>
                                <td>
                                    <?php if ($construtoraTradicional && (int) ($construtora->id_construtora ?? 0) > 0) : ?>
                                        <a href="<?= e(HTTP_GESTOR . 'form/construtoras.php?id=' . (int) $construtora->id_construtora); ?>" title="Editar construtora">
                                            <strong><?= e($construtora->nome_fantasia ?: $construtora->razao_social); ?></strong>
                                        </a>
                                    <?php else : ?>
                                        <strong><?= e($construtora->nome_fantasia ?: $construtora->razao_social); ?></strong>
                                    <?php endif; ?>
                                </td>
                                <td><?= $construtoraTradicional ? 'Construtora cadastrada' : 'Construtora auxiliar'; ?></td>
                                <td><span class="badge <?= (int) ($construtora->total_empreendimentos ?? 0) === 0 ? 'badge-light' : ''; ?>"><?= (int) ($construtora->total_empreendimentos ?? 0); ?></span></td>
                                <td><?= e($construtora->permalink ?: '-'); ?></td>
                                <td><?= (int) ($construtora->vinculo_status ?? $construtora->status ?? 0) === 1 ? '<span class="label label-success">Ativa</span>' : '<span class="label label-default">Inativa</span>'; ?></td>
                                <td class="text-center">
                                    <?php if ($construtoraTradicional && (int) ($construtora->id_construtora ?? 0) > 0) : ?>
                                        <a class="btn unlocked" href="<?= e(HTTP_GESTOR . 'form/construtoras.php?id=' . (int) $construtora->id_construtora); ?>" title="Editar">
                                            <img src="<?= e(ASSETS_GESTOR . 'img/edit.svg'); ?>" alt="Editar">
                                        </a>
                                    <?php elseif ((int) ($construtora->id_construtora_corretor ?? 0) > 0) : ?>
                                        <a class="btn unlocked" href="<?= e(HTTP_GESTOR . 'form/corretores-construtoras.php?id=' . (int) $construtora->id_construtora_corretor); ?>" title="Editar">
                                            <img src="<?= e(ASSETS_GESTOR . 'img/edit.svg'); ?>" alt="Editar">
                                        </a>
                                    <?php else : ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr data-search-empty><td colspan="6" class="text-center">Nenhuma construtora vinculada a este corretor.</td></tr>
                    <?php endif; ?>
                    <tr data-search-no-results hidden><td colspan="6" class="text-center">Nenhuma construtora encontrada para esta pesquisa.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>












        <div id="tab3" class="tab-pane <?= ($_GET['tab'] ?? '') === '3' ? 'active' : ''; ?> animation_bottom animated">
            <h3>Empreendimentos</h3>

            <div id="buttons">
                <div class="account-list-actions">
                    <a class="btn btn-sm btn-primary" href="<?= e(HTTP_GESTOR . 'form/construtoras-empreendimentos.php?id_conta=' . (int) $q->id . '&tipo_pai=corretor'); ?>">
                        <span class="fa fa-plus"></span> Adicionar Novo
                    </a>
                    <div class="account-list-search">
                        <input type="search" class="form-control" id="pesquisa-empreendimentos" data-list-search="tabela-empreendimentos" placeholder="Pesquisar empreendimentos..." aria-label="Pesquisar empreendimentos">
                        <button type="button" class="btn btn-sm btn-default" data-list-search-clear="pesquisa-empreendimentos">Limpar</button>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table id="tabela-empreendimentos" class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Título</th>
                            <th data-sorter="false">Construtora</th>
                            <th data-sorter="false">Anúncios</th>
                            <th data-sorter="false">Categoria</th>
                            <th data-sorter="false">Estágio</th>
                            <th data-sorter="false">Cidade</th>
                            <th data-sorter="false">Bairro</th>
                            <th data-sorter="false">Status</th>
                            <th data-sorter="false" class="actions text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($qItens)) : ?>
                        <?php foreach ($qItens as $rs) : ?>
                            <tr id="<?= (int) $rs->id; ?>">
                                <td>
                                    <a class="thumb-imovel-link" href="<?= e(HTTP_GESTOR . 'form/construtoras-empreendimentos.php?id=' . (int) $rs->id); ?>" title="Editar">
                                        <?php if (!empty($rs->thumb_arquivo)) : ?>
                                            <img class="thumb-imovel" src="<?= e(HTTP_UPLOADS_IMOVEIS . 'tb-' . $rs->thumb_arquivo); ?>" alt="<?= e($rs->titulo); ?>">
                                        <?php endif; ?>
                                        <strong><?= e($rs->titulo); ?></strong>
                                    </a>
                                </td>
                                <td><?= e($rs->construtora_nome ?? '-'); ?></td>
                                <td><span class="badge <?= (int) ($rs->total_anuncios ?? 0) === 0 ? 'badge-light' : ''; ?>"><?= (int) ($rs->total_anuncios ?? 0); ?></span></td>
                                <td><?= e(getImovelCategoria($rs->categoria)); ?></td>
                                <td><?= e(getImovelEstagioObra($rs->estagio_obra)); ?></td>
                                <td><?= e(get_cidade_nome($rs->cidade)); ?></td>
                                <td><?= e($rs->bairro); ?></td>
                                <td><?= get_status($rs->status); ?></td>
                                <td class="text-center">
                                    <a class="btn unlocked" href="<?= e(HTTP_GESTOR . 'form/construtoras-empreendimentos.php?id=' . (int) $rs->id); ?>" title="Editar">
                                        <img src="<?= e(ASSETS_GESTOR . 'img/edit.svg'); ?>" alt="Editar">
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr data-search-empty><td colspan="9" class="text-center">Nenhum empreendimento cadastrado para este corretor.</td></tr>
                    <?php endif; ?>
                    <tr data-search-no-results hidden><td colspan="9" class="text-center">Nenhum empreendimento encontrado para esta pesquisa.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>







        <div id="tab4" class="tab-pane <?= ($_GET['tab'] ?? '') === '4' ? 'active' : ''; ?> animation_bottom animated">
            <h3>Plantas / Anúncios</h3>

            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Ref.</th>
                            <th data-sorter="false">Título</th>
                            <th>Empreendimento</th>
                            <th data-sorter="false">Tipo</th>
                            <th data-sorter="false">Metragem</th>
                            <th data-sorter="false">Valor</th>
                            <th data-sorter="false" class="text-center">Planta</th>
                            <th data-sorter="false" class="text-center">Destaque</th>
                            <th data-sorter="false">Status</th>
                            <th data-sorter="false" class="actions text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($qAnuncios)) : ?>
                        <?php foreach ($qAnuncios as $rs) : ?>
                            <tr id="<?= (int) $rs->id; ?>">
                                <td><?= (int) ($rs->id ?? 0) ?: '-'; ?></td>
                                <td>
                                    <a class="thumb-imovel-link" href="<?= e(HTTP_GESTOR . 'form/imoveis.php?id=' . (int) $rs->id); ?>" title="Editar">
                                        <?php if (!empty($rs->thumb_arquivo)) : ?>
                                            <img class="thumb-imovel" src="<?= e(HTTP_UPLOADS_IMOVEIS . 'tb-' . $rs->thumb_arquivo); ?>" alt="<?= e($rs->titulo); ?>">
                                        <?php endif; ?>
                                        <strong><?= e($rs->titulo); ?></strong>
                                    </a>
                                </td>
                                <td><?= e($rs->empreendimento); ?></td>
                                <td><?= e($rs->planta_tipo ?: '-'); ?></td>
                                <td><?= e($rs->carac_metragem ? $rs->carac_metragem . ' m²' : '-'); ?></td>
                                <td>R$ <?= moeda($rs->preco ?: 0); ?></td>
                                <td class="text-center"><?= (int) ($rs->qtd_plantas ?? 0) > 0 ? '<span class="label label-success">Sim</span>' : '<span class="label label-default">Não</span>'; ?></td>
                                <td class="text-center"><?= (int) ($rs->destaque ?? 0) === 1 ? '<span class="label label-success">Sim</span>' : '<span class="label label-default">Não</span>'; ?></td>
                                <td><?= get_status($rs->status); ?></td>
                                <td class="text-center">
                                    <a class="btn unlocked" href="<?= e(HTTP_GESTOR . 'form/imoveis.php?id=' . (int) $rs->id); ?>" title="Editar">
                                        <img src="<?= e(ASSETS_GESTOR . 'img/edit.svg'); ?>" alt="Editar">
                                    </a>
                                    <a class="btn xbtn-xs xbtn-default" href="<?= e(HTTP . '/imovel/' . $rs->permalink . '/' . (int) $rs->id); ?>" target="_blank" rel="noopener" title="Ver no site">
                                        <img src="<?= e(ASSETS_GESTOR . 'img/external-link.svg'); ?>" alt="Ver no site">
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr><td colspan="10" class="text-center">Nenhum anúncio cadastrado para este corretor.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="tab5" class="tab-pane <?= ($_GET['tab'] ?? '') === '5' ? 'active' : ''; ?> animation_bottom animated">
            <h3><i class="fa fa-history"></i> Histórico</h3>
            <div class="mt20">
                <?php render_construtora_historico_timeline($qHistorico ?? []); ?>
            </div>

            <h3 class="mt40"><i class="fa fa-file-text-o"></i> Contratos</h3>
            <div class="table-responsive mt20">
                <table class="table table-striped table-hover">
                    <thead><tr><th>Contrato</th><th>Criado em</th><th>Aprovação</th><th>Aceite</th></tr></thead>
                    <tbody>
                    <?php if (!empty($qContratosConta)) : ?>
                        <?php foreach ($qContratosConta as $contratoConta) : ?>
                            <tr>
                                <td><?= e($contratoConta->titulo ?? 'Contrato'); ?></td>
                                <td><?= !empty($contratoConta->criado) ? e(data($contratoConta->criado, DATETIME_FORMAT)) : '-'; ?></td>
                                <td><?= (int) ($contratoConta->aprovado ?? 0) === 1 ? '<span class="label label-success">Aprovado</span>' : '<span class="label label-default">Pendente</span>'; ?></td>
                                <td><?= !empty($contratoConta->assinado_em) ? '<span class="label label-success">Aceito</span>' : '<span class="label label-default">Pendente</span>'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr><td colspan="4" class="text-center">Nenhum contrato gerado para esta conta.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>







        <div id="tab6" class="tab-pane <?= ($_GET['tab'] ?? '') === '6' ? 'active' : ''; ?> animation_bottom animated">
            <h3>Estatísticas</h3>
            <div class="row dashboard-admin-cards mt20">
                <?php
                get_card_dashboard((int) ($qContaEstatisticas->cards_exibidos_total ?? 0), 'Exibições de Cards', 'eye', 'blue', 3, '', ['featured' => true, 'hide_badge' => true]);
                get_card_dashboard((int) ($qContaEstatisticas->pagina_imovel_total ?? 0), 'Visualizações Página do Imóvel', 'building', 'green', 3, '', ['featured' => true, 'hide_badge' => true]);
                get_card_dashboard((int) ($qContaEstatisticas->cliques_total ?? 0), 'Cliques', 'mouse-pointer', 'yellow', 3, '', ['featured' => true, 'hide_badge' => true]);
                get_card_dashboard(number_format($ctrConta, 2, ',', '.') . '%', 'CTR %', 'line-chart', 'purple', 3, '', ['featured' => true, 'hide_badge' => true]);
                get_card_dashboard((int) ($qContaEstatisticas->propostas_total ?? 0), 'Propostas', 'envelope', 'red', 3, '', ['featured' => true, 'hide_badge' => true]);
                get_card_dashboard((int) ($qContaEstatisticas->perguntas_total ?? 0), 'Perguntas', 'question-circle', 'blue', 3, '', ['featured' => true, 'hide_badge' => true]);
                get_card_dashboard((int) ($qContaEstatisticas->simulacoes_total ?? 0), 'Simulações', 'usd', 'purple', 3, '', ['featured' => true, 'hide_badge' => true]);
                get_card_dashboard((int) ($qContaEstatisticas->leads_whatsapp_total ?? 0), 'Lead WhatsApp', 'comment', 'green', 3, '', ['featured' => true, 'hide_badge' => true]);
                ?>
            </div>

            <div class="row mt30">
                <div class="col-md-12">
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">Exibições de Cards por Mês (todos os imóveis)</h4>
                        </div>
                        <div class="panel-body">
                            <div class="chart-container" style="position: relative; height: 350px;">
                                <canvas id="chart-cards-mensal-construtora"></canvas>
                            </div>
                            <?php if (empty($dadosGraficoCardsMensalConta['labels'])) : ?>
                                <div class="alert alert-info mt10 mb0 text-center">Sem dados de exibição mensal para este corretor.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>








        <div id="tab7" class="tab-pane <?= ($_GET['tab'] ?? '') === '7' ? 'active' : ''; ?> animation_bottom animated">
            <h3><i class="fa fa-envelope"></i> Teste de Envio de E-mail</h3>
            <p class="help-block">Envie um e-mail de teste para verificar as configurações de SMTP.</p>
            <div class="row mt20">
                <div class="col-md-5">
                    <div class="panel panel-default">
                        <div class="panel-body">
                            <div class="form-group">
                                <label for="teste-email-conta-destino">E-mail de destino</label>
                                <input type="email" class="form-control input-lg" id="teste-email-conta-destino" value="<?= e($q->titular_email ?? $emailAtual); ?>">
                            </div>
                            <button type="button" class="btn btn-primary btn-lg" id="btn-teste-email-conta"><i class="fa fa-send"></i> Enviar Teste</button>
                            <span id="teste-email-conta-spinner" style="display:none; margin-left:10px;"><i class="fa fa-spinner fa-spin"></i> Enviando...</span>
                            <div id="teste-email-conta-resultado" class="mt20" style="display:none;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</form>

<script type="application/json" id="chart-cards-mensal-construtora-data"><?= json_encode($dadosGraficoCardsMensalConta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>

<?php if ($q) : ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var button = document.getElementById('btn-teste-email-conta');
    if (!button) return;
    button.addEventListener('click', function () {
        var email = document.getElementById('teste-email-conta-destino').value.trim();
        var spinner = document.getElementById('teste-email-conta-spinner');
        var resultado = document.getElementById('teste-email-conta-resultado');
        if (!email) {
            Swal.fire({icon: 'warning', title: 'Atenção', text: 'Informe um e-mail de destino.'});
            return;
        }
        button.disabled = true;
        spinner.style.display = 'inline-block';
        resultado.style.display = 'none';
        $.post(HTTP_GESTOR + 'ajax/ajax-teste-email-anunciante.php', {id_conta: <?= (int) $q->id; ?>, email: email}, function (response) {
            var sucesso = response && response.status === '1';
            resultado.className = 'mt20 alert ' + (sucesso ? 'alert-success' : 'alert-danger');
            resultado.innerHTML = response && response.message ? response.message : 'Resposta inválida.';
            resultado.style.display = 'block';
        }, 'json').fail(function () {
            resultado.className = 'mt20 alert alert-danger';
            resultado.textContent = 'Não foi possível comunicar com o servidor.';
            resultado.style.display = 'block';
        }).always(function () {
            button.disabled = false;
            spinner.style.display = 'none';
        });
    });
});
</script>
<?php endif; ?>

<?php get_footer_gestor(); ?>
