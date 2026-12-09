-- BeanCraft Roastery Database Schema & Seed Data
-- Database: db_roastery_mvvm (4 Tables, 3 Foreign Key Relations)

CREATE DATABASE IF NOT EXISTS db_roastery_mvvm
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE db_roastery_mvvm;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS cafe_orders;
DROP TABLE IF EXISTS roast_batches;
DROP TABLE IF EXISTS roasters;
DROP TABLE IF EXISTS origins;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel Master Asal Biji Kopi (origins)
CREATE TABLE origins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    region_name VARCHAR(100) NOT NULL,
    variety VARCHAR(80) NOT NULL,
    process_method ENUM('Washed', 'Natural', 'Honey', 'Anaerobic') NOT NULL,
    altitude_masl INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Master Staff Roaster (roasters)
CREATE TABLE roasters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    certification_level VARCHAR(50) NOT NULL,
    phone VARCHAR(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Batch Produksi Sangrai (roast_batches) - 2 Relasi FK
CREATE TABLE roast_batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_code VARCHAR(30) NOT NULL UNIQUE,
    origin_id INT NOT NULL,
    roaster_id INT NOT NULL,
    roast_level ENUM('Light', 'Medium', 'Medium-Dark', 'Dark') NOT NULL,
    stock_kg DECIMAL(6,2) NOT NULL,
    roast_date DATE NOT NULL,
    CONSTRAINT fk_batch_origin FOREIGN KEY (origin_id)
        REFERENCES origins(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_batch_roaster FOREIGN KEY (roaster_id)
        REFERENCES roasters(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Pesanan Kafe Mitra (cafe_orders) - 1 Relasi FK
CREATE TABLE cafe_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cafe_name VARCHAR(100) NOT NULL,
    batch_id INT NOT NULL,
    quantity_kg DECIMAL(6,2) NOT NULL,
    order_status ENUM('Pending', 'Shipped', 'Delivered') NOT NULL DEFAULT 'Pending',
    order_date DATE NOT NULL,
    CONSTRAINT fk_order_batch FOREIGN KEY (batch_id)
        REFERENCES roast_batches(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Data: origins (5 baris)
INSERT INTO origins (region_name, variety, process_method, altitude_masl) VALUES
('Ciwidey, Jawa Barat', 'Arabika Typica', 'Washed', 1550),
('Gayo, Aceh Tengah', 'Abyssinia & Timtim', 'Natural', 1600),
('Kintamani, Bali', 'Kopyol & Kartika', 'Honey', 1400),
('Toraja, Sulawesi Selatan', 'S795 Lini S', 'Washed', 1650),
('Ijen Raung, Jawa Timur', 'Caturra Merah', 'Anaerobic', 1500);

-- Seed Data: roasters (5 baris)
INSERT INTO roasters (full_name, certification_level, phone) VALUES
('Raka Pratama', 'Q-Grader Arabica', '081234567801'),
('Nadia Kusuma', 'SCA Roasting Professional', '081398765402'),
('Bagas Setiawan', 'SCA Roasting Intermediate', '082145678903'),
('Sinta Maharani', 'Q-Grader & Sensory', '085611223304'),
('Dimas Nugroho', 'SCA Green & Roast', '087822334405');

-- Seed Data: roast_batches (5 baris)
INSERT INTO roast_batches (batch_code, origin_id, roaster_id, roast_level, stock_kg, roast_date) VALUES
('BCH-2026-001', 1, 1, 'Medium', 24.50, '2026-11-24'),
('BCH-2026-002', 2, 2, 'Medium-Dark', 18.00, '2026-11-25'),
('BCH-2026-003', 3, 3, 'Light', 12.75, '2026-11-27'),
('BCH-2026-004', 4, 4, 'Dark', 30.00, '2026-11-29'),
('BCH-2026-005', 5, 1, 'Light', 9.50, '2026-12-01');

-- Seed Data: cafe_orders (5 baris)
INSERT INTO cafe_orders (cafe_name, batch_id, quantity_kg, order_status, order_date) VALUES
('Kopi Senja Dago', 1, 8.00, 'Delivered', '2026-11-26'),
('Seduh Pagi Bandung', 2, 5.50, 'Shipped', '2026-11-28'),
('Ruang Seduh Jakarta', 3, 4.25, 'Pending', '2026-11-30'),
('Kedai Aksara Yogyakarta', 4, 10.00, 'Delivered', '2026-12-01'),
('Loka Roasteria Surabaya', 5, 3.00, 'Pending', '2026-12-02');
