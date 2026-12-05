
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>Pilih Akses · VOGILE</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/vogile.css') }}?v=20261204-ui-refresh-3">

    <style>
        /* =========================================
           HALAMAN PEMILIHAN ROLE VOGILE
        ========================================= */

        .role-select-shell {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            padding: 40px 24px;
        }

        /* Card utama */
        .role-select-card {
            position: relative;
            width: 100%;
            max-width: 760px;
            box-sizing: border-box;
            padding: 32px 40px 40px;
        }

        /* Tombol kembali di dalam card */
        .role-select-card .role-select-back {
            position: static !important;
            display: inline-flex;
            align-items: center;
            width: fit-content;
            margin: 0 0 24px 0 !important;
            text-decoration: none;
        }

        /* Logo */
        .role-select-card .auth-logo-card-compact {
            display: flex;
            width: fit-content;
            margin: 0 auto 22px auto;
        }

        /* Judul dan deskripsi */
        .role-select-card .eyebrow {
            text-align: center;
            margin-top: 0;
        }

        .role-select-card h1 {
            text-align: center;
            margin-top: 12px;
        }

        .role-select-card .role-select-description {
            text-align: center;
            margin-bottom: 26px;
        }

        /* Pesan notifikasi */
        .role-select-card .auth-notice {
            margin-bottom: 20px;
        }

        /* Pilihan role */
        .role-select-card .role-grid {
            width: 100%;
        }

        /* Registrasi */
        .role-select-card .auth-footnote {
            text-align: center;
            margin-top: 28px;
            margin-bottom: 0;
        }

        /* =========================================
           RESPONSIVE
        ========================================= */

        @media (max-width: 768px) {
            .role-select-shell {
                padding: 24px 16px;
            }

            .role-select-card {
                padding: 28px 24px 32px;
            }

            .role-select-card .role-select-back {
                margin-bottom: 22px !important;
            }
        }

        @media (max-width: 480px) {
            .role-select-shell {
                padding: 16px 12px;
            }

            .role-select-card {
                padding: 24px 18px 28px;
            }

            .role-select-card .auth-logo-card-compact {
                margin-bottom: 18px;
            }

            .role-select-card .role-select-description {
                margin-bottom: 20px;
            }
        }
    </style>
</head>

<body class="auth-page">

    <main class="role-select-shell">

        <section class="role-select-card">

            <!-- =====================================
                 TOMBOL KEMBALI
                 SEKARANG BERADA DI DALAM CARD
            ====================================== -->

            <a
                class="auth-back role-select-back"
                href="{{ route('home') }}"
            >
                ← Kembali ke beranda
            </a>


            <!-- =====================================
                 LOGO VOGILE
            ====================================== -->

            <a
                class="auth-logo-card auth-logo-card-compact"
                href="{{ route('home') }}"
                aria-label="VOGILE Beranda"
            >
                <img
                    src="{{ asset('images/vogile-logo.png') }}"
                    alt="VOGILE — Integrated Enterprise System"
                >
            </a>


            <!-- =====================================
                 JUDUL HALAMAN
            ====================================== -->

            <p class="eyebrow">
                PORTAL INTERNAL PT INTI SUKSES SUMATERA
            </p>

            <h1>
                Masuk ke VOGILE
            </h1>

            <p class="role-select-description">
                Pilih peran yang telah ditetapkan untuk akun karyawan Anda.
            </p>


            <!-- =====================================
                 NOTIFIKASI
            ====================================== -->

            @if(session('status'))
                <div class="notice auth-notice">
                    {{ session('status') }}
                </div>
            @endif


            <!-- =====================================
                 DAFTAR PILIHAN ROLE
            ====================================== -->

            <div class="role-grid">

                @foreach($roles as $slug => $name)

                    <a
                        class="role-card"
                        href="{{ route('login.role', ['role' => $slug]) }}"
                    >

                        <span class="role-card-icon">
                            <x-vogile-icon name="user-round"/>
                        </span>

                        <span class="role-card-copy">

                            <strong>
                                {{ $name }}
                            </strong>

                            <small>
                                {{ $divisions[$slug] }}
                            </small>

                        </span>

                        <span class="role-card-arrow">
                            →
                        </span>

                    </a>

                @endforeach

            </div>


            <!-- =====================================
                 REGISTRASI KARYAWAN
            ====================================== -->

            <p class="auth-footnote">
                Belum memiliki akun?

                <a href="{{ route('register') }}">
                    Registrasi karyawan
                </a>
            </p>

        </section>

    </main>

</body>
</html>
