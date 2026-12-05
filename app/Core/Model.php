<?php
namespace App\Core;

/**
 * Model 基类：每张表一个 Model 子类，自动获得 find/insert/update/delete。
 * 通过 $table/$primaryKey/$fillable 定义元数据。
 */
abstract class Model
{
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected bool $softDelete = false;

    /** 合法 SQL 标识符正则（防注入） */
    private const IDENT_REGEX = '/^[a-zA-Z_][a-zA-Z0-9_]*$/';

    public function getTable(): string { return $this->table; }

    /** 按主键查 */
    public function find($id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return DB::queryOne($sql, [$id]);
    }

    /** 条件查询单行 */
    public function findBy(array $conds): ?array
    {
        [$where, $params] = $this->buildWhere($conds);
        return DB::queryOne("SELECT * FROM {$this->table} WHERE {$where} LIMIT 1", $params);
    }

    /** 条件查询多行 */
    public function where(array $conds, string $order = '', int $limit = 0, int $offset = 0): array
    {
        [$where, $params] = $this->buildWhere($conds);
        $sql = "SELECT * FROM {$this->table} WHERE {$where}";
        if ($order) {
            $orderClause = $this->buildOrderClause($order);
            if ($orderClause !== '') $sql .= " ORDER BY {$orderClause}";
        }
        if ($limit > 0) {
            // 签名已强制 int，二次 (int) 转换彻底杜绝注入（int 不可能含 SQL 语义）
            $sql .= ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)max(0, $offset);
        }
        return DB::query($sql, $params);
    }

    /** 分页查询 */
    public function paginate(array $conds, string $order, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($conds);
        $total = (int)DB::scalar("SELECT COUNT(*) FROM {$this->table} WHERE {$where}", $params);
        $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 1;
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $orderClause = $this->buildOrderClause($order);
        $orderSql = $orderClause !== '' ? " ORDER BY {$orderClause}" : '';
        // 签名已强制 int，二次 (int) 转换彻底杜绝注入
        $sql = "SELECT * FROM {$this->table} WHERE {$where}{$orderSql} LIMIT " . (int)$perPage . ' OFFSET ' . (int)$offset;
        $rows = DB::query($sql, $params);
        return ['data' => $rows, 'total' => $total, 'page' => $page, 'perPage' => $perPage, 'totalPages' => $totalPages];
    }

    /** 插入（仅 fillable 字段） */
    public function insert(array $data): int
    {
        $data = $this->filterFillable($data);
        $cols = array_keys($data);
        // 校验列名合法性
        foreach ($cols as $c) {
            if (!preg_match(self::IDENT_REGEX, $c)) {
                throw new \InvalidArgumentException("非法列名: {$c}");
            }
        }
        $placeholders = implode(',', array_fill(0, count($cols), '?'));
        $sql = "INSERT INTO {$this->table} (" . implode(',', $cols) . ") VALUES ({$placeholders})";
        return DB::insert($sql, array_values($data));
    }

    /** 按主键更新 */
    public function update($id, array $data): int
    {
        $data = $this->filterFillable($data);
        $cols = array_keys($data);
        foreach ($cols as $c) {
            if (!preg_match(self::IDENT_REGEX, $c)) {
                throw new \InvalidArgumentException("非法列名: {$c}");
            }
        }
        $set = implode(',', array_map(fn($c) => "{$c} = ?", $cols));
        $params = array_values($data);
        $params[] = $id;
        return DB::execute("UPDATE {$this->table} SET {$set} WHERE {$this->primaryKey} = ?", $params);
    }

    /** 按主键删除（软删则标记 deleted_at） */
    public function delete($id): int
    {
        if ($this->softDelete) {
            return DB::execute("UPDATE {$this->table} SET deleted_at = NOW() WHERE {$this->primaryKey} = ?", [$id]);
        }
        return DB::execute("DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?", [$id]);
    }

    /** 通用 SQL 查询（用于复杂 join） */
    public function raw(string $sql, array $params = []): array
    {
        return DB::query($sql, $params);
    }

    public function rawOne(string $sql, array $params = []): ?array
    {
        return DB::queryOne($sql, $params);
    }

    protected function buildWhere(array $conds): array
    {
        if (empty($conds)) return ['1=1', []];
        $parts = [];
        $params = [];
        $allowedCols = $this->getAllowedColumns();
        foreach ($conds as $col => $val) {
            // 列名校验：必须为合法标识符，且在白名单内（fillable + primaryKey）
            if (!is_string($col) || !preg_match(self::IDENT_REGEX, $col)) {
                throw new \InvalidArgumentException("非法列名: {$col}");
            }
            if (!empty($allowedCols) && !in_array($col, $allowedCols, true)) {
                throw new \InvalidArgumentException("列名不在允许范围: {$col}");
            }
            if (is_array($val)) {
                if (empty($val)) {
                    // IN () 非法，强制为永假
                    $parts[] = "1=0";
                } else {
                    $placeholders = implode(',', array_fill(0, count($val), '?'));
                    $parts[] = "{$col} IN ({$placeholders})";
                    foreach ($val as $v) $params[] = $v;
                }
            } elseif ($val === null) {
                $parts[] = "{$col} IS NULL";
            } else {
                $parts[] = "{$col} = ?";
                $params[] = $val;
            }
        }
        return [implode(' AND ', $parts), $params];
    }

    /**
     * 解析 ORDER BY 子句，支持 "col"、"col ASC"、"col DESC"、"col1, col2 DESC"。
     * 列名必须通过标识符正则校验，方向仅允许 ASC/DESC。
     * 返回安全的 ORDER BY 字符串；非法返回空串。
     */
    protected function buildOrderClause(string $order): string
    {
        $order = trim($order);
        if ($order === '') return '';
        $allowedCols = $this->getAllowedColumns();
        $safeParts = [];
        foreach (explode(',', $order) as $piece) {
            $piece = trim($piece);
            if ($piece === '') continue;
            // 拆分列名与方向
            if (preg_match('/^([a-zA-Z_][a-zA-Z0-9_]*)\s+(ASC|DESC)$/i', $piece, $m)) {
                $col = $m[1];
                $dir = strtoupper($m[2]);
            } elseif (preg_match('/^([a-zA-Z_][a-zA-Z0-9_]*)$/', $piece, $m)) {
                $col = $m[1];
                $dir = 'ASC';
            } else {
                // 不合法，跳过此项
                continue;
            }
            if (!empty($allowedCols) && !in_array($col, $allowedCols, true)) {
                continue;
            }
            $safeParts[] = "{$col} {$dir}";
        }
        return implode(', ', $safeParts);
    }

    /**
     * 返回允许在 where/order 中使用的列白名单。
     * 包含 fillable + 主键 + 常见系统列（id/created_at/updated_at/deleted_at/status）。
     */
    protected function getAllowedColumns(): array
    {
        $cols = $this->fillable;
        $systemCols = [$this->primaryKey, 'created_at', 'updated_at', 'deleted_at', 'status'];
        foreach ($systemCols as $sc) {
            if (!in_array($sc, $cols, true)) $cols[] = $sc;
        }
        return $cols;
    }

    protected function filterFillable(array $data): array
    {
        if (empty($this->fillable)) return $data;
        return array_intersect_key($data, array_flip($this->fillable));
    }
}
