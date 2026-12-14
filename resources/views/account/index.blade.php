@extends('template')

@section('title', 'Bank Accounts & E-Wallets')

@section('subtitle', 'Manage your family bank accounts, e-wallets, and cash balances')

@section('content')
    @php
        $activeAccounts = $accounts->where('is_active', true);
        $totalActiveBalance = $activeAccounts->sum('balance');
    @endphp

    @if (session('status') || session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            {{ session('status') ?? session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <style>
        .account-card-item {
            background: #ffffff;
            border: 1px solid #e9ecef;
            border-radius: 14px;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .account-card-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.07);
        }

        .account-card-item.is-inactive {
            opacity: 0.72;
            background: #f8f9fa;
        }

        .account-icon-box {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
    </style>

    {{-- Header Ringkasan & Tombol Tambah Akun --}}
    <div class="table-card-custom mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 p-md-4">
            <div>
                <div class="text-muted small mb-1">Total Saldo Aktif Keluarga ({{ $activeAccounts->count() }} Akun Aktif)</div>
                <h3 class="fw-bold mb-0">Rp {{ number_format($totalActiveBalance, 0, ',', '.') }}</h3>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                {{-- Filter Status (Opsional) --}}
                <select id="accountStatusFilter" class="btn-table-action">
                    <option value="all">Semua Status ({{ $accounts->count() }})</option>
                    <option value="active">Aktif ({{ $activeAccounts->count() }})</option>
                    <option value="inactive">Nonaktif ({{ $accounts->count() - $activeAccounts->count() }})</option>
                </select>

                <a href="{{ route('bank-accounts.create') }}"
                    class="btn btn-custom btn-custom-primary btn-sm d-inline-flex align-items-center gap-1">
                    <i class="bi bi-plus-lg"></i> Add Account
                </a>
            </div>
        </div>
    </div>

    {{-- Grid Card Rekening --}}
    <div class="row g-3 g-md-4" id="accountCardsContainer">
        @forelse ($accounts as $account)
            @php
                $typeKey = strtolower($account->type ?? 'bank');
                $isActive = (bool) ($account->is_active ?? true);

                // Tentukan ikon dan warna lembut berdasarkan tipe akun
                [$iconClass, $bgStyle, $textStyle] = match (true) {
                    str_contains($typeKey, 'wallet') => ['bi-wallet2', '#e0f2fe', '#0284c7'],
                    str_contains($typeKey, 'cash'), str_contains($typeKey, 'tunai') => ['bi-cash-stack', '#dcfce7', '#16a34a'],
                    str_contains($typeKey, 'invest') => ['bi-graph-up-arrow', '#fef3c7', '#d97706'],
                    default => ['bi-bank', '#eef2ff', '#4f46e5'],
                };
            @endphp

            <div class="col-12 col-md-6 col-xl-4 account-card-col"
                data-status="{{ $isActive ? 'active' : 'inactive' }}">
                <div class="account-card-item h-100 p-4 d-flex flex-column justify-content-between {{ $isActive ? '' : 'is-inactive' }}">
                    {{-- Bagian Atas: Ikon, Nama Akun & Badge Status --}}
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="account-icon-box"
                                    style="background-color: {{ $bgStyle }}; color: {{ $textStyle }};">
                                    <i class="bi {{ $iconClass }}"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-0">{{ $account->name }}</h6>
                                    <div class="text-muted small">
                                        {{ ucfirst($account->type ?? 'Bank') }}
                                        @if (!empty($account->account_number))
                                            &bull; {{ $account->account_number }}
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @if ($isActive)
                                <span class="badge-table success">Active</span>
                            @else
                                <span class="badge-table danger">Inactive</span>
                            @endif
                        </div>

                        {{-- Bagian Tengah: Nominal Saldo --}}
                        <div class="my-3 pt-2">
                            <div class="text-muted small mb-1">Saldo</div>
                            <div class="fs-4 fw-bold text-dark">
                                Rp {{ number_format($account->balance, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    {{-- Bagian Bawah: Pemilik Akun & Tombol Aksi --}}
                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <div class="text-muted small d-flex align-items-center gap-1">
                            <i class="bi bi-person-circle"></i>
                            <span>{{ $account->user->name ?? 'Keluarga' }}</span>
                        </div>

                        <div class="d-flex align-items-center gap-1">
                            <a href="{{ route('bank-accounts.edit', $account->id) }}" class="table-btn-action"
                                title="Edit account">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="{{ route('bank-accounts.destroy', $account->id) }}" method="POST"
                                class="d-inline"
                                onsubmit="return confirm('Hapus rekening {{ $account->name }}? Rekening yang memiliki riwayat transaksi sebaiknya dinonaktifkan saja.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="table-btn-action delete border-0"
                                    title="Delete account">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="table-card-custom text-center py-5 px-3">
                    <div class="account-icon-box mx-auto mb-3"
                        style="background-color: #eef2ff; color: #4f46e5; width: 56px; height: 56px;">
                        <i class="bi bi-bank fs-4"></i>
                    </div>
                    <h5 class="fw-semibold mb-1">Belum Ada Rekening Terdaftar</h5>
                    <p class="text-muted mb-3">
                        Tambahkan rekening bank, e-wallet, atau dompet tunai untuk mulai mencatat transaksi keluarga.
                    </p>
                    <a href="{{ route('bank-accounts.create') }}"
                        class="btn btn-custom btn-custom-primary btn-sm d-inline-flex align-items-center gap-1">
                        <i class="bi bi-plus-lg"></i> Tambah Rekening Pertama
                    </a>
                </div>
            </div>
        @endforelse
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const statusFilter = document.getElementById('accountStatusFilter');
            const cardCols = document.querySelectorAll('.account-card-col');

            if (statusFilter) {
                statusFilter.addEventListener('change', function() {
                    const selected = this.value;
                    cardCols.forEach(col => {
                        const cardStatus = col.getAttribute('data-status');
                        col.style.display = (selected === 'all' || cardStatus === selected) ? '' : 'none';
                    });
                });
            }
        });
    </script>
@endsection