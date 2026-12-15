
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Registrasi Karyawan · VOGILE</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/vogile.css') }}?v=20261204-ui-refresh-3">

    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            width: 100%;
            min-height: 100%;
            font-family: 'Inter', sans-serif;
        }

        body.auth-page {
            min-height: 100vh;
            min-height: 100svh;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: #f3f5fa;
        }

        .register-shell {
            width: 100%;
            max-width: 620px;
            margin: 0 auto;
        }

        /* Card registrasi */
        .register-card {
            width: 100%;
            margin: 0;
            padding: 22px 32px 20px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 17px;
            box-shadow: 0 12px 40px rgba(15, 23, 42, .07);

            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        /* Hilangkan logo */
        .auth-logo-card {
            display: none !important;
        }

        /* Tombol kembali berada di dalam card */
        .register-card > .auth-back {
            position: static !important;
            display: inline-flex !important;
            align-items: center;
            align-self: flex-start;
            justify-content: flex-start;
            width: auto;
            height: auto;
            gap: 6px;
            margin: 0 0 9px !important;
            padding: 0;
            transform: none !important;
            color: #64748b !important;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            line-height: 1.5;
            z-index: auto;
        }

        .register-card > .auth-back:hover {
            color: #168b8b !important;
        }

        .register-card .eyebrow {
            margin: 0 0 1px;
            color: #168b8b;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.5px;
        }

        .register-card h1 {
            margin: 0;
            color: #172b4d;
            font-size: 25px;
            font-weight: 800;
            line-height: 1.3;
        }

        .register-card .form-description {
            margin: 0 0 7px;
            color: #8490a1;
            font-size: 12px;
            line-height: 1.5;
        }

        /* Seluruh input satu kolom */
        .register-card label {
            display: flex;
            flex-direction: column;
            gap: 6px;
            width: 100%;
            min-width: 0;
            margin: 0;
            color: #344054;
            font-size: 12px;
            font-weight: 700;
        }

        .register-card input {
            width: 100%;
            height: 40px;
            padding: 0 13px;
            border: 1px solid #d7dee7;
            border-radius: 9px;
            background: #fff;
            color: #26364d;
            font-family: inherit;
            font-size: 12px;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }

        .register-card input:focus {
            border-color: #168b8b;
            box-shadow: 0 0 0 3px rgba(22, 139, 139, .10);
        }

        .register-card input::placeholder {
            color: #a0aab8;
        }

        /* Pesan validasi */
        .register-card .error {
            display: block;
            margin: -5px 0 0;
            color: #dc2626;
            font-size: 11px;
            line-height: 1.4;
        }

        /* Tombol registrasi */
        .register-card .portal-submit {
            width: 100%;
            height: 43px;
            margin-top: 5px;
            border: 0;
            border-radius: 9px;
            background: #168b8b;
            color: #fff;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: background .2s ease;
        }

        .register-card .portal-submit:hover {
            background: #117777;
        }

        .register-card .auth-footnote {
            margin: 2px 0 0;
            color: #8490a1;
            font-size: 11px;
            text-align: center;
        }

        .register-card .auth-footnote a {
            color: #168b8b;
            font-weight: 700;
            text-decoration: none;
        }

        .register-card .auth-security-note {
            margin: 0;
            color: #98a2b3;
            font-size: 10px;
            line-height: 1.4;
            text-align: center;
        }

        /* Penyesuaian layar pendek */
        @media (max-height: 760px) and (min-width: 601px) {
            body.auth-page {
                padding: 8px 16px;
            }

            .register-card {
                padding: 16px 28px 14px;
                gap: 6px;
            }

            .register-card > .auth-back {
                margin-bottom: 5px !important;
            }

            .register-card .form-description {
                margin-bottom: 4px;
            }

            .register-card input {
                height: 36px;
            }

            .register-card .portal-submit {
                height: 39px;
                margin-top: 3px;
            }
        }

        /* Tampilan HP */
        @media (max-width: 600px) {
            body.auth-page {
                min-height: 100vh;
                min-height: 100svh;
                overflow-y: auto;
                align-items: flex-start;
                padding: 18px 14px;
            }

            .register-card {
                padding: 22px 19px;
                gap: 10px;
            }

            .register-card h1 {
                font-size: 23px;
            }

            .register-card input {
                height: 43px;
            }
        }
    </style>
</head>

<body class="auth-page">

    <main class="register-shell">

        <form class="register-card" method="post" action="{{ route('register.store') }}">

            @csrf

            <a class="auth-back" href="{{ route('home') }}">
                ← Kembali ke Beranda
            </a>

            <p class="eyebrow">AKUN KARYAWAN</p>

            <h1>Registrasi VOGILE</h1>

            <p class="form-description">
                Gunakan kode karyawan dan email perusahaan yang telah didaftarkan Owner.
            </p>

            <label>
                Kode Karyawan
                <input
                    name="employee_code"
                    value="{{ old('employee_code') }}"
                    required
                    autofocus
                    autocomplete="off"
                    placeholder="Contoh: KY-00000000000000000001"
                >
            </label>

            @error('employee_code')
                <small class="error">{{ $message }}</small>
            @enderror

            <label>
                Email Perusahaan
                <input
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autocomplete="email"
                    placeholder="nama@perusahaan.com"
                >
            </label>

            @error('email')
                <small class="error">{{ $message }}</small>
            @enderror

            <label>
                Username
                <input
                    name="username"
                    value="{{ old('username') }}"
                    required
                    autocomplete="username"
                >
            </label>

            @error('username')
                <small class="error">{{ $message }}</small>
            @enderror

            <label>
                Kata Sandi
                <input
                    type="password"
                    name="password"
                    required
                    autocomplete="new-password"
                >
            </label>

            @error('password')
                <small class="error">{{ $message }}</small>
            @enderror

            <label>
                Konfirmasi Kata Sandi
                <input
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                >
            </label>

            <button class="portal-submit" type="submit">
                Buat Akun
            </button>

            <p class="auth-footnote">
                Sudah memiliki akun?
                <a href="{{ route('login') }}">Login</a>
            </p>

            <p class="auth-security-note">
                Role akun diberikan otomatis berdasarkan Master Data Karyawan.
            </p>

        </form>

    </main>

</body>
</html>
