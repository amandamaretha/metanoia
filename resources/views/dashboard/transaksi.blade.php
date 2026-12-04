<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - Metanoia</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .bg-sidebar { background-color: #5C8A8A; }
        .text-sidebar-active { color: #5C8A8A; }
    </style>
</head>
<body class="bg-[#EAEAEA] h-screen font-sans relative">

    <div class="flex h-screen overflow-hidden">

        <!-- SIDEBAR -->
        <aside class="w-64 bg-sidebar flex flex-col text-white justify-between relative z-10">
            <div>
                <!-- Profile Section -->
                <div class="flex flex-col items-center mt-10 mb-8">
                    <div class="w-24 h-24 bg-blue-200 rounded-full flex items-center justify-center overflow-hidden border-4 border-white/20">
                        <img src="{{ $fotoPetugas }}" alt="Profile" class="w-full h-full object-cover">
                    </div>
                    <h2 class="mt-4 text-lg font-bold">{{ $namaPetugas }}</h2>
                </div>

                <!-- Navigation Menu -->
                <nav class="px-4 space-y-2">
                    <!-- Menu Dashboard -->
                    <a href="{{ route('pengelola.dashboard') }}"
                       class="flex items-center px-4 py-3 rounded-lg transition-colors {{ Request::routeIs('pengelola.dashboard') ? 'bg-gray-100 text-sidebar-active font-bold' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-house w-6"></i>
                        <span>Dashboard</span>
                    </a>

                    <!-- Menu Nasabah -->
                    <a href="{{ route('pengelola.nasabah') }}"
                       class="flex items-center px-4 py-3 rounded-lg transition-colors {{ Request::routeIs('pengelola.nasabah*') ? 'bg-gray-100 text-sidebar-active font-bold' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-users w-6"></i>
                        <span>Nasabah</span>
                    </a>

                    <!-- Menu Transaksi -->
                    <a href="{{ route('pengelola.transaksi') }}"
                       class="flex items-center px-4 py-3 rounded-lg transition-colors {{ Request::routeIs('pengelola.transaksi*') ? 'bg-gray-100 text-sidebar-active font-bold' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-money-bill-transfer w-6"></i>
                        <span>Transaksi</span>
                    </a>

                    <!-- Menu Penimbangan -->
                    <a href="{{ route('pengelola.penimbangan') }}"
                       class="flex items-center px-4 py-3 rounded-lg transition-colors {{ Request::routeIs('pengelola.penimbangan') ? 'bg-gray-100 text-sidebar-active font-bold' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-scale-balanced w-6"></i>
                        <span>Penimbangan</span>
                    </a>

                    <a href="{{ route('pengelola.detail-sampah') }}"
                        class="flex items-center px-4 py-3 rounded-lg transition-colors {{ Request::routeIs('pengelola.detail-sampah*') ? 'bg-gray-100 text-sidebar-active font-bold' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-trash w-6"></i>
                        <span>Detail Sampah</span>
                    </a>

                    <!-- Menu Laporan -->
                    <a href="{{ route('pengelola.laporan') }}"
                       class="flex items-center px-4 py-3 rounded-lg transition-colors {{ Request::routeIs('pengelola.laporan*') ? 'bg-gray-100 text-sidebar-active font-bold' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-file-lines w-6"></i>
                        <span>Laporan</span>
                    </a>
                </nav>
            </div>

            <div class="p-4 mb-4">
                <a href="{{ route('pengelola.pengaturan') }}"
                   class="flex items-center px-4 py-3 rounded-lg transition-colors {{ Request::routeIs('pengelola.pengaturan') ? 'bg-gray-100 text-sidebar-active font-bold' : 'hover:bg-white/10 font-semibold' }}">
                    <i class="fa-solid fa-gear w-6"></i>
                    <span>Pengaturan</span>
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="flex-1 p-10 overflow-y-auto relative z-0">
            <h1 class="text-[40px] font-extrabold text-black mb-8">Daftar Riwayat Transaksi</h1>

            <!-- PENCARIAN & TABEL CONTAINER -->
            <div class="space-y-6">

                <!-- Box Pencarian -->
                <div class="bg-white p-4 rounded-xl shadow-sm flex items-center justify-end">
                    <form method="GET" action="{{ route('pengelola.transaksi') }}" class="flex items-center gap-3 w-full max-w-md">
                        <div class="relative flex-1">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </span>
                            <input type="text" id="searchInput" name="q" value="{{ $q ?? '' }}" placeholder="Cari riwayat nasabah"
                                class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400 text-sm">
                        </div>
                        <button type="submit" class="bg-[#5FA8DC] hover:bg-blue-600 text-white px-8 py-2.5 rounded-lg text-sm font-semibold transition">
                            Cari
                        </button>
                    </form>
                </div>

                <!-- Box Tabel -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <div class="overflow-x-auto">
                        <table id="transaksiTable" class="w-full text-left text-sm border-collapse">
                            <thead>
                                <tr class="border-b-2 border-gray-200">
                                    <th class="py-3 px-4 text-black font-bold w-12">No</th>
                                    <th class="py-3 px-4 text-black font-bold">Nama Nasabah</th>
                                    <th class="py-3 px-4 text-black font-bold">Jenis Sampah</th>
                                    <th class="py-3 px-4 text-black font-bold">Berat(Kg)</th>
                                    <th class="py-3 px-4 text-black font-bold">Nilai</th>
                                    <th class="py-3 px-4 text-black font-bold">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($transaksiList as $index => $item)
                                    <tr class="{{ $index % 2 === 0 ? 'bg-gray-200/60 transaction-row' : 'transaction-row hover:bg-gray-50 transition' }}">
                                        <td class="py-3 px-4">{{ $transaksiList->firstItem() ? ($transaksiList->firstItem() + $index) : ($index + 1) }}</td>
                                        <td class="py-3 px-4 nasabah-name">{{ $item->nasabah->nama ?? '-' }}</td>
                                        <td class="py-3 px-4">{{ $item->jenisSampah->nama ?? '-' }} ({{ $item->jenisSampah->kode ?? '-' }})</td>
                                        <td class="py-3 px-4">{{ rtrim(rtrim(number_format((float) $item->berat, 2, ',', '.'), '0'), ',') }}</td>
                                        <td class="py-3 px-4">{{ number_format((int) $item->total_nilai, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4">{{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-6 text-center text-gray-500">Belum ada riwayat transaksi.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($transaksiList->hasPages())
                        <div class="mt-4">
                            {{ $transaksiList->links() }}
                        </div>
                    @endif
                </div>

                <!-- TOMBOL DOWNLOAD DATA -->
                <div class="flex justify-end mt-4">
                    <button type="button" onclick="window.location.href='{{ route('pengelola.transaksi.download', array_filter(['q' => $q ?? ''])) }}'" class="bg-[#6DC355] hover:bg-green-600 text-white font-bold py-3 px-8 rounded-lg shadow-sm transition-colors text-[16px]">
                        Download Data
                    </button>
                </div>
            </div>

        </main>
    </div>
</body>
</html>
