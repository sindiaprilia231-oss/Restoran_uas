<?php
require_once 'config.php';

$error_msg = "";
$success_msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $reg_username = trim($_POST['username'] ?? '');
        $reg_password = $_POST['password'] ?? '';
        $reg_confirm = $_POST['confirm_password'] ?? '';

        if (empty($reg_username) || empty($reg_password)) {
            $error_msg = "Username dan password tidak boleh kosong.";
        } elseif ($reg_password !== $reg_confirm) {
            $error_msg = "Konfirmasi password tidak cocok.";
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $stmt->execute([$reg_username]);
            if ($stmt->fetchColumn() > 0) {
                $error_msg = "Username '$reg_username' sudah dipakai. Silakan gunakan yang lain.";
            } else {
                $hashed = password_hash($reg_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'user')");
                if ($stmt->execute([$reg_username, $hashed])) {
                    $success_msg = "Registrasi Anda berhasil! Silakan masuk menggunakan form masuk.";
                } else {
                    $error_msg = "Sistem gagal memproses pendaftaran.";
                }
            }
        }
    }

    elseif ($action === 'login') {
        $log_username = trim($_POST['username'] ?? '');
        $log_password = $_POST['password'] ?? '';

        if (empty($log_username) || empty($log_password)) {
            $error_msg = "Silakan isi lengkap username dan password.";
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$log_username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($log_password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] === 'admin') {
                    header("Location: admin.php");
                    exit;
                } else {
                    $success_msg = "Selamat Datang, " . htmlspecialchars($user['username']) . "!";
                }
            } else {
                $error_msg = "Kombinasi Username atau Password Anda salah.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id" class="h-full bg-amber-50/35">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sajian Nusantara - Cita Rasa Otentik</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'] },
                    colors: {
                        brand: {
                            50: '#fffbeb',
                            100: '#fef3c7',
                            500: '#f59e0b',
                            600: '#d97706',
                            700: '#b45309',
                            800: '#92400e',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        html { scroll-behavior: smooth; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-thumb { background: #d97706; border-radius: 3px; }
    </style>
</head>
<body class="font-sans flex flex-col min-h-screen text-slate-800">

    <!-- Navbar -->
    <header class="bg-white/90 backdrop-blur-md sticky top-0 z-40 border-b border-orange-100 shadow-sm transition-all">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <a href="#" class="flex items-center space-x-2">
                <span class="p-2.5 bg-gradient-to-tr from-brand-600 to-amber-400 rounded-2xl text-white shadow-md shadow-brand-500/20">
                    <i class="fa-solid fa-utensils text-xl"></i>
                </span>
                <span class="text-2xl font-extrabold tracking-tight bg-gradient-to-r from-brand-800 to-brand-600 bg-clip-text text-transparent">
                    Sajian<span class="text-amber-500">Nusantara</span>
                </span>
            </a>

            <nav class="hidden md:flex items-center space-x-8">
                <a href="#home" class="font-semibold text-slate-700 hover:text-brand-600 transition-colors">Beranda</a>
                <a href="#menu-section" class="font-semibold text-slate-700 hover:text-brand-600 transition-colors">Daftar Menu</a>
                <a href="#testimoni" class="font-semibold text-slate-700 hover:text-brand-600 transition-colors">Keunggulan</a>
            </nav>

            <div class="flex items-center space-x-4">
                <?php if (isset($_SESSION['username'])): ?>
                    <div class="flex items-center gap-3">
                        <div class="text-right hidden sm:block">
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-widest"><?= htmlspecialchars($_SESSION['role']) ?></p>
                            <p class="text-sm font-bold text-slate-800"><?= htmlspecialchars($_SESSION['username']) ?></p>
                        </div>
                        <span class="w-10 h-10 rounded-full bg-brand-100 flex items-center justify-center text-brand-700 font-extrabold border-2 border-brand-300">
                            <?= strtoupper(substr($_SESSION['username'], 0, 1)) ?>
                        </span>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <a href="admin.php" class="p-2 bg-amber-100 hover:bg-amber-200 text-brand-700 rounded-xl" title="Admin Dashboard">
                                <i class="fa-solid fa-gauge-high"></i>
                            </a>
                        <?php endif; ?>
                        <a href="admin.php?logout=true" class="text-rose-500 hover:text-rose-700 p-2 rounded-lg bg-rose-50 hover:bg-rose-100 transition-all" title="Keluar">
                            <i class="fa-solid fa-right-from-bracket text-lg"></i>
                        </a>
                    </div>
                <?php else: ?>
                    <button onclick="openModal('login-modal')" class="text-slate-700 font-semibold hover:text-brand-600 px-4 py-2 transition-colors">
                        Masuk
                    </button>
                    <button onclick="openModal('register-modal')" class="bg-gradient-to-r from-brand-600 to-amber-500 text-white font-semibold px-5 py-2.5 rounded-xl shadow-lg shadow-brand-500/15 hover:shadow-brand-500/25 transition-all">
                        Daftar
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Notifikasi Toast -->
    <?php if (!empty($error_msg)): ?>
        <div class="max-w-md mx-auto mt-4 px-4">
            <div class="bg-rose-50 border-l-4 border-rose-500 p-4 rounded-xl shadow-sm flex justify-between items-center">
                <p class="text-rose-800 font-medium text-sm"><?= htmlspecialchars($error_msg) ?></p>
                <button onclick="this.parentElement.parentElement.style.display='none'" class="text-rose-500 font-bold">&times;</button>
            </div>
        </div>
    <?php endif; ?>
    <?php if (!empty($success_msg)): ?>
        <div class="max-w-md mx-auto mt-4 px-4">
            <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-xl shadow-sm flex justify-between items-center">
                <p class="text-emerald-800 font-medium text-sm"><?= htmlspecialchars($success_msg) ?></p>
                <button onclick="this.parentElement.parentElement.style.display='none'" class="text-emerald-500 font-bold">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Banner Hero -->
    <section id="home" class="py-16 px-4 bg-gradient-to-b from-white to-amber-50/30">
        <div class="max-w-7xl mx-auto md:grid md:grid-cols-2 gap-12 items-center">
            <div class="space-y-6">
                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-bold bg-brand-100 text-brand-800">
                    <span class="flex h-2.5 w-2.5 rounded-full bg-brand-600 mr-2 animate-ping"></span>
                    Sistem Pemesanan Real-Time Beroperasi
                </span>
                <h1 class="text-4xl md:text-5xl font-black leading-tight text-slate-900">
                    Kelezatan Kuliner<br>
                    <span class="bg-gradient-to-r from-brand-600 to-amber-500 bg-clip-text text-transparent">Nusantara Terkini</span>
                </h1>
                <p class="text-slate-500 text-base md:text-lg leading-relaxed">
                    Setiap porsi makanan disajikan hangat dengan bahan segar pilihan langsung dari petani lokal. Pesan secara instan dan rasakan sensasi bumbu legendaris.
                </p>
                <div class="flex gap-4">
                    <a href="#menu-section" class="bg-brand-600 hover:bg-brand-700 text-white font-bold px-6 py-3.5 rounded-2xl shadow-lg shadow-brand-600/20 transition-all flex items-center gap-2">
                        Pesan Sekarang <i class="fa-solid fa-utensils"></i>
                    </a>
                </div>
            </div>
            <div class="mt-8 md:mt-0">
                <img src="https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=600&auto=format&fit=crop&q=80" class="w-full h-96 object-cover rounded-[32px] shadow-2xl border-4 border-white" alt="Kuliner Nusantara">
            </div>
        </div>
    </section>

    <!-- SECTION DAFTAR MENU (REAL-TIME UPDATES) -->
    <section id="menu-section" class="py-20 px-4 bg-white border-t border-amber-100/40">
        <div class="max-w-7xl mx-auto">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-12">
                <div>
                    <h2 class="text-3xl font-black text-slate-900">Pilihan Menu Kuliner</h2>
                    <p class="text-slate-400 mt-1">Daftar menu selalu diperbarui secara instan oleh admin restoran kami.</p>
                </div>
                <div class="mt-6 md:mt-0 flex flex-wrap gap-2" id="kategori-container">
                    <button onclick="setFilter('semua')" class="kat-btn px-5 py-2.5 rounded-full text-xs font-bold bg-brand-600 text-white shadow-sm transition-all">Semua</button>
                    <button onclick="setFilter('Makanan')" class="kat-btn px-5 py-2.5 rounded-full text-xs font-bold bg-slate-50 hover:bg-brand-50 text-slate-600 transition-all">Makanan</button>
                    <button onclick="setFilter('Minuman')" class="kat-btn px-5 py-2.5 rounded-full text-xs font-bold bg-slate-50 hover:bg-brand-50 text-slate-600 transition-all">Minuman</button>
                    <button onclick="setFilter('Dessert')" class="kat-btn px-5 py-2.5 rounded-full text-xs font-bold bg-slate-50 hover:bg-brand-50 text-slate-600 transition-all">Dessert</button>
                </div>
            </div>

            <!-- Tempat Grid Menu Dimuat Secara Real-Time -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8" id="live-menu-grid">
                <!-- Data Diisi secara dinamis dari API PHP -->
                <div class="col-span-full text-center py-20 text-slate-400">
                    <i class="fa-solid fa-spinner animate-spin text-3xl mb-3"></i>
                    <p>Memuat menu lezat...</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Keranjang Samping (Khusus User) -->
    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
        <div onclick="toggleCart()" class="fixed bottom-6 right-6 z-50 bg-gradient-to-r from-brand-600 to-amber-500 hover:from-brand-700 hover:to-amber-600 text-white px-5 py-4 rounded-2xl shadow-2xl cursor-pointer flex items-center gap-3 transition-transform hover:scale-105">
            <div class="relative">
                <i class="fa-solid fa-cart-shopping text-xl"></i>
                <span id="badge-count" class="absolute -top-3 -right-3 bg-red-500 text-white text-[10px] w-5 h-5 rounded-full flex items-center justify-center font-bold">0</span>
            </div>
            <span class="font-bold text-sm hidden sm:inline">Pesanan Anda</span>
        </div>

        <div id="cart-aside" class="fixed inset-y-0 right-0 max-w-md w-full bg-white shadow-2xl z-50 transform translate-x-full transition-transform duration-300 flex flex-col border-l border-brand-100">
            <div class="p-6 bg-brand-50/50 border-b border-orange-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-receipt text-brand-600"></i> Daftar Pesanan Anda
                </h3>
                <button onclick="toggleCart()" class="text-slate-400 hover:text-slate-700 text-2xl font-bold">&times;</button>
            </div>
            <div class="flex-grow overflow-y-auto p-6 space-y-4" id="cart-list-items">
                <!-- Item Keranjang -->
            </div>
            <div class="p-6 bg-slate-50 border-t border-slate-100 space-y-4">
                <div class="flex justify-between items-center">
                    <span class="text-sm font-semibold text-slate-500">Total Harga:</span>
                    <span id="cart-total-price" class="text-xl font-extrabold text-brand-700">Rp 0</span>
                </div>
                <button onclick="kirimPesananRealtime()" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-3.5 rounded-2xl shadow-lg transition-colors flex items-center justify-center gap-2">
                    <i class="fa-solid fa-paper-plane"></i> Kirim Pesanan ke Kasir
                </button>
            </div>
        </div>
    <?php endif; ?>

    <!-- MODAL POPUPS (LOGIN / REGISTER) -->
    <div id="login-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-sm p-8 relative">
            <button onclick="closeModal('login-modal')" class="absolute top-5 right-5 text-2xl font-bold text-slate-400 hover:text-slate-800">&times;</button>
            <h3 class="text-xl font-bold mb-1">Masuk Akun</h3>
            <p class="text-slate-400 text-xs mb-6">Silakan masuk untuk menikmati pesanan kuliner.</p>
            <form action="" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="login">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Username</label>
                    <input type="text" name="username" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Password</label>
                    <input type="password" name="password" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-3.5 rounded-xl transition-all">Masuk</button>
            </form>
        </div>
    </div>

    <div id="register-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-sm p-8 relative">
            <button onclick="closeModal('register-modal')" class="absolute top-5 right-5 text-2xl font-bold text-slate-400 hover:text-slate-800">&times;</button>
            <h3 class="text-xl font-bold mb-1">Registrasi Akun</h3>
            <p class="text-slate-400 text-xs mb-6">Mulai gabung dan lakukan pesanan cepat.</p>
            <form action="" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="register">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Username Baru</label>
                    <input type="text" name="username" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Password</label>
                    <input type="password" name="password" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Ulangi Password</label>
                    <input type="password" name="confirm_password" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-3.5 rounded-xl transition-all">Buat Akun</button>
            </form>
        </div>
    </div>

    <!-- Modal Success Custom (No Alert!) -->
    <div id="toast-success" class="fixed bottom-6 left-6 z-50 bg-slate-900 text-white px-5 py-4 rounded-2xl shadow-2xl border border-slate-800 hidden items-center gap-3">
        <span class="w-8 h-8 rounded-full bg-emerald-500 flex items-center justify-center text-white font-bold">✓</span>
        <div>
            <p class="font-bold text-sm">Berhasil!</p>
            <p class="text-xs text-slate-400" id="toast-text">Aksi Anda telah berhasil dijalankan.</p>
        </div>
    </div>

    <script>
        let currentKategori = 'semua';
        let allMenus = [];
        let keranjang = [];

        // Inisialisasi Saat Halaman Dimuat
        window.addEventListener('load', () => {
            getMenusRealtime();
            // Polling Real-Time Menu setiap 10 detik agar pelanggan mendapatkan update menu terbaru tanpa refresh
            setInterval(getMenusRealtime, 10000);
        });

        function getMenusRealtime() {
            fetch('api.php?action=get_menus')
                .then(res => res.json())
                .then(res => {
                    if (res.status === 'success') {
                        allMenus = res.data;
                        renderMenus();
                    }
                })
                .catch(err => console.error('Gagal memuat menu: ', err));
        }

        function setFilter(kat) {
            currentKategori = kat;
            const buttons = document.querySelectorAll('.kat-btn');
            buttons.forEach(btn => {
                if (btn.innerText.toLowerCase() === kat.toLowerCase() || (kat === 'semua' && btn.innerText === 'Semua')) {
                    btn.className = "kat-btn px-5 py-2.5 rounded-full text-xs font-bold bg-brand-600 text-white shadow-sm transition-all";
                } else {
                    btn.className = "kat-btn px-5 py-2.5 rounded-full text-xs font-bold bg-slate-50 hover:bg-brand-50 text-slate-600 transition-all";
                }
            });
            renderMenus();
        }

        function renderMenus() {
            const grid = document.getElementById('live-menu-grid');
            if (!grid) return;

            const filtered = allMenus.filter(m => currentKategori === 'semua' || m.kategori === currentKategori);
            
            if (filtered.length === 0) {
                grid.innerHTML = `<div class="col-span-full text-center py-12 text-slate-400">Belum ada hidangan di kategori ini.</div>`;
                return;
            }

            let html = '';
            filtered.forEach(m => {
                html += `
                <div class="bg-white rounded-3xl overflow-hidden shadow-sm hover:shadow-xl border border-orange-100/40 transition-all duration-300">
                    <div class="h-52 overflow-hidden relative">
                        <img src="${m.gambar}" alt="${m.nama}" class="w-full h-full object-cover hover:scale-105 transition-transform" onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=500&auto=format&fit=crop&q=60'">
                        <span class="absolute top-4 left-4 bg-white/95 px-3 py-1 rounded-full text-[10px] font-extrabold text-brand-700 tracking-wider uppercase">${m.kategori}</span>
                    </div>
                    <div class="p-6">
                        <h4 class="text-lg font-bold text-slate-900 leading-snug mb-1">${m.nama}</h4>
                        <p class="text-xs text-slate-400 line-clamp-2 min-h-[32px] mb-4">${m.deskripsi || ''}</p>
                        <div class="flex items-center justify-between pt-4 border-t border-slate-100">
                            <span class="font-extrabold text-brand-700 text-lg">Rp ${parseInt(m.harga).toLocaleString('id-ID')}</span>
                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
                                <button onclick="tambahKeKeranjang(${m.id}, '${m.nama.replace(/'/g, "\\'")}', ${m.harga})" class="bg-brand-50 hover:bg-brand-600 text-brand-700 hover:text-white font-extrabold px-4 py-2 rounded-xl text-xs flex items-center gap-1.5 transition-all">
                                    <i class="fa-solid fa-plus"></i> Tambah
                                </button>
                            <?php elseif (!isset($_SESSION['role'])): ?>
                                <button onclick="openModal('login-modal')" class="bg-slate-100 text-slate-600 hover:bg-brand-600 hover:text-white font-bold px-4 py-2 rounded-xl text-xs transition-colors">
                                    Beli
                                </button>
                            <?php else: ?>
                                <span class="text-[11px] text-slate-400 italic">Panel Admin</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                `;
            });
            grid.innerHTML = html;
        }

        // KONTROL MODAL
        function openModal(id) {
            document.getElementById(id).classList.remove('hidden');
            document.getElementById(id).classList.add('flex');
        }
        function closeModal(id) {
            document.getElementById(id).classList.remove('flex');
            document.getElementById(id).classList.add('hidden');
        }

        // KERANJANG SEMENTARA
        function toggleCart() {
            document.getElementById('cart-aside').classList.toggle('translate-x-full');
        }

        function tambahKeKeranjang(id, nama, harga) {
            const exists = keranjang.find(item => item.id === id);
            if (exists) {
                exists.qty++;
            } else {
                keranjang.push({ id, nama, harga, qty: 1 });
            }
            renderKeranjang();
        }

        function kurangiDariKeranjang(id) {
            const item = keranjang.find(item => item.id === id);
            if (item) {
                item.qty--;
                if (item.qty <= 0) {
                    keranjang = keranjang.filter(i => i.id !== id);
                }
            }
            renderKeranjang();
        }

        function hapusItem(id) {
            keranjang = keranjang.filter(i => i.id !== id);
            renderKeranjang();
        }

        function renderKeranjang() {
            const list = document.getElementById('cart-list-items');
            const totalLabel = document.getElementById('cart-total-price');
            const badge = document.getElementById('badge-count');

            if (!list) return;

            if (keranjang.length === 0) {
                list.innerHTML = `<p class="text-center text-slate-400 py-10 text-sm">Pesanan kosong. Silakan pilih menu.</p>`;
                totalLabel.innerText = 'Rp 0';
                badge.innerText = '0';
                return;
            }

            let html = '';
            let total = 0;
            let qtyAll = 0;

            keranjang.forEach(item => {
                const sub = item.harga * item.qty;
                total += sub;
                qtyAll += item.qty;
                html += `
                <div class="flex items-center justify-between p-4 bg-orange-50/40 rounded-2xl border border-orange-100">
                    <div class="flex-grow pr-2">
                        <p class="font-bold text-sm text-slate-800 leading-snug">${item.nama}</p>
                        <p class="text-xs text-brand-700 font-bold mt-1">Rp ${item.harga.toLocaleString('id-ID')}</p>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button onclick="kurangiDariKeranjang(${item.id})" class="w-6 h-6 bg-white rounded-lg border flex items-center justify-center text-sm font-bold shadow-xs hover:bg-slate-50">&minus;</button>
                        <span class="font-bold text-xs w-4 text-center">${item.qty}</span>
                        <button onclick="tambahKeKeranjang(${item.id}, '${item.nama.replace(/'/g, "\\'")}', ${item.harga})" class="w-6 h-6 bg-white rounded-lg border flex items-center justify-center text-sm font-bold shadow-xs hover:bg-slate-50">&plus;</button>
                        <button onclick="hapusItem(${item.id})" class="text-rose-500 pl-1"><i class="fa-solid fa-trash-can text-xs"></i></button>
                    </div>
                </div>
                `;
            });

            list.innerHTML = html;
            totalLabel.innerText = 'Rp ' + total.toLocaleString('id-ID');
            badge.innerText = qtyAll;
        }

    
        function kirimPesananRealtime() {
            if (keranjang.length === 0) return;

            let total = 0;
            keranjang.forEach(i => total += (i.harga * i.qty));

            fetch('api.php?action=place_order', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    items: keranjang,
                    total_price: total
                })
            })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    // Berhasil checkout
                    keranjang = [];
                    renderKeranjang();
                    toggleCart();
                    
                    // Show Custom Toast
                    showToast('Pesanan Anda terkirim secara real-time ke dapur admin!');
                } else {
                    showToast(res.message);
                }
            });
        }

        function showToast(msg) {
            const toast = document.getElementById('toast-success');
            document.getElementById('toast-text').innerText = msg;
            toast.classList.remove('hidden');
            toast.classList.add('flex');
            setTimeout(() => {
                toast.classList.add('hidden');
                toast.classList.remove('flex');
            }, 5000);
        }
    </script>
</body>
</html>