<?php
/**
 * Login unificado para portal (cliente + anunciante)
 *
 * Tabelas alvo:
 * - usuarios_portal
 * - usuarios_portal_roles
 */
class LoginUsuario {

    public $campos = [
        'usuario' => 'email',
        'senha'   => 'senha'
    ];

    public $dados = ['id', 'nome', 'email', 'status'];

    public $iniciaSessao    = true;
    public $prefixoChaves   = 'cliente_';
    public $cookie          = true;
    public $caseSensitive   = true;
    public $filtraDados     = true;
    public $lembrarTempo    = 10;
    public $cookiePath      = '/';
    public $erro            = '';

    private function getTabelaUsuarios() {
        global $tables;
        return $tables['USUARIOS_PORTAL'];
    }

    private function getTabelaRoles() {
        global $tables;
        return $tables['USUARIOS_PORTAL_ROLES'];
    }

    private function verificaTentativasLogin($usuario) {
        $cacheFile = APP_LOGS . 'login_attempts_portal_' . md5($usuario) . '.txt';

        if (file_exists($cacheFile)) {
            $tentativas = (int) file_get_contents($cacheFile);
            $tempo = filemtime($cacheFile);

            if ($tentativas >= 5 && (time() - $tempo) < 900) {
                $this->erro = 'Muitas tentativas de login. Tente novamente em 15 minutos.';
                return false;
            }

            if ((time() - $tempo) >= 900) {
                unlink($cacheFile);
                return true;
            }
        }

        return true;
    }

    private function registraTentativaFalha($usuario) {
        $cacheFile  = APP_LOGS . 'login_attempts_portal_' . md5($usuario) . '.txt';
        $tentativas = file_exists($cacheFile) ? (int) file_get_contents($cacheFile) : 0;
        file_put_contents($cacheFile, $tentativas + 1);
    }

    private function limpaTentativasLogin($usuario) {
        $cacheFile = APP_LOGS . 'login_attempts_portal_' . md5($usuario) . '.txt';
        if (file_exists($cacheFile)) {
            unlink($cacheFile);
        }
    }

    private function getUsuarioByLogin($usuario) {
        global $db;

        if ($this->filtraDados) {
            $usuario = $db->escape($usuario);
        }

        $binary = ($this->caseSensitive) ? 'BINARY' : '';

                global $tables;

                $sql = "SELECT up.*
                        FROM {$this->getTabelaUsuarios()} AS up
                        WHERE {$binary} up.`{$this->campos['usuario']}` = '{$usuario}'
                            AND up.status = 1
                            AND (
                                NOT EXISTS (
                                        SELECT 1
                                        FROM {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu
                                        INNER JOIN {$tables['ANUNCIANTE_CONTAS']} AS ac ON ac.id = acu.id_conta
                                        WHERE acu.id_usuario = up.id
                                            AND acu.status = 1
                                            AND ac.tipo_conta = 'corretor'
                                )
                                OR EXISTS (
                                        SELECT 1
                                        FROM {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu2
                                        INNER JOIN {$tables['ANUNCIANTE_CONTAS']} AS ac2 ON ac2.id = acu2.id_conta
                                        INNER JOIN {$tables['CONSTRUTORAS_CONTRATOS']} AS cc ON cc.id_conta = ac2.id
                                        WHERE acu2.id_usuario = up.id
                                            AND acu2.status = 1
                                            AND ac2.status = 1
                                            AND ac2.tipo_conta = 'corretor'
                                            AND cc.tipo_contratante = 'corretor'
                                            AND cc.aprovado = 1
                                            AND cc.assinado = 1
                                )
                            )
                        LIMIT 1";
        return $db->get_row($sql);
    }

    private function acessoCorretorMasterLiberado(int $idUsuario): bool {
        global $db, $tables;

        $idUsuario = (int) $idUsuario;
        if ($idUsuario <= 0) {
            return false;
        }

        return (int) $db->get_var("SELECT CASE
            WHEN NOT EXISTS (
                SELECT 1
                FROM {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu
                INNER JOIN {$tables['ANUNCIANTE_CONTAS']} AS ac ON ac.id = acu.id_conta
                WHERE acu.id_usuario = {$idUsuario}
                  AND acu.status = 1
                  AND ac.tipo_conta = 'corretor'
            ) THEN 1
            WHEN EXISTS (
                SELECT 1
                FROM {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu2
                INNER JOIN {$tables['ANUNCIANTE_CONTAS']} AS ac2 ON ac2.id = acu2.id_conta
                INNER JOIN {$tables['CONSTRUTORAS_CONTRATOS']} AS cc ON cc.id_conta = ac2.id
                WHERE acu2.id_usuario = {$idUsuario}
                  AND acu2.status = 1
                  AND ac2.status = 1
                  AND ac2.tipo_conta = 'corretor'
                  AND cc.tipo_contratante = 'corretor'
                  AND cc.aprovado = 1
                  AND cc.assinado = 1
            ) THEN 1
            ELSE 0
        END AS acesso_liberado") === 1;
    }

    private function getRolesByUserId($idUsuario) {
        global $db;

        $idUsuario = (int) $idUsuario;
        if ($idUsuario <= 0) {
            return [];
        }

        $sql = "SELECT role FROM {$this->getTabelaRoles()} WHERE id_usuario = {$idUsuario}";
        $rows = $db->get_results($sql);

        if (!$rows) {
            return [];
        }

        $roles = [];
        foreach ($rows as $row) {
            if (!empty($row->role)) {
                $roles[] = (string) $row->role;
            }
        }

        return array_values(array_unique($roles));
    }

    public function validaUsuario($usuario, $senha) {
        $query = $this->getUsuarioByLogin($usuario);

        if (!$query) {
            return false;
        }

        if (empty($query->senha)) {
            $this->erro = 'Conta sem senha definida. Use recuperação de senha.';
            return false;
        }

        return password_verify($senha, $query->senha);
    }

    public function logaUsuario($usuario, $senha, $lembrar = false) {
        global $db;

        if (!$this->verificaTentativasLogin($usuario)) {
            return false;
        }

        if (!$this->validaUsuario($usuario, $senha)) {
            $this->registraTentativaFalha($usuario);
            if ($this->erro === '') {
                $this->erro = 'Usuário ou senha inválidos';
            }
            return false;
        }

        $this->limpaTentativasLogin($usuario);

        if ($this->iniciaSessao && session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        session_regenerate_id(true);

        $query = $this->getUsuarioByLogin($usuario);
        if (!$query) {
            $this->erro = 'Não foi possível verificar!';
            return false;
        }

        if ($this->dados !== false) {
            foreach ($this->dados as $campo) {
                $_SESSION[$this->prefixoChaves . $campo] = $query->{$campo} ?? null;
            }
        }

        $_SESSION[$this->prefixoChaves . 'logado'] = true;
        $_SESSION[$this->prefixoChaves . 'roles']  = $this->getRolesByUserId((int) ($query->id ?? 0));

        if ($this->cookie) {
            $valor = join('#', [$usuario, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
            $valor = sha1($valor);

            setcookie(
                $this->prefixoChaves . 'token',
                $valor,
                time() + 60 * 60 * 48,
                $this->cookiePath,
                '',
                isset($_SERVER['HTTPS']),
                true
            );
        }

        if ($lembrar) {
            $this->lembrarDados($usuario);
        }

        return true;
    }

    public function usuarioLogado($cookies = true) {
        static $resultado = null;

        if ($resultado !== null) {
            return $resultado;
        }

        if ($this->iniciaSessao && session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (!isset($_SESSION[$this->prefixoChaves . 'logado']) || !$_SESSION[$this->prefixoChaves . 'logado']) {
            if ($cookies) {
                $resultado = $this->verificaDadosLembrados();
                return $resultado;
            }

            $this->erro = 'Não há usuário logado';
            $resultado = false;
            return false;
        }

        if ($this->cookie) {
            $sessionUsuario = (string) ($_SESSION[$this->prefixoChaves . $this->campos['usuario']] ?? '');

            if ($sessionUsuario === '') {
                $this->erro = 'Não há usuário logado';
                $resultado = false;
                return false;
            }

            if (!isset($_COOKIE[$this->prefixoChaves . 'token'])) {
                $this->erro = 'Não há usuário logado';
                $resultado = false;
                return false;
            }

            $valor = join('#', [
                $sessionUsuario,
                $_SERVER['REMOTE_ADDR'],
                $_SERVER['HTTP_USER_AGENT']
            ]);

            $valor = sha1($valor);

            if ($_COOKIE[$this->prefixoChaves . 'token'] !== $valor) {
                $this->erro = 'Não há usuário logado';
                $resultado = false;
                return false;
            }
        }

        if (!$this->acessoCorretorMasterLiberado((int) ($_SESSION[$this->prefixoChaves . 'id'] ?? 0))) {
            $_SESSION[$this->prefixoChaves . 'logado'] = false;
            $this->erro = 'Acesso aguardando a aprovação e o aceite do contrato.';
            $resultado = false;
            return false;
        }

        $resultado = true;
        return true;
    }

    public function getRoles() {
        if ($this->iniciaSessao && session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $roles = $_SESSION[$this->prefixoChaves . 'roles'] ?? [];
        return is_array($roles) ? $roles : [];
    }

    public function hasRole($role) {
        $role = (string) $role;
        if ($role === '') {
            return false;
        }

        return in_array($role, $this->getRoles(), true);
    }

    public function lembrarDados($usuario) {
        global $db;

        $tempo = strtotime("+{$this->lembrarTempo} day");
        $token = bin2hex(random_bytes(32));

        if ($this->filtraDados) {
            $usuario = $db->escape($usuario);
        }

        $db->query("UPDATE {$this->getTabelaUsuarios()}
                    SET remember_token = '{$token}',
                        remember_expiry = FROM_UNIXTIME({$tempo})
                    WHERE `{$this->campos['usuario']}` = '{$usuario}'");

        setcookie(
            $this->prefixoChaves . 'remember',
            $token,
            $tempo,
            $this->cookiePath,
            '',
            isset($_SERVER['HTTPS']),
            true
        );
    }

    public function verificaDadosLembrados() {
        global $db;

        if (!isset($_COOKIE[$this->prefixoChaves . 'remember'])) {
            return false;
        }

        $token = $db->escape($_COOKIE[$this->prefixoChaves . 'remember']);

        $sql = "SELECT `{$this->campos['usuario']}` FROM {$this->getTabelaUsuarios()}
                WHERE remember_token = '{$token}'
                AND remember_expiry > NOW()
                AND status = 1
                LIMIT 1";

        $user = $db->get_row($sql);

        if (!$user) {
            $this->limpaDadosLembrados();
            return false;
        }

        $novoToken = bin2hex(random_bytes(32));
        $tempo = strtotime("+{$this->lembrarTempo} day");

        $db->query("UPDATE {$this->getTabelaUsuarios()}
                    SET remember_token = '{$novoToken}',
                        remember_expiry = FROM_UNIXTIME({$tempo})
                    WHERE `{$this->campos['usuario']}` = '{$user->{$this->campos['usuario']}}'");

        setcookie(
            $this->prefixoChaves . 'remember',
            $novoToken,
            $tempo,
            $this->cookiePath,
            '',
            isset($_SERVER['HTTPS']),
            true
        );

        return $this->logaUsuarioComToken($user->{$this->campos['usuario']});
    }

    private function logaUsuarioComToken($usuario) {
        $query = $this->getUsuarioByLogin($usuario);
        if (!$query) {
            return false;
        }

        if ($this->iniciaSessao && session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        session_regenerate_id(true);

        if ($this->dados !== false) {
            foreach ($this->dados as $campo) {
                $_SESSION[$this->prefixoChaves . $campo] = $query->{$campo} ?? null;
            }
        }

        $_SESSION[$this->prefixoChaves . 'logado'] = true;
        $_SESSION[$this->prefixoChaves . 'roles']  = $this->getRolesByUserId((int) ($query->id ?? 0));

        if ($this->cookie) {
            $valor = sha1(join('#', [$usuario, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]));
            setcookie(
                $this->prefixoChaves . 'token',
                $valor,
                time() + 60 * 60 * 48,
                $this->cookiePath,
                '',
                isset($_SERVER['HTTPS']),
                true
            );
        }

        return true;
    }

    public function logout($cookies = true) {
        if ($this->iniciaSessao && session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $tamanho = strlen($this->prefixoChaves);

        foreach ($_SESSION as $chave => $valor) {
            if (substr($chave, 0, $tamanho) == $this->prefixoChaves) {
                unset($_SESSION[$chave]);
            }
        }

        if ($this->cookie && isset($_COOKIE[$this->prefixoChaves . 'token'])) {
            setcookie($this->prefixoChaves . 'token', false, (time() - 3600), $this->cookiePath);
            unset($_COOKIE[$this->prefixoChaves . 'token']);
        }

        if ($cookies) {
            $this->limpaDadosLembrados();
        }

        return !$this->usuarioLogado(false);
    }

    public function limpaDadosLembrados() {
        global $db;

        if (!isset($_COOKIE[$this->prefixoChaves . 'remember'])) {
            return;
        }

        $token = $db->escape($_COOKIE[$this->prefixoChaves . 'remember']);

        $db->query("UPDATE {$this->getTabelaUsuarios()}
                    SET remember_token = NULL, remember_expiry = NULL
                    WHERE remember_token = '{$token}'");

        setcookie($this->prefixoChaves . 'remember', false, (time() - 3600), $this->cookiePath);
        unset($_COOKIE[$this->prefixoChaves . 'remember']);
    }

    // -------------------------------------------------------------------------
    // Getters de dados do usuário logado (lêem da sessão via prefixo)
    // -------------------------------------------------------------------------

    public function getId(): int {
        return (int) ($_SESSION[$this->prefixoChaves . 'id'] ?? 0);
    }

    public function getNome(): string {
        return trim((string) ($_SESSION[$this->prefixoChaves . 'nome'] ?? 'Usuário'));
    }

    public function getPrimeiroNome(): string {
        $nome    = $this->getNome();
        $partes  = preg_split('/\s+/', $nome);
        $primeiro = trim((string) ($partes[0] ?? ''));
        return $primeiro !== '' ? $primeiro : 'Usuário';
    }

    public function getEmail(): string {
        return trim((string) ($_SESSION[$this->prefixoChaves . 'email'] ?? ''));
    }

    private function getCelularByUsuario(int $idUsuario): string {
        global $db, $tables;

        $idUsuario = (int) $idUsuario;
        if ($idUsuario <= 0) {
            return '';
        }

        $idConstrutora = $this->getConstrutoraIdByUsuario($idUsuario);
        if ($idConstrutora <= 0) {
            $email = trim((string) ($_SESSION[$this->prefixoChaves . 'email'] ?? ''));
            if ($email === '') {
                return '';
            }

            $celularCliente = $db->get_var("SELECT celular FROM {$tables['CLIENTES']} WHERE email = '" . $db->escape($email) . "' LIMIT 1");
            return trim((string) $celularCliente);
        }

        $celular = $db->get_var("SELECT celular FROM {$tables['CONSTRUTORAS']} WHERE id = '{$idConstrutora}' LIMIT 1");
        return trim((string) $celular);
    }

    public function getCelular(): string {
        global $db, $tables;

        if ($this->isAnunciante()) {
            $celularConstrutora = $this->getCelularByUsuario($this->getId());
            if ($celularConstrutora !== '') {
                return $celularConstrutora;
            }
        }

        $email = trim((string) ($_SESSION[$this->prefixoChaves . 'email'] ?? ''));
        if ($email === '') {
            return '';
        }

        $celularCliente = $db->get_var("SELECT celular FROM {$tables['CLIENTES']} WHERE email = '" . $db->escape($email) . "' LIMIT 1");
        return trim((string) $celularCliente);
    }

    private function getConstrutoraIdByUsuario(int $idUsuario): int {
        global $db, $tables;

        $idUsuario = (int) $idUsuario;
        if ($idUsuario <= 0) {
            return 0;
        }

        return (int) $db->get_var("SELECT id_construtora FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_usuario = '{$idUsuario}' AND id_construtora IS NOT NULL LIMIT 1");
    }

    private function getCorretorMasterContaByUsuario(int $idUsuario): ?object {
        global $db, $tables;

        $idUsuario = (int) $idUsuario;
        if ($idUsuario <= 0) {
            return null;
        }

        return $db->get_row("
            SELECT
                ac.id,
                ac.nome_fantasia AS conta_nome,
                ac.id_plano,
                p.titulo AS plano_nome,
                p.qtd_empreendimentos_total
            FROM {$tables['ANUNCIANTE_CONTAS']} AS ac
            INNER JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu ON acu.id_conta = ac.id
            INNER JOIN {$tables['PLANOS_ANUNCIOS']} AS p ON p.id = ac.id_plano
            WHERE acu.id_usuario = '{$idUsuario}'
              AND acu.status = 1
              AND ac.status = 1
              AND ac.tipo_conta = 'corretor'
              AND p.status = 1
              AND p.tipo_plano = 'corretor'
            LIMIT 1
        ");
    }

    private function getNomeFantasiaByUsuario(int $idUsuario): string {
        global $db, $tables;

        $idConstrutora = $this->getConstrutoraIdByUsuario($idUsuario);
        if ($idConstrutora <= 0) {
            return '';
        }

        $nomeFantasia = $db->get_var("SELECT nome_fantasia FROM {$tables['CONSTRUTORAS']} WHERE id = '{$idConstrutora}' LIMIT 1");

        return trim((string) $nomeFantasia);
    }

    public function getNomeExibicao(): string {
        $nome = $this->getNome();

        if ($this->isAnunciante()) {
            $contaCorretor = $this->getCorretorMasterContaByUsuario($this->getId());
            $nomeConta = trim((string) ($contaCorretor->conta_nome ?? ''));

            if ($nomeConta !== '') {
                return $nomeConta;
            }

            $nomeFantasia = $this->getNomeFantasiaByUsuario($this->getId());

            if ($nomeFantasia !== '') {
                return $nomeFantasia;
            }
        }

        return $nome;
    }

    public function isAnunciante(): bool {
        return $this->hasRole('anunciante');
    }

    public function isCorretor(): bool {
        return $this->getCorretorMasterContaByUsuario($this->getId()) !== null;
    }

    public function getPlanoId(): int {
        return (int) ($_SESSION[$this->prefixoChaves . 'plano_id'] ?? 0);
    }

    public function getPlanoNome(): string {
        return (string) ($_SESSION[$this->prefixoChaves . 'plano_nome'] ?? '');
    }

    public function getPlanoQtdEmps(): int {
        return (int) ($_SESSION[$this->prefixoChaves . 'plano_qtd_empreendimentos'] ?? 0);
    }

    public function setPlano(int $id, string $nome, int $qtdEmpreendimentos): void {
        $_SESSION[$this->prefixoChaves . 'plano_id']       = $id;
        $_SESSION[$this->prefixoChaves . 'plano_nome']     = $nome;
        $_SESSION[$this->prefixoChaves . 'plano_qtd_empreendimentos'] = $qtdEmpreendimentos;
    }

    public function loadPlanoAnunciante(): void {
        global $db, $tables;

        if (isset($_SESSION[$this->prefixoChaves . 'plano_id'])) {
            return;
        }

        $idUsuario = $this->getId();

        $contaCorretor = $this->getCorretorMasterContaByUsuario($idUsuario);

        if ($contaCorretor) {
            $this->setPlano(
                (int) ($contaCorretor->id_plano ?? 0),
                (string) ($contaCorretor->plano_nome ?? ''),
                (int) ($contaCorretor->qtd_empreendimentos_total ?? 0)
            );
            return;
        }

        $plano = $db->get_row("
            SELECT p.id, p.titulo, p.qtd_empreendimentos
            FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} AS uap
            INNER JOIN {$tables['CONSTRUTORAS']} AS c ON c.id = uap.id_construtora
            INNER JOIN {$tables['PLANOS_ANUNCIOS']} AS p ON p.id = c.id_plano
            WHERE uap.id_usuario = '{$idUsuario}'
              AND uap.id_construtora IS NOT NULL
            LIMIT 1
        ");

        if ($plano) {
            $this->setPlano((int) $plano->id, (string) $plano->titulo, (int) $plano->qtd_empreendimentos);
        } else {
            $this->setPlano(0, '', 0);
        }
    }

    public function toObject(): \stdClass {
        $obj                = new \stdClass();
        $obj->id            = $this->getId();
        $obj->nome          = $this->getNome();
        $obj->nome_exibicao = $this->getNomeExibicao();
        $obj->primeiro_nome = $this->getPrimeiroNome();
        $obj->email         = $this->getEmail();
        $obj->celular       = $this->getCelular();
        $obj->roles         = $this->getRoles();
        $obj->is_anunciante = $this->isAnunciante();
        $obj->is_corretor   = $this->isCorretor();
        $obj->plano_id      = $this->getPlanoId();
        $obj->plano_nome    = $this->getPlanoNome();
        $obj->plano_qtd_empreendimentos = $this->getPlanoQtdEmps();
        return $obj;
    }
}
