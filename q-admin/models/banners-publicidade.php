<?php

require_once APP_MODELS . 'BannerPublicidade.php';

$__TABLE__ = 'BANNERS_PUBLICIDADE';


# HEADERS
$_header['titulo'] = 'Banners Publicidade';
$_header['icon']   = 'picture-o';


$posicoesBannersClientesEmpreendimentos    = array_keys(\App\Models\BannerPublicidade::getPosicoes());
$posicoesBannersClientesEmpreendimentosSql = "'" . implode("','", array_map(function($posicao) use ($db) {
    return $db->escape($posicao);
}, $posicoesBannersClientesEmpreendimentos)) . "'";
$whereBannersClientesEmpreendimentos = "posicao IN ({$posicoesBannersClientesEmpreendimentosSql})";


# FOR LIST
$count = $db->get_var("SELECT COUNT(id) FROM " . $tables[$__TABLE__] . " WHERE {$whereBannersClientesEmpreendimentos}");


# SET ID
if ($_POST['id']) {
    $id = $_POST['id'];
} else {
    $id = $_REQUEST['id'];
}

$id = $db->sanitize($id);

$q  = $q ?? null;


if ($_POST && isset($_POST['submit']))
{
    # VALIDATION

    require APP_CLASS . "Class.validacao.php";

    $rules[] = "required,posicao,Posição";
    $rules[] = "required,data,Data";
    $rules[] = "required,data_saida,Data de Saída";

    $errors = validateFields($_POST, $rules);


    # PREPARE DATA

    $posicaoInput  = $_POST['posicao'] ?? null;
    $posicaoBanner = \App\Models\BannerPublicidade::sanitizePosicao($posicaoInput);

    if (!\App\Models\BannerPublicidade::isPosicaoPublicidade($posicaoInput)) {
        $errors[] = 'Posição inválida para banner de cliente/empreendimento.';
    }

    $dimensoesBanner = \App\Models\BannerPublicidade::getDimensoesPosicao($posicaoBanner);
    $dataEntrada     = formatDate($_POST['data'], 'reverse');
    $dataSaida       = trim((string) ($_POST['data_saida'] ?? '')) !== '' ? formatDate($_POST['data_saida'], 'reverse') : null;

    if ($dataSaida !== null && $dataSaida < $dataEntrada) {
        $errors[] = 'A data de saída deve ser igual ou posterior à data de entrada.';
    }

    $filtroCidade  = null;
    $filtroBairro  = null;
    $filtroQuartos = null;

    if ($posicaoBanner === \App\Models\BannerPublicidade::POSICAO_IMOVEIS_HORIZONTAL) {
        $filtroCidade  = clean_string((string) ($_POST['filtro_cidade'] ?? '')) ?: null;
        $filtroBairro  = clean_string((string) ($_POST['filtro_bairro'] ?? '')) ?: null;
        $filtroQuartos = (int) ($_POST['filtro_quartos'] ?? 0);
        $filtroQuartos = $filtroQuartos > 0 ? $filtroQuartos : null;
    }

    $array_data = [
        'titulo'         => $_POST['titulo'],
        'posicao'        => $posicaoBanner,
        'data'           => $dataEntrada,
        'data_saida'     => $dataSaida,
        'status'         => isset($_POST['status']) ? 1 : 0,
        'link'           => $_POST['link'],
        'destino_cta'    => $_POST['destino_cta'] ?: '_self',
        'filtro_cidade'  => $filtroCidade,
        'filtro_bairro'  => $filtroBairro,
        'filtro_quartos' => $filtroQuartos,
    ];


    switch ($_POST['action'])
    {
        case 'adicionar':

            if (empty($errors))
            {
                $insert = $db->insert($tables[$__TABLE__], $array_data);

                if ($insert) {
                    $alertSuccess = true;
                    $alertMessage = 'Registro salvo com sucesso!';
                    $id           = $db->lastInsertId();
                } else {
                    $alertFail    = true;
                    $alertMessage = 'Não foi possível salvar o registro!';
                }
            }

        break;


        case 'alterar':

            if (empty($errors))
            {
                $db->update($tables[$__TABLE__], $array_data, ['id' => $_POST['id']]);

                $alertSuccess = true;
                $alertMessage = 'Registro salvo com sucesso!';
            }

        break;
    }


    $extensao = 'webp';

    if ($id)
    {
        require APP_CLASS . "Class.imagem.php";

        # INSERT IMAGE
        $upload_temp = upload('imagem', TEMP, MAX_SIZE);

        if ($upload_temp[0] == 'true')
        {
            $fileName    = $upload_temp[1];
            $fileNewName = 'banner-cliente-' . $id . '-' . rand(0, 999);

            // Sem compactação: apenas renomeia e move (preserva original)
            if (!empty($_POST['sem_compressao'])) {
                $origExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $finalName = $fileNewName . '.' . $origExt;
                copy(TEMP . $fileName, ROOT_UPLOADS_IMG . $finalName);
                $db->update($tables[$__TABLE__], ['imagem' => $finalName], ['id' => $id]);

                @unlink(TEMP . $fileName);
            } else {
                $image = new Image(TEMP . $fileName);
                $image->setPathToTempFiles(TEMP);
                $image->resize($dimensoesBanner['desktop']['width'], $dimensoesBanner['desktop']['height'], 'crop', 'c', 'c', 95, 'webp');
                $image->save(ROOT_UPLOADS_IMG . $fileNewName, '', 'webp');

                # SAVE JPG / PNG FOR OLD BROWSER
                $image->resize($dimensoesBanner['desktop']['width'], $dimensoesBanner['desktop']['height'], 'crop', 'c', 't', 95, 'jpg');
                $image->save(ROOT_UPLOADS_IMG . $fileNewName, '', 'jpg');

                $fileNewName = $fileNewName . '.' . $extensao;
                $db->update($tables[$__TABLE__], ['imagem' => $fileNewName], ['id' => $id]);

                @unlink(TEMP . $fileName);
            }
        }


        # INSERT IMAGE MOBILE
        $upload_temp = upload('imagem_mobile', TEMP, MAX_SIZE);

        if ($upload_temp[0] == 'true')
        {
            $fileName     = $upload_temp[1];
            $fileNewName2 = 'banner-cliente-mobile-' . $id . '-' . rand(0, 999);

            // Sem compactação: apenas renomeia e move (preserva original)
            if (!empty($_POST['sem_compressao'])) {
                $origExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $finalName = $fileNewName2 . '.' . $origExt;
                copy(TEMP . $fileName, ROOT_UPLOADS_IMG . $finalName);
                $db->update($tables[$__TABLE__], ['imagem_mobile' => $finalName], ['id' => $id]);

                @unlink(TEMP . $fileName);
            } else {
                $image = new Image(TEMP . $fileName);
                $image->setPathToTempFiles(TEMP);
                $image->resize($dimensoesBanner['mobile']['width'], $dimensoesBanner['mobile']['height'], 'crop', 'c', 'c', 95, 'webp');
                $image->save(ROOT_UPLOADS_IMG . $fileNewName2, '', 'webp');

                # SAVE JPG / PNG FOR OLD BROWSER
                $image->resize($dimensoesBanner['mobile']['width'], $dimensoesBanner['mobile']['height'], 'crop', 'c', 't', 95, 'jpg');
                $image->save(ROOT_UPLOADS_IMG . $fileNewName2, '', 'jpg');

                $fileNewName2 = $fileNewName2 . '.' . $extensao;
                $db->update($tables[$__TABLE__], ['imagem_mobile' => $fileNewName2], ['id' => $id]);

                @unlink(TEMP . $fileName);
            }
        }


        

        # DELETE IMAGE AND INSERT NEXT
        $_GET['del_img'] = 0;
    }
}


# DELETE IMG
if ($_GET['del_img'] == 1 && isset($_GET['field']))
{
    $field = antiSQL($_GET['field']);

    deleteImg($id, $__TABLE__, $field);

    $db->update($tables[$__TABLE__], [$field => null], ['id' => $id]);

    $alertSuccess = true;
    $alertMessage = 'Imagem excluída com sucesso!';
}


# DELETE REG
if ($_REQUEST && isset($_REQUEST['delete']))
{
    deleteImg($id, $__TABLE__, 'imagem');
    deleteImg($id, $__TABLE__, 'imagem_mobile');

    $db->query("DELETE FROM " . $tables[$__TABLE__] . " WHERE id='{$id}' AND {$whereBannersClientesEmpreendimentos}");

    # REDIRECT
    header("Location: " . HTTP_GESTOR . "list/" . SELF_PAG . "?del=ok");
    exit;
}


if ($id)
{
    $q = $db->get_row("SELECT * FROM " . $tables[$__TABLE__] . " WHERE id='{$id}' AND {$whereBannersClientesEmpreendimentos}");

    $relInicio = \App\Models\BannerPublicidade::normalizarData($dataAtual ?? '');
    $relFim    = \App\Models\BannerPublicidade::normalizarData($dataSaidaAtual ?? '');
    if ($relInicio === '') { $relInicio = date('Y-m-d'); }
    if ($relFim === '')    { $relFim    = date('Y-m-d'); }

}

if ($_GET['del'] == 'ok') {
    $alertSuccess = true;
    $alertMessage = 'Registro excluído com sucesso!';
}


$posicaoAtual = \App\Models\BannerPublicidade::sanitizePosicao($q->posicao ?? ($_POST['posicao'] ?? \App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_TOPO));

if (!\App\Models\BannerPublicidade::isPosicaoPublicidade($posicaoAtual)) {
    $posicaoAtual = \App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_TOPO;
}

$dimensoesBanner = \App\Models\BannerPublicidade::getDimensoesPosicao($posicaoAtual);
$dataAtual       = $q->data ?? date('Y-m-d');
$dataSaidaAtual  = $q->data_saida ?? null;

$ctrAtual        = $q ? \App\Models\BannerPublicidade::calcularCtr($q->visualizacoes, $q->cliques) : 0;
$isBannerDuplo   = $posicaoAtual === \App\Models\BannerPublicidade::POSICAO_HOME_DUPLO;
$isBannerClienteImoveis = $posicaoAtual === \App\Models\BannerPublicidade::POSICAO_IMOVEIS_HORIZONTAL;
$filtroCidadeAtual      = $q->filtro_cidade ?? ($_POST['filtro_cidade'] ?? '');
$filtroBairroAtual      = $q->filtro_bairro ?? ($_POST['filtro_bairro'] ?? '');
$filtroQuartosAtual     = (int) ($q->filtro_quartos ?? ($_POST['filtro_quartos'] ?? 0));
$cidadesBannersClientesEmpreendimentos = \App\Models\BannerPublicidade::getCidadesPublicidadeImoveis();
$bairrosBannersClientesEmpreendimentos = \App\Models\BannerPublicidade::getBairrosPublicidadeImoveis();
$dimensoesPorPosicao    = [];

foreach (array_keys(\App\Models\BannerPublicidade::getPosicoes()) as $posicaoPublicidade) {
    $dimensoesPorPosicao[$posicaoPublicidade] = \App\Models\BannerPublicidade::getDimensoesPosicao($posicaoPublicidade);
}