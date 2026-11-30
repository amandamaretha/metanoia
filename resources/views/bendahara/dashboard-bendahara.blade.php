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
                        <img src="{{ $fotoPetugas }}" alt="Profile" class="w-full h-full object-cover">
                    </div>
                    <h2 class="mt-3 text-lg font-bold tracking-wide">{{ $namaPetugas }}</h2>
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
                    <h3 class="text-2xl xl:text-[26px] font-bold leading-tight">Rp {{ number_format($saldoKas ?? 0, 0, ',', '.') }}</h3>
                    <p class="text-xs text-white/90 mt-1.5 font-medium">Saldo Kas Saat Ini</p>
                </div>

                <!-- Card 2: Total Pemasukan -->
                <div class="bg-[#00995D] rounded-xl p-5 text-white shadow-sm flex flex-col justify-center min-h-[115px]">
                    <h3 class="text-2xl xl:text-[26px] font-bold leading-tight">Rp {{ number_format($totalPemasukan ?? 0, 0, ',', '.') }}</h3>
                    <p class="text-xs text-white/90 mt-1.5 font-medium">Total Pemasukan</p>
                </div>

                <!-- Card 3: Total Pengeluaran -->
                <div class="bg-[#C97A16] rounded-xl p-5 text-white shadow-sm flex flex-col justify-center min-h-[115px]">
                    <h3 class="text-2xl xl:text-[26px] font-bold leading-tight">Rp {{ number_format($totalPengeluaran ?? 0, 0, ',', '.') }}</h3>
                    <p class="text-xs text-white/90 mt-1.5 font-medium">Total Pengeluaran</p>
                </div>

                <!-- Card 4: Jumlah Transaksi -->
                <div class="bg-[#C83E3B] rounded-xl p-5 text-white shadow-sm flex flex-col justify-center min-h-[115px]">
                    <h3 class="text-2xl xl:text-[26px] font-bold leading-tight">{{ $jumlahTransaksi ?? 0 }} Transaksi</h3>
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
                                @forelse ($transaksiTerbaru as $index => $t)
                                    <tr class="{{ $loop->iteration % 2 === 1 ? 'bg-gray-100' : 'bg-white' }}">
                                        <td class="py-3 px-3 font-medium">{{ $loop->iteration }}</td>
                                        <td class="py-3 px-3">{{ $t->tanggal->format('d/m/Y') }}</td>
                                        <td class="py-3 px-3 text-center">
                                            @if ($t->jenis === 'pemasukan')
                                                <span class="inline-block bg-[#9EE29E] text-[#1F631F] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                                    Pemasukan
                                                </span>
                                            @else
                                                <span class="inline-block bg-[#F5B7B7] text-[#8E2828] font-semibold px-3 py-1 rounded text-[11px] w-24">
                                                    Pengeluaran
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3">{{ $t->keterangan }}</td>
                                        <td class="py-3 px-3 text-right font-medium">Rp {{ number_format($t->nominal, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-6 text-center text-gray-400">Belum ada transaksi tercatat.</td>
                                    </tr>
                                @endforelse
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
                                <span class="font-medium">Rp {{ number_format($saldoAwal ?? 0, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span>Total Pemasukan</span>
                                <span class="font-medium">Rp {{ number_format($totalPemasukan ?? 0, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span>Total Pengeluaran</span>
                                <span class="font-medium">Rp {{ number_format($totalPengeluaran ?? 0, 0, ',', '.') }}</span>
                            </div>

                            <hr class="border-gray-300 my-2">

                            <div class="flex justify-between items-center text-gray-900 font-bold pt-1">
                                <span>Saldo Akhir</span>
                                <span>Rp {{ number_format($saldoAkhir ?? 0, 0, ',', '.') }}</span>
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
                            @foreach ($donutLegend as $leg)
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full inline-block" style="background-color: {{ $leg['color'] }}"></span>
                                    <span>{{ $leg['nama'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- SCRIPT CHART.JS UNTUK DONUT CHART -->
    <script>
        const ctxDonut = document.getElementById('pengeluaranDonutChart').getContext('2d');

        // Plugin untuk menampilkan teks total pengeluaran di tengah lubang donat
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
                ctx.fillText('Rp ' + ({{ (int) ($totalPengeluaran ?? 0) }}).toLocaleString('id-ID'), centerX, centerY);
                ctx.restore();
            }
        };

        new Chart(ctxDonut, {
            type: 'doughnut',
            data: {
                labels: @json($donutLabels ?? []),
                datasets: [{
                    data: @json($donutValues ?? []),
                    backgroundColor: @json($donutColors ?? []),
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