@extends('layouts.app')
@section('title', 'Beranda')

@section('content')
@if(session('success'))
    <div class="mx-5 md:mx-[55px] mt-6 px-4 py-3 rounded-[10px] text-sm bg-[#e6f6ed] text-[#22a35a]">
        {{ session('success') }}
    </div>
@endif

<section class="bg-[linear-gradient(180deg,#82b4ff,#cfc4ff)] rounded-[40px] mx-4 md:mx-10 my-6 px-6 md:px-11 py-12">
    <h1 class="font-['Anton',sans-serif] font-normal text-4xl md:text-[44px] leading-tight">Temukan Penjual<br>Terbaik dari Ulasan Pembeli</h1>
    <p class="text-[#6b7385] mt-2.5 mb-4">Bantu pembeli lain dengan memberikan ulasan jujur.</p>
    <form id="formCari" class="flex max-w-[470px]">
        <input type="search" id="cari" placeholder="Cari nama penjual atau alamat..."
               class="flex-1 min-w-0 px-4 py-3.5 border border-[#dde1ea] rounded-l-[10px] outline-none bg-white text-sm">
        <button type="submit" aria-label="Cari penjual" class="w-12 bg-[#2878eb] text-white rounded-r-[10px]">⌕</button>
    </form>
</section>

<section id="daftar-penjual" class="px-5 md:px-[55px] pb-12">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
        <div>
            <h2 class="text-[26px] font-bold">Daftar Penjual</h2>
            <p class="text-sm text-[#6b7385]">Pilih penjual lalu isi ulasan tanpa login.</p>
        </div>

        <div class="flex items-center gap-2.5">
            <label for="filterKategori" class="text-sm font-bold text-[#334155]">Kategori:</label>
            <select id="filterKategori"
                    class="px-4 py-2.5 border border-[#dde1ea] rounded-[10px] text-sm bg-white outline-none focus:border-[#2878eb]">
                <option value="">Semua Kategori</option>
                @foreach($kategoris ?? [] as $kat)
                    @php
                        $idKat = $kat->Id_Kategori ?? $kat->id ?? '';
                        $namaKat = $kat->Nama_Kategori ?? $kat->nama_kategori ?? $kat->nama ?? '-';
                    @endphp
                    <option value="{{ $idKat }}">{{ $namaKat }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10">
        @forelse($penjualList as $i => $p)
            @php
                $rata = $p->ulasan->avg('Rating') ?? 0;
                $namaKategori = data_get($p, 'kategori.Nama_Kategori') ?? 'Umum';
            @endphp
            <div class="kartu-penjual border border-[#dde1ea] rounded-[40px] p-3 bg-white flex flex-col justify-between"
                 data-nama="{{ strtolower($p->Nama_Penjual . ' ' . $p->Alamat_Penjual) }}"
                 data-kategori="{{ $p->Id_Kategori ?? '' }}">
                <div>
                    <span class="inline-block mt-2 mx-1 px-3 py-1 rounded-full text-xs font-bold bg-[#eaf1ff] text-[#2878eb]">
                        {{ $namaKategori }}
                    </span>
                    <h3 class="text-base font-bold mt-2.5 mx-1 mb-2">{{ $p->Nama_Penjual }}</h3>
                    <small class="block text-sm text-[#6b7385] mx-1 mb-3.5 line-clamp-1">{{ $p->Alamat_Penjual }}</small>
                    <p class="text-[#f5a623] font-['Libre_Baskerville',serif] text-sm mx-1 mb-2.5">
                        ★ {{ number_format($rata, 1) }} ({{ $p->ulasan->count() }} ulasan)
                    </p>
                </div>
                <a href="{{ route('penjual.detail', $p->Id_Penjual) }}"
                   class="block w-full text-center py-2.5 rounded-lg font-bold border border-[#2878eb] text-[#2878eb] bg-white">Lihat Detail</a>
            </div>
        @empty
            <p class="col-span-full py-8 text-center text-[#6b7385]">Belum ada data penjual terdaftar.</p>
        @endforelse
    </div>

    <p id="tidakAda" class="hidden py-8 text-center text-[#6b7385]">Penjual tidak ditemukan.</p>
</section>

<script>
    function terapkanFilter() {
        const q = document.getElementById('cari').value.toLowerCase().trim();
        const kat = document.getElementById('filterKategori').value;
        let ada = false;

        document.querySelectorAll('.kartu-penjual').forEach(function (k) {
            const cocokNama = k.dataset.nama.includes(q);
            const cocokKat = !kat || k.dataset.kategori === kat;
            const tampil = cocokNama && cocokKat;
            k.classList.toggle('hidden', !tampil);
            if (tampil) ada = true;
        });

        document.getElementById('tidakAda').classList.toggle('hidden', ada || (q === '' && kat === ''));
    }

    document.getElementById('formCari').addEventListener('submit', function (event) {
        event.preventDefault();
        terapkanFilter();
    });
    document.getElementById('cari').addEventListener('input', terapkanFilter);
    document.getElementById('filterKategori').addEventListener('change', terapkanFilter);
</script>
@endsection