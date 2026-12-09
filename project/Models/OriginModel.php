<?php

declare(strict_types=1);

/**
 * OriginModel
 * Mengelola operasi CRUD pada tabel master asal biji kopi (origins).
 */
class OriginModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Mengambil seluruh data asal biji kopi diurutkan dari terbaru.
     */
    public function getAll(): array
    {
        $sql = 'SELECT id, region_name, variety, process_method, altitude_masl
                FROM origins
                ORDER BY id DESC';
        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }

    /**
     * Mengambil satu data asal biji kopi berdasarkan ID.
     */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT id, region_name, variety, process_method, altitude_masl
                FROM origins
                WHERE id = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * Menyimpan data asal biji kopi baru.
     */
    public function create(array $data): bool
    {
        $sql = 'INSERT INTO origins (region_name, variety, process_method, altitude_masl)
                VALUES (:region_name, :variety, :process_method, :altitude_masl)';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':region_name' => $data['region_name'],
            ':variety' => $data['variety'],
            ':process_method' => $data['process_method'],
            ':altitude_masl' => (int)$data['altitude_masl'],
        ]);
    }

    /**
     * Memperbarui data asal biji kopi berdasarkan ID.
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE origins
                SET region_name = :region_name,
                    variety = :variety,
                    process_method = :process_method,
                    altitude_masl = :altitude_masl
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':region_name' => $data['region_name'],
            ':variety' => $data['variety'],
            ':process_method' => $data['process_method'],
            ':altitude_masl' => (int)$data['altitude_masl'],
            ':id' => $id,
        ]);
    }

    /**
     * Menghapus data asal biji kopi berdasarkan ID.
     */
    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM origins WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }
}
