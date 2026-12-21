<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nusantara Drive - Rental Mobil Full-Stack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="text-slate-800">

    <!-- NAVBAR -->
    <nav id="navbar" class="hidden sticky top-0 z-40 glass-nav border-b border-slate-200 px-6 py-4">
        <div class="max-w-7xl mx-auto flex flex-wrap justify-between items-center gap-4">
            <div class="flex items-center gap-3">
                <div class="bg-blue-600 text-white p-2.5 rounded-xl"><i class="fa-solid fa-car-side text-xl"></i></div>
                <div>
                    <h1 class="font-extrabold text-xl text-slate-900">Nusantara<span class="text-blue-600">Drive</span></h1>
                    <p class="text-xs text-slate-500 font-medium" id="nav-role-badge">Fleet System</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <div class="text-right hidden sm:block mr-2">
                    <p class="text-sm font-bold text-slate-800" id="nav-user-name"></p>
                    <p class="text-xs text-slate-500" id="nav-user-email"></p>
                </div>
                <button onclick="App.openPasswordModal()" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-3.5 py-2 rounded-xl text-xs sm:text-sm border border-slate-200 transition">
                    <i class="fa-solid fa-key mr-1"></i> Ganti Password
                </button>
                <button onclick="App.logout()" class="bg-rose-50 hover:bg-rose-100 text-rose-600 font-semibold px-3.5 py-2 rounded-xl text-xs sm:text-sm border border-rose-200 transition">
                    <i class="fa-solid fa-right-from-bracket mr-1"></i> Keluar
                </button>
            </div>
        </div>
    </nav>

    <!-- PUBLIC DASHBOARD (SEBELUM LOGIN) -->
    <div id="public-dashboard" class="hidden min-h-screen flex flex-col bg-slate-50">
        <!-- PUBLIC NAVBAR -->
        <nav class="sticky top-0 z-40 glass-nav border-b border-slate-200 px-4 sm:px-6 py-3.5">
            <div class="max-w-7xl mx-auto flex flex-wrap justify-between items-center gap-3">
                <div class="flex items-center gap-3">
                    <div class="bg-blue-600 text-white p-2.5 rounded-xl shadow-sm"><i class="fa-solid fa-car-side text-xl"></i></div>
                    <div>
                        <h1 class="font-extrabold text-lg sm:text-xl text-slate-900">Nusantara<span class="text-blue-600">Drive</span></h1>
                        <p class="text-[11px] text-slate-500 font-medium">Rental Mobil Terpercaya &amp; Transparan</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 sm:gap-3">
                    <button onclick="App.showForgotView()" class="text-xs sm:text-sm font-semibold text-slate-600 hover:text-blue-600 px-3 py-2 rounded-xl transition">
                        <i class="fa-solid fa-key mr-1"></i> Lupa Sandi
                    </button>
                    <button onclick="App.showAuthView('register')" class="bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold px-3.5 py-2 rounded-xl text-xs sm:text-sm border border-slate-200 transition">
                        Daftar
                    </button>
                    <button onclick="App.showAuthView('login')" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-4 py-2 rounded-xl text-xs sm:text-sm shadow-sm transition">
                        <i class="fa-solid fa-right-to-bracket mr-1"></i> Masuk
                    </button>
                </div>
            </div>
        </nav>

        <!-- HERO & STATISTIK ARMADA -->
        <section class="member-card-bg text-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-12 lg:py-16 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <span class="inline-flex items-center gap-2 bg-white/10 border border-white/20 text-sky-200 text-xs font-bold px-3.5 py-1.5 rounded-full">
                        <i class="fa-solid fa-gift text-amber-400"></i> Promo Member Baru: Diskon 15% Sewa Pertama
                    </span>
                    <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-tight">
                        Sewa Mobil Lebih Mudah, Aman &amp; Siap Jalan Kapan Saja
                    </h2>
                    <p class="text-sm sm:text-base text-sky-100/90 max-w-2xl leading-relaxed">
                        Jelajahi ketersediaan armada real-time sebelum login. Daftar akun member dalam 1 menit, lengkapi KTP &amp; SIM, lalu nikmati proses sewa dengan surat perjanjian digital dan pembayaran fleksibel.
                    </p>
                    <div class="flex flex-wrap gap-3 pt-1">
                        <a href="#public-catalog-section" class="bg-amber-400 hover:bg-amber-300 text-slate-900 font-extrabold px-5 py-3 rounded-xl text-sm shadow-lg transition">
                            <i class="fa-solid fa-car mr-1.5"></i> Lihat Katalog Armada
                        </a>
                        <button onclick="App.showAuthView('register')" class="bg-white/15 hover:bg-white/25 text-white border border-white/25 font-bold px-5 py-3 rounded-xl text-sm transition">
                            <i class="fa-solid fa-id-card mr-1.5"></i> Buat Kartu Member
                        </button>
                    </div>
                </div>

                <div class="lg:col-span-5 grid grid-cols-2 gap-3.5">
                    <div class="bg-white/10 backdrop-blur border border-white/15 rounded-2xl p-4">
                        <p class="text-[11px] uppercase tracking-wider text-sky-200 font-bold">Total Armada</p>
                        <p class="text-3xl font-extrabold mt-1" id="pub-stat-total">0</p>
                        <p class="text-xs text-sky-200/80 mt-1">Unit terawat rutin</p>
                    </div>
                    <div class="bg-emerald-500/20 backdrop-blur border border-emerald-300/30 rounded-2xl p-4">
                        <p class="text-[11px] uppercase tracking-wider text-emerald-200 font-bold">Siap Disewa (Ready)</p>
                        <p class="text-3xl font-extrabold text-emerald-300 mt-1" id="pub-stat-ready">0</p>
                        <p class="text-xs text-emerald-100/80 mt-1">Langsung bisa dipesan</p>
                    </div>
                    <div class="bg-white/10 backdrop-blur border border-white/15 rounded-2xl p-4">
                        <p class="text-[11px] uppercase tracking-wider text-sky-200 font-bold">Mulai Dari</p>
                        <p class="text-xl sm:text-2xl font-extrabold text-amber-300 mt-1" id="pub-stat-minprice">Rp 0</p>
                        <p class="text-xs text-sky-200/80 mt-1">Tarif sewa per hari</p>
                    </div>
                    <div class="bg-white/10 backdrop-blur border border-white/15 rounded-2xl p-4">
                        <p class="text-[11px] uppercase tracking-wider text-sky-200 font-bold">Perjalanan Selesai</p>
                        <p class="text-3xl font-extrabold mt-1" id="pub-stat-completed">0</p>
                        <p class="text-xs text-sky-200/80 mt-1">Transaksi sukses</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ALUR SINGKAT -->
        <section class="max-w-7xl mx-auto w-full px-4 sm:px-6 -mt-6 relative z-10">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-extrabold shrink-0">1</div>
                    <div>
                        <p class="text-sm font-extrabold text-slate-900">Cek Armada Live</p>
                        <p class="text-xs text-slate-500 mt-0.5">Pantau unit ready, spesifikasi, dan harga harian tanpa perlu login.</p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-extrabold shrink-0">2</div>
                    <div>
                        <p class="text-sm font-extrabold text-slate-900">Daftar &amp; Klaim Promo</p>
                        <p class="text-xs text-slate-500 mt-0.5">Dapatkan kartu member digital dan diskon 15% untuk sewa pertama.</p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-extrabold shrink-0">3</div>
                    <div>
                        <p class="text-sm font-extrabold text-slate-900">Verifikasi KTP &amp; SIM</p>
                        <p class="text-xs text-slate-500 mt-0.5">Upload data diri 1x untuk surat perjanjian digital yang sah.</p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-extrabold shrink-0">4</div>
                    <div>
                        <p class="text-sm font-extrabold text-slate-900">Bayar &amp; Ambil Unit</p>
                        <p class="text-xs text-slate-500 mt-0.5">Pilih Cash, QRIS, atau Transfer Bank dengan verifikasi cepat Admin.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- KATALOG ARMADA PUBLIK -->
        <section id="public-catalog-section" class="max-w-7xl mx-auto w-full px-4 sm:px-6 py-10 flex-1 space-y-6">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div>
                    <span class="text-xs font-extrabold uppercase tracking-wider text-blue-600">Katalog Armada Publik</span>
                    <h3 class="text-2xl font-extrabold text-slate-900 mt-0.5">Pilih Mobil Sesuai Kebutuhan Anda</h3>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">Klik tombol sewa pada mobil pilihan Anda untuk langsung masuk dan melanjutkan pemesanan.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                        <input type="text" id="public-search-input" oninput="App.renderPublicDashboard()" placeholder="Cari mobil / transmisi..." class="pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm w-48 sm:w-56 focus:outline-none focus:border-blue-500">
                    </div>
                    <select id="public-category-filter" onchange="App.renderPublicDashboard()" class="px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-700">
                        <option value="all">Semua Kategori</option>
                    </select>
                    <select id="public-status-filter" onchange="App.renderPublicDashboard()" class="px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-700">
                        <option value="all">Semua Status</option>
                        <option value="ready">Ready Saja</option>
                        <option value="rented">Sedang Dirental</option>
                    </select>
                </div>
            </div>

            <div id="public-car-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6"></div>
        </section>

        <!-- FOOTER PUBLIK -->
        <footer class="bg-white border-t border-slate-200 py-6 px-4 sm:px-6 mt-auto">
            <div class="max-w-7xl mx-auto flex flex-wrap justify-between items-center gap-4 text-xs text-slate-500">
                <p><strong class="text-slate-800">Nusantara Drive</strong> — Sistem Rental Mobil Full-Stack.</p>
                <div class="flex items-center gap-4">
                    <button onclick="App.showAuthView('login')" class="hover:text-blue-600 font-semibold">Masuk Akun</button>
                    <button onclick="App.showAuthView('register')" class="hover:text-blue-600 font-semibold">Daftar Member</button>
                    <button onclick="App.showForgotView()" class="hover:text-blue-600 font-semibold">Lupa Kata Sandi (OTP Gmail)</button>
                </div>
            </div>
        </footer>
    </div>

    <!-- AUTH VIEW (LOGIN & REGISTRASI) -->
    <section id="auth-view" class="hidden min-h-screen flex items-center justify-center p-4 bg-slate-900">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl p-8 space-y-5">
            <div class="flex items-center justify-between">
                <button type="button" onclick="App.showPublicDashboard()" class="text-xs font-bold text-slate-500 hover:text-blue-600 flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
                </button>
                <span class="text-[11px] font-bold text-blue-600 bg-blue-50 px-2.5 py-1 rounded-full">Nusantara Drive</span>
            </div>

            <div class="text-center">
                <h2 class="text-2xl font-extrabold text-slate-900">Nusantara Drive</h2>
                <p class="text-xs text-slate-500 mt-1" id="auth-subtitle">Masuk atau daftar akun sebelum melakukan penyewaan mobil</p>
            </div>

            <div id="auth-pending-notice" class="hidden bg-blue-50 border border-blue-200 text-blue-800 rounded-2xl p-3 text-xs font-semibold text-center"></div>

            <div class="grid grid-cols-2 bg-slate-100 p-1 rounded-xl gap-1">
                <button id="tab-login" onclick="App.switchTab('login')" class="py-2 text-xs sm:text-sm font-bold rounded-lg bg-white text-blue-600 shadow-sm">Masuk</button>
                <button id="tab-register" onclick="App.switchTab('register')" class="py-2 text-xs sm:text-sm font-bold rounded-lg text-slate-500">Registrasi</button>
            </div>

            <form id="form-login" onsubmit="App.login(event)" class="space-y-4">
                <div>
                    <label class="text-xs font-bold text-slate-500 block mb-1">Email Akun</label>
                    <input type="email" id="login-email" required placeholder="Email (contoh: nama@gmail.com)" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <label class="text-xs font-bold text-slate-500">Kata Sandi</label>
                        <button type="button" onclick="App.showForgotView()" class="text-xs font-bold text-blue-600 hover:underline">Lupa Kata Sandi?</button>
                    </div>
                    <input type="password" id="login-password" required placeholder="Masukkan kata sandi" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm">
                </div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl transition">Masuk Aplikasi</button>
            </form>

            <form id="form-register" onsubmit="App.register(event)" class="hidden space-y-3.5">
                <input type="text" id="reg-name" required placeholder="Nama Lengkap" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm">
                <input type="tel" id="reg-phone" required placeholder="Nomor WhatsApp" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm">
                <input type="email" id="reg-email" required placeholder="Email Aktif (disarankan Gmail untuk fitur OTP)" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm">
                <input type="password" id="reg-password" required minlength="6" placeholder="Buat Kata Sandi (minimal 6 karakter)" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm">
                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 rounded-xl transition">Daftar &amp; Buat Kartu Member</button>
            </form>
        </div>
    </section>

    <!-- MENU TERPISAH: LUPA KATA SANDI (OTP GMAIL) -->
    <section id="forgot-view" class="hidden min-h-screen flex items-center justify-center p-4 bg-slate-900">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl p-8 space-y-5">
            <div class="flex items-center justify-between">
                <button type="button" onclick="App.showAuthView('login')" class="text-xs font-bold text-slate-500 hover:text-blue-600 flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Login
                </button>
                <button type="button" onclick="App.showPublicDashboard()" class="text-[11px] font-bold text-slate-500 hover:text-blue-600 bg-slate-100 px-2.5 py-1 rounded-full transition">
                    Dashboard
                </button>
            </div>

            <div class="text-center space-y-1">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-2 border border-amber-200">
                    <i class="fa-solid fa-key text-xl"></i>
                </div>
                <h2 class="text-2xl font-extrabold text-slate-900">Lupa Kata Sandi</h2>
                <p class="text-xs text-slate-500">Reset kata sandi akun menggunakan kode OTP ke Gmail terdaftar</p>
            </div>

            <div id="forgot-notice" class="hidden bg-blue-50 border border-blue-200 text-blue-800 rounded-2xl p-3 text-xs font-semibold text-center"></div>

            <!-- PANEL LUPA SANDI OTP GMAIL -->
            <div id="forgot-panel" class="space-y-4">
                <div class="flex items-center justify-between text-[11px] font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    <span id="forgot-step-badge-1" class="text-blue-600">1. Email Gmail</span>
                    <span class="text-slate-300">→</span>
                    <span id="forgot-step-badge-2" class="text-slate-400">2. Kode OTP</span>
                    <span class="text-slate-300">→</span>
                    <span id="forgot-step-badge-3" class="text-slate-400">3. Sandi Baru</span>
                </div>

                <div id="forgot-feedback" class="hidden rounded-xl p-3 text-xs font-semibold"></div>

                <!-- STEP 1: KIRIM OTP KE GMAIL -->
                <form id="form-forgot-request" onsubmit="App.requestPasswordOtp(event)" class="space-y-3.5">
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Masukkan alamat <strong>Gmail</strong> yang terdaftar pada akun Anda. Sistem akan mengirimkan kode OTP 6 digit untuk mereset kata sandi.
                    </p>
                    <div>
                        <label class="text-xs font-bold text-slate-500 block mb-1">Email Terdaftar</label>
                        <input type="email" id="forgot-email" required placeholder="contoh@gmail.com" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm">
                    </div>
                    <button type="submit" id="btn-forgot-send" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl transition">
                        <i class="fa-solid fa-paper-plane mr-1.5"></i> Kirim Kode OTP ke Gmail
                    </button>
                </form>

                <!-- STEP 2: VERIFIKASI OTP 6 DIGIT -->
                <form id="form-forgot-verify" onsubmit="App.verifyPasswordOtp(event)" class="hidden space-y-3.5">
                    <div class="bg-blue-50 border border-blue-100 rounded-xl p-3 text-xs text-blue-900">
                        Kode OTP telah dikirim ke <strong id="forgot-target-email" class="font-mono"></strong>. Periksa kotak masuk atau folder Spam Gmail Anda.
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500 block mb-1">Kode OTP (6 Digit)</label>
                        <input type="text" id="forgot-otp" required maxlength="6" inputmode="numeric" pattern="\d{6}" placeholder="000000" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-center font-mono text-xl font-extrabold tracking-[0.4em]">
                    </div>
                    <button type="submit" id="btn-forgot-verify" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl transition">
                        <i class="fa-solid fa-shield-check mr-1.5"></i> Verifikasi Kode OTP
                    </button>
                    <div class="flex items-center justify-between text-xs pt-1">
                        <button type="button" onclick="App.resetForgotFlow()" class="text-slate-500 hover:text-slate-800 font-semibold">
                            <i class="fa-solid fa-pen mr-1"></i> Ganti Email
                        </button>
                        <button type="button" id="btn-forgot-resend" onclick="App.resendPasswordOtp()" class="text-blue-600 hover:underline font-bold disabled:text-slate-400 disabled:no-underline">
                            Kirim Ulang OTP
                        </button>
                    </div>
                </form>

                <!-- STEP 3: BUAT KATA SANDI BARU -->
                <form id="form-forgot-reset" onsubmit="App.resetPasswordWithOtp(event)" class="hidden space-y-3.5">
                    <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3 text-xs text-emerald-800 font-semibold">
                        <i class="fa-solid fa-circle-check mr-1"></i> OTP terverifikasi! Silakan buat kata sandi baru Anda.
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500 block mb-1">Kata Sandi Baru (Minimal 6 Karakter)</label>
                        <input type="password" id="forgot-new-password" required minlength="6" placeholder="Masukkan kata sandi baru" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500 block mb-1">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" id="forgot-confirm-password" required minlength="6" placeholder="Ketik ulang kata sandi baru" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm">
                    </div>
                    <button type="submit" id="btn-forgot-save" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 rounded-xl transition">
                        <i class="fa-solid fa-key mr-1.5"></i> Simpan Kata Sandi Baru
                    </button>
                </form>
            </div>

            <div class="border-t border-slate-100 pt-4 text-center text-xs text-slate-500">
                Sudah ingat kata sandi?
                <button type="button" onclick="App.showAuthView('login')" class="text-blue-600 font-bold hover:underline ml-1">Masuk di sini</button>
            </div>
        </div>
    </section>

    <!-- USER VIEW -->
    <main id="user-view" class="hidden max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <!-- Pemberitahuan Status Pesanan & Pembayaran -->
        <div id="user-notifications" class="hidden space-y-3"></div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kartu Member Digital -->
            <div class="member-card-bg text-white rounded-3xl p-6 shadow-xl flex flex-col justify-between min-h-[200px]">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-xs uppercase tracking-widest text-sky-300 font-bold">Kartu Member Digital</span>
                        <h3 class="text-xl font-extrabold" id="card-member-name"></h3>
                    </div>
                    <i class="fa-solid fa-crown text-amber-400 text-2xl"></i>
                </div>
                <div class="my-3">
                    <p class="text-xs text-sky-200">ID Member</p>
                    <p class="font-mono text-lg font-bold" id="card-member-id"></p>
                </div>
                <div class="flex justify-between items-center pt-3 border-t border-white/15">
                    <div>
                        <p class="text-[11px] text-sky-200">Promo Pengguna Baru (1x Pakai)</p>
                        <p class="text-xs font-bold" id="card-promo-status"></p>
                    </div>
                    <button id="btn-claim-promo" onclick="App.claimPromo()"></button>
                </div>
            </div>

            <!-- Status Sewa User -->
            <div class="lg:col-span-2 bg-white rounded-3xl p-6 border border-slate-200">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-bold text-lg text-slate-900">Riwayat & Status Penyewaan</h3>
                    <span class="text-xs bg-blue-50 text-blue-700 font-bold px-3 py-1 rounded-full" id="user-active-count"></span>
                </div>
                <div id="user-rentals-list" class="space-y-3 max-h-[260px] overflow-y-auto pr-1"></div>
            </div>
        </div>

        <!-- Kelengkapan Data Diri (KTP & SIM) -->
        <div id="user-docs-card" class="bg-white rounded-3xl p-6 border border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h3 class="font-extrabold text-base sm:text-lg text-slate-900">
                        <i class="fa-solid fa-id-card text-blue-600 mr-1.5"></i> Pelengkapan Data Penyewa (KTP & SIM)
                    </h3>
                    <span id="user-docs-badge" class="text-xs font-extrabold px-3 py-1 rounded-full"></span>
                </div>
                <p id="user-docs-summary" class="text-xs text-slate-500 leading-relaxed"></p>
                <div id="user-docs-thumbs" class="hidden flex flex-wrap items-center gap-3 pt-1"></div>
            </div>
            <div class="shrink-0">
                <button id="btn-open-docs" onclick="App.openDocsModal()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm px-5 py-3 rounded-xl shadow transition">
                    <i class="fa-solid fa-file-circle-check mr-1.5"></i> Lengkapi Data KTP & SIM
                </button>
            </div>
        </div>

        <div>
            <h2 class="text-2xl font-extrabold text-slate-900 mb-4">Katalog Armada Ready & Terpakai</h2>
            <div id="user-car-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6"></div>
        </div>
    </main>

    <!-- ADMIN VIEW -->
    <main id="admin-view" class="hidden max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200">
                <p class="text-xs font-bold text-slate-400">TOTAL ARMADA</p>
                <p class="text-3xl font-extrabold mt-1" id="stat-total">0</p>
            </div>
            <div class="bg-emerald-50 p-5 rounded-2xl border border-emerald-200">
                <p class="text-xs font-bold text-emerald-700">UNIT READY</p>
                <p class="text-3xl font-extrabold text-emerald-700 mt-1" id="stat-ready">0</p>
            </div>
            <div class="bg-rose-50 p-5 rounded-2xl border border-rose-200">
                <p class="text-xs font-bold text-rose-700">SEDANG DIRENTAL</p>
                <p class="text-3xl font-extrabold text-rose-700 mt-1" id="stat-rented">0</p>
            </div>
            <div class="bg-blue-50 p-5 rounded-2xl border border-blue-200">
                <p class="text-xs font-bold text-blue-700">PENDAPATAN</p>
                <p class="text-2xl font-extrabold text-blue-700 mt-1" id="stat-revenue">Rp 0</p>
            </div>
        </div>

        <!-- Pengaturan Persentase Denda Keterlambatan -->
        <div class="bg-amber-50/70 rounded-3xl p-5 border border-amber-200 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900">
                    <i class="fa-solid fa-clock-rotate-left text-amber-600 mr-1.5"></i> Pengaturan Denda Keterlambatan Pengembalian
                </h2>
                <p class="text-xs text-slate-600 mt-0.5">Jika penyewa mengembalikan mobil melewati batas waktu sewa, denda dihitung otomatis per hari keterlambatan sesuai persentase dari total biaya sewa.</p>
            </div>
            <form onsubmit="App.saveLateFeeSetting(event)" class="flex items-center gap-2">
                <div class="flex items-center bg-white border border-amber-300 rounded-xl px-3 py-2">
                    <input type="number" id="admin-late-fee-percent" min="0" max="1000" step="0.5" value="10" class="w-20 font-extrabold text-sm text-slate-900 focus:outline-none">
                    <span class="text-xs font-bold text-slate-500">% / hari</span>
                </div>
                <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-xl shadow transition">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Denda
                </button>
            </form>
        </div>

        <!-- Pengaturan SMTP Gmail untuk OTP Lupa Sandi -->
        <div class="bg-blue-50/70 rounded-3xl p-5 border border-blue-200 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-900">
                        <i class="fa-solid fa-envelope-circle-check text-blue-600 mr-1.5"></i> Pengaturan SMTP Gmail (OTP Lupa Sandi)
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Hubungkan akun Gmail dengan <strong>Google App Password (16 digit)</strong> agar menu Lupa Sandi dapat mengirim kode OTP ke Gmail pengguna secara otomatis.
                    </p>
                </div>
                <span id="admin-smtp-status" class="text-xs font-extrabold px-3 py-1 rounded-full bg-slate-200 text-slate-700">Belum Dikonfigurasi</span>
            </div>
            <form onsubmit="App.saveSmtpSettings(event)" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="text-[11px] font-bold text-slate-600 block mb-1">Email Gmail Pengirim</label>
                    <input type="email" id="admin-smtp-email" required value="maulanasulthontijan@gmail.com" placeholder="maulanasulthontijan@gmail.com" class="w-full px-3.5 py-2.5 rounded-xl border border-blue-200 bg-white text-xs sm:text-sm">
                </div>
                <div>
                    <label class="text-[11px] font-bold text-slate-600 block mb-1">Nama Pengirim</label>
                    <input type="text" id="admin-smtp-from-name" required value="Nusantara Drive" placeholder="Nusantara Drive" class="w-full px-3.5 py-2.5 rounded-xl border border-blue-200 bg-white text-xs sm:text-sm">
                </div>
                <div>
                    <label class="text-[11px] font-bold text-slate-600 block mb-1">Google App Password (16 Digit)</label>
                    <input type="password" id="admin-smtp-app-password" placeholder="xxxx xxxx xxxx xxxx (kosongkan jika tidak diubah)" class="w-full px-3.5 py-2.5 rounded-xl border border-blue-200 bg-white text-xs sm:text-sm font-mono">
                </div>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-xl shadow transition">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan SMTP
                </button>
            </form>
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-blue-200/70">
                <p class="text-[11px] text-slate-600">
                    Tips: Aktifkan <em>2-Step Verification</em> di Akun Google → buat <em>App Password</em> (Mail) → tempelkan 16 digit sandi tersebut di atas.
                </p>
                <div class="flex items-center gap-2">
                    <input type="email" id="admin-smtp-test-email" placeholder="maulanasulthontijan@gmail.com" class="px-3 py-1.5 rounded-xl border border-blue-200 bg-white text-xs w-48 sm:w-56">
                    <button type="button" onclick="App.testSmtpSettings()" class="bg-white hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-300 text-xs font-bold px-3.5 py-1.5 rounded-xl transition">
                        <i class="fa-solid fa-paper-plane mr-1"></i> Tes Kirim OTP
                    </button>
                </div>
            </div>
        </div>

        <!-- Tabel CRUD Armada & Atur Harga -->
        <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex flex-wrap justify-between items-center gap-4">
                <div>
                    <h2 class="text-lg font-extrabold">Manajemen Armada (Tambah, Edit Info, Deskripsi/Foto, Hapus & Harga)</h2>
                    <p class="text-xs text-slate-500">Perubahan unit, deskripsi, foto, dan harga langsung tersinkronisasi dengan katalog User.</p>
                </div>
                <button onclick="App.openAddCarModal()" class="bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-xl shadow transition">
                    <i class="fa-solid fa-plus mr-1"></i> Tambah Unit Mobil
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="py-3 px-6">Mobil</th>
                            <th class="py-3 px-6">Deskripsi</th>
                            <th class="py-3 px-6">Status</th>
                            <th class="py-3 px-6">Harga / Hari (Rp)</th>
                            <th class="py-3 px-6 text-right">Aksi CRUD</th>
                        </tr>
                    </thead>
                    <tbody id="admin-cars-table" class="divide-y divide-slate-100 text-sm"></tbody>
                </table>
            </div>
        </div>

        <!-- Tabel Log Keluar Masuk Otomatis -->
        <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden">
            <div class="p-6 border-b border-slate-100">
                <h2 class="text-lg font-extrabold">Log Otomatis Keluar - Masuk Armada</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="py-3 px-6">ID</th>
                            <th class="py-3 px-6">Penyewa</th>
                            <th class="py-3 px-6">Unit</th>
                            <th class="py-3 px-6">Waktu Keluar</th>
                            <th class="py-3 px-6">Waktu Masuk</th>
                            <th class="py-3 px-6">Bayar</th>
                            <th class="py-3 px-6 text-right">Kontrol</th>
                        </tr>
                    </thead>
                    <tbody id="admin-logs-table" class="divide-y divide-slate-100 text-sm"></tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- MODAL CHECKOUT RENTAL -->
    <div id="rental-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-2xl rounded-3xl p-6 space-y-4 max-h-[92vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-lg font-extrabold">Konfirmasi Penyewaan & Perjanjian</h3>
                <button onclick="App.closeModal()" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form onsubmit="App.submitRental(event)" class="space-y-4">
                <input type="hidden" id="modal-car-id">
                <div class="bg-slate-50 p-4 rounded-2xl flex justify-between items-center">
                    <div>
                        <p class="text-xs text-slate-500">Armada</p>
                        <h4 class="font-extrabold" id="modal-car-name"></h4>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-slate-500">Harga/Hari</p>
                        <p class="font-extrabold text-blue-600" id="modal-car-price"></p>
                    </div>
                </div>
                <p id="modal-car-description" class="hidden text-xs text-slate-600 bg-slate-50 px-4 py-2.5 rounded-xl border border-slate-100 leading-relaxed whitespace-pre-line"></p>
                <div id="modal-docs-summary" class="bg-emerald-50 border border-emerald-200 rounded-2xl p-3.5 flex flex-wrap justify-between items-center gap-2 text-xs"></div>
                <div>
                    <label class="text-xs font-bold text-slate-500">Durasi Sewa (Hari)</label>
                    <input type="number" id="modal-days" min="1" value="1" oninput="App.calcTotal()" class="w-full px-4 py-2 rounded-xl border font-bold">
                </div>
                <div class="flex justify-between items-center bg-amber-50 p-3 rounded-xl border border-amber-200">
                    <label class="text-xs font-bold text-amber-900 flex items-center gap-2">
                        <input type="checkbox" id="modal-use-promo" onchange="App.calcTotal()"> Pakai Diskon Member 15%
                    </label>
                    <span id="modal-promo-badge" class="text-[11px] font-bold px-2 py-0.5 rounded bg-amber-200"></span>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <label class="cursor-pointer"><input type="radio" name="payment_method" value="Cash" checked onchange="App.togglePayment()" class="peer hidden">
                        <div class="border-2 peer-checked:border-blue-600 p-3 rounded-xl text-center text-xs font-bold">Cash / Tunai</div>
                    </label>
                    <label class="cursor-pointer"><input type="radio" name="payment_method" value="QRIS" onchange="App.togglePayment()" class="peer hidden">
                        <div class="border-2 peer-checked:border-blue-600 p-3 rounded-xl text-center text-xs font-bold">QRIS</div>
                    </label>
                    <label class="cursor-pointer"><input type="radio" name="payment_method" value="Transfer" onchange="App.togglePayment()" class="peer hidden">
                        <div class="border-2 peer-checked:border-blue-600 p-3 rounded-xl text-center text-xs font-bold">Transfer Bank</div>
                    </label>
                </div>
                <div id="qris-box" class="hidden text-center bg-slate-50 p-3 rounded-2xl border">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=NUSANTARA-DRIVE-QRIS" class="w-28 h-28 mx-auto">
                    <p class="text-[11px] text-slate-600 mt-1.5 font-semibold">Scan QRIS lalu unggah bukti pembayaran pada langkah berikutnya.</p>
                </div>
                <div id="transfer-box" class="hidden bg-slate-50 p-3.5 rounded-2xl border text-xs space-y-1">
                    <p class="font-extrabold text-slate-800"><i class="fa-solid fa-building-columns text-blue-600 mr-1"></i> Rekening Transfer Nusantara Drive</p>
                    <p class="text-slate-600">Bank BCA: <strong class="font-mono text-slate-900">8830-1122-4455</strong> a.n. PT Nusantara Drive</p>
                    <p class="text-slate-600">Bank BRI: <strong class="font-mono text-slate-900">0122-0100-5588-309</strong> a.n. PT Nusantara Drive</p>
                    <p class="text-[11px] text-blue-700 font-semibold pt-1">Setelah transfer, sistem akan meminta Anda mengunggah bukti pembayaran untuk diverifikasi Admin.</p>
                </div>

                <!-- SURAT PERJANJIAN PEMINJAMAN -->
                <div class="border border-slate-200 rounded-2xl overflow-hidden">
                    <div class="bg-slate-900 text-white px-4 py-2.5 flex justify-between items-center">
                        <span class="text-xs font-extrabold uppercase tracking-wider"><i class="fa-solid fa-file-signature mr-1.5 text-amber-400"></i> Surat Perjanjian Peminjaman Kendaraan</span>
                        <span class="text-[11px] text-slate-300">Wajib Disetujui</span>
                    </div>
                    <div id="rental-agreement-preview" class="p-4 bg-slate-50 text-xs text-slate-700 space-y-2 max-h-44 overflow-y-auto leading-relaxed"></div>
                    <label class="flex items-start gap-2.5 p-3.5 bg-blue-50 border-t border-blue-100 cursor-pointer">
                        <input type="checkbox" id="modal-agree-terms" required class="mt-0.5 rounded border-slate-300 text-blue-600">
                        <span class="text-xs font-bold text-slate-800">Saya telah membaca, memahami, dan menyetujui seluruh isi Surat Perjanjian Peminjaman Kendaraan di atas dengan data KTP &amp; SIM saya yang sebenar-benarnya.</span>
                    </label>
                </div>

                <div class="flex justify-between items-center border-t pt-3">
                    <div>
                        <p class="text-xs text-slate-500">Total Bayar</p>
                        <p class="text-xs text-emerald-600 font-bold" id="modal-discount-note"></p>
                    </div>
                    <p class="text-2xl font-extrabold" id="modal-total-price"></p>
                </div>
                <button type="submit" id="btn-submit-rental" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl">Setujui Perjanjian &amp; Ajukan Penyewaan</button>
            </form>
        </div>
    </div>

    <!-- MODAL TAMBAH ARMADA MOBIL (ADMIN) -->
    <div id="add-car-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-3xl p-6 space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-lg font-extrabold">Tambah Unit Mobil Baru</h3>
                <button onclick="App.closeAddCarModal()" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form id="form-add-car" onsubmit="App.submitAddCar(event)" class="space-y-3.5">
                <div>
                    <label class="text-xs font-bold text-slate-500">Nama Mobil</label>
                    <input type="text" id="add-car-name" required placeholder="Contoh: Mitsubishi Xpander" class="w-full px-4 py-2.5 rounded-xl border text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-bold text-slate-500">Kategori</label>
                        <input type="text" id="add-car-category" required placeholder="MPV / SUV / Sedan" class="w-full px-4 py-2.5 rounded-xl border text-sm">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500">Transmisi</label>
                        <select id="add-car-transmission" class="w-full px-3 py-2.5 rounded-xl border text-sm bg-white">
                            <option value="Automatic">Automatic</option>
                            <option value="Manual">Manual</option>
                            <option value="Manual / AT">Manual / AT</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-bold text-slate-500">Kapasitas</label>
                        <input type="text" id="add-car-seats" required value="7 Kursi" class="w-full px-4 py-2.5 rounded-xl border text-sm">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500">Harga / Hari (Rp)</label>
                        <input type="number" id="add-car-price" required min="50000" step="25000" placeholder="400000" class="w-full px-4 py-2.5 rounded-xl border text-sm font-bold">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-500">Deskripsi Mobil</label>
                    <textarea id="add-car-description" rows="3" placeholder="Contoh: Kabin luas, AC dingin, irit BBM, cocok untuk perjalanan keluarga..." class="w-full px-4 py-2.5 rounded-xl border text-sm"></textarea>
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-500">Pilih Foto Mobil dari File Explorer (JPG / PNG / WEBP)</label>
                    <input type="file" id="add-car-file" accept="image/png, image/jpeg, image/webp" class="w-full px-3 py-2 rounded-xl border text-sm bg-slate-50 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer">
                </div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl mt-2">Simpan Unit ke Katalog</button>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT KETERANGAN & FOTO MOBIL (ADMIN) -->
    <div id="edit-car-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-3xl p-6 space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-lg font-extrabold"><i class="fa-solid fa-pen-to-square text-amber-500 mr-1.5"></i> Edit Keterangan Mobil</h3>
                <button onclick="App.closeEditCarModal()" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form id="form-edit-car" onsubmit="App.submitEditCar(event)" class="space-y-3.5">
                <input type="hidden" id="edit-car-id">

                <div class="flex items-center gap-3 bg-slate-50 p-2.5 rounded-2xl border border-slate-200">
                    <img id="edit-car-preview" src="" alt="Preview" class="w-20 h-14 object-cover rounded-xl bg-slate-200">
                    <div class="text-xs text-slate-500">
                        <p class="font-bold text-slate-700">Foto Unit Saat Ini</p>
                        <p>Pilih file baru di bawah jika ingin mengganti foto.</p>
                    </div>
                </div>

                <div>
                    <label class="text-xs font-bold text-slate-500">Nama Mobil</label>
                    <input type="text" id="edit-car-name" required class="w-full px-4 py-2.5 rounded-xl border text-sm font-semibold">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-bold text-slate-500">Kategori</label>
                        <input type="text" id="edit-car-category" required class="w-full px-4 py-2.5 rounded-xl border text-sm">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500">Transmisi</label>
                        <select id="edit-car-transmission" class="w-full px-3 py-2.5 rounded-xl border text-sm bg-white">
                            <option value="Automatic">Automatic</option>
                            <option value="Manual">Manual</option>
                            <option value="Manual / AT">Manual / AT</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-bold text-slate-500">Kapasitas</label>
                        <input type="text" id="edit-car-seats" required class="w-full px-4 py-2.5 rounded-xl border text-sm">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500">Harga / Hari (Rp)</label>
                        <input type="number" id="edit-car-price" required min="50000" step="25000" class="w-full px-4 py-2.5 rounded-xl border text-sm font-bold">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-500">Deskripsi Mobil</label>
                    <textarea id="edit-car-description" rows="3" placeholder="Tulis deskripsi singkat mengenai fasilitas & keunggulan mobil..." class="w-full px-4 py-2.5 rounded-xl border text-sm"></textarea>
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-500">Ganti Foto Mobil (Opsional - File Explorer)</label>
                    <input type="file" id="edit-car-file" accept="image/png, image/jpeg, image/webp" class="w-full px-3 py-2 rounded-xl border text-sm bg-slate-50 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-500 file:text-white hover:file:bg-amber-600 cursor-pointer">
                </div>
                <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-white font-bold py-3 rounded-xl mt-2 transition">Simpan Perubahan Unit</button>
            </form>
        </div>
    </div>

    <!-- MODAL PELENGKAPAN DATA KTP & SIM (USER) -->
    <div id="kyc-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-lg rounded-3xl p-6 space-y-4 max-h-[92vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-lg font-extrabold"><i class="fa-solid fa-id-card text-blue-600 mr-1.5"></i> Pelengkapan Data KTP &amp; SIM</h3>
                <button onclick="App.closeDocsModal()" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <p class="text-xs text-slate-500 bg-blue-50 border border-blue-100 rounded-xl p-3">
                Data KTP dan SIM wajib dilengkapi sebelum Anda memesan rental mobil dan akan dicantumkan pada Surat Perjanjian Peminjaman Kendaraan.
            </p>
            <form id="form-user-docs" onsubmit="App.submitDocs(event)" class="space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-bold text-slate-500">Nomor KTP / NIK (16 Digit)</label>
                        <input type="text" id="doc-no-ktp" required maxlength="16" pattern="\d{16}" placeholder="3271000000000001" class="w-full px-4 py-2.5 rounded-xl border text-sm font-mono">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500">Nomor SIM (SIM A)</label>
                        <input type="text" id="doc-no-sim" required minlength="6" placeholder="Contoh: 1234-5678-000123" class="w-full px-4 py-2.5 rounded-xl border text-sm font-mono">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-500">Alamat Lengkap (Sesuai KTP)</label>
                    <textarea id="doc-alamat" required rows="2" placeholder="Jl. Contoh No. 12, Kecamatan, Kota..." class="w-full px-4 py-2.5 rounded-xl border text-sm"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="bg-slate-50 p-3 rounded-2xl border border-slate-200 space-y-2">
                        <label class="text-xs font-bold text-slate-700 block">Foto KTP (JPG / PNG / WEBP)</label>
                        <img id="doc-preview-ktp" src="" alt="Preview KTP" class="hidden w-full h-24 object-cover rounded-xl border bg-white">
                        <input type="file" id="doc-foto-ktp" accept="image/png, image/jpeg, image/webp" onchange="App.previewDocFile('doc-foto-ktp', 'doc-preview-ktp')" class="w-full text-xs file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer">
                    </div>
                    <div class="bg-slate-50 p-3 rounded-2xl border border-slate-200 space-y-2">
                        <label class="text-xs font-bold text-slate-700 block">Foto SIM (JPG / PNG / WEBP)</label>
                        <img id="doc-preview-sim" src="" alt="Preview SIM" class="hidden w-full h-24 object-cover rounded-xl border bg-white">
                        <input type="file" id="doc-foto-sim" accept="image/png, image/jpeg, image/webp" onchange="App.previewDocFile('doc-foto-sim', 'doc-preview-sim')" class="w-full text-xs file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer">
                    </div>
                </div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl transition">Simpan Data KTP &amp; SIM</button>
            </form>
        </div>
    </div>

    <!-- MODAL UPLOAD BUKTI PEMBAYARAN (USER) -->
    <div id="payment-proof-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-lg rounded-3xl p-6 space-y-4 max-h-[92vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-lg font-extrabold"><i class="fa-solid fa-receipt text-blue-600 mr-1.5"></i> Upload Bukti Pembayaran</h3>
                <button onclick="App.closePaymentProofModal()" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <div id="proof-rental-info" class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-xs space-y-1.5"></div>
            <div id="proof-rejection-box" class="hidden bg-rose-50 border border-rose-200 rounded-2xl p-3.5 text-xs text-rose-800 space-y-1"></div>
            <div id="proof-payment-guide" class="bg-blue-50 border border-blue-100 rounded-2xl p-3.5 text-xs text-slate-700"></div>
            <form id="form-payment-proof" onsubmit="App.submitPaymentProof(event)" class="space-y-3.5">
                <input type="hidden" id="proof-rental-id">
                <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200 space-y-2">
                    <label class="text-xs font-bold text-slate-700 block">Pilih Foto Bukti Pembayaran (JPG / PNG / WEBP)</label>
                    <img id="proof-preview-img" src="" alt="Preview Bukti Pembayaran" class="hidden w-full max-h-56 object-contain rounded-xl border bg-white">
                    <input type="file" id="proof-file-input" required accept="image/png, image/jpeg, image/webp" onchange="App.previewDocFile('proof-file-input', 'proof-preview-img')" class="w-full text-xs file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer">
                </div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl transition">Kirim Bukti Pembayaran ke Admin</button>
            </form>
        </div>
    </div>

    <!-- MODAL VERIFIKASI PEMBAYARAN ADMIN (ACC / TOLAK) -->
    <div id="admin-verify-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-lg rounded-3xl p-6 space-y-4 max-h-[92vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-lg font-extrabold"><i class="fa-solid fa-magnifying-glass-dollar text-blue-600 mr-1.5"></i> Verifikasi Pembayaran &amp; Pesanan</h3>
                <button onclick="App.closeAdminVerifyModal()" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <input type="hidden" id="verify-rental-id">
            <div id="verify-rental-details" class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-xs space-y-1.5"></div>
            <div id="verify-proof-box" class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200 space-y-2"></div>
            <div class="space-y-2 border-t pt-3">
                <label class="text-xs font-bold text-slate-600 block">Alasan Penolakan (Wajib diisi jika menolak pembayaran)</label>
                <textarea id="verify-reject-reason" rows="2" placeholder="Contoh: Nominal transfer tidak sesuai / bukti pembayaran buram atau tidak valid..." class="w-full px-3.5 py-2 rounded-xl border text-xs"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-3 pt-1">
                <button type="button" onclick="App.submitAdminVerify('reject')" class="bg-rose-600 hover:bg-rose-700 text-white font-bold py-2.5 rounded-xl text-xs sm:text-sm transition">
                    <i class="fa-solid fa-circle-xmark mr-1"></i> Tolak Pembayaran
                </button>
                <button type="button" onclick="App.submitAdminVerify('approve')" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-xl text-xs sm:text-sm transition">
                    <i class="fa-solid fa-circle-check mr-1"></i> ACC &amp; Konfirmasi Rental
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL KONFIRMASI PENGEMBALIAN & DENDA KETERLAMBATAN (ADMIN) -->
    <div id="admin-return-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-lg rounded-3xl p-6 space-y-4 max-h-[92vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-lg font-extrabold"><i class="fa-solid fa-car-side text-emerald-600 mr-1.5"></i> Verifikasi Pengembalian &amp; Denda</h3>
                <button onclick="App.closeAdminReturnModal()" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <input type="hidden" id="return-rental-id">
            <div id="return-rental-details" class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-xs space-y-1.5"></div>
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 space-y-2.5 text-xs">
                <div class="flex justify-between items-center gap-3">
                    <label class="font-bold text-amber-900">Persentase Denda Keterlambatan (% / hari)</label>
                    <input type="number" id="return-late-fee-percent" min="0" max="1000" step="0.5" oninput="App.recalcReturnFine()" class="w-24 px-3 py-1.5 rounded-lg border border-amber-300 bg-white font-extrabold text-right">
                </div>
                <div id="return-fine-summary" class="text-slate-700 leading-relaxed"></div>
            </div>
            <button type="button" onclick="App.confirmAdminReturn()" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 rounded-xl transition">
                <i class="fa-solid fa-check-double mr-1"></i> Konfirmasi Mobil Masuk Garasi
            </button>
        </div>
    </div>

    <!-- MODAL SURAT PERJANJIAN PEMINJAMAN (CETAK / DETAIL) -->
    <div id="agreement-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-2xl rounded-3xl p-6 space-y-4 max-h-[92vh] overflow-y-auto shadow-2xl">
            <div class="no-print flex justify-between items-center border-b pb-3">
                <h3 class="text-lg font-extrabold"><i class="fa-solid fa-file-contract text-blue-600 mr-1.5"></i> Surat Perjanjian Peminjaman Kendaraan</h3>
                <div class="flex items-center gap-2">
                    <button onclick="App.printAgreement()" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl transition">
                        <i class="fa-solid fa-print mr-1"></i> Cetak / Simpan PDF
                    </button>
                    <button onclick="App.closeAgreementModal()" class="text-slate-400 hover:text-slate-700 px-1"><i class="fa-solid fa-xmark text-xl"></i></button>
                </div>
            </div>
            <div id="agreement-printable" class="space-y-4 text-xs sm:text-sm text-slate-800 leading-relaxed"></div>
        </div>
    </div>

    <!-- MODAL PENGATURAN GANTI PASSWORD (ADMIN & USER) -->
    <div id="password-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-3xl p-6 space-y-4">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-lg font-extrabold"><i class="fa-solid fa-shield-halved text-blue-600 mr-1.5"></i> Pengaturan Password</h3>
                <button onclick="App.closePasswordModal()" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form id="form-change-password" onsubmit="App.submitChangePassword(event)" class="space-y-3.5">
                <div>
                    <label class="text-xs font-bold text-slate-500">Password Saat Ini (Lama)</label>
                    <input type="password" id="old-password" required placeholder="Masukkan password lama" class="w-full px-4 py-2.5 rounded-xl border text-sm">
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-500">Password Baru (Minimal 6 Karakter)</label>
                    <input type="password" id="new-password" required minlength="6" placeholder="Masukkan password baru" class="w-full px-4 py-2.5 rounded-xl border text-sm">
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-500">Ulangi Password Baru</label>
                    <input type="password" id="confirm-password" required minlength="6" placeholder="Ketik ulang password baru" class="w-full px-4 py-2.5 rounded-xl border text-sm">
                </div>
                <button type="submit" class="w-full bg-slate-900 hover:bg-blue-600 text-white font-bold py-3 rounded-xl transition">Simpan Password Baru</button>
                <div class="text-center pt-1">
                    <button type="button" onclick="App.goToForgotFromModal()" class="text-xs font-bold text-blue-600 hover:underline">
                        Lupa password lama? Reset via OTP Gmail
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>

</html>