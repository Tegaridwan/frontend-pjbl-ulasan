@extends('layouts.penjual')
@section('title', 'Ulasan Pelanggan')

@section('isi')
<h1 class="text-3xl font-bold mb-1.5">Ulasan Pelanggan</h1>
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-7">
    <p class="text-sm text-[#6b7385]">Semua ulasan yang masuk ke toko.</p>
    <a href="{{ route('penjual.ulasan.export') }}"
       class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-[#2878eb] text-white text-sm font-bold hover:bg-blue-600">
        Export Excel
    </a>
</div>

@if(session('success'))
    <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
        <ul class="list-disc ml-4">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="border border-[#dde1ea] rounded-[40px] p-7 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr>
                    <th class="text-left px-3 py-2.5">Nama Pembeli</th>
                    <th class="text-left px-3 py-2.5">Rating</th>
                    <th class="text-left px-3 py-2.5">Komentar & Respon</th>
                    <th class="text-right px-3 py-2.5">Tanggal</th>
                    <th class="text-right px-3 py-2.5">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($ulasanList->sortByDesc('created_at') as $u)
                @php
                    $idUlasan = $u->Id_Ulasan ?? $u->id ?? '';
                @endphp
                <tr>
                    <!-- Nama Pembeli -->
                    <td class="px-3 py-5 border-t border-[#dde1ea] font-medium">{{ $u->Nama_Pembeli }}</td>

                    <!-- Rating Bintang -->
                    <td class="px-3 py-5 border-t border-[#dde1ea] text-[#f5a623]">{{ str_repeat('★', (int) $u->Rating) }}</td>

                    <!-- Komentar & Form Respon -->
                    <td class="px-3 py-5 border-t border-[#dde1ea]">
                        <div class="mb-2">{{ $u->Ulasan }}</div>

                        @if(!empty($u->respon))
                            <div class="mt-2 p-2.5 bg-gray-50 rounded-lg text-xs text-gray-700 border border-[#dde1ea] max-w-[460px]">
                                <span class="font-bold text-gray-900">Balasan Anda:</span> {{ $u->respon->Respon }}
                            </div>
                        @else
                            <form method="POST" action="{{ route('respon.store') }}" class="mt-2 flex items-center gap-2 max-w-[460px]">
                                @csrf
                                <input type="hidden" name="Id_Ulasan" value="{{ $idUlasan }}">
                                <input type="text" name="Respon" required placeholder="Tulis balasan..."
                                       class="flex-1 px-3 py-2 border border-[#dde1ea] rounded-lg text-xs outline-none focus:border-[#2878eb]">
                                <button type="submit"
                                        class="px-3.5 py-2 rounded-lg bg-[#0f172a] text-white text-xs font-bold hover:opacity-90 cursor-pointer">
                                    Kirim
                                </button>
                            </form>
                        @endif
                    </td>

                    <!-- Tanggal -->
                    <td class="px-3 py-5 border-t border-[#dde1ea] text-right text-[#6b7385] whitespace-nowrap">
                        {{ $u->created_at?->format('d M Y, H:i') }}
                    </td>

                    <!-- Aksi -->
                    <td class="px-3 py-5 border-t border-[#dde1ea] text-right"></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-[#6b7385]">Belum ada ulasan yang masuk untuk toko Anda.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection