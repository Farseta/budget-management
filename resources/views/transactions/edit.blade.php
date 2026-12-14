@extends('template')

@section('content')
    @php
        $defaultType = !is_null($transaction->destination_account_id)
            ? 'transfer'
            : ($transaction->category?->type ?? 'expense');
        $selectedType = old('type', $defaultType);
        $formattedDate = $transaction->transaction_date
            ? \Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d')
            : date('Y-m-d');
    @endphp

    <div class="container-fluid py-4">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-8">
                <div class="card">
                    
                    <div class="card-body">
                        @if ($categories->isEmpty())
                            <div class="alert alert-warning py-2 mb-3">
                                <i class="bi bi-info-circle"></i> Belum ada kategori tersedia.
                                @if ($user->isParent())
                                    <a href="{{ route('categories.create') }}" class="fw-semibold text-decoration-underline">
                                        Buat kategori baru di sini
                                    </a>
                                    (atau pilih tipe <strong>Transfer</strong> karena transfer tidak memerlukan kategori).
                                @else
                                    Hubungi Parent untuk menambahkan kategori, atau gunakan tipe <strong>Transfer</strong>.
                                @endif
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('transactions.update', $transaction->id) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="type" class="form-label">Tipe Transaksi</label>
                                    <select name="type" id="type"
                                        class="form-select @error('type') is-invalid @enderror" required>
                                        <option value="" disabled {{ $selectedType ? '' : 'selected' }} hidden>-- Pilih
                                            Tipe Transaksi --</option>
                                        <option value="expense" {{ $selectedType === 'expense' ? 'selected' : '' }}>
                                            Pengeluaran (Expense)</option>
                                        <option value="income" {{ $selectedType === 'income' ? 'selected' : '' }}>
                                            Pemasukan (Income)</option>
                                        <option value="transfer" {{ $selectedType === 'transfer' ? 'selected' : '' }}>
                                            Transfer Antar-Akun</option>
                                    </select>
                                    @error('type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="transaction_date" class="form-label">Tanggal Transaksi</label>
                                    <input type="date" name="transaction_date" id="transaction_date"
                                        class="form-control @error('transaction_date') is-invalid @enderror"
                                        value="{{ $formattedDate }}" required>
                                    @error('transaction_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="account_id" id="account-label" class="form-label">Akun Sumber Dana</label>
                                    <select name="account_id" id="account_id"
                                        class="form-select @error('account_id') is-invalid @enderror" required>
                                        <option value="" disabled
                                            {{ old('account_id', $transaction->account_id) ? '' : 'selected' }} hidden>--
                                            Pilih Akun --</option>
                                        @foreach ($accounts as $account)
                                            <option value="{{ $account->id }}"
                                                {{ old('account_id', $transaction->account_id) == $account->id ? 'selected' : '' }}>
                                                {{ $account->name }} (Rp
                                                {{ number_format($account->balance, 0, ',', '.') }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('account_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 d-none" id="to-account-wrapper">
                                    <label for="destination_account_id" class="form-label">Akun Tujuan Transfer</label>
                                    <select name="destination_account_id" id="destination_account_id"
                                        class="form-select @error('destination_account_id') is-invalid @enderror">
                                        <option value="" disabled
                                            {{ old('destination_account_id', $transaction->destination_account_id) ? '' : 'selected' }}
                                            hidden>-- Pilih Akun Tujuan --</option>
                                        @foreach ($accounts as $account)
                                            <option value="{{ $account->id }}"
                                                {{ old('destination_account_id', $transaction->destination_account_id) == $account->id ? 'selected' : '' }}>
                                                {{ $account->name }} (Rp
                                                {{ number_format($account->balance, 0, ',', '.') }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('destination_account_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6" id="category-wrapper">
                                    <label for="category_id" class="form-label">Kategori</label>
                                    <select name="category_id" id="category_id"
                                        class="form-select @error('category_id') is-invalid @enderror">
                                        <option value="" disabled
                                            {{ old('category_id', $transaction->category_id) ? '' : 'selected' }} hidden>
                                            -- Pilih Kategori --</option>
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}" data-type="{{ $category->type ?? '' }}"
                                                {{ old('category_id', $transaction->category_id) == $category->id ? 'selected' : '' }}>
                                                {{ $category->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('category_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="amount" class="form-label">Nominal (Rp)</label>
                                    <input type="number" name="amount" id="amount" min="1" step="any"
                                        class="form-control @error('amount') is-invalid @enderror"
                                        placeholder="Contoh: 50000" value="{{ old('amount', (float) $transaction->amount) }}"
                                        required>
                                    @error('amount')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_emergency"
                                            id="is_emergency" value="1"
                                            {{ old('is_emergency', $transaction->is_emergency) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_emergency">
                                            Gunakan Dana Darurat (Emergency Fund)
                                        </label>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label for="description" class="form-label">Catatan / Keterangan</label>
                                    <textarea name="description" id="description" rows="3"
                                        class="form-control @error('description') is-invalid @enderror"
                                        placeholder="Opsional, misal: Belanja bulanan atau transfer tabungan">{{ old('description', $transaction->description) }}</textarea>
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <a href="{{ route('transactions.index') }}" class="btn btn-light">Batal</a>
                                <button type="submit" class="btn btn-custom btn-custom-primary">Perbarui Transaksi</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const typeSelect = document.getElementById('type');
            const categoryWrapper = document.getElementById('category-wrapper');
            const categorySelect = document.getElementById('category_id');
            const toAccountWrapper = document.getElementById('to-account-wrapper');
            const toAccountSelect = document.getElementById('destination_account_id');
            const accountLabel = document.getElementById('account-label');

            function updateFormFields() {
                const type = typeSelect.value;

                if (type === 'transfer') {
                    categoryWrapper.classList.add('d-none');
                    categorySelect.value = '';
                    categorySelect.required = false;

                    toAccountWrapper.classList.remove('d-none');
                    toAccountSelect.required = true;
                    accountLabel.textContent = 'Akun Asal';
                } else {
                    categoryWrapper.classList.remove('d-none');
                    categorySelect.required = true;

                    toAccountWrapper.classList.add('d-none');
                    toAccountSelect.value = '';
                    toAccountSelect.required = false;
                    accountLabel.textContent = type === 'income' ? 'Akun Tujuan Dana' : 'Akun Sumber Dana';
                }

                Array.from(categorySelect.options).forEach(option => {
                    if (!option.value) return;
                    const catType = option.getAttribute('data-type');
                    if (catType && type !== 'transfer') {
                        option.hidden = (catType !== type);
                        if (option.hidden && option.selected) {
                            categorySelect.value = '';
                        }
                    } else {
                        option.hidden = false;
                    }
                });
            }

            typeSelect.addEventListener('change', updateFormFields);
            updateFormFields();
        });
    </script>
@endsection