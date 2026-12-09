<?php

/*
|--------------------------------------------------------------------------
| SET BASE MODEL
|--------------------------------------------------------------------------
*/

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';


class Galeria extends BaseModel {

    public static function getTable() {
        global $tables;
        return $tables['GALERIA_IMG'];
    }

}