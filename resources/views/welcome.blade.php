
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172B4D">

    <title>VOGILE · PT Inti Sukses Sumatera</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/vogile.css') }}?v=20261207-header-120">

    <style>
        /* HEADER NAVIGASI */
        body.landing .landing-nav {
            height: 120px !important;
            min-height: 120px !important;
            padding: 10px 7% !important;
            box-sizing: border-box !important;

            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* LOGO */
        body.landing .landing-brand {
            display: flex;
            align-items: center;
        }

        body.landing .landing-brand img {
            display: block;
            width: auto;
            max-width: 230px;
            max-height: 90px !important;
            object-fit: contain;
        }

        /* MENU */
        body.landing .landing-menu {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 32px;
        }

        body.landing .landing-menu > a {
            white-space: nowrap;
        }

        body.landing .login-dropdown {
            flex-shrink: 0;
        }

        body.landing .login-dropdown summary {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* TAMPILAN MOBILE */
        @media (max-width: 768px) {
            body.landing .landing-nav {
                height: auto !important;
                min-height: 90px !important;
                padding: 12px 5% !important;
                flex-wrap: wrap;
                gap: 12px;
            }

            body.landing .landing-brand img {
                max-height: 70px !important;
                max-width: 180px;
            }

            body.landing .landing-menu {
                gap: 15px;
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body class="landing">

    <header class="landing-nav">

        <a class="landing-brand" href="{{ route('home') }}" aria-label="VOGILE Beranda">
            <img
                src="{{ asset('images/vogile-logo-transparent-hd.png') }}"
                alt="VOGILE"
            >
        </a>

        <nav class="landing-menu" aria-label="Navigasi utama">

            <a href="#beranda">Beranda</a>
            <a href="#panduan">Panduan</a>
            <a href="#bantuan">Bantuan</a>

            <details class="login-dropdown">
                <summary>
                    Login
                    <span aria-hidden="true">
                        <x-vogile-icon name="chevron-down"/>
                    </span>
                </summary>

                <div class="login-dropdown-menu">
                    <p>Masuk sebagai</p>

                    <a href="{{ route('login.role', ['role' => 'admin-penjualan']) }}">Admin Penjualan</a>
                    <a href="{{ route('login.role', ['role' => 'admin-pembelian']) }}">Admin Pembelian</a>
                    <a href="{{ route('login.role', ['role' => 'kepala-admin']) }}">Kepala Admin</a>
                    <a href="{{ route('login.role', ['role' => 'admin-piutang']) }}">Admin Piutang</a>
                    <a href="{{ route('login.role', ['role' => 'sales']) }}">Sales</a>
                    <a href="{{ route('login.role', ['role' => 'kasir']) }}">Kasir</a>
                    <a href="{{ route('login.role', ['role' => 'owner']) }}">Owner</a>
                </div>
            </details>

        </nav>
    </header>

    <main id="beranda" class="landing-hero">

        <div class="landing-copy">

            <p class="eyebrow">PT INTI SUKSES SUMATERA</p>

            <h1>Operasional perusahaan, lebih terarah dalam satu sistem.</h1>

            <p>
                VOGILE menghubungkan pencatatan transaksi, pengelolaan persediaan,
                proses verifikasi, dan informasi akuntansi dalam satu portal kerja.
            </p>

            <div class="landing-actions">
                <a class="button" href="{{ route('login') }}">Pilih Akses</a>
                <a class="button button-outline" href="{{ route('register') }}">Registrasi Karyawan</a>
            </div>

            <div class="landing-highlights">
                <span>Operasional</span>
                <span>Persediaan</span>
                <span>Akuntansi</span>
            </div>

        </div>

        <div class="landing-visual" aria-hidden="true">

            <div class="visual-window">

                <div class="visual-window-top">
                    <span></span>
                    <span></span>
                    <span></span>
                    <b>VOGILE</b>
                </div>

                <div class="visual-window-body">

                    <div class="visual-sidebar"></div>

                    <div class="visual-content">

                        <div class="visual-heading"></div>

                        <div class="visual-cards">
                            <i></i>
                            <i></i>
                            <i></i>
                        </div>

                        <div class="visual-chart">
                            <span></span>
                            <span></span>
                            <span></span>
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>

                    </div>
                </div>

            </div>

            <div class="visual-caption">
                <strong>Integrated enterprise system</strong>
                <span>One portal · Role-based access</span>
            </div>

        </div>

    </main>

    <section id="panduan" class="landing-info">

        <div>
            <p class="eyebrow">PANDUAN AKSES</p>
            <h2>Masuk sesuai tanggung jawab kerja.</h2>
        </div>

        <p>
            Owner menambahkan data karyawan dan menetapkan role.
            Karyawan kemudian melakukan registrasi menggunakan kode karyawan
            dan email perusahaan yang telah terdaftar.
        </p>

    </section>

    <section id="bantuan" class="landing-info landing-info-help">

        <div>
            <p class="eyebrow">BUTUH BANTUAN?</p>
            <h2>Pastikan data karyawan sudah tersedia.</h2>
        </div>

        <p>
            Jika kode karyawan belum tersedia atau akun perlu dinonaktifkan,
            hubungi Owner perusahaan.
        </p>

    </section>

    <footer class="landing-footer">
        <strong>VOGILE</strong>
        <span>PT Inti Sukses Sumatera</span>
        <span>© {{ date('Y') }} VOGILE</span>
    </footer>

</body>
</html>
