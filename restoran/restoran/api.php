<?php
// api.php - Menyediakan Data Real-time format JSON untuk Aplikasi
header('Content-Type: application/json');
require_once 'config.php';

$action = $_GET['action'] ?? '';

// Ambil User Sesi saat ini
$userId = $_SESSION['user_id'] ?? null;
$userRole = $_SESSION['role'] ?? null;
$username = $_SESSION['username'] ?? null;

$response = ['status' => 'error', 'message' => 'Aksi tidak valid atau tidak dikenali.'];

try {
    switch ($action) {
        // 1. Ambil Menu Real-Time (Untuk Pelanggan & Admin)
        case 'get_menus':
            $stmt = $pdo->query("SELECT * FROM menus ORDER BY kategori, nama");
            $menus = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response = ['status' => 'success', 'data' => $menus];
            break;

        // 2. Ambil User Real-Time (Khusus Admin)
        case 'get_users':
            if ($userRole !== 'admin') {
                $response = ['status' => 'error', 'message' => 'Akses ditolak.'];
                break;
            }
            $stmt = $pdo->query("SELECT id, username, role, created_at FROM users ORDER BY created_at DESC");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response = ['status' => 'success', 'data' => $users];
            break;

        // 3. Ambil Pesanan Masuk Real-Time (Khusus Admin)
        case 'get_orders':
            if ($userRole !== 'admin') {
                $response = ['status' => 'error', 'message' => 'Akses ditolak.'];
                break;
            }
            $stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response = ['status' => 'success', 'data' => $orders];
            break;

        // 4. Kirim/Simpan Pesanan Pelanggan (AJAX Checkout)
        case 'place_order':
            if (!$userId) {
                $response = ['status' => 'error', 'message' => 'Silakan masuk terlebih dahulu untuk memesan.'];
                break;
            }
            
            // Baca input JSON dari POST
            $inputData = json_decode(file_get_contents('php://input'), true);
            $items = $inputData['items'] ?? [];
            $totalPrice = $inputData['total_price'] ?? 0;

            if (empty($items)) {
                $response = ['status' => 'error', 'message' => 'Keranjang pesanan kosong.'];
                break;
            }

            // Simpan ke database
            $itemsJson = json_encode($items);
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, customer_name, items, total_price, status) VALUES (?, ?, ?, ?, 'pending')");
            if ($stmt->execute([$userId, $username, $itemsJson, $totalPrice])) {
                $response = [
                    'status' => 'success', 
                    'message' => 'Pesanan berhasil dikirim ke dapur!',
                    'order_id' => $pdo->lastInsertId()
                ];
            } else {
                $response = ['status' => 'error', 'message' => 'Gagal menyimpan data pesanan Anda.'];
            }
            break;

        // 5. Update Status Pesanan (Khusus Admin)
        case 'update_order_status':
            if ($userRole !== 'admin') {
                $response = ['status' => 'error', 'message' => 'Akses ditolak.'];
                break;
            }

            $orderId = $_POST['order_id'] ?? '';
            $statusNew = $_POST['status'] ?? '';

            if (empty($orderId) || empty($statusNew)) {
                $response = ['status' => 'error', 'message' => 'Parameter tidak lengkap.'];
                break;
            }

            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            if ($stmt->execute([$statusNew, $orderId])) {
                $response = ['status' => 'success', 'message' => 'Status pesanan berhasil diperbarui menjadi: ' . $statusNew];
            } else {
                $response = ['status' => 'error', 'message' => 'Gagal memperbarui status pesanan.'];
            }
            break;
    }
} catch (Exception $e) {
    $response = ['status' => 'error', 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()];
}

echo json_encode($response);
exit;
?>