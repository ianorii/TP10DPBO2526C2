<?php

declare(strict_types=1);

/**
 * RoasterModel
 * Mengelola operasi CRUD pada tabel master staff roaster (roasters).
 */
class RoasterModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Mengambil seluruh data roaster diurutkan dari terbaru.
     */
    public function getAll(): array
    {
        $sql = 'SELECT id, full_name, certification_level, phone
                FROM roasters
                ORDER BY id DESC';
        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }

    /**
     * Mengambil satu data roaster berdasarkan ID.
     */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT id, full_name, certification_level, phone
                FROM roasters
                WHERE id = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * Menyimpan data roaster baru.
     */
    public function create(array $data): bool
    {
        $sql = 'INSERT INTO roasters (full_name, certification_level, phone)
                VALUES (:full_name, :certification_level, :phone)';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':full_name' => $data['full_name'],
            ':certification_level' => $data['certification_level'],
            ':phone' => $data['phone'],
        ]);
    }

    /**
     * Memperbarui data roaster berdasarkan ID.
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE roasters
                SET full_name = :full_name,
                    certification_level = :certification_level,
                    phone = :phone
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':full_name' => $data['full_name'],
            ':certification_level' => $data['certification_level'],
            ':phone' => $data['phone'],
            ':id' => $id,
        ]);
    }

    /**
     * Menghapus data roaster berdasarkan ID.
     */
    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM roasters WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }
}
