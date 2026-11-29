<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Ketua - Metanoia</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .bg-sidebar { background-color: #5C8A8A; }
        .text-sidebar-active { color: #5C8A8A; }
        .card-ring-active { outline: 3px solid #5C8A8A; outline-offset: 2px; }
        .modal-shadow { box-shadow: 0px 8px 25px rgba(0, 0, 0, 0.25); }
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
                        <img src="https://api.dicebear.com/7.x/avataaars/svg?seed=BabansKetua&backgroundColor=1f2937" alt="Profile Babans" class="w-full h-full object-cover">
                    </div>
                    <h2 class="mt-3 text-lg font-bold tracking-wide">Babans</h2>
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
            <h1 class="text-3xl font-extrabold text-black mb-5 tracking-tight">DASHBOARD</h1>

            <!-- ========================================================= -->
            <!-- 5 KARTU RINGKASAN ATAS (Sembunyi saat Lihat Semua Aktivitas) -->
            <!-- ========================================================= -->
            <div id="topCardsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">

                <!-- Card 1: Ringkasan Statistik Bank Sampah -->
                <div id="card-statistik"
                     onclick="gantiTabDashboard('statistik')"
                     class="bg-[#15294B] hover:opacity-95 cursor-pointer text-white rounded-xl p-4 flex flex-col justify-between min-h-[125px] shadow-sm transition card-ring-active">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <i class="fa-solid fa-chart-column text-2xl text-white"></i>
                            <i class="fa-solid fa-arrow-trend-up text-3xl text-black/25"></i>
                        </div>
                        <p class="text-xs font-bold leading-snug">Ringkasan<br>Statistik Bank Sampah</p>
                    </div>
                    <div class="mt-2 flex items-center gap-1 text-[10px] text-gray-200 font-medium">
                        <span>Lihat Detail</span>
                        <i class="fa-solid fa-arrow-right text-[9px]"></i>
                    </div>
                </div>

                <!-- Card 2: Total Nasabah -->
                <div id="card-nasabah"
                     onclick="gantiTabDashboard('nasabah')"
                     class="bg-[#1976D2] hover:opacity-95 cursor-pointer text-white rounded-xl p-4 flex flex-col justify-between min-h-[125px] shadow-sm transition">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-3xl font-extrabold tracking-tight">30</span>
                            <i class="fa-solid fa-users text-3xl text-blue-950/35"></i>
                        </div>
                        <p class="text-xs font-semibold leading-snug mt-1">Total<br>Nasabah</p>
                    </div>
                    <div class="mt-2 flex items-center gap-1 text-[10px] text-blue-100 font-medium">
                        <span>Lihat Detail</span>
                        <i class="fa-solid fa-arrow-right text-[9px]"></i>
                    </div>
                </div>

                <!-- Card 3: Setoran Pekan ini -->
                <div id="card-setoran"
                     onclick="gantiTabDashboard('setoran')"
                     class="bg-[#234E2A] hover:opacity-95 cursor-pointer text-white rounded-xl p-4 flex flex-col justify-between min-h-[125px] shadow-sm transition">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-3xl font-extrabold tracking-tight">25</span>
                            <i class="fa-solid fa-file-invoice text-3xl text-black/25"></i>
                        </div>
                        <p class="text-xs font-semibold leading-snug mt-1">Setoran Pekan<br>ini</p>
                    </div>
                    <div class="mt-2 flex items-center gap-1 text-[10px] text-green-100 font-medium">
                        <span>Lihat Detail</span>
                        <i class="fa-solid fa-arrow-right text-[9px]"></i>
                    </div>
                </div>

                <!-- Card 4: Sampah Masuk -->
                <div id="card-sampah"
                     onclick="gantiTabDashboard('sampah')"
                     class="bg-[#A65A1E] hover:opacity-95 cursor-pointer text-white rounded-xl p-4 flex flex-col justify-between min-h-[125px] shadow-sm transition">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-3xl font-extrabold tracking-tight">45Kg</span>
                            <i class="fa-solid fa-recycle text-3xl text-black/25"></i>
                        </div>
                        <p class="text-xs font-semibold leading-snug mt-1">Sampah<br>Masuk</p>
                    </div>
                    <div class="mt-2 flex items-center gap-1 text-[10px] text-orange-100 font-medium">
                        <span>Lihat Detail</span>
                        <i class="fa-solid fa-arrow-right text-[9px]"></i>
                    </div>
                </div>

                <!-- Card 5: Nilai Setoran Pekan ini -->
                <div id="card-nilai"
                     onclick="gantiTabDashboard('setoran')"
                     class="bg-[#782424] hover:opacity-95 cursor-pointer text-white rounded-xl p-4 flex flex-col justify-between min-h-[125px] shadow-sm transition">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-lg font-extrabold tracking-tight">Rp 10.000.000</span>
                        </div>
                        <p class="text-xs font-semibold leading-snug mt-3">Nilai Setoran<br>Pekan ini</p>
                    </div>
                    <div class="mt-2 flex items-center gap-1 text-[10px] text-red-100 font-medium">
                        <span>Lihat Detail</span>
                        <i class="fa-solid fa-arrow-right text-[9px]"></i>
                    </div>
                </div>

            </div>

            <!-- ========================================================= -->
            <!-- SECTION 1: RINGKASAN STATISTIK + AKTIVITAS TERBARU        -->
            <!-- ========================================================= -->
            <div id="section-statistik" class="space-y-5">

                <!-- Grid 2 Grafik -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

                    <!-- Grafik Kiri: Kategori Sampah Masuk Pekan ini -->
                    <div class="lg:col-span-7 bg-white rounded-xl p-5 shadow-sm border border-gray-200">
                        <h3 class="text-xs font-bold text-gray-800 mb-3">Kategori Sampah Masuk Pekan ini</h3>

                        <!-- Skala X-Axis Atas -->
                        <div class="flex items-center text-[10px] text-gray-500 pl-16 mb-2">
                            <div class="flex-1 flex justify-between">
                                <span>0</span><span>10</span><span>20</span><span>30</span><span>40</span><span>50</span><span>60</span><span>70</span><span>80</span><span>90</span><span>100</span>
                            </div>
                        </div>

                        <!-- Bars Horizontal -->
                        <div class="space-y-3.5 text-[11px] text-gray-700 relative">
                            <div class="flex items-center">
                                <span class="w-16 text-right pr-3 font-medium">Plastik</span>
                                <div class="flex-1 bg-gray-100 h-3.5 rounded-sm flex items-center">
                                    <div class="bg-[#2F7ED8] h-3.5 rounded-sm" style="width: 97.5%"></div>
                                    <span class="ml-1.5 text-[10px] font-semibold text-gray-600">97.5</span>
                                </div>
                            </div>

                            <div class="flex items-center">
                                <span class="w-16 text-right pr-3 font-medium">Kertas</span>
                                <div class="flex-1 bg-gray-100 h-3.5 rounded-sm flex items-center">
                                    <div class="bg-[#E58E8A] h-3.5 rounded-sm" style="width: 97%"></div>
                                    <span class="ml-1.5 text-[10px] font-semibold text-gray-600">97</span>
                                </div>
                            </div>

                            <div class="flex items-center">
                                <span class="w-16 text-right pr-3 font-medium">Logam</span>
                                <div class="flex-1 bg-gray-100 h-3.5 rounded-sm flex items-center">
                                    <div class="bg-[#55B2A8] h-3.5 rounded-sm" style="width: 36.2%"></div>
                                    <span class="ml-1.5 text-[10px] font-semibold text-gray-600">36.2</span>
                                </div>
                            </div>

                            <div class="flex items-center">
                                <span class="w-16 text-right pr-3 font-medium">Kaca</span>
                                <div class="flex-1 bg-gray-100 h-3.5 rounded-sm flex items-center">
                                    <div class="bg-[#DFC197] h-3.5 rounded-sm" style="width: 29.4%"></div>
                                    <span class="ml-1.5 text-[10px] font-semibold text-gray-600">29.4</span>
                                </div>
                            </div>

                            <div class="flex items-center">
                                <span class="w-16 text-right pr-3 font-medium">Lainnya</span>
                                <div class="flex-1 bg-gray-100 h-3.5 rounded-sm flex items-center">
                                    <div class="bg-[#3EA8E5] h-3.5 rounded-sm" style="width: 11.8%"></div>
                                    <span class="ml-1.5 text-[10px] font-semibold text-gray-600">11.8</span>
                                </div>
                            </div>
                        </div>

                        <p class="text-center text-[10px] text-gray-500 mt-3">Satuan (Kg)</p>
                    </div>

                    <!-- Grafik Kanan: Ringkasan Sampah Masuk Bulan September -->
                    <div class="lg:col-span-5 bg-white rounded-xl p-5 shadow-sm border border-gray-200 flex flex-col justify-between">
                        <h3 class="text-xs font-bold text-gray-800 mb-3">Ringkasan Sampah Masuk Bulan September</h3>

                        <!-- Area Chart Batang Vertikal -->
                        <div class="flex items-end gap-2 h-36 border-b border-gray-200 pb-1 px-2">
                            <!-- Y-Axis Labels -->
                            <div class="flex flex-col justify-between h-full text-[9px] text-gray-400 pr-1">
                                <span>100</span><span>80</span><span>60</span><span>40</span><span>20</span><span>0</span>
                            </div>

                            <!-- Pekan 1 - 5 -->
                            <div class="flex-1 grid grid-cols-5 gap-3 h-full items-end">
                                <!-- Pekan 1 -->
                                <div class="flex items-end justify-center gap-0.5 h-full">
                                    <div class="w-1.5 bg-[#2F7ED8]" style="height: 22%"></div>
                                    <div class="w-1.5 bg-[#E58E8A]" style="height: 55%"></div>
                                    <div class="w-1.5 bg-[#55B2A8]" style="height: 30%"></div>
                                    <div class="w-1.5 bg-[#DFC197]" style="height: 15%"></div>
                                    <div class="w-1.5 bg-[#3EA8E5]" style="height: 18%"></div>
                                </div>
                                <!-- Pekan 2 -->
                                <div class="flex items-end justify-center gap-0.5 h-full">
                                    <div class="w-1.5 bg-[#2F7ED8]" style="height: 55%"></div>
                                    <div class="w-1.5 bg-[#E58E8A]" style="height: 85%"></div>
                                    <div class="w-1.5 bg-[#55B2A8]" style="height: 75%"></div>
                                    <div class="w-1.5 bg-[#DFC197]" style="height: 45%"></div>
                                    <div class="w-1.5 bg-[#3EA8E5]" style="height: 82%"></div>
                                </div>
                                <!-- Pekan 3 -->
                                <div class="flex items-end justify-center gap-0.5 h-full">
                                    <div class="w-1.5 bg-[#2F7ED8]" style="height: 60%"></div>
                                    <div class="w-1.5 bg-[#E58E8A]" style="height: 35%"></div>
                                    <div class="w-1.5 bg-[#55B2A8]" style="height: 92%"></div>
                                    <div class="w-1.5 bg-[#DFC197]" style="height: 68%"></div>
                                    <div class="w-1.5 bg-[#3EA8E5]" style="height: 30%"></div>
                                </div>
                                <!-- Pekan 4 -->
                                <div class="flex items-end justify-center gap-0.5 h-full">
                                    <div class="w-1.5 bg-[#2F7ED8]" style="height: 48%"></div>
                                    <div class="w-1.5 bg-[#E58E8A]" style="height: 88%"></div>
                                    <div class="w-1.5 bg-[#55B2A8]" style="height: 82%"></div>
                                    <div class="w-1.5 bg-[#DFC197]" style="height: 30%"></div>
                                    <div class="w-1.5 bg-[#3EA8E5]" style="height: 22%"></div>
                                </div>
                                <!-- Pekan 5 -->
                                <div class="flex items-end justify-center gap-0.5 h-full">
                                    <div class="w-1.5 bg-[#2F7ED8]" style="height: 25%"></div>
                                    <div class="w-1.5 bg-[#E58E8A]" style="height: 45%"></div>
                                    <div class="w-1.5 bg-[#55B2A8]" style="height: 62%"></div>
                                    <div class="w-1.5 bg-[#DFC197]" style="height: 40%"></div>
                                    <div class="w-1.5 bg-[#3EA8E5]" style="height: 15%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- X-Axis Labels -->
                        <div class="flex pl-6 text-[9px] text-gray-500 mt-1">
                            <div class="flex-1 grid grid-cols-5 text-center">
                                <span>Pekan 1</span><span>Pekan 2</span><span>Pekan 3</span><span>Pekan 4</span><span>Pekan 5</span>
                            </div>
                        </div>

                        <!-- Legend -->
                        <div class="flex flex-wrap items-center justify-center gap-3 text-[9px] text-gray-600 mt-2">
                            <span class="flex items-center gap-1"><i class="w-2 h-2 rounded-full bg-[#2F7ED8] inline-block"></i>Plastik</span>
                            <span class="flex items-center gap-1"><i class="w-2 h-2 rounded-full bg-[#E58E8A] inline-block"></i>Kertas</span>
                            <span class="flex items-center gap-1"><i class="w-2 h-2 rounded-full bg-[#55B2A8] inline-block"></i>Logam</span>
                            <span class="flex items-center gap-1"><i class="w-2 h-2 rounded-full bg-[#DFC197] inline-block"></i>Kaca</span>
                            <span class="flex items-center gap-1"><i class="w-2 h-2 rounded-full bg-[#3EA8E5] inline-block"></i>Lainnya</span>
                        </div>
                        <p class="text-center text-[9px] text-gray-400 mt-1">Satuan (Kg)</p>
                    </div>
                </div>

                <!-- Aktivitas Terbaru (Ringkas 5 Baris) -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <h3 class="text-base font-extrabold text-gray-900">Aktivitas Terbaru</h3>
                            <p class="text-[11px] text-gray-500">Riwayat aktivitas penting dalam sistem</p>
                        </div>
                        <button type="button"
                                onclick="bukaSemuaAktivitas(true)"
                                class="text-xs font-semibold text-gray-600 hover:text-black flex items-center gap-1 transition">
                            <span>Lihat Semua</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </button>
                    </div>

                    <div class="divide-y divide-gray-100 text-xs">
                        <div class="py-2.5 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <span class="w-6 h-6 rounded-md bg-amber-100 text-amber-600 flex items-center justify-center text-xs"><i class="fa-solid fa-wallet"></i></span>
                                <span class="text-gray-700">Pengajuan penarikan saldo dari <strong class="font-bold text-gray-900">Budi Sudarsono</strong> sebesar <strong class="font-bold text-gray-900">Rp. 150.000</strong></span>
                            </div>
                            <span class="text-[11px] text-gray-400 whitespace-nowrap">Sabtu, 24 Oktober 2026</span>
                        </div>

                        <div class="py-2.5 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <span class="w-6 h-6 rounded-md bg-green-100 text-green-600 flex items-center justify-center text-xs"><i class="fa-solid fa-circle-plus"></i></span>
                                <span class="text-gray-700">Setoran baru dari Angga Badru sebesar <strong class="font-bold text-gray-900">Rp25.000 (5 kg · K06- Kardus)</strong></span>
                            </div>
                            <span class="text-[11px] text-gray-400 whitespace-nowrap">Sabtu, 24 Oktober 2026</span>
                        </div>

                        <div class="py-2.5 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <span class="w-6 h-6 rounded-md bg-amber-100 text-amber-600 flex items-center justify-center text-xs"><i class="fa-solid fa-wallet"></i></span>
                                <span class="text-gray-700">Pengajuan penarikan saldo dari <strong class="font-bold text-gray-900">Budi Sudarsono</strong> sebesar <strong class="font-bold text-gray-900">Rp. 150.000</strong></span>
                            </div>
                            <span class="text-[11px] text-gray-400 whitespace-nowrap">Sabtu, 24 Oktober 2026</span>
                        </div>

                        <div class="py-2.5 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <span class="w-6 h-6 rounded-md bg-green-100 text-green-600 flex items-center justify-center text-xs"><i class="fa-solid fa-circle-plus"></i></span>
                                <span class="text-gray-700">Setoran baru dari Angga Badru sebesar <strong class="font-bold text-gray-900">Rp25.000 (5 kg · K06- Kardus)</strong></span>
                            </div>
                            <span class="text-[11px] text-gray-400 whitespace-nowrap">Sabtu, 24 Oktober 2026</span>
                        </div>

                        <div class="py-2.5 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <span class="w-6 h-6 rounded-md bg-blue-100 text-blue-600 flex items-center justify-center text-xs"><i class="fa-solid fa-users"></i></span>
                                <span class="text-gray-700">Pembaharuan data petugas</span>
                            </div>
                            <span class="text-[11px] text-gray-400 whitespace-nowrap">Sabtu, 24 Oktober 2026</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- SECTION 1B: SEMUA AKTIVITAS TERBARU (Lihat Semua)          -->
            <!-- ========================================================= -->
            <div id="section-semua-aktivitas" class="hidden">
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <h3 class="text-lg font-extrabold text-gray-900">Aktivitas Terbaru</h3>
                            <p class="text-[11px] text-gray-500">Riwayat aktivitas penting dalam sistem</p>
                        </div>
                        <button type="button"
                                onclick="bukaSemuaAktivitas(false)"
                                class="text-xs font-bold text-[#5C8A8A] hover:underline flex items-center gap-1.5">
                            <i class="fa-solid fa-arrow-left text-[10px]"></i>
                            <span>Kembali</span>
                        </button>
                    </div>

                    <div class="divide-y divide-gray-100 text-xs" id="listSemuaAktivitas">
                        <!-- Diisi otomatis via JS agar rapi 15 baris sesuai Figma -->
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- SECTION 2: DETAIL TOTAL NASABAH (Klik Card 2)             -->
            <!-- ========================================================= -->
            <div id="section-nasabah" class="hidden">
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                    <!-- Search Bar -->
                    <div class="relative max-w-sm mb-5">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text"
                               id="searchNasabah"
                               onkeyup="filterNasabah()"
                               placeholder="Cari nama nasabah atau NIK..."
                               class="w-full pl-9 pr-4 py-2 text-xs text-gray-700 border border-gray-300 rounded-md focus:outline-none focus:border-[#5C8A8A]">
                    </div>

                    <!-- Tabel Nasabah -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs" id="tabelNasabah">
                            <thead>
                                <tr class="text-gray-800 font-bold border-b border-gray-200">
                                    <th class="py-3 px-3 w-10">No</th>
                                    <th class="py-3 px-3">NIK</th>
                                    <th class="py-3 px-3">Nama Nasabah</th>
                                    <th class="py-3 px-3">Alamat</th>
                                    <th class="py-3 px-3">Saldo Tabungan</th>
                                    <th class="py-3 px-3 text-center">Status</th>
                                    <th class="py-3 px-3 text-center w-16">Detail</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyNasabah" class="divide-y divide-gray-100 text-gray-700">
                                <!-- Baris 1 - 10 dirender via JS agar clean -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="flex flex-wrap items-center justify-between mt-5 text-[11px] text-gray-500">
                        <span>Menampilkan 1 - 10 dari total 30 Nasabah</span>
                        <div class="flex items-center gap-1">
                            <button class="px-2 py-1 border rounded hover:bg-gray-100">&lt;</button>
                            <button class="px-2.5 py-1 bg-[#1976D2] text-white font-bold rounded">1</button>
                            <button class="px-2.5 py-1 border rounded hover:bg-gray-100">2</button>
                            <button class="px-2.5 py-1 border rounded hover:bg-gray-100">3</button>
                            <button class="px-2 py-1 border rounded hover:bg-gray-100">&gt;</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- SECTION 3: DETAIL SETORAN & NILAI SETORAN (Klik Card 3/5) -->
            <!-- ========================================================= -->
            <div id="section-setoran" class="hidden space-y-5">
                <!-- 3 Mini Summary Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-[#E8F3E8] border border-green-200 rounded-xl p-4 flex items-center gap-4">
                        <div class="w-11 h-11 rounded-lg bg-white/80 text-[#234E2A] flex items-center justify-center text-xl shadow-sm">
                            <i class="fa-regular fa-file-lines"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-gray-700">Jumlah Setoran</p>
                            <p class="text-2xl font-extrabold text-gray-900">25</p>
                            <p class="text-[10px] text-gray-500">Transaksi</p>
                        </div>
                    </div>

                    <div class="bg-[#E5EEF5] border border-blue-200 rounded-xl p-4 flex items-center gap-4">
                        <div class="w-11 h-11 rounded-lg bg-white/80 text-[#15294B] flex items-center justify-center text-xl shadow-sm">
                            <i class="fa-solid fa-scale-balanced"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-gray-700">Total Berat Sampah</p>
                            <p class="text-2xl font-extrabold text-gray-900">45 kg</p>
                            <p class="text-[10px] text-gray-500">Sampah Masuk</p>
                        </div>
                    </div>

                    <div class="bg-[#F6EEDB] border border-amber-200 rounded-xl p-4 flex items-center gap-4">
                        <div class="w-11 h-11 rounded-lg bg-white/80 text-[#A65A1E] flex items-center justify-center text-xl shadow-sm">
                            <i class="fa-solid fa-coins"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-gray-700">Total Nilai Setoran</p>
                            <p class="text-2xl font-extrabold text-gray-900">Rp. 1.250.000</p>
                        </div>
                    </div>
                </div>

                <!-- Card Tabel Setoran -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                    <!-- Filter Bar -->
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end mb-5">
                        <div class="md:col-span-6 relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                                <i class="fa-solid fa-magnifying-glass text-xs"></i>
                            </span>
                            <input type="text"
                                   id="searchSetoran"
                                   onkeyup="filterTabelUmum('searchSetoran', 'tbodySetoran')"
                                   placeholder="Cari nama nasabah atau kode produk..."
                                   class="w-full pl-9 pr-4 py-2 text-xs text-gray-700 border border-gray-300 rounded-md focus:outline-none focus:border-[#5C8A8A]">
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-[10px] font-bold text-gray-600 mb-1">Periode</label>
                            <select class="w-full border border-gray-300 rounded-md px-3 py-2 text-xs text-gray-700 focus:outline-none">
                                <option>Pekan Ini</option>
                                <option>Bulan Ini</option>
                                <option>Semua Periode</option>
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-[10px] font-bold text-gray-600 mb-1">Urutkan</label>
                            <select class="w-full border border-gray-300 rounded-md px-3 py-2 text-xs text-gray-700 focus:outline-none">
                                <option>Terbaru</option>
                                <option>Berat Terbesar</option>
                                <option>Nilai Terbesar</option>
                            </select>
                        </div>
                    </div>

                    <!-- Tabel Setoran -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-gray-800 font-bold border-b border-gray-200">
                                    <th class="py-3 px-2.5">No</th>
                                    <th class="py-3 px-2.5">Hari/Tanggal</th>
                                    <th class="py-3 px-2.5">Nama Nasabah</th>
                                    <th class="py-3 px-2.5 text-center">Kode Produk</th>
                                    <th class="py-3 px-2.5 text-center">Berat/kg</th>
                                    <th class="py-3 px-2.5">Kategori</th>
                                    <th class="py-3 px-2.5">Harga/kg</th>
                                    <th class="py-3 px-2.5">Nilai Setoran</th>
                                </tr>
                            </thead>
                            <tbody id="tbodySetoran" class="divide-y divide-gray-100 text-gray-700">
                                <!-- Dirender via JS -->
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between mt-5 text-[11px] text-gray-500">
                        <span>Menampilkan 1 - 7 dari total 25 Setoran</span>
                        <div class="flex items-center gap-1">
                            <button class="px-2 py-1 border rounded hover:bg-gray-100">&lt;</button>
                            <button class="px-2.5 py-1 bg-[#234E2A] text-white font-bold rounded">1</button>
                            <button class="px-2.5 py-1 border rounded hover:bg-gray-100">2</button>
                            <button class="px-2.5 py-1 border rounded hover:bg-gray-100">3</button>
                            <button class="px-2 py-1 border rounded hover:bg-gray-100">&gt;</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- SECTION 4: DETAIL SAMPAH MASUK (Klik Card 4)              -->
            <!-- ========================================================= -->
            <div id="section-sampah" class="hidden space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <!-- Grafik Kiri -->
                    <div class="lg:col-span-8 bg-white rounded-xl p-5 shadow-sm border border-gray-200">
                        <h3 class="text-xs font-bold text-gray-800 mb-3">Berat Berdasarkan Jenis Sampah</h3>

                        <div class="flex items-center text-[10px] text-gray-500 pl-16 mb-2">
                            <div class="flex-1 flex justify-between">
                                <span>0</span><span>10</span><span>20</span><span>30</span><span>40</span><span>50</span><span>60</span><span>70</span><span>80</span><span>90</span><span>100</span>
                            </div>
                        </div>

                        <div class="space-y-3.5 text-[11px] text-gray-700">
                            <div class="flex items-center">
                                <span class="w-16 text-right pr-3 font-medium">Plastik</span>
                                <div class="flex-1 bg-gray-100 h-3.5 rounded-sm flex items-center">
                                    <div class="bg-[#2F7ED8] h-3.5 rounded-sm" style="width: 97.5%"></div>
                                    <span class="ml-1.5 text-[10px] font-semibold text-gray-600">97.5</span>
                                </div>
                            </div>
                            <div class="flex items-center">
                                <span class="w-16 text-right pr-3 font-medium">Kertas</span>
                                <div class="flex-1 bg-gray-100 h-3.5 rounded-sm flex items-center">
                                    <div class="bg-[#E58E8A] h-3.5 rounded-sm" style="width: 97%"></div>
                                    <span class="ml-1.5 text-[10px] font-semibold text-gray-600">97</span>
                                </div>
                            </div>
                            <div class="flex items-center">
                                <span class="w-16 text-right pr-3 font-medium">Logam</span>
                                <div class="flex-1 bg-gray-100 h-3.5 rounded-sm flex items-center">
                                    <div class="bg-[#55B2A8] h-3.5 rounded-sm" style="width: 36.2%"></div>
                                    <span class="ml-1.5 text-[10px] font-semibold text-gray-600">36.2</span>
                                </div>
                            </div>
                            <div class="flex items-center">
                                <span class="w-16 text-right pr-3 font-medium">Kaca</span>
                                <div class="flex-1 bg-gray-100 h-3.5 rounded-sm flex items-center">
                                    <div class="bg-[#DFC197] h-3.5 rounded-sm" style="width: 29.4%"></div>
                                    <span class="ml-1.5 text-[10px] font-semibold text-gray-600">29.4</span>
                                </div>
                            </div>
                            <div class="flex items-center">
                                <span class="w-16 text-right pr-3 font-medium">Lainnya</span>
                                <div class="flex-1 bg-gray-100 h-3.5 rounded-sm flex items-center">
                                    <div class="bg-[#3EA8E5] h-3.5 rounded-sm" style="width: 11.8%"></div>
                                    <span class="ml-1.5 text-[10px] font-semibold text-gray-600">11.8</span>
                                </div>
                            </div>
                        </div>

                        <p class="text-center text-[10px] text-gray-500 mt-3">Satuan (Kg)</p>
                    </div>

                    <!-- 3 Kartu Kanan -->
                    <div class="lg:col-span-4 flex flex-col justify-between gap-3">
                        <div class="bg-[#234E2A] text-white rounded-xl p-4 flex items-center justify-between shadow-sm">
                            <div>
                                <p class="text-[11px] text-green-100 font-semibold">Jumlah Transaksi</p>
                                <p class="text-2xl font-extrabold mt-0.5">20</p>
                            </div>
                            <i class="fa-solid fa-receipt text-3xl text-black/25"></i>
                        </div>

                        <div class="bg-[#1976D2] text-white rounded-xl p-4 flex items-center justify-between shadow-sm">
                            <div>
                                <p class="text-[11px] text-blue-100 font-semibold">Jumlah Sampah Terbanyak</p>
                                <p class="text-2xl font-extrabold mt-0.5">Kardus</p>
                            </div>
                            <i class="fa-solid fa-box-open text-3xl text-blue-950/35"></i>
                        </div>

                        <div class="bg-[#A65A1E] text-white rounded-xl p-4 flex items-center justify-between shadow-sm">
                            <div>
                                <p class="text-[11px] text-orange-100 font-semibold">Total Berat Sampah</p>
                                <p class="text-2xl font-extrabold mt-0.5">45Kg</p>
                            </div>
                            <i class="fa-solid fa-weight-hanging text-3xl text-black/25"></i>
                        </div>
                    </div>
                </div>

                <!-- Tabel Sampah Masuk -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-gray-800 font-bold border-b border-gray-200">
                                    <th class="py-3 px-3">No</th>
                                    <th class="py-3 px-3">Hari/Tanggal</th>
                                    <th class="py-3 px-3">Nama Nasabah</th>
                                    <th class="py-3 px-3 text-center">Kode Produk</th>
                                    <th class="py-3 px-3 text-center">Berat/kg</th>
                                    <th class="py-3 px-3">Kategori</th>
                                </tr>
                            </thead>
                            <tbody id="tbodySampah" class="divide-y divide-gray-100 text-gray-700">
                                <!-- Dirender via JS -->
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between mt-5 text-[11px] text-gray-500">
                        <span>Menampilkan 1-5 dari total 90 data</span>
                        <div class="flex items-center gap-1">
                            <button class="px-2 py-1 border rounded hover:bg-gray-100">&lt;</button>
                            <button class="px-2.5 py-1 bg-[#1976D2] text-white font-bold rounded">1</button>
                            <button class="px-2.5 py-1 border rounded hover:bg-gray-100">2</button>
                            <button class="px-2.5 py-1 border rounded hover:bg-gray-100">3</button>
                            <button class="px-2 py-1 border rounded hover:bg-gray-100">&gt;</button>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL DETAIL NASABAH (Aktif & Non Aktif sesuai Figma)     -->
    <!-- ========================================================= -->
    <div id="modalDetailNasabah" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/35 backdrop-blur-[1px]" onclick="tutupModalNasabah()"></div>

        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[460px] p-6 z-10">
            <!-- Tombol Close Merah Kanan Atas -->
            <button type="button"
                    onclick="tutupModalNasabah()"
                    class="absolute top-3.5 right-3.5 w-6 h-6 rounded bg-[#C83E3B] hover:bg-red-700 text-white flex items-center justify-center text-xs transition">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <!-- Header Profil Nasabah -->
            <div class="flex items-center justify-between pr-6 pb-4 border-b border-gray-200">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-full bg-[#4B6572] text-white flex items-center justify-center text-xl">
                        <i class="fa-solid fa-user"></i>
                    </div>
                    <div>
                        <h4 id="modalNamaNasabah" class="text-sm font-extrabold text-gray-900">Budi Sudarsono</h4>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span id="modalDotStatus" class="w-2 h-2 rounded-full bg-green-600 inline-block"></span>
                            <span id="modalTextStatus" class="text-[11px] font-bold text-green-700">Aktif</span>
                        </div>
                    </div>
                </div>

                <span id="modalBadgeStatus" class="bg-[#9EE29E] text-[#1F631F] text-[10px] font-bold px-3 py-0.5 rounded-full">
                    Aktif
                </span>
            </div>

            <!-- Biodata Nasabah -->
            <div class="py-4 space-y-2.5 text-xs border-b border-gray-200">
                <div class="flex justify-between">
                    <span class="text-gray-500">NIK</span>
                    <span id="modalNikNasabah" class="font-bold text-gray-800">3204000000000001</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Alamat</span>
                    <span id="modalAlamatNasabah" class="font-bold text-gray-800">Jl. Cikondang RW.020</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Saldo Tabungan</span>
                    <span id="modalSaldoNasabah" class="font-bold text-gray-900">Rp. 540.000</span>
                </div>
            </div>

            <!-- Riwayat Transaksi Nasabah -->
            <div class="pt-4">
                <h5 class="text-xs font-extrabold text-gray-800 mb-3">Riwayat Transaksi</h5>

                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-gray-800">Setoran Sampah</p>
                            <p id="modalTglSetoran" class="text-[10px] text-gray-400">Sabtu, 24 Oktober 2026</p>
                        </div>
                        <span id="modalNominalSetoran" class="font-bold text-green-600">+Rp. 150.000</span>
                    </div>

                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-gray-800">Penarikan Saldo Terakhir</p>
                            <p id="modalTglPenarikan" class="text-[10px] text-gray-400">Sabtu, 24 Oktober 2026</p>
                        </div>
                        <span id="modalNominalPenarikan" class="font-bold text-red-600">-Rp. 150.000</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Data dummy sesuai Figma
        const dataNasabah = [
            { nik: '3204000000000001', nama: 'Budi Sudarsono', alamat: 'Jl. Cikondang RW.020', saldo: 'Rp. 540.000', status: 'Aktif' },
            { nik: '3204000000000001', nama: 'Budi Sudarsono', alamat: 'Jl. Cikondang RW.020', saldo: 'Rp. 540.000', status: 'Aktif' },
            { nik: '3204000000000001', nama: 'Budi Sudarsono', alamat: 'Jl. Cikondang RW.020', saldo: 'Rp. 540.000', status: 'Aktif' },
            { nik: '3204000000000001', nama: 'Budi Sudarsono', alamat: 'Jl. Cikondang RW.020', saldo: 'Rp. 540.000', status: 'Aktif' },
            { nik: '3204000000000001', nama: 'Budi Sudarsono', alamat: 'Jl. Cikondang RW.020', saldo: 'Rp. 540.000', status: 'Aktif' },
            { nik: '3204000000000001', nama: 'Budi Sudarsono', alamat: 'Jl. Cikondang RW.020', saldo: 'Rp. 540.000', status: 'Aktif' },
            { nik: '3204000000000001', nama: 'Budi Sudarsono', alamat: 'Jl. Cikondang RW.020', saldo: 'Rp. 540.000', status: 'Aktif' },
            { nik: '3204000000000001', nama: 'Budi Sudarsono', alamat: 'Jl. Cikondang RW.020', saldo: 'Rp. 540.000', status: 'Aktif' },
            { nik: '3204000000000001', nama: 'Budi Sudarsono', alamat: 'Jl. Cikondang RW.020', saldo: 'Rp. 540.000', status: 'Aktif' },
            { nik: '3204000000000001', nama: 'Budi Sudarsono', alamat: 'Jl. Cikondang RW.020', saldo: 'Rp. 540.000', status: 'Non Aktif' },
        ];

        const dataSetoran = [
            { tanggal: 'Sabtu, 24 Oktober 2026', nama: 'Budi Sudarsono', kode: 'K06', berat: 3, kategori: 'Sudah Dipilah', harga: 'Rp. 3.100', nilai: 'Rp. 3.100' },
            { tanggal: 'Sabtu, 24 Oktober 2026', nama: 'Budi Sudarsono', kode: 'K06', berat: 4, kategori: 'Sudah Dipilah', harga: 'Rp. 3.100', nilai: 'Rp. 3.100' },
            { tanggal: 'Sabtu, 24 Oktober 2026', nama: 'Budi Sudarsono', kode: 'K06', berat: 1, kategori: 'Belum Dipilah', harga: 'Rp. 3.100', nilai: 'Rp. 3.100' },
            { tanggal: 'Sabtu, 24 Oktober 2026', nama: 'Budi Sudarsono', kode: 'K06', berat: 3, kategori: 'Campuran', harga: 'Rp. 3.100', nilai: 'Rp. 3.100' },
            { tanggal: 'Sabtu, 24 Oktober 2026', nama: 'Budi Sudarsono', kode: 'K06', berat: 2, kategori: 'Sudah Dipilah', harga: 'Rp. 3.100', nilai: 'Rp. 3.100' },
            { tanggal: 'Sabtu, 24 Oktober 2026', nama: 'Budi Sudarsono', kode: 'K06', berat: 1, kategori: 'Sudah Dipilah', harga: 'Rp. 3.100', nilai: 'Rp. 3.100' },
            { tanggal: 'Sabtu, 24 Oktober 2026', nama: 'Budi Sudarsono', kode: 'K06', berat: 1, kategori: 'Sudah Dipilah', harga: 'Rp. 3.100', nilai: 'Rp. 3.100' },
        ];

        // Render Tabel Nasabah
        function renderTabelNasabah() {
            const tbody = document.getElementById('tbodyNasabah');
            tbody.innerHTML = dataNasabah.map((item, idx) => {
                const isAktif = item.status === 'Aktif';
                const badgeClass = isAktif
                    ? 'bg-[#9EE29E] text-[#1F631F]'
                    : 'bg-[#F5B7B7] text-[#8E2828]';

                return `
                    <tr class="hover:bg-gray-50">
                        <td class="py-2.5 px-3 font-medium">${idx + 1}</td>
                        <td class="py-2.5 px-3">${item.nik}</td>
                        <td class="py-2.5 px-3">${item.nama}</td>
                        <td class="py-2.5 px-3">${item.alamat}</td>
                        <td class="py-2.5 px-3 font-medium">${item.saldo}</td>
                        <td class="py-2.5 px-3 text-center">
                            <span class="inline-block ${badgeClass} font-semibold px-3 py-0.5 rounded-full text-[10px] w-20">
                                ${item.status}
                            </span>
                        </td>
                        <td class="py-2.5 px-3 text-center">
                            <button type="button"
                                    onclick="bukaModalNasabah(${idx})"
                                    class="text-gray-600 hover:text-[#1976D2] transition">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        // Render Tabel Setoran & Tabel Sampah Masuk
        function renderTabelSetoranDanSampah() {
            const tbodySetoran = document.getElementById('tbodySetoran');
            tbodySetoran.innerHTML = dataSetoran.map((item, idx) => `
                <tr class="hover:bg-gray-50">
                    <td class="py-2.5 px-2.5 font-medium">${idx + 1}</td>
                    <td class="py-2.5 px-2.5">${item.tanggal}</td>
                    <td class="py-2.5 px-2.5">${item.nama}</td>
                    <td class="py-2.5 px-2.5 text-center">${item.kode}</td>
                    <td class="py-2.5 px-2.5 text-center">${item.berat}</td>
                    <td class="py-2.5 px-2.5">${item.kategori}</td>
                    <td class="py-2.5 px-2.5">${item.harga}</td>
                    <td class="py-2.5 px-2.5 font-medium">${item.nilai}</td>
                </tr>
            `).join('');

            const tbodySampah = document.getElementById('tbodySampah');
            tbodySampah.innerHTML = dataSetoran.slice(0, 5).map((item, idx) => `
                <tr class="hover:bg-gray-50">
                    <td class="py-2.5 px-3 font-medium">${idx + 1}</td>
                    <td class="py-2.5 px-3">${item.tanggal}</td>
                    <td class="py-2.5 px-3">${item.nama}</td>
                    <td class="py-2.5 px-3 text-center">${item.kode}</td>
                    <td class="py-2.5 px-3 text-center">${item.berat}</td>
                    <td class="py-2.5 px-3">${item.kategori}</td>
                </tr>
            `).join('');
        }

        // Render 15 Baris Semua Aktivitas
        function renderSemuaAktivitas() {
            const templates = [
                { icon: 'fa-wallet', color: 'bg-amber-100 text-amber-600', text: 'Pengajuan penarikan saldo dari <strong class="font-bold text-gray-900">Budi Sudarsono</strong> sebesar <strong class="font-bold text-gray-900">Rp. 150.000</strong>' },
                { icon: 'fa-circle-plus', color: 'bg-green-100 text-green-600', text: 'Setoran baru dari Angga Badru sebesar <strong class="font-bold text-gray-900">Rp25.000 (5 kg · K06- Kardus)</strong>' },
                { icon: 'fa-wallet', color: 'bg-amber-100 text-amber-600', text: 'Pengajuan penarikan saldo dari <strong class="font-bold text-gray-900">Budi Sudarsono</strong> sebesar <strong class="font-bold text-gray-900">Rp. 150.000</strong>' },
                { icon: 'fa-circle-plus', color: 'bg-green-100 text-green-600', text: 'Setoran baru dari Angga Badru sebesar <strong class="font-bold text-gray-900">Rp25.000 (5 kg · K06- Kardus)</strong>' },
                { icon: 'fa-users', color: 'bg-blue-100 text-blue-600', text: 'Pembaharuan data petugas' },
            ];

            let html = '';
            for (let i = 0; i < 15; i++) {
                const item = templates[i % templates.length];
                html += `
                    <div class="py-2.5 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <span class="w-6 h-6 rounded-md ${item.color} flex items-center justify-center text-xs"><i class="fa-solid ${item.icon}"></i></span>
                            <span class="text-gray-700">${item.text}</span>
                        </div>
                        <span class="text-[11px] text-gray-400 whitespace-nowrap">Sabtu, 24 Oktober 2026</span>
                    </div>
                `;
            }
            document.getElementById('listSemuaAktivitas').innerHTML = html;
        }

        // Navigasi antar tampilan kartu Dashboard
        function gantiTabDashboard(tab) {
            document.getElementById('topCardsGrid').classList.remove('hidden');
            document.getElementById('section-semua-aktivitas').classList.add('hidden');

            ['statistik', 'nasabah', 'setoran', 'sampah'].forEach((id) => {
                document.getElementById(`section-${id}`).classList.add('hidden');
            });
            document.getElementById(`section-${tab}`).classList.remove('hidden');

            // Atur ring aktif pada 5 kartu atas
            ['card-statistik', 'card-nasabah', 'card-setoran', 'card-sampah', 'card-nilai'].forEach((c) => {
                document.getElementById(c).classList.remove('card-ring-active');
            });
            document.getElementById(`card-${tab}`).classList.add('card-ring-active');
        }

        // Toggle Lihat Semua Aktivitas Terbaru
        function bukaSemuaAktivitas(showAll) {
            if (showAll) {
                document.getElementById('topCardsGrid').classList.add('hidden');
                document.getElementById('section-statistik').classList.add('hidden');
                document.getElementById('section-semua-aktivitas').classList.remove('hidden');
            } else {
                document.getElementById('section-semua-aktivitas').classList.add('hidden');
                document.getElementById('topCardsGrid').classList.remove('hidden');
                document.getElementById('section-statistik').classList.remove('hidden');
            }
        }

        // Modal Detail Nasabah
        function bukaModalNasabah(index) {
            const nasabah = dataNasabah[index];
            const isAktif = nasabah.status === 'Aktif';

            document.getElementById('modalNamaNasabah').innerText = nasabah.nama;
            document.getElementById('modalNikNasabah').innerText = nasabah.nik;
            document.getElementById('modalAlamatNasabah').innerText = nasabah.alamat;
            document.getElementById('modalSaldoNasabah').innerText = nasabah.saldo;

            const dot = document.getElementById('modalDotStatus');
            const textStatus = document.getElementById('modalTextStatus');
            const badgeStatus = document.getElementById('modalBadgeStatus');

            if (isAktif) {
                dot.className = 'w-2 h-2 rounded-full bg-green-600 inline-block';
                textStatus.className = 'text-[11px] font-bold text-green-700';
                textStatus.innerText = 'Aktif';
                badgeStatus.className = 'bg-[#9EE29E] text-[#1F631F] text-[10px] font-bold px-3 py-0.5 rounded-full';
                badgeStatus.innerText = 'Aktif';

                document.getElementById('modalTglSetoran').innerText = 'Sabtu, 24 Oktober 2026';
                document.getElementById('modalNominalSetoran').innerText = '+Rp. 150.000';
                document.getElementById('modalTglPenarikan').innerText = 'Sabtu, 24 Oktober 2026';
                document.getElementById('modalNominalPenarikan').innerText = '-Rp. 150.000';
            } else {
                dot.className = 'w-2 h-2 rounded-full bg-red-600 inline-block';
                textStatus.className = 'text-[11px] font-bold text-red-700';
                textStatus.innerText = 'Non Aktif';
                badgeStatus.className = 'bg-[#F5B7B7] text-[#8E2828] text-[10px] font-bold px-3 py-0.5 rounded-full';
                badgeStatus.innerText = 'Non Aktif';

                document.getElementById('modalTglSetoran').innerText = 'Tidak Ada Transaksi';
                document.getElementById('modalNominalSetoran').innerText = '+Rp. 0';
                document.getElementById('modalTglPenarikan').innerText = 'Tidak Ada Transaksi';
                document.getElementById('modalNominalPenarikan').innerText = '-Rp. 0';
            }

            document.getElementById('modalDetailNasabah').classList.remove('hidden');
        }

        function tutupModalNasabah() {
            document.getElementById('modalDetailNasabah').classList.add('hidden');
        }

        // Filter Search
        function filterNasabah() {
            filterTabelUmum('searchNasabah', 'tbodyNasabah');
        }

        function filterTabelUmum(inputId, tbodyId) {
            const keyword = document.getElementById(inputId).value.toLowerCase();
            const rows = document.querySelectorAll(`#${tbodyId} tr`);
            rows.forEach((row) => {
                row.style.display = row.innerText.toLowerCase().includes(keyword) ? '' : 'none';
            });
        }

        // Inisialisasi data saat halaman dimuat
        renderTabelNasabah();
        renderTabelSetoranDanSampah();
        renderSemuaAktivitas();
    </script>
</body>
</html>