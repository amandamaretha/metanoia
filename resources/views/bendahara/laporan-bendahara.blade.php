<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - Metanoia</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .bg-sidebar { background-color: #5C8A8A; }
        .text-sidebar-active { color: #5C8A8A; }

        /* Pengaturan khusus saat klik Download PDF (Print to PDF) */
        @media print {
            body {
                background-color: #FFFFFF !important;
                height: auto !important;
                overflow: visible !important;
            }
            aside, #filterSection, #btnDownloadPdf, #pageTitle {
                display: none !important;
            }
            main {
                padding: 0 !important;
                overflow: visible !important;
            }
            #mainCard {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
            }
            #hasilLaporan {
                display: block !important;
                border: 1px solid #D1D5DB !important;
                margin-top: 0 !important;
            }
        }
    </style>
</head>
<body class="bg-[#EAEAEA] h-screen overflow-hidden font-sans">

    <div class="flex h-screen overflow-hidden">

        <!-- SIDEBAR BENDAHARA -->
        <aside class="w-64 h-screen bg-sidebar flex flex-col justify-between text-white flex-shrink-0 shadow-xl overflow-y-auto">
            <div>
                <!-- Profile Section -->
                <div class="flex flex-col items-center mt-8 mb-8">
                    <div class="w-24 h-24 bg-[#1F2937] rounded-full flex items-center justify-center overflow-hidden border-4 border-white/20 shadow-md">
                        <img src="{{ $fotoPetugas }}" alt="Profile" class="w-full h-full object-cover">
                    </div>
                    <h2 class="mt-3 text-lg font-bold tracking-wide">{{ $namaPetugas }}</h2>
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
            <h1 id="pageTitle" class="text-4xl font-extrabold text-black mb-6 tracking-tight">Laporan Keuangan</h1>

            <!-- CARD UTAMA LAPORAN -->
            <div id="mainCard" class="bg-white rounded-xl p-8 shadow-sm border border-gray-200 max-w-5xl min-h-[540px] flex flex-col">

                <!-- BAGIAN FILTER PERIODE (Frame 44) -->
                <div id="filterSection">
                    <label class="block text-xs font-bold text-gray-800 mb-2.5">Periode</label>

                    <div class="flex flex-wrap items-center gap-4">
                        <input type="date"
                               id="tanggalMulai"
                               value="{{ $startDate ?? now()->startOfMonth()->toDateString() }}"
                               class="border border-gray-300 rounded-md px-3 py-2 text-xs text-gray-700 focus:outline-none focus:border-[#5C8A8A] focus:ring-1 focus:ring-[#5C8A8A] w-44">

                        <span class="text-xs font-semibold text-gray-700">s/d</span>

                        <input type="date"
                               id="tanggalSelesai"
                               value="{{ $endDate ?? now()->endOfMonth()->toDateString() }}"
                               class="border border-gray-300 rounded-md px-3 py-2 text-xs text-gray-700 focus:outline-none focus:border-[#5C8A8A] focus:ring-1 focus:ring-[#5C8A8A] w-44">
                    </div>

                    <div class="mt-3.5">
                        <button type="button"
                                onclick="tampilkanLaporan()"
                                class="bg-[#2185D0] hover:bg-blue-600 text-white font-bold text-xs w-44 py-2 rounded-md shadow-sm transition">
                            Tampilkan
                        </button>
                    </div>

                    <hr class="border-gray-200 mt-6">
                </div>

                <!-- HASIL DOKUMEN LAPORAN KEUANGAN (Muncul setelah klik Tampilkan - Frame 30) -->
                <div id="hasilLaporan" class="mt-6 border border-gray-300 rounded-lg p-8 flex-1 flex flex-col justify-between bg-white">
                    <div>
                        <!-- Kop Laporan -->
                        <div class="text-center mb-8">
                            <h2 class="text-base font-extrabold text-gray-900">Laporan Keuangan</h2>
                            <p class="text-xs font-semibold text-gray-800 mt-0.5">Bank Sampah Saung Egang</p>
                            <p id="teksPeriode" class="text-[11px] text-gray-500 mt-0.5">Periode {{ \Carbon\Carbon::parse($startDate ?? now())->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($endDate ?? now())->format('d/m/Y') }}</p>
                        </div>

                        <!-- Rincian Keuangan -->
                        <div class="max-w-lg mx-auto space-y-4 text-xs text-gray-800">

                            <!-- Saldo Awal -->
                            <div class="flex justify-between items-center font-bold">
                                <span>Saldo Awal</span>
                                <span>Rp {{ number_format($saldoAwal ?? 0, 0, ',', '.') }}</span>
                            </div>

                            <!-- Pemasukan -->
                            <div class="space-y-1.5">
                                <p class="font-bold">Pemasukan</p>
                                <div class="pl-4 space-y-1 text-gray-600">
                                    @forelse ($rincianPemasukan ?? [] as $p)
                                        <div class="flex justify-between items-center">
                                            <span>{{ $p->keterangan }}</span>
                                            <span>Rp {{ number_format($p->nominal, 0, ',', '.') }}</span>
                                        </div>
                                    @empty
                                        <div class="flex justify-between items-center italic text-gray-400">
                                            <span>Tidak ada pemasukan pada periode ini</span>
                                            <span>Rp 0</span>
                                        </div>
                                    @endforelse
                                </div>
                                <div class="flex justify-between items-center font-bold pt-1">
                                    <span>Total Pemasukan</span>
                                    <span>Rp {{ number_format($totalPemasukan ?? 0, 0, ',', '.') }}</span>
                                </div>
                            </div>

                            <!-- Pengeluaran -->
                            <div class="space-y-1.5">
                                <p class="font-bold">Pengeluaran</p>
                                <div class="pl-4 space-y-1 text-gray-600">
                                    @forelse ($rincianPengeluaran ?? [] as $p)
                                        <div class="flex justify-between items-center">
                                            <span>{{ $p->keterangan }}</span>
                                            <span>Rp {{ number_format($p->nominal, 0, ',', '.') }}</span>
                                        </div>
                                    @empty
                                        <div class="flex justify-between items-center italic text-gray-400">
                                            <span>Tidak ada pengeluaran pada periode ini</span>
                                            <span>Rp 0</span>
                                        </div>
                                    @endforelse
                                </div>
                                <div class="flex justify-between items-center font-bold pt-1">
                                    <span>Total Pengeluaran</span>
                                    <span>Rp {{ number_format($totalPengeluaran ?? 0, 0, ',', '.') }}</span>
                                </div>
                            </div>

                            <!-- Saldo Akhir -->
                            <div class="flex justify-between items-center font-bold pt-2 border-t border-gray-200 text-gray-900">
                                <span>Saldo Akhir</span>
                                <span>Rp {{ number_format($saldoAkhir ?? 0, 0, ',', '.') }}</span>
                            </div>

                        </div>
                    </div>

                    <!-- Footer Laporan & Tombol Download PDF -->
                    <div class="mt-12 pt-4 relative flex items-center justify-center">
                        <span class="text-[11px] text-gray-400 font-medium">Bank Sampah Saung Egang</span>

                        <a href="{{ route('bendahara.laporan-keuangan.cetak', ['tanggal_mulai' => $startDate ?? now()->toDateString(), 'tanggal_selesai' => $endDate ?? now()->toDateString()]) }}"
                           target="_blank"
                           id="btnDownloadPdf"
                           class="sm:absolute sm:right-0 bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold text-xs px-5 py-2.5 rounded-md shadow-sm transition inline-block">
                            Download PDF
                        </a>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <script>
        function tampilkanLaporan() {
            const mulai = document.getElementById('tanggalMulai').value;
            const selesai = document.getElementById('tanggalSelesai').value;
            window.location.href = `{{ route('bendahara.laporan') }}?tanggal_mulai=${mulai}&tanggal_selesai=${selesai}`;
        }
    </script>
</body>
</html>