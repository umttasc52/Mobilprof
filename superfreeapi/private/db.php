<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

final class SfStatement
{
    private ?mysqli_result $result = null;

    public function __construct(private mysqli_stmt $stmt) {}

    public function execute(array $params = []): SfStatement
    {
        if ($this->result !== null) {
            $this->result->free();
            $this->result = null;
        }
        if ($params !== []) {
            $types = '';
            $values = [];
            foreach ($params as $value) {
                if (is_int($value)) {
                    $types .= 'i';
                } elseif (is_float($value)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
                $values[] = $value;
            }
            $this->stmt->bind_param($types, ...$values);
        }
        $this->stmt->execute();
        if ($this->stmt->field_count > 0) {
            $this->result = $this->stmt->get_result();
        }
        return $this;
    }

    public function fetch(): ?array
    {
        $row = $this->result?->fetch_assoc();
        return is_array($row) ? $row : null;
    }

    public function fetchAll(): array
    {
        return $this->result?->fetch_all(MYSQLI_ASSOC) ?? [];
    }

    public function fetchColumn(): mixed
    {
        $row = $this->fetch();
        return $row === null ? false : reset($row);
    }

    public function rowCount(): int
    {
        $affected = $this->stmt->affected_rows;
        return $affected > 0 ? $affected : ($this->result?->num_rows ?? 0);
    }
}

final class SfDb
{
    private ?mysqli $mysqli = null;

    public function __construct(private array $config) {}

    private function connection(): mysqli
    {
        if ($this->mysqli === null) {
            $this->mysqli = new mysqli(
                (string)($this->config['db_host'] ?? 'localhost'),
                (string)($this->config['db_user'] ?? ''),
                (string)($this->config['db_password'] ?? ''),
                (string)($this->config['db_name'] ?? '')
            );
            $this->mysqli->set_charset('utf8mb4');
        }
        return $this->mysqli;
    }

    public function prepare(string $sql): SfStatement
    {
        return new SfStatement($this->connection()->prepare($sql));
    }

    public function query(string $sql): SfStatement
    {
        $stmt = $this->prepare($sql);
        $stmt->execute();
        return $stmt;
    }

    public function exec(string $sql): bool
    {
        $this->connection()->query($sql);
        return true;
    }

    public function lastInsertId(): int
    {
        return (int)$this->connection()->insert_id;
    }
}

function db(): SfDb
{
    global $config;
    static $sfDb = null;
    if (!$sfDb instanceof SfDb) {
        $sfDb = new SfDb(is_array($config) ? $config : []);
    }
    return $sfDb;
}
