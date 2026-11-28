<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;


// ==========================================
// 1. HALAMAN AWAL (PILIH PERAN)
// ==========================================
Route::get('/', function () {
    return view('login');
})->name('login');

Route::get('/login', function () {
    return view('login');
});

// ==========================================
// 2. LOGIN MULTI-ROLE PETUGAS (Pengelola, Bendahara, Ketua)
// ==========================================
$prosesLoginPetugas = function (Request $request) {
    $request->validate([
        'username' => 'nullable|string',
        'telepon'  => 'nullable|string',
        'password' => 'required|string',
    ]);

    $loginId = strtolower(trim((string) ($request->input('username') ?? $request->input('telepon'))));
    $password = (string) $request->input('password');

    // Daftar akun dummy petugas (bisa login pakai username atau no. telepon)
    $akunPetugas = [
        'pengelola'    => ['password' => 'pengelola123', 'role' => 'pengelola', 'route' => 'pengelola.dashboard'],
        '081111111111' => ['password' => 'pengelola123', 'role' => 'pengelola', 'route' => 'pengelola.dashboard'],

        'bendahara'    => ['password' => 'bendahara123', 'role' => 'bendahara', 'route' => 'bendahara.dashboard'],
        '082222222222' => ['password' => 'bendahara123', 'role' => 'bendahara', 'route' => 'bendahara.dashboard'],

        'ketua'        => ['password' => 'ketua123',     'role' => 'ketua',     'route' => 'ketua.dashboard'],
        '083333333333' => ['password' => 'ketua123',     'role' => 'ketua',     'route' => 'ketua.dashboard'],
    ];

    if (in_array($loginId, ['nasabah', '084444444444'])) {
        return back()
            ->withInput()
            ->with('error', 'Akun ini terdaftar sebagai Nasabah. Silahkan masuk melalui menu Masuk Sebagai Nasabah.');
    }

    if (isset($akunPetugas[$loginId]) && $akunPetugas[$loginId]['password'] === $password) {
        $request->session()->put('user_role', $akunPetugas[$loginId]['role']);
        $request->session()->put('user_login', $loginId);
        $request->session()->regenerate();

        return redirect()->route($akunPetugas[$loginId]['route']);
    }

    return back()
        ->withInput()
        ->with('error', 'Data yang dimasukkan tidak sesuai. Silahkan periksa kembali Username/No.telp atau Password Anda.');
};

Route::get('/login/petugas', function () {
    return view('login-role', ['role' => 'Petugas']);
})->name('login.petugas');
Route::post('/login/petugas', $prosesLoginPetugas);

Route::get('/login/pengelola', function () {
    return view('login-role', ['role' => 'Pengelola']);
})->name('login.pengelola');
Route::post('/login/pengelola', $prosesLoginPetugas);

Route::get('/login/bendahara', function () {
    return view('login-role', ['role' => 'Bendahara']);
})->name('login.bendahara');
Route::post('/login/bendahara', $prosesLoginPetugas);

// ==========================================
// 3. LOGIN KHUSUS NASABAH
// ==========================================
Route::get('/login/nasabah', function () {
    return view('login-role', ['role' => 'Nasabah']);
})->name('login.nasabah');

Route::post('/login/nasabah', function (Request $request) {
    $request->validate([
        'username' => 'nullable|string',
        'telepon'  => 'nullable|string',
        'password' => 'required|string',
    ]);

    $loginId = strtolower(trim((string) ($request->input('username') ?? $request->input('telepon'))));
    $password = (string) $request->input('password');

    if (in_array($loginId, ['pengelola', 'bendahara', 'ketua', '081111111111', '082222222222', '083333333333'])) {
        return back()
            ->withInput()
            ->with('error', 'Akun Petugas silahkan masuk melalui menu Masuk Sebagai Petugas.');
    }

    if (in_array($loginId, ['nasabah', '084444444444']) && $password === 'nasabah123') {
        $request->session()->put('user_role', 'nasabah');
        $request->session()->put('user_login', $loginId);
        $request->session()->regenerate();

        return redirect()->route('nasabah.dashboard');
    }

    return back()
        ->withInput()
        ->with('error', 'Data yang dimasukkan tidak sesuai. Silahkan periksa kembali Username/No.telp atau Password Anda.');
});

// ==========================================
// 4. REGISTER NASABAH
// ==========================================
Route::get('/register/nasabah', function () {
    return view('register-nasabah');
})->name('register.nasabah');

// ==========================================
// 5. LUPA PASSWORD (3 TAHAP)
// ==========================================
Route::get('/lupa-password', function () {
    return view('lupa-password');
})->name('password.forgot');

Route::post('/lupa-password', function (Request $request) {
    $request->session()->put('reset_telepon', $request->input('telepon', '08xx xxxx xx45'));
    return redirect()->route('password.verify');
})->name('password.send');

Route::get('/kode-verifikasi', function () {
    return view('kode-verifikasi');
})->name('password.verify');

Route::get('/verifikasi-kode', function () {
    return view('kode-verifikasi');
})->name('verification.page');

Route::post('/kode-verifikasi', function (Request $request) {
    $otp = implode('', (array) $request->input('otp', []));

    // Contoh kode verifikasi dummy: 123456
    // Kalau diisi selain 123456 (atau kosong), tampilkan pesan error di halaman kode verifikasi
    if ($otp !== '123456') {
        return back()
            ->withInput()
            ->with('error', 'Kode yang anda masukan tidak sesuai');
    }

    return redirect()->route('password.reset');
})->name('verification.check');

Route::get('/kata-sandi-baru', function () {
    return view('kata-sandi-baru');
})->name('password.reset');

Route::post('/kata-sandi-baru', function (Request $request) {
    $password = (string) $request->input('password');
    $konfirmasi = (string) $request->input('password_confirmation');

    if ($password !== $konfirmasi) {
        return back()
            ->withInput()
            ->with('error', 'Kata sandi baru dan konfirmasi kata sandi tidak sama!');
    }

    return redirect()->route('login')->with('success', 'Kata sandi berhasil diperbarui.');
})->name('password.update');

// ==========================================
// 6. LOGOUT
// ==========================================
Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
})->name('logout');

Route::get('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
});

// ==========================================
// 7. DASHBOARD PER ROLE
// ==========================================
Route::prefix('pengelola')->name('pengelola.')->group(function () {
    Route::get('/dashboard', fn () => view('dashboard.dashboard-pengelola'))->name('dashboard');
    Route::get('/nasabah', fn () => view('dashboard.nasabah'))->name('nasabah');
    Route::get('/nasabah/{id?}/edit', fn ($id = null) => back())->name('nasabah.edit');
    Route::get('/transaksi', fn () => view('dashboard.transaksi'))->name('transaksi');
    Route::get('/penimbangan', fn () => view('dashboard.penimbangan'))->name('penimbangan');
    Route::get('/detail-sampah', fn () => view('dashboard.detail-sampah'))->name('detail-sampah');
    Route::get('/detail-sampah/tambah', fn () => back())->name('detail-sampah.tambah');
    Route::get('/detail-sampah/{id?}/ubah', fn ($id = null) => back())->name('detail-sampah.ubah');
    Route::get('/detail-sampah/{id?}/edit', fn ($id = null) => back())->name('detail-sampah.edit');
    Route::get('/laporan', fn () => view('dashboard.laporan'))->name('laporan');
    Route::get('/laporan/penjualan', fn () => back())->name('laporan.penjualan');
    Route::get('/pengaturan', fn () => view('dashboard.pengaturan'))->name('pengaturan');
});

Route::prefix('bendahara')->name('bendahara.')->group(function () {
    Route::get('/dashboard', fn () => view('bendahara.dashboard-bendahara'))->name('dashboard');
    Route::get('/transaksi', fn () => view('bendahara.transaksi-bendahara'))->name('transaksi');
    Route::get('/riwayat', fn () => view('bendahara.riwayat-bendahara'))->name('riwayat');
    Route::get('/laporan', fn () => view('bendahara.laporan-bendahara'))->name('laporan');
    Route::get('/pengaturan', fn () => view('bendahara.pengaturan-bendahara'))->name('pengaturan');
});

Route::prefix('ketua')->name('ketua.')->group(function () {
    Route::get('/dashboard', fn () => view('ketua.dashboard-ketua'))->name('dashboard');
    Route::get('/pengajuan-penarikan', fn () => view('ketua.pengajuan-penarikan-ketua'))->name('pengajuan-penarikan');
    Route::get('/data-petugas', fn () => view('ketua.data-petugas-ketua'))->name('data-petugas');
    Route::get('/laporan', fn () => view('ketua.laporan-ketua'))->name('laporan');
    Route::get('/pengaturan', fn () => view('ketua.pengaturan-ketua'))->name('pengaturan');
});

Route::get('/nasabah/dashboard', fn () => view('dashboard.dashboard-nasabah'))->name('nasabah.dashboard');