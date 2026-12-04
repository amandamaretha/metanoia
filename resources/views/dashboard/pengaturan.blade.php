<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Metanoia</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .bg-sidebar { background-color: #5C8A8A; }
        .text-sidebar-active { color: #5C8A8A; }
        .modal-shadow { box-shadow: 0px 4px 20px rgba(0, 0, 0, 0.18); }
    </style>
</head>
<body class="bg-[#EAEAEA] h-screen overflow-hidden font-sans relative">

    <div class="flex h-screen overflow-hidden">

        <!-- SIDEBAR SERAGAM -->
        <aside class="w-64 h-screen bg-sidebar flex flex-col text-white flex-shrink-0 relative z-10 overflow-y-auto">
            <div class="flex flex-col items-center mt-8 mb-8 px-4">
                <div onclick="pilihFotoProfil()" class="w-24 h-24 bg-blue-200 rounded-full flex items-center justify-center overflow-hidden border-4 border-sky-300/70 shadow-md cursor-pointer">
                    <img src="{{ $fotoPetugas }}" alt="Profile" class="w-full h-full object-cover">
                </div>
                <h2 id="displayNamaSidebar" class="mt-3 text-lg font-bold text-center">{{ $namaPetugas }}</h2>
            </div>
            <input type="file" id="inputFotoProfil" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="unggahFotoProfil(this)">

            <nav class="px-5 space-y-2.5 pb-6">
                <a href="{{ route('pengelola.dashboard') }}" class="flex items-center gap-3.5 px-4 py-3 hover:bg-white/10 rounded-lg text-[15px] font-semibold transition-colors">
                    <i class="fa-solid fa-house w-5 text-center"></i>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('pengelola.nasabah') }}" class="flex items-center gap-3.5 px-4 py-3 hover:bg-white/10 rounded-lg text-[15px] font-semibold transition-colors">
                    <i class="fa-solid fa-users w-5 text-center"></i>
                    <span>Nasabah</span>
                </a>
                <a href="{{ route('pengelola.transaksi') }}" class="flex items-center gap-3.5 px-4 py-3 hover:bg-white/10 rounded-lg text-[15px] font-semibold transition-colors">
                    <i class="fa-solid fa-money-bill-transfer w-5 text-center"></i>
                    <span>Transaksi</span>
                </a>
                <a href="{{ route('pengelola.penimbangan') }}" class="flex items-center gap-3.5 px-4 py-3 hover:bg-white/10 rounded-lg text-[15px] font-semibold transition-colors">
                    <i class="fa-solid fa-scale-balanced w-5 text-center"></i>
                    <span>Penimbangan</span>
                </a>
                <a href="{{ route('pengelola.detail-sampah') }}" class="flex items-center gap-3.5 px-4 py-3 hover:bg-white/10 rounded-lg text-[15px] font-semibold transition-colors">
                    <i class="fa-solid fa-trash w-5 text-center"></i>
                    <span>Detail Sampah</span>
                </a>
                <a href="{{ route('pengelola.laporan') }}" class="flex items-center gap-3.5 px-4 py-3 hover:bg-white/10 rounded-lg text-[15px] font-semibold transition-colors">
                    <i class="fa-solid fa-file-lines w-5 text-center"></i>
                    <span>Laporan</span>
                </a>
                <a href="{{ route('pengelola.pengaturan') }}" class="flex items-center gap-3.5 px-4 py-3 bg-[#EAEAEA] text-sidebar-active rounded-lg text-[15px] font-bold transition-colors shadow-sm">
                    <i class="fa-solid fa-gear w-5 text-center"></i>
                    <span>Pengaturan</span>
                </a>
            </nav>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="flex-1 p-10 overflow-y-auto relative z-0 flex flex-col">

            <!-- ============================================== -->
            <!-- VIEW 1: HALAMAN PENGATURAN UTAMA (FRAME 56) -->
            <!-- ============================================== -->
            <div id="pengaturanView">
                <h1 class="text-[36px] font-extrabold text-black mb-6 mt-2">Pengaturan</h1>

                <div class="bg-white rounded-xl shadow-md border border-gray-300 p-8 w-full max-w-5xl mx-auto min-h-[600px]">
                    <div class="bg-[#5C8A8A] rounded-xl p-8 flex items-center gap-6 shadow-sm mb-8">
                        <div onclick="pilihFotoProfil()" class="w-28 h-28 bg-blue-200 rounded-full flex items-center justify-center overflow-hidden border-4 border-white/30 shadow-md flex-shrink-0 cursor-pointer">
                            <img src="{{ $fotoPetugas }}" alt="Profile" class="w-full h-full object-cover">
                        </div>

                        <div class="flex flex-col justify-center">
                            <h2 id="displayNamaUtama" class="text-3xl font-extrabold text-white mb-1">{{ $namaPetugas }}</h2>
                            <p class="text-gray-200 text-lg mb-4">{{ $jabatanPetugas }}</p>

                            <div>
                                <button type="button" onclick="tampilkanView('profilView')" class="bg-[#6DC355] hover:bg-green-600 border border-[#5ea949] text-white text-sm font-bold py-1.5 px-4 rounded shadow-sm transition-colors flex items-center gap-2">
                                    <i class="fa-regular fa-user"></i> Lihat Profile
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col w-full">
                        <div class="border-t border-gray-300 w-full"></div>

                        <button type="button" onclick="bukaTambahPetugas()" class="w-full text-left py-5 px-3 hover:bg-gray-50 transition flex items-center justify-between group">
                            <span class="text-xl font-medium text-black">Tambah Akun Petugas</span>
                            <i class="fa-solid fa-chevron-right text-gray-500 group-hover:translate-x-1 transition-transform"></i>
                        </button>
                        <div class="border-t border-gray-300 w-full"></div>

                        <button type="button" onclick="bukaKelolaPetugas()" class="w-full text-left py-5 px-3 hover:bg-gray-50 transition flex items-center justify-between group">
                            <span class="text-xl font-medium text-black">Kelola Akun Petugas</span>
                            <i class="fa-solid fa-chevron-right text-gray-500 group-hover:translate-x-1 transition-transform"></i>
                        </button>
                        <div class="border-t border-gray-300 w-full"></div>

                        <button type="button" onclick="bukaModalPassword()" class="w-full text-left py-5 px-3 hover:bg-gray-50 transition flex items-center justify-between group">
                            <span class="text-xl font-medium text-black">Ubah Password</span>
                            <i class="fa-solid fa-chevron-right text-gray-500 group-hover:translate-x-1 transition-transform"></i>
                        </button>
                        <div class="border-t border-gray-300 w-full"></div>

                        <button type="button" onclick="bukaModalKeluar()" class="w-full text-left py-5 px-3 hover:bg-red-50 transition flex items-center justify-between group">
                            <span class="text-xl font-medium text-[#C83E3B]">Keluar Akun</span>
                            <i class="fa-solid fa-chevron-right text-[#C83E3B] group-hover:translate-x-1 transition-transform"></i>
                        </button>
                        <div class="border-t border-gray-300 w-full"></div>
                    </div>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- VIEW 2: HALAMAN PROFILE DETAIL (FRAME 57) -->
            <!-- ============================================== -->
            <div id="profilView" class="hidden w-full max-w-5xl mx-auto mt-2">
                <div class="flex items-center mb-6">
                    <button onclick="tampilkanView('pengaturanView')" class="text-[36px] font-extrabold text-black hover:text-gray-600 transition flex items-center gap-4">
                        <i class="fa-solid fa-chevron-left text-[32px]"></i> Profile
                    </button>
                </div>

                <div class="bg-white rounded-xl shadow-md border border-gray-300 p-4 w-full flex flex-col md:flex-row min-h-[580px]">
                    <div class="w-full md:w-[45%] bg-[#5C8A8A] rounded-lg flex flex-col items-center justify-center p-8">
                        <div onclick="pilihFotoProfil()" class="w-56 h-56 bg-blue-200 rounded-full flex items-center justify-center overflow-hidden border-[6px] border-white/20 mb-8 shadow-lg cursor-pointer">
                            <img src="{{ $fotoPetugas }}" alt="Profile" class="w-full h-full object-cover">
                        </div>

                        <div class="text-center text-white w-full px-4">
                            <h2 class="text-[28px] font-extrabold flex items-center justify-center gap-3 mb-1">
                                <span id="displayNamaKiri">{{ $namaPetugas }}</span>
                            </h2>
                            <p class="text-xl font-light opacity-90 mb-0.5">{{ $jabatanPetugas }}</p>
                            <p id="displayNoHpKiri" class="text-lg font-light opacity-90">{{ preg_replace('/^62/', '0', (string) ($petugas->no_telp ?? '')) }}</p>
                        </div>
                    </div>

                    <div class="w-full md:w-[55%] relative p-8 md:px-12 md:py-10 flex flex-col justify-between">
                        <div class="flex-1 flex flex-col justify-center space-y-8">
                            <div class="w-full">
                                <label class="block text-gray-500 font-bold mb-2 text-[13px]">Nama Lengkap</label>
                                <div class="flex items-center gap-4">
                                    <input type="text" id="inputNamaLengkap" value="{{ $namaPetugas }}" readonly
                                        class="w-full border-2 border-gray-200 rounded-md px-4 py-3 text-gray-500 font-semibold focus:outline-none focus:border-[#5C8A8A] bg-gray-50 shadow-sm">
                                    <button type="button" onclick="aktifkanEditNama()" class="text-gray-600 hover:text-[#5C8A8A] transition p-2">
                                        <i class="fa-solid fa-pencil text-lg"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="w-full">
                                <label class="block text-gray-500 font-bold mb-2 text-[13px]">No Telepon</label>
                                <div class="flex items-center gap-4">
                                    <input type="text" id="inputNoHp" value="{{ preg_replace('/^62/', '0', (string) ($petugas->no_telp ?? '')) }}" readonly
                                        class="w-full border-2 border-gray-200 rounded-md px-4 py-3 text-gray-500 font-semibold focus:outline-none bg-gray-50 shadow-sm cursor-not-allowed">
                                    <button type="button" onclick="bukaModalTelp()" class="text-gray-600 hover:text-[#5C8A8A] transition p-2">
                                        <i class="fa-solid fa-pencil text-lg"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-center items-center gap-4 w-full pt-8 pb-2">
                            <button type="button" onclick="simpanPerubahanProfil()" class="bg-[#6DC355] hover:bg-green-600 text-white font-bold py-2.5 px-7 rounded-md shadow-md transition-colors text-sm">
                                Simpan Perubahan
                            </button>
                            <button type="button" onclick="batalPerubahanProfil()" class="bg-[#8E8E8E] hover:bg-[#757575] text-white font-bold py-2.5 px-10 rounded-md shadow-md transition-colors text-sm">
                                Batal
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- VIEW 3: TAMBAH AKUN PETUGAS (FRAME 65) -->
            <!-- ============================================== -->
            <div id="tambahPetugasView" class="hidden w-full max-w-5xl mx-auto mt-2">
                <div class="flex items-center mb-6">
                    <button onclick="tampilkanView('pengaturanView')" class="text-[36px] font-extrabold text-black hover:text-gray-600 transition flex items-center gap-4">
                        <i class="fa-solid fa-chevron-left text-[32px]"></i> Tambah Akun Petugas
                    </button>
                </div>

                <div class="bg-white rounded-xl shadow-md border border-gray-300 py-10 px-8 md:px-24 w-full">
                    <div class="max-w-xl mx-auto space-y-5">
                        <div>
                            <label class="block text-gray-500 font-bold text-xs mb-1.5">Nama Lengkap</label>
                            <input type="text" id="tambahNamaPetugas" placeholder="Nama lengkap"
                                class="w-full border-2 border-gray-200 rounded-md px-4 py-2.5 text-gray-700 font-medium focus:outline-none focus:border-[#5C8A8A] shadow-sm">
                        </div>

                        <div>
                            <label class="block text-gray-500 font-bold text-xs mb-1.5">No Telepon</label>
                            <input type="text" id="tambahTelpPetugas" placeholder="08xxxxxxxxxxx"
                                class="w-full border-2 border-gray-200 rounded-md px-4 py-2.5 text-gray-700 font-medium focus:outline-none focus:border-[#5C8A8A] shadow-sm">
                        </div>

                        <div>
                            <label class="block text-gray-500 font-bold text-xs mb-1.5">Jabatan</label>
                            <div class="relative">
                                <select id="tambahJabatanPetugas"
                                    class="w-full appearance-none border-2 border-gray-200 rounded-md px-4 py-2.5 text-gray-700 font-medium bg-white focus:outline-none focus:border-[#5C8A8A] shadow-sm">
                                    <option value="Pengelola">Pengelola</option>
                                    <option value="Bendahara">Bendahara</option>
                                    <option value="Ketua Bank Sampah">Ketua Bank Sampah</option>
                                </select>
                                <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-500 pointer-events-none"></i>
                            </div>
                        </div>

                        <div>
                            <label class="block text-gray-500 font-bold text-xs mb-1.5">Password</label>
                            <input type="password" id="tambahPassPetugas" placeholder="Masukan Password"
                                class="w-full border-2 border-gray-200 rounded-md px-4 py-2.5 text-gray-700 font-medium focus:outline-none focus:border-[#5C8A8A] shadow-sm">
                        </div>

                        <div>
                            <label class="block text-gray-500 font-bold text-xs mb-1.5">Konfirmasi Password</label>
                            <input type="password" id="tambahKonfirmasiPassPetugas" placeholder="Konfirmasi Password"
                                class="w-full border-2 border-gray-200 rounded-md px-4 py-2.5 text-gray-700 font-medium focus:outline-none focus:border-[#5C8A8A] shadow-sm">
                        </div>

                        <div class="flex justify-center items-center gap-4 pt-6">
                            <button type="button" onclick="konfirmasiTambahPetugas()" class="bg-[#6DC355] hover:bg-green-600 text-white font-bold py-2.5 px-10 rounded-md shadow-sm transition-colors text-sm w-36">
                                Simpan
                            </button>
                            <button type="button" onclick="tampilkanView('pengaturanView')" class="bg-[#6E6E6E] hover:bg-[#555555] text-white font-bold py-2.5 px-10 rounded-md shadow-sm transition-colors text-sm w-36">
                                Batal
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- VIEW 4: KELOLA AKUN PETUGAS - TABEL (FRAME 99) -->
            <!-- ============================================== -->
            <div id="kelolaPetugasView" class="hidden w-full max-w-5xl mx-auto mt-2">
                <div class="flex items-center justify-between mb-6">
                    <button onclick="tampilkanView('pengaturanView')" class="text-[36px] font-extrabold text-black hover:text-gray-600 transition flex items-center gap-4">
                        <i class="fa-solid fa-chevron-left text-[32px]"></i> Kelola Akun Petugas
                    </button>
                </div>

                <div class="mb-5 flex items-center justify-between gap-4">
                    <div class="relative w-full max-w-xs">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        <input type="text" id="searchPetugas" onkeyup="renderTabelPetugas()" placeholder="Cari Nama Petugas..."
                            class="w-full bg-white border border-gray-300 rounded-full pl-10 pr-4 py-2 text-sm text-gray-700 focus:outline-none focus:border-[#5C8A8A] shadow-sm">
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-md border border-gray-300 overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#5C8A8A] text-white text-sm font-bold">
                                <th class="py-3.5 px-5 w-16 text-center">No</th>
                                <th class="py-3.5 px-5">Nama Petugas</th>
                                <th class="py-3.5 px-5">No. Telp</th>
                                <th class="py-3.5 px-5">Jabatan</th>
                                <th class="py-3.5 px-5 text-center w-44">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyPetugas" class="divide-y divide-gray-200 text-sm text-gray-700">
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- VIEW 5: DETAIL EDIT AKUN PETUGAS (FRAME 100) -->
            <!-- ============================================== -->
            <div id="editPetugasView" class="hidden w-full max-w-5xl mx-auto mt-2">
                <div class="flex items-center mb-6">
                    <button onclick="tampilkanView('kelolaPetugasView')" class="text-[36px] font-extrabold text-black hover:text-gray-600 transition flex items-center gap-4">
                        <i class="fa-solid fa-chevron-left text-[32px]"></i> Kelola Akun Petugas
                    </button>
                </div>

                <div class="bg-white rounded-xl shadow-md border border-gray-300 p-8 md:p-12 w-full flex flex-col items-center">
                    <div class="w-36 h-36 bg-blue-200 rounded-full flex items-center justify-center overflow-hidden border-4 border-[#5C8A8A]/30 shadow-md mb-8">
                        <img src="https://i.pravatar.cc/150?img=33" alt="Petugas" class="w-full h-full object-cover">
                    </div>

                    <div class="w-full max-w-2xl divide-y divide-gray-300 border-t border-b border-gray-300 mb-10">
                        <div class="py-4 px-2 flex items-center justify-between">
                            <span class="text-sm font-bold text-gray-500 w-40">Nama Petugas</span>
                            <span id="editDetailNama" class="text-sm font-semibold text-gray-800 flex-1">Hafidh Tedi Setiawan</span>
                            <button type="button" onclick="bukaModalEditField('nama')" class="text-gray-600 hover:text-[#5C8A8A] p-1.5 transition">
                                <i class="fa-solid fa-pencil"></i>
                            </button>
                        </div>

                        <div class="py-4 px-2 flex items-center justify-between">
                            <span class="text-sm font-bold text-gray-500 w-40">No Telepon</span>
                            <span id="editDetailTelp" class="text-sm font-semibold text-gray-800 flex-1">089649354570</span>
                            <button type="button" onclick="bukaModalEditField('telp')" class="text-gray-600 hover:text-[#5C8A8A] p-1.5 transition">
                                <i class="fa-solid fa-pencil"></i>
                            </button>
                        </div>

                        <div class="py-4 px-2 flex items-center justify-between">
                            <span class="text-sm font-bold text-gray-500 w-40">Jabatan</span>
                            <span id="editDetailJabatan" class="text-sm font-semibold text-gray-800 flex-1">Pengelola</span>
                            <button type="button" onclick="bukaModalEditField('jabatan')" class="text-gray-600 hover:text-[#5C8A8A] p-1.5 transition">
                                <i class="fa-solid fa-pencil"></i>
                            </button>
                        </div>

                        <div class="py-4 px-2 flex items-center justify-between">
                            <span class="text-sm font-bold text-gray-500 w-40">Password</span>
                            <span id="editDetailPassword" class="text-sm font-semibold text-gray-800 flex-1">Hafid12345!</span>
                            <button type="button" onclick="bukaModalEditField('password')" class="text-gray-600 hover:text-[#5C8A8A] p-1.5 transition">
                                <i class="fa-solid fa-pencil"></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex justify-center items-center gap-4">
                        <button type="button" onclick="simpanSemuaEditPetugas()" class="bg-[#6DC355] hover:bg-green-600 text-white font-bold py-2.5 px-10 rounded-md shadow-sm transition-colors text-sm w-36">
                            Simpan
                        </button>
                        <button type="button" onclick="tampilkanView('kelolaPetugasView')" class="bg-[#6E6E6E] hover:bg-[#555555] text-white font-bold py-2.5 px-10 rounded-md shadow-sm transition-colors text-sm w-36">
                            Batal
                        </button>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- ============================================== -->
    <!-- MODAL: UBAH NOMOR TELEPON PROFIL -->
    <!-- ============================================== -->
    <div id="modalUbahTelp" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/25 backdrop-blur-[1px]" onclick="tutupModal('modalUbahTelp')"></div>
        <div class="relative bg-white rounded-[15px] modal-shadow w-full max-w-[420px] px-10 py-10 z-10 flex flex-col items-center">
            <h3 class="text-[22px] font-bold text-gray-600 mb-7">Ubah Nomor Telepon</h3>
            <div class="w-full mb-5">
                <label class="block text-gray-400 font-bold text-[13px] mb-2">No Telepon Lama</label>
                <input type="text" id="inputTelpLama" readonly class="w-full border-2 border-gray-200 rounded-md px-4 py-3 text-gray-400 bg-gray-50 font-medium cursor-not-allowed">
            </div>
            <div class="w-full mb-8">
                <label class="block text-gray-400 font-bold text-[13px] mb-2">No Telepon Baru</label>
                <input type="text" id="inputTelpBaru" placeholder="08xxxxxxxxxxx" class="w-full border-2 border-gray-200 rounded-md px-4 py-3 text-gray-600 font-medium focus:outline-none focus:border-[#5C8A8A]">
            </div>
            <div class="flex items-center justify-center gap-4 w-full">
                <button type="button" onclick="simpanTelpBaru()" class="bg-[#6DC355] hover:bg-green-600 text-white font-bold py-2.5 rounded-md text-sm w-32">Simpan</button>
                <button type="button" onclick="tutupModal('modalUbahTelp')" class="bg-[#6E6E6E] hover:bg-[#555555] text-white font-bold py-2.5 rounded-md text-sm w-32">Batal</button>
            </div>
        </div>
    </div>

    <!-- ============================================== -->
    <!-- MODAL: UBAH PASSWORD PROFIL -->
    <!-- ============================================== -->
    <div id="modalUbahPassword" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/25 backdrop-blur-[1px]" onclick="tutupModal('modalUbahPassword')"></div>
        <div class="relative bg-white rounded-[15px] modal-shadow w-full max-w-[420px] px-10 py-10 z-10 flex flex-col items-center">
            <h3 class="text-[22px] font-bold text-gray-600 mb-7">Ubah Password</h3>
            <div class="w-full mb-5">
                <label class="block text-gray-400 font-bold text-[13px] mb-1.5">Masukan Password Baru</label>
                <input type="password" id="inputPassBaru" placeholder="••••••••••••" class="w-full border-2 border-gray-200 rounded-md px-4 py-2.5 text-gray-600 focus:outline-none focus:border-[#5C8A8A]">
            </div>
            <div class="w-full mb-8">
                <label class="block text-gray-400 font-bold text-[13px] mb-1.5">Konfirmasi Password</label>
                <input type="password" id="inputPassKonfirmasi" placeholder="••••••••••••" class="w-full border-2 border-gray-200 rounded-md px-4 py-2.5 text-gray-600 focus:outline-none focus:border-[#5C8A8A]">
            </div>
            <div class="flex items-center justify-center gap-4 w-full">
                <button type="button" onclick="simpanPasswordBaru()" class="bg-[#6DC355] hover:bg-green-600 text-white font-bold py-2.5 rounded-md text-sm w-32">Simpan</button>
                <button type="button" onclick="tutupModal('modalUbahPassword')" class="bg-[#6E6E6E] hover:bg-[#555555] text-white font-bold py-2.5 rounded-md text-sm w-32">Batal</button>
            </div>
        </div>
    </div>

    <!-- ============================================== -->
    <!-- MODAL NOTIFIKASI: PASSWORD BERHASIL DI UBAH (FRAME 95) -->
    <!-- ============================================== -->
    <div id="modalSuksesPassword" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/25 backdrop-blur-[1px]" onclick="tutupModal('modalSuksesPassword')"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[400px] overflow-hidden z-10">
            <div class="bg-[#3B6B6B] h-7 w-full"></div>
            <div class="p-8 flex flex-col items-center text-center">
                <div class="w-16 h-16 rounded-full bg-[#6DC355] text-white flex items-center justify-center mb-4 shadow">
                    <i class="fa-solid fa-check text-3xl"></i>
                </div>
                <h3 class="text-lg font-extrabold text-gray-800 mb-6">Password Berhasil<br>di ubah</h3>
                <button type="button" onclick="tutupModal('modalSuksesPassword')" class="bg-[#6DC355] hover:bg-green-600 text-white font-bold py-2 px-8 rounded text-xs w-28">
                    Selesai
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================== -->
    <!-- MODAL: KONFIRMASI KELUAR AKUN -->
    <!-- ============================================== -->
    <div id="modalKeluarAkun" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/25 backdrop-blur-[1px]" onclick="tutupModal('modalKeluarAkun')"></div>
        <div class="relative bg-white rounded-[15px] modal-shadow w-full max-w-[400px] px-8 py-9 z-10 flex flex-col items-center text-center">
            <div class="w-14 h-14 rounded-full bg-red-100 text-[#C83E3B] flex items-center justify-center mb-4">
                <i class="fa-solid fa-right-from-bracket text-2xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800 mb-2">Keluar Akun</h3>
            <p class="text-sm text-gray-500 mb-7">Apakah Anda yakin ingin keluar dari akun Pengelola?</p>
            <div class="flex items-center justify-center gap-4 w-full">
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="bg-[#C83E3B] hover:bg-red-700 text-white font-bold py-2.5 rounded-md text-sm w-32">Keluar</button>
                </form>
                <button type="button" onclick="tutupModal('modalKeluarAkun')" class="bg-[#6E6E6E] hover:bg-[#555555] text-white font-bold py-2.5 rounded-md text-sm w-32">Batal</button>
            </div>
        </div>
    </div>

    <!-- ============================================== -->
    <!-- MODAL: KONFIRMASI TAMBAH PETUGAS (FRAME 97) -->
    <!-- ============================================== -->
    <div id="modalKonfirmasiTambah" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/25 backdrop-blur-[1px]" onclick="tutupModal('modalKonfirmasiTambah')"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[380px] overflow-hidden z-10">
            <div class="bg-[#3B6B6B] h-6 w-full"></div>
            <div class="p-7 text-center">
                <p class="text-sm font-bold text-gray-800 mb-6">Apakah Anda yakin ingin menambahkan petugas?</p>
                <div class="flex items-center justify-center gap-4">
                    <button type="button" onclick="eksekusiTambahPetugas()" class="bg-[#6DC355] hover:bg-green-600 text-white font-bold py-2 rounded text-xs w-28">Ya</button>
                    <button type="button" onclick="tutupModal('modalKonfirmasiTambah')" class="bg-[#555555] hover:bg-gray-700 text-white font-bold py-2 rounded text-xs w-28">Tidak</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================== -->
    <!-- MODAL: BERHASIL MENAMBAHKAN AKUN (FRAME 98) -->
    <!-- ============================================== -->
    <div id="modalSuksesTambah" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/25 backdrop-blur-[1px]"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[400px] overflow-hidden z-10">
            <div class="bg-[#3B6B6B] h-7 w-full"></div>
            <div class="p-8 flex flex-col items-center text-center">
                <div class="w-16 h-16 rounded-full bg-[#6DC355] text-white flex items-center justify-center mb-4 shadow">
                    <i class="fa-solid fa-check text-3xl"></i>
                </div>
                <h3 class="text-lg font-extrabold text-gray-800 mb-6">Anda berhasil<br>menambahkan akun!</h3>
                <button type="button" onclick="selesaiTambahPetugas()" class="bg-[#6DC355] hover:bg-green-600 text-white font-bold py-2 px-8 rounded text-xs w-28">
                    Selesai
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================== -->
    <!-- MODAL: KONFIRMASI HAPUS PETUGAS (FRAME 105) -->
    <!-- ============================================== -->
    <div id="modalHapusPetugas" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/25 backdrop-blur-[1px]" onclick="tutupModal('modalHapusPetugas')"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[420px] overflow-hidden z-10">
            <div class="bg-[#3B6B6B] h-7 w-full"></div>
            <div class="p-8 flex flex-col items-center text-center">
                <div class="w-16 h-16 rounded-full border-2 border-[#C83E3B] text-[#C83E3B] flex items-center justify-center mb-4">
                    <i class="fa-solid fa-exclamation text-3xl"></i>
                </div>
                <h3 class="text-base font-extrabold text-[#C83E3B] mb-1">Konfirmasi Hapus</h3>
                <p class="text-xs text-gray-600 mb-6">
                    Apakah anda yakin ingin menghapus akun "<span id="namaHapusTarget" class="font-bold text-gray-800">Ujang Sueb</span>"?
                </p>
                <div class="flex items-center justify-center gap-4">
                    <button type="button" onclick="eksekusiHapusPetugas()" class="bg-[#6DC355] hover:bg-green-600 text-white font-bold py-2 rounded text-xs w-28">Ya</button>
                    <button type="button" onclick="tutupModal('modalHapusPetugas')" class="bg-[#555555] hover:bg-gray-700 text-white font-bold py-2 rounded text-xs w-28">Tidak</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================== -->
    <!-- MODAL: EDIT FIELD PETUGAS (FRAME 101 - 104) -->
    <!-- ============================================== -->
    <div id="modalEditFieldPetugas" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/25 backdrop-blur-[1px]" onclick="tutupModal('modalEditFieldPetugas')"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[430px] overflow-hidden z-10">
            <div class="bg-[#3B6B6B] h-7 w-full"></div>
            <div class="p-8">
                <p id="judulEditField" class="text-xs font-bold text-gray-700 text-center mb-6">
                    Perhatikan Dengan Baik, Anda Sedang Mengubah Nama Petugas
                </p>

                <div id="containerInputField" class="space-y-4 mb-7"></div>

                <div class="flex items-center justify-center gap-4">
                    <button type="button" onclick="simpanFieldPetugas()" class="bg-[#6DC355] hover:bg-green-600 text-white font-bold py-2 rounded text-xs w-28">
                        Simpan
                    </button>
                    <button type="button" onclick="tutupModal('modalEditFieldPetugas')" class="bg-[#6E6E6E] hover:bg-[#555555] text-white font-bold py-2 rounded text-xs w-28">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT LOGIKA -->
    <script>
        const csrfToken = '{{ csrf_token() }}';

        let dataProfilTersimpan = {
            namaLengkap: @json($namaPetugas),
            noHp: @json(preg_replace('/^62/', '0', (string) ($petugas->no_telp ?? '')))
        };

        let daftarPetugas = @json($petugasList ?? []);

        let idHapusTerpilih = null;
        let petugasSedangDiedit = null;
        let fieldSedangDiedit = null;

        function tampilkanView(viewId) {
            const views = ['pengaturanView', 'profilView', 'tambahPetugasView', 'kelolaPetugasView', 'editPetugasView'];
            views.forEach(id => document.getElementById(id).classList.add('hidden'));
            document.getElementById(viewId).classList.remove('hidden');
        }

        function tutupModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        // 1. PROFIL PENGELOLA
        function pilihFotoProfil() {
            const inputFoto = document.getElementById('inputFotoProfil');
            if (inputFoto) {
                inputFoto.click();
            }
        }

        async function unggahFotoProfil(input) {
            if (!input.files || input.files.length === 0) return;

            const formData = new FormData();
            formData.append('foto', input.files[0]);

            try {
                const response = await fetch('{{ route('pengelola.profil.foto') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    alert(data.message || 'Gagal mengunggah foto profil.');
                    return;
                }

                if (data.foto_url) {
                    document.querySelectorAll('img[alt="Profile"]').forEach(img => {
                        img.src = data.foto_url;
                    });
                }

                alert(data.message || 'Foto profil berhasil diperbarui!');
            } catch (err) {
                alert('Terjadi kesalahan saat mengunggah foto profil.');
            } finally {
                input.value = '';
            }
        }

        function aktifkanEditNama() {
            const inputNama = document.getElementById('inputNamaLengkap');
            inputNama.removeAttribute('readonly');
            inputNama.classList.remove('bg-gray-50');
            inputNama.classList.add('bg-white');
            inputNama.focus();
        }

        function batalPerubahanProfil() {
            const inputNama = document.getElementById('inputNamaLengkap');
            inputNama.value = dataProfilTersimpan.namaLengkap;
            inputNama.setAttribute('readonly', 'readonly');
            inputNama.classList.remove('bg-white');
            inputNama.classList.add('bg-gray-50');
            document.getElementById('inputNoHp').value = dataProfilTersimpan.noHp;
            tampilkanView('pengaturanView');
        }

        async function simpanPerubahanProfil() {
            let namaLengkap = document.getElementById('inputNamaLengkap').value.trim();
            let noHp = document.getElementById('inputNoHp').value.trim();

            if (!namaLengkap || !noHp) {
                alert('Nama lengkap dan No Telepon tidak boleh kosong!');
                return;
            }

            try {
                const response = await fetch('{{ route('pengaturan.profil.update') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        nama: namaLengkap,
                        telepon: noHp
                    })
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    alert(data.message || 'Gagal menyimpan perubahan profil.');
                    return;
                }

                const teleponTampil = data.telepon_tampil || noHp;
                dataProfilTersimpan = { namaLengkap, noHp: teleponTampil };
                document.getElementById('inputNoHp').value = teleponTampil;
                const inputNama = document.getElementById('inputNamaLengkap');
                inputNama.setAttribute('readonly', 'readonly');
                inputNama.classList.remove('bg-white');
                inputNama.classList.add('bg-gray-50');
                document.getElementById('displayNamaKiri').innerText = namaLengkap;
                document.getElementById('displayNoHpKiri').innerText = teleponTampil;
                document.getElementById('displayNamaUtama').innerText = namaLengkap;
                document.getElementById('displayNamaSidebar').innerText = namaLengkap;

                alert(data.message || 'Perubahan profil berhasil disimpan!');
                tampilkanView('pengaturanView');
            } catch (err) {
                alert('Terjadi kesalahan saat menyimpan profil.');
            }
        }

        function bukaModalTelp() {
            document.getElementById('inputTelpLama').value = document.getElementById('inputNoHp').value;
            document.getElementById('inputTelpBaru').value = '';
            document.getElementById('modalUbahTelp').classList.remove('hidden');
        }

        function simpanTelpBaru() {
            let telpBaru = document.getElementById('inputTelpBaru').value.trim();
            if (!telpBaru) {
                alert('Nomor telepon baru tidak boleh kosong!');
                return;
            }
            document.getElementById('inputNoHp').value = telpBaru;
            tutupModal('modalUbahTelp');
        }

        // Ubah Password & Notif Sukses
        function bukaModalPassword() {
            document.getElementById('inputPassBaru').value = '';
            document.getElementById('inputPassKonfirmasi').value = '';
            document.getElementById('modalUbahPassword').classList.remove('hidden');
        }

        async function simpanPasswordBaru() {
            let baru = document.getElementById('inputPassBaru').value.trim();
            let konfirmasi = document.getElementById('inputPassKonfirmasi').value.trim();

            if (!baru || !konfirmasi) {
                alert('Semua kolom password wajib diisi!');
                return;
            }
            if (baru !== konfirmasi) {
                alert('Konfirmasi password baru tidak cocok!');
                return;
            }
            if (baru.length < 8) {
                alert('Password baru minimal 8 karakter!');
                return;
            }

            try {
                const response = await fetch('{{ route('pengaturan.password.update') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        password_baru: baru,
                        konfirmasi_password: konfirmasi
                    })
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    alert(data.message || 'Gagal mengubah password.');
                    return;
                }

                tutupModal('modalUbahPassword');
                document.getElementById('modalSuksesPassword').classList.remove('hidden');
            } catch (err) {
                alert('Terjadi kesalahan saat mengubah password.');
            }
        }

        function bukaModalKeluar() {
            document.getElementById('modalKeluarAkun').classList.remove('hidden');
        }

        // 2. TAMBAH AKUN PETUGAS
        function bukaTambahPetugas() {
            document.getElementById('tambahNamaPetugas').value = '';
            document.getElementById('tambahTelpPetugas').value = '';
            document.getElementById('tambahJabatanPetugas').value = 'Pengelola';
            document.getElementById('tambahPassPetugas').value = '';
            document.getElementById('tambahKonfirmasiPassPetugas').value = '';
            tampilkanView('tambahPetugasView');
        }

        function konfirmasiTambahPetugas() {
            const nama = document.getElementById('tambahNamaPetugas').value.trim();
            const telp = document.getElementById('tambahTelpPetugas').value.trim();
            const pass = document.getElementById('tambahPassPetugas').value.trim();
            const konfirmasi = document.getElementById('tambahKonfirmasiPassPetugas').value.trim();

            if (!nama || !telp || !pass || !konfirmasi) {
                alert('Semua kolom wajib diisi!');
                return;
            }
            if (pass !== konfirmasi) {
                alert('Konfirmasi password tidak cocok!');
                return;
            }

            document.getElementById('modalKonfirmasiTambah').classList.remove('hidden');
        }

        async function eksekusiTambahPetugas() {
            const nama = document.getElementById('tambahNamaPetugas').value.trim();
            const telp = document.getElementById('tambahTelpPetugas').value.trim();
            const jabatan = document.getElementById('tambahJabatanPetugas').value;
            const password = document.getElementById('tambahPassPetugas').value.trim();
            const konfirmasi = document.getElementById('tambahKonfirmasiPassPetugas').value.trim();

            try {
                const response = await fetch('{{ route('pengelola.petugas.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        nama: nama,
                        no_telp: telp,
                        jabatan: jabatan,
                        password: password,
                        konfirmasi_password: konfirmasi
                    })
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    alert(data.message || 'Gagal menambahkan akun petugas.');
                    return;
                }

                daftarPetugas.push(data.petugas);
                tutupModal('modalKonfirmasiTambah');
                document.getElementById('modalSuksesTambah').classList.remove('hidden');
            } catch (err) {
                alert('Terjadi kesalahan saat menambahkan petugas.');
            }
        }

        function selesaiTambahPetugas() {
            tutupModal('modalSuksesTambah');
            bukaKelolaPetugas();
        }

        // 3. KELOLA AKUN PETUGAS
        function bukaKelolaPetugas() {
            document.getElementById('searchPetugas').value = '';
            renderTabelPetugas();
            tampilkanView('kelolaPetugasView');
        }

        function renderTabelPetugas() {
            const keyword = document.getElementById('searchPetugas').value.toLowerCase();
            const tbody = document.getElementById('tbodyPetugas');
            tbody.innerHTML = '';

            const filtered = daftarPetugas.filter(p => p.nama.toLowerCase().includes(keyword));

            if (filtered.length === 0) {
                tbody.innerHTML = `<tr><td colspan="5" class="py-6 text-center text-gray-400">Data petugas tidak ditemukan.</td></tr>`;
                return;
            }

            filtered.forEach((petugas, index) => {
                tbody.innerHTML += `
                    <tr class="hover:bg-gray-50 transition">
                        <td class="py-3.5 px-5 text-center font-medium">${index + 1}</td>
                        <td class="py-3.5 px-5 font-medium text-gray-800">${petugas.nama}</td>
                        <td class="py-3.5 px-5 text-gray-600">${petugas.telp}</td>
                        <td class="py-3.5 px-5 text-gray-700">${petugas.jabatan}</td>
                        <td class="py-3.5 px-5">
                            <div class="flex items-center justify-center gap-2">
                                <button type="button" onclick="bukaEditPetugas(${petugas.id})"
                                    class="bg-[#2B7DE9] hover:bg-blue-700 text-white text-xs font-bold py-1.5 px-4 rounded shadow-sm transition">
                                    Edit
                                </button>
                                <button type="button" onclick="konfirmasiHapusPetugas(${petugas.id})"
                                    class="bg-[#E04F4A] hover:bg-red-700 text-white text-xs font-bold py-1.5 px-4 rounded shadow-sm transition">
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
        }

        function konfirmasiHapusPetugas(id) {
            const target = daftarPetugas.find(p => p.id === id);
            if (!target) return;
            idHapusTerpilih = id;
            document.getElementById('namaHapusTarget').innerText = target.nama;
            document.getElementById('modalHapusPetugas').classList.remove('hidden');
        }

        async function eksekusiHapusPetugas() {
            if (idHapusTerpilih !== null) {
                try {
                    const response = await fetch(`/pengelola/pengaturan/kelola-akun/${idHapusTerpilih}`, {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        alert(data.message || 'Gagal menghapus akun petugas.');
                        tutupModal('modalHapusPetugas');
                        return;
                    }

                    daftarPetugas = daftarPetugas.filter(p => p.id !== idHapusTerpilih);
                    idHapusTerpilih = null;
                    renderTabelPetugas();
                    alert(data.message);
                } catch (err) {
                    alert('Terjadi kesalahan saat menghapus petugas.');
                }
            }
            tutupModal('modalHapusPetugas');
        }

        function bukaEditPetugas(id) {
            const target = daftarPetugas.find(p => p.id === id);
            if (!target) return;

            petugasSedangDiedit = { ...target };
            petugasSedangDiedit.password = '';

            document.getElementById('editDetailNama').innerText = petugasSedangDiedit.nama;
            document.getElementById('editDetailTelp').innerText = petugasSedangDiedit.telp;
            document.getElementById('editDetailJabatan').innerText = petugasSedangDiedit.jabatan;
            document.getElementById('editDetailPassword').innerText = '••••••••';

            tampilkanView('editPetugasView');
        }

        function bukaModalEditField(field) {
            fieldSedangDiedit = field;
            const judul = document.getElementById('judulEditField');
            const container = document.getElementById('containerInputField');

            if (field === 'nama') {
                judul.innerText = 'Perhatikan Dengan Baik, Anda Sedang Mengubah Nama Petugas';
                container.innerHTML = `
                    <div class="flex items-center gap-3">
                        <label class="text-xs font-bold text-gray-500 w-28">Nama Petugas :</label>
                        <input type="text" id="fieldEditValue" value="${petugasSedangDiedit.nama}"
                            class="flex-1 border-2 border-gray-200 rounded-md px-3 py-2 text-sm text-gray-700 focus:outline-none focus:border-[#5C8A8A]">
                    </div>
                `;
            } else if (field === 'telp') {
                judul.innerText = 'Perhatikan Dengan Baik, Anda Sedang Mengubah No. Telp Petugas';
                container.innerHTML = `
                    <div class="flex items-center gap-3">
                        <label class="text-xs font-bold text-gray-500 w-28">No. Telp :</label>
                        <input type="text" id="fieldEditValue" value="${petugasSedangDiedit.telp}"
                            class="flex-1 border-2 border-gray-200 rounded-md px-3 py-2 text-sm text-gray-700 focus:outline-none focus:border-[#5C8A8A]">
                    </div>
                `;
            } else if (field === 'jabatan') {
                judul.innerText = 'Perhatikan Dengan Baik, Anda Sedang Mengubah Jabatan Petugas';
                const opsi = ['Pengelola', 'Bendahara', 'Ketua Bank Sampah'];
                const optionsHtml = opsi.map(j =>
                    `<option value="${j}" ${petugasSedangDiedit.jabatan === j ? 'selected' : ''}>${j}</option>`
                ).join('');

                container.innerHTML = `
                    <div class="relative">
                        <select id="fieldEditValue"
                            class="w-full appearance-none border-2 border-gray-200 rounded-md px-4 py-2.5 text-sm text-gray-700 bg-white focus:outline-none focus:border-[#5C8A8A]">
                            ${optionsHtml}
                        </select>
                        <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-500 pointer-events-none"></i>
                    </div>
                `;
            } else if (field === 'password') {
                judul.innerText = 'Perhatikan Dengan Baik, Anda Sedang Mengubah Password Petugas';
                container.innerHTML = `
                    <div class="flex items-center gap-3">
                        <label class="text-xs font-bold text-gray-500 w-32">Password Baru :</label>
                        <input type="password" id="fieldEditPassBaru" placeholder="Password baru"
                            class="flex-1 border-2 border-gray-200 rounded-md px-3 py-2 text-sm text-gray-700 focus:outline-none focus:border-[#5C8A8A]">
                    </div>
                    <div class="flex items-center gap-3">
                        <label class="text-xs font-bold text-gray-500 w-32">Konfirmasi Password :</label>
                        <input type="password" id="fieldEditPassKonf" placeholder="Ulangi password"
                            class="flex-1 border-2 border-gray-200 rounded-md px-3 py-2 text-sm text-gray-700 focus:outline-none focus:border-[#5C8A8A]">
                    </div>
                `;
            }

            document.getElementById('modalEditFieldPetugas').classList.remove('hidden');
        }

        function simpanFieldPetugas() {
            if (fieldSedangDiedit === 'password') {
                const baru = document.getElementById('fieldEditPassBaru').value.trim();
                const konf = document.getElementById('fieldEditPassKonf').value.trim();
                if (!baru || !konf) {
                    alert('Password baru dan konfirmasi wajib diisi!');
                    return;
                }
                if (baru.length < 8) {
                    alert('Password baru minimal 8 karakter!');
                    return;
                }
                if (baru !== konf) {
                    alert('Konfirmasi password tidak cocok!');
                    return;
                }
                petugasSedangDiedit.password = baru;
                document.getElementById('editDetailPassword').innerText = '••••••••';
            } else {
                const val = document.getElementById('fieldEditValue').value.trim();
                if (!val) {
                    alert('Input tidak boleh kosong!');
                    return;
                }
                if (fieldSedangDiedit === 'nama') {
                    petugasSedangDiedit.nama = val;
                    document.getElementById('editDetailNama').innerText = val;
                } else if (fieldSedangDiedit === 'telp') {
                    petugasSedangDiedit.telp = val;
                    document.getElementById('editDetailTelp').innerText = val;
                } else if (fieldSedangDiedit === 'jabatan') {
                    petugasSedangDiedit.jabatan = val;
                    document.getElementById('editDetailJabatan').innerText = val;
                }
            }

            tutupModal('modalEditFieldPetugas');
        }

        async function simpanSemuaEditPetugas() {
            try {
                const payload = {
                    nama: petugasSedangDiedit.nama,
                    telp: petugasSedangDiedit.telp,
                    jabatan: petugasSedangDiedit.jabatan
                };
                if (petugasSedangDiedit.password) {
                    payload.password = petugasSedangDiedit.password;
                    payload.konfirmasi_password = petugasSedangDiedit.password;
                }

                const response = await fetch(`/pengelola/pengaturan/kelola-akun/${petugasSedangDiedit.id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    alert(data.message || 'Gagal memperbarui data akun petugas.');
                    return;
                }

                const index = daftarPetugas.findIndex(p => p.id === petugasSedangDiedit.id);
                if (index !== -1) {
                    daftarPetugas[index] = { ...data.petugas };
                }
                alert(data.message || 'Data akun petugas berhasil diperbarui!');
                bukaKelolaPetugas();
            } catch (err) {
                alert('Terjadi kesalahan saat memperbarui akun petugas.');
            }
        }
    </script>
</body>
</html>