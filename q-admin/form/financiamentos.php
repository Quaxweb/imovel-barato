<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;

# HEADERS
$_header['titulo'] = ($id ? 'Visualizar' : 'Novo') . ' Financiamento - Leads';

get_header_gestor();
get_barra_header();
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
    <div id="buttons">
        <div class="pull-left">
            <?php if (!empty($q)) btn_delete_form($id); ?>
        </div>
        <div class="pull-right">
            <?php btn_back(); ?>
        </div>
    </div>

    <ul id="tab-nav" class="nav nav-tabs">
        <?php get_tab_item('1', 'Geral'); ?>
    </ul>

    <div class="tab-content">
        <div id="tab1" class="tab-pane <?= ($_GET['tab'] == '' ? 'active' : ''); ?> animation_bottom animated">
            <fieldset>

                <div class="row mt40">
                    <div class="form-group col-md-4">
                        <h4> Criado em <strong><?php echo data($q->criado); ?></strong> </h4>
                    </div>
                </div>

                <div class="row mt30">
                    <div class="form-group col-md-4"><?php get_input_text('nome', 'Nome', $q->nome ?? '', '', '', '', true); ?></div>
                    <div class="form-group col-md-4"><?php get_input_text('email', 'E-mail', $q->email ?? '', '', '', '', true); ?></div>
                    <div class="form-group col-md-4"><?php get_input_text('telefone', 'WhatsApp', $q->telefone ?? '', '', '', '', true); ?></div>

                    <div class="form-group col-md-3"><?php get_input_text('valor_imovel', 'Valor do Imovel', 'R$ ' . moeda($q->valor_imovel ?? 0, 0), '', '', '', true); ?></div>
                    <div class="form-group col-md-3"><?php get_input_text('valor_entrada', 'Valor da Entrada', 'R$ ' . moeda($q->valor_entrada ?? 0, 0), '', '', '', true); ?></div>
                    <div class="form-group col-md-3"><?php get_input_text('valor_fgts', 'Valor do FGTS', 'R$ ' . moeda($q->valor_fgts ?? 0, 0), '', '', '', true); ?></div>
                    <div class="form-group col-md-3"><?php get_input_text('quantidades_parcelas', 'Quantidade de Anos', (string) ($q->quantidades_parcelas ?? ''), '', '', '', true); ?></div>

                    <div class="form-group col-md-3"><?php get_input_text('data_nascimento', 'Data de Nascimento', !empty($q->data_nascimento) ? data($q->data_nascimento, 'd/m/Y') : '', '', '', '', true); ?></div>
                    <div class="form-group col-md-3"><?php get_input_text('cpf', 'CPF', $q->cpf ?? '', '', '', '', true); ?></div>
                    <div class="form-group col-md-3"><?php get_input_text('renda_mensal', 'Renda Mensal', 'R$ ' . moeda($q->renda_mensal ?? 0, 0), '', '', '', true); ?></div>
                    <div class="form-group col-md-3"><?php get_input_text('cidade', 'Cidade', $q->cidade ?? '', '', '', '', true); ?></div>
                </div>

                <hr>

                <input type="hidden" name="id" value="<?php echo ($id ? $id : false); ?>" />
                <input type="hidden" name="action" value="<?php echo ($id ? 'alterar' : 'adicionar'); ?>" />
            </fieldset>
        </div>
    </div>
</form>

<?php get_footer_gestor(); ?>
