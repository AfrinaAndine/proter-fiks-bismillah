
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172B4D">
    <title>{{ $title ?? 'VOGILE' }} · VOGILE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/vogile.css') }}?v=20261130-tax-master">
</head>
<body class="app-shell">
    <input type="checkbox" id="sidebar-toggle" class="sidebar-toggle-input" aria-hidden="true">

    <aside class="app-sidebar" id="app-sidebar" aria-label="Navigasi utama VOGILE">
        <a class="sidebar-brand" href="{{ route('dashboard') }}" aria-label="VOGILE Dashboard">
            <img src="{{ asset('images/vogile-logo-transparent-hd.png') }}" alt="VOGILE — Integrated Enterprise System">
        </a>

        <div class="sidebar-section-label">WORKSPACE</div>

        <nav class="sidebar-nav">

            @can('dashboard.view')
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}">
                    <x-vogile-icon name="dashboard"/>
                    <span>Dashboard</span>
                </a>
            @endcan

            {{-- MASTER DATA --}}
            @if(auth()->user()->can('employees.manage') || auth()->user()->can('products.view') || auth()->user()->can('products.manage') || auth()->user()->can('customers.manage') || auth()->user()->can('suppliers.manage') || auth()->user()->can('taxes.manage') || auth()->user()->can('accounts.manage'))
                <details class="nav-group" {{ request()->routeIs('employees.*', 'products.*', 'customers.*', 'suppliers.*', 'taxes.*', 'accounts.*') ? 'open' : '' }}>
                    <summary class="nav-group-toggle">
                        <x-vogile-icon name="database"/>
                        <span>Master Data</span>
                        <x-vogile-icon name="chevron-down"/>
                    </summary>

                    <div class="nav-submenu">
                        @can('employees.manage')
                            <a class="nav-link {{ request()->routeIs('employees.*') ? 'is-active' : '' }}" href="{{ route('employees.index') }}">
                                <x-vogile-icon name="users"/>
                                <span>Karyawan</span>
                            </a>
                        @endcan

                        @canany(['products.view', 'products.manage'])
                            <a class="nav-link {{ request()->routeIs('products.*') ? 'is-active' : '' }}" href="{{ route('products.index') }}">
                                <x-vogile-icon name="package"/>
                                <span>Barang</span>
                            </a>
                        @endcanany

                        @can('customers.manage')
                            <a class="nav-link {{ request()->routeIs('customers.*') ? 'is-active' : '' }}" href="{{ route('customers.index') }}">
                                <x-vogile-icon name="user-round"/>
                                <span>Pelanggan</span>
                            </a>
                        @endcan

                        @can('suppliers.manage')
                            <a class="nav-link {{ request()->routeIs('suppliers.*') ? 'is-active' : '' }}" href="{{ route('suppliers.index') }}">
                                <x-vogile-icon name="truck"/>
                                <span>Pemasok</span>
                            </a>
                        @endcan

                        @can('taxes.manage')
                            <a class="nav-link {{ request()->routeIs('taxes.*') ? 'is-active' : '' }}" href="{{ route('taxes.index') }}">
                                <x-vogile-icon name="receipt"/>
                                <span>Pajak</span>
                            </a>
                        @endcan

                        @can('accounts.manage')
                            <a class="nav-link {{ request()->routeIs('accounts.*') ? 'is-active' : '' }}" href="{{ route('accounts.index') }}">
                                <x-vogile-icon name="book-open"/>
                                <span>Akun (COA)</span>
                            </a>
                        @endcan
                    </div>
                </details>
            @endif

            {{-- TRANSAKSI --}}
            @if(auth()->user()->can('purchases.manage') || auth()->user()->can('purchases.verify') || auth()->user()->can('purchase-returns.manage') || auth()->user()->can('purchase-returns.verify') || auth()->user()->can('payable-payments.manage') || auth()->user()->can('payable-payments.verify') || auth()->user()->can('sales.manage') || auth()->user()->can('sales.verify') || auth()->user()->can('sale-returns.manage') || auth()->user()->can('receivable-payments.manage') || auth()->user()->can('receivable-payments.verify') || auth()->user()->can('expenses.manage') || auth()->user()->can('expenses.view') || auth()->user()->can('tax-transactions.manage') || auth()->user()->can('tax-transactions.verify'))
                <details class="nav-group" {{ request()->routeIs('purchases.*', 'purchase-returns.*', 'payable-payments.*', 'sales.*', 'sale-returns.*', 'receivable-payments.*', 'expenses.*', 'tax-transactions.*') ? 'open' : '' }}>

                    <summary class="nav-group-toggle">
                        <x-vogile-icon name="arrow-left-right"/>
                        <span>Transaksi</span>
                        <x-vogile-icon name="chevron-down"/>
                    </summary>

                    <div class="nav-submenu">

                        @canany(['purchases.manage', 'purchases.verify'])
                            <a class="nav-link {{ request()->routeIs('purchases.*') ? 'is-active' : '' }}" href="{{ route('purchases.index') }}">
                                <x-vogile-icon name="shopping-bag"/>
                                <span>{{ auth()->user()->can('purchases.verify') && ! auth()->user()->can('purchases.manage') ? 'Verifikasi Pembelian' : 'Pembelian' }}</span>
                            </a>
                        @endcanany

                        @canany(['purchase-returns.manage', 'purchase-returns.verify'])
                            <a class="nav-link {{ request()->routeIs('purchase-returns.*') ? 'is-active' : '' }}" href="{{ route('purchase-returns.index') }}">
                                <x-vogile-icon name="corner-up-left"/>
                                <span>{{ auth()->user()->can('purchase-returns.verify') && ! auth()->user()->can('purchase-returns.manage') ? 'Verifikasi Retur Pembelian' : 'Retur Pembelian' }}</span>
                            </a>
                        @endcanany

                        @can('payable-payments.manage')
                            <a class="nav-link {{ request()->routeIs('payable-payments.index', 'payable-payments.create') || (request()->routeIs('payable-payments.show') && request('from') !== 'verification') ? 'is-active' : '' }}" href="{{ route('payable-payments.index') }}">
                                <x-vogile-icon name="wallet"/>
                                <span>Pembayaran Hutang</span>
                            </a>
                        @endcan

                        @can('payable-payments.verify')
                            <a class="nav-link {{ request()->routeIs('payable-payments.verification-index') || (request()->routeIs('payable-payments.show') && request('from') === 'verification') ? 'is-active' : '' }}" href="{{ route('payable-payments.verification-index') }}">
                                <x-vogile-icon name="clipboard-check"/>
                                <span>Verif Hutang</span>
                            </a>
                        @endcan

                        @canany(['sales.manage', 'sales.verify'])
                            <a class="nav-link {{ request()->routeIs('sales.*') ? 'is-active' : '' }}" href="{{ route('sales.index') }}">
                                <x-vogile-icon name="shopping-cart"/>
                                <span>{{ auth()->user()->can('sales.verify') && ! auth()->user()->can('sales.manage') ? 'Verifikasi Penjualan' : 'Penjualan' }}</span>
                            </a>
                        @endcanany

                        @can('sale-returns.manage')
                            <a class="nav-link {{ request()->routeIs('sale-returns.*') ? 'is-active' : '' }}" href="{{ route('sale-returns.index') }}">
                                <x-vogile-icon name="corner-up-left"/>
                                <span>Retur Penjualan</span>
                            </a>
                        @endcan

                        @can('receivable-payments.manage')
                            <a class="nav-link {{ request()->routeIs('receivable-payments.index', 'receivable-payments.create') || (request()->routeIs('receivable-payments.show') && request('from') !== 'verification') ? 'is-active' : '' }}" href="{{ route('receivable-payments.index') }}">
                                <x-vogile-icon name="hand-coins"/>
                                <span>Pembayaran Piutang</span>
                            </a>
                        @endcan

                        {{-- VERIFIKASI PIUTANG KHUSUS KEPALA ADMIN --}}
                        @if(auth()->user()->hasRole('Kepala Admin'))
                            <a class="nav-link {{ request()->routeIs('receivable-payments.verification-index') || (request()->routeIs('receivable-payments.show') && request('from') === 'verification') ? 'is-active' : '' }}" href="{{ route('receivable-payments.verification-index') }}">
                                <x-vogile-icon name="clipboard-check"/>
                                <span>Verif Piutang</span>
                            </a>
                        @endif

                        @canany(['expenses.manage', 'expenses.view'])
                            <a class="nav-link {{ request()->routeIs('expenses.*') ? 'is-active' : '' }}" href="{{ route('expenses.index') }}">
                                <x-vogile-icon name="receipt"/>
                                <span>Beban Operasional</span>
                            </a>
                        @endcanany

                        @canany(['tax-transactions.manage', 'tax-transactions.verify'])
                            <a class="nav-link {{ request()->routeIs('tax-transactions.*') ? 'is-active' : '' }}" href="{{ route('tax-transactions.index') }}">
                                <x-vogile-icon name="landmark"/>
                                <span>{{ auth()->user()->can('tax-transactions.verify') && ! auth()->user()->can('tax-transactions.manage') ? 'Verif Transaksi Pajak' : 'Transaksi Pajak' }}</span>
                            </a>
                        @endcanany

                    </div>
                </details>
            @endif

            {{-- LAPORAN --}}
            @if(auth()->user()->can('reports.purchase.view') || auth()->user()->can('reports.sales.view') || auth()->user()->can('reports.stock-card.view') || auth()->user()->can('reports.financial.view') || auth()->user()->can('anomalies.view'))
                <details class="nav-group" {{ (request()->routeIs('reports.*') || request()->routeIs('journals.*') || request()->routeIs('anomalies.*')) ? 'open' : '' }}>

                    <summary class="nav-group-toggle">
                        <x-vogile-icon name="chart-no-axes-combined"/>
                        <span>Laporan</span>
                        <x-vogile-icon name="chevron-down"/>
                    </summary>

                    <div class="nav-submenu">

                        @can('reports.purchase.view')
                            <a class="nav-link {{ request()->routeIs('reports.purchases') ? 'is-active' : '' }}" href="{{ route('reports.purchases') }}">
                                <x-vogile-icon name="file-text"/>
                                <span>Laporan Pembelian</span>
                            </a>
                        @endcan

                        @can('reports.sales.view')
                            <a class="nav-link {{ request()->routeIs('reports.sales') ? 'is-active' : '' }}" href="{{ route('reports.sales') }}">
                                <x-vogile-icon name="file-chart-column"/>
                                <span>Laporan Penjualan</span>
                            </a>
                        @endcan

                        @can('reports.stock-card.view')
                            <a class="nav-link {{ request()->routeIs('reports.stock-card') ? 'is-active' : '' }}" href="{{ route('reports.stock-card') }}">
                                <x-vogile-icon name="boxes"/>
                                <span>Stock Card</span>
                            </a>
                        @endcan

                        @can('reports.financial.view')
                            <a class="nav-link {{ request()->routeIs('reports.returns') ? 'is-active' : '' }}" href="{{ route('reports.returns') }}">
                                <x-vogile-icon name="file-minus"/>
                                <span>Laporan Retur</span>
                            </a>

                            <a class="nav-link {{ request()->routeIs('reports.payables') ? 'is-active' : '' }}" href="{{ route('reports.payables') }}">
                                <x-vogile-icon name="wallet"/>
                                <span>Informasi Utang</span>
                            </a>

                            <a class="nav-link {{ request()->routeIs('reports.receivables') ? 'is-active' : '' }}" href="{{ route('reports.receivables') }}">
                                <x-vogile-icon name="hand-coins"/>
                                <span>Informasi Piutang</span>
                            </a>

                            <a class="nav-link {{ request()->routeIs('journals.*') ? 'is-active' : '' }}" href="{{ route('journals.index') }}">
                                <x-vogile-icon name="book-open"/>
                                <span>Jurnal Umum</span>
                            </a>

                            <a class="nav-link {{ request()->routeIs('reports.general-ledger') ? 'is-active' : '' }}" href="{{ route('reports.general-ledger') }}">
                                <x-vogile-icon name="book-text"/>
                                <span>Buku Besar</span>
                            </a>

                            <a class="nav-link {{ request()->routeIs('reports.income-statement') ? 'is-active' : '' }}" href="{{ route('reports.income-statement') }}">
                                <x-vogile-icon name="chart-no-axes-combined"/>
                                <span>Laporan Laba Rugi</span>
                            </a>

                            <a class="nav-link {{ request()->routeIs('reports.balance-sheet') ? 'is-active' : '' }}" href="{{ route('reports.balance-sheet') }}">
                                <x-vogile-icon name="scale"/>
                                <span>Laporan Neraca</span>
                            </a>
                        @endcan

                        @can('anomalies.view')
                            <a class="nav-link {{ request()->routeIs('anomalies.*') ? 'is-active' : '' }}" href="{{ route('anomalies.index') }}">
                                <x-vogile-icon name="scan-search"/>
                                <span>Deteksi Anomali AI</span>
                            </a>
                        @endcan

                    </div>
                </details>
            @endif

        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user-mark">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
            <div class="sidebar-user-copy">
                <strong>{{ auth()->user()->name }}</strong>
                <span>{{ auth()->user()->getRoleNames()->first() ?? 'Pengguna' }}</span>
            </div>
        </div>

    </aside>

    <label class="sidebar-overlay" for="sidebar-toggle" aria-label="Tutup menu"></label>

    <div class="app-main">

        <header class="app-topbar">

            <div class="topbar-left">
                <label class="mobile-menu-toggle" for="sidebar-toggle" aria-label="Buka menu">
                    <x-vogile-icon name="menu"/>
                </label>

                <div class="topbar-heading">
                    <span class="topbar-eyebrow">VOGILE / WORKSPACE</span>
                    <h1>{{ $title ?? 'Dashboard' }}</h1>
                </div>
            </div>

            <div class="topbar-right">
                <span class="topbar-role">{{ auth()->user()->getRoleNames()->first() ?? 'Pengguna' }}</span>

                <details class="account-menu">
                    <summary>
                        <span class="account-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="account-name">{{ auth()->user()->name }}</span>
                        <x-vogile-icon name="chevron-down"/>
                    </summary>

                    <div class="account-menu-panel">
                        <div class="account-menu-info">
                            <strong>{{ auth()->user()->name }}</strong>
                            <span>{{ auth()->user()->username }}</span>
                        </div>

                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="account-logout">
                                <x-vogile-icon name="log-out"/>
                                Keluar dari VOGILE
                            </button>
                        </form>
                    </div>
                </details>
            </div>

        </header>

        <main class="app-content" id="main-content">

            @if(session('status'))
                <div class="notice">{{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="notice error-notice">
                    <strong>Periksa kembali data:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')

        </main>

        <footer class="app-footer">
            <span>VOGILE · Integrated Enterprise System</span>
            <span>PT Inti Sukses Sumatera</span>
        </footer>

    </div>

</body>
</html>
