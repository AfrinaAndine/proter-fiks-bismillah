<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Pilih Akses · VOGILE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/vogile.css') }}?v=20261122-logo-rectangular">
</head>
<body class="auth-page">
    <main class="role-select-shell">
        <a class="auth-back" href="{{ route('home') }}">← Kembali ke beranda</a>
        <section class="role-select-card">
            <a class="auth-logo-card auth-logo-card-compact" href="{{ route('home') }}" aria-label="VOGILE Beranda"><img src="{{ asset('images/vogile-logo.jpg') }}" alt="VOGILE — Integrated Enterprise System"></a>
            <p class="eyebrow">PORTAL INTERNAL PT INTI SUKSES SUMATERA</p>
            <h1>Masuk ke VOGILE</h1>
            <p class="role-select-description">Pilih peran yang telah ditetapkan untuk akun karyawan Anda.</p>
            @if(session('status'))<div class="notice auth-notice">{{ session('status') }}</div>@endif
            <div class="role-grid">
                @foreach($roles as $slug => $name)
                    <a class="role-card" href="{{ route('login.role', ['role' => $slug]) }}">
                        <span class="role-card-icon"><x-vogile-icon name="user-round"/></span>
                        <span class="role-card-copy"><strong>{{ $name }}</strong><small>{{ $divisions[$slug] }}</small></span>
                        <span class="role-card-arrow">→</span>
                    </a>
                @endforeach
            </div>
            <p class="auth-footnote">Belum memiliki akun? <a href="{{ route('register') }}">Registrasi karyawan</a></p>
        </section>
    </main>
</body>
</html>
