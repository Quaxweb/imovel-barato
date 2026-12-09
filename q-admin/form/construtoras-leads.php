<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;

# HEADERS
$_header['titulo'] = ($id ? 'Visualizar' : 'Novo') . ' Lead de Construtora';

get_header_gestor();
get_barra_header();
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
    <div id="buttons">
        <div class="pull-left">
            <?php
            if (!empty($q)) btn_delete_form($id);
            ?>
        </div>
        <div class="pull-right">
            <?php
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

                <div class="row mt40">
                    <div class="form-group col-md-3">
                        <label for="">Criado em</label>
                        <h4><strong><?php echo data($q->criado ?? ''); ?></strong> </h4>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="">Origem</label>
                        <h4><strong><?php echo e(ucfirst((string) ($q->origem ?? '-'))); ?></strong> </h4>
                    </div>
                </div>

                <div class="row mt40">
                    <div class="form-group col-md-5"><?php get_input_text('construtora', 'Construtora', ($q->nome_fantasia ?? '') ?: ($q->razao_social ?? ''), '', '', '', true); ?></div>
                    <div class="form-group col-md-3"><?php get_input_text('id_construtora', 'ID Construtora', $q->id_construtora ?? '', '', '', '', true); ?></div>
                    
                    <div class="form-group col-md-5"><?php get_input_text('titulo', 'Nome', $q->titulo ?? '', '', '', '', true); ?></div>
                    <div class="form-group col-md-5"><?php get_input_text('email', 'E-mail', $q->email ?? '', '', '', '', true); ?></div>

                    <div class="form-group col-md-2"><?php get_input_text('telefone', 'Telefone', $q->telefone ?? '', '', '', '', true); ?></div>
                    
                    <div class="form-group col-md-8"><?php get_input_text('anuncio', 'Anúncio', $q->anuncio ?? '', '', '', '', true); ?></div>
                    <div class="form-group col-md-2"><?php get_input_text('id_imovel', 'Ref.', $q->id_imovel ?? '', '', '', '', true); ?></div>
                    <div class="form-group col-md-2"><?php get_input_text('preco', 'Preço', isset($q->preco) ? 'R$ '. moeda($q->preco) : '', '', '', '', true); ?></div>

                    <div class="form-group col-md-12"><?php get_input_text('page_url', 'URL da Página', $q->page_url ?? '', '', '', '', true); ?></div>
                </div>

                <div class="row">
                    <div class="form-group col-md-12"><?php get_input_textarea('mensagem', 'Mensagem', $q->mensagem, '', '', '', true, 6); ?></div>
                </div>

                <hr>

                <input type="hidden" name="id" value="<?php echo ($id ? $id : false); ?>" />
                <input type="hidden" name="action" value="<?php echo ($id ? 'alterar' : 'adicionar'); ?>" />
            </fieldset>
        </div>
    </div>
</form>

<?php get_footer_gestor(); ?>
