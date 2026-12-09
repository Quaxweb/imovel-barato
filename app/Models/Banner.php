<?php

/*
|--------------------------------------------------------------------------
| SET BASE MODEL
|--------------------------------------------------------------------------
*/

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';


class Banner extends BaseModel {

    public static function getTable() {
        global $tables;
        return $tables['BANNERS'];
    }

    public static function getDimensoes() {
        return [
            'desktop' => ['width' => 1920, 'height' => 685],
            'mobile'  => ['width' => 570, 'height' => 730],
        ];
    }
    
}