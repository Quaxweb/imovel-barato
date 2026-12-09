<?php 

header('Content-Type: application/json');

require __DIR__ . '/../../config.php';

if ($_SERVER['REQUEST_METHOD'] == 'GET')
{
    $LIMIT = 10;
    
    $queryRaw = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
    $query = $db->escape($queryRaw);
    $queryNormalized = $db->escape(clean_string($queryRaw));

    if (strlen($queryRaw) < 2) {
        echo json_encode([], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    $results = [];

    // $icon_city = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 2c.41 0 .75.33.75.75V4h2c.97 0 1.75.78 1.75 1.75V11h2.25c.97 0 1.75.78 1.75 1.75v7.5c0 .97-.78 1.75-1.75 1.75H5.25c-.97 0-1.75-.78-1.75-1.75v-8.43c0-.62.33-1.2.86-1.5L7.5 8.45V5.75C7.5 4.78 8.28 4 9.25 4h2V2.75c0-.42.34-.75.75-.75ZM9 8.02c.81.12 1.5.8 1.5 1.73V20.5h3v-7.75c0-.88.65-1.61 1.5-1.73V5.75a.25.25 0 0 0-.25-.25h-5.5a.25.25 0 0 0-.25.25v2.27Zm6.25 4.48a.25.25 0 0 0-.25.25v7.75h3.75c.14 0 .25-.11.25-.25v-7.5a.25.25 0 0 0-.25-.25h-3.5ZM8.62 9.54l-3.5 2.06a.25.25 0 0 0-.12.22v8.43c0 .14.11.25.25.25H9V9.75c0-.2-.21-.31-.38-.21Z" fill="currentColor"></path></svg>';
    
    // $icon_neighborhood = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M3.75 3.5a.25.25 0 0 0-.25.25v12.5c0 .14.11.25.25.25H9V18H3.75C2.78 18 2 17.22 2 16.25V3.75C2 2.78 2.78 2 3.75 2h5.5c.97 0 1.75.78 1.75 1.75v3c0 .14.11.25.25.25h1c.97 0 1.75.78 1.75 1.75v.07l-1.5 1.4V8.75a.25.25 0 0 0-.25-.25h-1c-.97 0-1.75-.78-1.75-1.75v-3a.25.25 0 0 0-.25-.25h-5.5ZM6 5.75a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM5.25 9.5a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5ZM6 11.75a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM7.75 6.5a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm.75 2.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm-.75 3.75a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm9.44-3.06a1.75 1.75 0 0 0-2.38 0l-4.25 3.97c-.36.33-.56.79-.56 1.27v5.82c0 .83.67 1.5 1.5 1.5h2c.83 0 1.5-.67 1.5-1.5V18h2v2.5c0 .83.67 1.5 1.5 1.5h2c.83 0 1.5-.67 1.5-1.5v-5.82c0-.48-.2-.94-.56-1.27L17.2 9.44Zm-1.36 1.1c.1-.1.24-.1.34 0l4.25 3.96c.05.05.08.12.08.18v5.82h-2V18c0-.83-.67-1.5-1.5-1.5h-2c-.83 0-1.5.67-1.5 1.5v2.5h-2v-5.82c0-.06.03-.13.08-.18l4.25-3.96Z" fill="currentColor"></path></svg>';
    
    // $icon_street = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="m14.3 2.99 6.72 6.71a3.25 3.25 0 0 1 0 4.6l-6.72 6.72a3.25 3.25 0 0 1-4.6 0L2.98 14.3a3.25 3.25 0 0 1 0-4.6L9.7 3a3.25 3.25 0 0 1 4.6 0Zm-3.54 1.06-6.72 6.71c-.68.69-.68 1.8 0 2.48l6.72 6.72c.69.68 1.8.68 2.48 0l6.71-6.72c.69-.69.69-1.8 0-2.48l-6.71-6.71a1.75 1.75 0 0 0-2.48 0Zm1.7 3.26.07-.09a.75.75 0 0 1 .98-.07l.08.07 2 2c.27.27.3.68.07.98l-.07.08-2 2a.75.75 0 0 1-1.13-.97l.07-.09.72-.72h-1.5c-.65 0-1.18.5-1.24 1.12l-.01.13V15a.75.75 0 0 1-1.5.1v-3.35a2.75 2.75 0 0 1 2.58-2.74h.17l1.5-.01-.72-.72a.75.75 0 0 1-.07-.97Z" fill="currentColor"></path></svg>';


    $icon_city = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true"><path d="M240 207.98316h-8.00586v-104a16.01833 16.01833 0 0 0-16-16h-64v-48a16.01833 16.01833 0 0 0-16-16h-96a16.01833 16.01833 0 0 0-16 16v168H16a8 8 0 0 0 0 16H240a8 8 0 0 0 0-16Zm-24.00586-104v104h-64v-104Zm-176-64h96v168h-96Zm16 32a8.00008 8.00008 0 0 1 8-8h32a8 8 0 1 1 0 16h-32A8.00009 8.00009 0 0 1 55.99414 71.98316Zm64 64a8.00009 8.00009 0 0 1-8 8h-32a8 8 0 0 1 0-16h32A8.00008 8.00008 0 0 1 119.99414 135.98316Zm-16 40a8.00009 8.00009 0 0 1-8 8h-32a8 8 0 0 1 0-16h32A8.00008 8.00008 0 0 1 103.99414 175.98316Zm96 0a8.00009 8.00009 0 0 1-8 8h-16a8 8 0 0 1 0-16h16A8.00008 8.00008 0 0 1 199.99414 175.98316Zm-32-40a8.00008 8.00008 0 0 1 8-8h16a8 8 0 1 1 0 16h-16A8.00009 8.00009 0 0 1 167.99414 135.98316Z"/></svg>';

    $icon_neighborhood = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true"><path d="M239.9707 208h-16V115.53882A16.03729 16.03729 0 0 0 218.73437 103.7L138.72754 30.96484a15.93607 15.93607 0 0 0-21.52637.001L37.207 103.7a16.034 16.034 0 0 0-5.23633 11.83862V208h-16a8 8 0 1 0 0 16h224a8 8 0 0 0 0-16Zm-192-92.46167 79.99414-72.73462 80.00586 72.73511V208H159.96484V159.9917a16.01817 16.01817 0 0 0-16-16h-32a16.01818 16.01818 0 0 0-16 16V208H47.9707ZM143.96484 208h-32V159.9917h32Z"/></svg>';

    $icon_street = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true"><path d="M208 136H136V120h48a16.01833 16.01833 0 0 0 16-16V64a16.01833 16.01833 0 0 0-16-16H136V31.99512a8 8 0 1 0-16 0V48H72A16.01833 16.01833 0 0 0 56 64v40a16.01833 16.01833 0 0 0 16 16h48v16H48a16.01833 16.01833 0 0 0-16 16v40a16.01833 16.01833 0 0 0 16 16h72v15.99512a8 8 0 0 0 16 0V208h72a16.01833 16.01833 0 0 0 16-16V152A16.01833 16.01833 0 0 0 208 136ZM72 64H184l.01025 39.99951L184 104H128.09668c-.03253-.00037-.064-.00488-.09668-.00488s-.06415.00451-.09668.00488H72ZM208 192H128.09668c-.03253-.00037-.064-.00488-.09668-.00488s-.06415.00451-.09668.00488H48V152H208l.01025 39.99951Z"/></svg>';

    
    $icon_exclamation = $icon_city;

    $icons = [
        'cidade'  => $icon_city,
        'bairro'  => $icon_neighborhood,
        'rua'     => $icon_street,
        'default' => $icon_exclamation,
    ];


    // CIDADES
    $qCidades = $db->get_results("
        SELECT DISTINCT e.cidade AS id_cidade, UPPER(e.estado) AS uf
        FROM {$tables['EMPREENDIMENTOS']} e
        INNER JOIN {$tables['IMOVEIS']} i ON i.id_empreendimento = e.id
        WHERE e.cidade != ''
        AND e.busca_cidade LIKE '{$queryNormalized}%'
        AND i.status = 1
        ORDER BY e.cidade ASC 
        LIMIT {$LIMIT}
    ");

    if ($qCidades) {
        foreach ($qCidades as $cidade) {

            $cidade_txt = get_cidade_nome($cidade->id_cidade);

            $results[] = [
                'type'       => 'cidade',
                'text'       => $cidade_txt,
                'cidade'     => $cidade_txt,
                'estado'     => $cidade->uf,
                'label'      => 'Cidade - ' . $cidade->uf,
                'label_full' => $cidade_txt . ' - ' . $cidade->uf,
                'icon'       => $icons['cidade']
            ];
        }
    }   



    // BAIRROS
    $qBairros = $db->get_results("
        SELECT DISTINCT e.bairro as texto, e.cidade AS id_cidade, UPPER(e.estado) AS uf
        FROM {$tables['EMPREENDIMENTOS']} e
        INNER JOIN {$tables['IMOVEIS']} i ON i.id_empreendimento = e.id
        WHERE e.bairro != ''
        AND e.busca_bairro LIKE '%{$queryNormalized}%'
        AND i.status = 1
        ORDER BY e.bairro ASC 
        LIMIT {$LIMIT}
    ");

    if ($qBairros) {
        foreach ($qBairros as $bairro) {

            $cidade = get_cidade_nome($bairro->id_cidade);

            $results[] = [
                'type'      => 'bairro',
                'text'      => $bairro->texto,
                'cidade'    => $cidade,
                'bairro'    => $bairro->texto,
                'estado'    => $bairro->uf,
                'label'     => 'Bairro, ' . $cidade . ' - ' . $bairro->uf,
                'label_full'=> $bairro->texto . ', ' . $cidade . ' - ' . $bairro->uf,
                'icon'      => $icons['bairro']
            ];
        }
    }



    // ENDEREÇOS (Ruas)
    $qEnderecos = $db->get_results("
        SELECT DISTINCT e.endereco as texto, e.bairro, e.cidade AS id_cidade, UPPER(e.estado) AS uf
        FROM {$tables['EMPREENDIMENTOS']} e
        INNER JOIN {$tables['IMOVEIS']} i ON i.id_empreendimento = e.id
        WHERE e.endereco != ''
        AND e.busca_endereco LIKE '%{$queryNormalized}%'
        AND i.status = 1
        ORDER BY e.endereco ASC 
        LIMIT {$LIMIT}
    ");

    if ($qEnderecos) {
        foreach ($qEnderecos as $endereco) {

            $cidade = get_cidade_nome($endereco->id_cidade);

            $results[] = [
                'type'      => 'rua',
                'text'      => $endereco->texto,
                'rua'       => $endereco->texto,
                'bairro'    => $endereco->bairro,
                'cidade'    => $cidade,
                'estado'    => $endereco->uf,
                'label'     => $endereco->bairro . ', ' . $cidade . ' - ' . $endereco->uf,
                'label_full'=> $endereco->texto . ', ' . $endereco->bairro . ', ' . $cidade . ' - ' . $endereco->uf,
                'icon'      => $icons['rua']
            ];
        }
    }

    
    if( count($results ?? []) == 0 ) {

        $results[] = [
            'type'      => 'exclamation',
            'text'      => 'Ops!!',
            'label'     => 'Nenhum resultado para esta busca.',
            'icon'      => $icons['default']
        ];

    }

    echo json_encode($results, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);


} else {
    header('HTTP/1.1 404 Not Found');
}