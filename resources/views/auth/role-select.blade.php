
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172B4D">
    <title>Pilih Akses · VOGILE</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/vogile.css') }}?v=20261207-role-select-final">

    <style>
        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            width: 100%;
            min-height: 100%;
        }

        body.auth-page {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow-x: hidden;
            font-family: 'Inter', sans-serif;
        }

        .role-select-shell {
            width: 100%;
            max-width: 850px;
            margin: auto;
        }

        .role-select-card {
            width: 100%;
            padding: 25px 34px 28px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            box-shadow: 0 12px 35px rgba(23, 43, 77, 0.08);
        }

        /* Tombol kembali di dalam panel putih */
        .role-select-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 20px;
            color: #778397;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }

        .role-select-back:hover {
            color: #168b8b;
        }

        .role-select-card .eyebrow {
            margin: 0 0 9px;
            color: #168b8b;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-align: center;
        }

        .role-select-card h1 {
            margin: 0;
            color: #172b4d;
            font-size: 29px;
            line-height: 1.25;
            font-weight: 800;
            text-align: center;
        }

        .role-select-description {
            margin: 9px 0 22px;
            color: #778397;
            font-size: 14px;
            line-height: 1.6;
            text-align: center;
        }

        .role-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .role-card {
            min-width: 0;
            min-height: 66px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border: 1px solid #e0e7ef;
            border-radius: 11px;
            background: #fff;
            color: #172b4d;
            text-decoration: none;
            transition: 0.2s ease;
        }

        .role-card:hover {
            border-color: #168b8b;
            background: #f1fafa;
            transform: translateY(-2px);
        }

        .role-card-icon {
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            background: #eaf5f5;
            color: #168b8b;
        }

        .role-card-copy {
            min-width: 0;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .role-card-copy strong {
            font-size: 13px;
            font-weight: 700;
            line-height: 1.35;
        }

        .role-card-copy small {
            color: #7b8798;
            font-size: 11px;
            line-height: 1.35;
        }

        .role-card-arrow {
            flex: 0 0 auto;
            color: #168b8b;
            font-size: 19px;
            font-weight: 700;
        }

        .role-select-card .auth-footnote {
            margin: 20px 0 0;
            text-align: center;
            color: #778397;
            font-size: 13px;
        }

        .role-select-card .auth-footnote a {
            color: #168b8b;
            font-weight: 700;
            text-decoration: none;
        }

        .role-select-card .auth-notice {
            margin-bottom: 16px;
        }

        @media (max-width: 768px) {
            body.auth-page {
                padding: 16px;
            }

            .role-select-card {
                padding: 22px 18px;
            }

            .role-select-card h1 {
                font-size: 25px;
            }

            .role-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-height: 650px) and (min-width: 769px) {
            body.auth-page {
                padding-top: 12px;
                padding-bottom: 12px;
            }

            .role-select-card {
                padding: 16px 28px 20px;
            }

            .role-select-back {
                margin-bottom: 12px;
            }

            .role-select-description {
                margin-bottom: 14px;
            }

            .role-card {
                min-height: 55px;
                padding: 8px 12px;
            }

            .role-card-icon {
                width: 32px;
                height: 32px;
                flex-basis: 32px;
            }

            .role-select-card .auth-footnote {
                margin-top: 13px;
            }
        }
    </style>
</head>

<body class="auth-page">

    <main class="role-select-shell">

        <section class="role-select-card">

            <a class="role-select-back" href="{{ route('home') }}">
                ← Kembali ke beranda
            </a>

            <p class="eyebrow">
                PORTAL INTERNAL PT INTI SUKSES SUMATERA
            </p>

            <h1>Masuk ke VOGILE</h1>

            <p class="role-select-description">
                Pilih peran yang telah ditetapkan untuk akun karyawan Anda.
            </p>

            @if(session('status'))
                <div class="notice auth-notice">
                    {{ session('status') }}
                </div>
            @endif

            <div class="role-grid">
                @foreach($roles as $slug => $name)
                    <a class="role-card"
                       href="{{ route('login.role', ['role' => $slug]) }}">

                        <span class="role-card-icon">
                            <x-vogile-icon name="user-round"/>
                        </span>

                        <span class="role-card-copy">
                            <strong>{{ $name }}</strong>
                            <small>{{ $divisions[$slug] }}</small>
                        </span>

                        <span class="role-card-arrow">→</span>
                    </a>
                @endforeach
            </div>

            <p class="auth-footnote">
                Belum memiliki akun?
                <a href="{{ route('register') }}">Registrasi karyawan</a>
            </p>

        </section>

    </main>

</body>
</html>
