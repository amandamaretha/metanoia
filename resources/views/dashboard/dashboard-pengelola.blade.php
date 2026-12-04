<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pengelola</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Chart.js untuk grafik -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- FontAwesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .bg-sidebar { background-color: #5C8A8A; }
        .text-sidebar-active { color: #5C8A8A; }
    </style>
</head>
<body class="bg-gray-200 h-screen overflow-hidden font-sans">

    <div class="flex h-screen overflow-hidden">

        <!-- SIDEBAR -->
        <aside class="w-64 h-screen bg-sidebar flex flex-col text-white flex-shrink-0 shadow-xl overflow-y-auto">
            <!-- Profile Section -->
            <div class="flex flex-col items-center mt-8 mb-8">
                <div class="w-24 h-24 bg-blue-200 rounded-full flex items-center justify-center overflow-hidden border-4 border-white/20 shadow-md">
                    <img src="{{ $fotoPetugas }}" alt="Profile" class="w-full h-full object-cover">
                </div>
                <h2 class="mt-3 text-lg font-bold">{{ $namaPetugas }}</h2>
            </div>

            <!-- Navigation -->
            <nav class="px-4 space-y-4 pb-6">
                <!-- Menu Dashboard -->
                <a href="{{ route('pengelola.dashboard') }}"
                   class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('pengelola.dashboard') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                    <i class="fa-solid fa-house w-7"></i>
                    <span>Dashboard</span>
                </a>

                <!-- Menu Nasabah -->
                <a href="{{ route('pengelola.nasabah') }}"
                   class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('pengelola.nasabah*') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                    <i class="fa-solid fa-users w-7"></i>
                    <span>Nasabah</span>
                </a>

                <!-- Menu Transaksi -->
                <a href="{{ route('pengelola.transaksi') }}"
                   class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('pengelola.transaksi') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                    <i class="fa-solid fa-money-bill-transfer w-7"></i>
                    <span>Transaksi</span>
                </a>

                <!-- Menu Penimbangan -->
                <a href="{{ route('pengelola.penimbangan') }}"
                   class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('pengelola.penimbangan') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                    <i class="fa-solid fa-scale-balanced w-7"></i>
                    <span>Penimbangan</span>
                </a>

                <!-- Menu Detail Sampah -->
                <a href="{{ route('pengelola.detail-sampah') }}"
                   class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('pengelola.detail-sampah*') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                    <i class="fa-solid fa-trash w-7"></i>
                    <span>Detail Sampah</span>
                </a>

                <!-- Menu Laporan -->
                <a href="{{ route('pengelola.laporan') }}"
                   class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('pengelola.laporan') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                    <i class="fa-solid fa-file-lines w-7"></i>
                    <span>Laporan</span>
                </a>

                <!-- Menu Pengaturan -->
                <a href="{{ route('pengelola.pengaturan') }}"
                   class="flex items-center px-5 py-3 rounded-xl transition-colors {{ Request::routeIs('pengelola.pengaturan') ? 'bg-gray-100 text-sidebar-active font-bold shadow-sm' : 'hover:bg-white/10 font-semibold' }}">
                    <i class="fa-solid fa-gear w-7"></i>
                    <span>Pengaturan</span>
                </a>
            </nav>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="flex-1 p-8 overflow-y-auto">
            <h1 class="text-4xl font-extrabold text-black mb-8">DASHBOARD</h1>

            <!-- CARDS STATISTIK -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <!-- Card 1 -->
                <div class="bg-[#00B4D8] rounded-xl text-white relative overflow-hidden flex flex-col justify-between shadow-md">
                    <div class="p-5 relative z-10">
                        <h3 class="text-4xl font-bold">{{ $totalNasabah }}</h3>
                        <p class="text-sm mt-1">Total Nasabah</p>
                    </div>
                    <i class="fa-solid fa-users absolute right-4 top-4 text-7xl text-white/20"></i>
                    <a href="{{ route('pengelola.nasabah') }}" class="bg-black/10 py-2 px-5 text-sm flex items-center justify-between hover:bg-black/20 transition">
                        Lihat Detail <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>

                <!-- Card 2 -->
                <div class="bg-[#00A86B] rounded-xl text-white relative overflow-hidden flex flex-col justify-between shadow-md">
                    <div class="p-5 relative z-10">
                        <h3 class="text-4xl font-bold">{{ $totalSetoranPekanIni }}</h3>
                        <p class="text-sm mt-1">Setoran Pekan Ini</p>
                    </div>
                    <i class="fa-solid fa-wallet absolute right-4 top-4 text-7xl text-white/20"></i>
                    <a href="{{ route('pengelola.laporan') }}" class="bg-black/10 py-2 px-5 text-sm flex items-center justify-between hover:bg-black/20 transition">
                        Lihat Detail <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>

                <!-- Card 3 -->
                <div class="bg-[#F29F05] rounded-xl text-white relative overflow-hidden flex flex-col justify-between shadow-md">
                    <div class="p-5 relative z-10">
                        <h3 class="text-4xl font-bold">{{ (float) $totalBeratSampah }}Kg</h3>
                        <p class="text-sm mt-1">Sampah Masuk</p>
                    </div>
                    <i class="fa-solid fa-scale-unbalanced absolute right-4 top-4 text-7xl text-white/20"></i>
                    <a href="{{ route('pengelola.laporan') }}" class="bg-black/10 py-2 px-5 text-sm flex items-center justify-between hover:bg-black/20 transition">
                        Lihat Detail <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>

                <!-- Card 4 -->
                <div class="bg-[#D33F3F] rounded-xl text-white relative overflow-hidden flex flex-col justify-between shadow-md">
                    <div class="p-5 relative z-10">
                        <h3 class="text-2xl font-bold mt-2">Rp {{ number_format($totalNilaiSetoran, 0, ',', '.') }}</h3>
                        <p class="text-sm mt-1">Nilai Setoran Pekan ini</p>
                    </div>
                    <i class="fa-solid fa-sack-dollar absolute right-4 top-4 text-7xl text-white/20"></i>
                    <a href="{{ route('pengelola.laporan') }}" class="bg-black/10 py-2 px-5 text-sm flex items-center justify-between hover:bg-black/20 transition">
                        Lihat Detail <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <!-- CHARTS & TABLE SECTION -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Left Column (Charts) -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Chart Kategori Sampah -->
                    <div class="bg-white rounded-xl p-6 shadow-sm">
                        <h4 class="text-gray-500 text-sm mb-4">Kategori Sampah Masuk Pekan Ini</h4>
                        <div class="h-64">
                            <canvas id="kategoriChart"></canvas>
                        </div>
                    </div>

                    <!-- Chart Ringkasan Sampah -->
                    <div class="bg-white rounded-xl p-6 shadow-sm">
                        <h4 class="text-gray-500 text-sm mb-4">Ringkasan Sampah Masuk Bulan {{ $namaBulan ?? now()->locale('id')->translatedFormat('F') }}</h4>
                        <div class="h-64">
                            <canvas id="ringkasanChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Right Column (Table) -->
                <div class="bg-white rounded-xl p-6 shadow-sm flex flex-col">
                    <h4 class="text-gray-500 text-sm mb-4 border-b pb-2">Transaksi Terbaru</h4>

                    <div class="flex-1">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th class="py-2 font-bold text-black">Nasabah</th>
                                    <th class="py-2 font-bold text-black">Jenis Sampah</th>
                                    <th class="py-2 font-bold text-black text-center">Berat(Kg)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($transaksiTerbaru ?? [] as $index => $item)
                                    <tr class="{{ $index % 2 === 0 ? 'bg-gray-100' : '' }}">
                                        <td class="py-2 px-2 rounded-l-md text-gray-700">{{ \Illuminate\Support\Str::limit($item->nasabah->nama ?? '-', 14) }}</td>
                                        <td class="py-2 text-gray-700">{{ \Illuminate\Support\Str::limit($item->jenisSampah->nama ?? '-', 16) }}</td>
                                        <td class="py-2 px-2 rounded-r-md text-center"><span class="bg-[#F3E5F5] text-purple-700 py-1 px-3 rounded-md font-medium">{{ (float) ($item->berat ?? 0) }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="py-4 text-center text-gray-500">Belum ada transaksi terbaru</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>

                        @if(empty($transaksiTerbaru) || count($transaksiTerbaru) < 4)
                        <!-- Placeholder baris kosong -->
                        <div class="mt-4 space-y-2">
                            <div class="bg-gray-200 h-6 rounded w-full"></div>
                            <div class="bg-gray-200 h-6 rounded w-full"></div>
                        </div>
                        @endif
                    </div>

                    <div class="mt-4 text-right pt-4 border-t">
                        <a href="{{ route('pengelola.transaksi') }}" class="text-blue-500 text-sm hover:underline">Selengkapnya <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- SCRIPT UNTUK GRAFIK (Chart.js) -->
    <script>
        // Chart Kategori Sampah (Horizontal Bar)
        const ctxKategori = document.getElementById('kategoriChart').getContext('2d');
        new Chart(ctxKategori, {
            type: 'bar',
            data: {
                labels: @json($kategoriLabels),
                datasets: [{
                    label: 'Satuan (Kg)',
                    data: @json($kategoriNilai),
                    backgroundColor: [
                        '#6EA8FF',
                        '#F8D361',
                        '#50C8B5',
                        '#FF9494',
                        '#978CFF'
                    ],
                    borderWidth: 0,
                    barThickness: 12
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        grid: { borderDash: [5, 5] },
                        beginAtZero: true
                    },
                    y: {
                        grid: { display: false }
                    }
                }
            }
        });

        // Chart Ringkasan Sampah (Bar Chart)
        const ctxRingkasan = document.getElementById('ringkasanChart').getContext('2d');
        new Chart(ctxRingkasan, {
            type: 'bar',
            data: {
                labels: {{ \Illuminate\Support\Js::from($ringkasanBulanLabels ?? ['Pekan 1', 'Pekan 2', 'Pekan 3', 'Pekan 4', 'Pekan 5']) }},
                datasets: [
                    {
                        label: 'Total Sampah (Kg)',
                        data: {{ \Illuminate\Support\Js::from($ringkasanBulanData ?? [0, 0, 0, 0, 0]) }},
                        backgroundColor: '#74D3B6',
                        barPercentage: 0.8,
                        categoryPercentage: 0.5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, boxWidth: 10 }
                    }
                },
                scales: {
                    y: {
                        grid: { borderDash: [5, 5] },
                        beginAtZero: true
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    </script>
</body>
</html>