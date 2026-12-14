@extends('template')

@section('title', 'Edit Category')

@section('subtitle', 'Edit Existing Category')

@section('content')


    <div class="row g-4 mb-4 justify-content-center align-items-center">

        <div class="col-12 col-lg-6 ">
            <form action="{{ route('categories.update', $category->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="card border-light shadow-sm p-4 h-100">
                    <h5 class="card-title mb-4">Category Form</h5>

                    <!-- Text input -->
                    <div class="mb-3">
                        <label for="basicText" class="form-label-custom">Category Name</label>
                        <input type="text" class="form-control-custom" id="basicText"
                            value="{{ old('name', $category->name) }}" name="name" required
                            placeholder="Enter category name">
                        @error('name')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>


                    <div class="mb-3">
                        <label for="selectControl" class="form-label-custom">Category Type</label>
                        <select class="form-select-custom" id="selectControl" name="type" required>
                            <option value="" disabled>Select Category Type</option>
                            <option value="income" {{ old('type', $category->type) == 'income' ? 'selected' : '' }}>Income</option>
                            <option value="expense" {{ old('type', $category->type) == 'expense' ? 'selected' : '' }}>Expense</option>
                        </select>
                        @error('type')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="isParentOnly"
                                name="is_parent_only" value="1"
                                {{ old('is_parent_only', $category->is_parent_only) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="isParentOnly">
                                Khusus Orang Tua (Parent Only)
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">
                            Jika diaktifkan, kategori ini beserta seluruh transaksinya tidak akan tampil pada akun Child.
                        </small>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-4">
                        <button class="btn-custom btn-custom-primary" type="submit">Submit</button>
                        <a href="{{ route('categories.index') }}" class="btn-custom btn-custom-danger">Cancel</a>

                    </div>
                </div>
            </form>
        </div>
    </div>

@endsection
