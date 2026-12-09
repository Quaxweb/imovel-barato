<?php

/*
|--------------------------------------------------------------------------
| SET BASE MODEL
|--------------------------------------------------------------------------
*/

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';


class BuscaHistorico extends BaseModel {

    public static function getTable() {
        global $tables;
        return $tables['BUSCA_HISTORICO'];
    }

}