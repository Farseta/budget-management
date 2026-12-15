@extends('template')

@section('content')
    <div class="container-fluid p-0">
        <div class="mb-3">
            <h1 class="h3 d-inline align-middle">Pengaturan Profil & Keluarga</h1>
        </div>

        {{-- Notifikasi Sukses & Error --}}
        @if (session('status'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="row">
            {{-- KOLOM KIRI: INFORMASI PROFIL & UBAH KATA SANDI --}}
            <div class="col-lg-6">
                {{-- Card 1: Edit Profil & Foto --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Informasi Profil</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <div class="d-flex align-items-center mb-4">
                                <img id="avatarPreview"
                                    src="{{ $user->avatar ? asset($user->avatar) : asset('assets/images/avatar.png') }}"
                                    alt="{{ $user->name }}" class="rounded-circle me-3 border"
                                    style="width: 72px; height: 72px; object-fit: cover;">
                                <div>
                                    <h5 class="mb-1">{{ $user->name }}</h5>
                                    <span
                                        class="badge {{ $user->role === 'parent' ? 'bg-primary' : 'bg-info text-dark' }} text-uppercase">
                                        {{ $user->family_id ? $user->role : 'Akun Mandiri (Parent)' }}
                                    </span>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="avatar" class="form-label">Foto Profil (JPG, PNG, WebP — Maks. 2MB)</label>
                                <input type="file" class="form-control @error('avatar') is-invalid @enderror"
                                    id="avatar" name="avatar" accept="image/png, image/jpeg, image/webp">
                                @error('avatar')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="name" class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                    id="name" name="name" value="{{ old('name', $user->name) }}" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Alamat Email</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror"
                                    id="email" name="email" value="{{ old('email', $user->email) }}" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-custom-primary">Simpan Perubahan Profil</button>
                        </form>
                    </div>
                </div>

                {{-- Card 2: Ganti Kata Sandi --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Ubah Kata Sandi</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('profile.password') }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="current_password" class="form-label">Kata Sandi Saat Ini</label>
                                <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                                    id="current_password" name="current_password" required>
                                @error('current_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Kata Sandi Baru (Min. 8 karakter)</label>
                                <input type="password" class="form-control @error('password') is-invalid @enderror"
                                    id="password" name="password" required>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi Baru</label>
                                <input type="password" class="form-control" id="password_confirmation"
                                    name="password_confirmation" required>
                            </div>

                            <button type="submit" class="btn btn-custom-outline-primary">Perbarui Kata Sandi</button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN: MANAJEMEN KELUARGA --}}
            <div class="col-lg-6">
                @if ($user->family_id && $user->family)
                    {{-- KONDISI 1: SUDAH TERGABUNG DALAM KELUARGA --}}
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Keluarga: {{ $user->family->name }}</h5>
                            <span class="badge bg-success">Aktif</span>
                        </div>
                        <div class="card-body">
                            {{-- Kode Undangan (Hanya tampil untuk Parent) --}}
                            @if ($user->role === 'parent')
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Kode Undangan Anggota Keluarga</label>
                                    <div class="row g-2">
                                        <div class="col-sm-6">
                                            <div class="p-2 border rounded bg-light">
                                                <small class="text-muted d-block">Kode Orang Tua (Parent)</small>
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <code class="fs-6 fw-bold text-primary"
                                                        id="parentCode">{{ $user->family->parent_invite_code }}</code>
                                                    <button type="button"
                                                        class="btn btn-sm btn-custom btn-custom-outline-secondary"
                                                        onclick="copyInviteCode('parentCode', this)">Salin</button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="p-2 border rounded bg-light">
                                                <small class="text-muted d-block">Kode Anak (Child)</small>
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <code class="fs-6 fw-bold text-dark"
                                                        id="childCode">{{ $user->family->child_invite_code }}</code>
                                                    <button type="button"
                                                        class="btn btn-sm btn-custom btn-custom-outline-secondary"
                                                        onclick="copyInviteCode('childCode', this)">Salin</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Daftar Anggota Keluarga --}}
                            <h6 class="fw-bold mb-2">Anggota Keluarga ({{ $familyMembers->count() }})</h6>
                            <ul class="list-group mb-4">
                                @foreach ($familyMembers as $member)
                                    <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                        <div class="d-flex align-items-center flex-grow-1 overflow-hidden"
                                            style="min-width: 0;">
                                            <img src="{{ $member->avatar ? asset($member->avatar) : 'https://ui-avatars.com/api/?name=' . urlencode($member->name) . '&background=6c757d&color=fff&size=64' }}"
                                                alt="{{ $member->name }}"
                                                class="rounded-circle me-2 border flex-shrink-0"
                                                style="width: 36px; height: 36px; object-fit: cover;">
                                            <div class="overflow-hidden" style="min-width: 0;">
                                                <div class="text-truncate">
                                                    <span class="fw-semibold">{{ $member->name }}</span>
                                                    @if ($member->id === $user->id)
                                                        <small class="text-muted">(Anda)</small>
                                                    @endif
                                                </div>
                                                <small class="d-block text-muted text-truncate"
                                                    title="{{ $member->email }}">
                                                    {{ $member->email }}
                                                </small>
                                            </div>
                                        </div>
                                        <span
                                            class="badge {{ $member->role === 'parent' ? 'bg-primary' : 'bg-info text-dark' }} text-uppercase flex-shrink-0">
                                            {{ $member->role }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>

                            <hr>

                            {{-- Tombol Keluar Keluarga (Leave Family) --}}
                            @php
                                $leaveConfirmMsg =
                                    $user->role === 'child'
                                        ? "Yakin ingin keluar dari keluarga {$user->family->name}? Seluruh data transaksi, dompet, kategori, dan anggaran Anda selama menjadi Child akan di-reset dari nol sebagai akun mandiri."
                                        : "Yakin ingin keluar dari keluarga {$user->family->name}? Anda akan kembali menjadi akun mandiri.";
                            @endphp
                            <form action="{{ route('family.leave') }}" method="POST" class="mb-3"
                                onsubmit="return confirm('{{ $leaveConfirmMsg }}')">
                                @csrf
                                <button type="submit" class="btn btn-custom btn-custom-outline-danger w-100">
                                    Keluar dari Keluarga (Leave Family)
                                </button>
                            </form>

                            {{-- Zona Bahaya: Bubarkan Keluarga (Khusus Parent) --}}
                            @if ($user->role === 'parent')
                                <div class="border border-danger rounded p-3 bg-light">
                                    <h6 class="text-danger fw-bold mb-1">Bubarkan Keluarga</h6>
                                    <p class="small text-muted mb-2">
                                        Menghapus grup keluarga dan <strong>me-reset permanen seluruh dompet, transaksi,
                                            kategori, serta anggaran</strong> milik semua anggota kembali ke nol.
                                    </p>
                                    <form action="{{ route('family.disband') }}" method="POST"
                                        onsubmit="return confirm('PERINGATAN TERAKHIR: Seluruh data keuangan keluarga akan dihapus permanen dan tidak bisa dikembalikan. Lanjutkan?')">
                                        @csrf
                                        @method('DELETE')
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="confirm_disband"
                                                class="form-control @error('confirm_disband') is-invalid @enderror"
                                                placeholder="Ketik BUBARKAN" required>
                                            <button type="submit" class="btn btn-custom btn-custom-danger">Bubarkan &
                                                Reset</button>
                                        </div>
                                        @error('confirm_disband')
                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                        @enderror
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                @else
                    {{-- KONDISI 2: AKUN MANDIRI (BELUM TERGABUNG KELUARGA) --}}
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Buat Keluarga Baru</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small">
                                Buat grup keluarga untuk mengelola keuangan bersama pasangan dan anak. Anda otomatis menjadi
                                <strong>Parent</strong>.
                            </p>
                            <form action="{{ route('family.store') }}" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label for="family_name" class="form-label">Nama Keluarga</label>
                                    <input type="text" class="form-control @error('family_name') is-invalid @enderror"
                                        id="family_name" name="family_name" value="{{ old('family_name') }}"
                                        placeholder="Contoh: Keluarga Budi" required>
                                    @error('family_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <button type="submit" class="btn btn-success">Buat Keluarga</button>
                            </form>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Gabung ke Keluarga yang Ada</h5>
                        </div>
                        <div class="card-body">
                            <form action="{{ route('family.join') }}" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label for="invite_code" class="form-label">Kode Undangan</label>
                                    <input type="text"
                                        class="form-control text-uppercase @error('invite_code') is-invalid @enderror"
                                        id="invite_code" name="invite_code" value="{{ old('invite_code') }}"
                                        placeholder="Masukkan PRT-XXXXXX atau CHD-XXXXXX" required>
                                    @error('invite_code')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Opsi Khusus Parent (Kode berawalan PRT-) --}}
                                <div id="parentJoinOptions" class="mb-3 d-none">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="resetExpectations"
                                            name="reset_expectations" value="1"
                                            {{ old('reset_expectations') ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="resetExpectations">
                                            Mulai target anggaran bulanan dari nol (hapus target anggaran pribadi saya
                                            sebelumnya)
                                        </label>
                                    </div>
                                    <small class="text-muted d-block mt-1">
                                        *Kategori dengan nama dan tipe yang sama akan otomatis disatukan dengan kategori
                                        keluarga.
                                    </small>
                                </div>

                                {{-- Peringatan Wajib Child (Kode berawalan CHD-) --}}
                                <div id="childJoinWarning"
                                    class="alert alert-warning mb-3 {{ str_starts_with(strtoupper(old('invite_code', '')), 'CHD-') || $errors->has('confirm_child_reset') ? '' : 'd-none' }}">
                                    <div class="fw-bold mb-1">Perhatian: Anda akan bergabung sebagai Child</div>
                                    <ul class="small mb-2 ps-3">
                                        <li>Hak akses akun Anda akan turun menjadi <strong>Child</strong> (tidak bisa
                                            menambah/mengedit kategori maupun target anggaran).</li>
                                        <li>Seluruh data mandiri Anda sebelumnya (dompet, transaksi, kategori, dan anggaran)
                                            akan <strong>dihapus permanen</strong> agar akun dimulai dari nol.</li>
                                    </ul>
                                    <div class="form-check">
                                        <input class="form-check-input @error('confirm_child_reset') is-invalid @enderror"
                                            type="checkbox" id="confirmChildReset" name="confirm_child_reset"
                                            value="1">
                                        <label class="form-check-label small fw-semibold" for="confirmChildReset">
                                            Saya mengerti dan setuju memulai akun dari awal sebagai Child.
                                        </label>
                                        @error('confirm_child_reset')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary">Gabung Keluarga</button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        // Pratinjau foto profil langsung sebelum diunggah
        document.getElementById('avatar')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                document.getElementById('avatarPreview').src = URL.createObjectURL(file);
            }
        });

        // Salin kode undangan ke clipboard
        function copyInviteCode(elementId, button) {
            const codeText = document.getElementById(elementId).innerText;
            navigator.clipboard.writeText(codeText).then(() => {
                const originalText = button.innerText;
                button.innerText = 'Tersalin!';
                setTimeout(() => {
                    button.innerText = originalText;
                }, 1500);
            });
        }

        // Tampilkan opsi Parent vs Peringatan Child secara dinamis berdasarkan awalan kode
        document.addEventListener('DOMContentLoaded', function() {
            const codeInput = document.getElementById('invite_code');
            if (!codeInput) return;

            const parentOptions = document.getElementById('parentJoinOptions');
            const childWarning = document.getElementById('childJoinWarning');
            const confirmChildCheckbox = document.getElementById('confirmChildReset');

            function toggleJoinNotice() {
                const val = codeInput.value.trim().toUpperCase();

                if (val.startsWith('CHD-')) {
                    childWarning.classList.remove('d-none');
                    parentOptions.classList.add('d-none');
                    confirmChildCheckbox.required = true;
                } else if (val.startsWith('PRT-')) {
                    parentOptions.classList.remove('d-none');
                    childWarning.classList.add('d-none');
                    confirmChildCheckbox.required = false;
                    confirmChildCheckbox.checked = false;
                } else {
                    parentOptions.classList.add('d-none');
                    childWarning.classList.add('d-none');
                    confirmChildCheckbox.required = false;
                }
            }

            codeInput.addEventListener('input', toggleJoinNotice);
            toggleJoinNotice();
        });
    </script>
@endsection
