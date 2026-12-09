<?php

require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require_once GESTOR_CLASS . 'imageUploadComponent.php';

$_header['titulo'] = ($q ? 'Editar' : 'Nova') . ' Construtora de Corretor';

get_header_gestor();
get_barra_header();
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
    <div id="buttons">
        <div class="pull-left">
            <?php btn_save(); ?>
        </div>
        <div class="pull-right">
            <?php if ($idConta > 0) : ?>
                <a class="btn btn-sm btn-primary" href="<?= e(HTTP_GESTOR . 'form/corretores-construtoras.php?id_conta=' . $idConta); ?>">
                    <span class="fa fa-plus"></span> Adicionar Novo
                </a>
                <a class="btn btn-sm btn-default" href="<?= e(HTTP_GESTOR . 'form/anunciante-contas.php?id=' . $idConta . '&tab=2'); ?>">
                    <span class="fa fa-chevron-left"></span> Voltar
                </a>
            <?php else : ?>
                <?php btn_back(); ?>
            <?php endif; ?>
        </div>
    </div>

    <ul id="tab-nav" class="nav nav-tabs">
        <?php get_tab_item('1', 'Geral'); ?>
    </ul>

    <div class="tab-content">
        <div id="tab1" class="tab-pane active animation_bottom animated">
            <fieldset>
                <h3 class="mt40">Informações da Construtora</h3>

                <div class="row">
                    <div class="form-group col-md-2">
                        <?php get_checkbox_switch('status', 'Status', $q->status ?? null); ?>
                    </div>
                </div>

                <div class="row mt20">
                    <div class="form-group col-md-7">
                        <?php get_input_text('nome', 'Nome', $q->nome ?? ($_POST['nome'] ?? ''), 'required'); ?>
                    </div>
                    <div class="form-group col-md-5">
                        <label for="permalink">Permalink</label>
                        <input class="form-control input-sm" type="text" id="permalink" value="<?= e($permalinkAtual); ?>" readonly>
                        <p class="help-block">Gerado automaticamente e ajustado caso já exista.</p>
                    </div>
                </div>


                <div class="row mt20">
                    <div class="form-group col-md-7">
                        <?php get_input_textarea('descricao', 'Descrição', $q->descricao ?? ($_POST['descricao'] ?? ''), null, 'form-control input-sm', null, null, 8); ?>
                    </div>
                    <div class="form-group col-md-5">
                        <div class="well">
                            <?php
                            $imgUpload = new ImageUploadComponent('logotipo', 'Logotipo', $q->logotipo ?? '');
                            $imgUpload->setObs('A imagem será redimensionada para no máximo 400px de largura.');
                            $imgUpload->setWidthHtml(400);
                            $imgUpload->render();
                            ?>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="id" value="<?= (int) $id; ?>">
                <input type="hidden" name="id_conta" value="<?= (int) $idConta; ?>">
                <input type="hidden" name="action" value="<?= $id > 0 ? 'alterar' : 'adicionar'; ?>">
            </fieldset>
        </div>
    </div>
</form>

<?php get_footer_gestor(); ?>