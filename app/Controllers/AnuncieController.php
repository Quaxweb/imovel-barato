<?php

namespace App\Controllers;

require_once APP_MODELS . 'PlanosAnuncios.php';

use App\Models\BaseModel;
use App\Models\PlanoAnuncios;

class AnuncieController {
    
    public static function index($viewFile) {
        $qPlanos = BaseModel::find(PlanoAnuncios::getTable())
            ->select('id, titulo, valor, valor_promocional, qtd_empreendimentos, frase, conteudo, mais_escolhido, permitir_destaques, gratuito, periodo_gratuito')
        ->where('status', 1)
        ->where('tipo_plano', 'construtora')
        ->orderBy('valor', 'asc')
        ->get();

        // CSRF token para o formulário de contato do Anuncie
        if (empty($_SESSION['csrf_anuncie_contato'])) {
            $_SESSION['csrf_anuncie_contato'] = bin2hex(random_bytes(32));
        }

        return view($viewFile, [
            'qPlanos' => $qPlanos,
            'csrf_anuncie_contato' => $_SESSION['csrf_anuncie_contato'],
        ]);

    }
}