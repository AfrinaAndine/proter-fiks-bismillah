@extends('layouts.app', ['title' => 'Deteksi Anomali'])

@section('content')
<div class="toolbar">
    <div>
        <h1>Deteksi Anomali Transaksi</h1>
        <p>Penyaringan statistik untuk membantu Owner meninjau transaksi yang nilainya tidak biasa.</p>
    </div>
</div>

<section class="panel">
    <h2>Metode pemeriksaan</h2>
    <p>Halaman ini membandingkan nilai transaksi terverifikasi dengan pola historis menggunakan metode Interquartile Range (IQR). Transaksi dengan nilai di atas batas statistik ditampilkan sebagai indikasi untuk ditinjau lebih lanjut.</p>
    <p class="muted">Setiap kelompok transaksi membutuhkan minimal {{ $minimum_sample }} data. Hasil ini bukan keputusan bahwa suatu transaksi merupakan fraud dan tidak menggantikan pemeriksaan manusia.</p>
</section>

<section class="panel">
    <h2>Indikasi yang perlu ditinjau</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Tanggal</th><th>Jenis</th><th>Nomor Referensi</th><th>Penginput</th><th>Nilai</th><th>Batas atas</th></tr></thead>
            <tbody>
            @forelse($anomalies as $row)
                <tr>
                    <td>{{ $row['date']?->format('d/m/Y') }}</td>
                    <td>{{ $row['type'] }}</td>
                    <td>{{ $row['reference'] }}</td>
                    <td>{{ $row['creator'] }}</td>
                    <td>Rp {{ number_format($row['amount'], 2, ',', '.') }}</td>
                    <td>Rp {{ number_format($row['upper_fence'], 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ditemukan transaksi di atas batas statistik, atau data historis belum mencukupi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Kesiapan data pembanding</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kelompok</th><th>Jumlah data</th><th>Status</th><th>Batas atas</th></tr></thead>
            <tbody>
            @foreach($baselines as $type => $baseline)
                <tr>
                    <td>{{ $type }}</td>
                    <td>{{ $baseline['sample_count'] }}</td>
                    <td>{{ $baseline['ready'] ? 'Siap dianalisis' : 'Data belum mencukupi' }}</td>
                    <td>{{ $baseline['ready'] ? 'Rp '.number_format($baseline['upper_fence'], 2, ',', '.') : $baseline['message'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
