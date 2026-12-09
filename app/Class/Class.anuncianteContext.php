<?php

require_once APP_MODELS . 'BaseModel.php';
require_once APP_MODELS . 'AnuncianteConta.php';

use App\Models\AnuncianteConta;
use App\Models\BaseModel;

class AnuncianteContext {

    private int $idUsuario;
    private bool $contaCarregada = false;
    private ?object $contaCorretor = null;

    public function __construct(int $idUsuario) {
        $this->idUsuario = max(0, $idUsuario);
    }

    public function getUsuarioId(): int {
        return $this->idUsuario;
    }

    public function getContaCorretor(): ?object {
        if (!$this->contaCarregada) {
            $this->contaCorretor = AnuncianteConta::findActiveByUsuario($this->idUsuario);
            $this->contaCarregada = true;
        }

        return $this->contaCorretor;
    }

    public function isCorretor(): bool {
        return $this->getContaCorretor() !== null;
    }

    public function getModo(): string {
        if ($this->isCorretor()) {
            return 'corretor';
        }

        if ($this->getConstrutoraLegadaId() > 0) {
            return 'legado';
        }

        return 'nenhum';
    }

    public function getConstrutoras(): array {
        $conta = $this->getContaCorretor();
        if (!$conta) {
            $idConstrutora = $this->getConstrutoraLegadaId();
            return $idConstrutora > 0 ? [$idConstrutora] : [];
        }

        return array_map(
            static fn ($construtora): int => (int) ($construtora->id ?? 0),
            AnuncianteConta::getConstrutoras((int) $conta->id)
        );
    }

    public function getConstrutoraAtivaId(?int $idSolicitado = null): int {
        $idSolicitado = (int) ($idSolicitado ?? 0);

        if ($this->isCorretor()) {
            if ($idSolicitado > 0) {
                return AnuncianteConta::hasConstrutora((int) $this->getContaCorretor()->id, $idSolicitado)
                    ? $idSolicitado
                    : 0;
            }

            $idsConstrutoras = $this->getConstrutoras();
            return (int) ($idsConstrutoras[0] ?? 0);
        }

        return $this->getConstrutoraLegadaId();
    }

    public function podeAcessarConstrutora(int $idConstrutora): bool {
        $idConstrutora = (int) $idConstrutora;
        if ($idConstrutora <= 0) {
            return false;
        }

        if ($this->isCorretor()) {
            return AnuncianteConta::hasConstrutora((int) $this->getContaCorretor()->id, $idConstrutora);
        }

        return $idConstrutora === $this->getConstrutoraLegadaId();
    }

    public function getConstrutoraDoAnuncio(int $idAnuncio): int {
        global $tables;

        $idAnuncio = (int) $idAnuncio;
        if ($idAnuncio <= 0) {
            return 0;
        }

        $idConstrutora = (int) BaseModel::getVar(
            "SELECT e.id_construtora
             FROM {$tables['IMOVEIS']} AS i
             INNER JOIN {$tables['EMPREENDIMENTOS']} AS e ON e.id = i.id_empreendimento
             WHERE i.id = {$idAnuncio}
             LIMIT 1"
        );

        return $this->podeAcessarConstrutora($idConstrutora) ? $idConstrutora : 0;
    }

    public function getConstrutoraDoEmpreendimento(int $idEmpreendimento): int {
        global $tables;

        $idEmpreendimento = (int) $idEmpreendimento;
        if ($idEmpreendimento <= 0) {
            return 0;
        }

        $idConstrutora = (int) BaseModel::getVar(
            "SELECT id_construtora
             FROM {$tables['EMPREENDIMENTOS']}
             WHERE id = {$idEmpreendimento}
             LIMIT 1"
        );

        return $this->podeAcessarConstrutora($idConstrutora) ? $idConstrutora : 0;
    }

    public function podeAcessarEmpreendimento(int $idEmpreendimento): bool {
        global $tables;

        $idEmpreendimento = (int) $idEmpreendimento;
        if ($idEmpreendimento <= 0) {
            return false;
        }

        if ($this->isCorretor()) {
            $idConta = (int) ($this->getContaCorretor()->id ?? 0);
            if ($idConta <= 0) {
                return false;
            }

            return (int) BaseModel::getVar(
                "SELECT COUNT(*)
                 FROM {$tables['EMPREENDIMENTOS']} AS e
                 WHERE e.id = {$idEmpreendimento}
                   AND (
                       EXISTS (
                           SELECT 1
                           FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                           WHERE acc.id_conta = {$idConta}
                             AND acc.id_construtora = e.id_construtora
                             AND acc.status = 1
                       )
                       OR EXISTS (
                           SELECT 1
                           FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                           WHERE cco.id = e.id_construtora_corretor
                             AND cco.id_conta = {$idConta}
                             AND cco.status = 1
                       )
                   )"
            ) > 0;
        }

        $idConstrutora = $this->getConstrutoraLegadaId();
        return $idConstrutora > 0 && (int) BaseModel::getVar(
            "SELECT COUNT(*)
             FROM {$tables['EMPREENDIMENTOS']}
             WHERE id = {$idEmpreendimento}
               AND id_construtora = {$idConstrutora}"
        ) > 0;
    }

    public function getCotas(): ?array {
        if (!$this->isCorretor()) {
            return null;
        }

        return AnuncianteConta::getQuotaSnapshot($this->idUsuario);
    }

    public function podeCadastrarConstrutora(): bool {
        $cotas = $this->getCotas();
        return $cotas !== null
            && (int) ($cotas['limites']['construtoras'] ?? 0) > (int) ($cotas['uso']['construtoras'] ?? 0);
    }

    public function podeCadastrarEmpreendimento(): bool {
        $cotas = $this->getCotas();
        return $cotas !== null
            && (int) ($cotas['limites']['empreendimentos'] ?? 0) > (int) ($cotas['uso']['empreendimentos'] ?? 0);
    }

    public function podeCadastrarDestaque(): bool {
        $cotas = $this->getCotas();
        return $cotas !== null
            && (int) ($cotas['limites']['destaques'] ?? 0) > (int) ($cotas['uso']['destaques'] ?? 0);
    }

    private function getConstrutoraLegadaId(): int {
        global $tables;

        if ($this->idUsuario <= 0) {
            return 0;
        }

        return (int) BaseModel::getVar(
            "SELECT id_construtora
             FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']}
             WHERE id_usuario = {$this->idUsuario}
               AND id_construtora IS NOT NULL
             LIMIT 1"
        );
    }
}
