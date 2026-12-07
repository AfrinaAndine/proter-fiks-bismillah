
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172B4D">

    <title>Login {{ $role }} · VOGILE</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/vogile.css') }}?v=20261207-login-final">

    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            width: 100%;
            min-height: 100%;
        }

        /* =========================
           HALAMAN LOGIN
        ========================= */

        body.auth-page {
            min-height: 100vh !important;
            min-height: 100dvh !important;
            padding: 20px !important;

            display: flex !important;
            align-items: center !important;
            justify-content: center !important;

            overflow-x: hidden !important;
        }

        /* =========================
           PANEL UTAMA
        ========================= */

        body.auth-page .auth-shell {
            width: 100% !important;
            max-width: 980px !important;

            height: 600px !important;
            max-height: calc(100dvh - 40px) !important;
            min-height: 0 !important;

            margin: auto !important;

            display: grid !important;
            grid-template-columns: 0.9fr 1.1fr !important;

            overflow: hidden !important;
            border-radius: 20px !important;
        }

        /* =========================
           PANEL KIRI
        ========================= */

        body.auth-page .auth-brand-panel {
            min-width: 0;
            padding: 32px !important;

            display: flex !important;
            flex-direction: column;
            justify-content: center;
        }

        body.auth-page .auth-logo-card {
            position: static !important;
            display: inline-flex !important;

            width: fit-content;
            margin: 0 0 24px !important;
        }

        body.auth-page .auth-logo-card img {
            display: block;

            width: 175px !important;
            max-width: 100%;
            max-height: 100px;

            height: auto;
            object-fit: contain;
        }

        body.auth-page .auth-brand-kicker {
            margin: 0 0 14px;
            font-size: 12px;
            letter-spacing: 1.8px;
        }

        body.auth-page .auth-brand-panel h1 {
            max-width: 360px;
            margin: 0 0 16px;

            font-size: 27px;
            line-height: 1.3;
        }

        body.auth-page .auth-brand-description {
            max-width: 360px;
            margin: 0;

            font-size: 13px;
            line-height: 1.7;
        }

        body.auth-page .auth-brand-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;

            margin-top: 30px;
            font-size: 11px;
        }

        /* =========================
           PANEL KANAN
        ========================= */

        body.auth-page .auth-form-panel {
            position: relative !important;
            min-width: 0;

            padding: 28px 38px !important;

            display: flex !important;
            flex-direction: column;
            justify-content: center;
        }

        /* =========================
           BAGIAN ATAS
           GANTI PERAN DAN DIVISI
        ========================= */

        body.auth-page .auth-topbar {
            position: static !important;

            width: 100%;
            margin: 0 auto 22px !important;
            padding: 0 !important;

            display: flex !important;
            flex-direction: row !important;
            justify-content: space-between !important;
            align-items: center !important;

            gap: 12px;
        }

        body.auth-page .auth-back {
            position: static !important;
            inset: auto !important;
            transform: none !important;
            float: none !important;

            display: inline-flex !important;
            align-items: center;

            width: auto !important;
            margin: 0 !important;
            padding: 0 !important;

            white-space: nowrap;

            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        body.auth-page .auth-topbar .role-pill {
            position: static !important;
            inset: auto !important;
            transform: none !important;
            float: none !important;

            display: inline-flex !important;
            align-items: center;
            justify-content: center;

            width: auto !important;
            max-width: 55%;

            margin: 0 !important;
            padding: 8px 13px !important;

            white-space: nowrap;
            flex-shrink: 0;

            font-size: 11px;
        }

        /* =========================
           KONTEN FORM
        ========================= */

        body.auth-page .auth-form-content {
            position: static !important;

            width: 100%;
            max-width: 390px;

            margin: 0 auto !important;
        }

        body.auth-page .auth-form-content h2 {
            margin: 0 0 8px;
            font-size: 26px;
        }

        body.auth-page .form-description {
            margin: 0 0 20px;
            font-size: 13px;
            line-height: 1.6;
        }

        body.auth-page .portal-form {
            width: 100%;
        }

        body.auth-page .portal-form label {
            display: block;
            margin-bottom: 13px;
            font-size: 13px;
        }

        body.auth-page .portal-form input:not([type="checkbox"]) {
            display: block;

            width: 100%;
            height: 44px;

            margin-top: 7px;
            padding: 0 13px;

            box-sizing: border-box;
        }

        /* =========================
           KOLOM PASSWORD
        ========================= */

        body.auth-page .password-field {
            position: relative !important;

            display: block !important;
            width: 100%;
        }

        body.auth-page .password-field input {
            width: 100% !important;
            height: 44px !important;

            padding-right: 100px !important;
            box-sizing: border-box !important;
        }

        /* TOMBOL TAMPILKAN DI DALAM INPUT */

        body.auth-page .password-toggle {
            position: absolute !important;

            top: 50% !important;
            right: 8px !important;

            transform: translateY(-50%) !important;

            display: inline-flex !important;
            align-items: center;
            justify-content: center;

            width: auto !important;
            height: 30px !important;

            margin: 0 !important;
            padding: 0 9px !important;

            background: transparent !important;
            color: #64748b !important;

            border: none !important;
            border-radius: 5px !important;
            box-shadow: none !important;

            font-family: inherit;
            font-size: 11px !important;
            font-weight: 600 !important;

            white-space: nowrap;
            cursor: pointer;
        }

        body.auth-page .password-toggle:hover {
            background: #f1f5f9 !important;
            color: #334155 !important;
        }

        /* =========================
           INGAT SAYA
        ========================= */

        body.auth-page .portal-form .remember-check {
            display: flex !important;
            flex-direction: row !important;
            align-items: center;

            gap: 9px;
            margin: 15px 0 18px !important;

            font-weight: 400;
        }

        body.auth-page .remember-check input[type="checkbox"] {
            width: 16px !important;
            height: 16px !important;

            margin: 0 !important;
            flex-shrink: 0;
        }

        /* =========================
           TOMBOL LOGIN
        ========================= */

        body.auth-page .portal-submit {
            width: 100%;
            height: 44px;

            font-size: 13px;
        }

        /* =========================
           BAGIAN BAWAH FORM
        ========================= */

        body.auth-page .auth-footnote {
            margin: 16px 0 0;

            text-align: center;
            font-size: 12px;
        }

        body.auth-page .auth-security-note {
            margin: 8px 0 0;

            text-align: center;
            font-size: 11px;
            line-height: 1.5;
        }

        /* =========================
           PESAN VALIDASI
        ========================= */

        body.auth-page .error {
            display: block;
            margin-top: 5px;
            font-size: 12px;
        }

        body.auth-page .auth-notice {
            margin-bottom: 12px;
            font-size: 12px;
        }

        /* =========================
           LAPTOP DENGAN TINGGI PENDEK
        ========================= */

        @media (max-height: 680px) and (min-width: 701px) {
            body.auth-page {
                padding: 10px !important;
            }

            body.auth-page .auth-shell {
                height: 560px !important;
                max-height: calc(100dvh - 20px) !important;
            }

            body.auth-page .auth-brand-panel {
                padding: 24px !important;
            }

            body.auth-page .auth-logo-card {
                margin-bottom: 16px !important;
            }

            body.auth-page .auth-logo-card img {
                width: 155px !important;
            }

            body.auth-page .auth-brand-panel h1 {
                font-size: 24px;
            }

            body.auth-page .auth-brand-bottom {
                margin-top: 20px;
            }

            body.auth-page .auth-form-panel {
                padding: 20px 30px !important;
            }

            body.auth-page .auth-topbar {
                margin-bottom: 15px !important;
            }

            body.auth-page .portal-form label {
                margin-bottom: 9px;
            }

            body.auth-page .portal-form input:not([type="checkbox"]) {
                height: 40px;
            }

            body.auth-page .password-field input {
                height: 40px !important;
            }

            body.auth-page .auth-footnote {
                margin-top: 10px;
            }
        }

        /* =========================
           TAMPILAN MOBILE
        ========================= */

        @media (max-width: 700px) {
            body.auth-page {
                padding: 12px !important;
                align-items: flex-start !important;
            }

            body.auth-page .auth-shell {
                width: 100% !important;
                max-width: 460px !important;

                height: auto !important;
                max-height: none !important;

                grid-template-columns: 1fr !important;
            }

            body.auth-page .auth-brand-panel {
                padding: 25px !important;
            }

            body.auth-page .auth-logo-card img {
                width: 145px !important;
            }

            body.auth-page .auth-brand-panel h1 {
                font-size: 24px;
            }

            body.auth-page .auth-brand-bottom {
                margin-top: 20px;
            }

            body.auth-page .auth-form-panel {
                padding: 25px 22px !important;
            }

            body.auth-page .auth-topbar {
                margin-bottom: 20px !important;
            }

            body.auth-page .auth-form-content h2 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body class="auth-page">

    <main class="auth-shell">

        <!-- PANEL KIRI -->
        <section class="auth-brand-panel">

            <a
                class="auth-logo-card"
                href="{{ route('home') }}"
                aria-label="VOGILE Beranda"
            >
                <img
                    src="{{ asset('images/vogile-logo-transparent-hd.png') }}"
                    alt="VOGILE — Integrated Enterprise System"
                >
            </a>

            <p class="auth-brand-kicker">
                INTEGRATED ENTERPRISE SYSTEM
            </p>

            <h1>
                Kelola aktivitas perusahaan dalam satu sistem.
            </h1>

            <p class="auth-brand-description">
                Akses transaksi, persediaan, dan informasi perusahaan
                sesuai tanggung jawab kerja Anda.
            </p>

            <div class="auth-brand-bottom">
                <span>PT Inti Sukses Sumatera</span>
                <span>Operational · Inventory · Accounting</span>
            </div>

        </section>

        <!-- PANEL KANAN -->
        <section class="auth-form-panel">

            <!-- GANTI PERAN DAN DIVISI -->
            <div class="auth-topbar">

                <a
                    class="auth-back"
                    href="{{ route('login') }}"
                >
                    ← Ganti peran
                </a>

                <span class="role-pill">
                    {{ $divisions[$roleSlug] }}
                </span>

            </div>

            <!-- FORM LOGIN -->
            <div class="auth-form-content">

                <h2>Login {{ $role }}</h2>

                <p class="form-description">
                    Masuk menggunakan akun VOGILE yang telah terdaftar.
                </p>

                @if(session('status'))
                    <div class="notice auth-notice">
                        {{ session('status') }}
                    </div>
                @endif

                <form
                    method="post"
                    action="{{ route('login.store') }}"
                    class="portal-form"
                >

                    @csrf

                    <input
                        type="hidden"
                        name="role"
                        value="{{ $roleSlug }}"
                    >

                    <!-- USERNAME -->
                    <label>
                        Username

                        <input
                            name="username"
                            value="{{ old('username') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="Masukkan username"
                        >
                    </label>

                    @error('username')
                        <small class="error">{{ $message }}</small>
                    @enderror

                    @error('role')
                        <small class="error">{{ $message }}</small>
                    @enderror

                    <!-- PASSWORD -->
                    <label>
                        Kata Sandi

                        <div class="password-field">

                            <input
                                type="password"
                                name="password"
                                id="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                id="password-toggle"
                            >
                                Tampilkan
                            </button>

                        </div>
                    </label>

                    @error('password')
                        <small class="error">{{ $message }}</small>
                    @enderror

                    <!-- INGAT SAYA -->
                    <label class="remember-check">

                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                        >

                        <span>
                            Ingat saya di perangkat ini
                        </span>

                    </label>

                    <!-- TOMBOL LOGIN -->
                    <button
                        class="portal-submit"
                        type="submit"
                    >
                        Masuk sebagai {{ $role }}
                    </button>

                </form>

                <p class="auth-footnote">
                    Belum memiliki akun?
                    <a href="{{ route('register') }}">
                        Registrasi karyawan
                    </a>
                </p>

                <p class="auth-security-note">
                    Hak akses ditentukan berdasarkan role yang tersimpan
                    pada akun Anda.
                </p>

            </div>

        </section>

    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const password = document.getElementById('password');
            const toggle = document.getElementById('password-toggle');

            if (password && toggle) {
                toggle.addEventListener('click', function () {
                    const isPassword = password.type === 'password';

                    password.type = isPassword ? 'text' : 'password';

                    toggle.textContent = isPassword
                        ? 'Sembunyikan'
                        : 'Tampilkan';
                });
            }
        });
    </script>

</body>
</html>
