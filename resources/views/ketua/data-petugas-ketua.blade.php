<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Petugas - Metanoia</title>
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
            <h1 class="text-4xl font-extrabold text-black mb-6 tracking-tight">Data Petugas</h1>

            <!-- ========================================================= -->
            <!-- VIEW 1: TABEL DATA PETUGAS                                -->
            <!-- ========================================================= -->
            <div id="viewListPetugas" class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 max-w-5xl">

                <!-- Kotak Pencarian -->
                <div class="relative max-w-xs mb-6">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text"
                           id="searchPetugas"
                           onkeyup="renderTabelPetugas()"
                           placeholder="Cari nama petugas disini"
                           class="w-full pl-9 pr-4 py-2 text-xs text-gray-700 border border-gray-300 rounded-md focus:outline-none focus:border-[#5C8A8A] focus:ring-1 focus:ring-[#5C8A8A]">
                </div>

                <!-- Tabel Petugas -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-gray-800 font-bold border-b border-gray-200">
                                <th class="py-3 px-4 w-14">No</th>
                                <th class="py-3 px-4">Nama Petugas</th>
                                <th class="py-3 px-4">No. Telp</th>
                                <th class="py-3 px-4">Jabatan</th>
                                <th class="py-3 px-4 text-center w-40">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyPetugas" class="divide-y divide-gray-100 text-gray-700">
                            <!-- Dirender otomatis via JS -->
                        </tbody>
                    </table>
                </div>

                <!-- State Kosong saat Pencarian Tidak Ditemukan -->
                <div id="emptyPetugas" class="hidden py-8 text-center text-xs text-gray-400">
                    Data petugas tidak ditemukan.
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- VIEW 2: DETAIL / EDIT DATA PETUGAS                        -->
            <!-- ========================================================= -->
            <div id="viewEditPetugas" class="hidden bg-white rounded-xl p-8 shadow-sm border border-gray-200 max-w-5xl">

                <!-- Avatar Petugas di Tengah Atas -->
                <div class="flex flex-col items-center mb-8">
                    <div class="w-28 h-28 bg-[#1F2937] rounded-full flex items-center justify-center overflow-hidden border-4 border-gray-100 shadow-md">
                        <img id="editAvatarPetugas"
                             src="https://api.dicebear.com/7.x/avataaars/svg?seed=UjangSueb&backgroundColor=1f2937"
                             alt="Avatar Petugas"
                             class="w-full h-full object-cover">
                    </div>
                </div>

                <!-- Daftar Field dengan Ikon Pensil -->
                <div class="max-w-3xl mx-auto divide-y divide-gray-200 text-xs">

                    <!-- Nama Petugas -->
                    <div class="py-4 flex items-center justify-between">
                        <span class="font-bold text-gray-800 w-1/3">Nama Petugas</span>
                        <span id="displayNamaPetugas" class="font-medium text-gray-800 flex-1">Ujang sueb</span>
                        <button type="button"
                                onclick="bukaModalEditField('nama')"
                                title="Ubah Nama Petugas"
                                class="text-gray-700 hover:text-[#5C8A8A] p-1.5 transition">
                            <i class="fa-solid fa-pencil text-xs"></i>
                        </button>
                    </div>

                    <!-- No Telepon -->
                    <div class="py-4 flex items-center justify-between">
                        <span class="font-bold text-gray-800 w-1/3">No Telepon</span>
                        <span id="displayTelpPetugas" class="font-medium text-gray-800 flex-1">089648354570</span>
                        <button type="button"
                                onclick="bukaModalEditField('telp')"
                                title="Ubah No. Telp Petugas"
                                class="text-gray-700 hover:text-[#5C8A8A] p-1.5 transition">
                            <i class="fa-solid fa-pencil text-xs"></i>
                        </button>
                    </div>

                    <!-- Jabatan -->
                    <div class="py-4 flex items-center justify-between">
                        <span class="font-bold text-gray-800 w-1/3">Jabatan</span>
                        <span id="displayJabatanPetugas" class="font-medium text-gray-800 flex-1">Pengelola</span>
                        <button type="button"
                                onclick="bukaModalEditField('jabatan')"
                                title="Ubah Jabatan Petugas"
                                class="text-gray-700 hover:text-[#5C8A8A] p-1.5 transition">
                            <i class="fa-solid fa-pencil text-xs"></i>
                        </button>
                    </div>

                    <!-- Password -->
                    <div class="py-4 flex items-center justify-between border-b border-gray-200">
                        <span class="font-bold text-gray-800 w-1/3">Password</span>
                        <span id="displayPasswordPetugas" class="font-medium text-gray-800 flex-1">••••••••</span>
                        <button type="button"
                                onclick="bukaModalEditField('password')"
                                title="Ubah Password Petugas"
                                class="text-gray-700 hover:text-[#5C8A8A] p-1.5 transition">
                            <i class="fa-solid fa-pencil text-xs"></i>
                        </button>
                    </div>

                </div>

                <!-- Tombol Simpan & Batal -->
                <div class="flex items-center justify-center gap-5 mt-10">
                    <button type="button"
                            onclick="simpanSemuaPerubahanPetugas()"
                            class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold text-xs w-44 py-2.5 rounded-md shadow-sm transition">
                        Simpan
                    </button>

                    <button type="button"
                            onclick="kembaliKeTabelPetugas()"
                            class="bg-[#64748B] hover:bg-slate-600 text-white font-bold text-xs w-44 py-2.5 rounded-md shadow-sm transition">
                        Batal
                    </button>
                </div>

            </div>
        </main>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL 1: KONFIRMASI HAPUS AKUN PETUGAS                    -->
    <!-- ========================================================= -->
    <div id="modalHapusPetugas" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/35 backdrop-blur-[1px]" onclick="tutupModal('modalHapusPetugas')"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[450px] overflow-hidden z-10">
            <!-- Header Bar Biru-Teal -->
            <div class="bg-[#2E658A] h-9 w-full"></div>

            <div class="px-8 py-8 flex flex-col items-center text-center">
                <!-- Ikon Tanda Seru Merah -->
                <div class="w-16 h-16 rounded-full border-[3px] border-[#C83E3B] text-[#C83E3B] flex items-center justify-center mb-4">
                    <i class="fa-solid fa-exclamation text-3xl"></i>
                </div>

                <h3 class="text-base font-extrabold text-[#C83E3B] mb-1">Konfirmasi Hapus</h3>
                <p id="teksKonfirmasiHapus" class="text-xs text-gray-600 mb-6">
                    Apakah anda yakin ingin menghapus akun "Ujang sueb"?
                </p>

                <div class="flex items-center justify-center gap-4">
                    <button type="button"
                            onclick="konfirmasiHapusPetugas()"
                            class="bg-[#2185D0] hover:bg-blue-600 text-white font-bold py-2 rounded-md text-xs w-32 transition">
                        Ya
                    </button>
                    <button type="button"
                            onclick="tutupModal('modalHapusPetugas')"
                            class="bg-[#64748B] hover:bg-slate-600 text-white font-bold py-2 rounded-md text-xs w-32 transition">
                        Tidak
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL 2: UBAH NAMA / NO. TELP / JABATAN / PASSWORD        -->
    <!-- ========================================================= -->
    <div id="modalEditField" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="absolute inset-0 bg-black/35 backdrop-blur-[1px]" onclick="tutupModal('modalEditField')"></div>
        <div class="relative bg-white rounded-xl modal-shadow w-full max-w-[460px] overflow-hidden z-10">
            <!-- Header Bar Biru-Teal -->
            <div class="bg-[#2E658A] h-9 w-full"></div>

            <form onsubmit="simpanFieldModal(event)" class="px-8 py-7">
                <p id="modalFieldTitle" class="text-xs font-extrabold text-gray-800 text-center mb-6">
                    Perhatikan Dengan Baik, Anda Sedang Mengubah Nama Petugas
                </p>

                <!-- Input Teks (untuk Nama, No. Telp, Password) -->
                <div id="modalTextInputGroup" class="flex items-center gap-3 mb-7">
                    <label id="modalFieldLabel" for="modalFieldInput" class="text-xs font-bold text-gray-800 whitespace-nowrap w-28">
                        Nama Petugas :
                    </label>
                    <input type="text"
                           id="modalFieldInput"
                           class="flex-1 border border-gray-300 rounded-md px-3 py-2 text-xs text-gray-800 focus:outline-none focus:border-[#5C8A8A] focus:ring-1 focus:ring-[#5C8A8A]">
                </div>

                <!-- Dropdown Jabatan (khusus saat mengubah Jabatan) -->
                <div id="modalSelectInputGroup" class="hidden mb-7">
                    <select id="modalJabatanSelect"
                            class="w-full border border-gray-300 rounded-md px-3.5 py-2.5 text-xs font-medium text-gray-800 focus:outline-none focus:border-[#5C8A8A]">
                        <option value="Ketua Bank Sampah">Ketua Bank Sampah</option>
                        <option value="Pengelola">Pengelola</option>
                        <option value="Bendahara">Bendahara</option>
                    </select>
                </div>

                <div class="flex items-center justify-center gap-4">
                    <button type="submit"
                            class="bg-[#5B8C5A] hover:bg-[#4A7549] text-white font-bold py-2 rounded-md text-xs w-32 transition">
                        Simpan
                    </button>
                    <button type="button"
                            onclick="tutupModal('modalEditField')"
                            class="bg-[#64748B] hover:bg-slate-600 text-white font-bold py-2 rounded-md text-xs w-32 transition">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Data awal petugas sesuai desain Figma
        let daftarPetugas = @json($petugasList);

        let idPetugasHapus = null;
        let idPetugasEdit = null;
        let draftPetugas = null;
        let fieldSedangDiedit = null;

        // Render tabel daftar petugas
        function renderTabelPetugas() {
            const keyword = document.getElementById('searchPetugas').value.toLowerCase();
            const tbody = document.getElementById('tbodyPetugas');
            const emptyState = document.getElementById('emptyPetugas');

            const filtered = daftarPetugas.filter(p =>
                p.nama.toLowerCase().includes(keyword) ||
                p.telp.includes(keyword) ||
                p.jabatan.toLowerCase().includes(keyword)
            );

            if (filtered.length === 0) {
                tbody.innerHTML = '';
                emptyState.classList.remove('hidden');
                return;
            }

            emptyState.classList.add('hidden');
            tbody.innerHTML = filtered.map((item, idx) => {
                const rowBg = idx % 2 === 0 ? 'bg-gray-100' : 'bg-white';
                return `
                    <tr class="${rowBg}">
                        <td class="py-3 px-4 font-medium">${idx + 1}</td>
                        <td class="py-3 px-4">${item.nama}</td>
                        <td class="py-3 px-4">${item.telp}</td>
                        <td class="py-3 px-4">${item.jabatan}</td>
                        <td class="py-3 px-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button type="button"
                                        onclick="bukaHalamanEdit(${item.id})"
                                        class="bg-[#2185D0] hover:bg-blue-600 text-white font-semibold px-3.5 py-1 rounded text-[11px] transition">
                                    Edit
                                </button>
                                <button type="button"
                                        onclick="bukaModalHapus(${item.id})"
                                        class="bg-[#C83E3B] hover:bg-red-700 text-white font-semibold px-3.5 py-1 rounded text-[11px] transition">
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        // --- FUNGSI HAPUS ---
        function bukaModalHapus(id) {
            const petugas = daftarPetugas.find(p => p.id === id);
            if (!petugas) return;

            idPetugasHapus = id;
            document.getElementById('teksKonfirmasiHapus').innerText =
                `Apakah anda yakin ingin menghapus akun "${petugas.nama}"?`;
            document.getElementById('modalHapusPetugas').classList.remove('hidden');
        }

        async function konfirmasiHapusPetugas() {
            if (idPetugasHapus === null) return;

            try {
                const response = await fetch(`{{ url('/ketua/petugas') }}/${idPetugasHapus}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    alert(result.message || 'Gagal menghapus akun petugas.');
                    tutupModal('modalHapusPetugas');
                    return;
                }

                daftarPetugas = daftarPetugas.filter(p => p.id !== idPetugasHapus);
                idPetugasHapus = null;
                renderTabelPetugas();
                tutupModal('modalHapusPetugas');
            } catch (err) {
                alert('Terjadi kesalahan jaringan saat menghapus akun.');
                tutupModal('modalHapusPetugas');
            }
        }

        // --- FUNGSI EDIT ---
        function bukaHalamanEdit(id) {
            const petugas = daftarPetugas.find(p => p.id === id);
            if (!petugas) return;

            idPetugasEdit = id;
            draftPetugas = { ...petugas, password: '' };

            perbaruiTampilanDetailEdit();

            document.getElementById('viewListPetugas').classList.add('hidden');
            document.getElementById('viewEditPetugas').classList.remove('hidden');
        }

        function perbaruiTampilanDetailEdit() {
            document.getElementById('displayNamaPetugas').innerText = draftPetugas.nama;
            document.getElementById('displayTelpPetugas').innerText = draftPetugas.telp;
            document.getElementById('displayJabatanPetugas').innerText = draftPetugas.jabatan;
            document.getElementById('displayPasswordPetugas').innerText = '••••••••';
            document.getElementById('editAvatarPetugas').src =
                `https://api.dicebear.com/7.x/avataaars/svg?seed=${encodeURIComponent(draftPetugas.id || draftPetugas.nama)}&backgroundColor=1f2937`;
        }

        function bukaModalEditField(field) {
            fieldSedangDiedit = field;

            const titleEl = document.getElementById('modalFieldTitle');
            const textGroup = document.getElementById('modalTextInputGroup');
            const selectGroup = document.getElementById('modalSelectInputGroup');
            const labelEl = document.getElementById('modalFieldLabel');
            const inputEl = document.getElementById('modalFieldInput');
            const selectEl = document.getElementById('modalJabatanSelect');

            if (field === 'jabatan') {
                titleEl.innerText = 'Perhatikan Dengan Baik, Anda Sedang Mengubah Jabatan Petugas';
                textGroup.classList.add('hidden');
                selectGroup.classList.remove('hidden');
                selectEl.value = draftPetugas.jabatan;
            } else {
                selectGroup.classList.add('hidden');
                textGroup.classList.remove('hidden');

                if (field === 'nama') {
                    titleEl.innerText = 'Perhatikan Dengan Baik, Anda Sedang Mengubah Nama Petugas';
                    labelEl.innerText = 'Nama Petugas :';
                    inputEl.type = 'text';
                    inputEl.placeholder = '';
                    inputEl.value = draftPetugas.nama;
                } else if (field === 'telp') {
                    titleEl.innerText = 'Perhatikan Dengan Baik, Anda Sedang Mengubah No. Telp Petugas';
                    labelEl.innerText = 'No. Telp :';
                    inputEl.type = 'text';
                    inputEl.placeholder = '';
                    inputEl.value = draftPetugas.telp;
                } else if (field === 'password') {
                    titleEl.innerText = 'Perhatikan Dengan Baik, Anda Sedang Mengubah Password Petugas';
                    labelEl.innerText = 'Password :';
                    inputEl.type = 'password';
                    inputEl.placeholder = 'Masukkan password baru (min 8 karakter)';
                    inputEl.value = '';
                }
            }

            document.getElementById('modalEditField').classList.remove('hidden');
        }

        function simpanFieldModal(event) {
            event.preventDefault();
            if (!draftPetugas || !fieldSedangDiedit) return;

            if (fieldSedangDiedit === 'jabatan') {
                draftPetugas.jabatan = document.getElementById('modalJabatanSelect').value;
            } else {
                const val = document.getElementById('modalFieldInput').value.trim();
                if (val || fieldSedangDiedit !== 'password') {
                    draftPetugas[fieldSedangDiedit] = val;
                }
            }

            perbaruiTampilanDetailEdit();
            tutupModal('modalEditField');
        }

        async function simpanSemuaPerubahanPetugas() {
            if (!idPetugasEdit || !draftPetugas) return;

            const payload = {
                nama: draftPetugas.nama,
                no_telp: draftPetugas.telp,
                jabatan: draftPetugas.jabatan,
            };
            if (draftPetugas.password && draftPetugas.password.trim() !== '') {
                payload.password = draftPetugas.password;
            }

            try {
                const response = await fetch(`{{ url('/ketua/petugas') }}/${idPetugasEdit}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(payload)
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    alert(result.message || 'Gagal memperbarui data petugas.');
                    return;
                }

                const idx = daftarPetugas.findIndex(p => p.id === idPetugasEdit);
                if (idx !== -1 && result.petugas) {
                    daftarPetugas[idx] = result.petugas;
                } else if (idx !== -1) {
                    daftarPetugas[idx] = { ...draftPetugas, password: '' };
                }

                renderTabelPetugas();
                kembaliKeTabelPetugas();
            } catch (err) {
                alert('Terjadi kesalahan jaringan saat memperbarui data.');
            }
        }

        function kembaliKeTabelPetugas() {
            document.getElementById('viewEditPetugas').classList.add('hidden');
            document.getElementById('viewListPetugas').classList.remove('hidden');
            idPetugasEdit = null;
            draftPetugas = null;
        }

        function tutupModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        // Inisialisasi tabel saat halaman dibuka
        renderTabelPetugas();
    </script>
</body>
</html>