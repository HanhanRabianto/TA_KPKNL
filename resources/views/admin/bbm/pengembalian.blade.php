@extends('layouts.app')
@section('judul', 'Pengembalian Kupon BBM')

@section('isi')
    <h2>Lengkapi Pengembalian Kupon BBM</h2>

    <div class="card" style="max-width:720px">
        <p class="note">
            Kupon diberikan pada {{ $bbm->tgl_pemberian->format('d/m/Y') }} untuk
            {{ $bbm->kendaraan->plat }} — {{ $bbm->petugas }} ({{ $bbm->jumlah_kupon }} kupon).
        </p>

        <form method="POST" action="{{ route('admin.bbm.pengembalian.simpan', $bbm) }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')

            <label for="tgl_pengembalian">Tanggal pengembalian kupon</label>
            <input
                id="tgl_pengembalian"
                type="date"
                name="tgl_pengembalian"
                min="{{ $bbm->tgl_pemberian->format('Y-m-d') }}"
                value="{{ old('tgl_pengembalian') }}"
                required
            >
            @error('tgl_pengembalian') <div class="ferr">{{ $message }}</div> @enderror

            <label for="total">Total (Rp)</label>
            <input id="total" type="number" min="0" step="0.01" name="total" value="{{ old('total') }}" required>
            @error('total') <div class="ferr">{{ $message }}</div> @enderror

            <label for="foto_struk">Foto struk SPBU (opsional, JPG atau PNG, maksimal 4 MB)</label>
            <input id="foto_struk" type="file" name="foto_struk" accept="image/png,image/jpeg">
            @error('foto_struk') <div class="ferr">{{ $message }}</div> @enderror

            <div style="margin-top:16px">
                <button class="btn" type="submit">Simpan Pengembalian</button>
                <a class="btn s" href="{{ route('admin.bbm.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection
