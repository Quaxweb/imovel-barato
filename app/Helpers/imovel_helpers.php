<?php

/*
|--------------------------------------------------------------------------
| SPECIFIC FUNCTIONS FOR 'IMOVEIS'
|--------------------------------------------------------------------------
|
*/

function getImovelTitulo($id)
{
	global $db, $tables;
	$titulo = $db->get_var("SELECT titulo FROM {$tables['IMOVEIS']} WHERE id = '{$id}'");
	return $titulo;
}

function getEmpreendimentoTitulo($id)
{
	global $db, $tables;
	$titulo = $db->get_var("SELECT titulo FROM {$tables['EMPREENDIMENTOS']} WHERE id = '{$id}'");
	return $titulo;
}


function getImovelImagens($id, $limit = 5, $idImovel = null)
{
	require_once APP_MODELS . 'Imovel.php';
	
    $imagens = \App\Models\Imovel::getImagens($id, $limit);

    $idImovel = (int) $idImovel;
    if ($idImovel <= 0) {
        return $imagens;
    }

    $imagemCapa = getImovelImagemCapa($idImovel);
    if ($imagemCapa === '') {
        return $imagens;
    }

    if ((int) $limit === 1) {
        return $imagemCapa;
    }

    if (!is_array($imagens)) {
        $imagens = [];
    }

    $legendaCapa = '';
    foreach ($imagens as $imagemGaleria) {
        if (is_object($imagemGaleria)) {
            $arquivoGaleria = trim((string) ($imagemGaleria->arquivo ?? ''));
            $legendaGaleria = (string) ($imagemGaleria->legenda ?? '');
        } elseif (is_array($imagemGaleria)) {
            $arquivoGaleria = trim((string) ($imagemGaleria['arquivo'] ?? ''));
            $legendaGaleria = (string) ($imagemGaleria['legenda'] ?? '');
        } else {
            continue;
        }

        if ($arquivoGaleria === $imagemCapa && trim($legendaGaleria) !== '') {
            $legendaCapa = $legendaGaleria;
            break;
        }
    }

    array_unshift($imagens, (object) [
        'arquivo' => $imagemCapa,
        'legenda' => $legendaCapa,
    ]);

    // Mantém a capa na primeira posição e remove arquivos repetidos na sequência.
    $imagensUnicas  = [];
    $arquivosVistos = [];

    foreach ($imagens as $img) {
        $arquivo = '';

        if (is_object($img)) {
            $arquivo = trim((string) ($img->arquivo ?? ''));
        } elseif (is_array($img)) {
            $arquivo = trim((string) ($img['arquivo'] ?? ''));
        }

        if ($arquivo !== '' && isset($arquivosVistos[$arquivo])) {
            continue;
        }

        if ($arquivo !== '') {
            $arquivosVistos[$arquivo] = true;
        }

        $imagensUnicas[] = $img;
    }

    $imagens = $imagensUnicas;

    if ($limit > 0 && count($imagens ?? []) > $limit) {
        $imagens = array_slice($imagens, 0, $limit);
    }

    return $imagens;
}


function getImovelImagemCapa($idImovel)
{
    global $db, $tables;

    $idImovel = (int) $idImovel;
    if ($idImovel <= 0 || empty($tables['IMOVEIS'])) {
        return '';
    }

    static $cache = [];

    if (array_key_exists($idImovel, $cache)) {
        return $cache[$idImovel];
    }

    $imagemCapaRaw = trim((string) $db->get_var("SELECT imagem_capa FROM {$tables['IMOVEIS']} WHERE id = '{$idImovel}' LIMIT 1"));

    if ($imagemCapaRaw === '') {
        $cache[$idImovel] = '';
        return '';
    }

    // Compatibilidade com base antiga: imagem_capa pode ser ID da galeria OU arquivo.
    if (ctype_digit($imagemCapaRaw)) {
        $imagemCapaId = (int) $imagemCapaRaw;

        if ($imagemCapaId <= 0) {
            $cache[$idImovel] = '';
            return '';
        }

        $arquivo = trim((string) $db->get_var("SELECT arquivo FROM {$tables['EMPREENDIMENTOS_IMG']} WHERE id = '{$imagemCapaId}' LIMIT 1"));
        $cache[$idImovel] = $arquivo;
        return $arquivo;
    }

    $cache[$idImovel] = $imagemCapaRaw;

    return $imagemCapaRaw;
}


function getImovelPlantas($id)
{
	require_once APP_MODELS . 'Imovel.php';
	
	return \App\Models\Imovel::getPlantas($id);
}


function getClienteFavoritosIds()
{
    global $db, $tables;

    static $cacheIds = null;

    if ($cacheIds !== null) {
        return $cacheIds;
    }

    $cacheIds = [];

    if (empty($tables['USUARIOS_PORTAL_FAVORITOS'])) {
        return $cacheIds;
    }

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!class_exists('LoginUsuario', false)) {
        require_once APP_CLASS . 'Class.loginUsuario.php';
    }

    $clienteLogin = new LoginUsuario();
    if (!$clienteLogin->usuarioLogado()) {
        return $cacheIds;
    }

    $idUsuario = (int) ($_SESSION[$clienteLogin->prefixoChaves . 'id'] ?? 0);
    if ($idUsuario <= 0) {
        return $cacheIds;
    }

    $query = $db->get_results("SELECT id_imovel FROM {$tables['USUARIOS_PORTAL_FAVORITOS']} WHERE id_usuario = '{$idUsuario}'");
    if (empty($query)) {
        return $cacheIds;
    }

    foreach ($query as $row) {
        $cacheIds[] = (int) $row->id_imovel;
    }

    return $cacheIds;
}

function isClienteImovelFavorito($idImovel)
{
    $idImovel = (int) $idImovel;
    if ($idImovel <= 0) {
        return false;
    }

    return in_array($idImovel, getClienteFavoritosIds(), true);
}


function getClienteImoveisVisitadosIds(int $limit = 30): array
{
    global $db, $tables;

    $limit = max(1, (int) $limit);
    $ids = [];

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!class_exists('LoginUsuario', false)) {
        require_once APP_CLASS . 'Class.loginUsuario.php';
    }

    $clienteLogin = new LoginUsuario();
    if ($clienteLogin->usuarioLogado()) {
        $idUsuario = (int) ($_SESSION[$clienteLogin->prefixoChaves . 'id'] ?? 0);

        if ($idUsuario > 0 && !empty($tables['USUARIOS_PORTAL_IMOVEIS_VISITADOS'])) {
            $rows = $db->get_results("SELECT id_imovel FROM {$tables['USUARIOS_PORTAL_IMOVEIS_VISITADOS']} WHERE id_usuario = '{$idUsuario}' ORDER BY visitado_em DESC LIMIT {$limit}");

            if (!empty($rows)) {
                foreach ($rows as $row) {
                    $idImovel = (int) ($row->id_imovel ?? 0);
                    if ($idImovel > 0) {
                        $ids[] = $idImovel;
                    }
                }
            }

            return $ids;
        }
    }

    if (!empty($_COOKIE['imoveis_visitados'])) {
        $visits = json_decode((string) $_COOKIE['imoveis_visitados'], true);

        if (is_array($visits)) {
            foreach ($visits as $visit) {
                $idImovel = (int) ($visit['id_imovel'] ?? 0);
                if ($idImovel > 0) {
                    $ids[] = $idImovel;
                }
            }
        }
    }

    return array_slice(array_values(array_unique($ids)), 0, $limit);
}


function isClienteImovelVisitado($idImovel)
{
    $idImovel = (int) $idImovel;
    if ($idImovel <= 0) {
        return false;
    }

    return in_array($idImovel, getClienteImoveisVisitadosIds(), true);
}


function preloadImagensImoveis($empreendimentosIds = [], $limitPorEmpreendimento = 5, $imoveis = [])
{
    require_once APP_MODELS . 'Imovel.php';

    return \App\Models\Imovel::preloadImagensPorEmpreendimentos($empreendimentosIds, $limitPorEmpreendimento, $imoveis);
}



function createImovelPermalink($data = [], $excludeId = null)
{
    global $db, $tables;
    
    if( empty($data) ) return '';
    $permalinkInformado = trim((string) ($data['permalink'] ?? ''));
    if ($permalinkInformado !== '') {
        return $permalinkInformado;
    }

    // Se houver id_empreendimento, buscar categoria, bairro, cidade, titulo e construtora do empreendimento
    $id_empreendimento  = !empty($data['id_empreendimento']) ? intval($data['id_empreendimento']) : null;
    $nomeEmpreendimento = '';
    $nomeConstrutoraEmpreendimento = '';
    $idConstrutoraCorretor = (int) ($data['id_construtora_corretor'] ?? 0);
    $idConstrutora = (int) ($data['id_construtora'] ?? 0);
    
    if ($id_empreendimento) {
        $empreendimento = $db->get_row("
            SELECT categoria, bairro, cidade, titulo, id_construtora, id_construtora_corretor
            FROM {$tables['EMPREENDIMENTOS']} 
            WHERE id = '{$id_empreendimento}'
        ");
        
        if ($empreendimento) {
            // Usar dados do empreendimento
            $categorias = preg_split('/[,-]+/', (string) ($empreendimento->categoria ?? ''), -1, PREG_SPLIT_NO_EMPTY);
            $bairro     = $empreendimento->bairro;
            $cidade     = get_cidade_nome($empreendimento->cidade);
            $nomeEmpreendimento = $empreendimento->titulo;

            $idConstrutoraCorretor = (int) ($empreendimento->id_construtora_corretor ?? $idConstrutoraCorretor);
            $idConstrutora = (int) ($empreendimento->id_construtora ?? $idConstrutora);
        }
    }

    // Buscar o nome conforme o tipo de cadastro da construtora
    if ($idConstrutoraCorretor > 0) {
        $construtora = $db->get_row("
            SELECT nome
            FROM {$tables['CORRETORES_CONSTRUTORAS']}
            WHERE id = '{$idConstrutoraCorretor}'
            AND status = 1
        ");

        if ($construtora) {
            $nomeConstrutoraEmpreendimento = $construtora->nome;
        }
    } elseif ($idConstrutora > 0) {
        $construtora = $db->get_row("
            SELECT nome_fantasia
            FROM {$tables['CONSTRUTORAS']}
            WHERE id = '{$idConstrutora}'
            AND status = 1
        ");

        if ($construtora) {
            $nomeConstrutoraEmpreendimento = $construtora->nome_fantasia;
        }
    }
    
    // Se não encontrou no empreendimento, usar dados diretos (fallback)
    if (!isset($categorias)) {
        $categorias = isset($data['categoria']) ? (array) $data['categoria'] : [];
    }
    if (!isset($bairro)) {
        $bairro = $data['bairro'] ?? '';
    }
    if (!isset($cidade)) {
        $cidade = get_cidade_nome($data['cidade'] ?? '');
    }

    // Processar categoria principal
    $categoriaId = (int) ($categorias[0] ?? 0);
    $categoria   = $categoriaId > 0 ? getImovelCategoria($categoriaId) : '';
    if ((int) ($data['cobertura'] ?? 0) === 1) {
        $categoria = str_ireplace('Apartamento', 'Cobertura', $categoria);
    }

    // Formato da planta: duplex ou triplex (ignorar "simples" ou vazio)
    $formatoPlanta = strtolower(trim((string) ($data['formato_planta'] ?? '')));
    if (in_array($formatoPlanta, ['duplex', 'triplex'], true)) {
        $categoria .= '-' . $formatoPlanta;
    }

    // Processar demais dados que vêm do imóvel
    $quartos    = intval($data['carac_quartos'] ?? 0);
    $quartosTxt = $quartos > 1 ? "{$quartos}-quartos" : "{$quartos}-quarto";
    $metragem   = ($data['carac_metragem'] ?? '') . 'm2';

    $parts = [
        $categoria,
        $quartosTxt,
        $bairro,
        $cidade,
        $metragem,
        'venda'
    ];
    
    // Adicionar nome do empreendimento e construtora se disponível
    if (!empty($nomeEmpreendimento)) {
        $parts[] = $nomeEmpreendimento;
    }
    if (!empty($nomeConstrutoraEmpreendimento)) {
        $parts[] = $nomeConstrutoraEmpreendimento;
    }

    // Junta e normaliza
    $permalink = implode('-', array_filter($parts));

    $permalink = clean_string($permalink);

    // -------------------------------------------------------------------------
    // GARANTIR PERMALINK ÚNICO
    // -------------------------------------------------------------------------
    if ($permalink !== '') {
        $excludeId = ($excludeId !== null) ? (int) $excludeId : null;
        $basePermalink = $permalink;

        if ($excludeId !== null && $excludeId > 0) {
            $exists = (int) $db->get_var("
                SELECT COUNT(*) 
                FROM {$tables['IMOVEIS']} 
                WHERE permalink = '" . $db->escape($basePermalink) . "' 
                  AND id != '{$excludeId}'
            ");
        } else {
            $exists = (int) $db->get_var("
                SELECT COUNT(*) 
                FROM {$tables['IMOVEIS']} 
                WHERE permalink = '" . $db->escape($basePermalink) . "'
            ");
        }

        if ($exists > 0) {
            $permalink = $basePermalink . '-' . time();
        }
    }

    return $permalink;
}


function createImovelTitulo($data = [])
{
    global $db, $tables;

    if (empty($data)) return '';

    $id_empreendimento  = !empty($data['id_empreendimento']) ? intval($data['id_empreendimento']) : null;

    if ($id_empreendimento) {
        $empreendimento = $db->get_row("SELECT categoria, bairro, cidade, titulo, id_construtora FROM {$tables['EMPREENDIMENTOS']} WHERE id = '{$id_empreendimento}'");

        if ($empreendimento) {
            $categorias = preg_split('/[,-]+/', (string) ($empreendimento->categoria ?? ''), -1, PREG_SPLIT_NO_EMPTY);
            $bairro     = $empreendimento->bairro;
            $cidade     = get_cidade_nome($empreendimento->cidade);
        }
    }

    if (!isset($categorias)) {
        $categorias = isset($data['categoria']) ? (array) $data['categoria'] : [];
    }
    if (!isset($bairro)) {
        $bairro = $data['bairro'] ?? '';
    }
    if (!isset($cidade)) {
        $cidade = get_cidade_nome($data['cidade'] ?? '');
    }

    $categoriaId = (int) ($categorias[0] ?? 0);
    $categoria   = $categoriaId > 0 ? getImovelCategoria($categoriaId) : '';
    $quartos     = intval($data['carac_quartos'] ?? 0);

    // Formato da planta: duplex ou triplex (ignorar "simples" ou vazio)
    $formatoPlanta = strtolower(trim((string) ($data['formato_planta'] ?? '')));
    $formatoPlantaLabel = '';
    if (in_array($formatoPlanta, ['duplex', 'triplex'], true)) {
        $formatoPlantaLabel = $formatoPlanta;
    }

    $parts = [];

    if (!empty($categoria)) {
        $parts[] = $categoria . ($formatoPlantaLabel !== '' ? ' ' . $formatoPlantaLabel : '');
    }

    $parts[] = 'na planta';

    if (!empty($bairro)) {
        $parts[] = 'no bairro ' . $bairro;
    } elseif (!empty($cidade)) {
        $parts[] = 'em ' . $cidade;
    }

    if ($quartos > 0) {
        $parts[] = 'com ' . $quartos . ' quarto' . ($quartos > 1 ? 's' : '');
    }

    $titulo = implode(' ', array_filter($parts));
    $titulo = preg_replace('/\s+/', ' ', trim($titulo));

    if (strlen($titulo) > 120) {
        $titulo = substr($titulo, 0, 117) . '...';
    }

    return trim($titulo);
}


/**
 * Create SEO title for property
 * Similar to createImovelDescriptionSEO but focused on title format
 * Maximum length: 160 characters
 *
 * Example: "Apartamento com 3 quartos na Rua Delfim Mário Pádua Peixoto, Praia Brava, Itajaí - SC - ID: 43"
 */
function createImovelTitleSEO($data = [], $idImovel = 0)
{
    global $db, $tables;

    if (empty($data)) return '';

    $idImovel = (int) $idImovel;

    // Buscar dados do empreendimento
    $id_empreendimento = !empty($data['id_empreendimento']) ? intval($data['id_empreendimento']) : null;
    $categoriaTitulo = '';
    $endereco = '';
    $numero = '';
    $bairro = '';
    $cidade = '';
    $estado = '';

    if ($id_empreendimento) {
        $empreendimento = $db->get_row("
            SELECT categoria, bairro, cidade, estado, endereco, numero
            FROM {$tables['EMPREENDIMENTOS']}
            WHERE id = '{$id_empreendimento}'
        ");

        if ($empreendimento) {
            $categorias = preg_split('/[,-]+/', (string) ($empreendimento->categoria ?? ''), -1, PREG_SPLIT_NO_EMPTY);
            $bairro     = trim((string) ($empreendimento->bairro ?? ''));
            $cidade     = get_cidade_nome($empreendimento->cidade);
            $estado     = strtoupper(trim((string) ($empreendimento->estado ?? '')));
            $endereco   = trim((string) ($empreendimento->endereco ?? ''));
            $numero     = trim((string) ($empreendimento->numero ?? ''));

            $categoriaId = (int) ($categorias[0] ?? 0);
            $categoriaTitulo = $categoriaId > 0 ? getImovelCategoria($categoriaId) : '';
        }
    }

    // Fallback se não encontrou no empreendimento
    if (empty($categoriaTitulo)) {
        $categorias  = isset($data['categoria']) ? (array) $data['categoria'] : [];
        $categoriaId = (int) ($categorias[0] ?? 0);
        $categoriaTitulo = $categoriaId > 0 ? getImovelCategoria($categoriaId) : '';
    }
    if ((int) ($data['cobertura'] ?? 0) === 1) {
        $categoriaTitulo = str_ireplace('Apartamento', 'Cobertura', $categoriaTitulo);
    }
    if (empty($bairro)) {
        $bairro = $data['bairro'] ?? '';
    }
    if (empty($cidade)) {
        $cidade = get_cidade_nome($data['cidade'] ?? '');
    }

    $quartos = intval($data['carac_quartos'] ?? 0);

    // Formato da planta: duplex ou triplex (ignorar "simples" ou vazio)
    $formatoPlanta = strtolower(trim((string) ($data['formato_planta'] ?? '')));
    $formatoPlantaLabel = '';
    if (in_array($formatoPlanta, ['duplex', 'triplex'], true)) {
        $formatoPlantaLabel = $formatoPlanta;
    }

    // Montar partes do título
    $parts = [];

    // "Apartamento com 3 quartos"
    if ($categoriaTitulo !== '' && $quartos > 0) {
        $quartosTxt = $quartos > 1 ? "{$quartos} quartos" : "{$quartos} quarto";
        $categoriaCompleta = $categoriaTitulo . ($formatoPlantaLabel !== '' ? ' ' . $formatoPlantaLabel : '');
        $parts[] = "{$categoriaCompleta} com {$quartosTxt}";
    } elseif ($categoriaTitulo !== '') {
        $categoriaCompleta = $categoriaTitulo . ($formatoPlantaLabel !== '' ? ' ' . $formatoPlantaLabel : '');
        $parts[] = $categoriaCompleta;
    }

    // "na Rua X, Bairro Y"
    $localParts = [];
    if ($endereco !== '') {
        $localParts[] = $endereco;
    }
    if ($bairro !== '') {
        $localParts[] = $bairro;
    }
    if (!empty($localParts)) {
        $parts[] = 'na ' . implode(', ', $localParts);
    }

    // "Cidade - UF"
    if ($cidade !== '') {
        $cidadeEstado = $cidade;
        if ($estado !== '') {
            $cidadeEstado .= ' - ' . $estado;
        }
        $parts[] = $cidadeEstado;
    }

    $title = '';
    if (!empty($parts[0])) {
        $title = $parts[0];
    }
    if (!empty($parts[1])) {
        $title .= ' ' . $parts[1];
    }
    if (!empty($parts[2])) {
        $title .= ', ' . $parts[2];
    }

    // "ID: X"
    if ($idImovel > 0) {
        $title .= ' - ID: ' . $idImovel;
    }

    // Limitar a 160 caracteres
    if (mb_strlen($title) > 160) {
        $title = mb_substr($title, 0, 157) . '...';
    }

    return e(trim($title));
}

/**
 * Create SEO description for property
 * Similar to createImovelPermalink but generates a readable meta description
 * Maximum length: 320 characters
 */
function createImovelDescriptionSEO($data = [])
{
    global $db, $tables;
    
    if( empty($data) ) return '';

    // Se houver id_empreendimento, buscar categoria, bairro, cidade, titulo e construtora do empreendimento
    $id_empreendimento  = !empty($data['id_empreendimento']) ? intval($data['id_empreendimento']) : null;
    $nomeEmpreendimento = '';
    $nomeConstrutoraEmpreendimento = '';
    $categoriaTitulo = '';
    $idConstrutoraCorretor = (int) ($data['id_construtora_corretor'] ?? 0);
    $idConstrutora = (int) ($data['id_construtora'] ?? 0);
    
    if ($id_empreendimento) {
        $empreendimento = $db->get_row("SELECT categoria, bairro, cidade, titulo, id_construtora, id_construtora_corretor FROM {$tables['EMPREENDIMENTOS']} WHERE id = '{$id_empreendimento}'");
        
        if ($empreendimento) {
            // Usar dados do empreendimento
            $categorias = preg_split('/[,-]+/', (string) ($empreendimento->categoria ?? ''), -1, PREG_SPLIT_NO_EMPTY);
            $bairro     = $empreendimento->bairro;
            $cidade     = get_cidade_nome($empreendimento->cidade);
            $nomeEmpreendimento = $empreendimento->titulo;
            $categoriaId = (int) ($categorias[0] ?? 0);
            $categoriaTitulo = $categoriaId > 0 ? getImovelCategoria($categoriaId) : '';

            $idConstrutoraCorretor = (int) ($empreendimento->id_construtora_corretor ?? $idConstrutoraCorretor);
            $idConstrutora = (int) ($empreendimento->id_construtora ?? $idConstrutora);
        }
    }

    // Buscar o nome conforme o tipo de cadastro da construtora
    if ($idConstrutoraCorretor > 0) {
        $construtora = $db->get_row("SELECT nome FROM {$tables['CORRETORES_CONSTRUTORAS']} WHERE id = '{$idConstrutoraCorretor}' AND status = 1");

        if ($construtora) {
            $nomeConstrutoraEmpreendimento = $construtora->nome;
        }
    } elseif ($idConstrutora > 0) {
        $construtora = $db->get_row("SELECT nome_fantasia FROM {$tables['CONSTRUTORAS']} WHERE id = '{$idConstrutora}' AND status = 1");

        if ($construtora) {
            $nomeConstrutoraEmpreendimento = $construtora->nome_fantasia;
        }
    }
    
    // Se não encontrou no empreendimento, usar dados diretos (fallback)
    if (empty($categoriaTitulo)) {
        $categorias  = isset($data['categoria']) ? (array) $data['categoria'] : [];
        $categoriaId = (int) ($categorias[0] ?? 0);
        $categoriaTitulo = $categoriaId > 0 ? getImovelCategoria($categoriaId) : '';
    }
    if ((int) ($data['cobertura'] ?? 0) === 1) {
        $categoriaTitulo = str_ireplace('Apartamento', 'Cobertura', $categoriaTitulo);
    }
    if (empty($bairro)) {
        $bairro = $data['bairro'] ?? '';
    }
    if (empty($cidade)) {
        $cidade = get_cidade_nome($data['cidade'] ?? '');
    }

    // Dados do imóvel
    $quartos    = intval($data['carac_quartos'] ?? 0);
    $metragem   = intval($data['carac_metragem'] ?? 0);
    $banheiros  = intval($data['carac_banheiros'] ?? 0);

    // Formato da planta: duplex ou triplex (ignorar "simples" ou vazio)
    $formatoPlanta = strtolower(trim((string) ($data['formato_planta'] ?? '')));
    $formatoPlantaLabel = '';
    if (in_array($formatoPlanta, ['duplex', 'triplex'], true)) {
        $formatoPlantaLabel = $formatoPlanta;
    }
    
    // Montar description
    $description = '';
    
    // Primeira parte: categoria + quartos + metragem
    $categoriaCompleta = $categoriaTitulo . ($formatoPlantaLabel !== '' ? ' ' . $formatoPlantaLabel : '');
    if ($categoriaTitulo && $quartos && $metragem) {
        $quartosTxt = $quartos > 1 ? "{$quartos} quartos" : "{$quartos} quarto";
        $description = "{$categoriaCompleta} com {$quartosTxt} e {$metragem}m²";
    } elseif ($categoriaTitulo && $metragem) {
        $description = "{$categoriaCompleta} com {$metragem}m²";
    } elseif ($categoriaTitulo) {
        $description = "{$categoriaCompleta}";
    }
    
    // Adicionar banheiros se disponível
    if ($banheiros > 0 && strlen($description) < 200) {
        $banheirosText = $banheiros > 1 ? "{$banheiros} banheiros" : "{$banheiros} banheiro";
        $description .= " e {$banheirosText}";
    }
    

    // Adicionar localização
    if ($bairro && $cidade) {
        $localizacao = " na planta no bairro {$bairro}, {$cidade}";
        if (strlen($description . $localizacao) <= 220) {
            $description .= $localizacao;
        } else {
            $description .= " em {$cidade}";
        }
    } elseif ($cidade) {
        $description .= " em {$cidade}";
    }
    
    // Adicionar nome do empreendimento
    if (!empty($nomeEmpreendimento)) {
        $emp_text = ". {$nomeEmpreendimento}";
        if (strlen($description . $emp_text) <= 280) {
            $description .= $emp_text;
        }
    }
    
    // Adicionar construtora
    if (!empty($nomeConstrutoraEmpreendimento)) {
        $const_text = " - {$nomeConstrutoraEmpreendimento}";
        if (strlen($description . $const_text) <= 300) {
            $description .= $const_text;
        }
    }
    
    // Adicionar chamada para ação curta se houver espaço
    if (strlen($description) < 300) {
        $cta = ". Conheça este imóvel!";
        if (strlen($description . $cta) <= 320) {
            $description .= $cta;
        }
    }
    
    // Garantir limite máximo de 320 caracteres
    if (strlen($description) > 320) {
        $description = substr($description, 0, 317) . '...';
    }
    
    return e(trim($description));
}
// {

// 	$list[] = '-venda';

// 	$permalink = implode(" ",$list);

// 	return clean_string($permalink);
// }



# CATEGORIA
function getImovelCategoria($id, $onlyFirst = false)
{
    if( empty($id) ) return '';

	global $db, $tables;

	// Suporte a múltiplos IDs separados por vírgula ou hífen (ex: "16,17" ou "16-17")
	if (is_string($id) && preg_match('/[,-]/', $id)) {
		$ids = preg_split('/[,-]+/', $id, -1, PREG_SPLIT_NO_EMPTY);
		$ids = array_filter(array_map('trim', $ids), 'is_numeric');
		if (empty($ids)) return '';
		$idsStr = implode(',', $ids);
		$names = $db->get_col("SELECT titulo FROM {$tables['IMOVEIS_CATEGORIAS']} WHERE id IN ({$idsStr}) ORDER BY titulo ASC");
		if ($onlyFirst) {
			return !empty($names) ? $names[0] : '';
		}
		return !empty($names) ? implode(', ', $names) : '';
	}

	if( !is_numeric($id) ) return '';

	$name = $db->get_var("SELECT titulo FROM {$tables['IMOVEIS_CATEGORIAS']} WHERE id = '{$id}'");
	return $name;
}


function getImovelCategoriasOptions($selected=NULL)
{
	global $db, $tables;

	$q1 = $db->get_results("SELECT id, titulo FROM {$tables['IMOVEIS_CATEGORIAS']} WHERE tipo=1 ORDER BY titulo ASC");
	$q2 = $db->get_results("SELECT id, titulo FROM {$tables['IMOVEIS_CATEGORIAS']} WHERE tipo=2 ORDER BY titulo ASC");

	// $ids = explode(',', $selected ?? '');
    $ids = preg_split('/[,-]+/', (string) ($selected ?? ''), -1, PREG_SPLIT_NO_EMPTY);

	$_html = [];
	
	// Tipo 1
	if ($q1) {
		$_html[] = '<optgroup label="'.e(getImovelTiposCategoria(1)).'">';
		
		foreach($q1 AS $rs) {
			$isSelected = in_array($rs->id, $ids) ? ' selected' : '';
			$titulo = e($rs->titulo);
			$_html[] = '<option value="'.$rs->id.'"'.$isSelected.'>'.$titulo.'</option>';
		}
		
		$_html[] = '</optgroup>';
	}

	// Tipo 2
	if ($q2) {
		$_html[] = '<optgroup label="'.e(getImovelTiposCategoria(2)).'">';
		
		foreach($q2 AS $rs) {
			$isSelected = in_array($rs->id, $ids) ? ' selected' : '';
			$titulo = e($rs->titulo);
			$_html[] = '<option value="'.$rs->id.'"'.$isSelected.'>'.$titulo.'</option>';
		}
		
		$_html[] = '</optgroup>';
	}
	
	return implode("\n", $_html);
}

function getImovelCategoriasComImoveisIds()
{
    global $db, $tables;

    static $cacheIds = null;

    if ($cacheIds !== null) {
        return $cacheIds;
    }

    $cacheIds = [];

    if (empty($tables['IMOVEIS']) || empty($tables['EMPREENDIMENTOS'])) {
        return $cacheIds;
    }

    $query = $db->get_results("SELECT e.categoria FROM {$tables['IMOVEIS']} AS i INNER JOIN {$tables['EMPREENDIMENTOS']} AS e ON e.id = i.id_empreendimento WHERE i.status = 1 AND e.categoria <> '' GROUP BY e.id");

    if (empty($query)) {
        return $cacheIds;
    }

    foreach ($query as $row) {
        $categorias = preg_split('/[,-]+/', (string) ($row->categoria ?? ''), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($categorias as $catId) {
            $catId = (int) trim((string) $catId);

            if ($catId > 0) {
                $cacheIds[$catId] = $catId;
            }
        }
    }

    $cacheIds = array_values($cacheIds);

    return $cacheIds;
}

function getImovelCategoriasCheck($name, $selected=NULL)
{
	global $db, $tables;

    $q1 = $db->get_results("SELECT id, titulo FROM {$tables['IMOVEIS_CATEGORIAS']} WHERE tipo=1 ORDER BY titulo ASC");
    $q2 = $db->get_results("SELECT id, titulo FROM {$tables['IMOVEIS_CATEGORIAS']} WHERE tipo=2 ORDER BY titulo ASC");

    $ids = preg_split('/[,-]+/', (string) ($selected ?? ''), -1, PREG_SPLIT_NO_EMPTY);
    $categoriasComImoveis = getImovelCategoriasComImoveisIds();

    $_html = [];


	$_html[] = '<div class="title ml0-mobile">'.getImovelTiposCategoria(1).'</div>';
	
	foreach($q1 AS $rs){
		$id      = $rs->id;

        if (!in_array((int) $id, $categoriasComImoveis, true)) {
            continue;
        }

		$inputId = "{$rs->titulo}_{$id}";
		$checked = in_array($id, $ids) ? ' checked' : '';
		$titulo  = e($rs->titulo);

		$_html[] = '<div class="item"><input id="'.$inputId.'" name="'.$name.'[]" value="'.$id.'" type="checkbox" '.$checked.' data-text="'.$titulo.'" />
		<label class="fa" for="'.$inputId.'"><span>'.$titulo.'</span></label></div>';
	}



    // Tipo 2 — só imprime se houver categorias com imóveis
    $q2Items = [];

    foreach($q2 AS $rs){
        $id      = $rs->id;

        if (!in_array((int) $id, $categoriasComImoveis, true)) {
            continue;
        }

        $inputId = "{$rs->titulo}_{$id}";
        $checked = in_array($id, $ids) ? ' checked' : '';
        $titulo  = e($rs->titulo);

        $q2Items[] = '<div class="item"><input id="'.$inputId.'" name="'.$name.'[]" value="'.$id.'" type="checkbox" '.$checked.' data-text="'.$titulo.'"/>
        <label class="fa" for="'.$inputId.'"><span>'.$titulo.'</span></label></div>';
    }

    if (!empty($q2Items)) {
        $_html[] = '<div class="title mt30">'.getImovelTiposCategoria(2).'</div>';
        $_html = array_merge($_html, $q2Items);
    }
	
	return implode("\n",$_html);
}


function getImovelTiposCategoria($selected=NULL, $rtn='value')
{
	global $aTiposCategoriaImovel;
	$array = $aTiposCategoriaImovel;

    $_html = [];

	if ($rtn == 'value')
	{
		foreach($array as $id => $text) if($selected == $id) $_html[] = $text;
	} else {
		foreach($array as $id => $text) $_html[] = '<option value="'.$id.'" '.($id==$selected&&$selected!=NULL ? 'selected="selected"' : '').'>'.$text.'</option>';
	}
	
	return implode("\n",$_html);
}


function getImovelCategoriasCheckDashboard($name, $selected=NULL)
{
	global $db, $tables;

	$q1 = $db->get_results("SELECT id, titulo FROM {$tables['IMOVEIS_CATEGORIAS']} WHERE tipo=1 ORDER BY titulo ASC");
	$q2 = $db->get_results("SELECT id, titulo FROM {$tables['IMOVEIS_CATEGORIAS']} WHERE tipo=2 ORDER BY titulo ASC");

	$ids = preg_split('/[,-]+/', (string) ($selected ?? ''), -1, PREG_SPLIT_NO_EMPTY);


	$_html[] = '<div class="box-tipo">';
	$_html[] = '<div class="title">'.getImovelTiposCategoria(1).'</div>';
	
	foreach($q1 AS $rs){
		$id      = $rs->id;
		$inputId = "{$rs->titulo}_{$id}";
		$checked = in_array($id, $ids) ? ' checked' : '';
		$titulo  = e($rs->titulo);

		$_html[] = '<div class="item"><input id="'.$inputId.'" name="'.$name.'[]" value="'.$id.'" type="checkbox" '.$checked.' data-text="'.$titulo.'" />
		<label class="fa" for="'.$inputId.'"><span>'.$titulo.'</span></label></div>';
	}

    $_html[] = '</div>';

    $_html[] = '<div class="box-tipo">';
	$_html[] = '<div class="title">'.getImovelTiposCategoria(2).'</div>';

	foreach($q2 AS $rs){
		$id      = $rs->id;
		$inputId = "{$rs->titulo}_{$id}";
		$checked = in_array($id, $ids) ? ' checked' : '';
		$titulo  = e($rs->titulo);

		$_html[] = '<div class="item"><input id="'.$inputId.'" name="'.$name.'[]" value="'.$id.'" type="checkbox" '.$checked.' data-text="'.$titulo.'"/>
		<label class="fa" for="'.$inputId.'"><span>'.$titulo.'</span></label></div>';
	}
	
    $_html[] = '</div>';

	return implode("\n",$_html);
}


function getImovelDiferenciaisCheck($name, $selected = NULL)
{
    global $_param;

    $opcoes = [
        // 'destaques'         => 'Destaques',
        'lancamentos'       => 'Lançamentos',
        'para_investidor'   => 'Para investidor',
        'alto_interesse'    => 'Alto interesse',
        'valor_abaixo_mercado' => 'Ótimo preço',
    ];

    $selecionados = preg_split('/[-,]+/', (string) ($selected ?? ''), -1, PREG_SPLIT_NO_EMPTY);
    $selecionados = array_map('trim', $selecionados);
    $tooltipParaInvestidor = $_param['investidor-tooltip'];

    $_html = [];
    // $_html[] = '<div class="title">Diferenciais</div>';

    foreach ($opcoes as $valor => $titulo) {
        $inputId = 'diferencial_' . str_replace(['-', ' '], '_', $valor);
        $checked = in_array($valor, $selecionados, true) ? ' checked' : '';

        if ($valor === 'para_investidor') {
            $_html[] = '<div class="item"><input id="' . $inputId . '" name="' . $name . '[]" value="' . $valor . '" type="checkbox"' . $checked . ' data-text="' . e($titulo) . '" />';
            $_html[] = '<label class="fa differential-label" for="' . $inputId . '"><span class="differential-label__text">' . e($titulo) . '</span><span class="differential-label__info" aria-hidden="true"><svg width="20px" height="20px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" stroke="#ff2c50" stroke-width="1.5"/><path d="M12 17V11" stroke="#ff2c50" stroke-width="1.5" stroke-linecap="round"/><circle cx="1" cy="1" r="1" transform="matrix(1 0 0 -1 11 9)" fill="#ff2c50"/></svg><span class="differential-label__tooltip">' . e($tooltipParaInvestidor) . '</span></span></label></div>';
            continue;
        }

        $_html[] = '<div class="item"><input id="' . $inputId . '" name="' . $name . '[]" value="' . $valor . '" type="checkbox"' . $checked . ' data-text="' . e($titulo) . '" />';
        $_html[] = '<label class="fa" for="' . $inputId . '"><span>' . e($titulo) . '</span></label></div>';
    }

    return implode("\n", $_html);
}




# ESTÁGIO DE OBRA
function getImovelEstagioObra($id)
{
	global $db, $tables;

	if( empty($id) ) return '';
	$name = $db->get_var("SELECT titulo FROM {$tables['IMOVEIS_TIPOS_LANCAMENTOS']} WHERE id = '{$id}'");
	return $name;
}

function getImovelEstagioObraOptions($id=NULL)
{
	global $db, $tables;

    $_html = [];

	$q = $db->get_results("SELECT id, titulo FROM {$tables['IMOVEIS_TIPOS_LANCAMENTOS']} WHERE status=1");

	foreach($q as $rs) $_html[] = '<option value="'.$rs->id.'" '.($rs->id==$id && $id!=NULL ? 'selected="selected"' : '').'>'.$rs->titulo.'</option>';
	
	return implode("\n",$_html);
}


function getImovelEstagioObraRadio($selected = null, $name = 'estagio_obra')
{
	global $db, $tables;

	$q = $db->get_results("SELECT id, titulo FROM {$tables['IMOVEIS_TIPOS_LANCAMENTOS']} WHERE status=1 ORDER BY id ASC");

	if (empty($q)) return '';

	$_html = [];
	// $_html[] = '<div class="box-tipo">';

	foreach ($q as $rs) {
		$id      = (int) $rs->id;
		$inputId = $name . '_' . $id;
		$checked = ($id == $selected) ? ' checked' : '';
		$titulo  = e($rs->titulo);

		$_html[] = '<div class="item">';
		$_html[] = '<input id="' . $inputId . '" name="' . $name . '" value="' . $id . '" type="radio"' . $checked . ' />';
		$_html[] = '<label class="fa" for="' . $inputId . '"><span>' . $titulo . '</span></label>';
		$_html[] = '</div>';
	}

	// $_html[] = '</div>';

	return implode("\n", $_html);
}


# TIPO DE LANCAMENTO
function getImovelTipoLancamentoNome($id)
{
	global $db, $tables;

	if( empty($id) ) return '';
	$name = $db->get_var("SELECT titulo FROM {$tables['IMOVEIS_TIPOS_LANCAMENTOS']} WHERE id = '{$id}'");
	return $name;
}


function getImovelTipoLancamentoOptions($id=NULL)
{
	global $db, $tables;

    $_html = [];
	$q = $db->get_results("SELECT id, titulo FROM {$tables['IMOVEIS_TIPOS_LANCAMENTOS']} WHERE status=1");

	foreach($q as $rs) $_html[] = '<option value="'.$rs->id.'" '.($rs->id==$id && $id!=NULL ? 'selected="selected"' : '').'>'.$rs->titulo.'</option>';
	
	return implode("\n",$_html);
}





function getImovelItensCaracteristicasCheck($selected=NULL, $field='carac', $tipo=1, $show_img=true, $enableAccordion=false)
{
	global $db, $tables;

	$id    = explode(",",$selected ?? '');
	$query = $db->get_results("SELECT id, titulo, imagem FROM {$tables['IMOVEIS_CARACTERISTICAS']} WHERE status=1 AND tipo={$tipo} ORDER BY titulo ASC");

    if( empty($query) ) return '';
    
	// Start accordion wrapper if enabled
	if( $enableAccordion ) {
		$_html[] = '<div class="accor-ask">';
	}

	$_html[] = '<div class="box-checkboxs vert">';

	foreach($query AS $rs)
	{
		if( $show_img )
		{
			if( $rs->imagem ){
				$IMG = HTTP_UPLOADS_ICO.$rs->imagem;
			}else{
				$IMG = HTTP_GESTOR . 'assets/img/check.svg';
			}
		}

		$_html[] = '<span>';

		if( $show_img ) $_html[] = '<img src="'.$IMG.'">';

		$_html[] = '<input name="'.$field.'[]" id="'.$field.'_'.$rs->id.'" value="'.$rs->id.'" type="checkbox" '.(in_array($rs->id, $id) ? 'checked' : "").'/>';
		$_html[] = '<label class="fa" for="'.$field.'_'.$rs->id.'"><span>'.$rs->titulo.'</span></label>';
		
		$_html[] = '</span>';
	}

	$_html[] = '</div>';

	// Close accordion wrapper if enabled
	if( $enableAccordion ) {
		$_html[] = '</div>';
	}

	return implode("\n",$_html);
}


function getImovelItensCaracteristicasDashboard($selected=NULL, $field='carac', $tipo=1)
{
	global $db, $tables;

	$id    = explode(",",$selected ?? '');
	$query = $db->get_results("SELECT id, titulo FROM {$tables['IMOVEIS_CARACTERISTICAS']} WHERE status=1 AND tipo={$tipo} ORDER BY titulo ASC");

    if( empty($query) ) return '';
    
	$_html[] = '<div class="box-tipo">';

	foreach($query AS $rs)
	{
		$_html[] = '<div class="item">';

		$_html[] = '<input name="'.$field.'[]" id="'.$field.'_'.$rs->id.'" value="'.$rs->id.'" type="checkbox" '.(in_array($rs->id, $id) ? 'checked' : "").'/>';
		$_html[] = '<label class="fa" for="'.$field.'_'.$rs->id.'"><span>'.$rs->titulo.'</span></label>';
		
		$_html[] = '</div>';
	}

	$_html[] = '</div>';

	return implode("\n",$_html);
}



# CONSTRUTORA
function getConstrutoraField($id, $field='razao_social')
{
	global $db, $tables;

	if( empty($id) ) return '';
	$titulo = $db->get_var("SELECT {$field} FROM {$tables['CONSTRUTORAS']} WHERE id='{$id}'");
	return $titulo;
}


function getConstrutorasOptions($id=NULL)
{
	global $db, $tables;
    $_html = [];
    $q = $db->get_results("SELECT id, nome_fantasia, razao_social FROM {$tables['CONSTRUTORAS']} WHERE status=1 ORDER BY nome_fantasia ASC, razao_social ASC");
    foreach($q as $rs) {
        $nomeFantasia = trim((string) ($rs->nome_fantasia ?? ''));
        $nomeFantasia = $nomeFantasia !== '' ? $nomeFantasia : trim((string) ($rs->razao_social ?? ''));
        $_html[] = '<option value="'.$rs->id.'" '.($rs->id==$id && $id!=NULL ? 'selected="selected"' : '').'>'.$nomeFantasia.'</option>';
    }
	return implode("\n",$_html);
}


function getPlanosAnunciosOptions($id=NULL)
{
    global $db, $tables;
    $_html = [];

    $q = $db->get_results("SELECT id, titulo, permitir_destaques, permitir_empreendimento_adicional, valor, valor_promocional FROM {$tables['PLANOS_ANUNCIOS']} WHERE status=1 AND tipo_plano = 'construtora' ORDER BY id ASC");
    foreach($q as $rs) {
        $permiteDestaques = (int) ($rs->permitir_destaques ?? 0) > 0 ? 1 : 0;
        $permiteEmpreendimentoAdicional = (int) ($rs->permitir_empreendimento_adicional ?? 0) > 0 ? 1 : 0;
        $valorPlano = (float) ($rs->valor_promocional ?? 0) > 0 ? (float) ($rs->valor_promocional ?? 0) : (float) ($rs->valor ?? 0);
        $_html[] = '<option value="'.$rs->id.'" data-permite-destaques="'.$permiteDestaques.'" data-permite-empreendimento-adicional="'.$permiteEmpreendimentoAdicional.'" data-valor-plano="'.number_format($valorPlano, 2, '.', '').'" '.($rs->id==$id && $id!=NULL ? 'selected="selected"' : '').'>'.$rs->titulo.'</option>';
    }

    return implode("\n", $_html);
}


function getEmpreendimentosOptions($id = NULL)
{
	global $db, $tables;
	$_html = [];
	$q = $db->get_results("SELECT id, titulo FROM {$tables['EMPREENDIMENTOS']} WHERE status=1 ORDER BY titulo ASC");
	foreach ($q as $rs) {
		$_html[] = '<option value="' . $rs->id . '" ' . ($rs->id == $id && $id != NULL ? 'selected="selected"' : '') . '>' . e($rs->titulo) . '</option>';
	}
	return implode("\n", $_html);
}


function getOrigensLeadOptions($selected = '')
{
	global $db, $tables;
	$_html = [];

	// Mapeamento de labels amigáveis para cada origem
	$labels = [
		'whatsapp'                           => 'WhatsApp',
		'fale_conosco'                       => 'Fale Conosco',
		'mensagem_card'                      => 'Mensagem (Card)',
		'fale_conosco_pagina_construtora'    => 'Fale Conosco (Pág. Construtora)',
		'form_financiamento_imovel'          => 'Financiamento (Imóvel)',
		'form_duvidas_imovel'                => 'Dúvidas (Imóvel)',
		'form_interesse_imovel'              => 'Interesse (Imóvel)',
		'form_interesse'                     => 'Interesse',
		'anuncie'                            => 'Anuncie',
	];

	$origens = $db->get_results("SELECT DISTINCT origem FROM {$tables['CONSTRUTORAS_LEADS']} WHERE origem IS NOT NULL AND origem != '' ORDER BY origem ASC");

	foreach ($origens as $rs) {
		$origem = trim((string) $rs->origem);
		if ($origem === '') continue;

		$label = $labels[$origem] ?? ucfirst(str_replace(['_', '-'], ' ', $origem));
		$_html[] = '<option value="' . e($origem) . '" ' . ($origem === $selected ? 'selected="selected"' : '') . '>' . e($label) . '</option>';
	}

	return implode("\n", $_html);
}


function showCaracteristica($iconPath, $value, $suffix = '', $leg = false, $alt = '') {
    if (! $value) return '';

	ob_start();
	
	// Mapa de ícones com dimensões pré-definidas (SVGs fixos)
	$iconsMap = [
		'icons/metragem.svg' => ['width' => 18, 'height' => 18],
		'icons/bed.svg'      => ['width' => 24, 'height' => 21],
		'icons/bathroom.svg' => ['width' => 19, 'height' => 21],
		'icons/car.svg'      => ['width' => 25, 'height' => 19],
	];
	
	$iconFile = basename($iconPath);
	$iconKey  = "icons/{$iconFile}";
	$iconDims = $iconsMap[$iconKey] ?? ['width' => 24, 'height' => 24];
	
	?>
    <div class="columns is-mobile is-multiline is-vcentered mb0">
		<?php if ($leg) : ?>
    	<div class="column is-12 leg pb0"><?php echo $leg; ?></div>
		<?php endif; ?>

    	<div class="column is-narrow pr5">
    		<img src="<?php echo IMG . e($iconPath); ?>" alt="<?php echo e($alt); ?>" width="<?php echo $iconDims['width']; ?>" height="<?php echo $iconDims['height']; ?>">
    	</div>
    	<div class="column pl5 pr5-mobile"><?php echo e($value); ?> <?php if ($suffix !== '') echo e($suffix); ?></div>
	</div>
   	<?php
    return ob_get_clean();
}


function renderCardTags($rs) {
    $isLancamento = isImovelLancamento($rs->data_lancamento ?? null);
    $isValorAbaixoMercado = !empty($rs->valor_abaixo_mercado);
    
    if(!$isLancamento && empty($rs->para_investidor) && empty($rs->destaque) && !$isValorAbaixoMercado) {
        return false;
    }
    
    ob_start();
    ?>
    <div class="tags">
        <!-- <div class="tag"><?php //echo getImovelCategoria($rs->categoria); ?></div> -->
        <!-- <div class="tag">ALTA VALORIZAÇÃO</div> -->
        <?php
        if($isLancamento) { echo '<div class="tag">Lançamento</div>'; }
        if($isValorAbaixoMercado) { echo '<div class="tag is-3">Ótimo preço</div>'; }
        if($rs->para_investidor) { echo '<div class="tag is-2">Para investidor</div>'; }
        if($rs->destaque) { echo '<div class="tag is-5">Destaque</div>'; }
        ?>
    </div>
    <?php
    return ob_get_clean();
}


function renderCardFigureMeta($rs) {
    $plantaTipo = trim((string) ($rs->planta_tipo ?? ''));
    $isVisitado = isClienteImovelVisitado((int) ($rs->id ?? 0));

    if ($plantaTipo === '' && !$isVisitado) {
        return '';
    }

    ob_start();
    ?>
    <div class="tags is-bottom"> 
        <?php if ($plantaTipo !== '') : ?>
        <span class="tag is-6"> PLANTA <?= e($plantaTipo); ?> </span>
        <?php endif; ?>

        <?php if ($isVisitado) : ?>
        <span class="tag is-4"> <i class="fa fa-eye mr5"></i> Visto </span>
        <?php endif; ?>

    </div>
    <?php
    return ob_get_clean();
}


function renderCardCaracteristicas($rs, $layout='vertical', $hideFavoriteIcon = false) {

    $isFavorito = isClienteImovelFavorito((int) $rs->id);

    ob_start();
    ?>
    <div class="fs-14 is-flex gp25 gp15-tablet gp20-mobile has-text-weight-bold is-relative">
        <?php echo showCaracteristica('icons/metragem.svg', $rs->carac_metragem, 'm²', '', 'Metragem'); ?>
        <?php echo showCaracteristica('icons/bed.svg', $rs->carac_quartos, '', '', 'Quartos'); ?>
        <?php echo showCaracteristica('icons/bathroom.svg', $rs->carac_banheiros, '', '', 'Banheiros'); ?>
        <?php echo showCaracteristica('icons/car.svg', $rs->carac_garagens, '', '', 'Garagens'); ?>

        <?php if ($layout === 'vertical' && !$hideFavoriteIcon) : ?>
		<div class="bt-favorite color-primary <?= $isFavorito ? 'is-active' : ''; ?>" data-imovel-id="<?= (int) $rs->id; ?>"><i class="fa fa-lg <?= $isFavorito ? 'fa-heart' : 'fa-heart-o'; ?>"></i></div>
		<?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}


function isImovelLancamento($dataLancamento, $lancamentoDias = null)
{
    global $_param;

    $lancamentoDias = (int) ($lancamentoDias ?? ($_param['imovel-lancamento-dias'] ?? 180));

    if (empty($dataLancamento)) {
        return false;
    }

    $dataLancamento = DateTime::createFromFormat('Y-m-d', substr((string) $dataLancamento, 0, 10));

    if (!$dataLancamento instanceof DateTime) {
        return false;
    }

    $hoje = new DateTime('today');
    $diffDias = $hoje->diff($dataLancamento)->days;

    return $dataLancamento > $hoje || $diffDias <= $lancamentoDias;
}


function renderCardEndereco($rs, $cidadesCache = null) {
    ob_start();
    
    // Usar cache se disponível (otimização N+1), senão fazer query tradicional
    if ($cidadesCache !== null && isset($cidadesCache[$rs->cidade])) {
        $cidadeNome = $cidadesCache[$rs->cidade];
    } else {
        $cidadeNome = get_cidade_nome($rs->cidade);
    }
    ?>
    <address>
        <p class="mt10 fs-18"><?php echo $rs->bairro.', '.$cidadeNome.' - '.strtoupper($rs->estado); ?></p>
        <!-- <p class="fs-14"><?php echo $rs->endereco.', '.$rs->numero; ?></p> -->
    </address>
    <?php
    return ob_get_clean();
}


function renderCardSlides($IMGS, $titulo, $layout = 'vertical') {
    ob_start();
    $isHorizontal = ($layout === 'horizontal');
    ?>
    <div class="swiper slide-thumbs">
        <div class="swiper-wrapper">
            <?php
            if (!empty($IMGS) && is_iterable($IMGS)) {
                foreach ($IMGS as $rsImg) {
                    $IMG        = $rsImg->arquivo;
                    $tbImgPath  = HTTP_UPLOADS_IMOVEIS . 'tb-' . $IMG;
                    $IMG_WEBP   = altera_ext_webp($tbImgPath);
                    $altText    = e($titulo ?? '');
                    ?>
                    <div class="swiper-slide">
                        <picture>
                            <?php if ($isHorizontal) : ?>
                            <?php $mdImgPath  = HTTP_UPLOADS_IMOVEIS . 'md-' . $IMG; ?>
                            <?php $mdIMG_WEBP = altera_ext_webp($mdImgPath); ?>
                            <source srcset="<?= $mdIMG_WEBP; ?>" type="image/webp" media="(min-width: 768px) and (max-width: 1024px)">
                            <source srcset="<?= $mdImgPath; ?>"  type="image/jpeg" media="(min-width: 768px) and (max-width: 1024px)">
                            <?php endif; ?>

                            <source srcset="<?= $IMG_WEBP; ?>"   type="image/webp">
                            <source srcset="<?= $tbImgPath; ?>"  type="image/jpeg">
                            <img src="<?= $IMG_WEBP; ?>" alt="<?= $altText; ?>" fetchpriority="high" width="404" height="296">
                        </picture>
                    </div>
                    <?php
                }
            } else {
                ?>
                <div class="swiper-slide">
                    <picture>
                        <img src="<?=IMG . 'no-image.jpg'; ?>" alt="sem imagem" loading="lazy">
                    </picture>
                </div>
                <?php
            }
            ?>
        </div>
        <?php if ( count($IMGS ?? []) > 1 ) : ?>
        <div class="swiper-button-prev inner-prev"></div>
        <div class="swiper-button-next inner-next"></div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}


function renderQuantityButtons($name, $selectedValue = null, $max = 4) {
	$buttons = [];
	for ($i = 1; $i <= $max; $i++) {
		$active = ($selectedValue == $i) ? 'is-active' : '';
        $label = ($i === (int) $max) ? '+' . $i : (string) $i;
        $buttons[] = '<button class="button qtd-'.$name.' '.$active.'" type="button" data-name="'.$name.'" data-value="'.$i.'">'.$label.'</button>';
	}
	return implode("\n", $buttons);
}


function generateSearchFields($dados) {
    return [
        'busca_cidade'   => clean_string($dados['cidade']),
        'busca_bairro'   => clean_string($dados['cidade']) . '_' . clean_string($dados['bairro']) . '_' . clean_string($dados['estado']),
        'busca_endereco' => clean_string($dados['endereco'])
    ];
}



function getTipoCaracteristicaImovel($selected=NULL, $rtn='value')
{
	global $aTipoCaracteristicasImovel;
	$array = $aTipoCaracteristicasImovel;

    $_html = [];

	if ($rtn == 'value')
	{
		foreach($array as $id => $text) if($selected == $id) $_html[] = $text;
	} else {
		foreach($array as $id => $text) $_html[] = '<option value="'.$id.'" '.($id==$selected && $selected!=NULL ? 'selected="selected"' : '').'>'.$text.'</option>';
	}

	if( is_array($_html) ) return implode("\n",$_html);
}




function buscarRestaurantesProximos($latitude, $longitude, $radius = 1500) {
	global $_param;

    $apiKey = $_param['google_api_key']; 
    
    // Nearby Search API
    $url = "https://maps.googleapis.com/maps/api/place/nearbysearch/json?" . http_build_query([
        'location' => "{$latitude},{$longitude}",
        'radius' => $radius, // em metros
        'type' => 'restaurant',
        'key' => $apiKey,
        'language' => 'pt-BR'
    ]);
    
    $response = file_get_contents($url);
    $data = json_decode($response, true);
    
    if ($data['status'] === 'OK') {
        return $data['results'];
    }
    
    return [];
}




/**
 * Get coordinates (latitude, longitude) from address using Google Geocoding API
 * 
 * @param string $address Full address to geocode
 * @return array|null Array with 'lat' and 'lng' keys or null on failure
 */
function getCoordinatesFromAddress($address)
{
    global $_param;
    
    if (empty($address)) return null;
    
    // Chave server-side (sem restrição HTTP referrer) — necessária para Geocoding API via file_get_contents
    $apiKey = $_param['google-maps-key-server-side'] ?? $_param['google-maps-key'] ?? '';
    if (empty($apiKey)) return null;
    
    $url = "https://maps.googleapis.com/maps/api/geocode/json?" . http_build_query([
        'address'  => $address,
        'key' 	   => $apiKey,
        'language' => 'pt-BR'
    ]);
    
    $response = @file_get_contents($url);
    if ($response === false) return null;
    
    $data = json_decode($response, true);
    
    if ($data['status'] === 'OK' && !empty($data['results'][0])) {
        $location = $data['results'][0]['geometry']['location'];
        return [
            'lat' => $location['lat'],
            'lng' => $location['lng']
        ];
    }
    
    return null;
}


/**
 * Calculate distance between two coordinates using Haversine formula
 * 
 * @param float $lat1 Latitude of point 1
 * @param float $lng1 Longitude of point 1
 * @param float $lat2 Latitude of point 2
 * @param float $lng2 Longitude of point 2
 * @param string $unit Unit of measurement: 'km' (kilometers) or 'm' (meters)
 * @return float Distance in the specified unit
 */
function calculateDistance($lat1, $lng1, $lat2, $lng2, $unit = 'km')
{
    $earthRadius = 6371; // Earth's radius in kilometers
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLng / 2) * sin($dLng / 2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $distance = $earthRadius * $c;
    
    return $unit === 'm' ? $distance * 1000 : $distance;
}


/**
 * Map a UI category to the Google Places types it should aggregate.
 * The Proximidades list and the map share this mapping, so what shows in one
 * always matches the other. Broaden coverage by adding types to a category.
 */
function getNearbyCategoryTypes($category)
{
    $map = [
        'restaurant'  => ['restaurant', 'cafe', 'bakery'],
        'gym'         => ['gym'],
        'school'      => ['school', 'primary_school', 'secondary_school'],
        'pharmacy'    => ['pharmacy', 'drugstore'],
        'hospital'    => ['hospital'],
        'supermarket' => ['supermarket'],
        'park'        => ['park'],
        'bus_stop'    => ['bus_station', 'transit_station'],
    ];

    return $map[$category] ?? [$category];
}


function getNearbyCategorySearches($category)
{
    if ($category === 'bus_stop') {
        return [
            ['type' => 'bus_station'],
            ['type' => 'transit_station', 'keyword' => 'ponto de ônibus'],
            ['type' => 'transit_station', 'keyword' => 'terminal de ônibus'],
        ];
    }

    $searches = [];
    foreach (getNearbyCategoryTypes($category) as $placeType) {
        $searches[] = ['type' => $placeType];
    }

    return $searches;
}


function getNearbyAcceptedTypes($category)
{
    $map = [
        'restaurant'  => ['restaurant', 'cafe', 'bakery', 'meal_delivery', 'meal_takeaway'],
        'gym'         => ['gym'],
        'school'      => ['school', 'primary_school', 'secondary_school', 'university'],
        'pharmacy'    => ['pharmacy', 'drugstore'],
        'hospital'    => ['hospital'],
        'supermarket' => ['supermarket', 'grocery_or_supermarket', 'convenience_store'],
        'park'        => ['park'],
        'bus_stop'    => ['bus_stop', 'bus_station', 'transit_station'],
    ];

    return $map[$category] ?? getNearbyCategoryTypes($category);
}


function placeMatchesNearbyTypes(array $place, array $acceptedTypes)
{
    if (empty($acceptedTypes)) {
        return true;
    }

    $placeTypes = $place['types'] ?? [];
    if (empty($placeTypes) || !is_array($placeTypes)) {
        return false;
    }

    return !empty(array_intersect($acceptedTypes, $placeTypes));
}


/**
 * Fetch nearby places from Google for several types at once (in parallel),
 * ranked by distance so the closest spots are always returned (prominence
 * ranking would drop small nearby places in favor of farther popular ones).
 *
 * @return array Raw, merged Google "results" (not deduped or sorted yet)
 */
function fetchNearbyFromGoogle($latitude, $longitude, array $searches, $apiKey)
{
    $normalizedSearches = [];
    foreach ($searches as $search) {
        if (is_array($search)) {
            $placeType = trim($search['type'] ?? '');
            $keyword   = trim($search['keyword'] ?? '');
        } else {
            $placeType = trim($search);
            $keyword   = '';
        }

        if ($placeType === '') {
            continue;
        }

        $key = $placeType . '|' . $keyword;
        $normalizedSearches[$key] = [
            'type'    => $placeType,
            'keyword' => $keyword,
        ];
    }

    $normalizedSearches = array_values($normalizedSearches);
    if (empty($normalizedSearches)) {
        return [];
    }

    $mh = curl_multi_init();
    $handles = [];

    foreach ($normalizedSearches as $i => $search) {
        $params = [
            'location' => "{$latitude},{$longitude}",
            'rankby'   => 'distance', // nearest first; cannot be combined with radius
            'type'     => $search['type'],
            'key'      => $apiKey,
            'language' => 'pt-BR'
        ];

        if ($search['keyword'] !== '') {
            $params['keyword'] = $search['keyword'];
        }

        $url = "https://maps.googleapis.com/maps/api/place/nearbysearch/json?" . http_build_query($params);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);

        curl_multi_add_handle($mh, $ch);
        $handles[$i] = $ch;
    }

    $running = null;
    do {
        $status = curl_multi_exec($mh, $running);
        if ($running) {
            curl_multi_select($mh, 1.0);
        }
    } while ($running > 0 && $status === CURLM_OK);

    $merged = [];
    foreach ($handles as $ch) {
        $response = curl_multi_getcontent($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        if (empty($response)) {
            continue;
        }

        $data = json_decode($response, true);
        if (($data['status'] ?? '') === 'OK' && !empty($data['results'])) {
            foreach ($data['results'] as $place) {
                $merged[] = $place;
            }
        }
    }
    curl_multi_close($mh);

    return $merged;
}


/**
 * Keep only places within $radius meters (already nearest-first) and cap to $limit.
 */
function filterNearbyResults(array $places, $radius, $limit, array $acceptedTypes = [])
{
    $within = array_filter($places, function ($p) use ($radius, $acceptedTypes) {
        if (!placeMatchesNearbyTypes($p, $acceptedTypes)) {
            return false;
        }

        return ($p['distance']['meters'] ?? PHP_INT_MAX) <= $radius;
    });

    return array_slice(array_values($within), 0, $limit);
}


function getNearbyPlacesCacheDirectory()
{
    $cacheDir = APP_CACHE . 'maps-local-nearby' . DIRECTORY_SEPARATOR;

    if (!is_dir($cacheDir) && !@mkdir($cacheDir, 0775, true) && !is_dir($cacheDir)) {
        error_log('Não foi possível criar o diretório de cache de locais próximos: ' . $cacheDir);
        return null;
    }

    return $cacheDir;
}


function acquireNearbyPlacesCacheLock($cacheDir, $mode)
{
    $lock = @fopen($cacheDir . '.cache.lock', 'c');
    if ($lock === false) {
        error_log('Não foi possível abrir o lock do cache de locais próximos: ' . $cacheDir);
        return false;
    }

    if (!flock($lock, $mode)) {
        error_log('Não foi possível bloquear o cache de locais próximos: ' . $cacheDir);
        fclose($lock);
        return false;
    }

    return $lock;
}


function releaseNearbyPlacesCacheLock($lock)
{
    flock($lock, LOCK_UN);
    fclose($lock);
}


function decodeNearbyPlacesCacheFile($contents, $cacheFile)
{
    $entry = json_decode($contents, true);
    if (!is_array($entry) || !isset($entry['expires']) || !isset($entry['data']) || !is_array($entry['data'])) {
        $detail = json_last_error() === JSON_ERROR_NONE ? '' : ' (' . json_last_error_msg() . ')';
        error_log('Arquivo inválido no cache de locais próximos: ' . $cacheFile . $detail);
        return null;
    }

    return $entry;
}


function readNearbyPlacesCacheFile($cacheFile)
{
    $contents = @file_get_contents($cacheFile);
    if ($contents === false) {
        error_log('Não foi possível ler o cache de locais próximos: ' . $cacheFile);
        return null;
    }

    return decodeNearbyPlacesCacheFile($contents, $cacheFile);
}


function readNearbyPlacesCacheEntry($cacheDir, $cacheKey)
{
    $cacheFile = $cacheDir . $cacheKey . '.json';
    if (!is_file($cacheFile)) {
        return null;
    }

    $lock = acquireNearbyPlacesCacheLock($cacheDir, LOCK_SH);
    if ($lock === false) {
        return null;
    }

    $entry = readNearbyPlacesCacheFile($cacheFile);
    releaseNearbyPlacesCacheLock($lock);

    if ($entry === null || (int) $entry['expires'] <= time()) {
        return null;
    }

    return $entry;
}


function writeNearbyPlacesCacheFile($cacheFile, array $entry)
{
    $contents = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($contents === false) {
        error_log('Não foi possível serializar o cache de locais próximos: ' . json_last_error_msg());
        return false;
    }

    $file = @fopen($cacheFile, 'c+');
    if ($file === false) {
        error_log('Não foi possível abrir o cache de locais próximos para gravação: ' . $cacheFile);
        return false;
    }

    if (!ftruncate($file, 0) || !rewind($file)) {
        error_log('Não foi possível preparar o arquivo de cache de locais próximos: ' . $cacheFile);
        fclose($file);
        return false;
    }

    $written = fwrite($file, $contents);
    $saved = $written === strlen($contents) && fflush($file);
    if (!$saved) {
        error_log('Gravação incompleta no cache de locais próximos: ' . $cacheFile);
    }

    fclose($file);
    return $saved;
}


function writeNearbyPlacesCacheEntry($cacheDir, $cacheKey, array $entry)
{
    $lock = acquireNearbyPlacesCacheLock($cacheDir, LOCK_EX);
    if ($lock === false) {
        return false;
    }

    $saved = writeNearbyPlacesCacheFile($cacheDir . $cacheKey . '.json', $entry);
    releaseNearbyPlacesCacheLock($lock);

    return $saved;
}


function getLegacyNearbyPlacesCacheFiles()
{
    $candidates = [
        APP_CACHE . 'maps-local-nearby.php',
        APP . 'cache' . DIRECTORY_SEPARATOR . 'maps-local-nearby.php'
    ];
    $legacyFiles = [];

    foreach ($candidates as $candidate) {
        if (!is_file($candidate)) {
            continue;
        }

        $path = realpath($candidate);
        $legacyFiles[$path !== false ? $path : $candidate] = $path !== false ? $path : $candidate;
    }

    return array_values($legacyFiles);
}


function migrateLegacyNearbyPlacesCache($cacheDir)
{
    $migrationMarker = $cacheDir . '.legacy-migration-complete';
    if (is_file($migrationMarker)) {
        return;
    }

    if (empty(getLegacyNearbyPlacesCacheFiles())) {
        return;
    }

    $lock = acquireNearbyPlacesCacheLock($cacheDir, LOCK_EX);
    if ($lock === false) {
        return;
    }

    if (is_file($migrationMarker)) {
        releaseNearbyPlacesCacheLock($lock);
        return;
    }

    $legacyFiles = getLegacyNearbyPlacesCacheFiles();
    $filesToRemove = [];
    $writeFailed = false;

    foreach ($legacyFiles as $legacyFile) {
        try {
            $legacyData = include $legacyFile;
        } catch (ParseError $e) {
            error_log('Não foi possível migrar o cache legado de locais próximos: ' . $e->getMessage());
            continue;
        }

        if (!is_array($legacyData)) {
            error_log('O cache legado de locais próximos não contém uma lista válida: ' . $legacyFile);
            continue;
        }

        $filesToRemove[] = $legacyFile;

        foreach ($legacyData as $cacheKey => $entry) {
            if (!preg_match('/^[a-f0-9]{32}$/i', (string) $cacheKey) ||
                !is_array($entry) ||
                !isset($entry['expires']) ||
                !isset($entry['data']) ||
                !is_array($entry['data']) ||
                (int) $entry['expires'] <= time()) {
                continue;
            }

            $cacheFile = $cacheDir . $cacheKey . '.json';
            $existingEntry = is_file($cacheFile) ? readNearbyPlacesCacheFile($cacheFile) : null;
            if ($existingEntry !== null && (int) $existingEntry['expires'] >= (int) $entry['expires']) {
                continue;
            }

            if (!writeNearbyPlacesCacheFile($cacheFile, $entry)) {
                $writeFailed = true;
                break 2;
            }
        }
    }

    if (!$writeFailed) {
        if (@file_put_contents($migrationMarker, (string) time(), LOCK_EX) === false) {
            error_log('Não foi possível registrar a migração do cache de locais próximos: ' . $migrationMarker);
        } else {
            foreach ($filesToRemove as $legacyFile) {
                if (!@unlink($legacyFile) && is_file($legacyFile)) {
                    error_log('Não foi possível remover o cache legado de locais próximos: ' . $legacyFile);
                }
            }
        }
    }

    releaseNearbyPlacesCacheLock($lock);
}


function cleanupNearbyPlacesCache($cacheDir)
{
    $lastCleanup = $cacheDir . '.last-cleanup';
    clearstatcache(true, $lastCleanup);
    if (is_file($lastCleanup) && time() - filemtime($lastCleanup) < 86400) {
        return;
    }

    $lock = acquireNearbyPlacesCacheLock($cacheDir, LOCK_EX);
    if ($lock === false) {
        return;
    }

    clearstatcache(true, $lastCleanup);
    if (is_file($lastCleanup) && time() - filemtime($lastCleanup) < 86400) {
        releaseNearbyPlacesCacheLock($lock);
        return;
    }

    $cacheFiles = glob($cacheDir . '*.json');
    if ($cacheFiles === false) {
        error_log('Não foi possível listar o cache de locais próximos: ' . $cacheDir);
        releaseNearbyPlacesCacheLock($lock);
        return;
    }

    foreach ($cacheFiles as $cacheFile) {
        $entry = readNearbyPlacesCacheFile($cacheFile);
        if ($entry !== null && (int) $entry['expires'] > time()) {
            continue;
        }

        if (!@unlink($cacheFile) && is_file($cacheFile)) {
            error_log('Não foi possível remover uma entrada expirada do cache: ' . $cacheFile);
        }
    }

    if (!@touch($lastCleanup)) {
        error_log('Não foi possível atualizar o controle de limpeza do cache: ' . $lastCleanup);
    }

    releaseNearbyPlacesCacheLock($lock);
}


/**
 * Get nearby places for a category, aggregated across multiple Google types.
 *
 * One cache entry per location+category stores the nearest ~30 places (sorted
 * by distance). The same entry powers both the Proximidades list and the map:
 * callers decide how many ($limit) and how far ($radius, meters) to show, so the
 * list (few, close) is always a subset of the map (more, farther).
 *
 * @param float|null $latitude  Latitude coordinate
 * @param float|null $longitude Longitude coordinate
 * @param string     $type      Category key (restaurant, supermarket, school, gym, pharmacy, hospital, park, bus_stop)
 * @param string     $address   Fallback address if coordinates not provided
 * @param int        $limit     Max number of results to return
 * @param int        $radius    Max distance to include, in meters
 * @param bool       $debug     Enable debug mode
 * @return array Array of places or debug info
 */
function getNearbyPlaces($latitude = null, $longitude = null, $type = 'restaurant', $address = '', $limit = 3, $radius = 1500, $debug = false)
{
    global $_param;

    // Get coordinates from address if not provided
    if (empty($latitude) || empty($longitude)) {
        if (empty($address)) {
            return $debug ? ['error' => 'Nenhuma coordenada ou endereço fornecido'] : [];
        }

        $coords = getCoordinatesFromAddress($address);
        if (empty($coords)) {
            return $debug ? ['error' => 'Não foi possível obter coordenadas do endereço'] : [];
        }

        $latitude  = $coords['lat'];
        $longitude = $coords['lng'];
    }

    $googleTypes    = getNearbyCategoryTypes($type);
    $acceptedTypes  = getNearbyAcceptedTypes($type);
    $googleSearches = getNearbyCategorySearches($type);

    // Cache by location + category + mapped Google types. A generous nearest-first set is stored and
    // sliced/filtered on return, so the list and the map read the SAME cached data.
    $cacheKey  = md5('nearby_v3_' . $latitude . '_' . $longitude . '_' . $type . '_' . json_encode($googleSearches));
    $cacheDir = null;

    if (!$debug) {
        $cacheDir = getNearbyPlacesCacheDirectory();
        if ($cacheDir !== null) {
            migrateLegacyNearbyPlacesCache($cacheDir);
            cleanupNearbyPlacesCache($cacheDir);

            $cacheEntry = readNearbyPlacesCacheEntry($cacheDir, $cacheKey);
            if ($cacheEntry !== null) {
                return filterNearbyResults($cacheEntry['data'], $radius, $limit, $acceptedTypes);
            }
        }
    }

    // Chave server-side (sem restrição HTTP referrer) — necessária para Places API via cURL
    $apiKey = $_param['google-maps-key-server-side'] ?? $_param['google-maps-key'] ?? '';
    if (empty($apiKey)) {
        return $debug ? ['error' => 'API Key não configurada'] : [];
    }

    // Fetch every Google type for this category (in parallel), ranked by distance
    $rawResults  = fetchNearbyFromGoogle($latitude, $longitude, $googleSearches, $apiKey);
    $rawResults  = array_values(array_filter($rawResults, function ($place) use ($acceptedTypes) {
        return placeMatchesNearbyTypes($place, $acceptedTypes);
    }));

    if ($debug) {
        return [
            'category'      => $type,
            'google_types'  => $googleTypes,
            'google_searches' => $googleSearches,
            'accepted_types' => $acceptedTypes,
            'results_count' => count($rawResults ?? [])
        ];
    }

    if (empty($rawResults)) {
        return [];
    }

    // Dedupe by place_id (a single place can match more than one type)
    $unique = [];
    foreach ($rawResults as $place) {
        if (!isset($place['geometry']['location'])) {
            continue;
        }
        $id = $place['place_id']
            ?? (($place['name'] ?? '') . '@' . $place['geometry']['location']['lat'] . ',' . $place['geometry']['location']['lng']);
        if (!isset($unique[$id])) {
            $unique[$id] = $place;
        }
    }
    $results = array_values($unique);

    // Add distance and strip heavy/unused fields
    foreach ($results as &$place) {
        $placeLat = $place['geometry']['location']['lat'];
        $placeLng = $place['geometry']['location']['lng'];

        $distanceM  = calculateDistance($latitude, $longitude, $placeLat, $placeLng, 'm');
        $distanceKm = calculateDistance($latitude, $longitude, $placeLat, $placeLng, 'km');

        $place['distance'] = [
            'meters' => round($distanceM),
            'km'     => round($distanceKm, 2),
            'text'   => $distanceM < 1000 ? round($distanceM) . ' m' : round($distanceKm, 1) . ' km'
        ];

        unset(
            $place['photos'],
            $place['opening_hours'],
            $place['rating'],
            $place['user_ratings_total'],
            $place['international_phone_number'],
            $place['icon'],
            $place['icon_background_color'],
            $place['icon_mask_base_uri'],
            $place['reference'],
            $place['scope'],
            $place['price_level'],
            $place['plus_code'],
            $place['place_id']
        );
    }
    unset($place);

    // Sort by distance (nearest first) and keep a generous set for the cache
    usort($results, function ($a, $b) {
        return ($a['distance']['meters'] ?? PHP_INT_MAX) <=> ($b['distance']['meters'] ?? PHP_INT_MAX);
    });
    $results = array_slice($results, 0, max(30, (int) $limit));

    if ($cacheDir !== null) {
        writeNearbyPlacesCacheEntry($cacheDir, $cacheKey, [
                'data'    => $results,
                'expires' => time() + (7 * 24 * 60 * 60)
        ]);
    }

    return filterNearbyResults($results, $radius, $limit, $acceptedTypes);
}


function getImoveisLancamentos(int $limit = 20) {
    require_once APP_CONTROLLERS . 'ImoveisController.php';
    return App\Controllers\ImoveisController::getImoveisLancamentos($limit);
}

function getPrincipaisBuscas() {
    require_once APP_CONTROLLERS . 'ImoveisController.php';
    return App\Controllers\ImoveisController::getSearchHistory(12, true);
}
