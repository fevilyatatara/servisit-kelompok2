<?php
session_start();
require_once "koneksi.php";

// Variabel login popup
$loginError = "";
$bukaPopup = false;

// Fungsi keamanan output
function e($nilai) {
    return htmlspecialchars((string) $nilai, ENT_QUOTES, "UTF-8");
}

// Proses login admin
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

        if ($stmt) {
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
            }
        }

        $loginError = "Username atau password salah!";
        $bukaPopup = true;
    }
}

// Status login admin
$adminSudahLogin = isset($_SESSION["id_admin"]);

// Status dan kelas tampilan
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

// Mengambil nomor tiket dari formulir pelacakan
$nomorInput = trim($_GET["nomor_tiket"] ?? "");

// Query dasar informasi tiket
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
            ON p.id_pelanggan = pl.id_pelanggan";

// Jika pengguna mencari tiket tertentu
if ($nomorInput !== "") {
    $idCari = preg_replace("/^0+/", "", $nomorInput);
    $idCari = $idCari === "" ? "0" : $idCari;

    if (ctype_digit($idCari)) {
        $stmt = mysqli_prepare(
            $koneksi,
            $sql . " WHERE s.id_servis = ? LIMIT 1"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $idCari);
            mysqli_stmt_execute($stmt);

            $hasil = mysqli_stmt_get_result($stmt);
            $tiket = mysqli_fetch_assoc($hasil);

            mysqli_stmt_close($stmt);
        } else {
            $tiket = null;
        }
    } else {
        $tiket = null;
    }
} else {
    // Jika belum mencari, tampilkan tiket terbaru
    $hasil = mysqli_query(
        $koneksi,
        $sql . " ORDER BY s.id_servis DESC LIMIT 1"
    );

    $tiket = $hasil ? mysqli_fetch_assoc($hasil) : null;
}

// Nomor tiket dengan format empat digit
$nomorTiket = $tiket
    ? str_pad((string) $tiket["id_servis"], 4, "0", STR_PAD_LEFT)
    : "";

$status = $tiket["status"] ?? "";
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
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
  <div class="container topbar-inner">
    <div class="topbar-info">
      <span><i class="fa-solid fa-location-dot"></i> Layanan servis komputer se-Jabodetabek</span>
      <span><i class="fa-regular fa-clock"></i> Senin–Sabtu, 09.00–17.00</span>
    </div>
    <span class="badge-glow"><i class="fa-solid fa-circle-check"></i> 4 Teknisi Aktif Siap Membantu</span>
  </div>
</div>

<!-- NAVBAR -->
<header class="navbar" id="navbar">
  <div class="container navbar-inner">
    <a class="logo" href="#beranda">
      <span class="logo-icon"><i class="fa-solid fa-screwdriver-wrench"></i></span>
      <span>
        <span class="logo-text">Servis<span>IT</span></span>
        <span class="logo-subtitle">Servis Komputer Profesional</span>
      </span>
    </a>

    <nav class="nav-menu" id="navMenu" aria-label="Menu utama">
      <a href="#beranda" class="nav-link">Beranda</a>
      <a href="#layanan" class="nav-link">Layanan</a>
      <a href="#alur" class="nav-link">Alur Servis</a>
      <a href="#teknisi" class="nav-link">Teknisi</a>
      <a href="#kontak" class="nav-link">Ajukan Servis</a>

<?php if ($adminSudahLogin): ?>
      <a href="admin.php" class="nav-link nav-link-admin">
        <i class="fa-solid fa-gauge-high"></i> Dashboard Admin
      </a>
<?php else: ?>
      <button type="button" class="nav-link nav-link-admin" onclick="bukaLoginPopup()">
        <i class="fa-solid fa-user-shield"></i> Admin
      </button>
<?php endif; ?>
    </nav>

    <div class="nav-actions">
      <a href="#kontak" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-wrench"></i> Ajukan Servis
      </a>
      <button type="button" class="mobile-toggle" id="mobileToggle" aria-label="Buka menu">
        <i class="fa-solid fa-bars"></i>
      </button>
    </div>
  </div>
</header>

<main>

<!-- HERO -->
<section class="hero" id="beranda">
  <div class="container hero-grid">
    <div class="hero-content">
      <div class="hero-tag">
        <i class="fa-solid fa-award"></i> Servis Komputer dengan Status Transparan
      </div>
      <h1 class="hero-title">
        Komputer Rusak?<br>
        <span class="accent-word">Pantau Servisnya Sampai Selesai</span>
      </h1>
      <p class="hero-desc">
        Serahkan laptop, desktop, printer, atau monitor Anda. Setiap perubahan status
        tercatat beserta waktu dan nama teknisi, jadi Anda selalu tahu perangkat
        sedang di tahap mana — dari diajukan hingga selesai.
      </p>

      <div class="hero-highlights">
        <div class="highlight-item">
          <i class="fa-solid fa-laptop"></i>
          <div class="highlight-text">
            <strong>Laptop &amp; Desktop</strong>
            <span>Hardware &amp; Software</span>
          </div>
        </div>
        <div class="highlight-item">
          <i class="fa-solid fa-print"></i>
          <div class="highlight-text">
            <strong>Printer &amp; Monitor</strong>
            <span>Semua merek</span>
          </div>
        </div>
        <div class="highlight-item">
          <i class="fa-solid fa-clipboard-check"></i>
          <div class="highlight-text">
            <strong>Status Real-time</strong>
            <span>Lacak lewat nomor tiket</span>
          </div>
        </div>
      </div>

      <div class="hero-cta">
        <a href="#kontak" class="btn btn-accent btn-lg">
          <i class="fa-solid fa-paper-plane"></i> Ajukan Servis Sekarang
        </a>
        <a href="#layanan" class="btn btn-outline btn-lg">
          <i class="fa-solid fa-tag"></i> Lihat Estimasi Biaya
        </a>
      </div>
    </div>

    <!-- TRACKING CARD -->
    <div class="hero-card">
      <div class="hero-card-top">
        <h3><i class="fa-solid fa-magnifying-glass"></i> Lacak Tiket Servis</h3>
        <p>Masukkan nomor tiket untuk memantau status perangkat Anda</p>
      </div>
      <div class="hero-card-body">
        <form action="index.php" method="GET" class="tracking-form">
          <div class="calc-group">
            <label for="nomor_tiket"><i class="fa-solid fa-ticket"></i> Nomor Tiket</label>
            <input
                type="text"
                id="nomor_tiket"
                name="nomor_tiket"
                maxlength="10"
                minlength="1"
                pattern="[0-9]{1,10}"
                inputmode="numeric"
                placeholder="Contoh: 0001"
                value="<?= e($nomorInput) ?>"
                required
                class="calc-input"
            >
          </div>
          <button type="submit" class="btn btn-primary w-full">
            <i class="fa-solid fa-magnifying-glass-chart"></i> Lacak Tiket
          </button>
        </form>

        <article class="tiket <?= $tiket ? 'tiket-found' : 'tiket-empty' ?>" aria-label="Informasi tiket servis terbaru">
          <?php if ($tiket): ?>
            <div class="tiket-head">
              <span><i class="fa-solid fa-receipt"></i> Tiket #<?= e($nomorTiket) ?></span>
              <span class="badge <?= e($kelasStatus[$status] ?? "badge-proses") ?>">
                <?= e($labelStatus[$status] ?? $status) ?>
              </span>
            </div>
            <dl>
              <dt><i class="fa-solid fa-user"></i> Pelanggan</dt>
              <dd><?= e($tiket["nama"]) ?></dd>
              <dt><i class="fa-solid fa-microchip"></i> Perangkat</dt>
              <dd><?= e(trim($tiket["jenis"] . " " . $tiket["merek"] . " " . ($tiket["model"] ?? ""))) ?></dd>
              <dt><i class="fa-solid fa-comment-dots"></i> Keluhan</dt>
              <dd><?= e($tiket["keluhan"]) ?></dd>
            </dl>
          <?php else: ?>
            <div class="tiket-head">
              <span><i class="fa-solid fa-receipt"></i> Informasi Tiket</span>
              <span class="badge badge-diajukan">Tidak Ditemukan</span>
            </div>
            <?php if (!empty($nomorInput)): ?>
              <p class="status-info status-batal">
                <i class="fa-solid fa-circle-exclamation"></i>
                Maaf, tiket dengan nomor
                <strong>#<?= e(str_pad($nomorInput, 4, "0", STR_PAD_LEFT)) ?></strong>
                tidak ditemukan.
              </p>
              <p class="tiket-note">Periksa kembali nomor tiket yang kamu masukkan.</p>
            <?php else: ?>
              <p class="tiket-note">
                <i class="fa-solid fa-circle-info"></i>
                Masukkan nomor tiket untuk melihat informasi dan status servis.
              </p>
            <?php endif; ?>
          <?php endif; ?>
        </article>
      </div>
    </div>
  </div>
</section>

<!-- LAYANAN -->
<section class="section" id="layanan">
  <div class="container">
    <div class="section-header">
      <span class="section-label"><i class="fa-solid fa-screwdriver-wrench"></i> Katalog Servis</span>
      <h2 class="section-title">Jenis Kerusakan &amp; Estimasi Biaya</h2>
      <p class="section-desc">Estimasi awal berdasarkan katalog kami. Biaya akhir ditentukan setelah teknisi mendiagnosa perangkat secara langsung.</p>
    </div>

    <div class="tabs">
      <input type="radio" name="kat" id="k-semua" checked>
      <input type="radio" name="kat" id="k-hardware">
      <input type="radio" name="kat" id="k-software">
      <input type="radio" name="kat" id="k-jaringan">
      <div class="tab-labels">
        <label for="k-semua"><i class="fa-solid fa-layer-group"></i> Semua</label>
        <label for="k-hardware"><i class="fa-solid fa-microchip"></i> Hardware</label>
        <label for="k-software"><i class="fa-solid fa-code"></i> Software</label>
        <label for="k-jaringan"><i class="fa-solid fa-wifi"></i> Jaringan</label>
      </div>

      <div class="packages-grid">
        <article class="package-card" data-k="hardware">
          <div class="package-icon"><i class="fa-solid fa-keyboard"></i></div>
          <h3 class="package-name">Kerusakan Keyboard</h3>
          <p class="package-ideal">Tombol tidak responsif atau rusak fisik.</p>
          <div class="package-price">
            <span class="currency">Estimasi mulai dari</span>
            <span class="amount">Rp250.000</span>
          </div>
          <ul class="package-specs">
            <li><i class="fa-solid fa-circle-check"></i> Pembersihan &amp; penggantian tombol</li>
            <li><i class="fa-solid fa-circle-check"></i> Cek koneksi flex keyboard</li>
            <li><i class="fa-solid fa-circle-check"></i> Garansi servis 7 hari</li>
          </ul>
        </article>

        <article class="package-card" data-k="hardware">
          <div class="package-icon"><i class="fa-solid fa-hard-drive"></i></div>
          <h3 class="package-name">Kerusakan Hard Disk</h3>
          <p class="package-ideal">Bad sector atau bunyi klik berlebihan.</p>
          <div class="package-price">
            <span class="currency">Estimasi mulai dari</span>
            <span class="amount">Rp500.000</span>
          </div>
          <ul class="package-specs">
            <li><i class="fa-solid fa-circle-check"></i> Diagnosa bad sector menyeluruh</li>
            <li><i class="fa-solid fa-circle-check"></i> Backup data sebelum perbaikan</li>
            <li><i class="fa-solid fa-circle-check"></i> Opsi migrasi ke SSD</li>
          </ul>
        </article>

        <article class="package-card popular" data-k="hardware">
          <span class="popular-badge">Paling Sering</span>
          <div class="package-icon"><i class="fa-solid fa-display"></i></div>
          <h3 class="package-name">Layar Retak</h3>
          <p class="package-ideal">LCD pecah atau muncul garis di layar.</p>
          <div class="package-price">
            <span class="currency">Estimasi mulai dari</span>
            <span class="amount">Rp1.500.000</span>
          </div>
          <ul class="package-specs">
            <li><i class="fa-solid fa-circle-check"></i> Penggantian panel LCD/LED</li>
            <li><i class="fa-solid fa-circle-check"></i> Cek kabel flex &amp; inverter</li>
            <li><i class="fa-solid fa-circle-check"></i> Garansi panel 30 hari</li>
          </ul>
        </article>

        <article class="package-card" data-k="hardware">
          <div class="package-icon"><i class="fa-solid fa-temperature-high"></i></div>
          <h3 class="package-name">Overheating</h3>
          <p class="package-ideal">Suhu CPU tinggi, pasta perlu diganti.</p>
          <div class="package-price">
            <span class="currency">Estimasi mulai dari</span>
            <span class="amount">Rp200.000</span>
          </div>
          <ul class="package-specs">
            <li><i class="fa-solid fa-circle-check"></i> Penggantian thermal paste</li>
            <li><i class="fa-solid fa-circle-check"></i> Pembersihan heatsink &amp; fan</li>
            <li><i class="fa-solid fa-circle-check"></i> Tes suhu beban penuh</li>
          </ul>
        </article>

        <article class="package-card" data-k="software">
          <div class="package-icon"><i class="fa-solid fa-window-restore"></i></div>
          <h3 class="package-name">Sistem Operasi Crash</h3>
          <p class="package-ideal">Blue screen atau boot loop.</p>
          <div class="package-price">
            <span class="currency">Estimasi mulai dari</span>
            <span class="amount">Rp200.000</span>
          </div>
          <ul class="package-specs">
            <li><i class="fa-solid fa-circle-check"></i> Diagnosa blue screen code</li>
            <li><i class="fa-solid fa-circle-check"></i> Repair atau reinstall OS</li>
            <li><i class="fa-solid fa-circle-check"></i> Install driver dasar</li>
          </ul>
        </article>

        <article class="package-card" data-k="software">
          <div class="package-icon"><i class="fa-solid fa-shield-virus"></i></div>
          <h3 class="package-name">Virus atau Malware</h3>
          <p class="package-ideal">Sistem terinfeksi, perlu instal ulang.</p>
          <div class="package-price">
            <span class="currency">Estimasi mulai dari</span>
            <span class="amount">Rp150.000</span>
          </div>
          <ul class="package-specs">
            <li><i class="fa-solid fa-circle-check"></i> Scan malware menyeluruh</li>
            <li><i class="fa-solid fa-circle-check"></i> Instal ulang jika perlu</li>
            <li><i class="fa-solid fa-circle-check"></i> Install antivirus dasar</li>
          </ul>
        </article>

        <article class="package-card" data-k="software">
          <div class="package-icon"><i class="fa-solid fa-bug"></i></div>
          <h3 class="package-name">Aplikasi Tidak Berjalan</h3>
          <p class="package-ideal">Crash saat dibuka atau dependency hilang.</p>
          <div class="package-price">
            <span class="currency">Estimasi mulai dari</span>
            <span class="amount">Rp100.000</span>
          </div>
          <ul class="package-specs">
            <li><i class="fa-solid fa-circle-check"></i> Cek dependency &amp; runtime</li>
            <li><i class="fa-solid fa-circle-check"></i> Reinstall aplikasi bermasalah</li>
            <li><i class="fa-solid fa-circle-check"></i> Kompatibilitas OS</li>
          </ul>
        </article>

        <article class="package-card" data-k="jaringan">
          <div class="package-icon"><i class="fa-solid fa-wifi"></i></div>
          <h3 class="package-name">WiFi Tidak Terdeteksi</h3>
          <p class="package-ideal">Driver bermasalah atau kartu WiFi rusak.</p>
          <div class="package-price">
            <span class="currency">Estimasi mulai dari</span>
            <span class="amount">Rp175.000</span>
          </div>
          <ul class="package-specs">
            <li><i class="fa-solid fa-circle-check"></i> Cek driver kartu WiFi</li>
            <li><i class="fa-solid fa-circle-check"></i> Tes hardware WiFi module</li>
            <li><i class="fa-solid fa-circle-check"></i> Opsi ganti kartu WiFi</li>
          </ul>
        </article>

        <article class="package-card" data-k="jaringan">
          <div class="package-icon"><i class="fa-solid fa-gauge-simple-high"></i></div>
          <h3 class="package-name">Lambat Saat Browsing</h3>
          <p class="package-ideal">Pemeriksaan DNS dan kabel jaringan.</p>
          <div class="package-price">
            <span class="currency">Estimasi mulai dari</span>
            <span class="amount">Rp100.000</span>
          </div>
          <ul class="package-specs">
            <li><i class="fa-solid fa-circle-check"></i> Optimasi DNS &amp; cache</li>
            <li><i class="fa-solid fa-circle-check"></i> Tes kabel &amp; port LAN</li>
            <li><i class="fa-solid fa-circle-check"></i> Cek penggunaan bandwidth</li>
          </ul>
        </article>

        <article class="package-card" data-k="jaringan">
          <div class="package-icon"><i class="fa-solid fa-print"></i></div>
          <h3 class="package-name">Print Lewat Jaringan Bermasalah</h3>
          <p class="package-ideal">Konfigurasi IP printer salah.</p>
          <div class="package-price">
            <span class="currency">Estimasi mulai dari</span>
            <span class="amount">Rp125.000</span>
          </div>
          <ul class="package-specs">
            <li><i class="fa-solid fa-circle-check"></i> Konfigurasi ulang IP printer</li>
            <li><i class="fa-solid fa-circle-check"></i> Setup sharing printer</li>
            <li><i class="fa-solid fa-circle-check"></i> Tes print dari semua client</li>
          </ul>
        </article>
      </div>
    </div>
  </div>
</section>

<!-- ALUR -->
<section class="section bg-subtle" id="alur">
  <div class="container">
    <div class="section-header">
      <span class="section-label"><i class="fa-solid fa-route"></i> Alur Servis</span>
      <h2 class="section-title">Empat Status, Selalu Tercatat</h2>
      <p class="section-desc">Setiap perubahan status disimpan beserta waktu dan nama yang mengubahnya, sehingga riwayat servis tetap transparan.</p>
    </div>
    <ol class="alur">
      <li>
        <span class="alur-step">1</span>
        <span class="dot d-ajukan"></span>
        <h3>Diajukan</h3>
        <p>Keluhan masuk dan perangkat diterima. Teknisi belum tentu ditugaskan.</p>
      </li>
      <li>
        <span class="alur-step">2</span>
        <span class="dot d-proses"></span>
        <h3>Diproses</h3>
        <p>Teknisi mendiagnosa dan memperbaiki. Estimasi biaya diperbarui.</p>
      </li>
      <li>
        <span class="alur-step">3</span>
        <span class="dot d-selesai"></span>
        <h3>Selesai</h3>
        <p>Perangkat siap diambil. Status ini tidak bisa dibatalkan.</p>
      </li>
      <li>
        <span class="alur-step">4</span>
        <span class="dot d-batal"></span>
        <h3>Dibatalkan</h3>
        <p>Servis dihentikan atas permintaan. Riwayatnya tetap tersimpan.</p>
      </li>
    </ol>
  </div>
</section>

<!-- TEKNISI -->
<section class="section" id="teknisi">
  <div class="container">
    <div class="section-header">
      <span class="section-label"><i class="fa-solid fa-users-gear"></i> Tim Teknisi</span>
      <h2 class="section-title">Teknisi Kami</h2>
      <p class="section-desc">Setiap servis ditangani teknisi sesuai bidangnya, dari hardware, software, hingga jaringan.</p>
    </div>
    <div class="tim">
      <article class="tim-card">
        <span class="avatar">FT</span>
        <h3>Fevilya Tatara</h3>
        <p class="tim-bidang"><i class="fa-solid fa-microchip"></i> Hardware</p>
        <span class="badge badge-aktif"><i class="fa-solid fa-circle"></i> Aktif</span>
      </article>
      <article class="tim-card">
        <span class="avatar">JS</span>
        <h3>Joko Susilo</h3>
        <p class="tim-bidang"><i class="fa-solid fa-code"></i> Software</p>
        <span class="badge badge-aktif"><i class="fa-solid fa-circle"></i> Aktif</span>
      </article>
      <article class="tim-card">
        <span class="avatar">MS</span>
        <h3>Maya Sari</h3>
        <p class="tim-bidang"><i class="fa-solid fa-wifi"></i> Jaringan</p>
        <span class="badge badge-aktif"><i class="fa-solid fa-circle"></i> Aktif</span>
      </article>
      <article class="tim-card">
        <span class="avatar">SW</span>
        <h3>Sri Wahyuni</h3>
        <p class="tim-bidang"><i class="fa-solid fa-code"></i> Software</p>
        <span class="badge badge-aktif"><i class="fa-solid fa-circle"></i> Aktif</span>
      </article>
    </div>
  </div>
</section>

<!-- CTA BANNER -->
<section class="section cta-section">
  <div class="container">
    <div class="cta-banner">
      <h2>Perangkat Anda Butuh Dicek?</h2>
      <p>Ajukan servis sekarang dan dapatkan nomor tiket untuk memantau status perangkat Anda secara real-time dari mana saja.</p>
      <div class="cta-buttons">
        <a href="#kontak" class="btn btn-accent btn-lg">
          <i class="fa-solid fa-paper-plane"></i> Ajukan Servis
        </a>
        <a href="#beranda" class="btn btn-ghost btn-lg">
          <i class="fa-solid fa-magnifying-glass"></i> Lacak Tiket
        </a>
      </div>
    </div>
  </div>
</section>

<!-- KONTAK -->
<section class="section bg-subtle" id="kontak">
  <div class="container">
    <div class="section-header">
      <span class="section-label"><i class="fa-solid fa-paper-plane"></i> Formulir Pengajuan</span>
      <h2 class="section-title">Ajukan Servis</h2>
      <p class="section-desc">Isi data berikut. Kami akan menghubungi Anda untuk mengatur pengantaran perangkat.</p>
    </div>

    <div class="form-wrapper">
      <form action="simpan.php" method="post" class="kontak-form">
        <div class="form-row">
          <label>
            <span><i class="fa-solid fa-user"></i> Nama</span>
            <input type="text" name="nama" placeholder="Nama lengkap Anda" required>
          </label>
          <label>
            <span><i class="fa-solid fa-phone"></i> No. Telepon</span>
            <input type="tel" name="no_telepon" placeholder="08xxxxxxxxxx" required>
          </label>
        </div>
        <div class="form-row">
          <label>
            <span><i class="fa-solid fa-envelope"></i> Email</span>
            <input type="email" name="email" placeholder="email@contoh.com" required>
          </label>
          <label>
            <span><i class="fa-solid fa-location-dot"></i> Alamat</span>
            <input type="text" name="alamat" placeholder="Alamat pengambilan perangkat">
          </label>
        </div>
        <div class="form-row">
          <label>
            <span><i class="fa-solid fa-desktop"></i> Jenis Perangkat</span>
            <select name="jenis" required>
              <option value="Laptop">Laptop</option>
              <option value="Desktop">Desktop</option>
              <option value="Printer">Printer</option>
              <option value="Monitor">Monitor</option>
            </select>
          </label>
          <label>
            <span><i class="fa-solid fa-tag"></i> Merek</span>
            <input type="text" name="merek" placeholder="Contoh: Asus" required>
          </label>
        </div>
        <div class="form-row">
          <label>
            <span><i class="fa-solid fa-microchip"></i> Model</span>
            <input type="text" name="model" placeholder="Contoh: X441U">
          </label>
          <label>
            <span><i class="fa-solid fa-barcode"></i> Nomor Seri</span>
            <input type="text" name="nomor_seri" placeholder="Nomor seri perangkat" required>
          </label>
        </div>
        <label class="full">
          <span><i class="fa-solid fa-comment-dots"></i> Keluhan</span>
          <textarea name="keluhan" rows="4" placeholder="Jelaskan keluhan atau kerusakan yang dialami" required></textarea>
        </label>
        <button type="submit" class="btn btn-primary btn-lg w-full">
          <i class="fa-solid fa-paper-plane"></i> Kirim Pengajuan
        </button>
      </form>
    </div>
  </div>
</section>
</main>

<!-- FOOTER -->
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-about">
        <a class="logo" href="#beranda">
          <span class="logo-icon"><i class="fa-solid fa-screwdriver-wrench"></i></span>
          <span>
            <span class="logo-text">Servis<span>IT</span></span>
            <span class="logo-subtitle">Servis Komputer Profesional</span>
          </span>
        </a>
        <p>Aplikasi pengelolaan layanan servis komputer dengan pelacakan status transparan dari awal hingga selesai. Jam layanan Senin–Sabtu, 09.00–17.00.</p>
      </div>

      <div>
        <h4 class="footer-title">Layanan</h4>
        <ul class="footer-links">
          <li><a href="#layanan">Kerusakan Keyboard</a></li>
          <li><a href="#layanan">Hard Disk</a></li>
          <li><a href="#layanan">Layar Retak</a></li>
          <li><a href="#layanan">Instalasi Software</a></li>
          <li><a href="#layanan">Jaringan &amp; WiFi</a></li>
        </ul>
      </div>

      <div>
        <h4 class="footer-title">Navigasi</h4>
        <ul class="footer-links">
          <li><a href="#beranda">Beranda</a></li>
          <li><a href="#alur">Alur Servis</a></li>
          <li><a href="#teknisi">Teknisi</a></li>
          <li><a href="#kontak">Ajukan Servis</a></li>
          <li><a href="#beranda">Lacak Tiket</a></li>
        </ul>
      </div>

      <div>
        <h4 class="footer-title">Kontak</h4>
        <ul class="footer-contact">
          <li><i class="fa-solid fa-location-dot"></i> Layanan servis komputer se-Jabodetabek</li>
          <li><i class="fa-regular fa-clock"></i> Senin–Sabtu, 09.00–17.00</li>
          <li><i class="fa-solid fa-headset"></i> Layanan pelanggan via form pengajuan</li>
          <li><i class="fa-solid fa-shield-halved"></i> Status servis tercatat &amp; transparan</li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> ServisIT. Seluruh hak cipta dilindungi.</span>
      <span>Dibuat untuk layanan servis komputer yang transparan.</span>
    </div>
  </div>
</footer>

<!-- FLOATING WHATSAPP-STYLE BUTTON (link ke ajukan servis) -->
<a href="#kontak" class="floating-wa" aria-label="Ajukan servis">
  <i class="fa-solid fa-wrench"></i> Ajukan Servis
</a>

<!-- POPUP LOGIN ADMIN -->
<div id="loginPopup" class="login-popup <?= $bukaPopup ? 'aktif' : '' ?>">
  <div class="popup-box">
    <button type="button" class="popup-close" onclick="tutupLoginPopup()" aria-label="Tutup popup">
      <i class="fa-solid fa-xmark"></i>
    </button>
    <div class="popup-icon"><i class="fa-solid fa-user-shield"></i></div>
    <h2>Login Admin</h2>
    <p class="popup-deskripsi">Masuk untuk mengelola pengajuan servis ServisIT.</p>

    <?php if ($loginError !== ""): ?>
      <div class="login-error">
        <i class="fa-solid fa-circle-exclamation"></i>
        <?= e($loginError) ?>
      </div>
    <?php endif; ?>

    <form action="index.php" method="POST" class="popup-form">
      <input type="hidden" name="aksi" value="login_admin">

      <label for="popupUsername">Username</label>
      <input type="text" id="popupUsername" name="username" placeholder="Masukkan username" autocomplete="username" required>

      <label for="popupPassword">Password</label>
      <input type="password" id="popupPassword" name="password" placeholder="Masukkan password" autocomplete="current-password" required>

      <button type="submit" class="popup-submit">
        <i class="fa-solid fa-right-to-bracket"></i> Login
      </button>
    </form>
  </div>
</div>

<script>
function bukaLoginPopup() {
  const popup = document.getElementById("loginPopup");
  if (popup) popup.classList.add("aktif");
}

function tutupLoginPopup() {
  const popup = document.getElementById("loginPopup");
  if (popup) popup.classList.remove("aktif");
}

// Tutup popup ketika area luar diklik
document.getElementById("loginPopup").addEventListener("click", function(event) {
  if (event.target === this) tutupLoginPopup();
});

// Tutup popup dengan tombol Escape
document.addEventListener("keydown", function(event) {
  if (event.key === "Escape") tutupLoginPopup();
});

// Mobile menu toggle
const mobileToggle = document.getElementById("mobileToggle");
const navMenu = document.getElementById("navMenu");
if (mobileToggle && navMenu) {
  mobileToggle.addEventListener("click", function() {
    navMenu.classList.toggle("active");
    const icon = this.querySelector("i");
    if (icon) {
      icon.classList.toggle("fa-bars");
      icon.classList.toggle("fa-xmark");
    }
  });
  navMenu.querySelectorAll("a").forEach(function(link) {
    link.addEventListener("click", function() {
      navMenu.classList.remove("active");
      const icon = mobileToggle.querySelector("i");
      if (icon) { icon.classList.add("fa-bars"); icon.classList.remove("fa-xmark"); }
    });
  });
}

// Navbar shadow on scroll
const navbar = document.getElementById("navbar");
if (navbar) {
  window.addEventListener("scroll", function() {
    if (window.scrollY > 10) navbar.classList.add("scrolled");
    else navbar.classList.remove("scrolled");
  });
}
</script>

</body>
</html>