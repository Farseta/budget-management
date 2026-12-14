@extends('template')

@section('title', 'Transactions')

@section('subtitle', 'Manage your family transactions')

@section('content')
    @php
        $hasActiveFilter =
            request()->filled('search') || request()->filled('type') || request()->filled('transaction_date');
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

    <!-- START: Basic Table Card Container -->
    <div class="table-card-custom">
        <!-- Header Controls -->
        <form method="GET" action="{{ route('transactions.index') }}" class="table-header-control flex-wrap gap-2">
            <!-- Search bar -->
            <div class="table-search-box">
                <i class="bi bi-search table-search-icon"></i>
                <input type="text" name="search" value="{{ request('search') }}" class="table-search-input"
                    placeholder="Cari #TRX, user, akun, kategori, catatan...">
            </div>

            <!-- Action buttons / Filter options -->
            <div class="table-filter-group d-flex flex-wrap align-items-center gap-2">
                {{-- 1. Filter Type --}}
                <select name="type" class="btn-table-action" onchange="this.form.submit()">
                    <option value="">Semua Tipe</option>
                    <option value="income" {{ request('type') === 'income' ? 'selected' : '' }}>Income</option>
                    <option value="expense" {{ request('type') === 'expense' ? 'selected' : '' }}>Outcome / Expense</option>
                    <option value="transfer" {{ request('type') === 'transfer' ? 'selected' : '' }}>Transfer</option>
                </select>

                {{-- 2. Filter Transaction Date --}}
                <input type="date" name="transaction_date" value="{{ request('transaction_date') }}"
                    class="btn-table-action" title="Filter tanggal transaksi" onchange="this.form.submit()">

                @if ($hasActiveFilter)
                    <a href="{{ route('transactions.index') }}" class="btn-table-action text-danger text-decoration-none">
                        <i class="bi bi-x-circle"></i> Reset
                    </a>
                @endif

                <a href="{{ route('transactions.create') }}"
                    class="btn btn-custom btn-custom-primary btn-sm d-inline-flex align-items-center gap-1">
                    <i class="bi bi-plus-lg"></i> Add Transaction
                </a>
            </div>
        </form>

        <!-- Responsive Table Wrapper -->
        <div class="table-responsive">
            <table class="table-custom" id="transactionsTable">
                <thead>
                    <tr>
                        <th>Transaction ID</th>
                        <th>User</th>
                        <th>Type</th>
                        <th>Account</th>
                        <th>Money</th>
                        <th>Transaction Date</th>
                        <th>Use Emergency Fund</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        @php
                            $rawDate =
                                $transaction->transaction_date ?? ($transaction->date ?? $transaction->created_at);
                            $isEmergency =
                                (bool) ($transaction->use_emergency_fund ?? ($transaction->is_emergency ?? false));
                            $destinationAccount = $transaction->toAccount ?? ($transaction->destinationAccount ?? null);
                        @endphp
                        <tr>
                            <td class="table-order-id">#TRX-{{ str_pad($transaction->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td>
                                <div class="table-user-cell">
                                    <img src="{{ asset('assets/images/avatar.png') }}"
                                        alt="{{ $transaction->user->name ?? 'User' }}" class="table-user-avatar">
                                    <div>
                                        <div class="table-user-name">{{ $transaction->user->name ?? '-' }}</div>
                                        <div class="table-user-sub">{{ $transaction->user->email ?? '' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($transaction->category?->type === 'income')
                                    <span class="badge-table success">Income</span>
                                @elseif ($transaction->category?->type === 'expense')
                                    <span class="badge-table failed">Outcome</span>
                                @else
                                    <span class="badge-table warning">Transfer</span>
                                @endif

                                @if ($transaction->category)
                                    <div class="table-user-sub mt-1">{{ $transaction->category->name }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($destinationAccount)
                                    <div>{{ $transaction->account->name ?? '-' }}</div>
                                    <div class="table-user-sub">&rarr; {{ $destinationAccount->name ?? '-' }}</div>
                                @else
                                    {{ $transaction->account->name ?? '-' }}
                                @endif
                            </td>
                            <td
                                class="table-amount {{ $transaction->category?->type === 'income' ? 'text-success' : ($transaction->category?->type === 'expense' ? 'text-failed' : '') }}">
                                {{ $transaction->category?->type === 'income' ? '+' : ($transaction->category?->type === 'expense' ? '-' : '') }}
                                Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                            </td>
                            <td>{{ \Carbon\Carbon::parse($rawDate)->format('M d, Y') }}</td>
                            <td>
                                @if ($isEmergency)
                                    <span class="badge-table warning">Yes</span>
                                @else
                                    <span class="badge-table success">No</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex justify-content-center gap-1">
                                    <a href="{{ route('transactions.edit', $transaction->id) }}" class="table-btn-action"
                                        title="Edit row">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('transactions.destroy', $transaction->id) }}" method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Hapus transaksi ini? Saldo akun akan dikembalikan otomatis.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="table-btn-action delete border-0" title="Delete row">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                Belum ada data transaksi yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer Controls / Pagination -->
        {{ $transactions->links('vendor.pagination.table-custom') }}
    </div>
    <!-- END: Basic Table Card Container -->
@endsection
