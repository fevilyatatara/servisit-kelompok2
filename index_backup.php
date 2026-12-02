<?php
session_start();
require_once "koneksi.php";

// Variabel login popup
$loginError = "";
$bukaPopup = false;

// Proses login admin dari popup
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["aksi"] ?? "") === "login_admin"
) {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $loginError = "Username dan password wajib diisi.";
        $bukaPopup = true;
    } else {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id_admin, username, password
             FROM admin
             WHERE username = ?"
        );

        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);

        $hasilLogin = mysqli_stmt_get_result($stmt);
        $adminLogin = mysqli_fetch_assoc($hasilLogin);

        mysqli_stmt_close($stmt);

        if (
            $adminLogin &&
            password_verify($password, $adminLogin["password"])
        ) {
            session_regenerate_id(true);

            $_SESSION["id_admin"] = $adminLogin["id_admin"];
            $_SESSION["username"] = $adminLogin["username"];

            header("Location: admin.php");
            exit;
        } else {
            $loginError = "Username atau password salah!";
            $bukaPopup = true;
        }
    }
}

// Status login admin
$adminSudahLogin = isset($_SESSION["id_admin"]);

// Ambil pengajuan servis terbaru
$sql = "SELECT
            s.id_servis,
            s.status,
            s.keluhan,
            p.jenis,
            p.merek,
            p.model,
            pl.nama
        FROM servis AS s
        INNER JOIN perangkat AS p
            ON s.id_perangkat = p.id_perangkat
        INNER JOIN pelanggan AS pl
            ON p.id_pelanggan = pl.id_pelanggan
        ORDER BY s.id_servis DESC
        LIMIT 1";

$hasil = mysqli_query($koneksi, $sql);
$tiket = $hasil ? mysqli_fetch_assoc($hasil) : null;

function e($nilai) {
    return htmlspecialchars(
        (string) $nilai,
        ENT_QUOTES,
        "UTF-8"
    );
}

$status = $tiket["status"] ?? "";

$labelStatus = [
    "diajukan" => "Diajukan",
    "diproses" => "Diproses",
    "selesai" => "Selesai",
    "dibatalkan" => "Dibatalkan"
];

$kelasStatus = [
    "diajukan" => "badge-diajukan",
    "diproses" => "badge-proses",
    "selesai" => "badge-selesai",
    "dibatalkan" => "badge-batal"
];

$nomorTiket = $tiket
    ? str_pad((string) $tiket["id_servis"], 4, "0", STR_PAD_LEFT)
    : "";
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ServisIT – Layanan Servis Komputer</title>
<meta name="description" content="Servis laptop, desktop, printer, dan monitor dengan status yang bisa dipantau dari awal sampai selesai.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>

<header class="nav">
  <a class="logo" href="#beranda"><span class="led"></span>ServisIT</a>
  <nav aria-label="Menu utama">
    <a href="#layanan">Layanan</a>
    <a href="#alur">Alur servis</a>
    <a href="#teknisi">Teknisi</a>
    <a href="#kontak" class="btn btn-small">Ajukan servis</a>


<?php if ($adminSudahLogin): ?>

    <a href="admin.php" class="admin-button">
        Dashboard Admin
    </a>

<?php else: ?>

    <button
        type="button"
        class="admin-button"
        onclick="bukaLoginPopup()">
        Admin
    </button>

<?php endif; ?>

  </nav>
</header>

<main>
<!-- HERO -->
<section class="hero" id="beranda">
  <div class="hero-text">
    <h1>Komputer rusak?<br>Pantau servisnya sampai selesai.</h1>
    <p>Serahkan laptop, desktop, printer, atau monitor Anda. Setiap perubahan status tercatat, jadi Anda selalu tahu perangkat sedang di tahap mana.</p>
    <div class="actions">
      <a href="#kontak" class="btn">Ajukan servis</a>
      <a href="#layanan" class="btn btn-ghost">Lihat estimasi biaya</a>
    </div>
  </div>

  <form action="index.php" method="GET" class="form-lacak">
    <label for="nomor_tiket">Masukkan Nomor Tiket</label>

    <input
      type="text"
      name="nomor_seri"
      maxlength="10"
      minlength="1"
      pattern="[0-9]{1,10}"
      inputmode="numeric"
      placeholder="Masukkan nomor seri (1–10 angka)"
      required
    >

    <button type="submit">Lacak Tiket</button>
  </form>

  <article class="tiket" aria-label="Informasi tiket servis terbaru">
    <?php if ($tiket): ?>
      <div class="tiket-head">
        <span>Tiket servis #<?= e($nomorTiket) ?></span>
        <span class="badge <?= e($kelasStatus[$status] ?? "badge-proses") ?>">
          <?= e($labelStatus[$status] ?? $status) ?>
        </span>
      </div>

      <dl>
        <dt>Pelanggan</dt><dd><?= e($tiket["nama"]) ?></dd>
        <dt>Perangkat</dt>
        <dd><?= e(trim($tiket["jenis"] . " " . $tiket["merek"] . " " . ($tiket["model"] ?? ""))) ?></dd>
        <dt>Keluhan</dt><dd><?= e($tiket["keluhan"]) ?></dd>
      </dl>

      <?php else: ?>
    <div class="tiket-head">
        <span>Informasi tiket servis</span>
        <span class="badge badge-diajukan">Tidak ditemukan</span>
    </div>

    <?php if (!empty($nomorInput)): ?>
        <p class="status-info status-batal">
            Maaf, tiket dengan nomor
            <strong>#<?= e(str_pad($nomorInput, 4, "0", STR_PAD_LEFT)) ?></strong>
            tidak ditemukan.
        </p>
        <p>Periksa kembali nomor tiket yang kamu masukkan.</p>
    <?php else: ?>
        <p>Masukkan nomor tiket untuk melihat informasi dan status servis.</p>
    <?php endif; ?>
<?php endif; ?>
  </article>
</section>

<!-- LAYANAN -->
<section class="section" id="layanan">
  <div class="section-head">
    <h2>Jenis kerusakan dan estimasi biaya</h2>
    <p>Estimasi awal berdasarkan katalog kami. Biaya akhir ditentukan setelah teknisi mendiagnosa perangkat.</p>
  </div>

  <div class="tabs">
    <input type="radio" name="kat" id="k-semua" checked>
    <input type="radio" name="kat" id="k-hardware">
    <input type="radio" name="kat" id="k-software">
    <input type="radio" name="kat" id="k-jaringan">
    <div class="tab-labels">
      <label for="k-semua">Semua</label>
      <label for="k-hardware">Hardware</label>
      <label for="k-software">Software</label>
      <label for="k-jaringan">Jaringan</label>
    </div>

    <ul class="katalog">
      <li data-k="hardware"><div><h3>Kerusakan keyboard</h3><p>Tombol tidak responsif atau rusak fisik.</p></div><b>Rp250.000</b></li>
      <li data-k="hardware"><div><h3>Kerusakan hard disk</h3><p>Bad sector atau bunyi klik berlebihan.</p></div><b>Rp500.000</b></li>
      <li data-k="hardware"><div><h3>Layar retak</h3><p>LCD pecah atau muncul garis di layar.</p></div><b>Rp1.500.000</b></li>
      <li data-k="hardware"><div><h3>Overheating</h3><p>Suhu CPU tinggi, pasta perlu diganti.</p></div><b>Rp200.000</b></li>
      <li data-k="software"><div><h3>Sistem operasi crash</h3><p>Blue screen atau boot loop.</p></div><b>Rp200.000</b></li>
      <li data-k="software"><div><h3>Virus atau malware</h3><p>Sistem terinfeksi, perlu instal ulang.</p></div><b>Rp150.000</b></li>
      <li data-k="software"><div><h3>Aplikasi tidak berjalan</h3><p>Crash saat dibuka atau dependency hilang.</p></div><b>Rp100.000</b></li>
      <li data-k="jaringan"><div><h3>WiFi tidak terdeteksi</h3><p>Driver bermasalah atau kartu WiFi rusak.</p></div><b>Rp175.000</b></li>
      <li data-k="jaringan"><div><h3>Lambat saat browsing</h3><p>Pemeriksaan DNS dan kabel jaringan.</p></div><b>Rp100.000</b></li>
      <li data-k="jaringan"><div><h3>Tidak bisa print lewat jaringan</h3><p>Konfigurasi IP printer salah.</p></div><b>Rp125.000</b></li>
    </ul>
  </div>
</section>

<!-- ALUR -->
<section class="section section-dark" id="alur">
  <div class="section-head">
    <h2>Empat status, selalu tercatat</h2>
    <p>Setiap perubahan status disimpan beserta waktu dan nama yang mengubahnya.</p>
  </div>
  <ol class="alur">
    <li><span class="dot d-ajukan"></span><h3>Diajukan</h3><p>Keluhan masuk dan perangkat diterima. Teknisi belum tentu ditugaskan.</p></li>
    <li><span class="dot d-proses"></span><h3>Diproses</h3><p>Teknisi mendiagnosa dan memperbaiki. Estimasi biaya diperbarui.</p></li>
    <li><span class="dot d-selesai"></span><h3>Selesai</h3><p>Perangkat siap diambil. Status ini tidak bisa dibatalkan.</p></li>
    <li><span class="dot d-batal"></span><h3>Dibatalkan</h3><p>Servis dihentikan atas permintaan. Riwayatnya tetap tersimpan.</p></li>
  </ol>
</section>

<!-- TEKNISI -->
<section class="section" id="teknisi">
  <div class="section-head">
    <h2>Teknisi kami</h2>
    <p>Setiap servis ditangani teknisi sesuai bidangnya.</p>
  </div>
  <div class="tim">
    <article><span class="avatar">RH</span><h3>Fevilya Tatara</h3><p>Hardware</p><span class="badge badge-aktif">aktif</span></article>
    <article><span class="avatar">JS</span><h3>Joko Susilo</h3><p>Software</p><span class="badge badge-aktif">aktif</span></article>
    <article><span class="avatar">MS</span><h3>Maya Sari</h3><p>Jaringan</p><span class="badge badge-aktif">aktif</span></article>
    <article><span class="avatar">SW</span><h3>Sri Wahyuni</h3><p>Software</p><span class="badge badge-aktif">aktif</span></article>
  </div>
</section>

<!-- KONTAK -->
<section class="section kontak" id="kontak">
  <div class="section-head">
    <h2>Ajukan servis</h2>
    <p>Isi data berikut. Kami akan menghubungi Anda untuk mengatur pengantaran perangkat.</p>
  </div>
  <form action="simpan.php" method="post">
    <label>Nama
        <input type="text" name="nama" required>
    </label>
    <label>No. Telepon
        <input type="tel" name="no_telepon" required>
    </label>
    <label>Email
        <input type="email" name="email" required>
    </label>
    <label>Alamat
        <textarea name="alamat" rows="2"></textarea>
    </label>
    <label>Jenis Perangkat
        <select name="jenis" required>
            <option value="Laptop">Laptop</option>
            <option value="Desktop">Desktop</option>
            <option value="Printer">Printer</option>
            <option value="Monitor">Monitor</option>
        </select>
    </label>
    <label>Merek
        <input type="text" name="merek"
               placeholder="Contoh: Asus" required>
    </label>
    <label>Model
        <input type="text" name="model"
               placeholder="Contoh: X441U">
    </label>
    <label>Nomor Seri
        <input type="text" name="nomor_seri" required>
    </label>
    <label class="full">Keluhan
        <textarea name="keluhan" rows="4" required></textarea>
    </label>
    <button type="submit" class="btn full">
        Kirim Pengajuan
    </button>
  </form>
</section>
</main>

<footer>
  <span class="logo"><span class="led"></span>ServisIT</span>
  <p>Aplikasi pengelolaan layanan servis komputer. Jam layanan Senin–Sabtu, 09.00–17.00.</p>
</footer>

<!-- POPUP LOGIN ADMIN -->

<style>
/* POPUP LOGIN ADMIN */
#loginPopup {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 99999;
    background: rgba(0, 0, 0, 0.75);
    align-items: center;
    justify-content: center;
    padding: 20px;
    box-sizing: border-box;
}

#loginPopup.aktif {
    display: flex;
}

#loginPopup .popup-box {
    position: relative;
    width: 100%;
    max-width: 420px;
    padding: 35px;
    background: #ffffff;
    color: #1f2937;
    border-radius: 18px;
    box-shadow: 0 15px 50px rgba(0, 0, 0, 0.3);
    box-sizing: border-box;
    animation: popupMasuk 0.25s ease;
}

@keyframes popupMasuk {
    from {
        opacity: 0;
        transform: translateY(-15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

#loginPopup h2 {
    margin: 0 0 10px;
    font-size: 26px;
}

#loginPopup .popup-deskripsi {
    color: #6b7280;
    margin-bottom: 25px;
}

#loginPopup .popup-close {
    position: absolute;
    top: 12px;
    right: 17px;
    border: none;
    background: transparent;
    font-size: 30px;
    color: #6b7280;
    cursor: pointer;
}

#loginPopup .popup-form {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

#loginPopup label {
    font-weight: 600;
    font-size: 14px;
}

#loginPopup input {
    width: 100%;
    padding: 13px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
    box-sizing: border-box;
}

#loginPopup input:focus {
    outline: none;
    border-color: #2563eb;
}

#loginPopup .popup-submit {
    margin-top: 10px;
    padding: 13px;
    border: none;
    border-radius: 8px;
    background: #2563eb;
    color: white;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
}

#loginPopup .popup-submit:hover {
    background: #1d4ed8;
}

#loginPopup .login-error {
    padding: 12px;
    background: #fee2e2;
    color: #b91c1c;
    border-radius: 8px;
    font-size: 14px;
}
</style>

<!-- POPUP LOGIN ADMIN -->
<div
    id="loginPopup"
    class="<?= $bukaPopup ? 'aktif' : '' ?>"
>
    <div class="popup-box">

        <button
            type="button"
            class="popup-close"
            onclick="tutupLoginPopup()"
            aria-label="Tutup popup"
        >
            &times;
        </button>

        <h2>Login Admin</h2>

        <p class="popup-deskripsi">
            Masuk untuk mengelola pengajuan servis ServisIT.
        </p>

        <?php if ($loginError !== ""): ?>
            <div class="login-error">
                <?= e($loginError) ?>
            </div>
        <?php endif; ?>

        <form
            action="index.php"
            method="POST"
            class="popup-form"
        >

            <input
                type="hidden"
                name="aksi"
                value="login_admin"
            >

            <label for="popupUsername">Username</label>

            <input
                type="text"
                id="popupUsername"
                name="username"
                placeholder="Masukkan username"
                autocomplete="username"
                required
            >

            <label for="popupPassword">Password</label>

            <input
                type="password"
                id="popupPassword"
                name="password"
                placeholder="Masukkan password"
                autocomplete="current-password"
                required
            >

            <button type="submit" class="popup-submit">
                Login
            </button>

        </form>
    </div>
</div>

<script>
function bukaLoginPopup() {
    const popup = document.getElementById("loginPopup");

    if (popup) {
        popup.classList.add("aktif");
    }
}

function tutupLoginPopup() {
    const popup = document.getElementById("loginPopup");

    if (popup) {
        popup.classList.remove("aktif");
    }
}

// Tutup popup ketika area luar diklik
document.getElementById("loginPopup").addEventListener(
    "click",
    function(event) {
        if (event.target === this) {
            tutupLoginPopup();
        }
    }
);

// Tutup popup dengan tombol Escape
document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        tutupLoginPopup();
    }
});
</script>

</body>
</html>
