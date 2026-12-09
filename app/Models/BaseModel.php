<?php

/*
|--------------------------------------------------------------------------
| SET BASE MODEL
|--------------------------------------------------------------------------
*/

namespace App\Models;

require_once APP . "Lib/ezsql/ez_sql_core.php";
require_once APP . "Lib/ezsql/ez_sql_mysqli.php";


class BaseModel {
    private static $db;
    private $table;
    private $fields = '*'; // Campos selecionados
    private $conditions = [];
    private $order = '';
    private $limit = '';
    private $joins = [];
    private $group = ''; // Cláusula GROUP BY

    // Método para inicializar a conexão com o banco (chamado automaticamente)
    private static function init() {
        if (self::$db === null) {
            self::$db = new \ezSQL_mysqli(DB_USER,DB_PASS,DB_NAME,DB_HOST);

            self::$db->query("SET NAMES 'utf8'");
            self::$db->query('SET character_set_connection=utf8');
            self::$db->query('SET character_set_client=utf8');
            self::$db->query('SET character_set_results=utf8');
        }
    }

    public static function debug() {
        self::init();
        self::$db->debug();
    }

    public static function findAll($table) {
        self::init();
        return self::$db->get_results("SELECT * FROM {$table}");
    }

    public static function findById($table, $id) {
        self::init();
        return self::$db->get_row("SELECT * FROM {$table} WHERE id = {$id}");
    }

    public static function insert($table, $data) {
        self::init();
        $columns = implode(", ", array_keys($data));
        $values  = [];
        foreach ($data as $value) {
            if ($value === null) {
                $values[] = 'NULL';
            } else {
                $values[] = "'" . self::$db->escape($value) . "'";
            }
        }
        $query   = "INSERT INTO {$table} ({$columns}) VALUES (" . implode(", ", $values) . ")";
        return self::$db->query($query);
    }

    public static function update($table, $data, $id) {
        self::init();
        $fields = [];
        foreach ($data as $column => $value) {
            if ($value === null) {
                $fields[] = "{$column} = NULL";
            } else {
                $fields[] = "{$column} = '" . self::$db->escape($value) . "'";
            }
        }
        $query = "UPDATE {$table} SET " . implode(", ", $fields) . " WHERE id = {$id}";
        return self::$db->query($query);
    }

    public static function delete($table, $id) {
        self::init();
        return self::$db->query("DELETE FROM {$table} WHERE id = {$id}");
    }

    public static function findWhere($table, $conditions = [], $logicOperator = 'AND') {
        self::init();
        $whereClause = '';
        if (!empty($conditions)) {
            $whereParts = [];
            foreach ($conditions as $column => $value) {
                $escapedValue = self::$db->escape($value);
                $whereParts[] = "{$column} = '{$escapedValue}'";
            }
            $whereClause = 'WHERE ' . implode(" {$logicOperator} ", $whereParts);
        }
        $query = "SELECT * FROM {$table} {$whereClause}";
        return self::$db->get_results($query);
    }






    

   

    // Define a tabela e retorna uma instância para encadeamento
    public static function find($table) {
        $instance = new self();
        $instance->table = $table;
        self::init();
        return $instance;
    }

    // Define os campos a serem selecionados
    public function select($fields) {
        if (is_array($fields)) {
            $this->fields = implode(', ', $fields);
        } else {
            $this->fields = $fields;
        }
        return $this; // Permite encadeamento
    }

    // Adiciona uma condição WHERE
    public function where($column, $operator, $value = null) {
        if ($value === null) {
            // Caso apenas dois parâmetros sejam passados
            $value = $operator;
            $operator = '=';
        }
        
        // Determina se o valor deve ter aspas ou não
        if (is_numeric($value)) {
            // Para números (int, float), não adiciona aspas
            $formattedValue = $value;
        } elseif (is_null($value)) {
            // Para NULL, usa IS NULL ou IS NOT NULL
            $formattedValue = 'NULL';
            if ($operator === '=') {
                $operator = 'IS';
            } elseif ($operator === '!=') {
                $operator = 'IS NOT';
            }
        } else {
            // Para strings, escapa e adiciona aspas
            $formattedValue = "'" . self::$db->escape($value) . "'";
        }
        
        $this->conditions[] = "{$column} {$operator} {$formattedValue}";
        return $this; // Permite encadeamento
    }

    // Adiciona uma condição WHERE com SQL puro (raw)
    public function whereRaw($rawCondition) {
        $this->conditions[] = $rawCondition;
        return $this; // Permite encadeamento
    }

    // Adiciona uma condição WHERE IN
    public function whereIn($column, $values) {
        if (empty($values)) {
            // Se o array estiver vazio, adiciona condição sempre falsa
            $this->conditions[] = "1 = 0";
            return $this;
        }

        // Processa os valores
        $escapedValues = [];
        foreach ($values as $value) {
            if (is_numeric($value)) {
                $escapedValues[] = $value;
            } else {
                $escapedValues[] = "'" . self::$db->escape($value) . "'";
            }
        }

        $valuesList = implode(', ', $escapedValues);
        $this->conditions[] = "{$column} IN ({$valuesList})";
        
        return $this; // Permite encadeamento
    }

    // Adiciona uma cláusula ORDER BY
    public function orderBy($column, $direction = 'asc') {
        if (empty($this->order)) {
            $this->order = "ORDER BY {$column} " . strtoupper($direction);
        } else {
            // Remove "ORDER BY" se já existir e adiciona vírgula
            $this->order .= ", {$column} " . strtoupper($direction);
        }
        return $this; // Permite encadeamento
    }

    // Adiciona uma cláusula LIMIT
    public function limit($count, $offset = null) {
        $this->limit = $offset !== null ? "LIMIT {$offset}, {$count}" : "LIMIT {$count}";
        return $this; // Permite encadeamento
    }

    // Adiciona um OFFSET (usado com limit)
    public function offset($offset) {
        // Se já existe um limit definido, precisamos reconstruir
        if (!empty($this->limit)) {
            // Extrai o número do limit atual
            preg_match('/LIMIT\s+(\d+)/', $this->limit, $matches);
            if (!empty($matches[1])) {
                $this->limit = "LIMIT {$offset}, {$matches[1]}";
            }
        } else {
            // Se não há limit, adiciona um offset padrão (MySQL requer limit com offset)
            $this->limit = "LIMIT {$offset}, 99999"; // Valor máximo BIGINT
        }
        return $this; // Permite encadeamento
    }

    // Adiciona um JOIN
    public function join($table, $on, $type = 'INNER') {
        $this->joins[] = strtoupper($type) . " JOIN {$table} ON {$on}";
        return $this; // Permite encadeamento
    }

    // Adiciona uma cláusula GROUP BY
    public function groupBy($columns) {
        if (is_array($columns)) {
            $this->group = "GROUP BY " . implode(', ', $columns);
        } else {
            $this->group = "GROUP BY {$columns}";
        }
        return $this; // Permite encadeamento
    }

    // Executa a consulta e retorna os resultados
    public function get() {
        $query = $this->buildSelectQuery();
        return self::$db->get_results($query);
    }

    // Monta a SQL final do SELECT atual
    public function toSql() {
        return $this->buildSelectQuery();
    }

    // Monta a SQL final considerando filtros, joins, ordenação e paginação
    private function buildSelectQuery() {
        $whereClause = !empty($this->conditions) ? 'WHERE ' . implode(' AND ', $this->conditions) : '';
        $joinClause  = implode(' ', $this->joins);
        $query = "SELECT {$this->fields} FROM {$this->table} {$joinClause} {$whereClause} {$this->group} {$this->order} {$this->limit}";
        return $query;
    }

    public function first() {
        $this->limit(1);
        $results = $this->get();
        return !empty($results) ? $results[0] : null;
    }

    // Conta o número de registros
    public function count() {
        $whereClause = !empty($this->conditions) ? 'WHERE ' . implode(' AND ', $this->conditions) : '';
        $joinClause  = implode(' ', $this->joins);
        $query = "SELECT COUNT(*) as total FROM {$this->table} {$joinClause} {$whereClause} {$this->group}";
        $result = self::$db->get_row($query);
        return $result ? (int)$result->total : 0;
    }

    // Retorna o ID do último INSERT
    public static function lastInsertId() {
        self::init();
        return (int) self::$db->insert_id;
    }

    // Executa um SELECT de valor único (get_var)
    public static function getVar($query) {
        self::init();
        return self::$db->get_var($query);
    }

    // Executa um SELECT de uma única linha (get_row)
    public static function getRow($query) {
        self::init();
        return self::$db->get_row($query);
    }

    // Executa um SELECT de múltiplas linhas (get_results)
    public static function getResults($query) {
        self::init();
        return self::$db->get_results($query);
    }

    // Executa query SQL diretamente
    public static function query($query) {
        self::init();
        return self::$db->query($query);
    }

    // Escapa um valor para uso seguro em queries
    public static function escape($value) {
        self::init();
        return self::$db->escape($value);
    }

    // Update com condições WHERE customizadas (array associativo)
    public static function updateWhere($table, $data, $conditions) {
        self::init();
        $fields = [];
        foreach ($data as $column => $value) {
            if ($value === null) {
                $fields[] = "{$column} = NULL";
            } else {
                $fields[] = "{$column} = '" . self::$db->escape($value) . "'";
            }
        }
        $whereParts = [];
        foreach ($conditions as $column => $value) {
            $whereParts[] = "{$column} = '" . self::$db->escape($value) . "'";
        }
        $query = "UPDATE {$table} SET " . implode(", ", $fields) . " WHERE " . implode(" AND ", $whereParts);
        return self::$db->query($query);
    }

    // Delete com condições WHERE customizadas (array associativo)
    public static function deleteWhere($table, $conditions) {
        self::init();
        $whereParts = [];
        foreach ($conditions as $column => $value) {
            $whereParts[] = "{$column} = '" . self::$db->escape($value) . "'";
        }
        $query = "DELETE FROM {$table} WHERE " . implode(" AND ", $whereParts);
        return self::$db->query($query);
    }

}