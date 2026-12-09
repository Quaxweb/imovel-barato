<?php

function telefoneValido($telefone): bool
{
	$telefoneDigits = preg_replace('/\D+/', '', (string) $telefone);

	return strlen($telefoneDigits) === 10 || strlen($telefoneDigits) === 11;
}

if (! function_exists('sanitizeInput')) {
	
	function sanitizeInput($input, $type = 'string') {
	    // Remove espaços extras no início e no final
	    $input = trim($input);

	    switch ($type) {
	        case 'int':
	            // Força números inteiros
	            return filter_var($input, FILTER_VALIDATE_INT) !== false ? intval($input) : 0;

	        case 'float':
	            // Força números decimais
	            return filter_var($input, FILTER_VALIDATE_FLOAT) !== false ? floatval($input) : 0.0;

	        case 'string':
	            // Remove tags e codifica caracteres especiais
	            $input = strip_tags($input); 
	            return e($input);

	        case 'email':
	            // Sanitiza e valida e-mails
	            return filter_var($input, FILTER_SANITIZE_EMAIL);

	        case 'url':
	            // Sanitiza e valida URLs
	            return filter_var($input, FILTER_SANITIZE_URL);

	        default:
	            // Tratamento genérico para strings
	            $input = strip_tags($input);
	            return e($input);
	    }
	}
}

if (! function_exists('standardizeLang')) {
	function standardizeLang($str) {
	    return strtolower(preg_replace('/[^a-z]/i', '', substr($str, 0, 5)));
	}
}

function clean_string($str, $replace = [], $delimiter = '-') {
	// Substituir caracteres indesejados
    if (!empty($replace)) {
        $str = str_replace((array)$replace, ' ', $str);
    }

	// Normalizar caracteres acentuados
    $str = iconv('UTF-8', 'ASCII//TRANSLIT', $str);

    // Remover caracteres não permitidos e normalizar
    $clean = preg_replace('/[^a-zA-Z0-9\s\-\.]/u', '', $str);
    $clean = strtolower(trim($clean, '-'));
    
    // Substituir múltiplos espaços ou delimitadores por um único delimitador
    return preg_replace('/[\/_|+ -]+/', $delimiter, $clean);
}

function abrevia($texto, $tam){
	if( strlen($texto) > $tam)
	{
		$texto = substr($texto, 0, $tam) . "...";
	}
	return $texto;
}

/**
 * Sanitiza entrada removendo comandos SQL maliciosos e tags HTML/PHP
 * 
 * IMPORTANTE: Esta função N�fO substitui prepared statements!
 * Use mysqli_real_escape_string ou prepared statements sempre que possível.
 * 
 * @param string|mixed $campo - Valor a ser sanitizado
 * @return string - Valor sanitizado
 */
function antiSQL($campo) {
	
	// Retorna vazio se não for string ou estiver vazio
	if (!is_string($campo) || trim($campo) === '') {
		return '';
	}
	
	// Remove espaços em branco no início e fim
	$campo = trim($campo);
	
	// Remove tags HTML e PHP (mais seguro que strip_tags)
	$campo = htmlspecialchars($campo, ENT_QUOTES | ENT_HTML5, 'UTF-8');
	
	// Lista expandida de padrões SQL perigosos (case insensitive)
	$sql_patterns = [
		// Comandos SQL básicos
		'/\b(select|insert|update|delete|drop|create|alter|truncate|replace)\b/i',
		'/\b(table|database|schema|column|view|trigger|procedure)\b/i',
		'/\b(union|having|group by|order by|limit|offset)\b/i',
		'/\b(where|from|join|inner|outer|left|right|on)\b/i',
		
		// Funções SQL perigosas
		'/\b(exec|execute|concat|load_file|outfile|dumpfile)\b/i',
		'/\b(benchmark|sleep|user|database|version|@@)\b/i',
		'/\b(information_schema|mysql|sys|performance_schema)\b/i',
		
		// Caracteres e operadores perigosos
		'/(\-\-|\/\*|\*\/|;|@@|#)/',           // Comentários SQL
		'/(\bor\b|\band\b).*?=.*?=/i',         // OR/AND com comparações
		'/[\'\"]\s*(or|and)\s*[\'\"]/i',      // Injeção com aspas
		'/\bunion\b.*?\bselect\b/i',          // UNION SELECT
		'/\binto\b.*?\b(outfile|dumpfile)\b/i', // File operations
		
		// XSS e scripts
		'/<script[^>]*>.*?<\/script>/is',
		'/javascript:/i',
		'/on\w+\s*=/i',  // onclick, onerror, etc
	];
	
	// Aplica todos os padrões de uma vez (mais eficiente)
	$campo = preg_replace($sql_patterns, '', $campo);
	
	// Remove múltiplos espaços
	$campo = preg_replace('/\s+/', ' ', $campo);
	
	// Remove caracteres de controle perigosos (exceto newline e tab)
	$campo = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $campo);
	
	// Trim final
	return trim($campo);
}

function moeda($valor, $precision = 0) {
	return number_format($valor, $precision, ",", ".");
}

function only_number($string) {
	return preg_replace("/[^0-9]/","", $string);
}

function normalize_br_float($valor) {
	$valor = trim((string) $valor);
	if ($valor === '') {
		return '';
	}

	$valor = preg_replace('/[^\d,.-]/', '', $valor);
	$temVirgula = strpos($valor, ',') !== false;
	$temPonto = strpos($valor, '.') !== false;

	if ($temVirgula && $temPonto) {
		$valor = str_replace('.', '', $valor);
		$valor = str_replace(',', '.', $valor);
		return $valor;
	}

	if ($temVirgula) {
		$valor = str_replace('.', '', $valor);
		return str_replace(',', '.', $valor);
	}

	if ($temPonto) {
		$partes = explode('.', $valor);
		if (count($partes) === 2 && strlen($partes[1]) <= 2) {
			return $valor;
		}

		return str_replace('.', '', $valor);
	}

	return $valor;
}

// FORMATA CPF/CNPJ
function formata_cpf_cnpj($campo, $formatado = true){
	$codigoLimpo = preg_replace("[' '-./ t]",'',$campo ?? '');
	$tamanho = (strlen($codigoLimpo) -2);
	if ($tamanho != 9 && $tamanho != 12){
		return false;
	}

	if ($formatado){
		$mascara = ($tamanho == 9) ? '###.###.###-##' : '##.###.###/####-##';

		$indice = -1;
		for ($i=0; $i < strlen($mascara); $i++) {
			if ($mascara[$i]=='#') $mascara[$i] = $codigoLimpo[++$indice];
		}
		$retorno = $mascara;

	} else {
		$retorno = $codigoLimpo;
	}
	return $retorno;
}

function limpa_fone($fone){
	$fone = str_replace([' ', '(', ')', '-', '.'], '', $fone);
	return $fone;
}

function find_char($valor_procurado, $string){
	if( $valor_procurado && $string )
	{
		$string_array = str_split($string); 
		foreach ($string_array as $k => $value) {
			if( $value == $valor_procurado ) return true;
		}
	}
	return false;
}

function find_string($needle, $haystack)
{
    return strpos($haystack, $needle) !== false;
}

function first_name($name){
	if( $name ) return strtok($name, ' ');
	else return false;
}

if (!function_exists('normalize_text_for_moderation')) {
	function normalize_text_for_moderation(string $text): string
	{
		$text = trim($text);
		if ($text === '') {
			return '';
		}

		$text = mb_strtolower($text, 'UTF-8');
		$ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
		if ($ascii !== false && $ascii !== '') {
			$text = strtolower($ascii);
		}

		$text = preg_replace('/\s+/', ' ', $text);
		return trim((string) $text);
	}
}

if (!function_exists('validate_empreendimento_texto_moderation')) {
	function validate_empreendimento_texto_moderation(string $text): array
	{
		$result = apply_empreendimento_texto_moderation($text);
		return (array) ($result['applied'] ?? []);
	}
}

if (!function_exists('apply_empreendimento_texto_moderation')) {
	function apply_empreendimento_texto_moderation(string $text): array
	{
		$clean = (string) $text;
		$applied = [];

		if (trim($clean) === '') {
			return [
				'text' => '',
				'applied' => [],
			];
		}

		$applyRegex = static function (string $subject, string $pattern, string $label, array &$labels): string {
			$count = 0;
			$result = preg_replace_callback($pattern, static function (array $matches) use (&$count): string {
				$count++;
				$lineBreaks = preg_replace('/[^\r\n]+/u', '', (string) ($matches[0] ?? ''));

				return $lineBreaks !== '' ? $lineBreaks : ' ';
			}, $subject, -1, $count);
			if ($count > 0) {
				$labels[] = $label;
			}
			return is_string($result) ? $result : $subject;
		};

		// Telefone
		$clean = $applyRegex($clean, '/(?:\+?55\s*)?(?:\(?\d{2}\)?\s*)?(?:9\s*)?\d{4}\s*[-.]?\s*\d{4}/u', 'telefone', $applied);

		// Números escritos por extenso em sequência
		$numberWords = '(?:zero|um|uma|dois|duas|tres|três|quatro|cinco|seis|sete|oito|nove|dez|onze|doze|treze|quatorze|catorze|quinze|dezesseis|dezessete|dezoito|dezenove|vinte|trinta|quarenta|cinquenta|sessenta|setenta|oitenta|noventa|cem|cento|mil)';
		$clean = $applyRegex($clean, '/\b' . $numberWords . '\b(?:\s+(?:e\s+)?\b' . $numberWords . '\b){2,}/iu', 'números por extenso', $applied);

		// Chamada para WhatsApp e termos de zap
		$clean = $applyRegex($clean, '/\b(?:chama(?:r)?|falar|fale|contato|chame)\b.{0,20}\b(?:zap|zapp|whats|whatsapp)\b/iu', 'chamada para WhatsApp', $applied);
		$clean = $applyRegex($clean, '/\b(?:zap|zapp|whats|whatsapp)\b/iu', 'chamada para WhatsApp', $applied);

		// Telegram e usuário/arrouba para contato externo
		$clean = $applyRegex($clean, '/\btelegram\b/iu', 'contato externo', $applied);
		$clean = $applyRegex($clean, '/(^|\s)@[\p{L}0-9_\.]{3,}(?=[^\p{L}0-9_\.]|$)/u', 'contato externo', $applied);

		// Redes sociais (nome da rede, usuário e links de perfil)
		$clean = $applyRegex($clean, '/\b(?:instagram|insta|facebook|fb|tiktok|tik\s*tok|twitter|x|linkedin|youtube|kwai|pinterest|snapchat|threads|discord)\b\s*:?/iu', 'rede social', $applied);
		$clean = $applyRegex($clean, '/(?:https?:\/\/)?(?:www\.)?(?:instagram\.com|facebook\.com|tiktok\.com|twitter\.com|x\.com|linkedin\.com|youtube\.com|youtu\.be|threads\.net|discord\.gg|discord\.com|discordapp\.com)\/[\p{L}0-9_\.\-\/]+/iu', 'rede social', $applied);
		$clean = $applyRegex($clean, '/\bdiscord\s*(?:\.gg|\.com|app)?\b/iu', 'rede social', $applied);

		// URL/link
		$clean = $applyRegex($clean, '/(?:https?:\/\/|www\.|\b[a-z0-9.-]+\.(?:com|com\.br|net|org|io|co|app|site|biz|br)\b)/iu', 'link/url', $applied);
		$clean = $applyRegex($clean, '/\b[\p{L}0-9-]+(?:\.[\p{L}0-9-]+)+\b/u', 'link/url', $applied);

		// E-mail
		$clean = $applyRegex($clean, '/\b[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}\b/iu', 'e-mail', $applied);

		// Emojis
		$clean = $applyRegex($clean, '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', 'emoji', $applied);

		// Frases de spam
		$spamPhrasesPatterns = [
			'/\bganhe\s+dinheiro\b/iu',
			'/\blucro\s+certo\b/iu',
			'/\bsem\s+risco\b/iu',
			'/\bvagas\s+limitadas\b/iu',
			'/\bentrega\s+imediata\b/iu',
			'/\bproduto\s+original\b/iu',
			'/\bdesconto\b/iu',
			'/\bfora\s+da\s+plataforma\b/iu',
			'/\b100\s*%\s*garantido\b/iu',
			'/\bsem\s+esforco\b/iu',
			'/\bsem\s+esforço\b/iu',
			'/\brenda\s+extra\b/iu',
			'/\bpix\s+imediato\b/iu',
			'/\bpix\b/iu',
			'/\burgente\b/iu',
		];

		foreach ($spamPhrasesPatterns as $spamPattern) {
			$clean = $applyRegex($clean, $spamPattern, 'palavra/frase de spam', $applied);
		}

		// Conteúdo proibido
		$prohibitedPatterns = [
			'/\b(arma|armas|municao|munições|municoes|pistola|revolver|revólver|fuzil)\b/iu',
			'/\b(droga|drogas|cocaina|cocaína|maconha|crack|ecstasy|entorpecente)\b/iu',
			'/\b(aposta|apostas|cassino|casino|bet|roleta|jogo\s+do\s+bicho)\b/iu',
			'/\b(sexual|sexo|porn|porno|acompanhante|conteudo\s+adulto|conteúdo\s+adulto)\b/iu',
			'/\b(pirata|pirataria|iptv\s+pirata|hackeado|crackeado)\b/iu',
			'/\b(medicamento|medicamentos|remedio|remédio|remedios|remédios|tarja\s+preta|anabolizante)\b/iu',
			'/\b(falsificado|falsificados|replica|réplica|replicas|réplicas|1a\s+linha|primeira\s+linha)\b/iu',
		];

		foreach ($prohibitedPatterns as $forbiddenPattern) {
			$clean = $applyRegex($clean, $forbiddenPattern, 'conteúdo proibido', $applied);
		}

		$clean = preg_replace('/[ \t]{2,}/u', ' ', $clean);
		$clean = preg_replace('/[ \t]+([,.;:!?])/u', '$1', $clean);
		$clean = rtrim((string) $clean, " \t");

		return [
			'text' => $clean,
			'applied' => array_values(array_unique($applied)),
		];
	}
}

if (!function_exists('encode_empreendimento_pendencia_valor')) {
	function encode_empreendimento_pendencia_valor($valor) {
		if (is_string($valor)) {
			return [
				'__encoding' => 'base64',
				'__value' => base64_encode($valor),
			];
		}

		return $valor;
	}
}

if (!function_exists('decode_empreendimento_pendencia_valor')) {
	function decode_empreendimento_pendencia_valor($valor) {
		if (is_array($valor) && ($valor['__encoding'] ?? '') === 'base64') {
			$decoded = base64_decode((string) ($valor['__value'] ?? ''), true);
			return $decoded === false ? '' : $decoded;
		}

		return $valor;
	}
}

if (!function_exists('decode_empreendimento_campos_alterados')) {
	function decode_empreendimento_campos_alterados(array $camposAlterados): array {
		foreach ($camposAlterados as $campo => $valores) {
			if (!is_array($valores)) {
				continue;
			}

			if (array_key_exists('anterior', $valores)) {
				$valores['anterior'] = decode_empreendimento_pendencia_valor($valores['anterior']);
			}

			if (array_key_exists('novo', $valores)) {
				$valores['novo'] = decode_empreendimento_pendencia_valor($valores['novo']);
			}

			$camposAlterados[$campo] = $valores;
		}

		return $camposAlterados;
	}
}

function name_initial($name, $fallback = 'U')
{
	return strtoupper(mb_substr(trim((string) $name), 0, 1, 'UTF-8') ?: $fallback);
}
