<?php
// config.php - Konfigurasi Koneksi Database dan Inisialisasi Otomatis

// Pastikan session aktif di setiap file yang memanggil config.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$username = "root";
$password = "";
$dbname = "restoran_db";

try {
    // 1. Hubungkan ke server MySQL
    $pdo_init = new PDO("mysql:host=$host", $username, $password);
    $pdo_init->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Buat database jika belum ada
    $pdo_init->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // 2. Hubungkan ke database restoran_db
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Buat Tabel Users (Pengguna)
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");

    // Buat Tabel Menus (Daftar Masakan)
    $pdo->exec("CREATE TABLE IF NOT EXISTS `menus` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nama` VARCHAR(100) NOT NULL,
        `harga` DECIMAL(10,2) NOT NULL,
        `deskripsi` TEXT,
        `kategori` VARCHAR(50) NOT NULL,
        `gambar` VARCHAR(555),
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");

    // Buat Tabel Orders (Pesanan Real-Time)
    $pdo->exec("CREATE TABLE IF NOT EXISTS `orders` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `customer_name` VARCHAR(50) NOT NULL,
        `items` TEXT NOT NULL, -- Format JSON untuk daftar item belanjaan
        `total_price` DECIMAL(10,2) NOT NULL,
        `status` ENUM('pending', 'diproses', 'selesai') NOT NULL DEFAULT 'pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB;");

    // Buat akun admin default jika belum ada (admin / admin123)
    $check_admin = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($check_admin == 0) {
        $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO users (username, password, role) VALUES ('admin', '$admin_pass', 'admin')");
    }

    // Isi data menu default jika tabel menu masih kosong
    $check_menu = $pdo->query("SELECT COUNT(*) FROM menus")->fetchColumn();
    if ($check_menu == 0) {
        $pdo->exec("INSERT INTO menus (nama, harga, deskripsi, kategori, gambar) VALUES
            ('Nasi Goreng Spesial', 25000, 'Nasi goreng dengan telur mata sapi, sosis, bakso, kerupuk, dan bumbu rempah nusantara.', 'Makanan', 'https://images.unsplash.com/photo-1512058564366-18510be2db19?w=500&auto=format&fit=crop&q=60'),
            ('Sate Ayam Madura', 30000, '10 tusuk sate sate ayam empuk legendaris bertabur bumbu kacang gurih manis.', 'Makanan', 'https://images.unsplash.com/photo-1529042410759-befb1204b468?w=500&auto=format&fit=crop&q=60'),
            ('Es Teh Tarik Madu', 12000, 'Teh tarik segar racikan barista kami ditambah rasa manis madu hutan alami.', 'Minuman', 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=500&auto=format&fit=crop&q=60'),
            ('Pisang Bakar Coklat Keju', 15000, 'Pisang bakar manis bertabur cokelat meses melimpah dan keju parut gurih.', 'Dessert', 'https://images.unsplash.com/photo-1563729784474-d77dbb933a9e?w=500&auto=format&fit=crop&q=60'),
            ('Jus Alpukat Kocok', 18000, 'Jus alpukat mentega segar kental dengan limpahan susu kental manis cokelat.', 'Minuman', 'https://images.unsplash.com/photo-1540420773420-3366772f4999?w=500&auto=format&fit=crop&q=60'),
            ('Waffle Ice Cream', 20000, 'Waffle renyah hangat disajikan dengan dua scoop es krim vanilla premium.', 'Dessert', 'https://images.unsplash.com/photo-1504754524776-8f4f37790ca0?w=500&auto=format&fit=crop&q=60')
        ");
    }

} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage() . ". Silakan pastikan XAMPP/MySQL Anda telah aktif.");
}
?>