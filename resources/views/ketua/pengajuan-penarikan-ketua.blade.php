<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Penarikan - Metanoia</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .bg-sidebar { background-color: #5C8A8A; }
        .text-sidebar-active { color: #5C8A8A; }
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
                        <img src="{{ $fotoPetugas }}" alt="Profile Ketua" class="w-full h-full object-cover">
                    </div>
                    <h2 class="mt-3 text-lg font-bold tracking-wide">{{ $namaPetugas }}</h2>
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
                        <span id="sidebarBadgeCount" class="bg-[#D96B52] text-white text-[11px] font-bold w-5 h-5 rounded-full flex items-center justify-center shadow-sm">
                            {{ $ringkasan['menunggu'] ?? 0 }}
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
            <h1 class="text-3xl font-extrabold text-black mb-5 tracking-tight">Pengajuan Penarikan</h1>

            <!-- 4 KARTU RINGKASAN STATUS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">

                <!-- Card 1: Menunggu Persetujuan -->
                <div id="statCard-Menunggu Persetujuan"
                     onclick="pilihFilterStatus('Menunggu Persetujuan')"
                     class="bg-white hover:bg-gray-50 cursor-pointer rounded-xl px-5 py-4 border-2 border-[#E6B87D] shadow-sm flex items-center gap-4 transition">
                    <div class="w-10 h-10 rounded-full border border-amber-400 bg-amber-50 text-amber-600 flex items-center justify-center text-sm flex-shrink-0">
                        <i class="fa-regular fa-hourglass-half"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold text-gray-700">Menunggu Persetujuan</p>
                        <p id="countMenunggu" class="text-2xl font-extrabold text-gray-900 leading-tight mt-0.5">{{ $ringkasan['menunggu'] ?? 0 }}</p>
                    </div>
                </div>

                <!-- Card 2: Disetujui -->
                <div id="statCard-Disetujui"
                     onclick="pilihFilterStatus('Disetujui')"
                     class="bg-white hover:bg-gray-50 cursor-pointer rounded-xl px-5 py-4 border border-gray-200 shadow-sm flex items-center gap-4 transition">
                    <div class="w-10 h-10 rounded-full border border-green-500 bg-green-50 text-green-600 flex items-center justify-center text-sm flex-shrink-0">
                        <i class="fa-solid fa-check"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold text-gray-700">Disetujui</p>
                        <p id="countDisetujui" class="text-2xl font-extrabold text-gray-900 leading-tight mt-0.5">{{ $ringkasan['disetujui'] ?? 0 }}</p>
                    </div>
                </div>

                <!-- Card 3: Ditolak -->
                <div id="statCard-Ditolak"
                     onclick="pilihFilterStatus('Ditolak')"
                     class="bg-white hover:bg-gray-50 cursor-pointer rounded-xl px-5 py-4 border border-gray-200 shadow-sm flex items-center gap-4 transition">
                    <div class="w-10 h-10 rounded-full border border-red-400 bg-red-50 text-red-500 flex items-center justify-center text-sm flex-shrink-0">
                        <i class="fa-solid fa-xmark"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold text-gray-700">Ditolak</p>
                        <p id="countDitolak" class="text-2xl font-extrabold text-gray-900 leading-tight mt-0.5">{{ $ringkasan['ditolak'] ?? 0 }}</p>
                    </div>
                </div>

                <!-- Card 4: Semua -->
                <div id="statCard-Semua"
                     onclick="pilihFilterStatus('Semua')"
                     class="bg-white hover:bg-gray-50 cursor-pointer rounded-xl px-5 py-4 border border-gray-200 shadow-sm flex items-center gap-4 transition">
                    <div class="w-10 h-10 rounded-full border border-gray-300 bg-gray-100 text-gray-600 flex items-center justify-center text-sm flex-shrink-0">
                        <i class="fa-regular fa-file-lines"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold text-gray-700">Semua</p>
                        <p id="countSemua" class="text-2xl font-extrabold text-gray-900 leading-tight mt-0.5">{{ $ringkasan['total'] ?? 0 }}</p>
                    </div>
                </div>

            </div>

            <!-- BAR PENCARIAN & FILTER STATUS -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-center mb-4">
                <!-- Search Input Kiri -->
                <div class="lg:col-span-7 relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400">
                        <i class="fa-solid fa-magnifying-glass text-sm"></i>
                    </span>
                    <input type="text"
                           id="searchPengajuan"
                           onkeyup="renderDaftarPengajuan()"
                           placeholder="Cari nama nasabah"
                           class="w-full bg-white pl-11 pr-4 py-2.5 text-xs text-gray-700 border border-gray-200 rounded-xl shadow-sm focus:outline-none focus:border-[#5C8A8A]">
                </div>

                <!-- Dropdown Status Kanan -->
                <div class="lg:col-span-5 flex items-center gap-3">
                    <label for="filterStatusSelect" class="text-xs font-extrabold text-gray-800 whitespace-nowrap">Status</label>
                    <select id="filterStatusSelect"
                            onchange="pilihFilterStatus(this.value)"
                            class="w-full bg-white border border-gray-200 rounded-xl px-4 py-2.5 text-xs font-medium text-gray-700 shadow-sm focus:outline-none focus:border-[#5C8A8A]">
                        <option value="Menunggu Persetujuan" selected>Menunggu Persetujuan</option>
                        <option value="Disetujui">Disetujui</option>
                        <option value="Ditolak">Ditolak</option>
                        <option value="Semua">Semua</option>
                    </select>
                </div>
            </div>

            <!-- KONTEN UTAMA 2 KOLOM: DAFTAR PENGAJUAN (KIRI) & DETAIL PENGAJUAN (KANAN) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                <!-- KOLOM KIRI: DAFTAR PENGAJUAN -->
                <div class="lg:col-span-7 bg-white rounded-xl p-4 shadow-sm border border-gray-200 max-h-[450px] overflow-y-auto">
                    <div id="listPengajuanContainer" class="space-y-2.5">
                        <!-- Dirender otomatis via JS -->
                    </div>
                </div>

                <!-- KOLOM KANAN: DETAIL PENGAJUAN -->
                <div class="lg:col-span-5 bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                    <h2 class="text-base font-extrabold text-gray-900 mb-4">Detail Pengajuan</h2>

                    <div id="detailContent" class="{{ count($pengajuanJson) === 0 ? 'hidden' : '' }}">
                        <!-- Profil Nasabah -->
                        <div class="flex items-center gap-3.5 pb-4 border-b border-gray-200">
                            <div class="w-12 h-12 rounded-full bg-[#4B6572] text-white flex items-center justify-center text-xl flex-shrink-0">
                                <i class="fa-solid fa-user"></i>
                            </div>
                            <div>
                                <h3 id="detailNama" class="text-sm font-extrabold text-gray-900">{{ $pengajuanJson[0]['nama'] ?? '-' }}</h3>
                                <p id="detailNik" class="text-[11px] text-gray-600 mt-0.5">NIK. {{ $pengajuanJson[0]['nik'] ?? '-' }}</p>
                                <p id="detailDiajukan" class="text-[11px] text-gray-500">Diajukan {{ $pengajuanJson[0]['diajukan'] ?? '-' }}</p>
                            </div>
                        </div>

                        <!-- Nominal Pengajuan & Saldo Saat Ini -->
                        <div class="grid grid-cols-2 gap-3 py-4 border-b border-gray-200">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded bg-gray-100 text-gray-700 flex items-center justify-center text-xs flex-shrink-0">
                                    <i class="fa-solid fa-money-bill-wave"></i>
                                </div>
                                <div>
                                    <p class="text-[10px] text-gray-500">Nominal Pengajuan</p>
                                    <p id="detailNominal" class="text-xs font-extrabold text-gray-900">Rp {{ $pengajuanJson[0]['nominal'] ?? '0' }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded bg-gray-100 text-gray-700 flex items-center justify-center text-xs flex-shrink-0">
                                    <i class="fa-solid fa-coins"></i>
                                </div>
                                <div>
                                    <p class="text-[10px] text-gray-500">Saldo saat ini</p>
                                    <p id="detailSaldo" class="text-xs font-extrabold text-gray-900">Rp {{ $pengajuanJson[0]['saldo'] ?? '0' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Tanggal Pengajuan -->
                        <div class="py-3.5 flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded bg-gray-100 text-gray-700 flex items-center justify-center text-xs flex-shrink-0">
                                <i class="fa-regular fa-calendar"></i>
                            </div>
                            <div>
                                <p class="text-[10px] text-gray-500">Tanggal Pengajuan</p>
                                <p id="detailTanggalLengkap" class="text-xs font-bold text-gray-800">{{ $pengajuanJson[0]['tanggalLengkap'] ?? '-' }}</p>
                            </div>
                        </div>

                        <!-- Catatan -->
                        <div class="mt-1">
                            <label for="detailCatatan" class="block text-[11px] font-bold text-gray-700 mb-1.5">Catatan</label>
                            <textarea id="detailCatatan"
                                      rows="3"
                                      placeholder="Tambahkan catatan (opsional)..."
                                      class="w-full border border-gray-300 rounded-lg p-2.5 text-xs text-gray-700 focus:outline-none focus:border-[#5C8A8A] resize-none">{{ $pengajuanJson[0]['catatan'] ?? '' }}</textarea>
                        </div>

                        <!-- Tombol Tolak & Setujui -->
                        <div id="detailActionButtons" class="grid grid-cols-2 gap-4 mt-5">
                            <button type="button"
                                    onclick="prosesPengajuan('Ditolak')"
                                    class="bg-[#CE7D7D] hover:bg-[#C83E3B] text-white font-bold text-xs py-2.5 rounded-lg shadow-sm transition">
                                Tolak
                            </button>
                            <button type="button"
                                    onclick="prosesPengajuan('Disetujui')"
                                    class="bg-[#6B8E6B] hover:bg-[#4A7549] text-white font-bold text-xs py-2.5 rounded-lg shadow-sm transition">
                                Setujui
                            </button>
                        </div>

                        <!-- Info Status jika sudah diproses -->
                        <div id="detailStatusInfo" class="hidden mt-5 text-center py-2 px-3 rounded-lg text-xs font-bold"></div>
                    </div>

                    <!-- State kosong jika tidak ada pengajuan di filter -->
                    <div id="detailEmpty" class="{{ count($pengajuanJson) === 0 ? '' : 'hidden' }} py-16 text-center text-xs text-gray-400">
                        Pilih salah satu pengajuan di sebelah kiri untuk melihat detail.
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL 1: PENGAJUAN BERHASIL DISETUJUI!                    -->
    <!-- ========================================================= -->
    <div id="modalDisetujui" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/35 backdrop-blur-[1px]" onclick="tutupModal('modalDisetujui')"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[440px] overflow-hidden z-10">
            <!-- Header Bar Biru-Teal -->
            <div class="bg-[#2E658A] h-9 w-full flex items-center justify-end px-3">
                <button type="button"
                        onclick="tutupModal('modalDisetujui')"
                        class="w-5 h-5 rounded bg-[#C83E3B] hover:bg-red-700 text-white flex items-center justify-center text-[10px]">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="px-8 py-9 flex flex-col items-center text-center">
                <!-- Ikon Centang Hijau Besar -->
                <div class="w-16 h-16 rounded-full bg-[#4E7A4E] text-white flex items-center justify-center text-3xl mb-4 shadow-sm">
                    <i class="fa-solid fa-check"></i>
                </div>

                <h3 class="text-lg font-extrabold text-gray-900 leading-snug mb-6">
                    Pengajuan<br>Berhasil Disetujui!
                </h3>

                <button type="button"
                        onclick="tutupModal('modalDisetujui')"
                        class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold py-2 rounded-md text-xs w-32 transition">
                    Selesai
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL 2: MOHON MAAF PENGAJUAN DITOLAK!                    -->
    <!-- ========================================================= -->
    <div id="modalDitolak" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/35 backdrop-blur-[1px]" onclick="tutupModal('modalDitolak')"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[440px] overflow-hidden z-10">
            <!-- Header Bar Biru-Teal -->
            <div class="bg-[#2E658A] h-9 w-full flex items-center justify-end px-3">
                <button type="button"
                        onclick="tutupModal('modalDitolak')"
                        class="w-5 h-5 rounded bg-[#C83E3B] hover:bg-red-700 text-white flex items-center justify-center text-[10px]">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="px-8 py-9 flex flex-col items-center text-center">
                <!-- Ikon Tanda Seru Merah Besar -->
                <div class="w-16 h-16 rounded-full border-[3px] border-[#C83E3B] text-[#C83E3B] flex items-center justify-center text-3xl mb-4">
                    <i class="fa-solid fa-exclamation"></i>
                </div>

                <h3 class="text-lg font-extrabold text-[#C83E3B] leading-snug mb-1.5">
                    Mohon Maaf<br>Pengajuan ditolak!
                </h3>
                <p class="text-xs text-gray-500">Periksa kembali keadaan akun nasabah anda</p>
            </div>
        </div>
    </div>

    <script>
        // Data awal pengajuan penarikan
        let daftarPengajuan = @json($pengajuanJson);

        // Offset riwayat sebelumnya
        const baseDisetujui = 0;
        const baseDitolak = 0;

        let filterStatusAktif = 'Menunggu Persetujuan';
        let idTerpilih = daftarPengajuan.length > 0 ? daftarPengajuan[0].id : null;

        function perbaruiRingkasanAngka() {
            const menunggu = daftarPengajuan.filter(item => item.status === 'Menunggu Persetujuan').length;
            const disetujui = baseDisetujui + daftarPengajuan.filter(item => item.status === 'Disetujui').length;
            const ditolak = baseDitolak + daftarPengajuan.filter(item => item.status === 'Ditolak').length;
            const semua = menunggu + disetujui + ditolak;

            document.getElementById('countMenunggu').innerText = menunggu;
            document.getElementById('countDisetujui').innerText = disetujui;
            document.getElementById('countDitolak').innerText = ditolak;
            document.getElementById('countSemua').innerText = semua;
            document.getElementById('sidebarBadgeCount').innerText = menunggu;
        }

        function pilihFilterStatus(status) {
            filterStatusAktif = status;
            document.getElementById('filterStatusSelect').value = status;

            // Sorot kartu ringkasan yang aktif
            ['Menunggu Persetujuan', 'Disetujui', 'Ditolak', 'Semua'].forEach((st) => {
                const card = document.getElementById(`statCard-${st}`);
                if (st === status) {
                    card.classList.remove('border', 'border-gray-200');
                    card.classList.add('border-2', 'border-[#E6B87D]');
                } else {
                    card.classList.remove('border-2', 'border-[#E6B87D]');
                    card.classList.add('border', 'border-gray-200');
                }
            });

            renderDaftarPengajuan();
        }

        function renderDaftarPengajuan() {
            const keyword = document.getElementById('searchPengajuan').value.toLowerCase();
            const container = document.getElementById('listPengajuanContainer');

            const filtered = daftarPengajuan.filter((item) => {
                const matchStatus = filterStatusAktif === 'Semua' || item.status === filterStatusAktif;
                const matchSearch = item.nama.toLowerCase().includes(keyword) || item.nik.includes(keyword);
                return matchStatus && matchSearch;
            });

            if (filtered.length === 0) {
                container.innerHTML = `<div class="py-12 text-center text-xs text-gray-400">Tidak ada data pengajuan untuk status ini.</div>`;
                tampilkanDetail(null);
                return;
            }

            // Pastikan item terpilih ada di daftar yang tampil
            if (!filtered.some(item => item.id === idTerpilih)) {
                idTerpilih = filtered[0].id;
            }

            container.innerHTML = filtered.map((item) => {
                const isSelected = item.id === idTerpilih;

                let badgeHtml = '';
                if (item.status === 'Menunggu Persetujuan') {
                    badgeHtml = `<span class="inline-block bg-[#FCE4A6] text-[#9A6B16] font-bold px-3 py-0.5 rounded-full text-[10px] mt-1">Menunggu</span>`;
                } else if (item.status === 'Disetujui') {
                    badgeHtml = `<span class="inline-block bg-[#9EE29E] text-[#1F631F] font-bold px-3 py-0.5 rounded-full text-[10px] mt-1">Disetujui</span>`;
                } else {
                    badgeHtml = `<span class="inline-block bg-[#F5B7B7] text-[#8E2828] font-bold px-3 py-0.5 rounded-full text-[10px] mt-1">Ditolak</span>`;
                }

                return `
                    <div onclick="pilihItemPengajuan(${item.id})"
                         class="cursor-pointer rounded-xl px-4 py-3 flex items-center justify-between transition border ${isSelected ? 'bg-[#DCE8EB] border-[#9BB7BF]' : 'bg-white hover:bg-gray-50 border-gray-200'}">
                        <div class="flex items-center gap-3">
                            <!-- Checkbox Status Pilih -->
                            <div class="w-4 h-4 rounded flex items-center justify-center text-[10px] ${isSelected ? 'bg-[#4E8B57] text-white' : 'border border-gray-300 bg-white'}">
                                ${isSelected ? '<i class="fa-solid fa-check"></i>' : ''}
                            </div>

                            <!-- Avatar -->
                            <div class="w-10 h-10 rounded-full flex items-center justify-center text-white text-base flex-shrink-0 ${isSelected ? 'bg-[#4B6572]' : 'bg-[#D1D5DB]'}">
                                <i class="fa-solid fa-user"></i>
                            </div>

                            <!-- Info Nasabah -->
                            <div>
                                <p class="text-xs font-extrabold text-gray-900">${item.nama}</p>
                                <p class="text-[10px] text-gray-500">NIK. ${item.nik}</p>
                                <p class="text-[10px] text-gray-500">Diajukan ${item.diajukan}</p>
                            </div>
                        </div>

                        <!-- Nominal & Badge Status -->
                        <div class="text-right">
                            <p class="text-xs font-extrabold text-gray-900">Rp. ${item.nominal}</p>
                            ${badgeHtml}
                        </div>
                    </div>
                `;
            }).join('');

            const selectedItem = filtered.find(item => item.id === idTerpilih);
            tampilkanDetail(selectedItem);
        }

        function pilihItemPengajuan(id) {
            idTerpilih = id;
            renderDaftarPengajuan();
        }

        function tampilkanDetail(item) {
            const content = document.getElementById('detailContent');
            const empty = document.getElementById('detailEmpty');

            if (!item) {
                content.classList.add('hidden');
                empty.classList.remove('hidden');
                return;
            }

            content.classList.remove('hidden');
            empty.classList.add('hidden');

            document.getElementById('detailNama').innerText = item.nama;
            document.getElementById('detailNik').innerText = `NIK. ${item.nik}`;
            document.getElementById('detailDiajukan').innerText = `Diajukan ${item.diajukan}`;
            document.getElementById('detailNominal').innerText = `Rp ${item.nominal}`;
            document.getElementById('detailSaldo').innerText = `Rp ${item.saldo}`;
            document.getElementById('detailTanggalLengkap').innerText = item.tanggalLengkap;
            document.getElementById('detailCatatan').value = item.catatan || '';

            const actionBtns = document.getElementById('detailActionButtons');
            const statusInfo = document.getElementById('detailStatusInfo');

            if (item.status === 'Menunggu Persetujuan') {
                actionBtns.classList.remove('hidden');
                statusInfo.classList.add('hidden');
            } else {
                actionBtns.classList.add('hidden');
                statusInfo.classList.remove('hidden');
                if (item.status === 'Disetujui') {
                    statusInfo.className = 'mt-5 text-center py-2.5 px-3 rounded-lg text-xs font-bold bg-[#9EE29E]/50 text-[#1F631F]';
                    statusInfo.innerText = 'Status: Pengajuan Telah Disetujui';
                } else {
                    statusInfo.className = 'mt-5 text-center py-2.5 px-3 rounded-lg text-xs font-bold bg-[#F5B7B7]/50 text-[#8E2828]';
                    statusInfo.innerText = 'Status: Pengajuan Telah Ditolak';
                }
            }
        }

        async function prosesPengajuan(statusBaru) {
            const idx = daftarPengajuan.findIndex(item => item.id === idTerpilih);
            if (idx === -1) return;

            const catatan = document.getElementById('detailCatatan').value.trim();

            if (statusBaru === 'Ditolak' && !catatan) {
                alert('Catatan penolakan wajib diisi.');
                document.getElementById('detailCatatan').focus();
                return;
            }

            const endpoint = statusBaru === 'Disetujui'
                ? `{{ url('/ketua/pengajuan-penarikan') }}/${idTerpilih}/setujui`
                : `{{ url('/ketua/pengajuan-penarikan') }}/${idTerpilih}/tolak`;

            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ catatan: catatan })
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    alert(data.message || 'Terjadi kesalahan saat memproses pengajuan.');
                    return;
                }

                daftarPengajuan[idx].status = statusBaru;
                daftarPengajuan[idx].catatan = catatan;

                perbaruiRingkasanAngka();
                renderDaftarPengajuan();
                tampilkanDetail(daftarPengajuan[idx]);

                if (statusBaru === 'Disetujui') {
                    document.getElementById('modalDisetujui').classList.remove('hidden');
                } else {
                    document.getElementById('modalDitolak').classList.remove('hidden');
                }
            } catch (err) {
                alert('Terjadi kesalahan jaringan atau server.');
            }
        }

        function tutupModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
            window.location.reload();
        }

        // Inisialisasi awal
        perbaruiRingkasanAngka();
        renderDaftarPengajuan();
    </script>
</body>
</html>