<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;

/**
 * PDO sarmalayıcı. Üretimde MySQL/MariaDB, yerel geliştirmede isteğe bağlı SQLite.
 * Tüm sorgular hazırlanmış ifadelerle (prepared statements) çalışır.
 */
final class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;
    private string $driver;
    private int $savepointNo = 0;

    private function __construct()
    {
        $cfg = (array) Config::get('db', []);
        $this->driver = (string) ($cfg['driver'] ?? 'mysql');
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        if ($this->driver === 'sqlite') {
            $path = ROOT_PATH . '/' . ltrim((string) ($cfg['sqlite_path'] ?? 'storage/database.sqlite'), '/');
            $this->pdo = new PDO('sqlite:' . $path, null, null, $options);
            $this->pdo->exec('PRAGMA foreign_keys = ON');
            $this->pdo->exec('PRAGMA journal_mode = WAL');
        } else {
            $charset = (string) ($cfg['charset'] ?? 'utf8mb4');
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $cfg['host'] ?? 'localhost',
                (int) ($cfg['port'] ?? 3306),
                $cfg['name'] ?? '',
                $charset
            );
            $this->pdo = new PDO($dsn, (string) ($cfg['user'] ?? ''), (string) ($cfg['pass'] ?? ''), $options);
            $this->pdo->exec("SET NAMES {$charset} COLLATE {$charset}_turkish_ci, time_zone = '+03:00'");
        }
    }

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetch(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function value(string $sql, array $params = []): mixed
    {
        $v = $this->query($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Tablo/sütun adları yalnızca kod içinden gelir; yine de doğrulanır. */
    public function insert(string $table, array $data): int
    {
        $this->assertIdent($table);
        $cols = array_keys($data);
        array_walk($cols, fn ($c) => $this->assertIdent($c));
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $cols),
            implode(', ', array_map(fn ($c) => ':' . $c, $cols))
        );
        $this->query($sql, $data);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $this->assertIdent($table);
        $sets = [];
        $params = [];
        foreach ($data as $col => $val) {
            $this->assertIdent($col);
            $sets[] = "{$col} = :set_{$col}";
            $params['set_' . $col] = $val;
        }
        $sql = sprintf('UPDATE %s SET %s WHERE %s', $table, implode(', ', $sets), $where);
        return $this->query($sql, array_merge($params, $whereParams))->rowCount();
    }

    public function delete(string $table, string $where, array $params = []): int
    {
        $this->assertIdent($table);
        return $this->query("DELETE FROM {$table} WHERE {$where}", $params)->rowCount();
    }

    /**
     * İşlem içinde çalıştırır. İÇ İÇE çağrı (dışarıda açık işlem varken: ör. otomatik güncellemenin gölge denetimi Uygulayici'yi kendi
     * BEGIN … ROLLBACK işlemi içinde çağırır) SAVEPOINT kullanır: iç hata yalnız kendi noktasına döner, dış işlem sürer; iç başarı
     * RELEASE ile dış işleme katılır (asıl COMMIT/ROLLBACK dışarıdakinindir). Örtük commit (DDL) işlemi kapattıysa nokta komutu atlanır.
     */
    public function transaction(callable $fn): mixed
    {
        if ($this->pdo->inTransaction()) {
            $ad = 'sp_' . (++$this->savepointNo);
            $this->pdo->exec('SAVEPOINT ' . $ad);
            try {
                $result = $fn($this);
                if ($this->pdo->inTransaction()) {
                    $this->pdo->exec('RELEASE SAVEPOINT ' . $ad);
                }
                return $result;
            } catch (\Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->exec('ROLLBACK TO SAVEPOINT ' . $ad);
                }
                throw $e;
            }
        }
        $this->pdo->beginTransaction();
        try {
            $result = $fn($this);
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Açık işlem var mı (gölge denetiminin örtük commit nöbetçisi). */
    public function inTransaction(): bool
    {
        return $this->pdo->inTransaction();
    }

    /** Dış işlem başlatır (yalnız gölge denetimi gibi kendisi ROLLBACK edecek çağıranlar; olağan yazımlar transaction() kullanır). */
    public function begin(): void
    {
        if ($this->pdo->inTransaction()) {
            throw new \LogicException('Açık bir veritabanı işlemi varken yeni dış işlem başlatılamaz.');
        }
        $this->pdo->beginTransaction();
    }

    /** Açık dış işlemi geri alır; işlem yoksa (örtük commit) false döner. */
    public function rollBack(): bool
    {
        if (!$this->pdo->inTransaction()) {
            return false;
        }
        $this->pdo->rollBack();
        return true;
    }

    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    private function assertIdent(string $name): void
    {
        if (!preg_match('/^[a-z_][a-z0-9_]*$/i', $name)) {
            throw new \InvalidArgumentException('Geçersiz tanımlayıcı: ' . $name);
        }
    }
}
