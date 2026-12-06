<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login {{ $role }} · VOGILE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/vogile.css') }}?v=20261122-logo-rectangular">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-brand-panel">
            <a class="auth-logo-card" href="{{ route('home') }}" aria-label="VOGILE Beranda"><img src="{{ asset('images/vogile-logo-transparent-hd.png') }}" alt="VOGILE — Integrated Enterprise System"></a>
            <p class="auth-brand-kicker">INTEGRATED ENTERPRISE SYSTEM</p>
            <h1>Kelola aktivitas perusahaan dalam satu sistem.</h1>
            <p class="auth-brand-description">Akses transaksi, persediaan, dan informasi perusahaan sesuai tanggung jawab kerja Anda.</p>
            <div class="auth-brand-bottom"><span>PT Inti Sukses Sumatera</span><span>Operational · Inventory · Accounting</span></div>
        </section>

        <section class="auth-form-panel">
            <a class="auth-back" href="{{ route('login') }}">← Ganti peran</a>
            <div class="auth-form-content">
                <span class="role-pill">{{ $divisions[$roleSlug] }}</span>
                <h2>Login {{ $role }}</h2>
                <p class="form-description">Masuk menggunakan akun VOGILE yang telah terdaftar.</p>

                @if(session('status'))
                    <div class="notice auth-notice">{{ session('status') }}</div>
                @endif

                <form method="post" action="{{ route('login.store') }}" class="portal-form">
                    @csrf
                    <input type="hidden" name="role" value="{{ $roleSlug }}">
                    <label>Username
                        <input name="username" value="{{ old('username') }}" required autofocus autocomplete="username" placeholder="Masukkan username">
                    </label>
                    @error('username')<small class="error">{{ $message }}</small>@enderror
                    @error('role')<small class="error">{{ $message }}</small>@enderror
                    <label>Kata Sandi
                        <div class="password-field">
                            <input type="password" name="password" id="password" required autocomplete="current-password" placeholder="Masukkan kata sandi">
                            <button type="button" class="password-toggle" onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password';this.textContent=p.type==='password'?'Tampilkan':'Sembunyikan'">Tampilkan</button>
                        </div>
                    </label>
                    @error('password')<small class="error">{{ $message }}</small>@enderror
                    <label class="remember-check"><input type="checkbox" name="remember" value="1"> <span>Ingat saya di perangkat ini</span></label>
                    <button class="portal-submit" type="submit">Masuk sebagai {{ $role }}</button>
                </form>
                <p class="auth-footnote">Belum memiliki akun? <a href="{{ route('register') }}">Registrasi karyawan</a></p>
                <p class="auth-security-note">Hak akses ditentukan berdasarkan role yang tersimpan pada akun Anda.</p>
            </div>
        </section>
    </main>
</body>
</html>
