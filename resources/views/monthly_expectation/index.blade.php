@extends('template')

@section('title', 'Monthly Expectations')

@section('subtitle', 'Set and monitor your family monthly financial targets and spending limits')

@section('content')
    @php
        $currentUser = $user ?? Auth::user();
        $hasActiveFilter = request()->filled('period_month') || request()->filled('rule_type');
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
        <form method="GET" action="{{ route('monthly-expectations.index') }}"
            class="table-header-control flex-wrap gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <label for="filterPeriod" class="text-muted small fw-semibold mb-0">Periode:</label>
                    <input type="month" name="period_month" id="filterPeriod" value="{{ request('period_month') }}"
                        class="btn-table-action" onchange="this.form.submit()">
                </div>

                <select name="rule_type" class="btn-table-action" onchange="this.form.submit()">
                    <option value="">Semua Aturan</option>
                    <option value="max_limit" {{ request('rule_type') === 'max_limit' ? 'selected' : '' }}>
                        Max Limit (Batas Maksimal)
                    </option>
                    <option value="min_limit" {{ request('rule_type') === 'min_limit' ? 'selected' : '' }}>
                        Min Limit (Target Minimal)
                    </option>
                </select>

                @if ($hasActiveFilter)
                    <a href="{{ route('monthly-expectations.index') }}"
                        class="btn-table-action text-danger text-decoration-none">
                        <i class="bi bi-x-circle"></i> Reset
                    </a>
                @endif
            </div>

            <div class="table-filter-group d-flex flex-wrap align-items-center gap-2">
                @if ($currentUser?->isParent())
                    <a href="{{ route('monthly-expectations.create') }}"
                        class="btn btn-custom btn-custom-primary btn-sm d-inline-flex align-items-center gap-1">
                        <i class="bi bi-plus-lg"></i> Add Target
                    </a>
                @endif
            </div>
        </form>

        <!-- Responsive Table Wrapper -->
        <div class="table-responsive">
            <table class="table-custom" id="expectationsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Period</th>
                        <th>Rule Type</th>
                        <th>Scope (Category / Account)</th>
                        <th>Target Amount</th>
                        <th>Progress / Realization</th>
                        @if ($currentUser?->isParent())
                            <th class="text-center">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expectations as $expectation)
                        @php
                            $periodRaw = \Illuminate\Support\Str::substr($expectation->period_month, 0, 7);
                            $periodFormatted = \Carbon\Carbon::createFromFormat('Y-m', $periodRaw)->translatedFormat(
                                'F Y',
                            );

                            $target = (float) $expectation->target_amount;
                            $actual = (float) ($expectation->actual_amount ?? ($expectation->realized_amount ?? 0));
                            $percentage = $target > 0 ? min(100, round(($actual / $target) * 100)) : 0;

                            $isMaxRule = $expectation->rule_type === 'max_limit';
                            $isOverLimit = $isMaxRule && $actual > $target;
                            $isAchieved = !$isMaxRule && $actual >= $target && $target > 0;

                            $barColor = match (true) {
                                $isOverLimit => 'bg-danger',
                                $isMaxRule && $percentage >= 80 => 'bg-warning',
                                $isAchieved => 'bg-success',
                                default => 'bg-primary',
                            };
                        @endphp
                        <tr>
                            <td class="table-order-id">#EXP-{{ str_pad($expectation->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td class="fw-semibold">{{ $periodFormatted }}</td>
                            <td>
                                @if ($isMaxRule)
                                    <span class="badge-table failed">Max Limit</span>
                                @else
                                    <span class="badge-table success">Min Limit</span>
                                @endif
                            </td>
                            <td>
                                @if (!empty($expectation->category))
                                    <div class="fw-medium">{{ $expectation->category->name }}</div>
                                    <div class="table-user-sub">Kategori</div>
                                @elseif (!empty($expectation->account))
                                    <div class="fw-medium">{{ $expectation->account->name }}</div>
                                    <div class="table-user-sub">Rekening</div>
                                @else
                                    <span class="text-muted">Seluruh Keuangan Keluarga</span>
                                @endif
                            </td>
                            <td class="table-amount fw-bold">
                                Rp {{ number_format($target, 0, ',', '.') }}
                            </td>
                            <td style="min-width: 190px;">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>Rp {{ number_format($actual, 0, ',', '.') }}</span>
                                    <span class="fw-semibold {{ $isOverLimit ? 'text-danger' : '' }}">
                                        {{ $target > 0 ? round(($actual / $target) * 100) : 0 }}%
                                    </span>
                                </div>
                                <div class="progress" style="height: 6px; border-radius: 999px;">
                                    <div class="progress-bar {{ $barColor }}" role="progressbar"
                                        style="width: {{ $percentage }}%;" aria-valuenow="{{ $percentage }}"
                                        aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </td>
                            @if ($currentUser?->isParent())
                                <td>
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="{{ route('monthly-expectations.edit', $expectation->id) }}"
                                            class="table-btn-action" title="Edit target">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('monthly-expectations.destroy', $expectation->id) }}"
                                            method="POST" class="d-inline"
                                            onsubmit="return confirm('Hapus target bulanan periode {{ $periodFormatted }} ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="table-btn-action delete border-0"
                                                title="Delete target">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $currentUser?->isParent() ? 7 : 6 }}" class="text-center py-4 text-muted">
                                Belum ada target anggaran bulanan yang ditetapkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer Controls / Pagination -->
        @if ($expectations instanceof \Illuminate\Pagination\LengthAwarePaginator)
            {{ $expectations->links('vendor.pagination.table-custom') }}
        @else
            <div class="table-footer-control">
                <span class="table-pagination-info">
                    Showing {{ $expectations->count() }} {{ Str::plural('entry', $expectations->count()) }}
                </span>
            </div>
        @endif
    </div>
    <!-- END: Basic Table Card Container -->
@endsection
