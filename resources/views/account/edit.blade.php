@extends('template')

@section('title', 'Edit Account')

@section('subtitle', 'Edit Existing Account')

@section('content')
    <div class="row g-4 mb-4 justify-content-center align-items-center">
        <div class="col-12 col-lg-6">
            <form action="{{ route('bank-accounts.update', $account->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="card border-light shadow-sm p-4 h-100">
                    <h5 class="card-title mb-4">Account Form</h5>

                    {{-- Account Name --}}
                    <div class="mb-3">
                        <label for="accountName" class="form-label-custom">Account Name</label>
                        <input type="text" class="form-control-custom" id="accountName" name="name"
                            value="{{ old('name', $account->name) }}" maxlength="100" required
                            placeholder="Contoh: BCA, GoPay, Dompet Tunai">
                        @error('name')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Account Type --}}
                    <div class="mb-3">
                        <label for="accountType" class="form-label-custom">Account Type</label>
                        <select class="form-select-custom" id="accountType" name="type" required>
                            <option value="" disabled>Select Account Type</option>
                            <option value="bank" {{ old('type', $account->type) == 'bank' ? 'selected' : '' }}>Bank</option>
                            <option value="ewallet" {{ old('type', $account->type) == 'ewallet' ? 'selected' : '' }}>E-Wallet</option>
                            <option value="cash" {{ old('type', $account->type) == 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="investment" {{ old('type', $account->type) == 'investment' ? 'selected' : '' }}>Investment</option>
                        </select>
                        @error('type')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Balance --}}
                    <div class="mb-3">
                        <label for="accountBalance" class="form-label-custom">Balance (Rp)</label>
                        <input type="number" class="form-control-custom" id="accountBalance" name="balance"
                            value="{{ old('balance', (float) $account->balance) }}" min="0" step="0.01" required
                            placeholder="0">
                        @error('balance')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Active Status Switch --}}
                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="isActive"
                                name="is_active" value="1"
                                {{ old('is_active', $account->is_active) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="isActive">
                                Akun Aktif (Active)
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">
                            Jika dinonaktifkan, akun ini tidak akan muncul di pilihan transaksi baru dan tidak dihitung dalam total saldo aktif, namun riwayat transaksi lamanya tetap tersimpan.
                        </small>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <button class="btn-custom btn-custom-primary" type="submit">Submit</button>
                        <a href="{{ route('bank-accounts.index') }}" class="btn-custom btn-custom-danger">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection