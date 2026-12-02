@extends('layouts.app')
@section('judul', 'Profil')

@section('isi')
    <style>
        .password-field { position:relative; }
        .password-field input { padding-right:44px; }
        .password-toggle { position:absolute; top:50%; right:12px; display:flex; align-items:center; justify-content:center; padding:4px; border:0; background:transparent; color:var(--mu); cursor:pointer; transform:translateY(-50%); }
        .password-toggle svg { width:20px; height:20px; }
        .password-toggle [hidden] { display:none; }
        .password-toggle:focus-visible { outline:3px solid #6FA8E8; outline-offset:2px; border-radius:4px; }
    </style>

    @include('partials.judul', ['judul' => 'Profil saya', 'sub' => 'Data akun Anda di SIMOVDIN'])

    <div class="card" style="max-width:640px">
        <div style="display:flex; gap:14px; align-items:center; margin-bottom:6px">
            <span style="width:52px; height:52px; border-radius:50%; background:var(--pr2); color:var(--pr); display:grid; place-items:center; font-weight:700; font-size:20px">
                {{ strtoupper(mb_substr($u->nama_seksi, 0, 1)) }}
            </span>
            <div>
                <strong style="font-size:16px">{{ $u->nama_seksi }}</strong><br>
                <span class="b {{ $u->peran === 'admin' ? 'in' : 'ok' }}">{{ $u->label_peran }}</span>
            </div>
        </div>

        <form method="POST" action="{{ route('profil.simpan') }}">
            @csrf
            <label for="username">Username</label>
            <input id="username" value="{{ $u->username }}" readonly>

            <div class="row">
                <div>
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $u->email) }}">
                    @error('email') <div class="ferr">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="no_hp">No. HP</label>
                    <input id="no_hp" name="no_hp" value="{{ old('no_hp', $u->no_hp) }}">
                    @error('no_hp') <div class="ferr">{{ $message }}</div> @enderror
                </div>
            </div>
            <p class="note">Nama seksi dan username hanya dapat diubah oleh admin.</p>
            <button class="btn" type="submit">Simpan Profil</button>
        </form>
    </div>

    <div class="card" style="max-width:640px">
        <h3 style="margin-top:0">Ubah Kata Sandi</h3>
        <form method="POST" action="{{ route('profil.sandi') }}">
            @csrf
            <label for="sandi_lama">Kata sandi lama</label>
            <div class="password-field">
                <input id="sandi_lama" type="password" name="sandi_lama" autocomplete="current-password" required>
                <button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                        <path class="password-eye-slash" d="m3 3 18 18" hidden></path>
                    </svg>
                </button>
            </div>
            @error('sandi_lama') <div class="ferr">{{ $message }}</div> @enderror

            <div class="row">
                <div>
                    <label for="sandi_baru">Kata sandi baru (minimal 8 karakter)</label>
                    <div class="password-field">
                        <input id="sandi_baru" type="password" name="sandi_baru" autocomplete="new-password" required>
                        <button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                                <path class="password-eye-slash" d="m3 3 18 18" hidden></path>
                            </svg>
                        </button>
                    </div>
                    @error('sandi_baru') <div class="ferr">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="sandi_baru_confirmation">Ulangi kata sandi baru</label>
                    <div class="password-field">
                        <input id="sandi_baru_confirmation" type="password" name="sandi_baru_confirmation" autocomplete="new-password" required>
                        <button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                                <path class="password-eye-slash" d="m3 3 18 18" hidden></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <div style="margin-top:14px"><button class="btn" type="submit">Perbarui Kata Sandi</button></div>
        </form>
    </div>

    <script>
        document.querySelectorAll('.password-toggle').forEach((toggle) => {
            const passwordInput = toggle.closest('.password-field').querySelector('input');
            const passwordEyeSlash = toggle.querySelector('.password-eye-slash');

            toggle.addEventListener('click', () => {
                const isPasswordVisible = passwordInput.type === 'password';

                passwordInput.type = isPasswordVisible ? 'text' : 'password';
                toggle.setAttribute('aria-label', isPasswordVisible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                toggle.setAttribute('aria-pressed', String(isPasswordVisible));
                passwordEyeSlash.toggleAttribute('hidden', !isPasswordVisible);
            });
        });
    </script>
@endsection
