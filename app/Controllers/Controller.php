<?php

namespace App\Controllers;

require_once APP_MODELS . 'BannerPublicidade.php';

use App\Models\BannerPublicidade;

class Controller {
    
    public static function index($viewFile) {
        
        return view($viewFile, [
            'qBannersClientesEmpreendimentos' => BannerPublicidade::getPublicidadesAgrupadas(),
        ]);

    }
}