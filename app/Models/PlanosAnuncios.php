<?php

/*
|--------------------------------------------------------------------------
| SET BASE MODEL
|--------------------------------------------------------------------------
*/

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';


class PlanoAnuncios extends BaseModel {

    public static function getTable() {
        global $tables;
        return $tables['PLANOS_ANUNCIOS'];
    }

}