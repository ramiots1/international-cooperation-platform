<?php
require_once ROOT . '/core/Database.php';

// Base class of all models: one subclass per table, all SQL lives in models.
//
// The reusable query functions below are the only place that talks to PDO:
//   select()      -> all rows            selectOne()   -> one row or null
//   selectValue() -> one value           run()         -> INSERT / UPDATE / DELETE, number of rows changed
//   insertRow()   -> INSERT, new id
// Each one opens the connection, prepares the SQL, binds every value with bindParam(), runs it,
// and closes the connection. A model method only writes its SQL and calls one of them.
//
// Transactions: the method that needs one opens the connection itself (connect()), starts the
// transaction and passes that connection as the last argument ($pdo) to every query of the
// transaction, including the ones of other models; the functions then use it and do not close it.
abstract class Model
{
    protected $table;              // table name, set by the subclass
    protected $fillable = array(); // columns allowed in insert()/update()

    // ------------------------------------------------------------------ connection

    protected function connect()
    {
        return Database::connect();
    }

    protected function disconnect(&$pdo)
    {
        Database::disconnect($pdo);
    }

    // ------------------------------------------------------------------ reusable query functions

    protected function select($sql, array $params = array(), $pdo = null)
    {
        return $this->query($sql, $params, $pdo, 'all');
    }

    protected function selectOne($sql, array $params = array(), $pdo = null)
    {
        $row = $this->query($sql, $params, $pdo, 'one');
        return $row === false ? null : $row;
    }

    protected function selectValue($sql, array $params = array(), $pdo = null)
    {
        $value = $this->query($sql, $params, $pdo, 'value');
        return $value === false ? null : $value;
    }

    protected function run($sql, array $params = array(), $pdo = null)
    {
        return $this->query($sql, $params, $pdo, 'count');
    }

    protected function insertRow($sql, array $params = array(), $pdo = null)
    {
        return (int) $this->query($sql, $params, $pdo, 'id');
    }

    // Opens the connection (unless a transaction gave one), runs the query, reads the result
    // in the asked form, then closes the connection it opened.
    private function query($sql, array $params, $pdo, $result)
    {
        $ownConnection = ($pdo === null);
        if ($ownConnection) {
            $pdo = $this->connect();
        }
        try {
            $stmt = $pdo->prepare($sql);
            $this->bindAll($stmt, $params);
            $stmt->execute();
            if ($result === 'all') {
                return $stmt->fetchAll();
            }
            if ($result === 'one') {
                return $stmt->fetch();
            }
            if ($result === 'value') {
                return $stmt->fetchColumn();
            }
            if ($result === 'id') {
                return $pdo->lastInsertId();     // read on the same connection as the INSERT
            }
            return $stmt->rowCount();
        } finally {
            $stmt = null;
            if ($ownConnection) {
                $this->disconnect($pdo);
            }
        }
    }

    // Binds each value to its "?" (1, 2, 3...) with its type. bindParam() binds a variable by
    // reference, so it is given $params[$i] (which stays alive until execute()), never a loop copy.
    private function bindAll(PDOStatement $stmt, array &$params)
    {
        $params = array_values($params);
        for ($i = 0; $i < count($params); $i++) {
            $stmt->bindParam($i + 1, $params[$i], $this->typeOf($params[$i]));
        }
    }

    private function typeOf($value)
    {
        if ($value === null) {
            return PDO::PARAM_NULL;
        }
        if (is_int($value) || is_bool($value)) {
            return PDO::PARAM_INT;
        }
        return PDO::PARAM_STR;
    }

    // ------------------------------------------------------------------ common queries

    public function find($id, $pdo = null)
    {
        return $this->selectOne('SELECT * FROM ' . $this->table . ' WHERE id = ?', array((int) $id), $pdo);
    }

    public function all()
    {
        return $this->select('SELECT * FROM ' . $this->table . ' ORDER BY id');
    }

    // Reference tables only (they have is_active). Inactive rows disappear from dropdowns,
    // except the one already used by the record being edited.
    public function activeOrCurrent($currentId = null)
    {
        return $this->select('SELECT * FROM ' . $this->table . ' WHERE is_active = 1 OR id = ? ORDER BY id',
            array((int) $currentId));
    }

    // True when another row (id different from $exceptId) already has this value in $column.
    // $column comes from the admin whitelist (our code), never from the request.
    public function existsWhere($column, $value, $exceptId = 0)
    {
        return (int) $this->selectValue('SELECT COUNT(*) FROM ' . $this->table . ' WHERE ' . $column . ' = ? AND id <> ?',
            array($value, (int) $exceptId)) > 0;
    }

    // Keeps only the $fillable columns, so a crafted form cannot set other columns.
    // Column names come from $fillable (our code), values are bound as parameters.
    public function insert(array $data, $pdo = null)
    {
        $data = $this->onlyFillable($data);
        $columns = implode(', ', array_keys($data));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        return $this->insertRow('INSERT INTO ' . $this->table . ' (' . $columns . ') VALUES (' . $marks . ')',
            array_values($data), $pdo);
    }

    public function update($id, array $data, $pdo = null)
    {
        $data = $this->onlyFillable($data);
        $sets = array();
        foreach (array_keys($data) as $column) {
            $sets[] = $column . ' = ?';
        }
        $values = array_values($data);
        $values[] = (int) $id;
        $this->run('UPDATE ' . $this->table . ' SET ' . implode(', ', $sets) . ' WHERE id = ?', $values, $pdo);
        return true;
    }

    // Real deletion, used ONLY by the administrator's "Delete" actions (ReferenceController::deleteRow(), AdminUserController::deleteUser()).
    // A row that is still used somewhere cannot be deleted: every reference between tables is a foreign key
    // with ON DELETE RESTRICT, so MySQL itself refuses the DELETE (error 23000). Returns true when deleted,
    // false when the row is used (the admin should deactivate it instead).
    public function deleteIfUnused($id)
    {
        try {
            return $this->run('DELETE FROM ' . $this->table . ' WHERE id = ?', array((int) $id)) === 1;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return false;
            }
            throw $e;
        }
    }

    private function onlyFillable(array $data)
    {
        return array_intersect_key($data, array_flip($this->fillable));
    }
}
