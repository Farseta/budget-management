@extends('template')

@section('title', 'History')

@section('subtitle', 'Audit trail of your family financial activities')

@section('content')
    @php
        $hasActiveFilter =
            request()->filled('search') ||
            request()->filled('action') ||
            request()->filled('module') ||
            request()->filled('date');

        $moduleLabels = [
            'Transaction' => 'Transactions',
            'Account' => 'Bank Accounts',
            'Category' => 'Categories',
            'MonthlyExpectation' => 'Monthly Expectations',
            'Family' => 'Family',
        ];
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
        <form method="GET" action="{{ route('history.index') }}" class="table-header-control flex-wrap gap-2">
            <!-- Search bar -->
            <div class="table-search-box">
                <i class="bi bi-search table-search-icon"></i>
                <input type="text" name="search" value="{{ request('search') }}" class="table-search-input"
                    placeholder="Cari #LOG, user, modul, deskripsi...">
            </div>

            <!-- Filter options (Read-Only, tanpa tombol Add) -->
            <div class="table-filter-group d-flex flex-wrap align-items-center gap-2">
                {{-- 1. Filter Action --}}
                <select name="action" class="btn-table-action" onchange="this.form.submit()">
                    <option value="">Semua Aksi</option>
                    <option value="created" {{ request('action') === 'created' ? 'selected' : '' }}>Created</option>
                    <option value="updated" {{ request('action') === 'updated' ? 'selected' : '' }}>Updated</option>
                    <option value="deleted" {{ request('action') === 'deleted' ? 'selected' : '' }}>Deleted</option>
                </select>

                {{-- 2. Filter Module --}}
                <select name="module" class="btn-table-action" onchange="this.form.submit()">
                    <option value="">Semua Modul</option>
                    <option value="Transaction" {{ request('module') === 'Transaction' ? 'selected' : '' }}>Transactions
                    </option>
                    <option value="Account" {{ request('module') === 'Account' ? 'selected' : '' }}>Bank Accounts</option>
                    <option value="Category" {{ request('module') === 'Category' ? 'selected' : '' }}>Categories</option>
                    <option value="MonthlyExpectation" {{ request('module') === 'MonthlyExpectation' ? 'selected' : '' }}>
                        Monthly Expectations</option>
                    <option value="Family" {{ request('module') === 'Family' ? 'selected' : '' }}>Family</option>
                </select>

                {{-- 3. Filter Activity Date --}}
                <input type="date" name="date" value="{{ request('date') }}" class="btn-table-action"
                    title="Filter tanggal aktivitas" onchange="this.form.submit()">

                @if ($hasActiveFilter)
                    <a href="{{ route('history.index') }}" class="btn-table-action text-danger text-decoration-none">
                        <i class="bi bi-x-circle"></i> Reset
                    </a>
                @endif
            </div>
        </form>

        <!-- Responsive Table Wrapper -->
        <div class="table-responsive">
            <table class="table-custom" id="historiesTable">
                <thead>
                    <tr>
                        <th>Log ID</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Module</th>
                        <th>Description</th>
                        <th>Date &amp; Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($histories as $history)
                        @php
                            $avatarPath =
                                $history->user && $history->user->avatar
                                    ? asset($history->user->avatar)
                                    : asset('assets/images/avatar.png');

                            $displayName = $history->user->name ?? $history->actor_name;
                        @endphp
                        <tr>
                            <td class="table-order-id">#LOG-{{ str_pad($history->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td>
                                <div class="table-user-cell">
                                    <img src="{{ $avatarPath }}" alt="{{ $displayName }}" class="table-user-avatar">
                                    <div>
                                        <div class="table-user-name">{{ $displayName }}</div>
                                        <div class="table-user-sub">
                                            @if (!$history->user)
                                                Eks Anggota (Akun Dihapus)
                                            @elseif ($history->family_id && $history->user->family_id !== $history->family_id)
                                                Eks Anggota
                                            @else
                                                {{ ucfirst($history->user->role ?? 'Member') }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($history->action === 'created')
                                    <span class="badge-table success">Created</span>
                                @elseif ($history->action === 'updated')
                                    <span class="badge-table warning">Updated</span>
                                @elseif ($history->action === 'deleted')
                                    <span class="badge-table failed">Deleted</span>
                                @else
                                    <span class="badge-table">{{ ucfirst($history->action) }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-medium">{{ $moduleLabels[$history->module] ?? $history->module }}</div>
                            </td>
                            <td>{{ $history->description }}</td>
                            <td>
                                <div>{{ $history->created_at->format('M d, Y H:i') }}</div>
                                <div class="table-user-sub">{{ $history->created_at->diffForHumans() }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Belum ada catatan aktivitas yang terekam.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer Controls / Pagination -->
        {{ $histories->links('vendor.pagination.table-custom') }}
    </div>
    <!-- END: Basic Table Card Container -->
@endsection
