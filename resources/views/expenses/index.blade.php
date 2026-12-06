
@extends('layouts.app', ['title' => 'Beban Operasional'])

@section('content')
<div class="toolbar">
    <div>
        <h1>Beban Operasional</h1>
        <p>Beban operasional dicatat ke jurnal umum setelah diverifikasi Owner.</p>
    </div>
    @can('expenses.manage')
        <a class="button" href="{{ route('expenses.create') }}">Tambah Beban</a>
    @endcan
</div>

<section class="panel">
    <div class="table-responsive expenses-table-wrap">
        <table class="expenses-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Jenis Beban</th>
                    <th>Akun COA</th>
                    <th>Total Beban</th>
                    <th>Keterangan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($expenses as $expense)
                    <tr>
                        <td>{{ $expense->id }}</td>
                        <td class="expense-date-cell">{{ $expense->transaction_date->format('d/m/Y') }}</td>
                        <td>{{ $expense->name }}</td>
                        <td>{{ $expense->account_code }} — {{ $expense->account?->name ?? '—' }}</td>
                        <td>Rp {{ number_format((float) $expense->total, 2, ',', '.') }}</td>
                        <td>{{ $expense->description ?: '—' }}</td>
                        <td class="expense-status-cell">
                            <span class="badge">{{ $expense->status }}</span>
                        </td>
                        <td>
                            @if($expense->status === 'pending' && auth()->user()->can('expenses.verify'))
                                <form method="post" action="{{ route('expenses.verify', $expense) }}">
                                    @csrf
                                    <button type="submit">Verifikasi</button>
                                </form>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">Belum ada beban operasional.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $expenses->links() }}
</section>
@endsection
