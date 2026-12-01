<?php
session_start();

//  1. Class Authentication 
class Auth {
    private $akun = [
        'mhs'   => ['pass' => '1234', 'nama' => '', 'role' => 'mahasiswa'],
        'admin' => ['pass' => 'admin123', 'nama' => '', 'role' => 'admin'],
    ];

    public function login($user, $pass) {
        if (isset($this->akun[$user]) && $this->akun[$user]['pass'] === $pass) {
            $_SESSION['login_user'] = $user;
            $_SESSION['nama_user'] = $this->akun[$user]['nama'];
            $_SESSION['role'] = $this->akun[$user]['role'];
            return true;
        }
        return false;
    }

    public function logout() {
        unset($_SESSION['login_user']);
        unset($_SESSION['nama_user']);
        unset($_SESSION['role']);
    }

    public function cekLogin() {
        return isset($_SESSION['login_user']);
    }

    public function user() {
        return $_SESSION['login_user'] ?? '';
    }

    public function nama() {
        return $_SESSION['nama_user'] ?? '';
    }

    public function role() {
        return $_SESSION['role'] ?? 'guest';
    }
}

//  2. Class Authorization Access 
class Authorization {
    private $role;

    public function __construct($role) {
        $this->role = $role;
    }

    public function bolehKelola() {
        return $this->role === 'admin';
    }

    public function bolehUbahStatus() {
        return $this->role === 'mahasiswa' || $this->role === 'admin';
    }

    public function bolehHapus() {
        return $this->role === 'admin';
    }
}


class Tugas {
    protected $matkul;
    protected $judul;
    private $selesai = false;

    public function __construct($matkul, $judul) {
        $this->matkul = $matkul;
        $this->judul = $judul;
    }

    public function getMatkul() { return $this->matkul; }
    public function getJudul() { return $this->judul; }
    public function isSelesai() { return $this->selesai; }

    public function ubah($matkul, $judul) {
        $this->matkul = $matkul;
        $this->judul = $judul;
    }

    public function tandaiSelesai() {
        $this->selesai = !$this->selesai;
    }

    public function info() {
        $status = $this->selesai ? "Selesai" : "Belum";
        return $this->matkul . " - " . $this->judul . " (" . $status . ")";
    }
}

class TugasKelompok extends Tugas {
    private $anggota;

    public function __construct($matkul, $judul, $anggota) {
        parent::__construct($matkul, $judul);
        $this->anggota = $anggota;
    }

    public function getAnggota() {
        return $this->anggota;
    }

    public function ubahAnggota($anggota) {
        $this->anggota = $anggota;
    }

    public function info() {
        $status = $this->isSelesai() ? "Selesai" : "Belum";
        return $this->matkul . " - " . $this->judul . " [Tim: " . $this->anggota . "] (" . $status . ")";
    }
}

class DaftarTugas {
    private $data = [];

    public function __construct() {
        if (!isset($_SESSION['tugas'])) {
            $_SESSION['tugas'] = [
                new Tugas("PBO", "Latihan Class"),
                new TugasKelompok("Statistika", "Survei Kos", "keenan, kinan")
            ];
        }
        $this->data = &$_SESSION['tugas'];
    }

    public static function totalSelesai($list) {
        $jml = 0;
        foreach ($list as $t) {
            if ($t->isSelesai()) $jml++;
        }
        return $jml;
    }

    public function tambah($t) { $this->data[] = $t; }
    public function semua() { return $this->data; }

    public function edit($i, $matkul, $judul, $anggota = "") {
        if (!isset($this->data[$i])) return;
        $this->data[$i]->ubah($matkul, $judul);
        if ($this->data[$i] instanceof TugasKelompok && $anggota != "") {
            $this->data[$i]->ubahAnggota($anggota);
        }
    }

    public function gantiStatus($i) {
        if (isset($this->data[$i])) $this->data[$i]->tandaiSelesai();
    }

    public function hapus($i) {
        if (isset($this->data[$i])) {
            unset($this->data[$i]);
            $this->data = array_values($this->data);
        }
    }
}

$auth = new Auth();
$pesan = "";

if (isset($_POST['aksi']) && $_POST['aksi'] == 'login') {
    if (!$auth->login($_POST['username'] ?? '', $_POST['password'] ?? '')) {
        $pesan = "Username atau password salah.";
    }
} elseif (isset($_POST['aksi']) && $_POST['aksi'] == 'logout') {
    $auth->logout();
}

$otorisasi = new Authorization($auth->role());
$daftar = new DaftarTugas();

$aksi = $_POST['aksi'] ?? '';
$i = $_POST['i'] ?? -1;

if ($auth->cekLogin()) {
    if ($aksi == 'tambah' && $otorisasi->bolehKelola()) {
        $matkul = $_POST['matkul'] ?? '';
        $judul = $_POST['judul'] ?? '';
        $anggota = $_POST['anggota'] ?? '';

        if ($matkul != '' && $judul != '') {
            if ($anggota != '') {
                $daftar->tambah(new TugasKelompok($matkul, $judul, $anggota));
            } else {
                $daftar->tambah(new Tugas($matkul, $judul));
            }
        }
    } elseif ($aksi == 'edit' && $i >= 0 && $otorisasi->bolehKelola()) {
        $daftar->edit($i, $_POST['matkul'] ?? '', $_POST['judul'] ?? '', $_POST['anggota'] ?? '');
    } elseif ($aksi == 'status' && $i >= 0 && $otorisasi->bolehUbahStatus()) {
        $daftar->gantiStatus($i);
    } elseif ($aksi == 'hapus' && $i >= 0 && $otorisasi->bolehHapus()) {
        $daftar->hapus($i);
    }
}

$list = $daftar->semua();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Tugas Kuliah </title>
   // 3. CSS Native 
    <style>
        body {
            font-family: Arial, sans-serif;background: #f4f6f9; margin: 0; padding: 24px;color: #222;
        }
        .container {
            max-width: 960px;margin: 0 auto;background: #fff;padding: 20px 24px;border-radius: 8px;box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .topbar {
            display: flex;justify-content: space-between;align-items: center;border-bottom: 1px solid #e5e7eb;padding-bottom: 12px; margin-bottom: 18px;gap: 12px;flex-wrap: wrap;
        }
        .badge {
            display: inline-block;padding: 3px 8px;border-radius: 4px; font-size: 12px; background: #e0e7ff; color: #1e3a8a; font-weight: bold;
        }
        .error {
            background: #fee2e2; color: #991b1b; padding: 10px 12px;  border-radius: 6px;  margin-bottom: 14px;
        }
        .login-box, .form-tambah {
            display: flex; gap: 8px;  flex-wrap: wrap; margin-bottom: 16px;
        }
        input[type="text"], input[type="password"] {
            padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 5px;  font-size: 14px;
        }
        button {
            padding: 7px 12px;  border: none;  border-radius: 5px;  background: #2563eb; color: #fff; cursor: pointer; font-size: 13px;
        }
        button:hover {
            background: #1d4ed8;
        }
        button.btn-danger {
            background: #dc2626;
        }
        button.btn-danger:hover {
            background: #b91c1c;
        }
        button.btn-secondary {
            background: #475569;
        }
        table {
            width: 100%; border-collapse: collapse; margin-top: 10px;
        }
        th, td {
            border: 1px solid #e2e8f0; padding: 9px 10px;  text-align: left;  vertical-align: top;
        }
        th {
            background: #f8fafc;
        }
        .inline-form {
            display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 6px;
        }
        .hint {
            font-size: 13px; color: #64748b;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="topbar">
        <div>
            <h2 style="margin:0;">Cek Tugas Kuliah</h2>
            <p class="hint" style="margin:4px 0 0;">Selesai: <strong><?= DaftarTugas::totalSelesai($list) ?></strong> / <?= count($list) ?></p>
        </div>

        <?php if ($auth->cekLogin()): ?>
            <div>
                <span>Login sebagai <strong><?= htmlspecialchars($auth->nama()) ?></strong></span>
                <span class="badge"><?= htmlspecialchars($auth->role()) ?></span>
                <form method="POST" style="display:inline; margin-left:8px;">
                    <input type="hidden" name="aksi" value="logout">
                    <button type="submit" class="btn-secondary">Logout</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($pesan != ""): ?>
        <div class="error"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <?php if (!$auth->cekLogin()): ?>
        <h3>Login</h3>
        <form method="POST" class="login-box">
            <input type="hidden" name="aksi" value="login">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Masuk</button>
        </form>
        <p class="hint">(Akun uji coba: mahasiswa hanya bisa melihat & ubah status , admin mengelola penuh).</p>
    <?php else: ?>
        <?php if ($otorisasi->bolehKelola()): ?>
            <form method="POST" class="form-tambah">
                <input type="hidden" name="aksi" value="tambah">
                <input type="text" name="matkul" placeholder="Matkul" required>
                <input type="text" name="judul" placeholder="Judul" required>
                <input type="text" name="anggota" placeholder="Anggota (kosongkan jika individu)">
                <button type="submit">Tambah</button>
            </form>
        <?php endif; ?>

        <table>
            <tr>
                <th>No</th>
                <th>Tugas</th>
                <?php if ($otorisasi->bolehKelola()): ?>
                    <th>Ubah Judul/Matkul</th>
                <?php endif; ?>
                <?php if ($otorisasi->bolehUbahStatus() || $otorisasi->bolehHapus()): ?>
                    <th>Aksi</th>
                <?php endif; ?>
            </tr>
            <?php foreach ($list as $i => $t): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($t->info()) ?></td>
                <?php if ($otorisasi->bolehKelola()): ?>
                <td>
                    <form method="POST" class="inline-form">
                        <input type="hidden" name="aksi" value="edit">
                        <input type="hidden" name="i" value="<?= $i ?>">
                        <input type="text" name="matkul" value="<?= htmlspecialchars($t->getMatkul()) ?>">
                        <input type="text" name="judul" value="<?= htmlspecialchars($t->getJudul()) ?>">
                        <?php if ($t instanceof TugasKelompok): ?>
                            <input type="text" name="anggota" placeholder="Anggota baru">
                        <?php endif; ?>
                        <button type="submit">Simpan</button>
                    </form>
                </td>
                <?php endif; ?>
                <?php if ($otorisasi->bolehUbahStatus() || $otorisasi->bolehHapus()): ?>
                <td>
                    <?php if ($otorisasi->bolehUbahStatus()): ?>
                    <form method="POST" class="inline-form">
                        <input type="hidden" name="aksi" value="status">
                        <input type="hidden" name="i" value="<?= $i ?>">
                        <button type="submit" class="btn-secondary">Status</button>
                    </form>
                    <?php endif; ?>

                    <?php if ($otorisasi->bolehHapus()): ?>
                    <form method="POST" class="inline-form">
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="i" value="<?= $i ?>">
                        <button type="submit" class="btn-danger">Hapus</button>
                    </form>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>
</body>
</html>