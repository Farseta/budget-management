@extends('template')

@section('title', 'Add Monthly Expectation')

@section('subtitle', 'Create New Monthly Target')

@section('content')
    <div class="row g-4 mb-4 justify-content-center align-items-center">
        <div class="col-12 col-lg-6">
            <form action="{{ route('monthly-expectations.store') }}" method="POST">
                @csrf

                <div class="card border-light shadow-sm p-4 h-100">
                    <h5 class="card-title mb-4">Monthly Expectation Form</h5>

                    {{-- Period Month --}}
                    <div class="mb-3">
                        <label for="periodMonth" class="form-label-custom">Periode Bulan</label>
                        <input type="month" class="form-control-custom" id="periodMonth" name="period_month"
                            value="{{ old('period_month', now()->format('Y-m')) }}" required>
                        @error('period_month')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Category --}}
                    <div class="mb-3">
                        <label for="categoryId" class="form-label-custom">Kategori</label>
                        <select class="form-select-custom" id="categoryId" name="category_id" required>
                            <option value="" {{ old('category_id') ? '' : 'selected' }} disabled>Pilih Kategori
                            </option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" data-type="{{ $category->type }}"
                                    {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }} ({{ ucfirst($category->type) }})
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Rule Type --}}
                    <div class="mb-3">
                        <label for="ruleType" class="form-label-custom">Jenis Aturan (Rule Type)</label>
                        <select class="form-select-custom" id="ruleType" name="rule_type" required>
                            <option value="" {{ old('rule_type') ? '' : 'selected' }} disabled>Pilih Jenis Aturan
                            </option>
                            <option value="max_limit" {{ old('rule_type') == 'max_limit' ? 'selected' : '' }}>
                                Max Limit — Batas Maksimal (Pengeluaran)
                            </option>
                            <option value="min_limit" {{ old('rule_type') == 'min_limit' ? 'selected' : '' }}>
                                Min Limit — Target Minimal (Pemasukan / Tabungan)
                            </option>
                        </select>
                        @error('rule_type')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Optional Account --}}
                    <div class="mb-3">
                        <label for="accountId" class="form-label-custom">Akun / Dompet Spesifik (Opsional)</label>
                        <select class="form-select-custom" id="accountId" name="account_id">
                            <option value="" {{ old('account_id') ? '' : 'selected' }}>
                                Semua Akun Keluarga (Global)
                            </option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}"
                                    {{ old('account_id') == $account->id ? 'selected' : '' }}>
                                    {{ $account->name }} ({{ strtoupper($account->type) }} —
                                    {{ $account->user->name ?? '' }})
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted d-block mt-1">
                            Biarkan pada <strong>Semua Akun Keluarga</strong> jika target berlaku untuk total transaksi
                            kategori di semua dompet.
                        </small>
                        @error('account_id')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Target Amount --}}
                    <div class="mb-4">
                        <label for="targetAmount" class="form-label-custom">Nominal Target (Rp)</label>
                        <input type="number" class="form-control-custom" id="targetAmount" name="target_amount"
                            value="{{ old('target_amount') }}" min="1" step="0.01" required
                            placeholder="Contoh: 1500000">
                        @error('target_amount')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <button class="btn-custom btn-custom-primary" type="submit">Submit</button>
                        <a href="{{ route('monthly-expectations.index') }}" class="btn-custom btn-custom-danger">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Otomatis menyarankan rule_type sesuai tipe kategori yang dipilih (tetap bisa diubah manual)
        document.getElementById('categoryId')?.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const catType = selectedOption?.getAttribute('data-type');
            const ruleSelect = document.getElementById('ruleType');

            if (catType === 'expense') {
                ruleSelect.value = 'max_limit';
            } else if (catType === 'income') {
                ruleSelect.value = 'min_limit';
            }
        });
    </script>
@endsection
