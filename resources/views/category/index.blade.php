@extends('template')

@section('title', 'Categories')

@section('subtitle', 'Manage your family transaction categories')

@section('content')
    @php
        $currentUser = $user ?? Auth::user();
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
        <form method="GET" action="{{ route('categories.index') }}" class="table-header-control">
            <!-- Search bar -->
            <div class="table-search-box">
                <i class="bi bi-search table-search-icon"></i>
                <input type="text" name="search" id="categorySearchInput" value="{{ request('search') }}"
                    class="table-search-input" placeholder="Search category name...">
            </div>

            <!-- Action buttons / Filter options -->
            <div class="table-filter-group d-flex flex-wrap align-items-center gap-2">
                <select name="type" id="categoryTypeFilter" class="btn-table-action" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <option value="income" {{ request('type') === 'income' ? 'selected' : '' }}>Income</option>
                    <option value="expense" {{ request('type') === 'expense' ? 'selected' : '' }}>Expense</option>
                </select>

                @if (request()->hasAny(['search', 'type']))
                    <a href="{{ route('categories.index') }}" class="btn-table-action text-danger text-decoration-none">
                        <i class="bi bi-x-circle"></i> Reset
                    </a>
                @endif

                @if ($currentUser?->isParent())
                    <a href="{{ route('categories.create') }}"
                        class="btn btn-custom btn-custom-primary btn-sm d-inline-flex align-items-center gap-1">
                        <i class="bi bi-plus-lg"></i> Add Category
                    </a>
                @endif
            </div>
        </form>

        <!-- Responsive Table Wrapper -->
        <div class="table-responsive">
            <table class="table-custom" id="categoriesTable">
                <thead>
                    <tr>
                        <th>Category ID</th>
                        <th>Category Name</th>
                        <th>Type</th>
                        <th>Created At</th>
                        @if ($currentUser?->isParent())
                            <th class="text-center">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr class="category-row" data-type="{{ $category->type }}">
                            <td class="table-order-id">#CAT-{{ str_pad($category->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td>
                                <div class="fw-semibold">{{ $category->name }}</div>
                            </td>
                            <td>
                                @if ($category->type === 'income')
                                    <span class="badge-table success">Income</span>
                                @else
                                    <span class="badge-table failed">Expense</span>
                                @endif
                            </td>
                            <td>{{ $category->created_at ? $category->created_at->format('M d, Y') : '-' }}</td>
                            @if ($currentUser?->isParent())
                                <td>
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="{{ route('categories.edit', $category->id) }}" class="table-btn-action"
                                            title="Edit category">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('categories.destroy', $category->id) }}" method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Hapus kategori {{ $category->name }}? Kategori yang masih dipakai transaksi tidak dapat dihapus.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="table-btn-action delete border-0"
                                                title="Delete category">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $currentUser?->isParent() ? 5 : 4 }}" class="text-center py-4 text-muted">
                                Belum ada kategori transaksi yang tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer Controls / Pagination -->
        @if ($categories instanceof \Illuminate\Pagination\LengthAwarePaginator)
            {{ $categories->links('vendor.pagination.table-custom') }}
        @else
            <div class="table-footer-control">
                <span class="table-pagination-info">
                    Showing {{ $categories->count() }} {{ Str::plural('entry', $categories->count()) }}
                </span>
            </div>
        @endif
    </div>
    <!-- END: Basic Table Card Container -->

    {{-- Pencarian instan langsung di halaman aktif --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('categorySearchInput');
            const rows = document.querySelectorAll('.category-row');

            searchInput.addEventListener('input', function() {
                const keyword = this.value.toLowerCase().trim();
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(keyword) ? '' : 'none';
                });
            });
        });
    </script>
@endsection