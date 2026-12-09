<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;

$_header['titulo'] = ($id ? 'Editar' : 'Novo') . ' Faq';

get_header_gestor();
get_barra_header();
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
    <div id="buttons">
        <div class="pull-left">
            <?php
            btn_save();
            if (!empty($q)) btn_delete_form($id);
            ?>
        </div>
        <div class="pull-right">
            <?php
            btn_add();
            btn_back();
            ?>
        </div>
    </div>

    <ul id="tab-nav" class="nav nav-tabs">
        <?php get_tab_item('1', 'Geral'); ?>
    </ul>

    <div class="tab-content">
        <div id="tab1" class="tab-pane <?= ($_GET['tab'] == '' ? 'active' : ''); ?> animation_bottom animated">
            <fieldset>
                <br>
                <div class="row">
                    <div class="form-group col-md-2"><?php get_checkbox_switch('status', 'Status', $q->status); ?></div>
                </div>

                <div class="row mt20">
                    <div class="form-group col-md-8"><?php get_input_text('titulo', 'Titulo', $q->titulo, 'required'); ?></div>

                    <div class="form-group col-md-4">
                        <label for="categoria">Categoria</label>
                        <select class="form-control input-sm" name="categoria" id="categoria" required>
                            <option value="">Selecione</option>
                            <?php echo getFaqCategoriasOptions(($q ? $q->categoria : ($_POST['categoria'] ?? '')), 'option'); ?>
                        </select>
                    </div>
                </div>

                <div class="row mt20">
                    <div class="form-group col-md-12">
                        <label>Resposta</label>
                        <textarea name="resposta" class="form-control" rows="8" required><?php echo stripslashes(($q ? $q->resposta : ($_POST['resposta'] ?? ''))); ?></textarea>
                    </div>
                </div>

                <hr>

                <input type="hidden" name="id" value="<?php echo $id ?? ''; ?>" />
                <input type="hidden" name="action" value="<?php echo $id ? 'alterar' : 'adicionar'; ?>" />
            </fieldset>
        </div>
    </div>
</form>

<?php get_footer_gestor(); ?>
