<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Bendahara - Metanoia</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Chart.js untuk grafik donat -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- FontAwesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .bg-sidebar { background-color: #5C8A8A; }
        .text-sidebar-active { color: #5C8A8A; }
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
                        <img src="https://api.dicebear.com/7.x/avataaars/svg?seed=SilviaPutri&backgroundColor=1f2937" alt="Profile" class="w-full h-full object-cover">
                    </div>
                    <h2 class="mt-3 text-lg font-bold tracking-wide">Silvia Putri</h2>
                </div>

                <!-- Navigation -->
                <nav class="px-4 space-y-3">
                    <!-- Menu Dashboard (Aktif) -->
                    <a href="{{ route('bendahara.dashboard') }}"
                       class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('bendahara.dashboard') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-house w-7"></i>
                        <span>Dashboard</span>
                    </a>

                    <!-- Menu Transaksi -->
                    <a href="{{ route('bendahara.transaksi') }}"
                       class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('bendahara.transaksi') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-money-bill-transfer w-7"></i>
                        <span>Transaksi</span>
                    </a>

                    <!-- Menu Riwayat -->
                    <a href="{{ route('bendahara.riwayat') }}"
                       class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('bendahara.riwayat') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                        <i class="fa-solid fa-clock-rotate-left w-7"></i>
                        <span>Riwayat</span>
                    </a>

                    <!-- Menu Laporan -->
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
            <h1 class="text-4xl font-extrabold text-black mb-6 tracking-tight">DASHBOARD</h1>

            <!-- 4 CARDS STATISTIK ATAS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
                <!-- Card 1: Saldo Kas Saat Ini -->
                <div class="bg-[#1289C5] rounded-xl p-5 text-white shadow-sm flex flex-col justify-center min-h-[115px]">
                    <h3 class="text-2xl xl:text-[26px] font-bold leading-tight">Rp 4.000.000</h3>
                    <p class="text-xs text-white/90 mt-1.5 font-medium">Saldo Kas Saat Ini</p>
                </div>

                <!-- Card 2: Total Pemasukan -->
                <div class="bg-[#00995D] rounded-xl p-5 text-white shadow-sm flex flex-col justify-center min-h-[115px]">
                    <h3 class="text-2xl xl:text-[26px] font-bold leading-tight">Rp. 1.500.000</h3>
                    <p class="text-xs text-white/90 mt-1.5 font-medium">Total Pemasukan</p>
                </div>

                <!-- Card 3: Total Pengeluaran -->
                <div class="bg-[#C97A16] rounded-xl p-5 text-white shadow-sm flex flex-col justify-center min-h-[115px]">
                    <h3 class="text-2xl xl:text-[26px] font-bold leading-tight">Rp 250.000</h3>
                    <p class="text-xs text-white/90 mt-1.5 font-medium">Total Pengeluaran</p>
                </div>

                <!-- Card 4: Jumlah Transaksi -->
                <div class="bg-[#C83E3B] rounded-xl p-5 text-white shadow-sm flex flex-col justify-center min-h-[115px]">
                    <h3 class="text-2xl xl:text-[26px] font-bold leading-tight">8 Transaksi</h3>
                    <p class="text-xs text-white/90 mt-1.5 font-medium">Jumlah Transaksi</p>
                </div>
            </div>

            <!-- KONTEN BAWAH: TABEL TRANSAKSI TERBARU & RINGKASAN -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                <!-- KOLOM KIRI (8 Kolom): Tabel Transaksi Terbaru -->
                <div class="lg:col-span-8 bg-white rounded-xl p-6 shadow-sm">
                    <h2 class="text-base font-bold text-gray-800 mb-4">Transaksi Terbaru</h2>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-gray-800 font-bold border-b border-gray-200">
                                    <th class="py-3 px-3 w-10">No</th>
                                    <th class="py-3 px-3 w-24">Tanggal</th>
                                    <th class="py-3 px-3 w-28 text-center">Jenis</th>
                                    <th class="py-3 px-3">Keterangan</th>
                                    <th class="py-3 px-3 w-28 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-gray-700">
                                <!-- Baris 1 -->
                                <tr class="bg-gray-100">
                                    <td class="py-3 px-3 font-medium">1</td>
                                    <td class="py-3 px-3">10/10/2026</td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="inline-block bg-[#F5B7B7] text-[#8E2828] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pengeluaran
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">Alokasi Operasional setoran</td>
                                    <td class="py-3 px-3 text-right font-medium">Rp 150.000</td>
                                </tr>

                                <!-- Baris 2 -->
                                <tr class="bg-white">
                                    <td class="py-3 px-3 font-medium">2</td>
                                    <td class="py-3 px-3">01/10/2026</td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="inline-block bg-[#9EE29E] text-[#1F631F] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pemasukan
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">Penjualan sampah ke BSI</td>
                                    <td class="py-3 px-3 text-right font-medium">Rp 2.000.000</td>
                                </tr>

                                <!-- Baris 3 -->
                                <tr class="bg-gray-100">
                                    <td class="py-3 px-3 font-medium">3</td>
                                    <td class="py-3 px-3">10/10/2026</td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="inline-block bg-[#F5B7B7] text-[#8E2828] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pengeluaran
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">Perlengkapan Operasional</td>
                                    <td class="py-3 px-3 text-right font-medium">Rp 50.000</td>
                                </tr>

                                <!-- Baris 4 -->
                                <tr class="bg-white">
                                    <td class="py-3 px-3 font-medium">4</td>
                                    <td class="py-3 px-3">01/10/2026</td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="inline-block bg-[#9EE29E] text-[#1F631F] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pemasukan
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">Penjualan sampah ke BSI</td>
                                    <td class="py-3 px-3 text-right font-medium">Rp 2.000.000</td>
                                </tr>

                                <!-- Baris 5 -->
                                <tr class="bg-gray-100">
                                    <td class="py-3 px-3 font-medium">5</td>
                                    <td class="py-3 px-3">10/10/2026</td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="inline-block bg-[#F5B7B7] text-[#8E2828] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pengeluaran
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">Transportasi dan Pengangkutan</td>
                                    <td class="py-3 px-3 text-right font-medium">Rp 150.000</td>
                                </tr>

                                <!-- Baris 6 -->
                                <tr class="bg-white">
                                    <td class="py-3 px-3 font-medium">6</td>
                                    <td class="py-3 px-3">01/10/2026</td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="inline-block bg-[#9EE29E] text-[#1F631F] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pemasukan
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">Penjualan sampah ke BSI</td>
                                    <td class="py-3 px-3 text-right font-medium">Rp 2.000.000</td>
                                </tr>

                                <!-- Baris 7 -->
                                <tr class="bg-gray-100">
                                    <td class="py-3 px-3 font-medium">7</td>
                                    <td class="py-3 px-3">10/10/2026</td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="inline-block bg-[#F5B7B7] text-[#8E2828] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pengeluaran
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">Perawatan Alat</td>
                                    <td class="py-3 px-3 text-right font-medium">Rp 150.000</td>
                                </tr>

                                <!-- Baris 8 -->
                                <tr class="bg-white">
                                    <td class="py-3 px-3 font-medium">8</td>
                                    <td class="py-3 px-3">01/10/2026</td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="inline-block bg-[#9EE29E] text-[#1F631F] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                            Pemasukan
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">Penjualan sampah ke BSI</td>
                                    <td class="py-3 px-3 text-right font-medium">Rp 2.000.000</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- KOLOM KANAN (4 Kolom): Ringkasan & Donut Chart -->
                <div class="lg:col-span-4 bg-white rounded-xl p-6 shadow-sm flex flex-col justify-between">
                    <!-- Bagian Ringkasan -->
                    <div>
                        <h2 class="text-base font-bold text-gray-800 mb-4">Ringkasan</h2>

                        <div class="space-y-3 text-xs text-gray-700">
                            <div class="flex justify-between items-center">
                                <span>Saldo Awal</span>
                                <span class="font-medium">Rp 3.500.000</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span>Total Pemasukan</span>
                                <span class="font-medium">Rp 1.500.000</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span>Total Pengeluaran</span>
                                <span class="font-medium">Rp 250.000</span>
                            </div>

                            <hr class="border-gray-300 my-2">

                            <div class="flex justify-between items-center text-gray-900 font-bold pt-1">
                                <span>Saldo Akhir</span>
                                <span>Rp. 4.750.000</span>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian Persentase Berat per Kategori (Donut Chart) -->
                    <div class="mt-8">
                        <h3 class="text-xs font-bold text-gray-800 mb-4">Persentase Berat per Kategori</h3>

                        <div class="relative h-48 w-full flex items-center justify-center">
                            <canvas id="pengeluaranDonutChart"></canvas>
                        </div>

                        <!-- Legend Bawah -->
                        <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1.5 mt-4 text-[10px] text-gray-600">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#4E89E8] inline-block"></span>
                                <span>Alokasi Operasional</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#E59838] inline-block"></span>
                                <span>Perlengkapan Operasional</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#A5A5A5] inline-block"></span>
                                <span>Perawatan Alat</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- SCRIPT CHART.JS UNTUK DONUT CHART -->
    <script>
        const ctxDonut = document.getElementById('pengeluaranDonutChart').getContext('2d');

        // Plugin untuk menampilkan teks "Rp 250.000" di tengah lubang donat
        const centerTextPlugin = {
            id: 'centerText',
            afterDraw(chart) {
                const { ctx, chartArea: { left, right, top, bottom } } = chart;
                ctx.save();
                const centerX = (left + right) / 2;
                const centerY = (top + bottom) / 2;
                ctx.font = 'bold 13px sans-serif';
                ctx.fillStyle = '#1F2937';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText('Rp 250.000', centerX, centerY);
                ctx.restore();
            }
        };

        new Chart(ctxDonut, {
            type: 'doughnut',
            data: {
                labels: ['Alokasi Operasional', 'Perlengkapan Operasional', 'Perawatan Alat'],
                datasets: [{
                    data: [150000, 50000, 50000],
                    backgroundColor: [
                        '#4E89E8', // Biru
                        '#E59838', // Oranye
                        '#A5A5A5'  // Abu-abu
                    ],
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                    cutout: '62%'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' Rp ' + context.parsed.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            },
            plugins: [centerTextPlugin]
        });
    </script>
</body>
</html>