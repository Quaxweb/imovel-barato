<?php
/**
 * Classe login e permissões de USER ADMIN
 * 
 * Compatível com PHP 8+
 * 
 * @version v2.0
 * @changelog
 * - Implementado sistema seguro de "Lembrar senha" com tokens
 * - Adicionado rate limiting contra brute force
 * - Melhorada segurança contra session fixation
 * - Adicionado cache de verificação de usuário logado
 */
class Usuario {

    /**
     * Nomes dos campos onde ficam o usuário, a senha e o e-mail de cada usuário
     * 
     * @var array
     */
    public $campos = [
        'usuario'   => 'usuario',
        'categoria' => 'categoria',
        'senha'     => 'senha'
    ];
    
    /**
     * Nomes dos campos que serão pegos da tabela de usuarios e salvos na sessão
     * 
     * @var mixed
     */
    public $dados = ['id', 'nome_completo', 'usuario', 'email', 'acesso', 'categoria'];
    
    /**
     * Inicia a sessão se necessário?
     * 
     * @var boolean
     */
    public $iniciaSessao = true;
    
    /**
     * Prefixo das chaves usadas na sessão
     * 
     * @var string
     */
    public $prefixoChaves = 'usuario_';
    
    /**
     * Usa um cookie para melhorar a segurança?
     * 
     * @var boolean
     */
    public $cookie = true;
    
    /**
     * O usuário e senha são case-sensitive?
     * 
     * @var boolean
     */
    public $caseSensitive = true;
    
    /**
     * Filtra os dados antes de consultá-los?
     * 
     * @var boolean
     */
    public $filtraDados = true;
    
    /**
     * Quantidade (em dias) que o sistema lembrará os dados do usuário
     * 
     * @var integer
     */
    public $lembrarTempo = 7;
    
    /**
     * Diretório a qual o cookie vai pertencer
     * 
     * @var string
     */
    public $cookiePath = '/';
    
    /**
     * Armazena as mensagens de erro
     * 
     * @var string
     */
    public $erro = '';

    /**
     * Verifica tentativas de login para prevenir brute force
     * 
     * @param string $usuario
     * @return boolean
     */
    private function verificaTentativasLogin($usuario) {
        $cacheFile = APP_LOGS . 'login_attempts_' . md5($usuario) . '.txt';
        
        if (file_exists($cacheFile)) {
            $tentativas = (int) file_get_contents($cacheFile);
            $tempo = filemtime($cacheFile);
            
            // Bloqueia por 15 minutos após 5 tentativas
            if ($tentativas >= 5 && (time() - $tempo) < 900) {
                $this->erro = 'Muitas tentativas de login. Tente novamente em 15 minutos.';
                return false;
            }
            
            // Reset após 15 minutos
            if ((time() - $tempo) >= 900) {
                unlink($cacheFile);
                return true;
            }
        }
        
        return true;
    }

    /**
     * Registra uma tentativa de login falha
     * 
     * @param string $usuario
     * @return void
     */
    private function registraTentativaFalha($usuario) {
        $cacheFile  = APP_LOGS . 'login_attempts_' . md5($usuario) . '.txt';
        $tentativas = file_exists($cacheFile) ? (int) file_get_contents($cacheFile) : 0;
        file_put_contents($cacheFile, $tentativas + 1);
    }

    /**
     * Limpa as tentativas de login após sucesso
     * 
     * @param string $usuario
     * @return void
     */
    private function limpaTentativasLogin($usuario) {
        $cacheFile = APP_LOGS . 'login_attempts_' . md5($usuario) . '.txt';
        if (file_exists($cacheFile)) {
            unlink($cacheFile);
        }
    }

    /**
     * Verifica se um usuário existe no sistema
     * 
     * @param string $usuario O usuário que será validado
     * @param string $senha A senha que será validada
     * @return boolean Se o usuário existe
     */
    public function validaUsuario($usuario, $senha) {
        global $db, $tables;

        // Filtra apenas o usuário (NUNCA a senha, pois ela será usada no password_verify)
        if ($this->filtraDados) {
            $usuario = $db->escape($usuario);
        }

        // Os dados são case-sensitive?
        $binary = ($this->caseSensitive) ? 'BINARY' : '';

        // Procura por usuários com o mesmo usuário
        $sql = "SELECT senha FROM {$tables['USUARIOS']} WHERE {$binary} `{$this->campos['usuario']}` = '{$usuario}' AND status = 1 LIMIT 1";
        
        $query = $db->get_row($sql);

        if (!$query) {
            return false;
        }

        $hash = $query->senha;

        // Verifica a senha com o hash do banco
        return password_verify($senha, $hash);
    }
    
    /**
     * Tenta logar um usuário no sistema salvando seus dados na sessão e cookies
     * 
     * @param string $usuario O usuário que será logado
     * @param string $senha A senha do usuário
     * @param boolean $lembrar Salvar os dados em cookies? (Lembrar minha senha)
     * @return boolean Se o usuário foi logado
     */
    public function logaUsuario($usuario, $senha, $lembrar = false) {
        global $db, $tables;

        // Verifica tentativas de login antes de validar
        if (!$this->verificaTentativasLogin($usuario)) {
            return false;
        }

        // Verifica se é um usuário válido
        if (!$this->validaUsuario($usuario, $senha)) {
            $this->registraTentativaFalha($usuario);
            $this->erro = 'Usuário ou senha inválidos';
            return false;
        }

        // Limpa tentativas após login bem-sucedido
        $this->limpaTentativasLogin($usuario);

        // Inicia a sessão?
        if ($this->iniciaSessao && !isset($_SESSION)) {
            session_start();
        }

        // Regenera o ID da sessão para prevenir session fixation
        session_regenerate_id(true);
    
        // Traz dados da tabela?
        if ($this->dados !== false) {
            // Adiciona o campo do usuário na lista de dados
            if (!in_array($this->campos['usuario'], $this->dados)) {
                $this->dados[] = 'usuario';
            }
        
            // Monta o formato SQL da lista de campos
            $dados = '`' . join('`, `', array_unique($this->dados)) . '`';
    
            // Os dados são case-sensitive?
            $binary = ($this->caseSensitive) ? 'BINARY' : '';
            
            // Consulta os dados
            $sql = "SELECT {$dados}
                FROM {$tables['USUARIOS']}
                WHERE {$binary} `{$this->campos['usuario']}` = '{$usuario}' AND status = 1";
            
            $query = $db->get_row($sql);
            
            // Se a consulta falhou
            if (!$query) {
                $this->erro = 'Não foi possível verificar!';
                return false;
            }

            // Traz os dados encontrados para um array
            $dadosUsuario = $query;
            
            // Passa os dados para a sessão
            foreach ($dadosUsuario as $chave => $valor) {
                $_SESSION[$this->prefixoChaves . $chave] = $valor;
            }
        }
        
        // Usuário logado com sucesso
        $_SESSION[$this->prefixoChaves . 'logado'] = true;
        
        // Define um cookie para maior segurança?
        if ($this->cookie) {
            // Monta uma cookie com informações gerais sobre o usuário
            $valor = join('#', [$usuario, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
            
            // Encripta o valor do cookie
            $valor = sha1($valor);
            
            // Cria o cookie com flags de segurança
            setcookie(
                $this->prefixoChaves . 'token', 
                $valor, 
                time() + 60 * 60 * 12, 
                $this->cookiePath,
                '', // domain
                isset($_SERVER['HTTPS']), // secure (apenas HTTPS em produção)
                true  // httponly
            );
        }
        
        // Salva os dados do usuário em cookies? ("Lembrar minha senha")
        if ($lembrar) {
            $this->lembrarDados($usuario);
        }
        
        // Registra o acesso
        if (isset($dadosUsuario)) {
            $db->insert($tables['ACESSOS'], [
                'id_usuario' => $dadosUsuario->id, 
                'data_acesso' => date("Y-m-d H:i:s"), 
                'ip' => $_SERVER['REMOTE_ADDR']
            ]);
        }
        
        return true;
    }
    
    /**
     * Verifica se há um usuário logado no sistema
     * 
     * @param boolean $cookies Verifica também os cookies?
     * @return boolean Se há um usuário logado
     */
    public function usuarioLogado($cookies = true) {
        // Cache da verificação para evitar múltiplas checagens na mesma requisição
        static $resultado = null;
        
        if ($resultado !== null) {
            return $resultado;
        }

        // Inicia a sessão?
        if ($this->iniciaSessao && !isset($_SESSION)) {
            session_start();
        }
        
        // Verifica se não existe o valor na sessão
        if (!isset($_SESSION[$this->prefixoChaves . 'logado']) || !$_SESSION[$this->prefixoChaves . 'logado']) {
            // Verifica os dados salvos nos cookies?
            if ($cookies) {
                $resultado = $this->verificaDadosLembrados();
                return $resultado;
            }

            $this->erro = 'Não há usuário logado';
            $resultado = false;
            return false;
        }
        
        // Faz a verificação do cookie?
        if ($this->cookie) {
            // Verifica se o cookie não existe
            if (!isset($_COOKIE[$this->prefixoChaves . 'token'])) {
                $this->erro = 'Não há usuário logado';
                $resultado = false;
                return false;
            }

            // Monta o valor do cookie
            $valor = join('#', [
                $_SESSION[$this->prefixoChaves . 'usuario'], 
                $_SERVER['REMOTE_ADDR'], 
                $_SERVER['HTTP_USER_AGENT']
            ]);

            // Encripta o valor do cookie
            $valor = sha1($valor);

            // Verifica o valor do cookie
            if ($_COOKIE[$this->prefixoChaves . 'token'] !== $valor) {
                $this->erro = 'Não há usuário logado';
                $resultado = false;
                return false;
            }
        }
        
        // A sessão e o cookie foram verificados, há um usuário logado
        $resultado = true;
        return true;
    }
    
    /**
     * Faz logout do usuário logado
     * 
     * @param boolean $cookies Limpa também os cookies de "Lembrar minha senha"?
     * @return boolean
     */
    public function logout($cookies = true) {
        // Inicia a sessão?
        if ($this->iniciaSessao && !isset($_SESSION)) {
            session_start();
        }
        
        // Tamanho do prefixo
        $tamanho = strlen($this->prefixoChaves);

        // Destroi todos os valores da sessão relativos ao sistema de login
        foreach ($_SESSION as $chave => $valor) {
            // Remove apenas valores cujas chaves comecem com o prefixo correto
            if (substr($chave, 0, $tamanho) == $this->prefixoChaves) {
                unset($_SESSION[$chave]);
            }
        }
        
        // Destrói a sessão se ela estiver vazia
        if (count($_SESSION ?? []) == 0) {
            session_destroy();
            
            // Remove o cookie da sessão se ele existir
            if (isset($_COOKIE['PHPSESSID'])) {
                setcookie('PHPSESSID', false, (time() - 3600));
                unset($_COOKIE['PHPSESSID']);
            }
        }
        
        // Remove o cookie com as informações do visitante
        if ($this->cookie && isset($_COOKIE[$this->prefixoChaves . 'token'])) {
            setcookie($this->prefixoChaves . 'token', false, (time() - 3600), $this->cookiePath);
            unset($_COOKIE[$this->prefixoChaves . 'token']);
        }
        
        // Limpa também os cookies de "Lembrar minha senha"?
        if ($cookies) {
            $this->limpaDadosLembrados();
        }
        
        // Retorna SE não há um usuário logado (sem verificar os cookies)
        return !$this->usuarioLogado(false);
    }
    
    /**
     * Salva os dados do usuário em cookies usando token seguro ("Lembrar minha senha")
     * 
     * @param string $usuario O usuário que será lembrado
     * @return void
     */
    public function lembrarDados($usuario) {
        global $db, $tables;
        
        // Calcula o timestamp final para os cookies expirarem
        $tempo = strtotime("+{$this->lembrarTempo} day");

        // Gera um token único e seguro (64 caracteres hexadecimais)
        $token = bin2hex(random_bytes(32));

        // Filtra o usuário
        if ($this->filtraDados) {
            $usuario = $db->escape($usuario);
        }

        // Salva o token no banco associado ao usuário
        $db->query("UPDATE {$tables['USUARIOS']} 
                    SET remember_token = '{$token}', 
                        remember_expiry = FROM_UNIXTIME({$tempo})
                    WHERE usuario = '{$usuario}'");
        
        // Salva apenas o token no cookie (não a senha!)
        setcookie(
            $this->prefixoChaves . 'remember', 
            $token, 
            $tempo, 
            $this->cookiePath,
            '', // domain
            isset($_SERVER['HTTPS']), // secure
            true  // httponly
        );
    }
    
    /**
     * Verifica os dados do cookie de "lembrar senha" (caso exista)
     * 
     * @return boolean Os dados são válidos?
     */
    public function verificaDadosLembrados() {
        global $db, $tables;

        // O cookie de "Lembrar minha senha" existe?
        if (!isset($_COOKIE[$this->prefixoChaves . 'remember'])) {
            return false;
        }

        $token = $db->escape($_COOKIE[$this->prefixoChaves . 'remember']);
        
        // Busca usuário pelo token válido
        $sql = "SELECT usuario FROM {$tables['USUARIOS']} 
                WHERE remember_token = '{$token}' 
                AND remember_expiry > NOW() 
                AND status = 1 
                LIMIT 1";
        
        $user = $db->get_row($sql);
        
        if (!$user) {
            $this->limpaDadosLembrados();
            return false;
        }
        
        // Regenera o token por segurança (rotação de token)
        $novoToken = bin2hex(random_bytes(32));
        $tempo = strtotime("+{$this->lembrarTempo} day");
        
        $db->query("UPDATE {$tables['USUARIOS']} 
                    SET remember_token = '{$novoToken}', 
                        remember_expiry = FROM_UNIXTIME({$tempo})
                    WHERE usuario = '{$user->usuario}'");
        
        setcookie(
            $this->prefixoChaves . 'remember', 
            $novoToken, 
            $tempo, 
            $this->cookiePath,
            '',
            isset($_SERVER['HTTPS']),
            true
        );
        
        // Loga o usuário automaticamente (sem precisar da senha)
        return $this->logaUsuarioComToken($user->usuario);
    }

    /**
     * Loga o usuário usando token válido (sem senha)
     * 
     * @param string $usuario
     * @return boolean
     */
    private function logaUsuarioComToken($usuario) {
        global $db, $tables;

        // Inicia a sessão?
        if ($this->iniciaSessao && !isset($_SESSION)) {
            session_start();
        }

        // Regenera o ID da sessão
        session_regenerate_id(true);
        
        if ($this->dados !== false) {
            if (!in_array($this->campos['usuario'], $this->dados)) {
                $this->dados[] = 'usuario';
            }

            $dados = '`' . join('`, `', array_unique($this->dados)) . '`';
            $sql = "SELECT {$dados} FROM {$tables['USUARIOS']} WHERE usuario = '{$usuario}' AND status = 1";
            $query = $db->get_row($sql);
            
            if (!$query) {
                return false;
            }
            
            foreach ($query as $chave => $valor) {
                $_SESSION[$this->prefixoChaves . $chave] = $valor;
            }

            $dadosUsuario = $query;
        }
        
        $_SESSION[$this->prefixoChaves . 'logado'] = true;
        
        if ($this->cookie) {
            $valor = sha1(join('#', [$usuario, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]));
            setcookie(
                $this->prefixoChaves . 'token', 
                $valor, 
                time() + 60 * 60 * 12, 
                $this->cookiePath,
                '',
                isset($_SERVER['HTTPS']),
                true
            );
        }

        // Registra o acesso
        if (isset($dadosUsuario)) {
            $db->insert($tables['ACESSOS'], [
                'id_usuario' => $dadosUsuario->id, 
                'data_acesso' => date("Y-m-d H:i:s"), 
                'ip' => $_SERVER['REMOTE_ADDR']
            ]);
        }
        
        return true;
    }
    
    /**
     * Limpa os dados lembrados dos cookies ("Lembrar minha senha")
     * 
     * @return void
     */
    public function limpaDadosLembrados() {
        global $db, $tables;

        // Remove o token do banco se o usuário estiver logado
        if (isset($_SESSION[$this->prefixoChaves . 'usuario'])) {
            $usuario = $db->escape($_SESSION[$this->prefixoChaves . 'usuario']);
            $db->query("UPDATE {$tables['USUARIOS']} 
                        SET remember_token = NULL, remember_expiry = NULL 
                        WHERE usuario = '{$usuario}'");
        }

        // Deleta o cookie
        if (isset($_COOKIE[$this->prefixoChaves . 'remember'])) {
            setcookie($this->prefixoChaves . 'remember', false, (time() - 3600), $this->cookiePath);
            unset($_COOKIE[$this->prefixoChaves . 'remember']);
        }

        // Remove cookies antigos (retrocompatibilidade)
        if (isset($_COOKIE[$this->prefixoChaves . 'lu'])) {
            setcookie($this->prefixoChaves . 'lu', false, (time() - 3600), $this->cookiePath);
            unset($_COOKIE[$this->prefixoChaves . 'lu']);
        }
        if (isset($_COOKIE[$this->prefixoChaves . 'ls'])) {
            setcookie($this->prefixoChaves . 'ls', false, (time() - 3600), $this->cookiePath);
            unset($_COOKIE[$this->prefixoChaves . 'ls']);
        }
    }

    /**
     * Retorna a categoria do usuário logado
     * 
     * @return mixed
     */
    public function getCategoria() {
        return $_SESSION[$this->prefixoChaves . "categoria"] ?? null;
    }

    /**
     * Retorna o ID do usuário logado
     * 
     * @return mixed
     */
    public function getId() {
        return $_SESSION[$this->prefixoChaves . "id"] ?? null;
    }

    /**
     * Retorna o usuário logado
     * 
     * @return mixed
     */
    public function getUser() {
        return $_SESSION[$this->prefixoChaves . "usuario"] ?? null;
    }

    /**
     * Retorna o nome completo do usuário logado
     * 
     * @return mixed
     */
    public function getAutor() {
        return $_SESSION[$this->prefixoChaves . "nome_completo"] ?? null;
    }

    /**
     * Retorna os níveis de acesso do usuário
     * 
     * @return array
     */
    public function getAcesso() {
        $acesso = $_SESSION[$this->prefixoChaves . "acesso"] ?? '';
        return explode("-", $acesso);
    }

    /**
     * Verifica se o usuário tem acesso à página atual
     * 
     * @return mixed
     */
    public function acessoPagina() {
        global $LIST_ACCESS_FILE;
        
        $authorization = $this->getAcesso();
        $this_file = returnFilePath('admin');
        $licensed = 0;
        $unauthorized = 0;
        
        foreach ($authorization as $authorized) {
            if (!is_array($LIST_ACCESS_FILE[$authorized] ?? null)) {
                continue;
            }
            
            if (in_array($this_file, $LIST_ACCESS_FILE[$authorized])) {
                $licensed++;
            } else {
                $unauthorized++;
            }
        }
        
        if ($licensed > 0) {
            return true;
        }

        if (isset($LIST_ACCESS_FILE['FULL']) && in_array($this_file, $LIST_ACCESS_FILE['FULL'])) {
            return true;
        }

        return $this_file;
    }
}