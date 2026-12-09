

# Janji

Saya Muhammad Rian Anugrah dengan NIM 2507241 mengerjakan Tugas Praktikum 10 pada Mata Kuliah Desain dan Pemrograman Berorientasi Objek (DPBO) untuk keberkahan-Nya maka saya tidak melakukan kecurangan seperti yang telah dispesifikasikan. Aamiin

# BeanCraft Roastery — Sistem Manajemen Produksi dan Inventaris Sangrai Kopi

## Deskripsi Proyek

**BeanCraft Roastery** adalah aplikasi berbasis web yang dikembangkan untuk mengelola operasional produksi sangrai kopi (*coffee roastery*) secara digital. Aplikasi ini dibangun menggunakan bahasa pemrograman **PHP (Native)** dengan arsitektur perangkat lunak **MVVM (Model-View-ViewModel)** dan **Pure HTML View** untuk memisahkan secara tegas antara akses basis data, logika pemrosesan, dan antarmuka pengguna.

Proyek ini dibuat untuk memenuhi Tugas Praktikum 10 mata kuliah Desain dan Pemrograman Berorientasi Objek (DPBO). Aplikasi ini memungkinkan pengguna untuk mengelola data master (**Origins** dan **Roasters**), manajemen batch produksi sangrai (**Roast Batches**), serta pencatatan pesanan dari kafe mitra (**Cafe Orders**).

## Arsitektur Sistem

Aplikasi ini menerapkan pola arsitektur **MVVM (Model-View-ViewModel)** dengan rincian sebagai berikut:

* **Model (`project/Models/`):** Merepresentasikan akses langsung ke basis data MySQL/MariaDB melalui koneksi PDO dan *prepared statements*. Bertanggung jawab atas operasi CRUD serta kueri `INNER JOIN` antar tabel yang saling berelasi.
* **View (`project/Views/`):** Bertanggung jawab menampilkan antarmuka pengguna menggunakan template **HTML murni (`.html`)** tanpa kode PHP di dalamnya. Data dinamis disisipkan melalui *placeholder* (seperti `{{TABLE_ROWS}}`, `{{CONTENT}}`, dan `{{ALERT_MESSAGE}}`).
* **ViewModel (`project/ViewModels/`):** Bertindak sebagai perantara antara Model dan View. ViewModel mengambil data dari Model, melakukan validasi input pengguna, mengamankan output terhadap XSS (`htmlspecialchars`), dan melakukan *data binding* ke template HTML.
* **Entry Point / Router (`project/index.php`):** Mengatur navigasi berdasarkan parameter `entity` dan `action`, mengelola *session flash alert*, menangani *error* validasi maupun *constraint* PDO, serta mengoordinasikan ViewModel yang aktif.

## Diagram

<img src="dokumentasi/design.png" alt="Diagram Basis Data BeanCraft Roastery" style="width: 100%;">

## Desain Basis Data

Sistem ini menggunakan basis data relasional **`db_roastery_mvvm`** dengan 4 tabel utama dan 3 relasi *Foreign Key* (`ON DELETE RESTRICT`, `ON UPDATE CASCADE`):

1. **Tabel `origins`** (Master Asal Biji Kopi)
   * Menyimpan informasi asal daerah biji kopi, varietas, metode pascapanen, dan ketinggian tanam.
   * Atribut: `id` (PK), `region_name`, `variety`, `process_method` (`Washed` / `Natural` / `Honey` / `Anaerobic`), `altitude_masl`.
2. **Tabel `roasters`** (Master Staff Roaster)
   * Menyimpan data *staff roaster* yang bertanggung jawab pada proses penyangraian.
   * Atribut: `id` (PK), `full_name`, `certification_level`, `phone`.
3. **Tabel `roast_batches`** (Batch Produksi Sangrai)
   * Mencatat hasil produksi batch sangrai kopi yang memiliki relasi *Many-to-One* ke tabel `origins` dan tabel `roasters`.
   * Atribut: `id` (PK), `batch_code` (`UNIQUE`), `origin_id` (FK), `roaster_id` (FK), `roast_level` (`Light` / `Medium` / `Medium-Dark` / `Dark`), `stock_kg`, `roast_date`.
4. **Tabel `cafe_orders`** (Pesanan Kafe Mitra)
   * Mencatat transaksi pesanan dari kafe mitra yang memiliki relasi *Many-to-One* ke tabel `roast_batches`.
   * Atribut: `id` (PK), `cafe_name`, `batch_id` (FK), `quantity_kg`, `order_status` (`Pending` / `Shipped` / `Delivered`), `order_date`.

## Struktur Folder

Struktur direktori proyek disusun berdasarkan pola MVVM:

```text
TP10DPBO2526C2/
├── dokumentasi/
│   └── design.png
├── project/
│   ├── config/
│   │   └── Database.php
│   │
│   ├── database/
│   │   └── roastery.sql
│   │
│   ├── Models/
│   │   ├── CafeOrderModel.php
│   │   ├── OriginModel.php
│   │   ├── RoastBatchModel.php
│   │   └── RoasterModel.php
│   │
│   ├── ViewModels/
│   │   ├── CafeOrderViewModel.php
│   │   ├── OriginViewModel.php
│   │   ├── RoastBatchViewModel.php
│   │   └── RoasterViewModel.php
│   │
│   ├── Views/
│   │   ├── batch_form.html
│   │   ├── batch_list.html
│   │   ├── layout.html
│   │   ├── order_form.html
│   │   ├── order_list.html
│   │   ├── origin_form.html
│   │   ├── origin_list.html
│   │   ├── roaster_form.html
│   │   └── roaster_list.html
│   │
│   └── index.php
│
└── README.md
```

## Fitur Utama

* **CRUD Origins (Asal Biji Kopi):** Menambah, menampilkan, mengubah, dan menghapus data asal daerah biji kopi, varietas, metode proses, dan ketinggian (mdpl).
* **CRUD Roasters (Staff Roaster):** Mengelola data *staff roaster* beserta tingkat sertifikasi dan nomor telepon.
* **CRUD Roast Batches (Batch Produksi Sangrai):** Mencatat dan mengelola batch sangrai dengan relasi pilihan asal biji kopi (*Origin*) dan *Roaster*, kode batch unik, tingkat sangrai, stok hasil sangrai (kg), serta tanggal sangrai.
* **CRUD Cafe Orders (Pesanan Kafe Mitra):** Mencatat pesanan dari kafe mitra berdasarkan batch sangrai yang tersedia, mengelola jumlah pesanan (kg), tanggal pemesanan, dan pembaruan status pengiriman (`Pending`, `Shipped`, `Delivered`).
* **Validasi & Proteksi Integritas Data:** Dilengkapi validasi input di sisi ViewModel, *prepared statements* PDO, sanitasi output terhadap XSS, dialog konfirmasi penghapusan, serta penanganan *Foreign Key constraint* dengan pesan *flash alert* yang informatif.

## RECORD
https://github.com/user-attachments/assets/7e094a09-3094-49e4-9ba2-e1e86b9b71b9
