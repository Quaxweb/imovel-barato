<?php

function loadLanguage($langCode = 'pt') {
    $file = APP . "Lang/{$langCode}.php";
    if (file_exists($file)) {
        return include $file;
    }
    return include APP . "Lang/pt.php"; // fallback
}

function __($key) {
    global $langContent;
    return $langContent[$key] ?? $key;
}