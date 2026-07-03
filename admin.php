<?php
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error_admin = "";
$success_admin = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'admin_login') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error_admin = "Username dan password wajib diisi.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['role'] === 'admin') {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $success_admin = "Login berhasil! Selamat datang di Panel Kontrol.";
                header("Refresh: 1; url=admin.php");
            } else {
                $error_admin = "Akses ditolak. Akun Anda bukan merupakan Administrator.";
            }
        } else {
            $error_admin = "Username atau password salah.";
        }
    }
}

// LOGOUT ACTION
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

// Cek apakah user yang aktif saat ini adalah admin
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// PROSES POST CRUD MENU (Hanya diproses jika sudah terverifikasi sebagai Admin)
if ($is_admin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_menu') {
        $nama = trim($_POST['nama'] ?? '');
        $harga = trim($_POST['harga'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $kategori = trim($_POST['kategori'] ?? '');
        $gambar = trim($_POST['gambar'] ?? '');

        if (empty($gambar)) {
            $gambar = 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=500&auto=format&fit=crop&q=60';
        }

        if (empty($nama) || empty($harga)) {
            $error_admin = "Silakan isi nama dan harga menu dengan benar.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO menus (nama, harga, deskripsi, kategori, gambar) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$nama, $harga, $deskripsi, $kategori, $gambar])) {
                $success_admin = "Berhasil menambahkan menu: " . htmlspecialchars($nama);
            } else {
                $error_admin = "Gagal memasukkan menu ke database.";
            }
        }
    }

    elseif ($action === 'edit_menu') {
        $id = $_POST['menu_id'] ?? '';
        $nama = trim($_POST['nama'] ?? '');
        $harga = trim($_POST['harga'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $kategori = trim($_POST['kategori'] ?? '');
        $gambar = trim($_POST['gambar'] ?? '');

        if (empty($gambar)) {
            $gambar = 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=500&auto=format&fit=crop&q=60';
        }

        $stmt = $pdo->prepare("UPDATE menus SET nama = ?, harga = ?, deskripsi = ?, kategori = ?, gambar = ? WHERE id = ?");
        if ($stmt->execute([$nama, $harga, $deskripsi, $kategori, $gambar, $id])) {
            $success_admin = "Informasi menu berhasil diubah!";
        } else {
            $error_admin = "Gagal memperbarui data menu.";
        }
    }

    elseif ($action === 'delete_menu') {
        $id = $_POST['menu_id'] ?? '';
        $stmt = $pdo->prepare("DELETE FROM menus WHERE id = ?");
        if ($stmt->execute([$id])) {
            $success_admin = "Menu berhasil dihapus dari server.";
        } else {
            $error_admin = "Gagal menghapus data menu.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - Sajian Nusantara</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'] }
                }
            }
        }
    </script>
</head>
<body class="font-sans flex flex-col min-h-screen text-slate-100 bg-slate-950">

    <?php if (!$is_admin): ?>
        <!-- ================= Halaman Login Gatekeeper Admin ================= -->
        <div class="flex-grow flex items-center justify-center p-4 relative overflow-hidden">
            <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-amber-500/10 rounded-full filter blur-3xl"></div>
            <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-rose-500/10 rounded-full filter blur-3xl"></div>
            
            <div class="w-full max-w-md bg-slate-900/80 border border-slate-800 rounded-3xl p-8 backdrop-blur-xl relative z-10 shadow-2xl">
                <div class="text-center mb-8">
                    <span class="inline-flex p-4 bg-amber-500 rounded-2xl text-slate-950 font-bold mb-4 shadow-lg shadow-amber-500/25">
                        <i class="fa-solid fa-shield-halved text-2xl"></i>
                    </span>
                    <h2 class="text-2xl font-black tracking-tight text-white">ADMINISTRATOR</h2>
                    <p class="text-xs text-slate-400 mt-1">Gunakan akun admin untuk masuk ke dalam panel kontrol</p>
                </div>

                <!-- Notifikasi Error Login -->
                <?php if (!empty($error_admin)): ?>
                    <div class="bg-rose-500/10 border border-rose-500/30 p-4 rounded-xl text-rose-400 text-xs mb-6 flex items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span><?= htmlspecialchars($error_admin) ?></span>
                    </div>
                <?php endif; ?>
                <?php if (!empty($success_admin)): ?>
                    <div class="bg-emerald-500/10 border border-emerald-500/30 p-4 rounded-xl text-emerald-400 text-xs mb-6 flex items-center gap-2">
                        <i class="fa-solid fa-circle-check animate-pulse"></i>
                        <span><?= htmlspecialchars($success_admin) ?></span>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" class="space-y-5">
                    <input type="hidden" name="action" value="admin_login">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Username Admin</label>
                        <div class="relative">
                            <span class="absolute left-4 top-3 text-slate-500"><i class="fa-solid fa-user"></i></span>
                            <input type="text" name="username" required placeholder="Masukkan username admin" class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-11 pr-4 py-3 text-sm focus:outline-none focus:border-amber-500 text-slate-100 placeholder-slate-600 transition-colors">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Password</label>
                        <div class="relative">
                            <span class="absolute left-4 top-3 text-slate-500"><i class="fa-solid fa-key"></i></span>
                            <input type="password" name="password" required placeholder="••••••••" class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-11 pr-4 py-3 text-sm focus:outline-none focus:border-amber-500 text-slate-100 placeholder-slate-600 transition-colors">
                        </div>
                    </div>
                    <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold py-3.5 rounded-xl transition-all shadow-lg shadow-amber-500/10 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-right-to-bracket"></i> Masuk Ke Panel
                    </button>
                    <a href="index.php" class="block text-center text-xs text-slate-500 hover:text-slate-300 transition-colors mt-4">
                        <i class="fa-solid fa-arrow-left"></i> Kembali ke Halaman Utama
                    </a>
                </form>
            </div>
        </div>
    <?php else: ?>
        <!-- ================= TAMPILAN PANEL UTAMA (ADMIN DASHBOARD) ================= -->
        <!-- Suara Notifikasi Pesanan Masuk -->
        <audio id="notif-sound" src="https://assets.mixkit.co/active_storage/sfx/2869/2869-84.wav" preload="auto"></audio>

        <!-- Header Panel -->
        <header class="bg-slate-900 border-b border-slate-800 sticky top-0 z-40">
            <div class="max-w-7xl mx-auto px-4 h-20 flex justify-between items-center">
                <div class="flex items-center space-x-3">
                    <span class="p-2.5 bg-amber-500 rounded-xl text-slate-950 font-bold">
                        <i class="fa-solid fa-lock text-xl"></i>
                    </span>
                    <div>
                        <h1 class="text-lg font-black tracking-wider text-slate-100 leading-none">PANEL KONTROL</h1>
                        <span class="text-xs text-amber-500 font-bold uppercase tracking-widest">Admin Dashboard</span>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <a href="index.php" class="text-slate-400 hover:text-white text-sm font-semibold flex items-center gap-1">
                        <i class="fa-solid fa-store"></i> Halaman Depan
                    </a>
                    <span class="w-px h-6 bg-slate-800"></span>
                    <span class="text-xs font-extrabold bg-slate-800 px-3 py-1.5 rounded-lg text-slate-300">
                        Sesi: <?= htmlspecialchars($_SESSION['username']) ?>
                    </span>
                    <a href="?logout=true" class="bg-rose-500/20 hover:bg-rose-500 text-rose-500 hover:text-white p-2.5 rounded-xl transition-all">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </a>
                </div>
            </div>
        </header>

        <!-- Notifikasi Sistem -->
        <?php if (!empty($error_admin)): ?>
            <div class="max-w-7xl mx-auto w-full px-4 mt-6">
                <div class="bg-rose-500/10 border border-rose-500/30 p-4 rounded-xl text-rose-400 text-sm flex justify-between">
                    <span><?= htmlspecialchars($error_admin) ?></span>
                    <button onclick="this.parentElement.style.display='none'" class="font-bold">&times;</button>
                </div>
            </div>
        <?php endif; ?>
        <?php if (!empty($success_admin)): ?>
            <div class="max-w-7xl mx-auto w-full px-4 mt-6">
                <div class="bg-emerald-500/10 border border-emerald-500/30 p-4 rounded-xl text-emerald-400 text-sm flex justify-between">
                    <span><?= htmlspecialchars($success_admin) ?></span>
                    <button onclick="this.parentElement.style.display='none'" class="font-bold">&times;</button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Main Content Grid -->
        <main class="flex-grow max-w-7xl mx-auto w-full px-4 py-8 space-y-8">

            <!-- REAL-TIME LIVE MONITOR PESANAN (KUNCI UTAMA) -->
            <section class="bg-slate-900 border border-slate-800 rounded-3xl p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-80 h-80 bg-amber-500/5 rounded-full filter blur-3xl"></div>
                <div class="flex items-center justify-between border-b border-slate-800 pb-4 mb-6 relative z-10">
                    <div>
                        <h3 class="text-xl font-bold flex items-center gap-2">
                            <span class="flex h-3 w-3 rounded-full bg-emerald-500 animate-ping"></span>
                            Pesanan Masuk (Real-Time Feed)
                        </h3>
                        <p class="text-xs text-slate-400">Setiap orderan dari pembeli otomatis mendarat di panel ini tanpa perlu refresh halaman.</p>
                    </div>
                    <span id="live-order-badge" class="bg-amber-500/10 text-amber-500 text-xs px-3 py-1.5 rounded-full font-bold">
                        0 Pesanan Masuk
                    </span>
                </div>

                <!-- List Aliran Live Orders -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="live-orders-container">
                    <!-- Data Real-Time diisi oleh AJAX JS -->
                    <div class="col-span-full text-center py-10 text-slate-500 text-sm">
                        <i class="fa-solid fa-spinner animate-spin text-2xl mb-2"></i>
                        <p>Mendengarkan jaringan database real-time...</p>
                    </div>
                </div>
            </section>

            <!-- KELOLA MENU (DATABASE UTAMA) -->
            <section class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Kolom Tambah/Edit Menu (Kiri) -->
                <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 h-fit">
                    <h3 class="text-lg font-bold mb-4 flex items-center gap-2 border-b border-slate-800 pb-3">
                        <i class="fa-solid fa-folder-plus text-amber-500"></i> Buat Menu Baru
                    </h3>
                    <form action="" method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="add_menu">
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5">Nama Hidangan</label>
                            <input type="text" name="nama" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-500 text-slate-100">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5">Kategori</label>
                                <select name="kategori" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-500 text-slate-100">
                                    <option value="Makanan">Makanan</option>
                                    <option value="Minuman">Minuman</option>
                                    <option value="Dessert">Dessert</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5">Harga (Rp)</label>
                                <input type="number" name="harga" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-500 text-slate-100">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5">URL Tautan Gambar</label>
                            <input type="url" name="gambar" placeholder="Tautan online gambar masakan" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs focus:outline-none focus:border-amber-500 text-slate-100">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5">Keterangan / Deskripsi</label>
                            <textarea name="deskripsi" rows="3" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2 text-sm focus:outline-none focus:border-amber-500 text-slate-100"></textarea>
                        </div>
                        <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold py-3 rounded-xl transition-all shadow-md">
                            Kirim Menu ke Server
                        </button>
                    </form>
                </div>

                <!-- Kolom Tabel Daftar Menu (Kanan) -->
                <div class="lg:col-span-2 bg-slate-900 border border-slate-800 rounded-3xl p-6">
                    <h3 class="text-lg font-bold mb-4 flex items-center gap-2 border-b border-slate-800 pb-3">
                        <i class="fa-solid fa-table-list text-amber-500"></i> Daftar Kontrol Inventaris Menu
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-400 text-xs font-bold uppercase">
                                    <th class="pb-3">Menu</th>
                                    <th class="pb-3">Kategori</th>
                                    <th class="pb-3">Harga</th>
                                    <th class="pb-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60" id="admin-menus-tbody">
                                <!-- Diisi via AJAX Real-time -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- KELOLA USER (LIVE MONITORED) -->
            <section class="bg-slate-900 border border-slate-800 rounded-3xl p-6">
                <h3 class="text-lg font-bold mb-4 flex items-center gap-2 border-b border-slate-800 pb-3">
                    <i class="fa-solid fa-users text-amber-500"></i> Pengguna Terdaftar dalam Jaringan (Real-Time)
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4" id="live-users-container">
                    <!-- User baru muncul di sini -->
                </div>
            </section>

        </main>

        <!-- MODAL EDIT MENU -->
        <div id="edit-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 text-slate-100 rounded-3xl w-full max-w-md p-8 relative">
                <button onclick="closeModal('edit-modal')" class="absolute top-5 right-5 text-2xl font-bold text-slate-400 hover:text-white">&times;</button>
                <h3 class="text-xl font-bold mb-1">Edit Detail Menu</h3>
                <p class="text-xs text-slate-400 mb-6">Sesuaikan kembali detail kuliner Anda.</p>
                <form action="" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="edit_menu">
                    <input type="hidden" name="menu_id" id="edit-id">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5">Nama Hidangan</label>
                        <input type="text" name="nama" id="edit-nama" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2 text-sm focus:outline-none focus:border-amber-500 text-slate-100">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5">Kategori</label>
                            <select name="kategori" id="edit-kategori" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2 text-sm focus:outline-none focus:border-amber-500 text-slate-100">
                                <option value="Makanan">Makanan</option>
                                <option value="Minuman">Minuman</option>
                                <option value="Dessert">Dessert</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5">Harga</label>
                            <input type="number" name="harga" id="edit-harga" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2 text-sm focus:outline-none focus:border-amber-500 text-slate-100">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5">URL Gambar</label>
                        <input type="url" name="gambar" id="edit-gambar" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2 text-xs focus:outline-none focus:border-amber-500 text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5">Deskripsi</label>
                        <textarea name="deskripsi" id="edit-deskripsi" rows="3" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2 text-sm focus:outline-none focus:border-amber-500 text-slate-100"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold py-3 rounded-xl transition-all shadow-md">
                        Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>

        <!-- JAVASCRIPT REAL-TIME ENGINE -->
        <script>
            let currentOrdersCount = 0;

            window.addEventListener('load', () => {
                // Jalankan siklus pembaruan data secara real-time
                runRealTimeCycle();
                setInterval(runRealTimeCycle, 3000); // Sinkronisasi database setiap 3 detik
            });

            function runRealTimeCycle() {
                fetchLiveOrders();
                fetchLiveUsers();
                fetchAdminMenus();
            }

            // 1. MONITOR LIVE PESANAN (REAL-TIME)
            function fetchLiveOrders() {
                fetch('api.php?action=get_orders')
                    .then(res => res.json())
                    .then(res => {
                        if (res.status === 'success') {
                            const container = document.getElementById('live-orders-container');
                            const badge = document.getElementById('live-order-badge');
                            
                            const orders = res.data;
                            badge.innerText = `${orders.length} Pesanan Masuk`;

                            // Trigger Suara Notifikasi jika ada pesanan baru masuk dalam antrean database
                            if (orders.length > currentOrdersCount && currentOrdersCount !== 0) {
                                playNotificationSound();
                            }
                            currentOrdersCount = orders.length;

                            if (orders.length === 0) {
                                container.innerHTML = `
                                <div class="col-span-full text-center py-12 text-slate-600 text-sm">
                                    <i class="fa-solid fa-mug-hot text-3xl mb-2"></i>
                                    <p>Belum ada pesanan aktif yang masuk dari pembeli.</p>
                                </div>`;
                                return;
                            }

                            let html = '';
                            orders.forEach(order => {
                                let itemsArray = [];
                                try {
                                    itemsArray = JSON.parse(order.items);
                                } catch(e) {
                                    itemsArray = [];
                                }

                                let itemDetailsHtml = '';
                                itemsArray.forEach(it => {
                                    itemDetailsHtml += `<li class="text-xs text-slate-300 flex justify-between"><span>• ${it.nama}</span> <span class="font-bold">x${it.qty}</span></li>`;
                                });

                                // Status badge class
                                let statusClass = "bg-amber-500/20 text-amber-500";
                                if (order.status === 'diproses') statusClass = "bg-sky-500/20 text-sky-400 animate-pulse";
                                if (order.status === 'selesai') statusClass = "bg-emerald-500/20 text-emerald-400";

                                html += `
                                <div class="bg-slate-950 border border-slate-800 rounded-2xl p-5 hover:border-slate-700 transition-all">
                                    <div class="flex justify-between items-start mb-3">
                                        <div>
                                            <p class="text-[11px] text-slate-500">ID Pesanan: #${order.id}</p>
                                            <h4 class="font-bold text-sm text-slate-200">User: ${order.customer_name}</h4>
                                        </div>
                                        <span class="text-[10px] uppercase font-bold px-2.5 py-1 rounded-full ${statusClass}">${order.status}</span>
                                    </div>
                                    <ul class="space-y-1.5 border-y border-slate-800/60 py-3 mb-3">
                                        ${itemDetailsHtml}
                                    </ul>
                                    <div class="flex items-center justify-between mb-4">
                                        <span class="text-xs text-slate-500">Tagihan:</span>
                                        <span class="font-black text-amber-400 text-sm">Rp ${parseInt(order.total_price).toLocaleString('id-ID')}</span>
                                    </div>
                                    <div class="flex gap-2">
                                        <button onclick="updateOrderStatus(${order.id}, 'diproses')" class="flex-1 bg-slate-900 hover:bg-slate-800 text-[10px] font-bold py-2 rounded-lg border border-slate-800 text-slate-300 transition-colors">Proses</button>
                                        <button onclick="updateOrderStatus(${order.id}, 'selesai')" class="flex-1 bg-emerald-500 hover:bg-emerald-600 text-[10px] text-slate-950 font-bold py-2 rounded-lg transition-colors">Selesai</button>
                                    </div>
                                </div>
                                `;
                            });
                            container.innerHTML = html;
                        }
                    });
            }

            // Update status pesanan ke database secara instan
            function updateOrderStatus(orderId, status) {
                const formData = new FormData();
                formData.append('order_id', orderId);
                formData.append('status', status);

                fetch('api.php?action=update_order_status', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(res => {
                    if (res.status === 'success') {
                        fetchLiveOrders();
                    }
                });
            }

            // 2. MONITOR LIVE DAFTAR PENGGUNA BARU (REAL-TIME)
            function fetchLiveUsers() {
                fetch('api.php?action=get_users')
                    .then(res => res.json())
                    .then(res => {
                        if (res.status === 'success') {
                            const container = document.getElementById('live-users-container');
                            const users = res.data;

                            if (users.length === 0) {
                                container.innerHTML = `<p class="col-span-full text-center text-slate-600 py-6 text-xs">Belum ada pengguna.</p>`;
                                return;
                            }

                            let html = '';
                            users.forEach(user => {
                                const badgeColor = user.role === 'admin' ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-400';
                                html += `
                                <div class="flex items-center gap-3 p-3 bg-slate-950 border border-slate-800/80 rounded-xl">
                                    <span class="w-8 h-8 rounded-lg bg-slate-900 text-slate-200 font-black flex items-center justify-center text-xs border border-slate-800">
                                        ${user.username.charAt(0).toUpperCase()}
                                    </span>
                                    <div class="flex-grow">
                                        <p class="font-bold text-xs text-slate-200 leading-none">${user.username}</p>
                                        <span class="text-[9px] uppercase font-bold tracking-wider px-1.5 py-0.5 rounded ${badgeColor} inline-block mt-1">${user.role}</span>
                                    </div>
                                </div>
                                `;
                            });
                            container.innerHTML = html;
                        }
                    });
            }

            // 3. MONITOR MENU DI SISI ADMIN
            function fetchAdminMenus() {
                fetch('api.php?action=get_menus')
                    .then(res => res.json())
                    .then(res => {
                        if (res.status === 'success') {
                            const tbody = document.getElementById('admin-menus-tbody');
                            const menus = res.data;

                            if (menus.length === 0) {
                                tbody.innerHTML = `<tr><td colspan="4" class="py-6 text-center text-slate-600 text-sm">Belum ada menu kuliner.</td></tr>`;
                                return;
                            }

                            let html = '';
                            menus.forEach(m => {
                                html += `
                                <tr class="hover:bg-slate-900/30">
                                    <td class="py-3 flex items-center gap-3">
                                        <img src="${m.gambar}" class="w-8 h-8 object-cover rounded-lg border border-slate-800" onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=500&auto=format&fit=crop&q=60'">
                                        <span class="font-bold text-xs text-slate-200">${m.nama}</span>
                                    </td>
                                    <td class="py-3 text-xs text-slate-400">${m.kategori}</td>
                                    <td class="py-3 text-xs text-amber-400 font-bold">Rp ${parseInt(m.harga).toLocaleString('id-ID')}</td>
                                    <td class="py-3 text-right">
                                        <div class="inline-flex gap-1.5">
                                            <button onclick="openEdit(${JSON.stringify(m).replace(/"/g, '&quot;')})" class="p-1.5 bg-amber-500/10 hover:bg-amber-500 text-amber-500 hover:text-slate-950 rounded-md text-xs transition-colors"><i class="fa-solid fa-pencil"></i></button>
                                            <form action="" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus hidangan ini?');" class="inline">
                                                <input type="hidden" name="action" value="delete_menu">
                                                <input type="hidden" name="menu_id" value="${m.id}">
                                                <button type="submit" class="p-1.5 bg-rose-500/10 hover:bg-rose-500 text-rose-500 hover:text-white rounded-md text-xs transition-colors"><i class="fa-solid fa-trash-can"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                `;
                            });
                            tbody.innerHTML = html;
                        }
                    });
            }

            // BUKA EDIT POPUP MODAL
            function openEdit(menu) {
                document.getElementById('edit-id').value = menu.id;
                document.getElementById('edit-nama').value = menu.nama;
                document.getElementById('edit-kategori').value = menu.kategori;
                document.getElementById('edit-harga').value = menu.harga;
                document.getElementById('edit-gambar').value = menu.gambar;
                document.getElementById('edit-deskripsi').value = menu.deskripsi;
                document.getElementById('edit-modal').classList.remove('hidden');
                document.getElementById('edit-modal').classList.add('flex');
            }

            function closeModal(id) {
                document.getElementById(id).classList.add('hidden');
                document.getElementById(id).classList.remove('flex');
            }

            // BUNYIKAN SUARA NOTIFIKASI
            function playNotificationSound() {
                const sound = document.getElementById('notif-sound');
                if (sound) {
                    sound.play().catch(e => console.log('Izin browser diperlukan untuk memutar suara: ', e));
                }
            }
        </script>
    <?php endif; ?>
</body>
</html>