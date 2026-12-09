<?php

require_once __DIR__ . '/../../app/config.php';
require_once APP_CONTROLLERS . 'ImoveisController.php';

use App\Controllers\ImoveisController;


# VERIFICAR SE EXISTEM BUSCAS RECENTES (COOKIES)
$recentSearches   = ImoveisController::getRecentSearches();
$isRecentSearches = !empty($recentSearches);

# SE HOUVER BUSCAS RECENTES, USAR ELAS; SE NÃO, BUSCAR HISTÓRICO POPULAR
if ($isRecentSearches) {
    // Formatar buscas recentes para o mesmo formato do histórico
    $locations_most_search = array_map(function($search) {
        
        $nomeCidade = get_nome_cidade_by_slug($search['cidade'], $search['estado']);
        
        $formatted = [
            'type'   => $search['type'],
            'estado' => $search['estado'],
            'cidade' => $nomeCidade,
        ];

        switch ($search['type']) {
            case 'cidade':
                $formatted['text']       = $nomeCidade;
                $formatted['label']      = 'Cidade - ' . $search['estado'];
                $formatted['label_full'] = $nomeCidade . ' - ' . $search['estado'];
            break;

            case 'bairro':
                $nomeBairro = ucwords(str_replace('-', ' ', $search['bairro']));
                $formatted['text']       = $nomeBairro;
                $formatted['label']      = 'Bairro, ' . $nomeCidade . ' - ' . $search['estado'];
                $formatted['label_full'] = $nomeBairro . ', ' . $nomeCidade . ' - ' . $search['estado'];
                $formatted['bairro']     = $nomeBairro;
            break;

            case 'rua':
                $nomeRua = ucwords(str_replace('-', ' ', $search['rua']));
                $formatted['text']       = $nomeRua;
                $formatted['label']      = $nomeCidade . ' - ' . $search['estado'];
                $formatted['label_full'] = $nomeRua . ', ' . $nomeCidade . ' - ' . $search['estado'];
                $formatted['rua']        = $nomeRua;
                if (!empty($search['bairro'])) {
                    $formatted['bairro'] = ucwords(str_replace('-', ' ', $search['bairro']));
                }
            break;
        }

        return $formatted;
    }, $recentSearches);
    
    $listTitle = 'Buscas recentes';
} else {
    $locations_most_search = ImoveisController::getSearchHistory(10);
    $listTitle = 'Regiões mais buscadas';
}

if (empty($locations_most_search)) {
    return;
}


$icon_city = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true"><path d="M240 207.98316h-8.00586v-104a16.01833 16.01833 0 0 0-16-16h-64v-48a16.01833 16.01833 0 0 0-16-16h-96a16.01833 16.01833 0 0 0-16 16v168H16a8 8 0 0 0 0 16H240a8 8 0 0 0 0-16Zm-24.00586-104v104h-64v-104Zm-176-64h96v168h-96Zm16 32a8.00008 8.00008 0 0 1 8-8h32a8 8 0 1 1 0 16h-32A8.00009 8.00009 0 0 1 55.99414 71.98316Zm64 64a8.00009 8.00009 0 0 1-8 8h-32a8 8 0 0 1 0-16h32A8.00008 8.00008 0 0 1 119.99414 135.98316Zm-16 40a8.00009 8.00009 0 0 1-8 8h-32a8 8 0 0 1 0-16h32A8.00008 8.00008 0 0 1 103.99414 175.98316Zm96 0a8.00009 8.00009 0 0 1-8 8h-16a8 8 0 0 1 0-16h16A8.00008 8.00008 0 0 1 199.99414 175.98316Zm-32-40a8.00008 8.00008 0 0 1 8-8h16a8 8 0 1 1 0 16h-16A8.00009 8.00009 0 0 1 167.99414 135.98316Z"/></svg>';


$icon_neighborhood = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true"><path d="M239.9707 208h-16V115.53882A16.03729 16.03729 0 0 0 218.73437 103.7L138.72754 30.96484a15.93607 15.93607 0 0 0-21.52637.001L37.207 103.7a16.034 16.034 0 0 0-5.23633 11.83862V208h-16a8 8 0 1 0 0 16h224a8 8 0 0 0 0-16Zm-192-92.46167 79.99414-72.73462 80.00586 72.73511V208H159.96484V159.9917a16.01817 16.01817 0 0 0-16-16h-32a16.01818 16.01818 0 0 0-16 16V208H47.9707ZM143.96484 208h-32V159.9917h32Z"/></svg>';


$icon_street = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true"><path d="M208 136H136V120h48a16.01833 16.01833 0 0 0 16-16V64a16.01833 16.01833 0 0 0-16-16H136V31.99512a8 8 0 1 0-16 0V48H72A16.01833 16.01833 0 0 0 56 64v40a16.01833 16.01833 0 0 0 16 16h48v16H48a16.01833 16.01833 0 0 0-16 16v40a16.01833 16.01833 0 0 0 16 16h72v15.99512a8 8 0 0 0 16 0V208h72a16.01833 16.01833 0 0 0 16-16V152A16.01833 16.01833 0 0 0 208 136ZM72 64H184l.01025 39.99951L184 104H128.09668c-.03253-.00037-.064-.00488-.09668-.00488s-.06415.00451-.09668.00488H72ZM208 192H128.09668c-.03253-.00037-.064-.00488-.09668-.00488s-.06415.00451-.09668.00488H48V152H208l.01025 39.99951Z"/></svg>';


$icon_clock = '<svg fill="currentColor" width="24" height="24" viewBox="0 0 256 256" xmlns="http://www.w3.org/2000/svg">
<g>
    <path d="M128 72a8 8 0 0 0-8 8v48a8 8 0 0 0 4 6.93l41.57 24a8 8 0 1 0 8-13.86L136 123.38V80a8 8 0 0 0-8-8Z"/>
    <path d="M195.88 60.12a96.1 96.1 0 0 0-135.76 0L39.83 80.4V59.72a8 8 0 1 0-16 0v40a8 8 0 0 0 8 8h40a8 8 0 0 0 0-16H51.15l20.28-20.29a80 80 0 1 1 0 113.14 8 8 0 1 0-11.31 11.31 96 96 0 0 0 135.76-135.76Z"/>
</g>
</svg>';








# SET ICONS
$icons = [
    'cidade'  => $icon_city,
    'bairro'  => $icon_neighborhood,
    'rua'     => $icon_street,
    'default' => $icon_city,
];

echo '<li class="is-pointer-off">' . e($listTitle) . '</li>';


# RENDER LIST
$cidadesAdicionadas = []; // Array para rastrear cidades já adicionadas

foreach ($locations_most_search as $index => $item) {

    // Se não for busca recente e for tipo cidade, verificar duplicatas
    if (!$isRecentSearches && $item['type'] === 'cidade') {
        $chaveCidade = strtolower($item['cidade']) . '-' . strtolower($item['estado']);
        
        // Se esta cidade já foi adicionada, pular para a próxima
        if (in_array($chaveCidade, $cidadesAdicionadas)) {
            continue;
        }
        
        // Adicionar cidade ao array de controle
        $cidadesAdicionadas[] = $chaveCidade;
    }

    $icon = $icons[$item['type']] ?? $icons['default'];

    if( $isRecentSearches ) $icon = $icon_clock;

    $add_info = '';

    if ($item['type'] === 'rua' && isset($item['rua'])) {
        $add_info = 'data-rua="' . e($item['rua']) . '"';
    }

    if ($item['type'] === 'bairro' && isset($item['bairro'])) {
        $add_info = 'data-bairro="' . e($item['bairro']) . '"';
    }

    echo '<li 
            data-label-full="' . e($item['label_full']) . '" 
            data-type="' . e($item['type']) . '"
            data-cidade="' . e($item['cidade']) . '"
            data-estado="' . e($item['estado']) . '"
            ' . $add_info . '
            ' . ($isRecentSearches ? 'data-recent-index="' . $index . '"' : '') . '
        >
            <div class="icon">' . $icon . '</div>
            <div class="location-info">
                <p class="term">' . e($item['text']) . '</p>
                <p class="label">' . e($item['label']) . '</p>
            </div>'
            . ($isRecentSearches ? '<span class="recent-search-remove" title="Remover das buscas recentes">&times;</span>' : '')
        . '</li>';
}
