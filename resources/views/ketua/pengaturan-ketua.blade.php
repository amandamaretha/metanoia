<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Metanoia</title>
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
                        <img src="{{ $fotoPetugas }}" alt="Profile Ketua" data-avatar-petugas class="w-full h-full object-cover">
                    </div>
                    <h2 id="sidebarNamaKetua" class="mt-3 text-lg font-bold tracking-wide">{{ $namaPetugas }}</h2>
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
        <main class="flex-1 p-8 overflow-y-auto">

            <!-- ========================================================= -->
            <!-- VIEW 1: MENU UTAMA PENGATURAN                             -->
            <!-- ========================================================= -->
            <div id="viewPengaturanUtama" class="max-w-4xl">
                <h1 class="text-3xl font-extrabold text-black mb-6 tracking-tight">Pengaturan</h1>

                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                    <!-- Banner Profil Biru Gelap -->
                    <div class="bg-[#15294B] rounded-xl p-6 flex items-center gap-6 text-white shadow-sm mb-6">
                        <div onclick="pilihFotoProfil()" class="w-24 h-24 rounded-full bg-[#2E658A] flex items-center justify-center overflow-hidden border-2 border-white/25 flex-shrink-0 cursor-pointer">
                            <img src="{{ $fotoPetugas }}" alt="Avatar" data-avatar-petugas class="w-full h-full object-cover">
                        </div>

                        <div>
                            <h2 id="bannerNamaKetua" class="text-2xl font-extrabold tracking-tight">{{ $namaPetugas }}</h2>
                            <p class="text-sm text-gray-300 mt-0.5">{{ $jabatanPetugas }}</p>

                            <button type="button"
                                    onclick="gantiViewPengaturan('profile')"
                                    class="mt-3 inline-flex items-center gap-2 bg-[#4A7549] hover:bg-[#3d633c] text-white text-xs font-bold px-3.5 py-1.5 rounded-md border border-green-300/40 shadow-sm transition">
                                <i class="fa-regular fa-id-badge"></i>
                                <span>Lihat Profile</span>
                            </button>
                        </div>
                    </div>

                    <!-- Daftar Menu Pengaturan -->
                    <div class="divide-y divide-gray-200 text-sm">
                        <button type="button"
                                onclick="gantiViewPengaturan('tambah-petugas')"
                                class="w-full py-4 px-2 flex items-center justify-between text-left font-bold text-gray-800 hover:bg-gray-50 transition">
                            <span>Tambah Akun Petugas</span>
                            <i class="fa-solid fa-chevron-right text-xs text-gray-500"></i>
                        </button>

                        <button type="button"
                                onclick="bukaModalUbahPasswordStep1()"
                                class="w-full py-4 px-2 flex items-center justify-between text-left font-bold text-gray-800 hover:bg-gray-50 transition">
                            <span>Ubah Password</span>
                            <i class="fa-solid fa-chevron-right text-xs text-gray-500"></i>
                        </button>

                        <button type="button"
                                onclick="bukaModal('modalKeluarAkun')"
                                class="w-full py-4 px-2 flex items-center justify-between text-left font-bold text-[#C83E3B] hover:bg-red-50/50 transition">
                            <span>Keluar Akun</span>
                            <i class="fa-solid fa-chevron-right text-xs text-gray-500"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- VIEW 2: LIHAT PROFILE                                     -->
            <!-- ========================================================= -->
            <div id="viewProfile" class="hidden max-w-4xl">
                <h1 class="text-3xl font-extrabold text-black mb-6 tracking-tight">Profile</h1>

                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 grid grid-cols-1 md:grid-cols-12 gap-8 items-center">
                    <!-- Kartu Biru Kiri -->
                    <div class="md:col-span-5 bg-gradient-to-b from-[#235784] to-[#5694C2] rounded-xl p-8 flex flex-col items-center justify-center text-center text-white min-h-[340px] shadow-sm">
                        <div onclick="pilihFotoProfil()" class="w-36 h-36 rounded-full bg-[#3A7CA5] flex items-center justify-center overflow-hidden border-4 border-white/25 shadow-md mb-5 cursor-pointer">
                            <img src="{{ $fotoPetugas }}" alt="Foto Profil" data-avatar-petugas class="w-full h-full object-cover">
                        </div>
                        <h2 id="cardProfileNama" class="text-xl font-extrabold tracking-tight">{{ $namaPetugas }}</h2>
                        <p class="text-xs text-blue-100 mt-1">{{ $jabatanPetugas }}</p>
                        <p id="cardProfileTelp" class="text-xs text-blue-100 mt-0.5">082314754841</p>
                    </div>

                    <!-- Form Edit Profil Kanan -->
                    <div class="md:col-span-7 flex flex-col justify-between py-2">
                        <div class="space-y-5">
                            <!-- Nama Lengkap -->
                            <div>
                                <label for="inputNamaLengkap" class="block text-xs font-extrabold text-gray-800 mb-1.5">Nama Lengkap</label>
                                <div class="flex items-center gap-3">
                                    <input type="text"
                                           id="inputNamaLengkap"
                                           value="{{ $namaPetugas }}"
                                           readonly
                                           class="flex-1 bg-gray-100 border border-gray-300 rounded-md px-3.5 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:border-[#5C8A8A]">
                                    <button type="button"
                                            onclick="aktifkanEditInput('inputNamaLengkap')"
                                            title="Edit Nama Lengkap"
                                            class="text-gray-700 hover:text-[#5C8A8A] p-1.5 transition">
                                        <i class="fa-solid fa-pencil text-xs"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- No Telepon -->
                            <div>
                                <label for="inputNoTelepon" class="block text-xs font-extrabold text-gray-800 mb-1.5">No Telepon</label>
                                <div class="flex items-center gap-3">
                                    <input type="text"
                                           id="inputNoTelepon"
                                           value="082314754841"
                                           readonly
                                           class="flex-1 bg-gray-100 border border-gray-300 rounded-md px-3.5 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:border-[#5C8A8A]">
                                    <button type="button"
                                            onclick="aktifkanEditInput('inputNoTelepon')"
                                            title="Edit No Telepon"
                                            class="text-gray-700 hover:text-[#5C8A8A] p-1.5 transition">
                                        <i class="fa-solid fa-pencil text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Tombol Simpan Perubahan & Batal -->
                        <div class="grid grid-cols-2 gap-4 mt-14 pr-7">
                            <button type="button"
                                    onclick="simpanPerubahanProfile()"
                                    class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold text-xs py-2.5 rounded-md shadow-sm transition">
                                Simpan Perubahan
                            </button>
                            <button type="button"
                                    onclick="gantiViewPengaturan('utama')"
                                    class="bg-[#C83E3B] hover:bg-red-700 text-white font-bold text-xs py-2.5 rounded-md shadow-sm transition">
                                Batal
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- VIEW 3: TAMBAH AKUN PETUGAS                               -->
            <!-- ========================================================= -->
            <div id="viewTambahPetugas" class="hidden max-w-4xl">
                <h1 class="text-3xl font-extrabold text-black mb-6 tracking-tight">Tambah Akun Petugas</h1>

                <div class="bg-white rounded-xl p-8 shadow-sm border border-gray-200">
                    <form onsubmit="simpanAkunPetugasBaru(event)" class="max-w-xl mx-auto space-y-4">
                        @csrf

                        <!-- Tambah Akun Sebagai? -->
                        <div class="w-1/2 pr-2">
                            <label for="rolePetugasBaru" class="block text-xs font-extrabold text-gray-800 mb-1.5">Tambah Akun Sebagai?</label>
                            <select id="rolePetugasBaru"
                                    class="w-full bg-gray-100 border border-gray-300 rounded-md px-3.5 py-2 text-xs font-medium text-gray-700 focus:outline-none focus:bg-white focus:border-[#5C8A8A]">
                                <option value="Petugas" selected>Petugas</option>
                                <option value="Pengelola">Pengelola</option>
                                <option value="Bendahara">Bendahara</option>
                            </select>
                        </div>

                        <!-- Nama Depan & Nama Belakang -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="namaDepanBaru" class="block text-xs font-extrabold text-gray-800 mb-1.5">Nama Depan</label>
                                <input type="text"
                                       id="namaDepanBaru"
                                       placeholder="Amirudin"
                                       required
                                       class="w-full bg-gray-100 border border-gray-300 rounded-md px-3.5 py-2 text-xs text-gray-800 focus:outline-none focus:bg-white focus:border-[#5C8A8A]">
                            </div>
                            <div>
                                <label for="namaBelakangBaru" class="block text-xs font-extrabold text-gray-800 mb-1.5">Nama Belakang</label>
                                <input type="text"
                                       id="namaBelakangBaru"
                                       placeholder="Suep"
                                       required
                                       class="w-full bg-gray-100 border border-gray-300 rounded-md px-3.5 py-2 text-xs text-gray-800 focus:outline-none focus:bg-white focus:border-[#5C8A8A]">
                            </div>
                        </div>

                        <!-- No Telepon -->
                        <div class="w-2/3">
                            <label for="noTelpBaru" class="block text-xs font-extrabold text-gray-800 mb-1.5">No Telepon</label>
                            <input type="text"
                                   id="noTelpBaru"
                                   placeholder="082314754841"
                                   required
                                   class="w-full bg-gray-100 border border-gray-300 rounded-md px-3.5 py-2 text-xs text-gray-800 focus:outline-none focus:bg-white focus:border-[#5C8A8A]">
                        </div>

                        <!-- Buat Password -->
                        <div class="w-2/3">
                            <label for="passPetugasBaru" class="block text-xs font-extrabold text-gray-800 mb-1.5">Buat Password</label>
                            <input type="password"
                                   id="passPetugasBaru"
                                   placeholder="Masukkan password"
                                   required
                                   class="w-full bg-gray-100 border border-gray-300 rounded-md px-3.5 py-2 text-xs text-gray-800 focus:outline-none focus:bg-white focus:border-[#5C8A8A]">
                        </div>

                        <!-- Konfirmasi Password -->
                        <div class="w-2/3">
                            <label for="konfirmasiPassPetugasBaru" class="block text-xs font-extrabold text-gray-800 mb-1.5">Konfirmasi Password</label>
                            <input type="password"
                                   id="konfirmasiPassPetugasBaru"
                                   placeholder="Ulangi password"
                                   required
                                   class="w-full bg-gray-100 border border-gray-300 rounded-md px-3.5 py-2 text-xs text-gray-800 focus:outline-none focus:bg-white focus:border-[#5C8A8A]">
                            <p id="errorTambahPetugas" class="hidden text-[11px] text-red-600 font-semibold mt-1">Konfirmasi password tidak cocok!</p>
                        </div>

                        <!-- Tombol Simpan Perubahan & Batal -->
                        <div class="flex items-center justify-center gap-4 pt-6">
                            <button type="submit"
                                    class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold text-xs w-44 py-2.5 rounded-md shadow-sm transition">
                                Simpan Perubahan
                            </button>
                            <button type="button"
                                    onclick="gantiViewPengaturan('utama')"
                                    class="bg-[#C83E3B] hover:bg-red-700 text-white font-bold text-xs w-44 py-2.5 rounded-md shadow-sm transition">
                                Batal
                            </button>
                        </div>

                    </form>
                </div>
            </div>

        </main>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL 1: KONFIRMASI KELUAR AKUN                           -->
    <!-- ========================================================= -->
    <div id="modalKeluarAkun" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/35 backdrop-blur-[1px]" onclick="tutupModal('modalKeluarAkun')"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[440px] overflow-hidden z-10">
            <!-- Header Bar Biru Gelap -->
            <div class="bg-[#15294B] h-9 w-full"></div>

            <div class="px-8 py-8 flex flex-col items-center text-center">
                <!-- Ikon Logout Merah -->
                <div class="w-16 h-16 rounded-full bg-[#C83E3B] text-white flex items-center justify-center text-2xl mb-4 shadow-sm">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </div>

                <h3 class="text-lg font-extrabold text-gray-900 mb-1.5">Keluar dari Akun?</h3>
                <p class="text-xs text-gray-600 leading-relaxed mb-6 max-w-xs">
                    Apakah anda yakin ingin keluar dari akun ini? Anda perlu login kembali untuk mengakses sistem
                </p>

                <div class="flex items-center justify-center gap-3">
                    <button type="button"
                            onclick="tutupModal('modalKeluarAkun')"
                            class="bg-[#4B5563] hover:bg-gray-700 text-white font-bold py-2 rounded-md text-xs w-28 transition">
                        Batal
                    </button>
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit"
                                class="bg-[#C83E3B] hover:bg-red-700 text-white font-bold py-2 rounded-md text-xs w-28 transition inline-block">
                            Ya, Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL 2A: UBAH PASSWORD STEP 1 - VERIFIKASI NO TELEPON    -->
    <!-- ========================================================= -->
    <div id="modalVerifikasiTelp" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/35 backdrop-blur-[1px]" onclick="tutupModal('modalVerifikasiTelp')"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[440px] px-8 py-8 z-10 text-center">
            <h3 class="text-base font-extrabold text-gray-900 mb-1.5">Verifikasi No Telepon</h3>
            <p class="text-xs text-gray-500 max-w-xs mx-auto mb-6">
                Kami akan mengirimkan 6 digit kode verifikasi ke nomor dibawah ini
            </p>

            <!-- 6 Kotak Input Kode OTP -->
            <div class="flex items-center justify-center gap-2.5 mb-7" id="otpInputs">
                <input type="text" maxlength="1" class="otp-box w-10 h-11 text-center text-sm font-bold border border-gray-400 rounded-md focus:outline-none focus:border-[#5C8A8A]">
                <input type="text" maxlength="1" class="otp-box w-10 h-11 text-center text-sm font-bold border border-gray-400 rounded-md focus:outline-none focus:border-[#5C8A8A]">
                <input type="text" maxlength="1" class="otp-box w-10 h-11 text-center text-sm font-bold border border-gray-400 rounded-md focus:outline-none focus:border-[#5C8A8A]">
                <input type="text" maxlength="1" class="otp-box w-10 h-11 text-center text-sm font-bold border border-gray-400 rounded-md focus:outline-none focus:border-[#5C8A8A]">
                <input type="text" maxlength="1" class="otp-box w-10 h-11 text-center text-sm font-bold border border-gray-400 rounded-md focus:outline-none focus:border-[#5C8A8A]">
                <input type="text" maxlength="1" class="otp-box w-10 h-11 text-center text-sm font-bold border border-gray-400 rounded-md focus:outline-none focus:border-[#5C8A8A]">
            </div>

            <button type="button"
                    onclick="lanjutKeVerifikasiBerhasil()"
                    class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold py-2 rounded-md text-xs w-32 transition">
                Simpan
            </button>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL 2B: UBAH PASSWORD STEP 2 - VERIFIKASI BERHASIL!     -->
    <!-- ========================================================= -->
    <div id="modalVerifikasiBerhasil" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/35 backdrop-blur-[1px]"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[440px] overflow-hidden z-10">
            <!-- Header Bar Biru Gelap -->
            <div class="bg-[#15294B] h-9 w-full"></div>

            <div class="px-8 py-9 flex flex-col items-center text-center">
                <div class="w-16 h-16 rounded-full bg-[#4E7A4E] text-white flex items-center justify-center text-3xl mb-4 shadow-sm">
                    <i class="fa-solid fa-check"></i>
                </div>

                <h3 class="text-base font-extrabold text-gray-900 mb-6">Verifikasi Berhasil!</h3>

                <button type="button"
                        onclick="lanjutKeFormUbahPassword()"
                        class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold py-2 rounded-md text-xs w-32 transition">
                    Lanjut
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL 2C: UBAH PASSWORD STEP 3 - FORM PASSWORD BARU       -->
    <!-- ========================================================= -->
    <div id="modalFormUbahPassword" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/35 backdrop-blur-[1px]" onclick="tutupModal('modalFormUbahPassword')"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[440px] px-8 py-8 z-10">
            <h3 class="text-base font-extrabold text-gray-900 text-center mb-6">Ubah Password</h3>

            <form onsubmit="simpanPasswordBaru(event)" class="space-y-4">
                <div>
                    <label for="inputPasswordBaru" class="block text-xs font-bold text-gray-800 mb-1.5">Masukan Password Baru</label>
                    <input type="password"
                           id="inputPasswordBaru"
                           required
                           class="w-full border border-gray-400 rounded-md px-3.5 py-2 text-xs text-gray-800 focus:outline-none focus:border-[#5C8A8A]">
                </div>

                <div>
                    <label for="inputKonfirmasiPasswordBaru" class="block text-xs font-bold text-gray-800 mb-1.5">Konfirmasi Password</label>
                    <input type="password"
                           id="inputKonfirmasiPasswordBaru"
                           required
                           class="w-full border border-gray-400 rounded-md px-3.5 py-2 text-xs text-gray-800 focus:outline-none focus:border-[#5C8A8A]">
                    <p id="errorUbahPassword" class="hidden text-[11px] text-red-600 font-semibold mt-1">Password baru dan konfirmasi password tidak sama!</p>
                </div>

                <div class="flex items-center justify-center gap-4 pt-4">
                    <button type="submit"
                            class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold py-2 rounded-md text-xs w-28 transition">
                        Simpan
                    </button>
                    <button type="button"
                            onclick="tutupModal('modalFormUbahPassword')"
                            class="bg-[#C83E3B] hover:bg-red-700 text-white font-bold py-2 rounded-md text-xs w-28 transition">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL 2D: UBAH PASSWORD STEP 4 - PASSWORD BERHASIL DIUBAH -->
    <!-- ========================================================= -->
    <div id="modalPasswordBerhasil" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/35 backdrop-blur-[1px]" onclick="tutupModal('modalPasswordBerhasil')"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[440px] overflow-hidden z-10">
            <!-- Header Bar Biru Gelap -->
            <div class="bg-[#15294B] h-9 w-full"></div>

            <div class="px-8 py-9 flex flex-col items-center text-center">
                <div class="w-16 h-16 rounded-full bg-[#4E7A4E] text-white flex items-center justify-center text-3xl mb-4 shadow-sm">
                    <i class="fa-solid fa-check"></i>
                </div>

                <h3 class="text-base font-extrabold text-gray-900 leading-snug mb-6">
                    Password Berhasil<br>di ubah
                </h3>

                <button type="button"
                        onclick="tutupModal('modalPasswordBerhasil')"
                        class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold py-2 rounded-md text-xs w-32 transition">
                    Selesai
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL NOTIFIKASI SUKSES (PROFIL & TAMBAH AKUN PETUGAS)    -->
    <!-- ========================================================= -->
    <div id="modalSuksesUmum" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/35 backdrop-blur-[1px]" onclick="tutupModal('modalSuksesUmum')"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[420px] overflow-hidden z-10">
            <div class="bg-[#15294B] h-9 w-full"></div>
            <div class="px-8 py-8 flex flex-col items-center text-center">
                <div class="w-16 h-16 rounded-full bg-[#4E7A4E] text-white flex items-center justify-center text-3xl mb-4 shadow-sm">
                    <i class="fa-solid fa-check"></i>
                </div>
                <h3 id="teksSuksesUmum" class="text-base font-extrabold text-gray-900 mb-6">Perubahan Berhasil Disimpan!</h3>
                <button type="button"
                        onclick="tutupModal('modalSuksesUmum')"
                        class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold py-2 rounded-md text-xs w-32 transition">
                    Selesai
                </button>
            </div>
        </div>
    </div>

    <script>
        // Perpindahan Sub-Halaman Pengaturan (Utama / Lihat Profile / Tambah Akun Petugas)
        function gantiViewPengaturan(view) {
            document.getElementById('viewPengaturanUtama').classList.add('hidden');
            document.getElementById('viewProfile').classList.add('hidden');
            document.getElementById('viewTambahPetugas').classList.add('hidden');

            if (view === 'profile') {
                document.getElementById('viewProfile').classList.remove('hidden');
            } else if (view === 'tambah-petugas') {
                document.getElementById('errorTambahPetugas').classList.add('hidden');
                document.getElementById('viewTambahPetugas').classList.remove('hidden');
            } else {
                document.getElementById('viewPengaturanUtama').classList.remove('hidden');
            }
        }

        // Aktifkan input di halaman Profile saat klik ikon pensil
        function aktifkanEditInput(inputId) {
            const el = document.getElementById(inputId);
            el.removeAttribute('readonly');
            el.classList.remove('bg-gray-100');
            el.classList.add('bg-white', 'ring-1', 'ring-[#5C8A8A]');
            el.focus();
        }

        // Simpan perubahan profil
        function simpanPerubahanProfile() {
            const namaBaru = document.getElementById('inputNamaLengkap').value.trim();
            const telpBaru = document.getElementById('inputNoTelepon').value.trim();

            if (namaBaru) {
                document.getElementById('cardProfileNama').innerText = namaBaru;
                document.getElementById('bannerNamaKetua').innerText = namaBaru;
                document.getElementById('sidebarNamaKetua').innerText = namaBaru;
            }
            if (telpBaru) {
                document.getElementById('cardProfileTelp').innerText = telpBaru;
            }

            // Kembalikan ke mode readonly
            ['inputNamaLengkap', 'inputNoTelepon'].forEach((id) => {
                const el = document.getElementById(id);
                el.setAttribute('readonly', true);
                el.classList.remove('bg-white', 'ring-1', 'ring-[#5C8A8A]');
                el.classList.add('bg-gray-100');
            });

            document.getElementById('teksSuksesUmum').innerText = 'Profil Berhasil Diperbarui!';
            bukaModal('modalSuksesUmum');
            gantiViewPengaturan('utama');
        }

        // Simpan Tambah Akun Petugas
        async function simpanAkunPetugasBaru(event) {
            event.preventDefault();
            const role = document.getElementById('rolePetugasBaru').value;
            const namaDepan = document.getElementById('namaDepanBaru').value.trim();
            const namaBelakang = document.getElementById('namaBelakangBaru').value.trim();
            const noTelp = document.getElementById('noTelpBaru').value.trim();
            const pass = document.getElementById('passPetugasBaru').value;
            const konfirmasi = document.getElementById('konfirmasiPassPetugasBaru').value;
            const errorEl = document.getElementById('errorTambahPetugas');

            if (pass !== konfirmasi) {
                errorEl.innerText = 'Konfirmasi password tidak cocok!';
                errorEl.classList.remove('hidden');
                return;
            }

            if (pass.length < 8) {
                errorEl.innerText = 'Password baru minimal 8 karakter.';
                errorEl.classList.remove('hidden');
                return;
            }

            errorEl.classList.add('hidden');

            try {
                const response = await fetch("{{ route('ketua.petugas.store') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        rolePetugasBaru: role,
                        nama_depan: namaDepan,
                        nama_belakang: namaBelakang,
                        no_telp: noTelp,
                        password: pass,
                        konfirmasi_password: konfirmasi
                    })
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    errorEl.innerText = result.message || 'Gagal menambahkan akun petugas.';
                    errorEl.classList.remove('hidden');
                    return;
                }

                event.target.reset();
                document.getElementById('teksSuksesUmum').innerText = 'Akun Petugas Berhasil Ditambahkan!';
                bukaModal('modalSuksesUmum');
                gantiViewPengaturan('utama');
            } catch (err) {
                errorEl.innerText = 'Terjadi kesalahan jaringan saat menyimpan data.';
                errorEl.classList.remove('hidden');
            }
        }

        // --- ALUR UBAH PASSWORD (4 TAHAP) ---
        function bukaModalUbahPasswordStep1() {
            document.querySelectorAll('.otp-box').forEach(box => box.value = '');
            bukaModal('modalVerifikasiTelp');
            const firstOtp = document.querySelector('.otp-box');
            if (firstOtp) firstOtp.focus();
        }

        function lanjutKeVerifikasiBerhasil() {
            tutupModal('modalVerifikasiTelp');
            bukaModal('modalVerifikasiBerhasil');
        }

        function lanjutKeFormUbahPassword() {
            tutupModal('modalVerifikasiBerhasil');
            document.getElementById('inputPasswordBaru').value = '';
            document.getElementById('inputKonfirmasiPasswordBaru').value = '';
            document.getElementById('errorUbahPassword').classList.add('hidden');
            bukaModal('modalFormUbahPassword');
        }

        function simpanPasswordBaru(event) {
            event.preventDefault();
            const passBaru = document.getElementById('inputPasswordBaru').value;
            const konfirmasi = document.getElementById('inputKonfirmasiPasswordBaru').value;
            const errorEl = document.getElementById('errorUbahPassword');

            if (passBaru !== konfirmasi) {
                errorEl.classList.remove('hidden');
                return;
            }

            errorEl.classList.add('hidden');
            tutupModal('modalFormUbahPassword');
            bukaModal('modalPasswordBerhasil');
        }

        // Auto-pindah kotak OTP saat mengetik
        const otpBoxes = document.querySelectorAll('.otp-box');
        otpBoxes.forEach((box, idx) => {
            box.addEventListener('input', () => {
                if (box.value.length === 1 && idx < otpBoxes.length - 1) {
                    otpBoxes[idx + 1].focus();
                }
            });
            box.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && box.value === '' && idx > 0) {
                    otpBoxes[idx - 1].focus();
                }
            });
        });

        function bukaModal(id) {
            document.getElementById(id).classList.remove('hidden');
        }

        function tutupModal(id) {
            document.getElementById(id).classList.add('hidden');
        }

        function pilihFotoProfil() {
            const input = document.getElementById('inputFotoProfil');
            if (input) input.click();
        }

        async function uploadFotoProfil(input) {
            const file = input.files && input.files[0];
            if (!file) return;

            const form = document.getElementById('formUploadFotoProfil');
            const formData = new FormData(form);

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: formData
                });
                const result = await response.json();

                if (!response.ok || !result.success) {
                    const msg = (result.errors && result.errors.foto && result.errors.foto[0]) || result.message || 'Gagal mengunggah foto profil.';
                    alert(msg);
                    input.value = '';
                    return;
                }

                if (result.foto_url) {
                    document.querySelectorAll('img[data-avatar-petugas]').forEach((img) => {
                        img.src = result.foto_url;
                    });
                }

                document.getElementById('teksSuksesUmum').innerText = result.message || 'Foto profil berhasil diperbarui!';
                bukaModal('modalSuksesUmum');
            } catch (err) {
                alert('Terjadi kesalahan saat mengunggah foto profil.');
            } finally {
                input.value = '';
            }
        }
    </script>

    <form id="formUploadFotoProfil" action="{{ route('ketua.profil.foto') }}" method="POST" enctype="multipart/form-data" class="hidden">
        @csrf
        <input type="file" id="inputFotoProfil" name="foto" accept=".jpg,.jpeg,.png,.webp" class="hidden" onchange="uploadFotoProfil(this)">
    </form>
</body>
</html>