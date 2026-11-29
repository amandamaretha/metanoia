<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Metanoia</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .bg-sidebar { background-color: #5C8A8A; }
        .text-sidebar-active { color: #5C8A8A; }
        .tab-active { background-color: #15294B; color: #FFFFFF; }
        .tab-inactive { background-color: #FFFFFF; color: #1F2937; }
    </style>
</head>
<body class="bg-[#EAEAEA] h-screen overflow-hidden font-sans relative">

    <div class="flex h-screen overflow-hidden">

        <!-- SIDEBAR KETUA BANK SAMPAH -->
        <aside class="w-64 h-screen bg-sidebar flex flex-col justify-between text-white flex-shrink-0 shadow-xl overflow-y-auto">
            <div>
                <!-- Profile Section -->
                <div class="flex flex-col items-center mt-8 mb-8">
                    <div class="w-24 h-24 bg-[#1F2937] rounded-full flex items-center justify-center overflow-hidden border-4 border-white/20 shadow-md">
                        <img src="https://api.dicebear.com/7.x/avataaars/svg?seed=AmmirudinSuep&backgroundColor=1f2937" alt="Profile Ketua" class="w-full h-full object-cover">
                    </div>
                    <h2 class="mt-3 text-lg font-bold tracking-wide">Ammirudin suep</h2>
                </div>

                <!-- Navigation -->
                <nav class="px-4 space-y-2.5">
                    <a href="{{ route('ketua.dashboard') }}"
                       class="flex items-center px-4 py-3 rounded-xl transition-colors {{ Request::routeIs('ketua.dashboard') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-house w-7"></i>
                        <span class="text-sm">Dashboard</span>
                    </a>

                    <a href="{{ route('ketua.pengajuan-penarikan') }}"
                       class="flex items-center justify-between px-4 py-3 rounded-xl transition-colors {{ Request::routeIs('ketua.pengajuan-penarikan') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                        <div class="flex items-center">
                            <i class="fa-solid fa-hand-holding-dollar w-7"></i>
                            <span class="text-sm leading-tight">Pengajuan<br>Penarikan</span>
                        </div>
                        <span class="bg-[#D96B52] text-white text-[11px] font-bold w-5 h-5 rounded-full flex items-center justify-center shadow-sm">
                            {{ $jumlahPengajuanMenunggu ?? 0 }}
                        </span>
                    </a>

                    <a href="{{ route('ketua.data-petugas') }}"
                       class="flex items-center px-4 py-3 rounded-xl transition-colors {{ Request::routeIs('ketua.data-petugas') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-users-gear w-7"></i>
                        <span class="text-sm">Data Petugas</span>
                    </a>

                    <a href="{{ route('ketua.laporan') }}"
                       class="flex items-center px-4 py-3 rounded-xl transition-colors {{ Request::routeIs('ketua.laporan') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-file-lines w-7"></i>
                        <span class="text-sm">Laporan</span>
                    </a>
                </nav>
            </div>

            <!-- Menu Pengaturan (Bawah) -->
            <div class="px-4 pb-6 pt-4">
                <a href="{{ route('ketua.pengaturan') }}"
                   class="flex items-center px-4 py-3 rounded-xl transition-colors {{ Request::routeIs('ketua.pengaturan') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                    <i class="fa-solid fa-gear w-7"></i>
                    <span class="text-sm">Pengaturan</span>
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="flex-1 p-7 overflow-y-auto">
            <h1 class="text-3xl font-extrabold text-black mb-5 tracking-tight">Laporan</h1>

            <!-- TAB SWITCHER: SETORAN & PENJUALAN -->
            <div class="grid grid-cols-2 rounded-xl overflow-hidden shadow-sm border border-gray-300 mb-5">
                <button type="button"
                        id="btnTabSetoran"
                        onclick="gantiTabLaporan('setoran')"
                        class="py-2.5 text-sm font-extrabold tracking-wide transition tab-active">
                    Setoran
                </button>
                <button type="button"
                        id="btnTabPenjualan"
                        onclick="gantiTabLaporan('penjualan')"
                        class="py-2.5 text-sm font-extrabold tracking-wide transition tab-inactive">
                    Penjualan
                </button>
            </div>

            <!-- ========================================================= -->
            <!-- TAB 1: LAPORAN SETORAN NASABAH                            -->
            <!-- ========================================================= -->
            <div id="kontenSetoran" class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 space-y-5">

                <!-- Header Section -->
                <div>
                    <h2 class="text-base font-extrabold text-gray-900">Laporan Setoran Nasabah</h2>
                    <p class="text-[11px] text-gray-500">Ringkasan sampah yang disetorkan nasabah ke BSSE dalam satu pekan</p>
                </div>

                <!-- 4 Kartu Ringkasan Atas -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                    <!-- Card 1: Jumlah Transaksi -->
                    <div class="bg-[#E8F3E8] border border-green-200 rounded-xl p-3.5 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-white/80 text-[#234E2A] flex items-center justify-center text-lg shadow-sm flex-shrink-0">
                            <i class="fa-regular fa-file-lines"></i>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-700">Jumlah Transaksi</p>
                            <p class="text-xl font-extrabold text-gray-900 leading-tight">134</p>
                            <p class="text-[9px] font-semibold text-green-700 mt-0.5">
                                <i class="fa-solid fa-caret-up"></i> 12% <span class="text-gray-500 font-normal">Dari Pekan Sebelumnya</span>
                            </p>
                        </div>
                    </div>

                    <!-- Card 2: Total Berat Sampah -->
                    <div class="bg-[#E5EEF5] border border-blue-200 rounded-xl p-3.5 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-white/80 text-[#15294B] flex items-center justify-center text-lg shadow-sm flex-shrink-0">
                            <i class="fa-solid fa-scale-balanced"></i>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-700">Total Berat Sampah</p>
                            <p class="text-xl font-extrabold text-gray-900 leading-tight">543,5 Kg</p>
                            <p class="text-[9px] font-semibold text-green-700 mt-0.5">
                                <i class="fa-solid fa-caret-up"></i> 8% <span class="text-gray-500 font-normal">Dari Pekan Sebelumnya</span>
                            </p>
                        </div>
                    </div>

                    <!-- Card 3: Nilai Setoran (100%) -->
                    <div class="bg-[#ECE8F6] border border-purple-200 rounded-xl p-3.5 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-white/80 text-purple-800 flex items-center justify-center text-lg shadow-sm flex-shrink-0">
                            <i class="fa-solid fa-wallet"></i>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-700">Nilai Setoran (100%)</p>
                            <p class="text-base font-extrabold text-gray-900 leading-tight">Rp. 10.300.000</p>
                            <p class="text-[9px] font-semibold text-green-700 mt-0.5">
                                <i class="fa-solid fa-caret-up"></i> 15% <span class="text-gray-500 font-normal">Dari Pekan Sebelumnya</span>
                            </p>
                        </div>
                    </div>

                    <!-- Card 4: Bagian Nasabah (90%) -->
                    <div class="bg-[#F9E7EC] border border-pink-200 rounded-xl p-3.5 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-white/80 text-pink-800 flex items-center justify-center text-lg shadow-sm flex-shrink-0">
                            <i class="fa-solid fa-users"></i>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-700">Bagian Nasabah (90%)</p>
                            <p class="text-base font-extrabold text-gray-900 leading-tight">Rp. 1.300.000</p>
                            <p class="text-[9px] font-semibold text-green-700 mt-0.5">
                                <i class="fa-solid fa-caret-up"></i> 15% <span class="text-gray-500 font-normal">Dari Pekan Sebelumnya</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Grid 2 Grafik: Nilai Setoran per Kategori & Persentase Berat per Kategori -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">

                    <!-- Grafik Batang Vertikal (Kiri) -->
                    <div class="lg:col-span-6 bg-[#FAFAFA] rounded-xl p-4 border border-gray-200">
                        <h3 class="text-xs font-bold text-gray-800 mb-3">Nilai Setoran per Kategori</h3>

                        <div class="flex items-end gap-2 h-40 border-b border-gray-200 pb-1">
                            <!-- Y-Axis -->
                            <div class="flex flex-col justify-between h-full text-[9px] text-gray-400 pr-1">
                                <span>100</span><span>80</span><span>60</span><span>40</span><span>20</span><span>0</span>
                            </div>

                            <!-- 5 Batang Kategori -->
                            <div class="flex-1 grid grid-cols-5 gap-4 h-full items-end px-3">
                                <div class="flex flex-col items-center justify-end h-full">
                                    <div class="w-full max-w-[30px] bg-[#3B66D4] rounded-t-sm" style="height: 20%"></div>
                                </div>
                                <div class="flex flex-col items-center justify-end h-full">
                                    <div class="w-full max-w-[30px] bg-[#3B66D4] rounded-t-sm" style="height: 40%"></div>
                                </div>
                                <div class="flex flex-col items-center justify-end h-full">
                                    <div class="w-full max-w-[30px] bg-[#3B66D4] rounded-t-sm" style="height: 80%"></div>
                                </div>
                                <div class="flex flex-col items-center justify-end h-full">
                                    <div class="w-full max-w-[30px] bg-[#3B66D4] rounded-t-sm" style="height: 22%"></div>
                                </div>
                                <div class="flex flex-col items-center justify-end h-full">
                                    <div class="w-full max-w-[30px] bg-[#3B66D4] rounded-t-sm" style="height: 82%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- X-Axis Labels -->
                        <div class="flex pl-6 text-[10px] text-gray-600 font-medium mt-1.5">
                            <div class="flex-1 grid grid-cols-5 text-center">
                                <span>Plastik</span><span>Kertas</span><span>Logam</span><span>Kaca</span><span>Lainnya</span>
                            </div>
                        </div>
                    </div>

                    <!-- Grafik Donut Persentase Berat (Kanan) -->
                    <div class="lg:col-span-6 bg-[#FAFAFA] rounded-xl p-4 border border-gray-200 flex flex-col justify-between">
                        <h3 class="text-xs font-bold text-gray-800 mb-2">Persentase Berat per Kategori</h3>

                        <div class="flex items-center justify-around my-auto py-1">
                            <!-- Donut SVG -->
                            <div class="relative w-36 h-36 flex items-center justify-center">
                                <svg viewBox="0 0 36 36" class="w-full h-full -rotate-90">
                                    <!-- Plastik (42%) -->
                                    <circle cx="18" cy="18" r="14" fill="transparent" stroke="#2F66D4" stroke-width="5.5" stroke-dasharray="42 58" stroke-dashoffset="0"></circle>
                                    <!-- Kertas (25%) -->
                                    <circle cx="18" cy="18" r="14" fill="transparent" stroke="#E58E8A" stroke-width="5.5" stroke-dasharray="25 75" stroke-dashoffset="-42"></circle>
                                    <!-- Logam (13%) -->
                                    <circle cx="18" cy="18" r="14" fill="transparent" stroke="#55B2A8" stroke-width="5.5" stroke-dasharray="13 87" stroke-dashoffset="-67"></circle>
                                    <!-- Kaca (10%) -->
                                    <circle cx="18" cy="18" r="14" fill="transparent" stroke="#DFC197" stroke-width="5.5" stroke-dasharray="10 90" stroke-dashoffset="-80"></circle>
                                    <!-- Lainnya (10%) -->
                                    <circle cx="18" cy="18" r="14" fill="transparent" stroke="#E07B39" stroke-width="5.5" stroke-dasharray="10 90" stroke-dashoffset="-90"></circle>
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                    <span class="text-xs font-extrabold text-gray-900">543,5 Kg</span>
                                    <span class="text-[9px] text-gray-500">Total Berat</span>
                                </div>
                            </div>

                            <!-- Legend Kanan -->
                            <div class="space-y-2 text-[11px] font-medium text-gray-700">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#2F66D4] inline-block"></span>
                                    <span>Plastik</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#E58E8A] inline-block"></span>
                                    <span>Kertas</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#55B2A8] inline-block"></span>
                                    <span>Logam</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#DFC197] inline-block"></span>
                                    <span>Kaca</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#E07B39] inline-block"></span>
                                    <span>Lainnya</span>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Tabel Rincian Setoran -->
                <div class="overflow-x-auto border border-gray-200 rounded-lg">
                    <table class="w-full text-left border-collapse text-[11px]" id="tabelLaporanSetoran">
                        <thead>
                            <tr class="bg-[#8DA7BE] text-gray-900 font-bold">
                                <th class="py-2.5 px-3 text-center">No</th>
                                <th class="py-2.5 px-3">Jenis Sampah</th>
                                <th class="py-2.5 px-3 text-center">Kategori</th>
                                <th class="py-2.5 px-3 text-center">Jumlah Transaksi</th>
                                <th class="py-2.5 px-3 text-center">Total Berat (Kg)</th>
                                <th class="py-2.5 px-3 text-right">Harga/Kg (Rp)</th>
                                <th class="py-2.5 px-3 text-right">Nilai Setoran (Rp)</th>
                                <th class="py-2.5 px-3 text-right">Bagian Nasabah 90% (Rp)</th>
                                <th class="py-2.5 px-3 text-right">Bagian BSSE 10% (Rp)</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyLaporanSetoran" class="divide-y divide-gray-200 text-gray-700">
                            <!-- Dirender via JS -->
                        </tbody>
                    </table>
                </div>

                <!-- Tombol Download Data -->
                <div class="flex justify-end">
                    <button type="button"
                            onclick="downloadCSVSetoran()"
                            class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold text-xs px-5 py-2 rounded-md shadow-sm transition flex items-center gap-2">
                        <i class="fa-solid fa-download text-[11px]"></i>
                        <span>Download Data</span>
                    </button>
                </div>

            </div>

            <!-- ========================================================= -->
            <!-- TAB 2: PENJUALAN KE BSI                                   -->
            <!-- ========================================================= -->
            <div id="kontenPenjualan" class="hidden bg-white rounded-xl p-6 shadow-sm border border-gray-200 space-y-6">

                <!-- Header Section -->
                <div>
                    <h2 class="text-base font-extrabold text-gray-900">Penjualan ke BSI</h2>
                    <p class="text-[11px] text-gray-500">Catatan pengangkutan sampah dari BSSE ke Bank Sampah Induk (BSI)</p>
                </div>

                <!-- Banner Persiapan Penjualan & Rincian Stok -->
                <div class="bg-[#EFE2CE] border border-[#DFC7A7] rounded-xl p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">

                    <!-- Kolom Kiri: Progress Persiapan -->
                    <div class="lg:col-span-6">
                        <p class="text-xs font-bold text-gray-800 mb-1">Persiapan Penjualan ke BSI</p>
                        <div class="flex items-baseline gap-1.5 mb-2">
                            <span class="text-2xl font-extrabold text-gray-900">85 Kg</span>
                            <span class="text-sm font-bold text-gray-600">/ 100 Kg</span>
                        </div>

                        <!-- Progress Bar -->
                        <div class="w-full bg-gray-300/80 h-3 rounded-full overflow-hidden mb-2">
                            <div class="bg-[#4E8B57] h-full rounded-full" style="width: 85%"></div>
                        </div>

                        <p class="text-[10px] text-gray-600">Masih membutuhkan 15 Kg untuk mencapai batas minimum pengangkutan</p>
                    </div>

                    <!-- Kolom Kanan: Rincian Stok Saat Ini -->
                    <div class="lg:col-span-6">
                        <div class="flex items-center justify-between mb-2.5">
                            <span class="text-xs font-bold text-gray-800">Rincian stok saat ini</span>
                            <span class="text-xs font-extrabold text-gray-900">Total : 85 Kg</span>
                        </div>

                        <div class="grid grid-cols-5 gap-2 text-center">
                            <div class="bg-[#DCE7F7] border border-blue-200 rounded-lg py-2.5 px-1">
                                <p class="text-[10px] font-bold text-blue-900">Plastik</p>
                                <p class="text-xs font-extrabold text-gray-900 mt-1">32,5 Kg</p>
                            </div>
                            <div class="bg-[#F6DFDF] border border-red-200 rounded-lg py-2.5 px-1">
                                <p class="text-[10px] font-bold text-red-900">Kertas</p>
                                <p class="text-xs font-extrabold text-gray-900 mt-1">18 Kg</p>
                            </div>
                            <div class="bg-[#D9EFEA] border border-teal-200 rounded-lg py-2.5 px-1">
                                <p class="text-[10px] font-bold text-teal-900">Logam</p>
                                <p class="text-xs font-extrabold text-gray-900 mt-1">20 Kg</p>
                            </div>
                            <div class="bg-[#F5E9D6] border border-amber-200 rounded-lg py-2.5 px-1">
                                <p class="text-[10px] font-bold text-amber-900">Kaca</p>
                                <p class="text-xs font-extrabold text-gray-900 mt-1">10 Kg</p>
                            </div>
                            <div class="bg-[#E2E4F6] border border-indigo-200 rounded-lg py-2.5 px-1">
                                <p class="text-[10px] font-bold text-indigo-900">Lainnya</p>
                                <p class="text-xs font-extrabold text-gray-900 mt-1">4,5 Kg</p>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Riwayat Penjualan ke BSI -->
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-extrabold text-gray-900">Riwayat Penjualan ke BSI</h3>
                            <p class="text-[11px] text-gray-500">Daftar pengangkutan dan detail sampah yang dijual ke Bank Sampah Induk (BSI)</p>
                        </div>

                        <button type="button"
                                onclick="downloadCSVPenjualan()"
                                class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold text-xs px-5 py-2 rounded-md shadow-sm transition flex items-center gap-2">
                            <i class="fa-solid fa-download text-[11px]"></i>
                            <span>Download Data</span>
                        </button>
                    </div>

                    <!-- Tabel Riwayat Penjualan -->
                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="w-full text-center border-collapse text-xs">
                            <thead>
                                <tr class="bg-[#8DA7BE] text-gray-900 font-bold">
                                    <th class="py-2.5 px-4 w-16">No</th>
                                    <th class="py-2.5 px-4">No Transaksi</th>
                                    <th class="py-2.5 px-4">Tanggal Pengangkutan</th>
                                    <th class="py-2.5 px-4">Total Berat (Kg)</th>
                                    <th class="py-2.5 px-4">Total Nilai (Rp)</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyLaporanPenjualan" class="divide-y divide-gray-200 text-gray-700">
                                <!-- Dirender via JS -->
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

        </main>
    </div>

    <script>
        // Data Tabel Laporan Setoran sesuai Figma
        const dataLaporanSetoran = [
            { jenis: 'Botol Plastik (P06)', kategori: 'Plastik', transaksi: 24, berat: '65,4', harga: '2.000', nilai: '130.800', nasabah: '117.720', bsse: '13.080' },
            { jenis: 'Pot Kembang (P14)', kategori: 'Plastik', transaksi: 24, berat: '65,4', harga: '2.000', nilai: '130.800', nasabah: '117.720', bsse: '13.080' },
            { jenis: 'Majalah/Buku/Kardus (K03)', kategori: 'Kertas', transaksi: 24, berat: '65,4', harga: '2.000', nilai: '130.800', nasabah: '117.720', bsse: '13.080' },
            { jenis: 'Besi (L01)', kategori: 'Logam', transaksi: 24, berat: '65,4', harga: '2.000', nilai: '130.800', nasabah: '117.720', bsse: '13.080' },
            { jenis: 'Gelas/Botol/Kaca (G05)', kategori: 'Kaca', transaksi: 24, berat: '65,4', harga: '2.000', nilai: '130.800', nasabah: '117.720', bsse: '13.080' },
            { jenis: 'Kaca (G01)', kategori: 'Kaca', transaksi: 24, berat: '65,4', harga: '2.000', nilai: '130.800', nasabah: '117.720', bsse: '13.080' },
            { jenis: 'Botol Kecap (B11)', kategori: 'Lainnya', transaksi: 24, berat: '65,4', harga: '2.000', nilai: '130.800', nasabah: '117.720', bsse: '13.080' },
            { jenis: 'Tas/Kasur/Bantal (S02)', kategori: 'Lainnya', transaksi: 24, berat: '65,4', harga: '2.000', nilai: '130.800', nasabah: '117.720', bsse: '13.080' },
        ];

        // Data Tabel Riwayat Penjualan ke BSI sesuai Figma
        const dataLaporanPenjualan = [
            { noTransaksi: 'T00001', tanggal: '28/07/2026', berat: '125,5', nilai: '400.000' },
            { noTransaksi: 'T00002', tanggal: '05/08/2026', berat: '110', nilai: '340.000' },
            { noTransaksi: 'T00003', tanggal: '17/08/2026', berat: '105', nilai: '320.000' },
            { noTransaksi: 'T00004', tanggal: '03/09/2026', berat: '250', nilai: '930.000' },
            { noTransaksi: 'T00005', tanggal: '21/09/2026', berat: '160', nilai: '670.000' },
            { noTransaksi: 'T00006', tanggal: '05/10/2026', berat: '190', nilai: '740.000' },
            { noTransaksi: 'T00007', tanggal: '19/10/2026', berat: '230', nilai: '900.500' },
        ];

        function badgeKategori(kat) {
            const styles = {
                'Plastik': 'bg-[#2F66D4] text-white',
                'Kertas': 'bg-[#E58E8A] text-white',
                'Logam': 'bg-[#55B2A8] text-white',
                'Kaca': 'bg-[#DFC197] text-gray-800',
                'Lainnya': 'bg-[#3EA8E5] text-white',
            };
            const cls = styles[kat] || 'bg-gray-200 text-gray-800';
            return `<span class="inline-block ${cls} font-bold px-2.5 py-0.5 rounded-full text-[9px] w-16 text-center">${kat}</span>`;
        }

        function renderTabelLaporan() {
            // Render Setoran
            document.getElementById('tbodyLaporanSetoran').innerHTML = dataLaporanSetoran.map((item, idx) => `
                <tr class="${idx % 2 === 1 ? 'bg-gray-50' : 'bg-white'} hover:bg-gray-100/70">
                    <td class="py-2 px-3 text-center font-medium">${idx + 1}</td>
                    <td class="py-2 px-3 font-medium">${item.jenis}</td>
                    <td class="py-2 px-3 text-center">${badgeKategori(item.kategori)}</td>
                    <td class="py-2 px-3 text-center">${item.transaksi}</td>
                    <td class="py-2 px-3 text-center">${item.berat}</td>
                    <td class="py-2 px-3 text-right">${item.harga}</td>
                    <td class="py-2 px-3 text-right font-medium">${item.nilai}</td>
                    <td class="py-2 px-3 text-right">${item.nasabah}</td>
                    <td class="py-2 px-3 text-right">${item.bsse}</td>
                </tr>
            `).join('');

            // Render Penjualan
            document.getElementById('tbodyLaporanPenjualan').innerHTML = dataLaporanPenjualan.map((item, idx) => `
                <tr class="${idx % 2 === 1 ? 'bg-gray-50' : 'bg-white'} hover:bg-gray-100/70">
                    <td class="py-2.5 px-4 font-medium">${idx + 1}</td>
                    <td class="py-2.5 px-4 font-semibold">${item.noTransaksi}</td>
                    <td class="py-2.5 px-4">${item.tanggal}</td>
                    <td class="py-2.5 px-4">${item.berat}</td>
                    <td class="py-2.5 px-4 font-semibold">${item.nilai}</td>
                </tr>
            `).join('');
        }

        // Switcher Tab Setoran / Penjualan
        function gantiTabLaporan(tab) {
            const btnSetoran = document.getElementById('btnTabSetoran');
            const btnPenjualan = document.getElementById('btnTabPenjualan');
            const kontenSetoran = document.getElementById('kontenSetoran');
            const kontenPenjualan = document.getElementById('kontenPenjualan');

            if (tab === 'setoran') {
                btnSetoran.classList.add('tab-active');
                btnSetoran.classList.remove('tab-inactive');
                btnPenjualan.classList.add('tab-inactive');
                btnPenjualan.classList.remove('tab-active');

                kontenSetoran.classList.remove('hidden');
                kontenPenjualan.classList.add('hidden');
            } else {
                btnPenjualan.classList.add('tab-active');
                btnPenjualan.classList.remove('tab-inactive');
                btnSetoran.classList.add('tab-inactive');
                btnSetoran.classList.remove('tab-active');

                kontenPenjualan.classList.remove('hidden');
                kontenSetoran.classList.add('hidden');
            }
        }

        // Fungsi Unduh CSV Setoran
        function downloadCSVSetoran() {
            const header = ['No', 'Jenis Sampah', 'Kategori', 'Jumlah Transaksi', 'Total Berat (Kg)', 'Harga/Kg (Rp)', 'Nilai Setoran (Rp)', 'Bagian Nasabah 90% (Rp)', 'Bagian BSSE 10% (Rp)'];
            const rows = dataLaporanSetoran.map((r, i) => [
                i + 1, `"${r.jenis}"`, r.kategori, r.transaksi, `"${r.berat}"`, `"${r.harga}"`, `"${r.nilai}"`, `"${r.nasabah}"`, `"${r.bsse}"`
            ]);
            unduhFileCSV([header, ...rows], 'Laporan_Setoran_Nasabah.csv');
        }

        // Fungsi Unduh CSV Penjualan
        function downloadCSVPenjualan() {
            const header = ['No', 'No Transaksi', 'Tanggal Pengangkutan', 'Total Berat (Kg)', 'Total Nilai (Rp)'];
            const rows = dataLaporanPenjualan.map((r, i) => [
                i + 1, r.noTransaksi, r.tanggal, `"${r.berat}"`, `"${r.nilai}"`
            ]);
            unduhFileCSV([header, ...rows], 'Laporan_Penjualan_BSI.csv');
        }

        function unduhFileCSV(dataArray, filename) {
            const csvContent = 'data:text/csv;charset=utf-8,' + dataArray.map(e => e.join(',')).join('\n');
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement('a');
            link.setAttribute('href', encodedUri);
            link.setAttribute('download', filename);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // Inisialisasi awal
        renderTabelLaporan();
    </script>
</body>
</html>