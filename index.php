
<?php
session_start();

// Memanggil semua class
require_once 'Classes/MencatatAktivitas.php';
require_once 'Classes/Pengguna.php';
require_once 'Classes/Pemilik.php';
require_once 'Classes/Penyewa.php';
require_once 'Classes/Kos.php';
require_once 'Classes/Kamar.php';
require_once 'Classes/Fasilitas.php';
require_once 'Classes/Pembayaran.php';
require_once 'Classes/Autentikasi.php';
require_once 'Classes/AuthorizationAccess.php';

$auth = new Autentikasi();
$akses = new AuthorizationAccess();

// Menyiapkan session
$jenisData = ['kos', 'kamar', 'fasilitas', 'penyewa', 'pembayaran'];

foreach ($jenisData as $jenis) {
    if (!isset($_SESSION[$jenis]) || !is_array($_SESSION[$jenis])) {
        $_SESSION[$jenis] = [];
    }
}

if (!isset($_SESSION['nomor_id'])) {
    $_SESSION['nomor_id'] = [
        'penyewa' => 0,
        'pembayaran' => 0
    ];
}

// Fungsi umum
function aman($data)
{
    return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
}

function buatID($jenis)
{
    $_SESSION['nomor_id'][$jenis]++;

    $prefix = [
        'penyewa' => 'P',
        'pembayaran' => 'BYR'
    ];

    return $prefix[$jenis] .
        str_pad($_SESSION['nomor_id'][$jenis], 4, '0', STR_PAD_LEFT);
}

function cariPenyewa($id)
{
    foreach ($_SESSION['penyewa'] as $p) {
        if (($p['id'] ?? '') === $id) {
            return $p;
        }
    }

    return null;
}

function kamarTerisi($namaKos, $nomor, $indexEdit = null)
{
    foreach ($_SESSION['penyewa'] as $i => $p) {
        if (
            isset($p['nama_kos'], $p['nomor_kamar']) &&
            $p['nama_kos'] === $namaKos &&
            $p['nomor_kamar'] === $nomor &&
            (string)$i !== (string)$indexEdit
        ) {
            return true;
        }
    }

    return false;
}

function kosTerdaftar($namaKos)
{
    foreach ($_SESSION['kos'] as $k) {
        if (($k['nama_kos'] ?? '') === $namaKos) {
            return true;
        }
    }

    return false;
}

// Login
$error = '';

if (isset($_POST['login'])) {
    if ($auth->login(
        trim($_POST['username']),
        $_POST['password']
    )) {
        header('Location: index.php');
        exit;
    }

    $error = 'Username atau password salah!';
}

// Logout
if (isset($_GET['logout'])) {
    $auth->logout();
    header('Location: index.php');
    exit;
}

$sudahLogin = $auth->cekLogin();
$user = $auth->getUser();
$isAdmin = $sudahLogin && $akses->bolehKelolaData();

// Daftar menu
$judul = [
    'kos' => 'Data Kos',
    'kamar' => 'Data Kamar',
    'fasilitas' => 'Data Fasilitas',
    'penyewa' => 'Data Penyewa',
    'pembayaran' => 'Data Pembayaran'
];

$jenis = $_GET['jenis'] ?? 'kos';

if (!isset($judul[$jenis])) {
    $jenis = 'kos';
}

// Data untuk edit
$indexEdit = $_GET['edit'] ?? '';
$edit = null;

if (
    $isAdmin &&
    $indexEdit !== '' &&
    isset($_SESSION[$jenis][$indexEdit])
) {
    $edit = $_SESSION[$jenis][$indexEdit];
}

// PROSES SIMPAN DATA
if ($isAdmin && isset($_POST['simpan'])) {

    $jenisForm = $_POST['jenisData'] ?? '';
    $index = $_POST['index'] ?? '';
    $data = [];

    if ($jenisForm === 'kos') {
        $data = [
            'nama_kos' => trim($_POST['nama_kos']),
            'alamat' => trim($_POST['alamat'])
        ];
    }

    elseif ($jenisForm === 'kamar') {
        $data = [
            'nama_kos' => trim($_POST['nama_kos']),
            'nomor' => trim($_POST['nomor']),
            'harga' => trim($_POST['harga'])
        ];
    }

    elseif ($jenisForm === 'fasilitas') {
        $data = [
            'nama_kos' => trim($_POST['nama_kos']),
            'nama' => trim($_POST['nama']),
            'jenis_fasilitas' => trim($_POST['jenis_fasilitas']),
            'keterangan' => trim($_POST['keterangan'])
        ];
    }

    elseif ($jenisForm === 'penyewa') {
        $data = [
            'nama' => trim($_POST['nama']),
            'email' => trim($_POST['email']),
            'no_hp' => trim($_POST['no_hp']),
            'nama_kos' => trim($_POST['nama_kos']),
            'nomor_kamar' => trim($_POST['nomor_kamar']),
            'username' => trim($_POST['username']),
            'password' => trim($_POST['password'])
        ];
    }

    elseif ($jenisForm === 'pembayaran') {
        $data = [
            'penyewa_id' => trim($_POST['penyewa_id']),
            'jumlah' => trim($_POST['jumlah']),
            'tanggal' => trim($_POST['tanggal']),
            'status' => trim($_POST['status'])
        ];
    }

    else {
        $error = 'Jenis data tidak ditemukan.';
    }

    // Memastikan kos tersedia untuk kamar, fasilitas, dan penyewa
    if (
        $error === '' &&
        in_array($jenisForm, ['kamar', 'fasilitas', 'penyewa']) &&
        !kosTerdaftar($data['nama_kos'])
    ) {
        $error = 'Pilih kos yang sudah terdaftar.';
    }

    // Memastikan nomor kamar belum digunakan
    if ($jenisForm === 'kamar' && $error === '') {
        foreach ($_SESSION['kamar'] as $i => $k) {
            if (
                ($k['nama_kos'] ?? '') === $data['nama_kos'] &&
                ($k['nomor'] ?? '') === $data['nomor'] &&
                (string)$i !== (string)$index
            ) {
                $error = 'Nomor kamar tersebut sudah terdaftar di kos ini.';
                break;
            }
        }
    }

    // Memastikan kamar penyewa tersedia
    if ($jenisForm === 'penyewa' && $error === '') {
        $kamarAda = false;

        foreach ($_SESSION['kamar'] as $k) {
            if (
                ($k['nama_kos'] ?? '') === $data['nama_kos'] &&
                ($k['nomor'] ?? '') === $data['nomor_kamar']
            ) {
                $kamarAda = true;
                break;
            }
        }

        if (!$kamarAda) {
            $error = 'Kamar tidak ditemukan. Tambahkan data kamar terlebih dahulu.';
        }

        if (
            $kamarAda &&
            kamarTerisi($data['nama_kos'], $data['nomor_kamar'], $index)
        ) {
            $error = 'Kamar tersebut sudah ditempati penyewa lain.';
        }
    }

    // Memastikan username penyewa unik
    if ($jenisForm === 'penyewa' && $error === '') {
        foreach ($_SESSION['penyewa'] as $i => $p) {
            if (
                ($p['username'] ?? '') === $data['username'] &&
                (string)$i !== (string)$index
            ) {
                $error = 'Username sudah digunakan.';
                break;
            }
        }

        if ($data['username'] === 'pemilik') {
            $error = 'Username tersebut tidak dapat digunakan.';
        }

        if ($index !== '' && $data['password'] === '') {
            $data['password'] =
                $_SESSION['penyewa'][$index]['password'] ?? '';
        }

        if ($index === '' && $data['password'] === '') {
            $error = 'Password harus diisi.';
        }
    }

    // Memastikan jenis fasilitas
    if (
        $jenisForm === 'fasilitas' &&
        !in_array(
            $data['jenis_fasilitas'],
            ['Fasilitas Kamar', 'Fasilitas Bersama']
        )
    ) {
        $error = 'Pilih jenis fasilitas yang benar.';
    }

    // Memastikan penyewa untuk pembayaran
    if ($jenisForm === 'pembayaran' && $error === '') {
        $penyewa = cariPenyewa($data['penyewa_id']);

        if (!$penyewa) {
            $error = 'Pilih penyewa yang sudah terdaftar.';
        } else {
            $data['nama'] = $penyewa['nama'];
        }
    }

    // Simpan data jika tidak ada kesalahan
    if ($error === '') {

        if ($jenisForm === 'penyewa') {
            $data['id'] = $index !== ''
                ? $_SESSION['penyewa'][$index]['id']
                : buatID('penyewa');
        }

        if ($jenisForm === 'pembayaran') {
            $data['id'] = $index !== ''
                ? $_SESSION['pembayaran'][$index]['id']
                : buatID('pembayaran');
        }

        // Menggunakan class OOP
        switch ($jenisForm) {
            case 'kos':
                new Kos($data['nama_kos'], $data['alamat']);
                break;

            case 'kamar':
                new Kamar($data['nomor'], $data['harga'], 'Kosong');
                break;

            case 'fasilitas':
                new Fasilitas(
                    $data['nama'],
                    $data['jenis_fasilitas'],
                    $data['keterangan']
                );
                break;

            case 'penyewa':
                new Penyewa(
                    $data['id'],
                    $data['nama'],
                    $data['email'],
                    $data['no_hp'],
                    $data['nomor_kamar']
                );
                break;

            
case 'pembayaran':

    // Mengecek status pembayaran sebelumnya
    $statusSebelumnya = ($index !== '' && isset($_SESSION['pembayaran'][$index]))
        ? ($_SESSION['pembayaran'][$index]['status'] ?? '')
        : '';

    new Pembayaran(
        $data['id'],
        $data['nama'],
        $data['jumlah'],
        $data['tanggal'],
        $data['status']
    );

    // Mencatat aktivitas jika baru berubah menjadi Sudah Bayar
    if (
        $data['status'] === 'Sudah Bayar' &&
        $statusSebelumnya !== 'Sudah Bayar'
    ) {
        $objekPenyewa = new Penyewa(
            $penyewa['id'],
            $penyewa['nama'],
            $penyewa['email'],
            $penyewa['no_hp'],
            $penyewa['nomor_kamar']
        );

        $objekPenyewa->bayarKos();

        if (!isset($_SESSION['riwayat_aktivitas'])) {
            $_SESSION['riwayat_aktivitas'] = [];
        }

        $idPenyewa = $data['penyewa_id'];

        if (!isset($_SESSION['riwayat_aktivitas'][$idPenyewa])) {
            $_SESSION['riwayat_aktivitas'][$idPenyewa] = [];
        }

        $_SESSION['riwayat_aktivitas'][$idPenyewa] = array_merge(
            $_SESSION['riwayat_aktivitas'][$idPenyewa],
            $objekPenyewa->tampilkanRiwayatAktivitas()
        );
    }

    break;

    

        }

        if (
            $index !== '' &&
            isset($_SESSION[$jenisForm][$index])
        ) {
            $_SESSION[$jenisForm][$index] = array_merge(
                $_SESSION[$jenisForm][$index],
                $data
            );
        } else {
            $_SESSION[$jenisForm][] = $data;
        }

        header('Location: index.php?jenis=' . $jenisForm);
        exit;
    }

}

// PROSES HAPUS DATA
if ($isAdmin && isset($_GET['hapus'])) {
    $index = $_GET['hapus'];

    if (isset($_SESSION[$jenis][$index])) {

        if ($jenis === 'penyewa') {
            $idPenyewa = $_SESSION['penyewa'][$index]['id'];

            $_SESSION['pembayaran'] = array_values(
                array_filter(
                    $_SESSION['pembayaran'],
                    function ($p) use ($idPenyewa) {
                        return ($p['penyewa_id'] ?? '') !== $idPenyewa;
                    }
                )
            );
        }

        unset($_SESSION[$jenis][$index]);
        $_SESSION[$jenis] = array_values($_SESSION[$jenis]);
    }

    header('Location: index.php?jenis=' . $jenis);
    exit;
}

// DATA YANG DITAMPILKAN
$dataTampil = $_SESSION[$jenis];

if (!$isAdmin) {

    // Penyewa hanya melihat data dirinya sendiri
    if ($jenis === 'penyewa') {
        $dataTampil = array_filter(
            $dataTampil,
            function ($p) use ($user) {
                return ($p['id'] ?? '') === ($user['id'] ?? '');
            }
        );
    }

    // Penyewa hanya melihat pembayaran miliknya
    if ($jenis === 'pembayaran') {
        $dataTampil = array_filter(
            $dataTampil,
            function ($p) use ($user) {
                return ($p['penyewa_id'] ?? '') === ($user['id'] ?? '');
            }
        );
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sistem Informasi Manajemen Kos</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f3f5f8;
            color: #333;
            margin: 25px;
        }

        h1 {
            text-align: center;
        }

        .container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            max-width: 1100px;
            margin: 20px auto;
            overflow-x: auto;
        }

        .menu {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin: 25px 0;
        }

        .menu a,
        button {
            background: #2878c8;
            color: white;
            padding: 10px 14px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
        }

        .menu a.aktif {
            background: #174c80;
        }

        input,
        select {
            width: 100%;
            padding: 10px;
            margin: 7px 0 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }

        th {
            background: #e8edf3;
        }

        .logout {
            display: inline-block;
            background: #c0392b;
            color: white;
            padding: 9px 14px;
            text-decoration: none;
            border-radius: 5px;
        }

        .edit {
            color: blue;
        }

        .hapus {
            color: red;
        }

        .error {
            color: red;
        }

        .login {
            max-width: 400px;
            margin: 80px auto;
        }

        @media (max-width: 600px) {
            body {
                margin: 10px;
            }

            .container {
                padding: 12px;
            }
        }
    </style>
</head>

<body>

<?php if (!$sudahLogin): ?>

    <div class="container login">

        <h1>Login Sistem Kos</h1>

        <?php if ($error): ?>
            <p class="error"><?= aman($error); ?></p>
        <?php endif; ?>

        <form method="POST">

            <label>Username</label>
            <input type="text" name="username" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <button type="submit" name="login">Login</button>

        </form>

    </div>

<?php else: ?>

    <h1>Sistem Informasi Manajemen Kos</h1>

    <div class="container">

        <p>
            Selamat datang,
            <strong><?= aman($user['nama']); ?></strong>
        </p>

        <p>
            Login sebagai:
            <strong><?= $isAdmin ? 'Pemilik / Admin' : 'Penyewa'; ?></strong>
        </p>

        <a class="logout" href="index.php?logout=1">Logout</a>

    </div>

    <div class="menu">

        <?php foreach ($judul as $key => $nama): ?>

            <a
                class="<?= $jenis === $key ? 'aktif' : ''; ?>"
                href="index.php?jenis=<?= aman($key); ?>"
            >
                <?= aman($nama); ?>
            </a>

        <?php endforeach; ?>

    </div>

    <div class="container">

        <h2><?= aman($judul[$jenis]); ?></h2>

        <?php if ($isAdmin): ?>

            <h3><?= $edit ? 'Edit Data' : 'Tambah Data'; ?></h3>

            <?php if ($error): ?>
                <p class="error"><?= aman($error); ?></p>
            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="jenisData"
                    value="<?= aman($jenis); ?>"
                >

                <input
                    type="hidden"
                    name="index"
                    value="<?= aman($indexEdit); ?>"
                >

                <?php if ($jenis === 'kos'): ?>

                    <label>Nama Kos</label>
                    <input
                        name="nama_kos"
                        value="<?= aman($edit['nama_kos'] ?? ''); ?>"
                        required
                    >

                    <label>Alamat</label>
                    <input
                        name="alamat"
                        value="<?= aman($edit['alamat'] ?? ''); ?>"
                        required
                    >

                <?php elseif ($jenis === 'kamar'): ?>

                    <label>Nama Kos</label>
                    <select name="nama_kos" required>
                        <option value="">Pilih Kos</option>

                        <?php foreach ($_SESSION['kos'] as $k): ?>
                            <option
                                value="<?= aman($k['nama_kos']); ?>"
                                <?= ($edit['nama_kos'] ?? '') === $k['nama_kos'] ? 'selected' : ''; ?>
                            >
                                <?= aman($k['nama_kos']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label>Nomor Kamar</label>
                    <input
                        name="nomor"
                        value="<?= aman($edit['nomor'] ?? ''); ?>"
                        required
                    >

                    <label>Harga Kamar</label>
                    <input
                        type="number"
                        name="harga"
                        min="0"
                        value="<?= aman($edit['harga'] ?? ''); ?>"
                        required
                    >

                <?php elseif ($jenis === 'fasilitas'): ?>

                    <label>Nama Kos</label>
                    <select name="nama_kos" required>
                        <option value="">Pilih Kos</option>

                        <?php foreach ($_SESSION['kos'] as $k): ?>
                            <option
                                value="<?= aman($k['nama_kos']); ?>"
                                <?= ($edit['nama_kos'] ?? '') === $k['nama_kos'] ? 'selected' : ''; ?>
                            >
                                <?= aman($k['nama_kos']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label>Nama Fasilitas</label>
                    <input
                        name="nama"
                        value="<?= aman($edit['nama'] ?? ''); ?>"
                        required
                    >

                    <label>Jenis Fasilitas</label>
                    <select name="jenis_fasilitas" required>
                        <option value="Fasilitas Kamar"
                            <?= ($edit['jenis_fasilitas'] ?? '') === 'Fasilitas Kamar' ? 'selected' : ''; ?>>
                            Fasilitas Kamar
                        </option>

                        <option value="Fasilitas Bersama"
                            <?= ($edit['jenis_fasilitas'] ?? '') === 'Fasilitas Bersama' ? 'selected' : ''; ?>>
                            Fasilitas Bersama
                        </option>
                    </select>

                    <label>Keterangan</label>
                    <input
                        name="keterangan"
                        value="<?= aman($edit['keterangan'] ?? ''); ?>"
                        required
                    >

                <?php elseif ($jenis === 'penyewa'): ?>

                    <label>ID Penyewa</label>
                    <input
                        value="<?= aman($edit['id'] ?? 'Dibuat otomatis saat disimpan'); ?>"
                        disabled
                    >

                    <label>Nama Penyewa</label>
                    <input
                        name="nama"
                        value="<?= aman($edit['nama'] ?? ''); ?>"
                        required
                    >

                    <label>Email</label>
                    <input
                        type="email"
                        name="email"
                        value="<?= aman($edit['email'] ?? ''); ?>"
                        required
                    >

                    <label>Nomor HP</label>
                    <input
                        name="no_hp"
                        value="<?= aman($edit['no_hp'] ?? ''); ?>"
                        required
                    >

                    <label>Nama Kos</label>
                    <select name="nama_kos" id="nama_kos" required>
                        <option value="">Pilih Kos</option>

                        <?php foreach ($_SESSION['kos'] as $k): ?>
                            <option
                                value="<?= aman($k['nama_kos']); ?>"
                                <?= ($edit['nama_kos'] ?? '') === $k['nama_kos'] ? 'selected' : ''; ?>
                            >
                                <?= aman($k['nama_kos']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label>Nomor Kamar</label>
                    <select name="nomor_kamar" id="nomor_kamar" required>
                        <option value="">Pilih Kamar Kosong</option>

                        <?php foreach ($_SESSION['kamar'] as $k): ?>

                            <?php
                            $terisi = kamarTerisi(
                                $k['nama_kos'] ?? '',
                                $k['nomor'] ?? '',
                                $indexEdit
                            );

                            $kosPilihan = $k['nama_kos'] ?? '';
                            $nomorPilihan = $k['nomor'] ?? '';
                            ?>

                            <?php if (
                                !$terisi ||
                                (
                                    ($edit['nama_kos'] ?? '') === $kosPilihan &&
                                    ($edit['nomor_kamar'] ?? '') === $nomorPilihan
                                )
                            ): ?>

                                <option
                                    value="<?= aman($nomorPilihan); ?>"
                                    data-kos="<?= aman($kosPilihan); ?>"
                                    <?= (
                                        ($edit['nomor_kamar'] ?? '') === $nomorPilihan &&
                                        ($edit['nama_kos'] ?? '') === $kosPilihan
                                    ) ? 'selected' : ''; ?>
                                >
                                    <?= aman($kosPilihan . ' - Kamar ' . $nomorPilihan); ?>
                                </option>

                            <?php endif; ?>

                        <?php endforeach; ?>
                    </select>

                    <label>Username</label>
                    <input
                        name="username"
                        value="<?= aman($edit['username'] ?? ''); ?>"
                        required
                    >

                    <label>Password</label>
                    <input
                        type="password"
                        name="password"
                        placeholder="<?= $edit ? 'Kosongkan jika tidak ingin mengganti password' : 'Buat password penyewa'; ?>"
                        <?= $edit ? '' : 'required'; ?>
                    >

                <?php elseif ($jenis === 'pembayaran'): ?>

                    <label>ID Pembayaran</label>
                    <input
                        value="<?= aman($edit['id'] ?? 'Dibuat otomatis saat disimpan'); ?>"
                        disabled
                    >

                    <label>Pilih Penyewa</label>
                    <select name="penyewa_id" required>
                        <option value="">Pilih Penyewa</option>

                        <?php foreach ($_SESSION['penyewa'] as $p): ?>
                            <option
                                value="<?= aman($p['id']); ?>"
                                <?= ($edit['penyewa_id'] ?? '') === $p['id'] ? 'selected' : ''; ?>
                            >
                                <?= aman($p['nama'] . ' - ' . $p['id']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label>Jumlah Pembayaran</label>
                    <input
                        type="number"
                        name="jumlah"
                        min="0"
                        value="<?= aman($edit['jumlah'] ?? ''); ?>"
                        required
                    >

                    <label>Tanggal Pembayaran</label>
                    <input
                        type="date"
                        name="tanggal"
                        value="<?= aman($edit['tanggal'] ?? date('Y-m-d')); ?>"
                        required
                    >

                    <label>Status Pembayaran</label>
                    <select name="status" required>
                        <option value="Belum Bayar"
                            <?= ($edit['status'] ?? '') === 'Belum Bayar' ? 'selected' : ''; ?>>
                            Belum Bayar
                        </option>

                        <option value="Sudah Bayar"
                            <?= ($edit['status'] ?? '') === 'Sudah Bayar' ? 'selected' : ''; ?>>
                            Sudah Bayar
                        </option>
                    </select>

                <?php endif; ?>

                <button type="submit" name="simpan">
                    <?= $edit ? 'Simpan Perubahan' : 'Tambah Data'; ?>
                </button>

                <?php if ($edit): ?>
                    <a href="index.php?jenis=<?= aman($jenis); ?>">Batal</a>
                <?php endif; ?>

            </form>

            <hr>

        <?php else: ?>

            <p>
                Kamu login sebagai penyewa. Kamu dapat melihat informasi
                seluruh kos, kamar, dan fasilitas. Data penyewa serta
                pembayaran hanya menampilkan data milik akunmu.
            </p>

        <?php endif; ?>

        <h3>Daftar Data</h3>

        <table>

            <tr>
                <th>No</th>

                <?php if ($jenis === 'kos'): ?>
                    <th>Nama Kos</th>
                    <th>Alamat</th>
                    <th>Jumlah Kamar</th>
                    <th>Kamar Kosong</th>

                <?php elseif ($jenis === 'kamar'): ?>
                    <th>Nama Kos</th>
                    <th>Nomor Kamar</th>
                    <th>Harga</th>
                    <th>Status</th>

                <?php elseif ($jenis === 'fasilitas'): ?>
                    <th>Nama Kos</th>
                    <th>Nama Fasilitas</th>
                    <th>Jenis Fasilitas</th>
                    <th>Keterangan</th>

                <?php elseif ($jenis === 'penyewa'): ?>
                    <th>ID Penyewa</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Nomor HP</th>
                    <th>Nama Kos</th>
                    <th>Nomor Kamar</th>

                <?php else: ?>
                    <th>ID Pembayaran</th>
                    <th>Nama Penyewa</th>
                    <th>Jumlah</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                <?php endif; ?>

                <?php if ($isAdmin): ?>
                    <th>Aksi</th>
                <?php endif; ?>

            </tr>

            <?php if (count($dataTampil) > 0): ?>

                <?php foreach ($dataTampil as $i => $data): ?>

                    <tr>
                        <td><?= $i + 1; ?></td>

                        <?php if ($jenis === 'kos'): ?>

                            <?php
                            $jumlahKamar = 0;
                            $kamarKosong = 0;

                            foreach ($_SESSION['kamar'] as $k) {
                                if (($k['nama_kos'] ?? '') === $data['nama_kos']) {
                                    $jumlahKamar++;

                                    if (!kamarTerisi(
                                        $k['nama_kos'],
                                        $k['nomor']
                                    )) {
                                        $kamarKosong++;
                                    }
                                }
                            }
                            ?>

                            <td><?= aman($data['nama_kos']); ?></td>
                            <td><?= aman($data['alamat']); ?></td>
                            <td><?= $jumlahKamar; ?></td>
                            <td><?= $kamarKosong; ?></td>

                        <?php elseif ($jenis === 'kamar'): ?>

                            <?php
                            $terisi = kamarTerisi(
                                $data['nama_kos'] ?? '',
                                $data['nomor'] ?? ''
                            );
                            ?>

                            <td><?= aman($data['nama_kos'] ?? '-'); ?></td>
                            <td><?= aman($data['nomor'] ?? '-'); ?></td>
                            <td>Rp <?= number_format((float)($data['harga'] ?? 0), 0, ',', '.'); ?></td>
                            <td><?= $terisi ? 'Terisi' : 'Kosong'; ?></td>

                        <?php elseif ($jenis === 'fasilitas'): ?>

                            <td><?= aman($data['nama_kos'] ?? '-'); ?></td>
                            <td><?= aman($data['nama'] ?? '-'); ?></td>
                            <td><?= aman($data['jenis_fasilitas'] ?? '-'); ?></td>
                            <td><?= aman($data['keterangan'] ?? '-'); ?></td>

                        <?php elseif ($jenis === 'penyewa'): ?>

                            <td><?= aman($data['id'] ?? '-'); ?></td>
                            <td><?= aman($data['nama'] ?? '-'); ?></td>
                            <td><?= aman($data['email'] ?? '-'); ?></td>
                            <td><?= aman($data['no_hp'] ?? '-'); ?></td>
                            <td><?= aman($data['nama_kos'] ?? '-'); ?></td>
                            <td><?= aman($data['nomor_kamar'] ?? '-'); ?></td>

                        <?php else: ?>

                            <td><?= aman($data['id'] ?? '-'); ?></td>
                            <td><?= aman($data['nama'] ?? '-'); ?></td>
                            <td>Rp <?= number_format((float)($data['jumlah'] ?? 0), 0, ',', '.'); ?></td>
                            <td><?= aman($data['tanggal'] ?? '-'); ?></td>
                            <td><?= aman($data['status'] ?? '-'); ?></td>

                        <?php endif; ?>

                        <?php if ($isAdmin): ?>

                            <td>
                                <a class="edit"
                                   href="index.php?jenis=<?= aman($jenis); ?>&edit=<?= $i; ?>">
                                    Edit
                                </a>

                                |

                                <a class="hapus"
                                   href="index.php?jenis=<?= aman($jenis); ?>&hapus=<?= $i; ?>"
                                   onclick="return confirm('Yakin ingin menghapus data ini?')">
                                    Hapus
                                </a>
                            </td>

                        <?php endif; ?>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="<?= ($jenis === 'kos' ? 5 : ($jenis === 'kamar' ? 5 : ($jenis === 'fasilitas' ? 5 : ($jenis === 'penyewa' ? 7 : 6)))) + ($isAdmin ? 1 : 0); ?>">
                        Belum ada data.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

        <?php if ($jenis === 'penyewa'): ?>

    <hr>
    <h3>Riwayat Aktivitas Penyewa</h3>

    <?php foreach ($dataTampil as $p): ?>

        <h4><?= aman($p['nama']); ?></h4>

        <?php
        $riwayat = $_SESSION['riwayat_aktivitas'][$p['id']] ?? [];
        ?>

        <?php if (!empty($riwayat)): ?>
            <ul>
                <?php foreach ($riwayat as $aktivitas): ?>
                    <li><?= aman($aktivitas); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>Belum ada riwayat aktivitas.</p>
        <?php endif; ?>

    <?php endforeach; ?>

<?php endif; ?>

    </div>

<?php endif; ?>

<script>
const pilihKos = document.getElementById('nama_kos');
const pilihKamar = document.getElementById('nomor_kamar');

if (pilihKos && pilihKamar) {

    function filterKamar() {
        const namaKos = pilihKos.value;

        Array.from(pilihKamar.options).forEach(function(option, index) {
            if (index === 0) return;

            option.hidden = option.dataset.kos !== namaKos;
        });

        if (
            pilihKamar.selectedOptions.length &&
            pilihKamar.selectedOptions[0].hidden
        ) {
            pilihKamar.value = '';
        }
    }

    pilihKos.addEventListener('change', filterKamar);
    filterKamar();
}
</script>

</body>
</html>
