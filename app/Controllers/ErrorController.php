<?php

namespace App\Controllers;

class ErrorController {
    
    public static function index($viewFile) {
        
        return view($viewFile);

    }
}