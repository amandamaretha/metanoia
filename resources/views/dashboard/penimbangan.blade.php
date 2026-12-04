<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penimbangan - Metanoia</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .bg-sidebar { background-color: #5C8A8A; }
        .text-sidebar-active { color: #5C8A8A; background-color: #F3F4F6; }

        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Animasi kedip untuk indikator IoT */
        @keyframes blink { 50% { opacity: 0.5; } }
        .animate-blink { animation: blink 1.5s infinite; }
    </style>
</head>
<body class="bg-[#EAEAEA] h-screen font-sans relative">

    <div class="flex h-screen overflow-hidden">

        <!-- SIDEBAR -->
        <aside class="w-64 bg-sidebar flex flex-col text-white justify-between relative z-10 pb-6 shadow-xl flex-shrink-0">
            <div>
                <div class="flex flex-col items-center mt-10 mb-8">
                    <div class="w-24 h-24 bg-blue-200 rounded-full flex items-center justify-center overflow-hidden border-4 border-white/20 shadow-md">
                        <img src="{{ $fotoPetugas }}" alt="Profile" class="w-full h-full object-cover">
                    </div>
                    <h2 class="mt-4 text-lg font-bold">{{ $namaPetugas }}</h2>
                </div>

                <nav class="px-4 space-y-2">
                    <a href="{{ route('pengelola.dashboard') }}" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg font-semibold transition-colors">
                        <i class="fa-solid fa-house w-6"></i><span>Dashboard</span>
                    </a>
                    <a href="{{ route('pengelola.nasabah') }}" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg font-semibold transition-colors">
                        <i class="fa-solid fa-users w-6"></i><span>Nasabah</span>
                    </a>
                    <a href="{{ route('pengelola.transaksi') }}" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg font-semibold transition-colors">
                        <i class="fa-solid fa-money-bill-transfer w-6"></i><span>Transaksi</span>
                    </a>
                    <a href="{{ route('pengelola.penimbangan') }}" class="flex items-center px-4 py-3 bg-gray-100 text-sidebar-active rounded-lg font-bold transition-colors shadow-sm">
                        <i class="fa-solid fa-scale-balanced w-6"></i><span>Penimbangan</span>
                    </a>
                    <a href="{{ route('pengelola.detail-sampah') }}" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg font-semibold transition-colors">
                        <i class="fa-solid fa-trash w-6"></i><span>Detail Sampah</span>
                    </a>
                    <a href="{{ route('pengelola.laporan') }}" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg font-semibold transition-colors">
                        <i class="fa-solid fa-file-lines w-6"></i><span>Laporan</span>
                    </a>
                </nav>
            </div>

            <div class="px-4 mt-auto">
                <a href="{{ route('pengelola.pengaturan') }}" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg font-semibold transition-colors">
                    <i class="fa-solid fa-gear w-6"></i><span>Pengaturan</span>
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT CONTAINER -->
        <main class="flex-1 overflow-hidden relative z-0 flex flex-col bg-[#EAEAEA]">

            <!-- ============================================== -->
            <!-- VIEW 1: HALAMAN PENCARIAN NASABAH -->
            <!-- ============================================== -->
            <div id="viewCariNasabah" class="flex flex-col h-full w-full transition-all">
                <div class="bg-[#F1C54C] px-10 pt-10 pb-8 rounded-bl-[35px] shadow-sm w-full flex-shrink-0">
                    <h1 class="text-[34px] font-extrabold text-black">Penimbangan</h1>
                </div>

                <div class="p-10 pt-8 overflow-y-auto flex-1">
                    <div class="bg-white rounded-xl shadow-md border border-gray-200 p-8 w-full max-w-5xl mx-auto min-h-[500px]">
                        <div class="mb-6">
                            <h2 class="text-2xl font-extrabold text-black">Cari Nasabah</h2>
                            <p class="text-gray-400 font-medium text-sm mt-1">Pilih nasabah untuk memulai penimbangan</p>
                        </div>

                        <div class="flex items-center gap-4 mb-6 w-full max-w-[650px]">
                            <button onclick="simulasiScanQR()" class="bg-[#B4E99C] border-2 border-[#81D064] hover:bg-[#a2db89] text-black font-bold py-2.5 px-6 rounded-md shadow-sm transition-colors text-sm flex items-center gap-2 whitespace-nowrap">
                                <i class="fa-solid fa-qrcode text-lg"></i> Scan QR
                            </button>

                            <div class="relative flex-1">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                                </span>
                                <input type="text" id="searchInput" onkeyup="filterNasabah()" placeholder="Cari nama nasabah"
                                    class="w-full pl-9 pr-4 py-2.5 rounded-md border-2 border-gray-200 focus:outline-none focus:border-[#5C8A8A] text-sm text-gray-700 font-medium transition-colors">
                            </div>
                        </div>

                        <div class="flex flex-col border border-gray-300 rounded-md w-full max-w-full" id="daftarNasabah">
                            @forelse ($nasabahList as $nasabah)
                                <div class="nasabah-item flex items-center justify-between p-4 border-b border-gray-200 hover:bg-gray-50 cursor-pointer transition-all"
                                     data-id="{{ $nasabah->id }}"
                                     data-nama="{{ $nasabah->nama }}"
                                     data-nik="{{ $nasabah->masked_nik }}"
                                     data-telp="{{ $nasabah->no_telp }}"
                                     data-alamat="{{ $nasabah->alamat ?? '-' }}"
                                     data-saldo="{{ $nasabah->saldo }}"
                                     data-status="{{ $nasabah->status }}"
                                     onclick="pilihNasabah(this)">
                                    <div class="flex items-center gap-4 w-1/3">
                                        <div class="w-10 h-10 rounded-full border-2 border-yellow-400 overflow-hidden">
                                            <img src="https://api.dicebear.com/7.x/avataaars/svg?seed={{ urlencode($nasabah->nama) }}" class="w-full h-full object-cover">
                                        </div>
                                        <span class="font-bold text-black nasabah-nama text-[15px]">{{ $nasabah->nama }}</span>
                                    </div>
                                    <div class="w-1/3 text-center text-gray-500 font-medium text-sm">{{ $nasabah->masked_nik }}</div>
                                    <div class="w-1/3 text-right text-gray-400 font-medium text-sm truncate">{{ $nasabah->alamat ?? '-' }}</div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-gray-400 font-medium text-sm">Belum ada nasabah terdaftar.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div> <!-- END VIEW 1 -->

            <!-- ============================================== -->
            <!-- VIEW 2: HALAMAN PILIH JENIS SAMPAH (REVISI) -->
            <!-- ============================================== -->
            <div id="viewPilihJenis" class="hidden flex-col h-full w-full transition-all">

                <div class="bg-[#F3C546] px-10 pt-8 pb-6 rounded-bl-[35px] shadow-md w-full flex-shrink-0 relative">
                    <button onclick="kembaliKePencarian()" class="absolute top-8 right-10 flex items-center gap-2 text-[#0c2f2a] hover:text-black font-bold transition-colors">
                        <i class="fa-solid fa-circle-xmark text-2xl"></i> <span class="text-sm">Batal</span>
                    </button>
                    <h1 class="text-[34px] font-extrabold text-black mb-6">Penimbangan</h1>

                    <div class="bg-[#CBE6DF] border-[1.5px] border-[#103D34] rounded-xl p-5 flex flex-col md:flex-row items-center justify-between shadow-sm mb-6">
                        <div class="flex-1 w-full flex flex-col items-center justify-center md:border-r-[1.5px] border-[#103D34] py-2">
                            <span class="text-[#103D34] font-extrabold text-lg mb-0.5">Status Akun</span>
                            <span id="detailStatusNasabah" class="text-[#59AC41] font-bold flex items-center gap-2 text-sm"><div class="w-2.5 h-2.5 bg-[#59AC41] rounded-full shadow-sm"></div> Aktif</span>
                        </div>
                        <div class="flex-[1.5] w-full px-6 flex flex-col justify-center py-2 text-center md:text-left md:border-r-[1.5px] border-[#103D34] mt-4 md:mt-0">
                            <span id="detailNamaNasabah" class="text-[#103D34] font-extrabold text-lg leading-tight mb-0.5">Nama Nasabah</span>
                            <span id="detailTelpNasabah" class="text-[#103D34] font-medium text-[15px] leading-tight">+62 878 2546 9878</span>
                            <span id="detailAlamatNasabah" class="text-[#103D34] font-medium text-[15px] leading-tight">Alamat Nasabah</span>
                        </div>
                        <div class="flex-1 w-full flex items-center justify-center gap-4 py-2 mt-4 md:mt-0">
                            <i class="fa-solid fa-wallet text-[32px] text-[#103D34]"></i>
                            <div class="flex flex-col">
                                <span class="text-[#103D34] font-extrabold text-lg leading-tight mb-0.5">Total Saldo</span>
                                <span id="detailSaldoNasabah" class="text-[#103D34] font-medium text-[15px] leading-tight">Rp. 540.000</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-between items-end mt-4">
                        <h2 class="text-[34px] font-extrabold text-[#103D34]">Jenis Sampah</h2>
                        <div class="flex items-center gap-3 z-10 relative">
                            <button onclick="bukaModalTimbang()" class="bg-[#5CB655] hover:bg-green-600 text-white font-bold py-2.5 px-6 rounded-md shadow-md transition-colors text-[17px] flex items-center gap-2 border-[1.5px] border-white">
                                <i class="fa-solid fa-scale-balanced text-[16px]"></i> Timbang Sekarang
                            </button>
                            <!-- Tombol Ikon Keranjang Biru + Badge -->
                            <button onclick="bukaKeranjang()" title="Lihat Keranjang Setoran" class="relative bg-[#3B82F6] hover:bg-blue-600 text-white w-11 h-11 rounded-md shadow-md flex items-center justify-center border-[1.5px] border-white transition-colors">
                                <i class="fa-solid fa-basket-shopping text-lg"></i>
                                <span id="badgeKeranjangView2" class="hidden absolute -top-2 -right-2 bg-[#EF4444] text-white text-xs font-extrabold w-5 h-5 rounded-full flex items-center justify-center shadow">0</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="px-10 py-8 flex-1 overflow-y-auto">
                    <div id="gridJenisSampahPenimbangan" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        <!-- Data otomatis dirender di sini melalui JS -->
                    </div>
                </div>

            </div> <!-- END VIEW 2 -->

            <!-- ============================================== -->
            <!-- VIEW 3: HALAMAN PROSES TIMBANG IoT (REVISI) -->
            <!-- ============================================== -->
            <div id="viewProsesTimbang" class="hidden flex-col h-full w-full transition-all">

                <!-- Banner Kuning -->
                <div class="bg-[#F3C546] px-10 pt-8 pb-6 rounded-bl-[35px] shadow-md w-full flex-shrink-0 relative">
                    <h1 class="text-[34px] font-extrabold text-black mb-6">Penimbangan</h1>

                    <!-- Kartu Info Nasabah -->
                    <div class="bg-[#CBE6DF] border-[1.5px] border-[#103D34] rounded-xl p-5 flex flex-col md:flex-row items-center justify-between shadow-sm mb-5">
                        <div class="flex-1 w-full flex flex-col items-center justify-center md:border-r-[1.5px] border-[#103D34] py-1">
                            <span class="text-[#103D34] font-extrabold text-lg mb-0.5">Status Akun</span>
                            <span id="timbangStatusNasabah" class="text-[#59AC41] font-bold flex items-center gap-2 text-sm"><div class="w-2.5 h-2.5 bg-[#59AC41] rounded-full shadow-sm animate-blink"></div> Aktif</span>
                        </div>
                        <div class="flex-[1.5] w-full px-6 flex flex-col justify-center py-1 text-center md:text-left md:border-r-[1.5px] border-[#103D34] mt-4 md:mt-0">
                            <span id="timbangNamaNasabah" class="text-[#103D34] font-extrabold text-lg leading-tight mb-0.5">Nama Nasabah</span>
                            <span id="timbangTelpNasabah" class="text-[#103D34] font-medium text-[15px] leading-tight">+62 878 2546 9878</span>
                            <span id="timbangAlamatNasabah" class="text-[#103D34] font-medium text-[15px] leading-tight">Alamat Nasabah</span>
                        </div>
                        <div class="flex-1 w-full flex items-center justify-center gap-4 py-1 mt-4 md:mt-0">
                            <i class="fa-solid fa-wallet text-[32px] text-[#103D34]"></i>
                            <div class="flex flex-col">
                                <span class="text-[#103D34] font-extrabold text-lg leading-tight mb-0.5">Total Saldo</span>
                                <span id="timbangSaldoNasabah" class="text-[#103D34] font-medium text-[15px] leading-tight">Rp. 540.000</span>
                            </div>
                        </div>
                    </div>

                    <!-- Baris Kode Produk, Nama Produk & Ikon Keranjang -->
                    <div class="flex flex-wrap items-center justify-between gap-4 mt-2 pb-1">
                        <div class="flex flex-wrap items-center gap-6 flex-1">
                            <div class="flex items-center gap-3">
                                <label class="font-extrabold text-[#103D34] text-lg">Kode Produk:</label>
                                <div id="timbangKodeProduk" class="bg-white px-4 py-1.5 rounded shadow-sm border border-gray-200 text-gray-700 font-bold min-w-[80px] text-center">POS</div>
                            </div>
                            <div class="flex items-center gap-3 flex-1 min-w-[260px]">
                                <label class="font-extrabold text-[#103D34] text-lg whitespace-nowrap">Nama Produk:</label>
                                <div id="timbangNamaProduk" class="bg-white px-4 py-1.5 rounded shadow-sm border border-gray-200 text-gray-700 font-medium w-full max-w-md">Gelas / Cup Bening Bersih</div>
                            </div>
                        </div>

                        <!-- Tombol Ikon Keranjang Biru + Badge -->
                        <button onclick="bukaKeranjang()" title="Lihat Keranjang Setoran" class="relative bg-[#3B82F6] hover:bg-blue-600 text-white w-11 h-11 rounded-md shadow-md flex items-center justify-center border-[1.5px] border-white transition-colors">
                            <i class="fa-solid fa-basket-shopping text-lg"></i>
                            <span id="badgeKeranjangView3" class="hidden absolute -top-2 -right-2 bg-[#EF4444] text-white text-xs font-extrabold w-5 h-5 rounded-full flex items-center justify-center shadow">0</span>
                        </button>
                    </div>
                </div>

                <!-- Area Kartu IoT, Kondisi Sampah & Ringkasan Bawah -->
                <div class="px-10 py-6 flex-1 overflow-y-auto flex flex-col justify-between items-center">

                    <div class="flex flex-col md:flex-row gap-6 w-full max-w-5xl justify-center">

                        <!-- Kartu Kiri: Timbangan IoT -->
                        <div class="bg-white rounded-xl shadow-[0_6px_24px_rgb(0,0,0,0.07)] w-full md:w-[46%] overflow-hidden border border-gray-200 flex flex-col">
                            <div class="bg-[#D3F5BB] px-5 py-3.5 flex items-center justify-between border-b border-gray-200">
                                <div class="flex items-center gap-3 text-[#103D34]">
                                    <i class="fa-solid fa-scale-unbalanced text-xl"></i>
                                    <div class="flex flex-col">
                                        <span class="font-extrabold text-[15px] leading-tight">Timbangan IoT Terhubung</span>
                                        <span class="text-[11px] font-medium opacity-80">Data diterima secara real-time</span>
                                    </div>
                                </div>
                                <span class="bg-[#85DF4B] text-[#0a2721] text-[11px] font-extrabold px-3 py-1 rounded-full shadow-sm animate-pulse">Online</span>
                            </div>

                            <div class="p-6 flex-1 flex flex-col items-center justify-center">
                                <div class="w-full flex items-center justify-start gap-2 mb-1">
                                    <i class="fa-solid fa-weight-hanging text-[#5C8A8A]"></i>
                                    <span class="text-gray-500 font-bold text-xs">Berat Terbaca</span>
                                </div>
                                <span class="text-[#103D34] font-extrabold text-sm tracking-wide mt-2">BERAT TERBACA OTOMATIS</span>
                                <div class="flex flex-col items-center my-3">
                                    <span id="angkaBeratIoT" class="text-[76px] font-black text-[#103D34] leading-none tracking-tighter">0,00</span>
                                    <span class="text-3xl font-extrabold text-[#103D34] mt-1">kg</span>
                                </div>
                                <div class="mt-2 flex items-center gap-2 text-gray-400 text-xs font-medium">
                                    <i class="fa-solid fa-circle-check text-green-500"></i> Data diterima dari perangkat IoT
                                </div>
                            </div>
                        </div>

                        <!-- Kartu Kanan: Kondisi Sampah (BARU) -->
                        <div class="bg-white rounded-xl shadow-[0_6px_24px_rgb(0,0,0,0.07)] w-full md:w-[54%] border border-gray-200 p-6 flex flex-col justify-between">
                            <div>
                                <h3 class="text-[#103D34] font-extrabold text-lg">Kondisi Sampah</h3>
                                <p class="text-gray-400 text-xs font-medium mb-4">Pilih kondisi sampah yang akan disetorkan</p>

                                <div class="space-y-3" id="opsiKondisiSampah">
                                    <!-- Opsi 1: Sudah Dipilah -->
                                    <label onclick="pilihKondisi('Sudah Dipilah')" class="kondisi-card flex items-center gap-4 p-3.5 rounded-lg border-[1.5px] border-[#103D34] bg-[#F4FBF8] cursor-pointer transition-all">
                                        <input type="radio" name="kondisi_sampah" value="Sudah Dipilah" checked class="w-4 h-4 accent-[#103D34]">
                                        <i class="fa-solid fa-recycle text-xl text-[#103D34] w-6 text-center"></i>
                                        <div class="flex flex-col">
                                            <span class="font-extrabold text-[#103D34] text-sm">Sudah Dipilah</span>
                                            <span class="text-gray-500 text-xs">Sampah sudah dipilah sesuai dengan jenisnya</span>
                                        </div>
                                    </label>

                                    <!-- Opsi 2: Belum Dipilah -->
                                    <label onclick="pilihKondisi('Belum Dipilah')" class="kondisi-card flex items-center gap-4 p-3.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 cursor-pointer transition-all">
                                        <input type="radio" name="kondisi_sampah" value="Belum Dipilah" class="w-4 h-4 accent-[#103D34]">
                                        <i class="fa-solid fa-bag-shopping text-xl text-[#103D34] w-6 text-center"></i>
                                        <div class="flex flex-col">
                                            <span class="font-extrabold text-[#103D34] text-sm">Belum Dipilah</span>
                                            <span class="text-gray-500 text-xs">Perlu pemilahan oleh petugas</span>
                                        </div>
                                    </label>

                                    <!-- Opsi 3: Campuran -->
                                    <label onclick="pilihKondisi('Campuran')" class="kondisi-card flex items-center gap-4 p-3.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 cursor-pointer transition-all">
                                        <input type="radio" name="kondisi_sampah" value="Campuran" class="w-4 h-4 accent-[#103D34]">
                                        <i class="fa-solid fa-dumpster text-xl text-[#103D34] w-6 text-center"></i>
                                        <div class="flex flex-col">
                                            <span class="font-extrabold text-[#103D34] text-sm">Campuran</span>
                                            <span class="text-gray-500 text-xs">Beberapa jenis tercampur</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-t border-gray-100 flex items-start gap-2 text-gray-400 text-[11px]">
                                <i class="fa-solid fa-circle-info mt-0.5 text-[#5C8A8A]"></i>
                                <span>Harga mengikuti jenis dan kondisi sampah. Hasil akhir akan dikonfirmasi oleh petugas.</span>
                            </div>
                        </div>

                    </div>

                    <!-- Baris Ringkasan Perhitungan (Harga/kg, Berat, Total) -->
                    <div class="w-full max-w-4xl grid grid-cols-1 md:grid-cols-3 gap-4 my-5 px-4">
                        <div class="flex items-center justify-center gap-3">
                            <i class="fa-solid fa-coins text-3xl text-[#103D34]"></i>
                            <div class="flex flex-col">
                                <span class="text-gray-500 text-xs font-bold">Harga/kg</span>
                                <span id="calcHarga" class="text-[#103D34] font-black text-2xl">Rp. 0</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-center gap-3">
                            <i class="fa-solid fa-weight-scale text-3xl text-[#103D34]"></i>
                            <div class="flex flex-col">
                                <span class="text-gray-500 text-xs font-bold">Berat</span>
                                <span id="calcBerat" class="text-[#103D34] font-black text-2xl">0,00kg</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-center gap-3">
                            <i class="fa-solid fa-calculator text-3xl text-[#103D34]"></i>
                            <div class="flex flex-col">
                                <span class="text-gray-500 text-xs font-bold">Total nilai setoran</span>
                                <span id="calcTotal" class="text-[#103D34] font-black text-2xl">Rp. 0</span>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Batalkan & Tambah ke Keranjang -->
                    <div class="flex items-center gap-4">
                        <button onclick="kembaliKePilihJenis()" class="bg-[#D9383A] hover:bg-red-700 text-white font-bold py-2.5 px-7 rounded-md shadow-md transition-colors text-[15px] flex items-center gap-2 border border-white">
                            <i class="fa-solid fa-circle-xmark"></i> Batalkan
                        </button>
                        <button onclick="bukaModalKeranjang()" class="bg-[#5CB655] hover:bg-green-600 text-white font-bold py-2.5 px-7 rounded-md shadow-md transition-colors text-[15px] flex items-center gap-2 border border-white">
                            <i class="fa-solid fa-circle-plus"></i> Tambah ke Keranjang
                        </button>
                    </div>

                </div>

            </div> <!-- END VIEW 3 -->

            <!-- ============================================== -->
            <!-- VIEW 4: HALAMAN KERANJANG SETORAN (BARU) -->
            <!-- ============================================== -->
            <div id="viewKeranjang" class="hidden flex-col h-full w-full transition-all">

                <!-- Banner Kuning -->
                <div class="bg-[#F3C546] px-10 pt-8 pb-6 rounded-bl-[35px] shadow-md w-full flex-shrink-0">
                    <h1 class="text-[34px] font-extrabold text-black mb-6">Penimbangan</h1>

                    <!-- Kartu Info Nasabah -->
                    <div class="bg-[#CBE6DF] border-[1.5px] border-[#103D34] rounded-xl p-5 flex flex-col md:flex-row items-center justify-between shadow-sm">
                        <div class="flex-1 w-full flex flex-col items-center justify-center md:border-r-[1.5px] border-[#103D34] py-1">
                            <span class="text-[#103D34] font-extrabold text-lg mb-0.5">Status Akun</span>
                            <span id="keranjangStatusNasabah" class="text-[#59AC41] font-bold flex items-center gap-2 text-sm"><div class="w-2.5 h-2.5 bg-[#59AC41] rounded-full shadow-sm"></div> Aktif</span>
                        </div>
                        <div class="flex-[1.5] w-full px-6 flex flex-col justify-center py-1 text-center md:text-left md:border-r-[1.5px] border-[#103D34] mt-4 md:mt-0">
                            <span id="keranjangNamaNasabah" class="text-[#103D34] font-extrabold text-lg leading-tight mb-0.5">Nama Nasabah</span>
                            <span id="keranjangTelpNasabah" class="text-[#103D34] font-medium text-[15px] leading-tight">+62 878 2546 9878</span>
                            <span id="keranjangAlamatNasabah" class="text-[#103D34] font-medium text-[15px] leading-tight">Alamat Nasabah</span>
                        </div>
                        <div class="flex-1 w-full flex items-center justify-center gap-4 py-1 mt-4 md:mt-0">
                            <i class="fa-solid fa-wallet text-[32px] text-[#103D34]"></i>
                            <div class="flex flex-col">
                                <span class="text-[#103D34] font-extrabold text-lg leading-tight mb-0.5">Total Saldo</span>
                                <span id="keranjangSaldoNasabah" class="text-[#103D34] font-medium text-[15px] leading-tight">Rp. 540.000</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Area Tabel Keranjang -->
                <div class="px-10 py-6 flex-1 overflow-y-auto flex flex-col justify-between items-center">
                    <div class="w-full max-w-5xl">
                        <div class="flex items-center gap-2.5 mb-3">
                            <i class="fa-solid fa-square-check text-2xl text-[#1E1E1E]"></i>
                            <h2 class="text-xl font-extrabold text-[#1E1E1E]">Keranjang Setoran</h2>
                        </div>

                        <!-- Kartu Putih Keranjang -->
                        <div class="bg-white rounded-xl shadow-md border border-gray-200 p-6">
                            <!-- Header BSSE & Tombol Tambah Sampah Lain -->
                            <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
                                <div>
                                    <h3 class="text-4xl font-black text-[#1E1E1E] tracking-tight leading-none">BSSE</h3>
                                    <p class="text-xs font-extrabold text-[#1E1E1E] mt-1">Bank Sampah Saung Egang</p>
                                </div>
                                <button onclick="tambahSampahLain()" class="bg-[#1E1E1E] hover:bg-black text-white font-bold text-xs py-2.5 px-4 rounded shadow flex items-center gap-2 transition-colors">
                                    <i class="fa-solid fa-plus"></i> Tambah Sampah Lain
                                </button>
                            </div>

                            <!-- Tabel Item Keranjang -->
                            <div class="overflow-x-auto border border-gray-300">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-[#1E1E1E] text-white text-xs font-bold">
                                            <th class="py-2.5 px-4">Nama Produk</th>
                                            <th class="py-2.5 px-3 text-center">Kode Produk</th>
                                            <th class="py-2.5 px-3 text-center">Berat</th>
                                            <th class="py-2.5 px-3 text-center">Kondisi Sampah</th>
                                            <th class="py-2.5 px-3 text-right">Harga/kg</th>
                                            <th class="py-2.5 px-3 text-right">Total</th>
                                            <th class="py-2.5 px-3 text-center w-12"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tabelBodyKeranjang" class="text-xs font-semibold text-gray-800 divide-y divide-gray-300">
                                        <!-- Baris item dirender lewat JavaScript -->
                                    </tbody>
                                </table>
                            </div>

                            <!-- Bar Total Bawah -->
                            <div class="bg-[#1E1E1E] text-white px-4 py-2.5 mt-4 flex items-center justify-between font-extrabold text-sm">
                                <span>Total</span>
                                <span id="keranjangTotalKeseluruhan">Rp. 0</span>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Batalkan & Konfirmasi Setoran -->
                    <div class="flex items-center gap-4 mt-6">
                        <button onclick="batalkanSemuaKeranjang()" class="bg-[#D9383A] hover:bg-red-700 text-white font-bold py-2.5 px-7 rounded-md shadow-md transition-colors text-[15px] flex items-center gap-2 border border-white">
                            <i class="fa-solid fa-circle-xmark"></i> Batalkan
                        </button>
                        <button onclick="bukaModalKonfirmasiSetoran()" class="bg-[#5CB655] hover:bg-green-600 text-white font-bold py-2.5 px-7 rounded-md shadow-md transition-colors text-[15px] flex items-center gap-2 border border-white">
                            <i class="fa-solid fa-circle-check"></i> Konfirmasi Setoran
                        </button>
                    </div>
                </div>

            </div> <!-- END VIEW 4 -->

        </main>
    </div>

    <!-- ============================================== -->
    <!-- MODAL 1: KONFIRMASI MULAI TIMBANG -->
    <!-- ============================================== -->
    <div id="modalKonfirmasiTimbang" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm"></div>
        <div class="relative bg-white rounded-lg shadow-2xl w-full max-w-sm flex flex-col items-center pt-8 pb-6 px-6 z-10">
            <button onclick="tutupModalTimbang()" class="absolute top-0 right-0 bg-[#FF4545] hover:bg-red-600 text-white w-10 h-10 flex items-center justify-center rounded-bl-lg transition-colors">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
            <h2 class="text-2xl font-extrabold text-black text-center mb-8">Mulai timbang sampah?</h2>
            <div class="flex items-center gap-4 w-full justify-center">
                <button onclick="mulaiTimbang()" class="bg-[#5CB655] hover:bg-green-600 text-white font-bold py-2 px-10 rounded shadow-sm transition-colors text-[15px]">Ya</button>
                <button onclick="tutupModalTimbang()" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-8 rounded shadow-sm transition-colors text-[15px]">Batal</button>
            </div>
        </div>
    </div>

    <!-- ============================================== -->
    <!-- MODAL 2: KONFIRMASI TAMBAH KE KERANJANG (BARU) -->
    <!-- ============================================== -->
    <div id="modalKonfirmasiKeranjang" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm"></div>
        <div class="relative bg-white rounded-lg shadow-2xl w-full max-w-md flex flex-col items-center pt-9 pb-7 px-8 z-10 text-center">
            <button onclick="tutupModalKeranjang()" class="absolute top-0 right-0 bg-[#D9383A] hover:bg-red-700 text-white w-9 h-9 flex items-center justify-center rounded-bl-lg transition-colors">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
            <h2 class="text-xl font-extrabold text-black leading-snug mb-2">
                Apakah anda yakin ingin menambahkan ke keranjang?
            </h2>
            <p class="text-xs text-gray-500 mb-6">
                Pastikan anda telah memeriksa kondisi sampah yang akan ditambahkan ke keranjang!
            </p>
            <div class="flex items-center gap-4 w-full justify-center">
                <button onclick="tutupModalKeranjang()" class="bg-[#D9383A] hover:bg-red-700 text-white font-bold py-2 px-9 rounded shadow-sm transition-colors text-sm">Tidak</button>
                <button onclick="konfirmasiMasukKeranjang()" class="bg-[#5CB655] hover:bg-green-600 text-white font-bold py-2 px-10 rounded shadow-sm transition-colors text-sm">Ya</button>
            </div>
        </div>
    </div>

    <!-- ============================================== -->
    <!-- MODAL 3: KONFIRMASI SETORAN NASABAH (BARU) -->
    <!-- ============================================== -->
    <div id="modalKonfirmasiSetoran" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md flex flex-col items-center p-8 z-10 text-center">
            <h2 class="text-2xl font-extrabold text-black mb-3">Konfirmasi Setoran Nasabah?</h2>
            <p class="text-xs text-gray-600 leading-relaxed mb-5">
                Pastikan semua data timbangan dan jenis sampah sudah sesuai. Setelah dikonfirmasi, transaksi ini akan langsung tercatat dan saldo nasabah akan bertambah.
            </p>

            <div class="w-full text-left mb-6">
                <p class="text-xs font-extrabold text-black text-center mb-3">
                    Ringkasan Transaksi Singkat untuk memastikan petugas tidak salah input sebelum finalisasi:
                </p>
                <div class="space-y-1 text-xs font-bold text-gray-800 px-3">
                    <p>Nama Nasabah: <span id="ringkasanNamaNasabah" class="font-semibold">-</span> (<span id="ringkasanTelpNasabah">-</span>)</p>
                    <p>Total Berat: <span id="ringkasanTotalBerat" class="font-semibold">0,00 Kg</span></p>
                    <p>Total Saldo yang didapat: <span id="ringkasanTotalSaldo" class="font-extrabold text-[#103D34]">Rp. 0</span></p>
                </div>
            </div>

            <div class="flex items-center gap-4 w-full justify-center">
                <button onclick="tutupModalKonfirmasiSetoran()" class="bg-[#52525B] hover:bg-zinc-700 text-white font-bold py-2.5 px-6 rounded shadow-sm transition-colors text-xs">Periksa Kembali</button>
                <button onclick="selesaiSetoran()" class="bg-[#5CB655] hover:bg-green-600 text-white font-bold py-2.5 px-7 rounded shadow-sm transition-colors text-xs">Ya, Konfirmasi</button>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT LOGIKA -->
    <script>
        const csrfToken = '{{ csrf_token() }}';
        let currentIdempotencyToken = @json($idempotencyToken);
        let currentNasabah = null;

        let daftarJenisSampahDB = @json($jenisSampahData ?? [], JSON_UNESCAPED_SLASHES);

        let selectedSampahId = null;
        let selectedSampahKode = null;
        let selectedSampahNama = null;
        let selectedSampahHargaObj = null;
        let selectedSampahHarga = 0;
        let selectedKondisiSampah = 'Sudah Dipilah';
        let beratTerakhir = 0;
        let intervalTimbangan;
        let keranjangSetoran = [];
        let isSubmittingSetoran = false;

        function formatRupiah(angka) {
            let numberString = Math.round(angka).toString().replace(/[^,\d]/g, '');
            let split = numberString.split(',');
            let sisa = split[0].length % 3;
            let rupiah = split[0].substr(0, sisa);
            let ribuan = split[0].substr(sisa).match(/\d{3}/gi);
            if (ribuan) {
                let separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }
            return rupiah + (split[1] !== undefined ? ',' + split[1] : '');
        }

        function mapKondisi(kondisi) {
            const k = (kondisi || '').toLowerCase().trim();
            if (k === 'sudah dipilah' || k === 'sudah_dipilah') return 'sudah_dipilah';
            if (k === 'belum dipilah' || k === 'belum_dipilah') return 'belum_dipilah';
            if (k === 'campuran') return 'campuran';
            return 'sudah_dipilah';
        }

        function sembunyikanSemuaView() {
            ['viewCariNasabah', 'viewPilihJenis', 'viewProsesTimbang', 'viewKeranjang'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.classList.add('hidden');
                    el.classList.remove('flex');
                }
            });
        }

        function tampilkanView(id) {
            sembunyikanSemuaView();
            const el = document.getElementById(id);
            if (el) {
                el.classList.remove('hidden');
                el.classList.add('flex');
            }
        }

        function updateBadgeKeranjang() {
            const jumlah = keranjangSetoran.length;
            ['badgeKeranjangView2', 'badgeKeranjangView3'].forEach(id => {
                const badge = document.getElementById(id);
                if (badge) {
                    badge.innerText = jumlah;
                    if (jumlah > 0) {
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                }
            });
        }

        function updateKartuNasabah(nasabah) {
            currentNasabah = nasabah;
            const statusEl = `<div class="w-2.5 h-2.5 ${nasabah.status === 'aktif' ? 'bg-[#59AC41]' : 'bg-red-500'} rounded-full shadow-sm"></div> ${nasabah.status === 'aktif' ? 'Aktif' : 'Nonaktif'}`;
            const saldoFormatted = 'Rp. ' + formatRupiah(nasabah.saldo || 0);

            // View 2
            const dStatus = document.getElementById('detailStatusNasabah');
            if (dStatus) dStatus.innerHTML = statusEl;
            const dNama = document.getElementById('detailNamaNasabah');
            if (dNama) dNama.innerText = nasabah.nama;
            const dTelp = document.getElementById('detailTelpNasabah');
            if (dTelp) dTelp.innerText = nasabah.telp || '-';
            const dAlamat = document.getElementById('detailAlamatNasabah');
            if (dAlamat) dAlamat.innerText = nasabah.alamat || '-';
            const dSaldo = document.getElementById('detailSaldoNasabah');
            if (dSaldo) dSaldo.innerText = saldoFormatted;

            // View 3
            const tStatus = document.getElementById('timbangStatusNasabah');
            if (tStatus) tStatus.innerHTML = statusEl;
            const tNama = document.getElementById('timbangNamaNasabah');
            if (tNama) tNama.innerText = nasabah.nama;
            const tTelp = document.getElementById('timbangTelpNasabah');
            if (tTelp) tTelp.innerText = nasabah.telp || '-';
            const tAlamat = document.getElementById('timbangAlamatNasabah');
            if (tAlamat) tAlamat.innerText = nasabah.alamat || '-';
            const tSaldo = document.getElementById('timbangSaldoNasabah');
            if (tSaldo) tSaldo.innerText = saldoFormatted;

            // View 4
            const kStatus = document.getElementById('keranjangStatusNasabah');
            if (kStatus) kStatus.innerHTML = statusEl;
            const kNama = document.getElementById('keranjangNamaNasabah');
            if (kNama) kNama.innerText = nasabah.nama;
            const kTelp = document.getElementById('keranjangTelpNasabah');
            if (kTelp) kTelp.innerText = nasabah.telp || '-';
            const kAlamat = document.getElementById('keranjangAlamatNasabah');
            if (kAlamat) kAlamat.innerText = nasabah.alamat || '-';
            const kSaldo = document.getElementById('keranjangSaldoNasabah');
            if (kSaldo) kSaldo.innerText = saldoFormatted;
        }

        // ==========================================
        // LOGIKA VIEW 2 (Pilih Sampah)
        // ==========================================
        function muatDataGridSampah() {
            let container = document.getElementById("gridJenisSampahPenimbangan");
            if (!container) return;

            let dataProduk = daftarJenisSampahDB;

            if (dataProduk.length === 0) {
                container.innerHTML = `<div class="col-span-3 text-center py-8 text-gray-400 font-medium">Belum ada data jenis sampah aktif.</div>`;
                return;
            }

            let htmlContent = "";
            dataProduk.forEach(item => {
                const keyKondisi = mapKondisi(selectedKondisiSampah);
                const hargaKondisi = item.harga ? item.harga[keyKondisi] : null;
                let hargaText = (hargaKondisi && hargaKondisi > 0)
                    ? `Rp. ${formatRupiah(hargaKondisi)}/Kg`
                    : 'Belum diatur';

                if (selectedSampahKode === item.kode) {
                    htmlContent += `
                        <div onclick="pilihJenisSampah(${item.id}, '${item.kode}', '${item.nama.replace(/'/g, "\\'")}', ${JSON.stringify(item.harga).replace(/"/g, '&quot;')})" class="bg-[#AEE68C] border-[1.5px] border-[#103D34] rounded-xl p-2.5 flex flex-col items-center justify-center text-center cursor-pointer shadow-md transition-all h-28">
                            <span class="font-extrabold text-[#103D34] text-xl leading-tight mb-1">${item.kode}</span>
                            <span class="font-medium text-[#297441] text-[13px] leading-tight mb-2">${item.nama}</span>
                            <span class="font-extrabold text-[#103D34] text-[19px] leading-tight tracking-wide">${hargaText}</span>
                        </div>`;
                } else {
                    htmlContent += `
                        <div onclick="pilihJenisSampah(${item.id}, '${item.kode}', '${item.nama.replace(/'/g, "\\'")}', ${JSON.stringify(item.harga).replace(/"/g, '&quot;')})" class="bg-[#CBE6E0] border-[1.5px] border-[#103D34] rounded-xl p-2.5 flex items-stretch gap-3 hover:shadow-md cursor-pointer transition-shadow h-28">
                            <div class="w-[90px] h-full bg-white rounded-lg border border-gray-300 flex items-center justify-center text-gray-400 text-[10px] overflow-hidden">
                                ${item.gambar ? `<img src="/storage/${item.gambar}" class="w-full h-full object-cover">` : 'Gambar'}
                            </div>
                            <div class="flex flex-col flex-1 justify-center items-center px-1 text-center">
                                <span class="font-extrabold text-[#103D34] text-xl leading-tight">${item.kode}</span>
                                <span class="font-bold text-[#103D34] text-[12px] leading-tight mb-1 mt-0.5">${item.nama}</span>
                                <span class="text-[#103D34] text-[9.5px] leading-tight line-clamp-3">${item.deskripsi || ''}</span>
                            </div>
                        </div>`;
                }
            });
            container.innerHTML = htmlContent;
        }

        function pilihJenisSampah(id, kode, nama, hargaObj) {
            selectedSampahId = id;
            selectedSampahKode = kode;
            selectedSampahNama = nama;
            selectedSampahHargaObj = hargaObj;
            const key = mapKondisi(selectedKondisiSampah);
            selectedSampahHarga = (hargaObj && hargaObj[key] > 0) ? hargaObj[key] : 0;
            muatDataGridSampah();
        }

        // ==========================================
        // LOGIKA MODAL & VIEW 3 (Timbang IoT & Kondisi)
        // ==========================================
        function bukaModalTimbang() {
            if (!currentNasabah) {
                alert('Silakan pilih nasabah terlebih dahulu.');
                return;
            }
            if (!selectedSampahKode) {
                alert("Silakan pilih Jenis Sampah terlebih dahulu!");
                return;
            }
            document.getElementById('modalKonfirmasiTimbang').classList.remove('hidden');
        }

        function tutupModalTimbang() {
            document.getElementById('modalKonfirmasiTimbang').classList.add('hidden');
        }

        function pilihKondisi(kondisi) {
            selectedKondisiSampah = kondisi;
            const keyKondisi = mapKondisi(kondisi);

            if (selectedSampahHargaObj) {
                const rawHarga = selectedSampahHargaObj[keyKondisi];
                selectedSampahHarga = (rawHarga && rawHarga > 0) ? rawHarga : 0;
            }

            document.querySelectorAll('.kondisi-card').forEach(card => {
                const radio = card.querySelector('input[type="radio"]');
                if (radio.value === kondisi) {
                    radio.checked = true;
                    card.classList.remove('border', 'border-gray-300', 'bg-white');
                    card.classList.add('border-[1.5px]', 'border-[#103D34]', 'bg-[#F4FBF8]');
                } else {
                    card.classList.remove('border-[1.5px]', 'border-[#103D34]', 'bg-[#F4FBF8]');
                    card.classList.add('border', 'border-gray-300', 'bg-white');
                }
            });

            document.getElementById('calcHarga').innerText = selectedSampahHarga > 0
                ? "Rp. " + formatRupiah(selectedSampahHarga)
                : "Belum diatur";
            let total = Math.round(beratTerakhir * selectedSampahHarga);
            document.getElementById('calcTotal').innerText = "Rp. " + formatRupiah(total);
        }

        function mulaiTimbang() {
            if (!currentNasabah) {
                tutupModalTimbang();
                alert('Silakan pilih nasabah terlebih dahulu.');
                return;
            }
            tutupModalTimbang();
            tampilkanView('viewProsesTimbang');

            document.getElementById('timbangKodeProduk').innerText = selectedSampahKode;
            document.getElementById('timbangNamaProduk').innerText = selectedSampahNama;

            pilihKondisi('Sudah Dipilah');

            document.getElementById('calcHarga').innerText = "Rp. " + formatRupiah(selectedSampahHarga);
            document.getElementById('angkaBeratIoT').innerText = "0,00";
            document.getElementById('calcBerat').innerText = "0,00kg";
            document.getElementById('calcTotal').innerText = "Rp. 0";

            simulasiTimbanganIoT();
        }

        function simulasiTimbanganIoT() {
            let beratAwal = 0.00;
            let beratTarget = 2.40;

            intervalTimbangan = setInterval(() => {
                beratAwal += 0.12;
                if (beratAwal >= beratTarget) {
                    beratAwal = beratTarget;
                    clearInterval(intervalTimbangan);
                }

                beratTerakhir = parseFloat(beratAwal.toFixed(2));
                let beratString = beratTerakhir.toFixed(2).replace('.', ',');
                document.getElementById('angkaBeratIoT').innerText = beratString;
                document.getElementById('calcBerat').innerText = beratString + "kg";

                let total = Math.round(beratTerakhir * selectedSampahHarga);
                document.getElementById('calcTotal').innerText = "Rp. " + formatRupiah(total);
            }, 60);
        }

        // ==========================================
        // LOGIKA KERANJANG SETORAN (VIEW 4)
        // ==========================================
        function bukaModalKeranjang() {
            clearInterval(intervalTimbangan);
            const keyKondisi = mapKondisi(selectedKondisiSampah);
            const hargaSatuan = selectedSampahHargaObj ? (selectedSampahHargaObj[keyKondisi] || 0) : selectedSampahHarga;
            if (!hargaSatuan || hargaSatuan <= 0) {
                alert(`Harga kondisi ${selectedKondisiSampah.toLowerCase()} untuk produk ini belum diatur`);
                return;
            }
            document.getElementById('modalKonfirmasiKeranjang').classList.remove('hidden');
        }

        function tutupModalKeranjang() {
            document.getElementById('modalKonfirmasiKeranjang').classList.add('hidden');
        }

        function konfirmasiMasukKeranjang() {
            tutupModalKeranjang();

            const keyKondisi = mapKondisi(selectedKondisiSampah);
            const hargaSatuan = selectedSampahHargaObj ? (selectedSampahHargaObj[keyKondisi] || 0) : selectedSampahHarga;
            if (!hargaSatuan || hargaSatuan <= 0) {
                alert(`Harga kondisi ${selectedKondisiSampah.toLowerCase()} untuk produk ini belum diatur`);
                return;
            }
            const totalItem = Math.round(beratTerakhir * hargaSatuan);

            keranjangSetoran.push({
                id: selectedSampahId,
                kode: selectedSampahKode,
                nama: selectedSampahNama,
                berat: beratTerakhir,
                kondisi: selectedKondisiSampah,
                harga: hargaSatuan,
                total: totalItem
            });

            updateBadgeKeranjang();
            bukaKeranjang();
        }

        function bukaKeranjang() {
            clearInterval(intervalTimbangan);
            renderTabelKeranjang();
            tampilkanView('viewKeranjang');
        }

        function renderTabelKeranjang() {
            const tbody = document.getElementById('tabelBodyKeranjang');
            let totalSemua = 0;

            if (keranjangSetoran.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="py-8 text-center text-gray-400 font-medium">
                            Keranjang masih kosong. Klik "+ Tambah Sampah Lain" untuk menimbang sampah.
                        </td>
                    </tr>`;
                document.getElementById('keranjangTotalKeseluruhan').innerText = "Rp. 0";
                return;
            }

            let html = "";
            keranjangSetoran.forEach((item, index) => {
                totalSemua += item.total;
                const rowBg = index % 2 === 1 ? 'bg-gray-100' : 'bg-white';
                const beratFormatted = item.berat.toFixed(2).replace('.', ',');

                html += `
                    <tr class="${rowBg}">
                        <td class="py-2.5 px-4 font-bold text-gray-900">${item.nama}</td>
                        <td class="py-2.5 px-3 text-center">${item.kode}</td>
                        <td class="py-2.5 px-3 text-center">${beratFormatted}</td>
                        <td class="py-2.5 px-3 text-center">${item.kondisi}</td>
                        <td class="py-2.5 px-3 text-right">${formatRupiah(item.harga)}</td>
                        <td class="py-2.5 px-3 text-right font-bold">${formatRupiah(item.total)}</td>
                        <td class="py-2.5 px-3 text-center">
                            <button onclick="hapusItemKeranjang(${index})" title="Hapus item" class="bg-[#D9383A] hover:bg-red-700 text-white w-6 h-6 rounded inline-flex items-center justify-center transition-colors">
                                <i class="fa-solid fa-trash-can text-[11px]"></i>
                            </button>
                        </td>
                    </tr>`;
            });

            tbody.innerHTML = html;
            document.getElementById('keranjangTotalKeseluruhan').innerText = "Rp. " + formatRupiah(totalSemua);
        }

        function hapusItemKeranjang(index) {
            keranjangSetoran.splice(index, 1);
            updateBadgeKeranjang();
            renderTabelKeranjang();
        }

        function tambahSampahLain() {
            selectedSampahKode = null;
            muatDataGridSampah();
            tampilkanView('viewPilihJenis');
        }

        function batalkanSemuaKeranjang() {
            if (confirm("Batalkan seluruh transaksi dan kosongkan keranjang?")) {
                keranjangSetoran = [];
                updateBadgeKeranjang();
                kembaliKePencarian();
            }
        }

        // ==========================================
        // LOGIKA KONFIRMASI AKHIR SETORAN
        // ==========================================
        function bukaModalKonfirmasiSetoran() {
            if (keranjangSetoran.length === 0) {
                alert("Keranjang setoran masih kosong!");
                return;
            }

            const totalBerat = keranjangSetoran.reduce((sum, item) => sum + item.berat, 0);
            const persenNasabah = {{ config('metanoia.setoran.bagian_nasabah_persen', 90) }};
            const bagianNasabah = keranjangSetoran.reduce((sum, item) => sum + (Math.floor((item.total * persenNasabah) / 100 / 100) * 100), 0);

            if (currentNasabah) {
                document.getElementById('ringkasanNamaNasabah').innerText = currentNasabah.nama;
                document.getElementById('ringkasanTelpNasabah').innerText = currentNasabah.telp || '-';
            }
            document.getElementById('ringkasanTotalBerat').innerText = totalBerat.toFixed(2).replace('.', ',') + " Kg";
            document.getElementById('ringkasanTotalSaldo').innerText = "Rp. " + formatRupiah(bagianNasabah);

            document.getElementById('modalKonfirmasiSetoran').classList.remove('hidden');
        }

        function tutupModalKonfirmasiSetoran() {
            document.getElementById('modalKonfirmasiSetoran').classList.add('hidden');
        }

        function kembaliKePilihJenis() {
            clearInterval(intervalTimbangan);
            tampilkanView('viewPilihJenis');
        }

        function updateSaldoDaftarNasabah(nasabahId, saldoTerbaru, statusTerbaru) {
            const row = document.querySelector(`.nasabah-item[data-id="${nasabahId}"]`);
            if (row) {
                row.dataset.saldo = String(saldoTerbaru);
                if (statusTerbaru) {
                    row.dataset.status = String(statusTerbaru);
                }
            }
        }

        async function selesaiSetoran() {
            if (isSubmittingSetoran) {
                return;
            }
            if (keranjangSetoran.length === 0) {
                alert("Keranjang setoran masih kosong!");
                return;
            }
            if (!currentNasabah) {
                alert("Nasabah belum dipilih!");
                return;
            }

            isSubmittingSetoran = true;
            try {
                let totalBerhasil = 0;
                let lastSaldo = currentNasabah.saldo || 0;
                let lastStatus = currentNasabah.status || 'aktif';
                let lastNota = '';

                while (keranjangSetoran.length > 0) {
                    const item = keranjangSetoran[0];
                    const response = await fetch('{{ route('pengelola.penimbangan.store') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            nasabah_id: currentNasabah.id,
                            jenis_sampah_id: item.id,
                            kondisi: mapKondisi(item.kondisi),
                            berat: item.berat,
                            idempotency_token: currentIdempotencyToken
                        })
                    });

                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        renderTabelKeranjang();
                        updateBadgeKeranjang();
                        tutupModalKonfirmasiSetoran();
                        alert(data.message || 'Gagal memproses setoran.');
                        return;
                    }

                    // Hapus item yang sudah tersimpan agar tidak terduplikasi bila item berikutnya gagal
                    keranjangSetoran.shift();
                    currentIdempotencyToken = data.data.next_idempotency_token;
                    totalBerhasil++;
                    lastSaldo = data.data.saldo_terbaru;
                    lastStatus = data.data.status_nasabah || 'aktif';
                    lastNota = data.data.nomor_nota;

                    currentNasabah.saldo = lastSaldo;
                    currentNasabah.status = lastStatus;
                    updateKartuNasabah(currentNasabah);
                    updateSaldoDaftarNasabah(currentNasabah.id, lastSaldo, lastStatus);
                }

                renderTabelKeranjang();
                updateBadgeKeranjang();
                tutupModalKonfirmasiSetoran();
                alert(`Setoran berhasil dikonfirmasi! (${totalBerhasil} setoran dicatat, Nota: ${lastNota}, Saldo Baru Nasabah: Rp ${formatRupiah(lastSaldo)})`);

                selectedSampahKode = null;

                document.getElementById("searchInput").value = "";
                filterNasabah();
                document.querySelectorAll(".nasabah-item").forEach(item => item.classList.remove("outline", "outline-4", "outline-[#3298E1]", "z-10"));

                tampilkanView('viewCariNasabah');
            } catch (err) {
                renderTabelKeranjang();
                updateBadgeKeranjang();
                tutupModalKonfirmasiSetoran();
                alert('Terjadi kesalahan jaringan saat memproses setoran.');
            } finally {
                isSubmittingSetoran = false;
            }
        }

        // ==========================================
        // LOGIKA PENCARIAN NASABAH (VIEW 1)
        // ==========================================
        function filterNasabah() {
            let input = document.getElementById("searchInput").value.toLowerCase();
            let items = document.querySelectorAll(".nasabah-item");
            items.forEach(item => {
                let nama = item.querySelector(".nasabah-nama").innerText.toLowerCase();
                let nik = item.innerText.toLowerCase();
                item.style.display = (nama.indexOf(input) > -1 || nik.indexOf(input) > -1) ? "flex" : "none";
            });
        }

        function pilihNasabah(elemenYangDiklik) {
            const id = elemenYangDiklik.dataset.id;
            const nama = elemenYangDiklik.dataset.nama;
            const telp = elemenYangDiklik.dataset.telp;
            const alamat = elemenYangDiklik.dataset.alamat;
            const saldo = parseInt(elemenYangDiklik.dataset.saldo || 0);
            const status = elemenYangDiklik.dataset.status;

            document.querySelectorAll(".nasabah-item").forEach(item => item.classList.remove("outline", "outline-4", "outline-[#3298E1]", "z-10"));
            elemenYangDiklik.classList.add("outline", "outline-4", "outline-[#3298E1]", "z-10");

            updateKartuNasabah({ id, nama, telp, alamat, saldo, status });

            setTimeout(() => {
                selectedSampahKode = null;
                keranjangSetoran = [];
                updateBadgeKeranjang();
                muatDataGridSampah();
                tampilkanView('viewPilihJenis');
            }, 300);
        }

        function kembaliKePencarian() {
            document.querySelectorAll(".nasabah-item").forEach(item => item.classList.remove("outline", "outline-4", "outline-[#3298E1]", "z-10"));
            document.getElementById("searchInput").value = "";
            filterNasabah();
            tampilkanView('viewCariNasabah');
        }

        let activeQrToken = null;
        let qrCountdownInterval = null;
        let qrPollInterval = null;
        let qrTimeRemaining = 0;

        function ensureModalQr() {
            let modal = document.getElementById('modalQrPetugas');
            if (modal) return modal;

            modal = document.createElement('div');
            modal.id = 'modalQrPetugas';
            modal.className = 'fixed inset-0 z-50 hidden flex items-center justify-center';
            modal.innerHTML = `
                <div class="absolute inset-0 bg-black/50" onclick="batalQr()"></div>
                <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md p-6 z-10 flex flex-col items-center">
                    <h3 class="text-xl font-extrabold text-gray-900 mb-1">Pindai QR Nasabah</h3>
                    <p class="text-xs text-gray-500 text-center mb-4">Minta nasabah memindai kode QR berbatas waktu ini melalui aplikasi nasabah.</p>
                    <div class="bg-gray-50 border-2 border-dashed border-[#5C8A8A] p-6 rounded-xl flex flex-col items-center justify-center mb-4 w-full">
                        <i class="fa-solid fa-qrcode text-6xl text-[#103D34] mb-3"></i>
                        <span id="qrTokenDisplay" class="font-mono text-sm font-bold text-gray-900 break-all text-center">-</span>
                        <span class="text-xs text-gray-500 mt-2">Berlaku <span id="qrTimerDisplay" class="font-bold text-gray-800">0</span> detik</span>
                    </div>
                    <div class="flex gap-3 w-full justify-center">
                        <button type="button" onclick="perbaruiQr()" class="bg-[#5FA8DC] hover:bg-blue-600 text-white font-bold py-2 px-5 rounded-lg text-sm transition-colors">Perbarui</button>
                        <button type="button" onclick="batalQr()" class="bg-[#7F7F7F] hover:bg-gray-600 text-white font-bold py-2 px-5 rounded-lg text-sm transition-colors">Batal</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            return modal;
        }

        function simulasiScanQR() {
            const modal = ensureModalQr();
            modal.classList.remove('hidden');
            buatQrBaru();
        }

        function mulaiTimerDanPollingQr() {
            qrCountdownInterval = setInterval(() => {
                qrTimeRemaining = Math.max(0, qrTimeRemaining - 1);
                const timerEl = document.getElementById('qrTimerDisplay');
                if (timerEl) timerEl.innerText = qrTimeRemaining;
                if (qrTimeRemaining <= 0) {
                    clearInterval(qrCountdownInterval);
                    clearInterval(qrPollInterval);
                    const tokenEl = document.getElementById('qrTokenDisplay');
                    if (tokenEl) tokenEl.innerText = 'Kedaluwarsa (Klik Perbarui)';
                }
            }, 1000);

            qrPollInterval = setInterval(checkQrStatus, 1500);
        }

        async function buatQrBaru() {
            clearInterval(qrCountdownInterval);
            clearInterval(qrPollInterval);
            ensureModalQr();

            try {
                const response = await fetch('{{ route('pengelola.penimbangan.qr.create') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });
                const data = await response.json();
                activeQrToken = data.token;
                qrTimeRemaining = data.expires_in || 120;

                document.getElementById('qrTokenDisplay').innerText = activeQrToken || '-';
                document.getElementById('qrTimerDisplay').innerText = qrTimeRemaining;
                mulaiTimerDanPollingQr();
            } catch (err) {
                alert('Gagal menerbitkan sesi QR.');
            }
        }

        async function perbaruiQr() {
            clearInterval(qrCountdownInterval);
            clearInterval(qrPollInterval);
            ensureModalQr();

            try {
                const response = await fetch('{{ route('pengelola.penimbangan.qr.refresh') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });
                const data = await response.json();
                activeQrToken = data.token;
                qrTimeRemaining = data.expires_in || 120;

                document.getElementById('qrTokenDisplay').innerText = activeQrToken || '-';
                document.getElementById('qrTimerDisplay').innerText = qrTimeRemaining;
                mulaiTimerDanPollingQr();
            } catch (err) {
                alert('Gagal memperbarui sesi QR.');
            }
        }

        async function checkQrStatus() {
            if (!activeQrToken) return;

            try {
                const url = '{{ route('pengelola.penimbangan.qr.status') }}?token=' + encodeURIComponent(activeQrToken);
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await response.json();

                if (data.status === 'claimed' && data.nasabah) {
                    clearInterval(qrCountdownInterval);
                    clearInterval(qrPollInterval);
                    activeQrToken = null;
                    const modal = document.getElementById('modalQrPetugas');
                    if (modal) modal.classList.add('hidden');

                    updateKartuNasabah({
                        id: data.nasabah.id,
                        nama: data.nasabah.nama,
                        telp: data.nasabah.no_telp || '-',
                        alamat: data.nasabah.alamat || '-',
                        saldo: parseInt(data.nasabah.saldo || 0),
                        status: data.nasabah.status
                    });
                    selectedSampahKode = null;
                    keranjangSetoran = [];
                    updateBadgeKeranjang();
                    muatDataGridSampah();
                    tampilkanView('viewPilihJenis');
                } else if (data.status === 'expired') {
                    clearInterval(qrCountdownInterval);
                    clearInterval(qrPollInterval);
                    const tokenEl = document.getElementById('qrTokenDisplay');
                    if (tokenEl) tokenEl.innerText = 'Kedaluwarsa (Klik Perbarui)';
                }
            } catch (err) {
                // abaikan gangguan sementara polling
            }
        }

        async function batalQr() {
            clearInterval(qrCountdownInterval);
            clearInterval(qrPollInterval);

            if (activeQrToken) {
                try {
                    await fetch('{{ route('pengelola.penimbangan.qr.cancel') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ token: activeQrToken })
                    });
                } catch (e) {}
            }

            activeQrToken = null;
            const modal = document.getElementById('modalQrPetugas');
            if (modal) modal.classList.add('hidden');
        }
    </script>
</body>
</html>