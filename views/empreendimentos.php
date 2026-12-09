<?php

add_style([
    'css/swiper-bundle.min.css',
]);

add_javascript([
    'swiper-bundle.min.js',
    'slide-section-imoveis.js', 
]);

$quantidadeEmpreendimentos = count($qEmpreendimentos ?? []);
$nomeEmpreendimentoFiltro  = trim((string) ($_GET['nome_empreendimento'] ?? ''));
$idConstrutoraFiltro       = trim((string) ($_GET['id_construtora'] ?? ''));
$cidadeFiltro              = trim((string) ($_GET['cidade'] ?? ''));
$nomeConstrutoraFiltro     = '';
$nomeCidadeFiltro          = '';

foreach ($qConstrutoras ?? [] as $construtora) {
    if ((string) ($construtora->filtro_id ?? '') === $idConstrutoraFiltro) {
        $nomeConstrutoraFiltro = trim((string) ($construtora->nome_fantasia ?? ''));
        break;
    }
}

foreach ($qCidades ?? [] as $cidade) {
    if ((string) ($cidade->cidade_id ?? '') === $cidadeFiltro) {
        $nomeCidadeFiltro = trim((string) ($cidade->cidade_nome ?? ''));
        break;
    }
}

$textoResultadoEmpreendimentos = $quantidadeEmpreendimentos . ' empreendimento' . ($quantidadeEmpreendimentos === 1 ? '' : 's');

if ($nomeEmpreendimentoFiltro !== '') {
    $textoResultadoEmpreendimentos .= ' para "' . e($nomeEmpreendimentoFiltro) . '"';
}

if ($nomeConstrutoraFiltro !== '') {
    $textoResultadoEmpreendimentos .= $nomeEmpreendimentoFiltro !== '' ? ' da construtora ' : ' da ';
    $textoResultadoEmpreendimentos .= e($nomeConstrutoraFiltro);
}

if ($nomeCidadeFiltro !== '') {
    $textoResultadoEmpreendimentos .= ' na cidade de ' . e($nomeCidadeFiltro);
}


get_header();
?>

<section class="section-imoveis pt30 pb60 marginTopHead">
    <div class="wrap is-relative pt10">

        <div class="line-top"></div>

        <h1 class="mt20 mt30-mobile mb15-mobile">Empreendimentos</h1>

        <div class="columns is-vcentered">
            <div class="column is-6">
	            <p class="mb0">Lista de empreendimentos em Itajaí e região.</p>
            </div>

            <div class="column is-6 has-text-right has-text-left-mobile pt0-mobile">
	            <p class="color-primary"><strong><?= $textoResultadoEmpreendimentos; ?></strong></p>
            </div>
        </div>


        <form method="GET" action="<?= e(route('empreendimentos')); ?>" class="bg-ll-gray pd20 radius-md mt20">
            <div class="columns is-vcentered is-multiline">
                <div class="column is-4-widescreen is-4-desktop is-6-tablet is-12-mobile">
                    <label for="nome-empreendimento" class="sr-only">Nome do empreendimento</label>
                    <input
                        type="text"
                        id="nome-empreendimento"
                        name="nome_empreendimento"
                        class="input bg-white"
                        placeholder="Nome do empreendimento"
                        value="<?= e($_GET['nome_empreendimento'] ?? ''); ?>"
                    />
                </div>

                <div class="column is-4-widescreen is-4-desktop is-6-tablet is-12-mobile">
                    <label for="id-construtora" class="sr-only">Construtora</label>
                    <div class="select is-fullwidth">
                        <select id="id-construtora" name="id_construtora" class="input bg-white">
                            <option value="">Todas as construtoras</option>
                            <?php foreach ($qConstrutoras ?? [] as $construtora) : ?>
                                <option value="<?= e($construtora->filtro_id); ?>" <?= ((string) ($construtora->filtro_id ?? '') === $idConstrutoraFiltro) ? 'selected' : ''; ?>><?= e($construtora->nome_fantasia); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="column is-2-widescreen is-2-desktop is-6-tablet is-12-mobile">
                    <label for="cidade" class="sr-only">Cidade</label>
                    <div class="select is-fullwidth">
                        <select id="cidade" name="cidade" class="input bg-white">
                            <option value="">Todas as cidades</option>
                            <?php foreach ($qCidades ?? [] as $cidade) : ?>
                                <option value="<?= e($cidade->cidade_id); ?>" <?= ((string) ($cidade->cidade_id ?? '') === $cidadeFiltro) ? 'selected' : ''; ?>><?= e($cidade->cidade_nome); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="column is-2-widescreen is-2-desktop is-12-tablet is-12-mobile">
                    <?php
                    renderBtn([
                        'elm'   => 'button',
                        'text'  => 'Filtrar',
                        'icon'  => 'search',
                        'class' => 'is-primary mt0 mb0 w100',
                        'attrs' => [
                            'type' => 'submit',
                        ],
                    ]);
                    ?>
                </div>
            </div>
        </form>

        

        <div class="columns is-mobile is-multiline is-variable is-2 mt30">
	        <?php if (!empty($qEmpreendimentos)) : ?>
	            <?php foreach ($qEmpreendimentos as $rs) include SECTIONS . 'card-empreendimento.php'; ?>
        <?php else : ?>
            <div class="column is-12">
                <p class="color-d-gray">Nenhum empreendimento encontrado com os filtros informados.</p>
            </div>
        <?php endif; ?>
        </div>

    </div>
</section>


<?php get_footer(); ?>