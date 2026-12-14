@extends('template')

@section('title', 'Add Account')

@section('subtitle', 'Create New Account')

@section('content')
    <div class="row g-4 mb-4 justify-content-center align-items-center">
        <div class="col-12 col-lg-6">
            <form action="{{ route('bank-accounts.store') }}" method="POST">
                @csrf

                <div class="card border-light shadow-sm p-4 h-100">
                    <h5 class="card-title mb-4">Account Form</h5>

                    {{-- Account Name --}}
                    <div class="mb-3">
                        <label for="accountName" class="form-label-custom">Account Name</label>
                        <input type="text" class="form-control-custom" id="accountName" name="name"
                            value="{{ old('name') }}" maxlength="100" required
                            placeholder="Contoh: BCA, GoPay, Dompet Tunai">
                        @error('name')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Account Type --}}
                    <div class="mb-3">
                        <label for="accountType" class="form-label-custom">Account Type</label>
                        <select class="form-select-custom" id="accountType" name="type" required>
                            <option value="" {{ old('type') ? '' : 'selected' }} disabled>Select Account Type</option>
                            <option value="bank" {{ old('type') == 'bank' ? 'selected' : '' }}>Bank</option>
                            <option value="ewallet" {{ old('type') == 'ewallet' ? 'selected' : '' }}>E-Wallet</option>
                            <option value="cash" {{ old('type') == 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="investment" {{ old('type') == 'investment' ? 'selected' : '' }}>Investment</option>
                        </select>
                        @error('type')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Initial Balance --}}
                    <div class="mb-4">
                        <label for="accountBalance" class="form-label-custom">Initial Balance (Rp)</label>
                        <input type="number" class="form-control-custom" id="accountBalance" name="balance"
                            value="{{ old('balance', 0) }}" min="0" step="0.01" required
                            placeholder="0">
                        @error('balance')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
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