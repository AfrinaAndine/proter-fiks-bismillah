
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>Login {{ $role }} · VOGILE</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/vogile.css') }}?v=20261204-ui-refresh-3">

    <style>
        /* =========================================
           LOGIN VOGILE - SEMUA ROLE
        ========================================= */

        .auth-form-panel {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            min-width: 0;
            box-sizing: border-box;
        }

        /* Baris tombol ganti peran dan badge role */
        .auth-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            width: 100%;
            margin: 0 0 28px 0;
            position: static !important;
        }

        /* Tombol ganti peran */
        .auth-topbar .auth-back {
            position: static !important;
            display: inline-flex !important;
            align-items: center;
            align-self: center;
            flex-shrink: 0;
            width: fit-content;
            margin: 0 !important;
        }

        /* Badge nama role */
        .auth-topbar .role-pill {
            position: static !important;
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            width: fit-content;
            max-width: 60%;
            margin: 0 !important;
            text-align: center;
            flex-shrink: 0;
        }

        /* Konten login */
        .auth-form-content {
            position: static !important;
            width: 100%;
            max-width: 540px;
            min-width: 0;
            margin: 0 auto;
            box-sizing: border-box;
        }

        /* Judul login */
        .auth-form-content h2 {
            position: static !important;
            margin-top: 0 !important;
            line-height: 1.25;
        }

        /* Deskripsi login */
        .auth-form-content .form-description {
            margin-bottom: 24px;
        }

        /* Tampilan layar kecil */
        @media (max-width: 768px) {
            .auth-form-panel {
                padding: 28px 24px;
            }

            .auth-topbar {
                margin-bottom: 24px;
            }

            .auth-form-content {
                max-width: 100%;
            }
        }

        @media (max-width: 480px) {
            .auth-topbar {
                gap: 10px;
            }

            .auth-topbar .auth-back {
                font-size: 13px;
            }

            .auth-topbar .role-pill {
                font-size: 11px;
                padding: 8px 12px;
                max-width: 55%;
            }
        }
    </style>
</head>

<body class="auth-page">

    <main class="auth-shell">

        <!-- =====================================
             PANEL KIRI: BRAND VOGILE
        ====================================== -->

        <section class="auth-brand-panel">

            <a
                class="auth-logo-card"
                href="{{ route('home') }}"
                aria-label="VOGILE Beranda"
            >
                <img
                    src="{{ asset('images/vogile-logo.png') }}"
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
                Akses transaksi, persediaan, dan informasi perusahaan sesuai tanggung jawab kerja Anda.
            </p>

            <div class="auth-brand-bottom">
                <span>PT Inti Sukses Sumatera</span>
                <span>Operational · Inventory · Accounting</span>
            </div>

        </section>


        <!-- =====================================
             PANEL KANAN: FORM LOGIN
        ====================================== -->

        <section class="auth-form-panel">

            <!-- Tombol ganti peran dan badge role satu baris -->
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


            <!-- Konten login -->
            <div class="auth-form-content">

                <h2>
                    Login {{ $role }}
                </h2>

                <p class="form-description">
                    Masuk menggunakan akun VOGILE yang telah terdaftar.
                </p>


                <!-- Pesan status -->
                @if(session('status'))
                    <div class="notice auth-notice">
                        {{ session('status') }}
                    </div>
                @endif


                <!-- =================================
                     FORM LOGIN
                ================================== -->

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


                    <!-- Username -->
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
                        <small class="error">
                            {{ $message }}
                        </small>
                    @enderror

                    @error('role')
                        <small class="error">
                            {{ $message }}
                        </small>
                    @enderror


                    <!-- Password -->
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
                                onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password';this.textContent=p.type==='password'?'Tampilkan':'Sembunyikan'"
                            >
                                Tampilkan
                            </button>

                        </div>
                    </label>

                    @error('password')
                        <small class="error">
                            {{ $message }}
                        </small>
                    @enderror


                    <!-- Ingat perangkat -->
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


                    <!-- Tombol masuk -->
                    <button
                        class="portal-submit"
                        type="submit"
                    >
                        Masuk sebagai {{ $role }}
                    </button>

                </form>


                <!-- Registrasi -->
                <p class="auth-footnote">
                    Belum memiliki akun?

                    <a href="{{ route('register') }}">
                        Registrasi karyawan
                    </a>
                </p>


                <!-- Informasi keamanan -->
                <p class="auth-security-note">
                    Hak akses ditentukan berdasarkan role yang tersimpan pada akun Anda.
                </p>

            </div>

        </section>

    </main>

</body>
</html>
