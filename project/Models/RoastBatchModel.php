<?php

declare(strict_types=1);

/**
 * RoastBatchModel
 * Mengelola operasi CRUD pada tabel roast_batches dengan relasi ke origins dan roasters.
 */
class RoastBatchModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Mengambil seluruh data batch sangrai beserta detail asal biji kopi dan roaster.
     */
    public function getAll(): array
    {
        $sql = 'SELECT
                    rb.id,
                    rb.batch_code,
                    rb.origin_id,
                    rb.roaster_id,
                    rb.roast_level,
                    rb.stock_kg,
                    rb.roast_date,
                    o.region_name,
                    o.variety,
                    o.process_method,
                    r.full_name
                FROM roast_batches rb
                INNER JOIN origins o ON rb.origin_id = o.id
                INNER JOIN roasters r ON rb.roaster_id = r.id
                ORDER BY rb.roast_date DESC, rb.id DESC';
        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }

    /**
     * Mengambil satu data batch sangrai berdasarkan ID.
     */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT
                    rb.id,
                    rb.batch_code,
                    rb.origin_id,
                    rb.roaster_id,
                    rb.roast_level,
                    rb.stock_kg,
                    rb.roast_date,
                    o.region_name,
                    o.variety,
                    r.full_name
                FROM roast_batches rb
                INNER JOIN origins o ON rb.origin_id = o.id
                INNER JOIN roasters r ON rb.roaster_id = r.id
                WHERE rb.id = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * Menyimpan batch sangrai baru.
     */
    public function create(array $data): bool
    {
        $sql = 'INSERT INTO roast_batches (batch_code, origin_id, roaster_id, roast_level, stock_kg, roast_date)
                VALUES (:batch_code, :origin_id, :roaster_id, :roast_level, :stock_kg, :roast_date)';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':batch_code' => $data['batch_code'],
            ':origin_id' => (int)$data['origin_id'],
            ':roaster_id' => (int)$data['roaster_id'],
            ':roast_level' => $data['roast_level'],
            ':stock_kg' => (float)$data['stock_kg'],
            ':roast_date' => $data['roast_date'],
        ]);
    }

    /**
     * Memperbarui batch sangrai berdasarkan ID.
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE roast_batches
                SET batch_code = :batch_code,
                    origin_id = :origin_id,
                    roaster_id = :roaster_id,
                    roast_level = :roast_level,
                    stock_kg = :stock_kg,
                    roast_date = :roast_date
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':batch_code' => $data['batch_code'],
            ':origin_id' => (int)$data['origin_id'],
            ':roaster_id' => (int)$data['roaster_id'],
            ':roast_level' => $data['roast_level'],
            ':stock_kg' => (float)$data['stock_kg'],
            ':roast_date' => $data['roast_date'],
            ':id' => $id,
        ]);
    }

    /**
     * Menghapus batch sangrai berdasarkan ID.
     */
    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM roast_batches WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }
}
