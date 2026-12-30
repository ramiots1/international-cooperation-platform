<?php
require_once ROOT . '/core/Database.php';

// Base class of all models: one subclass per table, all SQL lives in models.
abstract class Model
{
    protected $table;           // table name, set by the subclass
    protected $fillable = array(); // columns allowed in insert()/update()

    protected function db()
    {
        return Database::get();
    }

    public function find($id)
    {
        $stmt = $this->db()->prepare('SELECT * FROM ' . $this->table . ' WHERE id = ?');
        $stmt->execute(array($id));
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function all()
    {
        return $this->db()->query('SELECT * FROM ' . $this->table . ' ORDER BY id')->fetchAll();
    }

    // Reference tables only (they have is_active). Inactive rows disappear from dropdowns,
    // except the one already used by the record being edited.
    public function activeOrCurrent($currentId = null)
    {
        $stmt = $this->db()->prepare('SELECT * FROM ' . $this->table . ' WHERE is_active = 1 OR id = ? ORDER BY id');
        $stmt->execute(array((int) $currentId));
        return $stmt->fetchAll();
    }

    // True when another row (id different from $exceptId) already has this value in $column.
    // $column comes from the admin whitelist (our code), never from the request.
    public function existsWhere($column, $value, $exceptId = 0)
    {
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM ' . $this->table . ' WHERE ' . $column . ' = ? AND id <> ?');
        $stmt->execute(array($value, (int) $exceptId));
        return (int) $stmt->fetchColumn() > 0;
    }

    // Keeps only the $fillable columns, so a crafted form cannot set other columns.
    // Column names come from $fillable (our code), values are bound as parameters.
    public function insert(array $data)
    {
        $data = $this->onlyFillable($data);
        $columns = implode(', ', array_keys($data));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        $stmt = $this->db()->prepare('INSERT INTO ' . $this->table . ' (' . $columns . ') VALUES (' . $marks . ')');
        $stmt->execute(array_values($data));
        return (int) $this->db()->lastInsertId();
    }

    public function update($id, array $data)
    {
        $data = $this->onlyFillable($data);
        $sets = array();
        foreach (array_keys($data) as $column) {
            $sets[] = $column . ' = ?';
        }
        $stmt = $this->db()->prepare('UPDATE ' . $this->table . ' SET ' . implode(', ', $sets) . ' WHERE id = ?');
        $values = array_values($data);
        $values[] = $id;
        return $stmt->execute($values);
    }

    // Real deletion, used ONLY by the administrator's "Delete" actions (AdminController).
    // A row that is still used somewhere cannot be deleted: every reference between tables is a foreign key
    // with ON DELETE RESTRICT, so MySQL itself refuses the DELETE (error 23000). Returns true when deleted,
    // false when the row is used (the admin should deactivate it instead).
    public function deleteIfUnused($id)
    {
        try {
            $stmt = $this->db()->prepare('DELETE FROM ' . $this->table . ' WHERE id = ?');
            $stmt->execute(array((int) $id));
            return $stmt->rowCount() === 1;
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
