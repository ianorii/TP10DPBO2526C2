<?php

declare(strict_types=1);

/**
 * Class Database
 * Mengelola koneksi PDO ke database MySQL/MariaDB db_roastery_mvvm.
 */
class Database
{
    private string $host = '127.0.0.1';
    private string $dbName = 'db_roastery_mvvm';
    private string $username = 'root';
    private string $password = '';
    private string $charset = 'utf8mb4';
    private ?PDO $connection = null;

    /**
     * Mengembalikan instance PDO tunggal dengan konfigurasi error exception dan associative fetch.
     */
    public function getConnection(): PDO
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $this->host,
            $this->dbName,
            $this->charset
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $this->connection = new PDO($dsn, $this->username, $this->password, $options);

        return $this->connection;
    }
}
