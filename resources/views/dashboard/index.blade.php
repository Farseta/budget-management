@extends('template')

@section('title', 'Dashboard')

@section('subtitle', 'An easy way to manage your family finance with care and precision.')

@section('content')
    @php
        $periodLabel = \Carbon\Carbon::createFromFormat('Y-m', $currentMonth)->format('M Y');
        $familyName = $user->family?->family_name ?? ($user->family?->name ?? 'Akun Mandiri');
        $netCashflow = $monthlyIncome - $monthlyExpense;
        $latestLog = $recentHistories->first();
    @endphp

    <!-- START: Main Layout Grid (2 Columns: Dashboard + Right Panel) -->
    <div class="row g-4">

        <!-- TOP AREA: Quick Info Stat Cards Row (Full Width) -->
        <div class="col-12">
            <div class="row g-4">
                <!-- Stat Card 1: Green Alert Banner (Total Saldo Aktif & Status Keluarga) -->
                <div class="col-md-4">
                    <div class="card alert-green-card h-100">
                        <div class="position-relative z-index-2">
                            <span class="alert-green-badge">{{ $familyName }}</span>
                            <div class="alert-green-date">
                                {{ \Carbon\Carbon::now()->format('M d, Y') }} &bull; {{ $activeAccounts->count() }} Dompet
                                Aktif
                            </div>
                            <div class="alert-green-text">
                                Total Saldo: Rp {{ number_format($totalActiveBalance, 0, ',', '.') }}
                            </div>
                        </div>
                        <a href="{{ route('bank-accounts.index') }}" class="alert-green-link z-index-2">
                            <span>Lihat Semua Rekening</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>

                        <!-- Inline SVG geometric decoration (Spark Admin Lime Star) -->
                        <svg class="alert-green-bg-shape" viewBox="0 0 100 100" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <g transform="translate(50,50)">
                                <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6"
                                    fill="#B4F105" />
                                <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6"
                                    fill="#B4F105" transform="rotate(60)" />
                                <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6"
                                    fill="#B4F105" transform="rotate(120)" />
                            </g>
                        </svg>
                    </div>
                </div>

                <!-- Stat Card 2: Pemasukan Bulan Ini -->
                <div class="col-md-4">
                    <div class="card card-stat d-flex flex-column justify-content-between h-100">
                        <div>
                            <div class="card-header">
                                <span class="stat-label">Pemasukan ({{ $periodLabel }})</span>
                                <div class="dropdown">
                                    <button class="card-more-btn" type="button" data-bs-toggle="dropdown"
                                        aria-expanded="false" aria-label="More Options">
                                        <i class="bi bi-three-dots"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-custom">
                                        <li>
                                            <a class="dropdown-item"
                                                href="{{ route('transactions.index', ['type' => 'income']) }}">
                                                <i class="bi bi-funnel"></i> Filter Pemasukan
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('transactions.create') }}">
                                                <i class="bi bi-plus-lg"></i> Tambah Transaksi
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <div class="stat-value">Rp {{ number_format($monthlyIncome, 0, ',', '.') }}</div>
                            <div class="trend-badge {{ $incomeTrendPercent >= 0 ? 'trend-up' : 'trend-down' }}">
                                <i
                                    class="bi {{ $incomeTrendPercent >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-left' }}"></i>
                                <span>{{ $incomeTrendPercent >= 0 ? '+' : '' }}{{ $incomeTrendPercent }}% dari bulan
                                    lalu</span>
                            </div>
                        </div>
                        <div class="sparkline-container sparkline-card-footer">
                            <div id="family-income-sparkline"></div>
                        </div>
                    </div>
                </div>

                <!-- Stat Card 3: Pengeluaran Bulan Ini -->
                <div class="col-md-4">
                    <div class="card card-stat d-flex flex-column justify-content-between h-100">
                        <div>
                            <div class="card-header">
                                <span class="stat-label">Pengeluaran ({{ $periodLabel }})</span>
                                <div class="dropdown">
                                    <button class="card-more-btn" type="button" data-bs-toggle="dropdown"
                                        aria-expanded="false" aria-label="More Options">
                                        <i class="bi bi-three-dots"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-custom">
                                        <li>
                                            <a class="dropdown-item"
                                                href="{{ route('transactions.index', ['type' => 'expense']) }}">
                                                <i class="bi bi-funnel"></i> Filter Pengeluaran
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('monthly-expectations.index') }}">
                                                <i class="bi bi-bullseye"></i> Cek Batas Anggaran
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <div class="stat-value">Rp {{ number_format($monthlyExpense, 0, ',', '.') }}</div>
                            <div class="trend-badge {{ $expenseTrendPercent <= 0 ? 'trend-up' : 'trend-down' }}">
                                <i
                                    class="bi {{ $expenseTrendPercent >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-left' }}"></i>
                                <span>
                                    {{ $expenseTrendPercent >= 0 ? '+' : '' }}{{ $expenseTrendPercent }}% dari bulan lalu
                                    @if ($monthlyEmergency > 0)
                                        &bull; Darurat: Rp {{ number_format($monthlyEmergency, 0, ',', '.') }}
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="sparkline-container sparkline-card-footer">
                            <div id="family-expense-sparkline"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- END: TOP AREA -->

        <!-- LEFT AREA: Primary Dashboard Charts, Recent Transactions & Monthly Expectations -->
        <div class="col-xl-9 col-lg-8">
            <div class="row g-4">
                <!-- Cashflow Chart (Arus Kas 6 Bulan Terakhir) -->
                <div class="col-12">
                    <div class="card mb-0">
                        <div class="card-header mb-2">
                            <h2 class="card-title">Arus Kas Keluarga (6 Bulan Terakhir)</h2>
                            <div class="d-flex gap-3 align-items-center">
                                <div class="chart-legend-item">
                                    <span class="legend-dot bg-forest-medium"></span>
                                    <span class="chart-legend-label">Income</span>
                                </div>
                                <div class="chart-legend-item">
                                    <span class="legend-dot bg-lime-accent"></span>
                                    <span class="chart-legend-label">Expenses</span>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-3">
                            <span class="stat-value-amount">
                                {{ $netCashflow >= 0 ? '+' : '-' }}Rp {{ number_format(abs($netCashflow), 0, ',', '.') }}
                            </span>
                            <span class="trend-badge {{ $netCashflow >= 0 ? 'trend-up' : 'trend-down' }} fs-xs">
                                Selisih bersih bulan {{ $periodLabel }}
                            </span>
                        </div>
                        <div id="family-cashflow-chart"></div>
                    </div>
                </div>

                <!-- Column: Recent Transactions List -->
                <div class="col-md-7 d-flex flex-column">
                    <div class="card h-100 flex-grow-1">
                        <div class="card-header">
                            <h2 class="card-title">Transaksi Terbaru</h2>
                            <div class="dropdown">
                                <button class="card-more-btn" type="button" data-bs-toggle="dropdown"
                                    aria-expanded="false" aria-label="More Options">
                                    <i class="bi bi-three-dots"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-custom">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('transactions.index') }}">
                                            <i class="bi bi-list-ul"></i> Lihat Semua Transaksi
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('transactions.create') }}">
                                            <i class="bi bi-plus-lg"></i> Catat Transaksi Baru
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="transaction-list">
                            @forelse ($recentTransactions as $trx)
                                @php
                                    $destAccount = $trx->destinationAccount ?? ($trx->toAccount ?? null);
                                    $trxType = $trx->category?->type;
                                @endphp
                                <div class="transaction-item">
                                    <div class="transaction-icon bg-forest-light text-lime">
                                        @if ($trxType === 'income')
                                            <i class="bi bi-arrow-down-left"></i>
                                        @elseif ($trxType === 'expense')
                                            <i class="bi bi-arrow-up-right"></i>
                                        @else
                                            <i class="bi bi-arrow-left-right"></i>
                                        @endif
                                    </div>
                                    <div class="transaction-info">
                                        <div class="transaction-name">
                                            @if ($destAccount)
                                                Transfer: {{ $trx->account->name ?? '-' }} &rarr; {{ $destAccount->name }}
                                            @else
                                                {{ $trx->category->name ?? 'Transaksi' }}
                                                ({{ $trx->account->name ?? '-' }})
                                            @endif
                                        </div>
                                        <div class="transaction-date">
                                            {{ \Carbon\Carbon::parse($trx->transaction_date)->format('M d, Y') }}
                                            &bull; {{ $trx->user->name ?? '-' }}
                                            @if ($trx->is_emergency)
                                                &bull; <span class="text-danger fw-semibold">Darurat</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div
                                        class="transaction-amount {{ $trxType === 'income' ? 'text-success' : 'text-main' }}">
                                        {{ $trxType === 'income' ? '+' : ($trxType === 'expense' ? '-' : '') }}Rp
                                        {{ number_format($trx->amount, 0, ',', '.') }}
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-4 text-muted small">
                                    Belum ada transaksi yang tercatat.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Column: Monthly Expectations Progress -->
                <div class="col-md-5 d-flex flex-column">
                    <div class="card h-100 flex-grow-1">
                        <div class="card-header">
                            <h2 class="card-title">Target Bulanan</h2>
                            <div class="dropdown">
                                <button class="card-more-btn" type="button" data-bs-toggle="dropdown"
                                    aria-expanded="false" aria-label="More Options">
                                    <i class="bi bi-three-dots"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-custom">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('monthly-expectations.index') }}">
                                            <i class="bi bi-sliders"></i> Kelola Target
                                        </a>
                                    </li>
                                    @if ($user->isParent())
                                        <li>
                                            <a class="dropdown-item" href="{{ route('monthly-expectations.create') }}">
                                                <i class="bi bi-plus-lg"></i> Tambah Target
                                            </a>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        </div>

                        @forelse ($expectations->take(6) as $exp)
                            <div class="progress-container">
                                <div class="progress-label-row">
                                    <span class="progress-label">
                                        {{ $exp->category->name ?? 'Kategori' }}
                                        <small
                                            class="text-muted">({{ $exp->rule_type === 'max_limit' ? 'Max' : 'Min' }})</small>
                                    </span>
                                    <span class="progress-value">{{ $exp->raw_percent }}%</span>
                                </div>
                                <div class="progress" role="progressbar"
                                    aria-label="{{ $exp->category->name ?? 'Target' }}"
                                    aria-valuenow="{{ $exp->bar_percent }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar {{ $exp->is_warning ? 'bg-brand-orange' : 'bg-lime-accent' }}"
                                        style="width: {{ $exp->bar_percent }}%;">
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small my-auto">
                                Belum ada target anggaran untuk {{ $periodLabel }}.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT AREA: Category Breakdown Donut & Audit Trail Banner -->
        <div class="col-xl-3 col-lg-4">
            <div class="right-panel-wrapper d-flex flex-column gap-4 h-100">

                <!-- Expense Breakdown Donut Chart Card -->
                <div class="card flex-grow-1 d-flex flex-column justify-content-between mb-0">
                    <div class="card-header mb-1">
                        <h2 class="card-title">Komposisi Pengeluaran</h2>
                    </div>

                    @if ($categoryChartData->isEmpty())
                        <div class="text-center py-5 text-muted small my-auto">
                            Belum ada pengeluaran pada bulan {{ $periodLabel }}.
                        </div>
                    @else
                        <div id="family-category-chart"></div>

                        <div class="chart-legends-container">
                            @php
                                $dotClasses = ['bg-lime-accent', 'bg-forest-medium', 'bg-brand-orange'];
                            @endphp
                            @foreach ($categoryChartLabels->take(3) as $idx => $catLabel)
                                <div class="chart-legend-item">
                                    <span class="legend-dot {{ $dotClasses[$idx % 3] }}"></span>
                                    <span class="text-muted-green">{{ $catLabel }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Audit Trail / History Promo Card -->
                <div class="promo-banner-card">
                    <svg class="promo-banner-bg-shape" viewBox="0 0 100 100" fill="none"
                        xmlns="http://www.w3.org/2000/svg">
                        <g transform="translate(50,50)">
                            <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6"
                                fill="#B4F105" />
                            <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6"
                                fill="#B4F105" transform="rotate(60)" />
                            <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6"
                                fill="#B4F105" transform="rotate(120)" />
                        </g>
                    </svg>

                    <h3 class="promo-title">Pantau Riwayat Aktivitas Keluarga</h3>
                    <p class="promo-desc">
                        @if ($latestLog)
                            Terakhir: {{ \Illuminate\Support\Str::limit($latestLog->description, 65) }}
                            ({{ $latestLog->created_at->diffForHumans() }}).
                        @else
                            Semua perubahan transaksi, rekening, dan target terekam otomatis.
                        @endif
                    </p>
                    <a href="{{ route('history.index') }}"
                        class="btn-promo d-inline-block text-center text-decoration-none">
                        Buka Audit Log
                    </a>
                </div>
            </div>
        </div>
        <!-- END: RIGHT AREA -->

    </div>
    <!-- END: Main Layout Grid -->

    <script>
        window.addEventListener('load', function() {
            if (typeof ApexCharts === 'undefined') return;

            const formatRupiah = (val) => 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
            const incomeSeries = @json($cashflowIncome);
            const expenseSeries = @json($cashflowExpense);
            const monthLabels = @json($cashflowLabels);

            // 1. Sparkline Pemasukan
            const incomeSparkEl = document.querySelector('#family-income-sparkline');
            if (incomeSparkEl) {
                new ApexCharts(incomeSparkEl, {
                    chart: {
                        type: 'area',
                        height: 55,
                        sparkline: {
                            enabled: true
                        }
                    },
                    series: [{
                        name: 'Pemasukan',
                        data: incomeSeries
                    }],
                    stroke: {
                        curve: 'smooth',
                        width: 2
                    },
                    colors: ['#1f5c42'],
                    fill: {
                        type: 'gradient',
                        gradient: {
                            shadeIntensity: 1,
                            opacityFrom: 0.35,
                            opacityTo: 0.02
                        }
                    },
                    tooltip: {
                        fixed: {
                            enabled: false
                        },
                        x: {
                            show: false
                        },
                        y: {
                            formatter: formatRupiah
                        }
                    }
                }).render();
            }

            // 2. Sparkline Pengeluaran
            const expenseSparkEl = document.querySelector('#family-expense-sparkline');
            if (expenseSparkEl) {
                new ApexCharts(expenseSparkEl, {
                    chart: {
                        type: 'area',
                        height: 55,
                        sparkline: {
                            enabled: true
                        }
                    },
                    series: [{
                        name: 'Pengeluaran',
                        data: expenseSeries
                    }],
                    stroke: {
                        curve: 'smooth',
                        width: 2
                    },
                    colors: ['#f97316'],
                    fill: {
                        type: 'gradient',
                        gradient: {
                            shadeIntensity: 1,
                            opacityFrom: 0.35,
                            opacityTo: 0.02
                        }
                    },
                    tooltip: {
                        fixed: {
                            enabled: false
                        },
                        x: {
                            show: false
                        },
                        y: {
                            formatter: formatRupiah
                        }
                    }
                }).render();
            }

            // 3. Bar Chart Arus Kas 6 Bulan Terakhir
            const cashflowEl = document.querySelector('#family-cashflow-chart');
            if (cashflowEl) {
                new ApexCharts(cashflowEl, {
                    chart: {
                        type: 'bar',
                        height: 290,
                        toolbar: {
                            show: false
                        },
                        fontFamily: 'inherit'
                    },
                    series: [{
                            name: 'Income',
                            data: incomeSeries
                        },
                        {
                            name: 'Expenses',
                            data: expenseSeries
                        }
                    ],
                    colors: ['#1f5c42', '#B4F105'],
                    plotOptions: {
                        bar: {
                            horizontal: false,
                            columnWidth: '48%',
                            borderRadius: 6
                        }
                    },
                    dataLabels: {
                        enabled: false
                    },
                    stroke: {
                        show: true,
                        width: 2,
                        colors: ['transparent']
                    },
                    xaxis: {
                        categories: monthLabels,
                        axisBorder: {
                            show: false
                        },
                        axisTicks: {
                            show: false
                        }
                    },
                    yaxis: {
                        labels: {
                            formatter: function(val) {
                                if (val >= 1000000) return 'Rp ' + (val / 1000000).toFixed(1) + ' Jt';
                                if (val >= 1000) return 'Rp ' + (val / 1000).toFixed(0) + ' Rb';
                                return 'Rp ' + val;
                            }
                        }
                    },
                    legend: {
                        show: false
                    },
                    grid: {
                        borderColor: '#f1f5f9',
                        strokeDashArray: 4
                    },
                    tooltip: {
                        y: {
                            formatter: formatRupiah
                        }
                    }
                }).render();
            }

            // 4. Donut Chart Komposisi Pengeluaran
            const categoryEl = document.querySelector('#family-category-chart');
            const categoryData = @json($categoryChartData);
            if (categoryEl && categoryData.length > 0) {
                new ApexCharts(categoryEl, {
                    chart: {
                        type: 'donut',
                        height: 230,
                        fontFamily: 'inherit'
                    },
                    series: categoryData,
                    labels: @json($categoryChartLabels),
                    colors: ['#B4F105', '#1f5c42', '#f97316', '#0ea5e9', '#8b5cf6', '#64748b'],
                    dataLabels: {
                        enabled: false
                    },
                    legend: {
                        show: false
                    },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '68%',
                                labels: {
                                    show: true,
                                    total: {
                                        show: true,
                                        label: 'Total',
                                        formatter: function(w) {
                                            const total = w.globals.seriesTotals.reduce((a, b) => a + b,
                                                0);
                                            if (total >= 1000000) return 'Rp ' + (total / 1000000)
                                                .toFixed(1) + 'Jt';
                                            if (total >= 1000) return 'Rp ' + (total / 1000).toFixed(
                                                0) + 'Rb';
                                            return 'Rp ' + total;
                                        }
                                    }
                                }
                            }
                        }
                    },
                    tooltip: {
                        y: {
                            formatter: formatRupiah
                        }
                    }
                }).render();
            }
        });
    </script>
@endsection
