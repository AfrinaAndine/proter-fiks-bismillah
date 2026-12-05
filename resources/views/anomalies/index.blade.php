@extends('layouts.app', ['title' => 'Deteksi Anomali AI'])

@section('content')
<div class="toolbar">
    <div>
        <h1>Deteksi Anomali &amp; Potensi Kecurangan</h1>
        <p>Pemindaian read-only atas transaksi dan pengendalian internal. Periode {{ \Illuminate\Support\Carbon::parse($period['start'])->format('d/m/Y') }} s.d. {{ \Illuminate\Support\Carbon::parse($period['end'])->format('d/m/Y') }}.</p>
    </div>
</div>

<form class="panel anomaly-filter" method="get" action="{{ route('anomalies.index') }}">
    <label>Dari tanggal
        <input type="date" lang="id" name="start_date" value="{{ $period['start'] }}">
    </label>
    <label>Sampai tanggal
        <input type="date" lang="id" name="end_date" value="{{ $period['end'] }}">
    </label>
    <label>Tingkat keparahan
        <select name="severity">
            <option value="">Semua tingkat</option>
            <option value="critical" @selected($severityFilter === 'critical')>Kritis</option>
            <option value="high" @selected($severityFilter === 'high')>Tinggi</option>
            <option value="medium" @selected($severityFilter === 'medium')>Sedang</option>
            <option value="low" @selected($severityFilter === 'low')>Rendah</option>
        </select>
    </label>
    <div class="filter-actions">
        <button type="submit">Terapkan Filter</button>
        <button type="submit" name="ai" value="1" class="button button-outline">Jalankan Pemindaian AI Ulang</button>
        <a class="button button-outline" href="{{ route('anomalies.index') }}">Reset</a>
    </div>
</form>

<div class="cards anomaly-cards">
    <article class="anomaly-risk-card risk-{{ strtolower($metrics['risk_status']) }}">
        <small>Skor Risiko Keseluruhan</small>
        <strong>{{ $metrics['risk_score'] }}/100</strong>
        <span class="risk-pill risk-{{ strtolower($metrics['risk_status']) }}">{{ $metrics['risk_status'] }}</span>
        <p class="muted-note">{{ $metrics['total_transactions'] }} transaksi dipindai pada periode ini.</p>
    </article>
    <article>
        <small>Total Temuan</small>
        <strong>{{ number_format($metrics['total_findings'], 0, ',', '.') }}</strong>
        <p class="muted-note">{{ $metrics['critical_count'] }} kritis &middot; {{ $metrics['high_count'] }} tinggi &middot; {{ $metrics['medium_count'] }} sedang</p>
    </article>
    <article>
        <small>Nilai Transaksi Berisiko</small>
        <strong>Rp {{ number_format($metrics['risky_amount'], 2, ',', '.') }}</strong>
        <p class="muted-note">Akumulasi nominal unik dari transaksi yang terindikasi.</p>
    </article>
    <article>
        <small>Pelanggaran Pengendalian Internal</small>
        <strong>{{ number_format($metrics['control_violations'], 0, ',', '.') }}</strong>
        <p class="muted-note">Self-approval, aktivitas di luar jam operasional, dan bukti transaksi tidak lengkap.</p>
    </article>
</div>

<section class="panel anomaly-ai-panel">
    <div class="anomaly-ai-head">
        <div>
            <h2>Analisis Forensik AI</h2>
            <p>Ringkasan eksekutif untuk Owner berdasarkan aturan deteksi dan pola temuan pada periode terpilih.</p>
        </div>
        <span class="badge anomaly-source {{ $ai['source'] === 'gemini' ? 'is-gemini' : 'is-fallback' }}">
            {{ $ai['source'] === 'gemini' ? 'Gemini AI' : 'Aturan Deterministik (fallback)' }}
        </span>
    </div>

    @if(! empty($ai['note']))
        <div class="notice anomaly-ai-note">{{ $ai['note'] }}</div>
    @endif

    <p class="anomaly-executive">{{ $ai['executive_summary'] }}</p>

    <div class="anomaly-ai-grid">
        <div class="anomaly-ai-block">
            <h3>Pola risiko utama</h3>
            <ul class="anomaly-patterns">
                @foreach($ai['top_patterns'] as $pattern)
                    <li>{{ $pattern }}</li>
                @endforeach
            </ul>
        </div>
        <div class="anomaly-ai-block">
            <h3>Rekomendasi tindakan</h3>
            <ul class="anomaly-actions">
                @foreach($ai['recommended_actions'] as $action)
                    <li><span class="anomaly-checkbox" aria-hidden="true"></span><span>{{ $action }}</span></li>
                @endforeach
            </ul>
        </div>
    </div>
</section>

<section class="panel anomaly-findings-panel">
    <div class="anomaly-section-head">
        <h2>Daftar Temuan</h2>
        <span class="badge">{{ $anomalies->count() }} ditampilkan dari {{ $totalFindings }} temuan</span>
    </div>

    @if($severityFilter)
        <p class="muted-note">Filter aktif: tingkat keparahan <strong>{{ ['critical' => 'Kritis', 'high' => 'Tinggi', 'medium' => 'Sedang', 'low' => 'Rendah'][$severityFilter] ?? $severityFilter }}</strong>.</p>
    @endif

    <div class="table-responsive anomaly-table-wrap">
        <table class="anomaly-table">
            <thead>
                <tr>
                    <th>Aturan</th>
                    <th>Modul</th>
                    <th>Referensi</th>
                    <th>Tanggal</th>
                    <th>Pihak Terkait</th>
                    <th>Nominal</th>
                    <th>Keparahan</th>
                    <th>Uraian Temuan</th>
                </tr>
            </thead>
            <tbody>
            @forelse($anomalies as $finding)
                <tr>
                    <td>
                        <span class="rule-code">{{ $finding['rule_code'] }}</span>
                        <span class="rule-label">{{ $finding['rule_label'] }}</span>
                    </td>
                    <td>
                        {{ $finding['module'] }}
                        <span class="rule-label">{{ $finding['category'] }}</span>
                    </td>
                    <td><strong>{{ $finding['reference_number'] }}</strong></td>
                    <td>{{ \Illuminate\Support\Carbon::parse($finding['transaction_date'])->format('d/m/Y') }}</td>
                    <td>{{ $finding['actor_name'] }}</td>
                    <td class="amount-cell">Rp {{ number_format($finding['amount'], 2, ',', '.') }}</td>
                    <td>
                        <span class="severity-badge severity-{{ $finding['severity'] }}">{{ $finding['severity_label'] }}</span>
                        <span class="risk-score">Skor {{ $finding['risk_score'] }}</span>
                    </td>
                    <td class="anomaly-explanation">
                        {{ $finding['description'] }}
                        @if(! empty($finding['evidence']))
                            <details class="anomaly-evidence">
                                <summary>Detail bukti</summary>
                                <ul>
                                    @foreach($finding['evidence'] as $line)
                                        <li>{{ $line }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty-state">Tidak ada temuan anomali pada filter periode dan keparahan yang dipilih.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <p class="muted-note anomaly-disclaimer">Halaman ini hanya membaca data: saldo jurnal, layer FIFO, dan status transaksi tidak diubah. Temuan merupakan indikasi untuk ditinjau, bukan kesimpulan final kecurangan.</p>
</section>
@endsection