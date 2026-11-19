@php
    $editing = $rhk->exists;
    $action = $editing ? route('user-rhks.update', $rhk) : route('user-rhks.store');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div>
        <x-input-label for="rhk_text" value="RHK (Rencana Hasil Kerja)" />
        <textarea id="rhk_text" name="rhk_text" rows="3" required
                  class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                  placeholder="Contoh: Menyusun dan mengevaluasi dokumen pengadaan barang/jasa di lingkungan BPBJ.">{{ old('rhk_text', $rhk->rhk_text) }}</textarea>
        <x-input-error :messages="$errors->get('rhk_text')" class="mt-1" />
    </div>

    <div>
        <x-input-label for="iki_text" value="IKI (Indikator Kinerja Individu)" />
        <textarea id="iki_text" name="iki_text" rows="3" required
                  class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                  placeholder="Contoh: Persentase dokumen pengadaan yang diselesaikan tepat waktu (target 100%).">{{ old('iki_text', $rhk->iki_text) }}</textarea>
        <x-input-error :messages="$errors->get('iki_text')" class="mt-1" />
    </div>

    <div>
        <x-input-label for="rencana_aksi" value="Rencana Aksi" />
        <textarea id="rencana_aksi" name="rencana_aksi" rows="3" required
                  class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                  placeholder="Contoh: Koordinasi dengan PPK, verifikasi kelengkapan dokumen, dan pelaporan hasil pengadaan bulanan.">{{ old('rencana_aksi', $rhk->rencana_aksi) }}</textarea>
        <x-input-error :messages="$errors->get('rencana_aksi')" class="mt-1" />
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="tahun" value="Tahun" />
            <input id="tahun" name="tahun" type="number" min="2020" max="2100" required
                   value="{{ old('tahun', $rhk->tahun ?? now()->year) }}"
                   class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <x-input-error :messages="$errors->get('tahun')" class="mt-1" />
        </div>

        <div class="flex items-end">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1"
                       @checked((bool) old('is_active', $rhk->is_active ?? true))
                       class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                Jadikan RHK aktif
            </label>
        </div>
    </div>

    <div class="rounded-md border border-indigo-100 bg-indigo-50 px-4 py-3 text-xs text-indigo-800">
        AI akan membuatkan <strong>15 variasi kegiatan harian</strong> secara otomatis
        @if ($editing)
            setelah perubahan disimpan (gunakan tombol <strong>Generate Ulang Bank Kegiatan</strong> pada daftar RHK).
        @else
            setelah RHK disimpan. Proses ini membutuhkan koneksi ke server Ollama.
        @endif
    </div>

    <div class="flex items-center gap-3 pt-2">
        <x-primary-button>
            {{ $editing ? 'Simpan Perubahan' : 'Simpan RHK' }}
        </x-primary-button>
        <a href="{{ route('user-rhks.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-800">
            Batal
        </a>
    </div>
</form>
