<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - Metanoia</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .bg-sidebar { background-color: #5C8A8A; }
        .text-sidebar-active { color: #5C8A8A; }
        .modal-shadow { box-shadow: 0px 8px 25px rgba(0, 0, 0, 0.22); }
    </style>
</head>
<body class="bg-[#EAEAEA] h-screen overflow-hidden font-sans relative">

    <div class="flex h-screen overflow-hidden">

        <!-- SIDEBAR BENDAHARA -->
        <aside class="w-64 h-screen bg-sidebar flex flex-col justify-between text-white flex-shrink-0 shadow-xl overflow-y-auto">
            <div>
                <!-- Profile Section -->
                <div class="flex flex-col items-center mt-8 mb-8">
                    <div class="w-24 h-24 bg-[#1F2937] rounded-full flex items-center justify-center overflow-hidden border-4 border-white/20 shadow-md">
                        <img src="https://api.dicebear.com/7.x/avataaars/svg?seed=SilviaPutri&backgroundColor=1f2937" alt="Profile" class="w-full h-full object-cover">
                    </div>
                    <h2 class="mt-3 text-lg font-bold tracking-wide">Silvia Putri</h2>
                </div>

                <!-- Navigation -->
                <nav class="px-4 space-y-3">
                    <a href="{{ route('bendahara.dashboard') }}"
                       class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('bendahara.dashboard') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-house w-7"></i>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('bendahara.transaksi') }}"
                       class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('bendahara.transaksi') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-money-bill-transfer w-7"></i>
                        <span>Transaksi</span>
                    </a>

                    <a href="{{ route('bendahara.riwayat') }}"
                       class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('bendahara.riwayat') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-clock-rotate-left w-7"></i>
                        <span>Riwayat</span>
                    </a>

                    <a href="{{ route('bendahara.laporan') }}"
                       class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('bendahara.laporan') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-file-lines w-7"></i>
                        <span>Laporan</span>
                    </a>
                </nav>
            </div>

            <!-- Menu Pengaturan (Bawah) -->
            <div class="px-4 pb-6 pt-4">
                <a href="{{ route('bendahara.pengaturan') }}"
                   class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('bendahara.pengaturan') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                    <i class="fa-solid fa-gear w-7"></i>
                    <span>Pengaturan</span>
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="flex-1 p-8 overflow-y-auto">

            <!-- ========================================================= -->
            <!-- VIEW 1: RIWAYAT TRANSAKSI (Frame 31)                      -->
            <!-- ========================================================= -->
            <div id="viewRiwayat">
                <h1 class="text-4xl font-extrabold text-black mb-6 tracking-tight">Riwayat Transaksi</h1>

                <!-- Card Pencarian -->
                <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-200 mb-6">
                    <label for="searchInput" class="block text-xs font-bold text-gray-800 mb-2.5">Cari Transaksi</label>
                    <div class="relative max-w-md">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text"
                               id="searchInput"
                               onkeyup="filterTabel()"
                               placeholder="Cari berdasarkan tanggal, nominal..."
                               class="w-full pl-9 pr-4 py-2 text-xs text-gray-700 border border-gray-300 rounded-md focus:outline-none focus:border-[#5C8A8A] focus:ring-1 focus:ring-[#5C8A8A]">
                    </div>
                </div>

                <!-- Card Tabel Riwayat -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs" id="tabelRiwayat">
                            <thead>
                                <tr class="text-gray-800 font-bold border-b border-gray-200">
                                    <th class="py-3 px-3 w-12">No</th>
                                    <th class="py-3 px-3 w-28">Tanggal</th>
                                    <th class="py-3 px-3 w-32 text-center">Jenis</th>
                                    <th class="py-3 px-3">Keterangan</th>
                                    <th class="py-3 px-3 w-32">Nominal</th>
                                    <th class="py-3 px-3 w-36 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyRiwayat" class="divide-y divide-gray-100 text-gray-700">
                                <!-- Baris 1 -->
                                <tr class="bg-gray-100">
                                    <td class="py-3 px-3 font-medium col-no">1</td>
                                    <td class="py-3 px-3 col-tanggal">10/10/2026</td>
                                    <td class="py-3 px-3 text-center col-jenis">
                                        <span class="inline-block bg-[#F5B7B7] text-[#8E2828] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pengeluaran
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 col-keterangan">Alokasi Operasional setoran</td>
                                    <td class="py-3 px-3 font-medium col-nominal">Rp 150.000</td>
                                    <td class="py-3 px-3 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" onclick="bukaEdit(this)" class="bg-[#2185D0] hover:bg-blue-600 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Edit</button>
                                            <button type="button" onclick="bukaKonfirmasiHapus(this)" class="bg-[#C83E3B] hover:bg-red-700 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Hapus</button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Baris 2 -->
                                <tr class="bg-white">
                                    <td class="py-3 px-3 font-medium col-no">2</td>
                                    <td class="py-3 px-3 col-tanggal">01/10/2026</td>
                                    <td class="py-3 px-3 text-center col-jenis">
                                        <span class="inline-block bg-[#9EE29E] text-[#1F631F] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pemasukan
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 col-keterangan">Penjualan sampah ke BSI</td>
                                    <td class="py-3 px-3 font-medium col-nominal">Rp 2.000.000</td>
                                    <td class="py-3 px-3 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" onclick="bukaEdit(this)" class="bg-[#2185D0] hover:bg-blue-600 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Edit</button>
                                            <button type="button" onclick="bukaKonfirmasiHapus(this)" class="bg-[#C83E3B] hover:bg-red-700 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Hapus</button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Baris 3 -->
                                <tr class="bg-gray-100">
                                    <td class="py-3 px-3 font-medium col-no">3</td>
                                    <td class="py-3 px-3 col-tanggal">10/10/2026</td>
                                    <td class="py-3 px-3 text-center col-jenis">
                                        <span class="inline-block bg-[#F5B7B7] text-[#8E2828] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pengeluaran
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 col-keterangan">Perlengkapan Operasional</td>
                                    <td class="py-3 px-3 font-medium col-nominal">Rp 50.000</td>
                                    <td class="py-3 px-3 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" onclick="bukaEdit(this)" class="bg-[#2185D0] hover:bg-blue-600 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Edit</button>
                                            <button type="button" onclick="bukaKonfirmasiHapus(this)" class="bg-[#C83E3B] hover:bg-red-700 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Hapus</button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Baris 4 -->
                                <tr class="bg-white">
                                    <td class="py-3 px-3 font-medium col-no">4</td>
                                    <td class="py-3 px-3 col-tanggal">01/10/2026</td>
                                    <td class="py-3 px-3 text-center col-jenis">
                                        <span class="inline-block bg-[#9EE29E] text-[#1F631F] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pemasukan
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 col-keterangan">Penjualan sampah ke BSI</td>
                                    <td class="py-3 px-3 font-medium col-nominal">Rp 2.000.000</td>
                                    <td class="py-3 px-3 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" onclick="bukaEdit(this)" class="bg-[#2185D0] hover:bg-blue-600 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Edit</button>
                                            <button type="button" onclick="bukaKonfirmasiHapus(this)" class="bg-[#C83E3B] hover:bg-red-700 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Hapus</button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Baris 5 -->
                                <tr class="bg-gray-100">
                                    <td class="py-3 px-3 font-medium col-no">5</td>
                                    <td class="py-3 px-3 col-tanggal">10/10/2026</td>
                                    <td class="py-3 px-3 text-center col-jenis">
                                        <span class="inline-block bg-[#F5B7B7] text-[#8E2828] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pengeluaran
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 col-keterangan">Transportasi dan Pengangkutan</td>
                                    <td class="py-3 px-3 font-medium col-nominal">Rp 150.000</td>
                                    <td class="py-3 px-3 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" onclick="bukaEdit(this)" class="bg-[#2185D0] hover:bg-blue-600 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Edit</button>
                                            <button type="button" onclick="bukaKonfirmasiHapus(this)" class="bg-[#C83E3B] hover:bg-red-700 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Hapus</button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Baris 6 -->
                                <tr class="bg-white">
                                    <td class="py-3 px-3 font-medium col-no">6</td>
                                    <td class="py-3 px-3 col-tanggal">01/10/2026</td>
                                    <td class="py-3 px-3 text-center col-jenis">
                                        <span class="inline-block bg-[#9EE29E] text-[#1F631F] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pemasukan
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 col-keterangan">Penjualan sampah ke BSI</td>
                                    <td class="py-3 px-3 font-medium col-nominal">Rp 2.000.000</td>
                                    <td class="py-3 px-3 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" onclick="bukaEdit(this)" class="bg-[#2185D0] hover:bg-blue-600 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Edit</button>
                                            <button type="button" onclick="bukaKonfirmasiHapus(this)" class="bg-[#C83E3B] hover:bg-red-700 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Hapus</button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Baris 7 -->
                                <tr class="bg-gray-100">
                                    <td class="py-3 px-3 font-medium col-no">7</td>
                                    <td class="py-3 px-3 col-tanggal">10/10/2026</td>
                                    <td class="py-3 px-3 text-center col-jenis">
                                        <span class="inline-block bg-[#F5B7B7] text-[#8E2828] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pengeluaran
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 col-keterangan">Perawatan Alat</td>
                                    <td class="py-3 px-3 font-medium col-nominal">Rp 150.000</td>
                                    <td class="py-3 px-3 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" onclick="bukaEdit(this)" class="bg-[#2185D0] hover:bg-blue-600 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Edit</button>
                                            <button type="button" onclick="bukaKonfirmasiHapus(this)" class="bg-[#C83E3B] hover:bg-red-700 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Hapus</button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Baris 8 -->
                                <tr class="bg-white">
                                    <td class="py-3 px-3 font-medium col-no">8</td>
                                    <td class="py-3 px-3 col-tanggal">01/10/2026</td>
                                    <td class="py-3 px-3 text-center col-jenis">
                                        <span class="inline-block bg-[#9EE29E] text-[#1F631F] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pemasukan
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 col-keterangan">Penjualan sampah ke BSI</td>
                                    <td class="py-3 px-3 font-medium col-nominal">Rp 2.000.000</td>
                                    <td class="py-3 px-3 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" onclick="bukaEdit(this)" class="bg-[#2185D0] hover:bg-blue-600 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Edit</button>
                                            <button type="button" onclick="bukaKonfirmasiHapus(this)" class="bg-[#C83E3B] hover:bg-red-700 text-white font-semibold px-3 py-1 rounded text-[11px] transition">Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pesan jika pencarian kosong -->
                    <div id="emptySearch" class="hidden text-center py-6 text-xs text-gray-500">
                        Data transaksi tidak ditemukan.
                    </div>

                    <!-- Tombol Download Data -->
                    <div class="flex justify-end mt-6">
                        <button type="button"
                                onclick="downloadCSV()"
                                class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold text-xs px-5 py-2.5 rounded-md shadow-sm transition">
                            Download Data
                        </button>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- VIEW 2: EDIT TRANSAKSI (Frame 32, 33, 34)                 -->
            <!-- ========================================================= -->
            <div id="viewEdit" class="hidden">
                <h1 class="text-4xl font-extrabold text-black mb-6 tracking-tight">Edit Transaksi</h1>

                <div class="bg-white rounded-xl p-10 shadow-sm border border-gray-200 max-w-5xl">
                    <form id="formEditTransaksi" onsubmit="simpanEdit(event)" class="space-y-6">

                        <!-- Baris 1: Tanggal -->
                        <div class="grid grid-cols-1 md:grid-cols-12 items-center gap-4">
                            <label for="editTanggal" class="md:col-span-4 text-xs font-bold text-gray-800">Tanggal</label>
                            <div class="md:col-span-8">
                                <input type="date"
                                       id="editTanggal"
                                       required
                                       class="border border-gray-300 rounded-md px-3 py-2 text-xs text-gray-700 focus:outline-none focus:border-[#5C8A8A] focus:ring-1 focus:ring-[#5C8A8A] w-52">
                            </div>
                        </div>

                        <!-- Baris 2: Jenis (Custom Badge Dropdown sesuai Frame 32-34) -->
                        <div class="grid grid-cols-1 md:grid-cols-12 items-start gap-4">
                            <label class="md:col-span-4 text-xs font-bold text-gray-800 pt-1.5">Jenis</label>
                            <div class="md:col-span-8 relative">
                                <input type="hidden" id="editJenisValue" value="Pengeluaran">

                                <!-- Tombol Trigger Badge Dropdown -->
                                <button type="button"
                                        onclick="toggleDropdownJenis()"
                                        class="inline-flex items-center gap-2 focus:outline-none">
                                    <span id="editJenisBadge"
                                          class="inline-block bg-[#F5B7B7] text-[#8E2828] font-semibold px-4 py-1 rounded text-[11px] w-28 text-center">
                                        Pengeluaran
                                    </span>
                                    <i id="editJenisChevron" class="fa-solid fa-chevron-down text-[11px] text-gray-700 transition-transform"></i>
                                </button>

                                <!-- Opsi Dropdown -->
                                <div id="dropdownJenisMenu" class="hidden mt-1.5 flex flex-col gap-1.5 w-28">
                                    <button type="button"
                                            id="opsiPengeluaran"
                                            onclick="pilihJenis('Pengeluaran')"
                                            class="bg-[#F5B7B7] hover:opacity-90 text-[#8E2828] font-semibold px-4 py-1 rounded text-[11px] text-center shadow-sm">
                                        Pengeluaran
                                    </button>
                                    <button type="button"
                                            id="opsiPemasukan"
                                            onclick="pilihJenis('Pemasukan')"
                                            class="bg-[#9EE29E] hover:opacity-90 text-[#1F631F] font-semibold px-4 py-1 rounded text-[11px] text-center shadow-sm">
                                        Pemasukan
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Baris 3: Keterangan -->
                        <div class="grid grid-cols-1 md:grid-cols-12 items-center gap-4">
                            <label for="editKeterangan" class="md:col-span-4 text-xs font-bold text-gray-800">Keterangan</label>
                            <div class="md:col-span-8">
                                <input type="text"
                                       id="editKeterangan"
                                       required
                                       class="w-full max-w-md border border-transparent hover:border-gray-300 focus:border-[#5C8A8A] rounded-md px-2.5 py-1.5 text-xs text-gray-800 focus:outline-none transition">
                            </div>
                        </div>

                        <!-- Baris 4: Nominal -->
                        <div class="grid grid-cols-1 md:grid-cols-12 items-center gap-4 pt-2">
                            <label for="editNominal" class="md:col-span-4 text-xs font-bold text-gray-800">Nominal</label>
                            <div class="md:col-span-8 flex items-center gap-2">
                                <span class="text-xs font-medium text-gray-700">Rp</span>
                                <input type="text"
                                       id="editNominal"
                                       required
                                       oninput="formatRupiah(this)"
                                       class="w-48 border border-transparent hover:border-gray-300 focus:border-[#5C8A8A] rounded-md px-2 py-1.5 text-xs text-gray-800 focus:outline-none transition">
                            </div>
                        </div>

                        <!-- Tombol Simpan & Batal -->
                        <div class="flex items-center justify-center gap-5 pt-10">
                            <button type="submit"
                                    class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold text-xs w-40 py-2.5 rounded-md shadow-sm transition">
                                Simpan
                            </button>

                            <button type="button"
                                    onclick="batalEdit()"
                                    class="bg-[#64748B] hover:bg-slate-600 text-white font-bold text-xs w-40 py-2.5 rounded-md shadow-sm transition">
                                Batal
                            </button>
                        </div>

                    </form>
                </div>
            </div>

        </main>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL 1: KONFIRMASI HAPUS (Frame 42)                      -->
    <!-- ========================================================= -->
    <div id="modalHapus" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/30 backdrop-blur-[1px]" onclick="tutupModalHapus()"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[440px] overflow-hidden z-10">
            <!-- Header Bar Biru-Teal -->
            <div class="bg-[#2E658A] h-9 w-full"></div>

            <div class="px-8 py-8 flex flex-col items-center text-center">
                <!-- Ikon Tanda Seru Merah -->
                <div class="w-16 h-16 rounded-full border-[3px] border-[#C83E3B] text-[#C83E3B] flex items-center justify-center mb-4">
                    <i class="fa-solid fa-exclamation text-3xl"></i>
                </div>

                <h3 class="text-base font-extrabold text-[#C83E3B] mb-1">Konfirmasi Hapus</h3>
                <p class="text-xs text-gray-500 mb-6">Apakah anda yakin ingin menghapus transaksi ini?</p>

                <div class="flex items-center justify-center gap-4">
                    <button type="button"
                            onclick="konfirmasiHapusBaris()"
                            class="bg-[#2185D0] hover:bg-blue-600 text-white font-bold py-2 rounded-md text-xs w-32 transition">
                        Ya
                    </button>
                    <button type="button"
                            onclick="tutupModalHapus()"
                            class="bg-[#64748B] hover:bg-slate-600 text-white font-bold py-2 rounded-md text-xs w-32 transition">
                        Tidak
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL 2: TRANSAKSI BERHASIL DISIMPAN (Frame 41)           -->
    <!-- ========================================================= -->
    <div id="modalSuksesEdit" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/30 backdrop-blur-[1px]" onclick="tutupModalSuksesEdit()"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[430px] overflow-hidden z-10">
            <!-- Header Bar Biru-Teal -->
            <div class="bg-[#2E658A] h-9 w-full"></div>

            <div class="px-8 py-10 flex flex-col items-center text-center">
                <h3 class="text-base font-bold text-gray-800 mb-7">Transaksi berhasil disimpan</h3>
                <button type="button"
                        onclick="tutupModalSuksesEdit()"
                        class="bg-[#2185D0] hover:bg-blue-600 text-white font-bold py-2 rounded-md text-xs w-32 transition">
                    Ya
                </button>
            </div>
        </div>
    </div>

    <script>
        let barisDipilih = null;

        // Format Rupiah dengan titik pemisah ribuan
        function formatRupiah(input) {
            let angka = input.value.replace(/[^0-9]/g, '');
            if (!angka) {
                input.value = '';
                return;
            }
            input.value = angka.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        // Perbarui nomor urut & warna selang-seling tabel setelah hapus/filter
        function rapikanBarisTabel() {
            const rows = document.querySelectorAll('#tbodyRiwayat tr');
            let visibleIndex = 0;
            rows.forEach((row) => {
                if (row.style.display !== 'none') {
                    visibleIndex++;
                    row.querySelector('.col-no').innerText = visibleIndex;
                    row.classList.remove('bg-gray-100', 'bg-white');
                    row.classList.add(visibleIndex % 2 === 1 ? 'bg-gray-100' : 'bg-white');
                }
            });
        }

        // Fitur Cari Transaksi real-time
        function filterTabel() {
            const keyword = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('#tbodyRiwayat tr');
            let adaHasil = false;

            rows.forEach((row) => {
                const text = row.innerText.toLowerCase();
                if (text.includes(keyword)) {
                    row.style.display = '';
                    adaHasil = true;
                } else {
                    row.style.display = 'none';
                }
            });

            document.getElementById('emptySearch').classList.toggle('hidden', adaHasil);
            rapikanBarisTabel();
        }

        // --- FUNGSI HAPUS ---
        function bukaKonfirmasiHapus(btn) {
            barisDipilih = btn.closest('tr');
            document.getElementById('modalHapus').classList.remove('hidden');
        }

        function tutupModalHapus() {
            document.getElementById('modalHapus').classList.add('hidden');
            barisDipilih = null;
        }

        function konfirmasiHapusBaris() {
            if (barisDipilih) {
                barisDipilih.remove();
                rapikanBarisTabel();
            }
            tutupModalHapus();
        }

        // --- FUNGSI EDIT ---
        function bukaEdit(btn) {
            barisDipilih = btn.closest('tr');

            // Ambil data dari baris tabel
            const tanggalText = barisDipilih.querySelector('.col-tanggal').innerText.trim(); // dd/mm/yyyy
            const jenisText = barisDipilih.querySelector('.col-jenis span').innerText.trim();
            const keteranganText = barisDipilih.querySelector('.col-keterangan').innerText.trim();
            const nominalText = barisDipilih.querySelector('.col-nominal').innerText.replace('Rp', '').trim();

            // Konversi dd/mm/yyyy -> yyyy-mm-dd untuk input[type="date"]
            const parts = tanggalText.split('/');
            if (parts.length === 3) {
                document.getElementById('editTanggal').value = `${parts[2]}-${parts[1]}-${parts[0]}`;
            }

            pilihJenis(jenisText);
            document.getElementById('dropdownJenisMenu').classList.add('hidden');
            document.getElementById('editJenisChevron').classList.remove('rotate-180');

            document.getElementById('editKeterangan').value = keteranganText;
            document.getElementById('editNominal').value = nominalText;

            // Pindah tampilan ke Edit Transaksi
            document.getElementById('viewRiwayat').classList.add('hidden');
            document.getElementById('viewEdit').classList.remove('hidden');
        }

        function toggleDropdownJenis() {
            const menu = document.getElementById('dropdownJenisMenu');
            const chevron = document.getElementById('editJenisChevron');
            menu.classList.toggle('hidden');
            chevron.classList.toggle('rotate-180');
        }

        function pilihJenis(jenis) {
            document.getElementById('editJenisValue').value = jenis;
            const badge = document.getElementById('editJenisBadge');
            const opsiPengeluaran = document.getElementById('opsiPengeluaran');
            const opsiPemasukan = document.getElementById('opsiPemasukan');
            badge.innerText = jenis;

            if (jenis === 'Pemasukan') {
                badge.className = 'inline-block bg-[#9EE29E] text-[#1F631F] font-semibold px-4 py-1 rounded text-[11px] w-28 text-center';
                opsiPemasukan.classList.add('hidden');
                opsiPengeluaran.classList.remove('hidden');
            } else {
                badge.className = 'inline-block bg-[#F5B7B7] text-[#8E2828] font-semibold px-4 py-1 rounded text-[11px] w-28 text-center';
                opsiPengeluaran.classList.add('hidden');
                opsiPemasukan.classList.remove('hidden');
            }

            document.getElementById('dropdownJenisMenu').classList.add('hidden');
            document.getElementById('editJenisChevron').classList.remove('rotate-180');
        }

        function batalEdit() {
            document.getElementById('viewEdit').classList.add('hidden');
            document.getElementById('viewRiwayat').classList.remove('hidden');
            barisDipilih = null;
        }

        function simpanEdit(event) {
            event.preventDefault();

            if (barisDipilih) {
                // Konversi yyyy-mm-dd -> dd/mm/yyyy
                const dateVal = document.getElementById('editTanggal').value;
                const parts = dateVal.split('-');
                const formattedDate = parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : dateVal;

                const jenisVal = document.getElementById('editJenisValue').value;
                const keteranganVal = document.getElementById('editKeterangan').value.trim();
                const nominalVal = document.getElementById('editNominal').value.trim();

                barisDipilih.querySelector('.col-tanggal').innerText = formattedDate;
                barisDipilih.querySelector('.col-keterangan').innerText = keteranganVal;
                barisDipilih.querySelector('.col-nominal').innerText = `Rp ${nominalVal}`;

                const badgeCell = barisDipilih.querySelector('.col-jenis span');
                badgeCell.innerText = jenisVal;
                if (jenisVal === 'Pemasukan') {
                    badgeCell.className = 'inline-block bg-[#9EE29E] text-[#1F631F] font-semibold px-3 py-1 rounded text-[11px] w-24';
                } else {
                    badgeCell.className = 'inline-block bg-[#F5B7B7] text-[#8E2828] font-semibold px-3 py-1 rounded text-[11px] w-24';
                }
            }

            document.getElementById('modalSuksesEdit').classList.remove('hidden');
        }

        function tutupModalSuksesEdit() {
            document.getElementById('modalSuksesEdit').classList.add('hidden');
            batalEdit();
        }

        // --- FUNGSI DOWNLOAD DATA (CSV) ---
        function downloadCSV() {
            const rows = document.querySelectorAll('#tabelRiwayat tr');
            let csvContent = [];

            rows.forEach((row) => {
                if (row.style.display !== 'none') {
                    const cols = row.querySelectorAll('th, td');
                    let rowData = [];
                    // Ambil 5 kolom pertama (No, Tanggal, Jenis, Keterangan, Nominal) tanpa kolom Aksi
                    for (let i = 0; i < 5; i++) {
                        let text = cols[i].innerText.replace(/\s+/g, ' ').trim();
                        rowData.push(`"${text}"`);
                    }
                    csvContent.push(rowData.join(','));
                }
            });

            const blob = new Blob([csvContent.join('\n')], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', 'riwayat-transaksi-metanoia.csv');
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>
</body>
</html>