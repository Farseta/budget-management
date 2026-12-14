<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spark Family Finance - Kelola Keuangan Keluarga & Pribadi dalam Satu Dasbor</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('assets/images/favicon.ico') }}">

    <!-- Local Third-Party Libraries (100% Offline Compatible) -->
    <link rel="stylesheet" href="{{ asset('assets/libs/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/libs/bootstrap-icons/bootstrap-icons.css') }}">


    <!-- Custom Landing Page Stylesheet -->
    <link rel="stylesheet" href="{{ asset('assets/css/landing.css') }}">
</head>

<body>

    <!-- START: Navbar -->
    <nav class="navbar navbar-expand-lg landing-navbar sticky-top">
        <div class="container">
            <a class="brand-logo" href="{{ url('/') }}">
                <span class="brand-logo-icon"><i class="bi bi-asterisk"></i></span>
                <span>Spark Family Finance</span>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse"
                data-bs-target="#landingNav" aria-controls="landingNav" aria-expanded="false"
                aria-label="Toggle navigation">
                <i class="bi bi-list fs-2"></i>
            </button>

            <div class="collapse navbar-collapse" id="landingNav">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#fungsi">Fungsi</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#fitur">Fitur Unggulan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#cara-kerja">Cara Kerja</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#keunggulan">Keunggulan</a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    @auth
                        <a href="{{ Route::has('dashboard') ? route('dashboard') : url('/dashboard') }}"
                            class="btn btn-lime">
                            <i class="bi bi-grid-fill me-1"></i> Buka Dashboard
                        </a>
                    @else
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="btn btn-outline-custom">Masuk</a>
                        @endif
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="btn btn-lime">Mulai Gratis</a>
                        @endif
                    @endauth
                </div>
            </div>
        </div>
    </nav>
    <!-- END: Navbar -->

    <!-- START: Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="hero-badge">
                        <i class="bi bi-stars"></i>
                        <span>Aplikasi Manajemen Keuangan Keluarga &amp; Pribadi</span>
                    </div>
                    <h1 class="hero-title mb-3">
                        Pantau Arus Kas &amp; Anggaran Keluarga dalam <span class="hero-highlight">Satu Dasbor</span>
                    </h1>
                    <p class="text-secondary fs-5 mb-4" style="line-height: 1.65;">
                        Catat pemasukan, pengeluaran, transfer antar dompet, dan target bulanan bersama anggota
                        keluarga—lengkap dengan kontrol peran dan audit log otomatis.
                    </p>

                    <div class="d-flex flex-wrap gap-3 mb-5">
                        @auth
                            <a href="{{ Route::has('dashboard') ? route('dashboard') : url('/dashboard') }}"
                                class="btn btn-lime btn-lg">
                                Mulai Sekarang <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        @else
                            <a href="{{ Route::has('register') ? route('register') : url('/register') }}"
                                class="btn btn-lime btn-lg">
                                Mulai Sekarang <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        @endauth
                        <a href="#fitur" class="btn btn-outline-custom btn-lg">
                            Pelajari Fitur
                        </a>
                    </div>


                </div>

                <div class="col-lg-6">
                    <div class="feature-block-img">
                        <img src="{{ asset('assets/images/landing/hero-family.jpeg') }}"
                            onerror="this.src='https://raw.githubusercontent.com/twbs/icons/main/icons/people-fill.svg'"
                            alt="Ilustrasi Keluarga Spark Family Finance" class="img-fluid w-100 rounded-3">
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- END: Hero Section -->

    <!-- START: Fungsi Utama / Solusi Keuangan -->
    <section id="fungsi" class="py-5 bg-white border-top">
        <div class="container py-4">
            <div class="text-center mx-auto mb-5" style="max-width: 680px;">
                <span class="section-tag">Fungsi Utama</span>
                <h2 class="fw-bold" style="color: var(--forest-dark);">Solusi Keuangan Rumah Tangga</h2>
                <p class="text-secondary">
                    Dirancang untuk transparansi dan disiplin finansial keluarga, menghilangkan pencatatan manual yang
                    berantakan.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-card-icon"><i class="bi bi-wallet2"></i></div>
                        <h5 class="fw-bold">Multi-Dompet Terpadu</h5>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;">
                            Satukan saldo rekening bank, e-wallet, dan kas tunai dalam satu tempat tanpa pusing
                            menghitung manual.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-card-icon"><i class="bi bi-bullseye"></i></div>
                        <h5 class="fw-bold">Batas Anggaran Bulanan</h5>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;">
                            Atur batas maksimal belanja per kategori dengan progress bar otomatis untuk mencegah
                            pengeluaran berlebih.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-card-icon"><i class="bi bi-shield-check"></i></div>
                        <h5 class="fw-bold">Audit Trail Otomatis</h5>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;">
                            Setiap penambahan, perubahan, dan penghapusan data tercatat dengan nama pelaku untuk
                            transparansi penuh.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- END: Fungsi Utama -->

    <!-- START: Fitur Unggulan -->
    <section id="fitur" class="py-5" style="background-color: var(--bg-soft);">
        <div class="container py-4">
            <div class="text-center mx-auto mb-5" style="max-width: 680px;">
                <span class="section-tag">Fitur Unggulan</span>
                <h2 class="fw-bold" style="color: var(--forest-dark);">Satu Aplikasi untuk Segala Kebutuhan Keuangan
                </h2>
            </div>

            <!-- Fitur 1: Multi-Dompet & Dana Darurat -->
            <div class="row align-items-center g-5 mb-5 pb-4">
                <div class="col-lg-6">
                    <div class="feature-block-img">
                        <img src="{{ asset('assets/images/landing/feature-wallets.jpeg') }}"
                            onerror="this.src='https://raw.githubusercontent.com/twbs/icons/main/icons/credit-card-2-front.svg'"
                            alt="Multi Dompet & Dana Darurat" class="img-fluid w-100 rounded-3">
                    </div>
                </div>
                <div class="col-lg-6">
                    <span
                        class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill mb-2">
                        Accounts &amp; Transfers
                    </span>
                    <h3 class="fw-bold mb-3" style="color: var(--forest-dark);">Kelola Dompet &amp; Dana Darurat</h3>
                    <p class="text-secondary">
                        Kelola seluruh akun keuangan aktif di keluarga dan catat mutasi harian secara real-time.
                    </p>
                    <ul class="feature-checklist">
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Transfer antar dompet tanpa terhitung pengeluaran ganda.</span>
                        </li>
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Tandai dana darurat secara terpisah untuk kebutuhan mendesak.</span>
                        </li>
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Nonaktifkan rekening tanpa menghapus riwayat transaksi lama.</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Fitur 2: Target Anggaran & Spending Limit -->
            <div class="row align-items-center g-5 mb-5 pb-4 flex-lg-row-reverse">
                <div class="col-lg-6">
                    <div class="feature-block-img">
                        <img src="{{ asset('assets/images/landing/feature-budget.jpeg') }}"
                            onerror="this.src='https://raw.githubusercontent.com/twbs/icons/main/icons/graph-up-arrow.svg'"
                            alt="Target Anggaran & Spending Limit" class="img-fluid w-100 rounded-3">
                    </div>
                </div>
                <div class="col-lg-6">
                    <span
                        class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill mb-2">
                        Monthly Expectations
                    </span>
                    <h3 class="fw-bold mb-3" style="color: var(--forest-dark);">Target Anggaran &amp; Spending Limit
                    </h3>
                    <p class="text-secondary">
                        Kontrol batas belanja agar keuangan keluarga selalu berada di jalur yang direncanakan.
                    </p>
                    <ul class="feature-checklist">
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Aturan Max Limit (batas belanja) &amp; Min Limit (target tabungan) per
                                kategori.</span>
                        </li>
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Indikator visual peringatan anggaran (hijau, kuning, merah) saat mendekati
                                limit.</span>
                        </li>
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Analitik arus kas 6 bulan terakhir untuk melihat tren bulanan.</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Fitur 3: Kontrol Peran Parent & Child -->
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="feature-block-img">
                        <img src="{{ asset('assets/images/landing/feature-audit.jpeg') }}"
                            onerror="this.src='https://raw.githubusercontent.com/twbs/icons/main/icons/shield-lock.svg'"
                            alt="Kontrol Peran & Audit Log" class="img-fluid w-100 rounded-3">
                    </div>
                </div>
                <div class="col-lg-6">
                    <span
                        class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill mb-2">
                        Family Roles &amp; Audit Trail
                    </span>
                    <h3 class="fw-bold mb-3" style="color: var(--forest-dark);">Kontrol Peran Parent &amp; Child</h3>
                    <p class="text-secondary">
                        Berikan porsi tanggung jawab keuangan yang sesuai kepada anak-anak dengan pengawasan penuh dari
                        orang tua.
                    </p>
                    <ul class="feature-checklist">
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Undang keluarga via kode unik PRT- (Parent) &amp; CHD- (Child).</span>
                        </li>
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Pembatasan hak akses kategori belanja khusus untuk anggota anak.</span>
                        </li>
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Riwayat audit log otomatis (Created, Updated, Deleted) yang tidak bisa
                                dimanipulasi.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
    <!-- END: Fitur Unggulan -->

    <!-- START: Cara Kerja -->
    <section id="cara-kerja" class="py-5 bg-white">
        <div class="container py-4">
            <div class="text-center mx-auto mb-5" style="max-width: 680px;">
                <span class="section-tag">Cara Kerja</span>
                <h2 class="fw-bold" style="color: var(--forest-dark);">Mulai dalam 3 Langkah Mudah</h2>
                <p class="text-secondary">Tidak ada konfigurasi rumit, cukup buat akun dan mulai dalam hitungan menit.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-num-badge">1</div>
                        <div class="step-icon"><i class="bi bi-wallet2"></i></div>
                        <h5 class="fw-bold">Daftar &amp; Buat Dompet</h5>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;">
                            Buat akun gratis dan daftarkan dompet/rekening aktif yang ingin dipantau.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-num-badge">2</div>
                        <div class="step-icon"><i class="bi bi-people"></i></div>
                        <h5 class="fw-bold">Undang Anggota Keluarga</h5>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;">
                            Bagikan kode undangan PRT- atau CHD- agar keluarga bergabung ke dalam grup dasbor.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-num-badge">3</div>
                        <div class="step-icon"><i class="bi bi-bar-chart-line"></i></div>
                        <h5 class="fw-bold">Catat &amp; Pantau Bersama</h5>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;">
                            Catat transaksi harian, tetapkan target anggaran bulanan, dan pantau grafik secara
                            transparan.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- END: Cara Kerja -->

    <!-- START: Keunggulan & Bottom CTA -->
    <section id="keunggulan" class="py-5" style="background-color: var(--bg-soft);">
        <div class="container">
            <div class="cta-banner-container">
                <!-- Inline SVG Decoration -->
                <svg class="cta-shape" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <g transform="translate(50,50)">
                        <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6"
                            fill="#B4F105" />
                        <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6"
                            fill="#B4F105" transform="rotate(60)" />
                        <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6"
                            fill="#B4F105" transform="rotate(120)" />
                    </g>
                </svg>

                <div class="row align-items-center g-4 position-relative z-index-2">
                    <div class="col-lg-8">
                        <h2 class="fw-bold mb-2">Siap Mengatur Keuangan Keluarga Lebih Terencana?</h2>
                        <p class="mb-0 opacity-75">
                            Gabung bersama ribuan keluarga yang telah beralih ke pencatatan modern, transparan, dan
                            disiplin.
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        @auth
                            <a href="{{ Route::has('dashboard') ? route('dashboard') : url('/dashboard') }}"
                                class="btn btn-lime btn-lg">
                                Buka Dashboard <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        @else
                            <a href="{{ Route::has('register') ? route('register') : url('/register') }}"
                                class="btn btn-lime btn-lg">
                                Buat Akun Gratis Sekarang <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- END: Bottom CTA -->

    <!-- START: Footer -->
    <footer class="footer-landing">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-md-6">
                    <div class="brand-logo mb-2">
                        <span class="brand-logo-icon"><i class="bi bi-asterisk"></i></span>
                        <span>Spark Family Finance</span>
                    </div>
                    <p class="text-muted small mb-0">
                        Sistem manajemen keuangan keluarga terpercaya. Dibuat dengan transparansi dan kehati-hatian.
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <div class="d-flex flex-wrap justify-content-md-end gap-3 mb-2">
                        <a href="#fungsi" class="footer-link">Fungsi</a>
                        <a href="#fitur" class="footer-link">Fitur</a>
                        <a href="#cara-kerja" class="footer-link">Cara Kerja</a>
                        <a href="#keunggulan" class="footer-link">Keunggulan</a>
                    </div>
                    <div class="text-muted small">
                        &copy; {{ date('Y') }} Spark Family Finance. Semua Hak Dilindungi.
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- END: Footer -->

    <!-- Local Bootstrap JS -->
    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>

</html>
