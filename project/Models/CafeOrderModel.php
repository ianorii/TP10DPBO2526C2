<?php

declare(strict_types=1);

/**
 * CafeOrderModel
 * Mengelola operasi CRUD pada tabel cafe_orders dengan relasi ke roast_batches dan origins.
 */
class CafeOrderModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Mengambil seluruh data pesanan kafe beserta detail batch sangrai dan asal kopi.
     */
    public function getAll(): array
    {
        $sql = 'SELECT
                    co.id,
                    co.cafe_name,
                    co.batch_id,
                    co.quantity_kg,
                    co.order_status,
                    co.order_date,
                    rb.batch_code,
                    rb.roast_level,
                    o.region_name,
                    o.variety
                FROM cafe_orders co
                INNER JOIN roast_batches rb ON co.batch_id = rb.id
                INNER JOIN origins o ON rb.origin_id = o.id
                ORDER BY co.order_date DESC, co.id DESC';
        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }

    /**
     * Mengambil satu data pesanan kafe berdasarkan ID.
     */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT
                    co.id,
                    co.cafe_name,
                    co.batch_id,
                    co.quantity_kg,
                    co.order_status,
                    co.order_date,
                    rb.batch_code,
                    rb.roast_level,
                    o.region_name
                FROM cafe_orders co
                INNER JOIN roast_batches rb ON co.batch_id = rb.id
                INNER JOIN origins o ON rb.origin_id = o.id
                WHERE co.id = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * Menyimpan pesanan kafe baru.
     */
    public function create(array $data): bool
    {
        $sql = 'INSERT INTO cafe_orders (cafe_name, batch_id, quantity_kg, order_status, order_date)
                VALUES (:cafe_name, :batch_id, :quantity_kg, :order_status, :order_date)';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':cafe_name' => $data['cafe_name'],
            ':batch_id' => (int)$data['batch_id'],
            ':quantity_kg' => (float)$data['quantity_kg'],
            ':order_status' => $data['order_status'],
            ':order_date' => $data['order_date'],
        ]);
    }

    /**
     * Memperbarui pesanan kafe berdasarkan ID.
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE cafe_orders
                SET cafe_name = :cafe_name,
                    batch_id = :batch_id,
                    quantity_kg = :quantity_kg,
                    order_status = :order_status,
                    order_date = :order_date
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':cafe_name' => $data['cafe_name'],
            ':batch_id' => (int)$data['batch_id'],
            ':quantity_kg' => (float)$data['quantity_kg'],
            ':order_status' => $data['order_status'],
            ':order_date' => $data['order_date'],
            ':id' => $id,
        ]);
    }

    /**
     * Menghapus pesanan kafe berdasarkan ID.
     */
    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM cafe_orders WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }
}
