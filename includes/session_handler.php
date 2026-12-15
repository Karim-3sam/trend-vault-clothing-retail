<?php

require_once __DIR__ . '/connect.php';

/**
 * Serverless function instances don't share a filesystem, so file-based sessions
 * would randomly log users out. Sessions are stored in MySQL instead.
 */
class DatabaseSessionHandler implements SessionHandlerInterface
{
    private ?mysqli $db = null;

    public function open(string $path, string $name): bool
    {
        $this->db = db_connect();
        return (bool)$this->db->query(
            'CREATE TABLE IF NOT EXISTS php_sessions (
                id VARCHAR(128) NOT NULL PRIMARY KEY,
                data MEDIUMBLOB NOT NULL,
                updated_at INT UNSIGNED NOT NULL,
                INDEX (updated_at)
            ) ENGINE=InnoDB'
        );
    }

    public function close(): bool
    {
        if ($this->db) {
            $this->db->close();
            $this->db = null;
        }
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = $this->db->prepare('SELECT data FROM php_sessions WHERE id = ?');
        $stmt->bind_param('s', $id);
        $stmt->execute();
        $stmt->bind_result($data);
        $found = $stmt->fetch();
        $stmt->close();
        return $found ? (string)$data : '';
    }

    public function write(string $id, string $data): bool
    {
        $now = time();
        $stmt = $this->db->prepare(
            'INSERT INTO php_sessions (id, data, updated_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)'
        );
        $stmt->bind_param('ssi', $id, $data, $now);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM php_sessions WHERE id = ?');
        $stmt->bind_param('s', $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function gc(int $max_lifetime): int|false
    {
        $cutoff = time() - $max_lifetime;
        $stmt = $this->db->prepare('DELETE FROM php_sessions WHERE updated_at < ?');
        $stmt->bind_param('i', $cutoff);
        $stmt->execute();
        $deleted = $stmt->affected_rows;
        $stmt->close();
        return $deleted;
    }
}

$isHttps = ($_SERVER['HTTPS'] ?? '') === 'on'
    || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_set_save_handler(new DatabaseSessionHandler(), true);
