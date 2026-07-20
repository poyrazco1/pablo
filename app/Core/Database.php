<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;

/**
 * Database — PDO tabanlı ince veritabanı katmanı.
 * - Prepared statements ile SQL injection koruması.
 * - mysql (üretim) ve sqlite (test) sürücülerini destekler.
 * - Basit yardımcı metotlar: fetch, fetchAll, insert, update, delete, count.
 */
final class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;
    private string $driver;

    private function __construct()
    {
        $cfg = Config::get('db');
        $this->driver = $cfg['driver'] ?? 'mysql';

        try {
            if ($this->driver === 'sqlite') {
                $this->pdo = new PDO('sqlite:' . $cfg['sqlite_path']);
                $this->pdo->exec('PRAGMA foreign_keys = ON');
            } else {
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                    $cfg['host'], (int)($cfg['port'] ?? 3306), $cfg['database'], $cfg['charset'] ?? 'utf8mb4'
                );
                $this->pdo = new PDO($dsn, $cfg['username'], $cfg['password']);
                $this->pdo->exec("SET NAMES " . ($cfg['charset'] ?? 'utf8mb4'));
            }
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            // Emülasyon açık: aynı adlandırılmış yer tutucunun (ör. :today) bir
            // sorguda birden çok kez kullanılmasına izin verir. DSN'de charset
            // belirtildiği için SQL injection açısından güvenlidir.
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
            $this->pdo->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, false);
        } catch (PDOException $e) {
            // Hassas bilgileri kullanıcıya gösterme; logla.
            error_log('[DB] Bağlantı hatası: ' . $e->getMessage());
            if (Config::get('app.debug')) {
                throw $e;
            }
            http_response_code(500);
            exit('Veritabanına bağlanılamadı. Lütfen daha sonra tekrar deneyin.');
        }
    }

    public static function instance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    /** Test amaçlı sıfırlama (yeni bağlantı için). */
    public static function reset(): void
    {
        self::$instance = null;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetch(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    public function fetchColumn(string $sql, array $params = []): mixed
    {
        return $this->run($sql, $params)->fetchColumn();
    }

    /** INSERT — son eklenen ID'yi döndürür. */
    public function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $placeholders = array_map(fn($c) => ':' . $c, $cols);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->quoteIdent($table),
            implode(', ', array_map([$this, 'quoteIdent'], $cols)),
            implode(', ', $placeholders)
        );
        $this->run($sql, $this->bindKeys($data));
        return (int)$this->pdo->lastInsertId();
    }

    /** UPDATE — etkilenen satır sayısını döndürür. */
    public function update(string $table, array $data, array $where): int
    {
        $set = implode(', ', array_map(fn($c) => $this->quoteIdent($c) . ' = :set_' . $c, array_keys($data)));
        $cond = implode(' AND ', array_map(fn($c) => $this->quoteIdent($c) . ' = :where_' . $c, array_keys($where)));
        $params = [];
        foreach ($data as $k => $v) { $params['set_' . $k] = $v; }
        foreach ($where as $k => $v) { $params['where_' . $k] = $v; }
        $sql = sprintf('UPDATE %s SET %s WHERE %s', $this->quoteIdent($table), $set, $cond);
        return $this->run($sql, $params)->rowCount();
    }

    public function delete(string $table, array $where): int
    {
        $cond = implode(' AND ', array_map(fn($c) => $this->quoteIdent($c) . ' = :' . $c, array_keys($where)));
        $sql = sprintf('DELETE FROM %s WHERE %s', $this->quoteIdent($table), $cond);
        return $this->run($sql, $this->bindKeys($where))->rowCount();
    }

    public function beginTransaction(): void { $this->pdo->beginTransaction(); }
    public function commit(): void { $this->pdo->commit(); }
    public function rollBack(): void { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); }

    private function bindKeys(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            $out[$k] = $v;
        }
        return $out;
    }

    private function quoteIdent(string $ident): string
    {
        // Basit güvenli tanımlayıcı; yalnızca harf/rakam/altçizgi kabul.
        $ident = preg_replace('/[^A-Za-z0-9_]/', '', $ident);
        return '`' . $ident . '`';
    }
}
