<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_cliente_perfil'])) {
    $_SESSION['csrf_cliente_perfil'] = bin2hex(random_bytes(32));
}


$csrfClientePerfil  = $_SESSION['csrf_cliente_perfil'];
$qConstrutora       = is_object($qConstrutora ?? null) ? $qConstrutora : (object) [];
$ehAnunciante       = !empty($cliente->is_anunciante);
$isCorretor         = !empty($isCorretor);

add_style([
    'css/dashboard.min.css',
]);

add_javascript([
    'page-cliente-perfil.js',
]);

$_SEO['title'] = $_SEO['page-title'] . ' - ' . TITLE_SHORT;

get_header();
?>

<div class="page-dashboard">

    <?php include INCLUDES . 'dashboard-sidebar.php'; ?>

    <main class="dashboard-main">

        <div class="dashboard-page-header">
            <h1>Meus Dados</h1>
            <p>Atualize seus dados cadastrais e senha em abas separadas.</p>
        </div>

        <div class="dashboard-form">

            <!-- TABS NAV -->
            <div class="dashboard-tabs mb30 fs-16">
                <a href="#tab-geral" class="dashboard-tab is-active" data-tab="tab-geral">Geral</a>
                <a href="#tab-senha" class="dashboard-tab" data-tab="tab-senha">Senha</a>
            </div>

            <div id="perfil-notification-box" class="notification waypoint animation_bottom is-hidden mb30" role="alert" aria-live="polite">
                <div class="perfil-notification-box__content fs-16"></div>
            </div>



            <div class="dashboard-card">

                <div id="tab-geral" class="dashboard-tab-content is-active waypoint animation_bottom">
                    <form id="form-perfil-geral" class="dashboard-form" method="POST" action="" enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfClientePerfil); ?>" />
                        <input type="hidden" name="form_tipo"  value="geral" />

                        <div class="card-body">
                            
                        <?php if (!$ehAnunciante) : ?>

                            <div class="columns is-multiline is-mobile">
                                <div class="column is-6">
                                    <h3 class="subtitle">Dados do usuário</h3>
                                </div>
                                <div class="column is-6 has-text-right"> * Campos obrigatórios </div>
                            </div>

                            <div class="columns is-multiline">
                                <div class="column is-12">
                                    <div class="form-group">
                                        <?php render_input_text('nome', 'Nome Completo', $cliente->nome, 'required', null, 'Digite seu nome completo'); ?>
                                    </div>
                                </div>

                                <div class="column is-6">
                                    <div class="form-group">
                                        <?php render_input_text('celular', 'Telefone / Celular', $cliente->celular, null, 'telefone', '(47) 99999-9999'); ?>
                                    </div>
                                </div>

                                <div class="column is-6">
                                    <div class="form-group">
                                        <?php render_input_text('email', 'E-mail (Seu login)', $cliente->email, null, 'is-disabled', null, true); ?>
                                    </div>
                                </div>
                            </div>

                        <?php else : ?>

                            <div class="columns is-multiline is-mobile mb0">
                                <div class="column is-6">
                                    <h3 class="subtitle mb20"><?= $isCorretor ? 'Dados do corretor' : 'Dados da construtora'; ?></h3>
                                </div>
                                <div class="column is-6 has-text-right mt10 fs-12 color-primary"> * Campos obrigatórios </div>
                            </div>

                            

                            <div class="columns is-multiline">
                                <?php if ($isCorretor) : ?>
                                    <div class="column is-12">
                                        <div class="form-group"> <?php render_input_text('nome_responsavel', 'Nome', $qConstrutora->nome_responsavel ?? '', 'required', null, 'Digite seu nome'); ?> </div>
                                    </div>
                                <?php endif; ?>

                                <div class="column is-6">
                                    <div class="form-group"> <?php render_input_text('razao_social', 'Razão Social', $qConstrutora->razao_social ?? '', 'required', 'is-disabled', null, true); ?> </div>
                                </div>

                                <div class="column is-6">
                                    <div class="form-group"> <?php render_input_text('nome_fantasia', 'Nome Fantasia', $qConstrutora->nome_fantasia ?? '', 'required', 'is-disabled', null, true); ?> </div>
                                </div>

                                <div class="column is-6">
                                    <div class="form-group"> <?php render_input_text('cnpj', 'CNPJ', formata_cpf_cnpj(only_number((string) ($qConstrutora->cnpj ?? '')), true), 'required', 'is-disabled', null, true); ?> </div>
                                </div>

                                <?php if ($isCorretor) : ?>
                                    <div class="column is-6">
                                        <div class="form-group"> <?php render_input_text('creci', 'CRECI', $qConstrutora->creci ?? '', null, null, 'Ex.: 12345-F'); ?> </div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!$isCorretor) : ?>
                                    <div class="column is-6">
                                        <div class="form-group"> <?php render_input_text('nome_responsavel', 'Nome do responsável', $qConstrutora->nome_responsavel ?? '', 'required', null, 'Digite o nome do responsável'); ?> </div>
                                    </div>
                                <?php endif; ?>

                                <div class="column is-6">
                                    <div class="form-group"> <?php render_input_text('email', 'E-mail (Seu login)', $cliente->email, 'required', 'is-disabled', null, true); ?> </div>
                                </div>

                                <div class="column is-6">
                                    <div class="form-group"> <?php render_input_text('celular', 'Telefone / Celular', $qConstrutora->celular ?? '', 'required', 'telefone', '(47) 99999-9999'); ?> </div>
                                </div>

                                <?php if (!$isCorretor) : ?>
                                    <div class="column is-6">
                                        <div class="form-group"> <?php render_input_text('email_propostas', 'E-mail propostas', $qConstrutora->email_propostas ?? '', null, null, 'propostas@empresa.com.br'); ?> </div>
                                    </div>

                                    <div class="column is-6">
                                        <div class="form-group"> <?php render_input_text('email_cobranca', 'E-mail cobrança', $qConstrutora->email_cobranca ?? '', null, null, 'cobranca@empresa.com.br'); ?> </div>
                                    </div>
                                <?php endif; ?>

                            </div>
                        <?php endif; ?>


                        <?php if ($ehAnunciante) : ?>
                            <div>
                                <h3 class="subtitle mt20">Endereço</h3>

                                <div class="columns is-multiline">

                                    <div class="column is-2 pb5-mobile">
                                        <div class="form-group form-group-loading is-relative">
                                            <?php render_input_text('cep', 'Cep', $qConstrutora->cep ?? '', 'required', null, '00000-000'); ?>
                                            <span class="field-error-msg">Campo obrigatório</span>
                                            <span id="cep-spinner" class="cep-spinner">Buscando...</span>
                                        </div>
                                    </div>

                                    <div class="column is-2 is-hidden-mobile"></div>

                                    <div class="column is-8">
                                        <a href="http://www.buscacep.correios.com.br/" target="_blank" class="color-primary"><p class="mt40 mt0-mobile fs-14">Não sabe o CEP?</p></a>
                                    </div>


                                    <div class="column is-4">
                                        <div class="form-group">
                                            <label for="select-uf" class="label">Estado <span>*</span></label>
                                            <div class="select is-fullwidth">
                                                <select id="select-uf" name="uf" class="input">
                                                    <option value="">Selecione</option>
                                                    <?= get_estado($qConstrutora->uf ?? null, false); ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="column is-4">
                                        <div class="form-group">
                                            <label for="select-cidade" class="label">Cidade <span>*</span></label>
                                            <div class="select is-fullwidth">
                                                <select id="select-cidade" name="cidade" class="input">
                                                    <option value="">Selecione a cidade</option>
                                                    <?php if (!empty($qConstrutora->uf)) echo get_cidades($qConstrutora->uf, $qConstrutora->cidade ?? null, false); ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="column is-4">
                                        <div class="form-group"> <?php render_input_text('bairro', 'Bairro', $qConstrutora->bairro ?? '', 'required', null, 'Bairro'); ?> </div>
                                    </div>


                                    <div class="column is-8">
                                        <div class="form-group"> <?php render_input_text('endereco', 'Endereço', $qConstrutora->endereco ?? '', 'required', null, 'Rua, avenida, travessa...'); ?> </div>
                                    </div>

                                    <div class="column is-4">
                                        <div class="form-group"> <?php render_input_text('numero', 'Número', $qConstrutora->numero ?? '', 'required', null, 'Nº'); ?> </div>
                                    </div>

                                    

                                    

                                    

                                    <div class="column is-4">
                                        <div class="form-group"> <?php render_input_text('complemento', 'Complemento', $qConstrutora->complemento ?? '', null, null, 'Bloco, sala, andar...'); ?> </div>
                                    </div>
                                </div>

                                
                                <!-- LOGO -->

                                <div class="columns is-multiline mt20 mb0">
                                    <div class="column is-6">
                                        <div class="form-group">
                                            <label for="input-logotipo" class="label">Logotipo <small class="color-d-gray">(Alterar)</small></label>
                                            <input type="file" id="input-logotipo" name="logotipo" class="input fs-12" accept="image/*" />

                                            <div id="logo-preview" class="mt10"></div>
                                        </div>
                                    </div>

                                    <div class="column is-6" id="logo-atual-wrapper">
                                        <?php if (!empty($qConstrutora->logotipo)) : ?>
                                        <label class="label">Logo atual</label>
                                        <div class="box-logo has-text-centered">
                                            <?= getImg($qConstrutora->logotipo, $qConstrutora->nome_fantasia ?? 'Logo da construtora', 'logo-construtora', HTTP_UPLOADS_IMG, ROOT_UPLOADS_IMG, null, null, null, true); ?>
                                        </div>

                                        <div class="has-text-right">
                                            <button type="button" class="btn button is-small mt20 mb0 is-light js-remove-logo">
                                                <i class="fa fa-trash-o mr5"></i> Excluir Logo
                                            </button>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="form-group mb20">
                                    <?php render_input_text('site', 'Site', $qConstrutora->site ?? '', null, null, 'Digite o endereço do site'); ?>
                                </div>

                                <div class="form-group mb20">
                                    <?php render_input_textarea('descricao', $isCorretor ? 'Sobre o corretor' : 'Sobre a construtora', $qConstrutora->descricao ?? '', null, null, $isCorretor ? 'Apresente seu perfil profissional de forma resumida.' : 'Apresente sua construtora de forma resumida.', null, 6); ?>
                                </div>
                            </div>
                        <?php endif; ?>

                            <div class="form-actions">
                                <button type="submit" class="button btn is-big w100 mt0 mb0 is-primary">
                                    <i class="fa fa-save mr5"></i> Salvar Dados
                                </button>
                            </div>
                        </div>
                    </form>
                </div>






                <div id="tab-senha" class="dashboard-tab-content waypoint animation_bottom">
                    <form id="form-perfil-senha" class="dashboard-form" method="POST" action="" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfClientePerfil); ?>" />
                        <input type="hidden" name="form_tipo" value="senha" />

                        <div class="card-body">
                            <h3 class="subtitle">Alterar Senha</h3>
                            <p class="fs-14 mb20 color-d-gray">Preencha os campos abaixo para alterar a senha de acesso.</p>

                            <div class="form-group mb20">
                                <label for="input-senha-atual" class="label">Senha Atual</label>
                                <div class="password-field">
                                    <input type="password" id="input-senha-atual" name="senha_atual" class="input password-field__input" placeholder="Digite sua senha atual" />

                                    <button class="password-field__toggle js-password-toggle" data-target="#input-senha-atual" aria-label="Mostrar senha" title="Mostrar senha">
                                        <i class="fa fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="columns">
                                <div class="column is-6">
                                    <div class="form-group">
                                        <label for="input-nova-senha" class="label">Nova Senha</label>
                                        <div class="password-field">
                                            <input type="password" id="input-nova-senha" name="nova_senha" class="input password-field__input" placeholder="Digite uma nova senha" autocomplete="new-password" />

                                            <button class="password-field__toggle js-password-toggle" data-target="#input-nova-senha" aria-label="Mostrar senha" title="Mostrar senha">
                                                <i class="fa fa-eye" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <small class="fs-12 color-d-gray">Mínimo 8 caracteres.</small>
                                    </div>
                                </div>

                                <div class="column is-6">
                                    <div class="form-group">
                                        <label for="input-confirmar-senha" class="label">Confirmar Nova Senha</label>
                                        <div class="password-field">
                                            <input type="password" id="input-confirmar-senha" name="confirmar_nova_senha" class="input password-field__input" placeholder="Confirme sua nova senha" autocomplete="new-password" />
                                            
                                            <button class="password-field__toggle js-password-toggle" data-target="#input-confirmar-senha" aria-label="Mostrar senha" title="Mostrar senha">
                                                <i class="fa fa-eye" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="button btn w100 mt0 mb0 is-primary">
                                    <i class="fa fa-lock mr5"></i> Alterar Senha
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </main>

</div>
<?php get_footer(); ?>