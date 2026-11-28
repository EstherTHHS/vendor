<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;
use Throwable;

/**
 * PDO connection wrapper. Lazily connects, always uses prepared statements,
 * throws exceptions on errors and offers a transaction helper.
 */
class Database implements TransactionManagerInterface
{
    private ?PDO $pdo = null;

    /** @param array{host:string,port:int,name:string,user:string,pass:string,ssl?:bool} $config */
    public function __construct(private readonly array $config)
    {
    }

    public static function fromPdo(PDO $pdo): self
    {
        $db = new self(['host' => '', 'port' => 0, 'name' => '', 'user' => '', 'pass' => '']);
        $db->pdo = $pdo;
        return $db;
    }

    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $this->config['host'],
                $this->config['port'],
                $this->config['name']
            );
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ] + $this->sslOptions();
            $this->pdo = new PDO($dsn, $this->config['user'], $this->config['pass'], $options);
        }
        return $this->pdo;
    }

    /**
     * TLS options for managed MySQL (e.g. Wasmer Edge), which requires TLS but signs with a private CA.
     * mysqlnd only negotiates TLS when an SSL option such as a CA path is set, so we pass one
     * and skip peer verification. Set DB_SSL_CA to a real CA bundle to enable verification.
     * @return array<int, mixed>
     */
    private function sslOptions(): array
    {
        if (empty($this->config['ssl'])) {
            return [];
        }
        $ca = getenv('DB_SSL_CA') ?: (openssl_get_cert_locations()['default_cert_file'] ?? '');
        return [
            PDO::MYSQL_ATTR_SSL_CA                 => $ca,
            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => getenv('DB_SSL_CA') !== false,
        ];
    }

    /** @param array<string|int, mixed> $params */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo()->prepare($sql);
        foreach ($params as $key => $value) {
            $name = is_int($key) ? $key + 1 : (str_starts_with($key, ':') ? $key : ':' . $key);
            $type = match (true) {
                is_int($value)  => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default         => PDO::PARAM_STR,
            };
            $stmt->bindValue($name, $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    /** @return array<string, mixed>|null */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** @return list<array<string, mixed>> */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    public function lastInsertId(): int
    {
        return (int) $this->pdo()->lastInsertId();
    }

    /**
     * Runs $callback inside a DB transaction; rolls back on any exception.
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $result = $callback();
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
