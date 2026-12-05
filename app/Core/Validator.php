<?php
namespace App\Core;

class Validator
{
    /**
     * 规则示例：
     *   ['username' => 'required|min:3|max:32|unique:users,username']
     *   ['email' => 'required|email|unique:users,email']
     *   ['price' => 'required|numeric|min:0']
     * 返回 [validated_data, errors[]]
     */
    public static function make(array $input, array $rules): array
    {
        $errors = [];
        $validated = [];

        foreach ($rules as $field => $ruleStr) {
            $value = $input[$field] ?? null;
            $rulesArr = explode('|', $ruleStr);
            $label = $field;

            foreach ($rulesArr as $rule) {
                [$name, $param] = self::parseRule($rule);
                $ok = self::check($name, $param, $value, $field, $input);
                if ($ok !== true) {
                    $errors[$field][] = $ok;
                    break;
                }
            }
            $validated[$field] = $value;
        }

        return [$validated, $errors];
    }

    private static function parseRule(string $rule): array
    {
        $parts = explode(':', $rule, 2);
        return [$parts[0], $parts[1] ?? null];
    }

    private static function check(string $name, ?string $param, $value, string $field, array $input)
    {
        switch ($name) {
            case 'required':
                if ($value === null || $value === '' || $value === []) return \App\Core\__('be.0023', ['p0'=>$field]);
                return true;
            case 'min':
                if (is_numeric($value)) {
                    if ((float)$value < (float)$param) return \App\Core\__('be.0025', ['p0'=>$field, 'p1'=>$param]);
                } else {
                    if (mb_strlen((string)$value) < (int)$param) return \App\Core\__('be.0033', ['p0'=>$field, 'p1'=>$param]);
                }
                return true;
            case 'max':
                if (is_numeric($value)) {
                    if ((float)$value > (float)$param) return \App\Core\__('be.0024', ['p0'=>$field, 'p1'=>$param]);
                } else {
                    if (mb_strlen((string)$value) > (int)$param) return \App\Core\__('be.0034', ['p0'=>$field, 'p1'=>$param]);
                }
                return true;
            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) return \App\Core\__('be.0032', ['p0'=>$field]);
                return true;
            case 'numeric':
                if (!is_numeric($value)) return \App\Core\__('be.0029', ['p0'=>$field]);
                return true;
            case 'in':
                $allowed = explode(',', $param);
                if (!in_array($value, $allowed, true)) return \App\Core\__('be.0027', ['p0'=>$field]);
                return true;
            case 'unique':
                [$table, $column] = explode(',', $param, 2);
                // 白名单校验，防止表名/列名注入
                if (!self::isUniqueAllowed($table, $column)) {
                    return \App\Core\__('be.0031', ['p0'=>$field]);
                }
                $excludeId = $input['id'] ?? null;
                $sql = "SELECT COUNT(*) FROM {$table} WHERE {$column} = ?";
                $params = [$value];
                if ($excludeId) {
                    $sql .= " AND id <> ?";
                    $params[] = $excludeId;
                }
                if ((int)DB::scalar($sql, $params) > 0) return \App\Core\__('be.0028', ['p0'=>$field]);
                return true;
            case 'confirmed':
                $confirm = $input[$field . '_confirmation'] ?? null;
                if ($value !== $confirm) return \App\Core\__('be.0026', ['p0'=>$field]);
                return true;
            case 'url':
                if (!filter_var($value, FILTER_VALIDATE_URL)) return \App\Core\__('be.0030', ['p0'=>$field]);
                return true;
        }
        return true;
    }

    /**
     * unique 规则白名单：只允许预定义的 (表名,列名) 组合，
     * 避免将外部传入的表名/列名直接拼接到 SQL。
     * 新增 unique 校验时在此登记。
     */
    private static array $uniqueWhitelist = [
        'users,username' => true,
        'users,email' => true,
    ];

    private static function isUniqueAllowed(string $table, string $column): bool
    {
        $table = trim($table);
        $column = trim($column);
        // 仅允许合法标识符，再过白名单
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) return false;
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) return false;
        return isset(self::$uniqueWhitelist["{$table},{$column}"]);
    }
}
