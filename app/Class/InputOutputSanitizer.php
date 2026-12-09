<?php

class Sanitizer {

    public static function outputHtml(string $buffer): string {
        // Protege conteúdo de <textarea> antes de processar quebras de linha
        $textareas = [];
        $buffer = preg_replace_callback('/<textarea\b[^>]*>.*?<\/textarea>/s', function ($matches) use (&$textareas) {
            $key = '___TEXTAREA_' . count($textareas ?? []) . '___';
            $textareas[$key] = $matches[0];
            return $key;
        }, $buffer);

        $search = [
           // '/\>[ \t]+/s',       // Remove esp. e tab após tags, mantendo \n
           // '/[ \t]+\</s',       // Remove esp. e tab antes de tags, mantendo \n
            '/<!--.*?-->/s',     // Remove comentários HTML
            '/(\r?\n){2,}/',   // Substitui múltiplas \n consecutivas por 1
            '/\t{2,}/',          // Substitui múltiplas tab consecutivas por 1
            // '/\r?\n/',          // Remove quebras de linha
            '/(?:\r?\n[ \t]*){2,}/', // Remove múltiplas linhas em branco, mantendo 1 \n
        ];

        $replace = [
            //'> ',                 // Remove esp. após tags
            //' <',                 // Remove esp. antes de tags
            '',                  // Remove comentários HTML
            "\n",             // Subst múlt \n consecutivas por 1
            "\t",             // Subst múlt tab consecutivas por 1
            // '',                  // Remove quebras de linha
            "\n",             // Subst múlt linhas em branco por 1 \n
        ];

        $buffer = preg_replace($search, $replace, $buffer);

        // Restaura conteúdo original dos <textarea>
        foreach ($textareas as $key => $textarea) {
            $buffer = str_replace($key, $textarea, $buffer);
        }

        return $buffer;
    }







    public static function inputSanitizer($input, string $type = 'string') {

        // Função de sanitização individual
        $sanitize = function($item) use ($type) {
            $item = trim($item);

            switch ($type) {
                case 'int':
                    return filter_var($item, FILTER_VALIDATE_INT) !== false ? intval($item) : 0;

                case 'float':
                    return filter_var($item, FILTER_VALIDATE_FLOAT) !== false ? floatval($item) : 0.0;

                case 'string':
                    $item = strip_tags($item); 
                    return htmlspecialchars($item, ENT_QUOTES, 'UTF-8');

                case 'email':
                    return filter_var($item, FILTER_SANITIZE_EMAIL);

                case 'url':
                    return filter_var($item, FILTER_SANITIZE_URL);

                default:
                    $item = strip_tags($item);
                    return htmlspecialchars($item, ENT_QUOTES, 'UTF-8');
            }
        };

        // Se for array, aplica sanitização a cada item
        if (is_array($input)) {
            return array_map($sanitize, $input);
        } else {
            return $sanitize($input);
        }
    }

}
