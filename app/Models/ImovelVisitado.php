<?php

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';
require_once APP_MODELS . 'Imovel.php';
require_once APP_MODELS . 'Empreendimento.php';
require_once APP_MODELS . 'Construtora.php';

class ImovelVisitado extends BaseModel {

    private const COOKIE_NAME  = 'imoveis_visitados';
    private const COOKIE_TTL   = 2592000;
    private const COOKIE_LIMIT = 30;

    public static function getTable() {
        global $tables;
        return $tables['USUARIOS_PORTAL_IMOVEIS_VISITADOS'];
    }

    public static function registerVisit(int $idImovel, int $idUsuario = 0): bool {
        $idImovel = (int) $idImovel;
        $idUsuario = (int) $idUsuario;

        if ($idImovel <= 0) {
            return false;
        }

        if ($idUsuario > 0) {
            return self::registerLoggedVisit($idUsuario, $idImovel);
        }

        return self::registerGuestVisit($idImovel);
    }

    public static function syncGuestCookieToUser(int $idUsuario): bool {
        $idUsuario = (int) $idUsuario;
        if ($idUsuario <= 0) {
            return false;
        }

        $visits = self::getGuestCookieVisits();
        if (empty($visits)) {
            return true;
        }

        foreach ($visits as $visit) {
            $idImovel = (int) ($visit['id_imovel'] ?? 0);
            if ($idImovel <= 0) {
                continue;
            }

            self::upsertLoggedVisit($idUsuario, $idImovel, $visit['visitado_em'] ?? null);
        }

        self::clearGuestCookie();
        return true;
    }

    public static function getRecentByUser(int $idUsuario, int $limit = 10) {
        $idUsuario = (int) $idUsuario;
        $limit = max(1, (int) $limit);

        if ($idUsuario <= 0) {
            return [];
        }

        return self::find(self::getTable() . ' AS iv')
            ->select('iv.id_imovel, iv.total_visitas, iv.visitado_em, i.id, i.titulo, i.permalink, i.preco, i.carac_metragem, i.carac_quartos, i.carac_banheiros, i.carac_garagens, i.id_empreendimento, i.planta_tipo, i.imagem_capa, i.valor_abaixo_mercado, e.data_lancamento, e.para_investidor, e.titulo AS empreendimento, e.categoria, e.bairro, e.cidade, e.estado, e.endereco, e.numero, e.busca_cidade, e.busca_bairro, c.nome_fantasia AS construtora_nome')
            ->join(Imovel::getTable() . ' AS i', 'i.id = iv.id_imovel', 'INNER')
            ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
            ->join(Construtora::getTable() . ' AS c', 'c.id = e.id_construtora', 'LEFT')
            ->where('iv.id_usuario', $idUsuario)
            ->orderBy('iv.visitado_em', 'desc')
            ->limit($limit)
            ->get() ?: [];
    }

    public static function getRecentIds(int $idUsuario = 0, int $limit = 30): array {
        $idUsuario = (int) $idUsuario;
        $limit = max(1, (int) $limit);

        if ($idUsuario > 0) {
            $rows = self::find(self::getTable())
                ->select('id_imovel')
                ->where('id_usuario', $idUsuario)
                ->orderBy('visitado_em', 'desc')
                ->limit($limit)
                ->get() ?: [];

            return array_values(array_map(function ($row) {
                return (int) ($row->id_imovel ?? 0);
            }, $rows));
        }

        $visits = self::getGuestCookieVisits();
        $ids = [];

        foreach ($visits as $visit) {
            $idImovel = (int) ($visit['id_imovel'] ?? 0);
            if ($idImovel > 0) {
                $ids[] = $idImovel;
            }
        }

        return array_slice(array_values(array_unique($ids)), 0, $limit);
    }

    private static function registerLoggedVisit(int $idUsuario, int $idImovel): bool {
        return self::upsertLoggedVisit($idUsuario, $idImovel, date('Y-m-d H:i:s'));
    }

    private static function upsertLoggedVisit(int $idUsuario, int $idImovel, ?string $visitadoEm = null): bool {
        global $db;

        $table = self::getTable();
        $idUsuario = (int) $idUsuario;
        $idImovel = (int) $idImovel;
        $visitadoEm = $visitadoEm ?: date('Y-m-d H:i:s');

        $existing = self::find(self::getTable())
            ->where('id_usuario', $idUsuario)
            ->where('id_imovel', $idImovel)
            ->first();

        if ($existing) {
            $dataUpdate = [
                'total_visitas' => (int) ($existing->total_visitas ?? 0) + 1,
                'visitado_em'   => $visitadoEm,
            ];

            return (bool) self::update($table, $dataUpdate, $existing->id);
        }

        return (bool) $db->query("INSERT INTO {$table} (id_usuario, id_imovel, total_visitas, visitado_em) VALUES ('{$idUsuario}', '{$idImovel}', 1, '" . $db->escape($visitadoEm) . "')");
    }

    private static function registerGuestVisit(int $idImovel): bool {
        $visits = self::getGuestCookieVisits();
        $visitadoEm = date('Y-m-d H:i:s');

        $visits = array_values(array_filter($visits, function ($visit) use ($idImovel) {
            return (int) ($visit['id_imovel'] ?? 0) !== $idImovel;
        }));

        array_unshift($visits, [
            'id_imovel'   => $idImovel,
            'visitado_em' => $visitadoEm,
        ]);

        $visits = array_slice($visits, 0, self::COOKIE_LIMIT);

        return self::setGuestCookie($visits);
    }

    private static function getGuestCookieVisits(): array {
        if (empty($_COOKIE[self::COOKIE_NAME])) {
            return [];
        }

        $decoded = json_decode((string) $_COOKIE[self::COOKIE_NAME], true);
        if (!is_array($decoded)) {
            return [];
        }

        $visits = [];
        foreach ($decoded as $item) {
            $idImovel = (int) ($item['id_imovel'] ?? 0);
            if ($idImovel <= 0) {
                continue;
            }

            $visits[] = [
                'id_imovel'   => $idImovel,
                'visitado_em' => !empty($item['visitado_em']) ? (string) $item['visitado_em'] : null,
            ];
        }

        return $visits;
    }

    private static function setGuestCookie(array $visits): bool {
        $value = json_encode($visits, JSON_UNESCAPED_UNICODE);
        return setcookie(self::COOKIE_NAME, $value, time() + self::COOKIE_TTL, '/');
    }

    private static function clearGuestCookie(): void {
        setcookie(self::COOKIE_NAME, '', time() - 3600, '/');
    }
}
