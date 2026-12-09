<?php

/*
|--------------------------------------------------------------------------
| SET BASE MODEL
|--------------------------------------------------------------------------
*/

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';


class Empreendimento extends BaseModel {

    public static function getTable() {
        global $tables;
        return $tables['EMPREENDIMENTOS'];
    }

    /**
     * Buscar imagens do empreendimento
     * @param int $id_empreendimento ID do empreendimento
     * @param int|null $limit Quantidade de imagens a retornar (null = todas)
     * @param string $categoria Categoria das imagens (geral, fachada, etc)
     * @return array|object|string|false Resultado da consulta
     */
    public static function getImagens($id_empreendimento, $limit = null, $categoria = null) {
        global $tables;
        
        if (empty($id_empreendimento)) return false;
        
        $query = self::find($tables['EMPREENDIMENTOS_IMG'])
            ->select('id, arquivo, legenda')
            ->where('ativo', 1)
            ->where('id_galeria', $id_empreendimento);
        
        if ($categoria) {
            $query->where('categoria', $categoria);
        }
        
        $query->orderBy('ordem', 'asc');
        
        // Se limit = 1, retorna apenas o campo 'arquivo' da primeira imagem
        if ($limit == 1) {
            $result = $query->first();
            return $result ? $result->arquivo : null;
        }
        
        // Se limit > 1, retorna array de objetos limitado
        if ($limit > 1) {
            $query->limit($limit);
        }
        
        // Retorna todas as imagens ou limitadas
        return $query->get();
    }

}