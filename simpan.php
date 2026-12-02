
<?php
require_once "koneksi.php";

$berhasil = false;
$nomorTiket = "";
$pesanError = "";
$transaksiAktif = false;

function e($teks) {
    return htmlspecialchars(
        (string) $teks,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Pastikan formulir dikirim menggunakan POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Akses tidak valid. Silakan ajukan servis melalui halaman utama.");
}

// Mengambil data formulir
$nama       = trim($_POST["nama"] ?? "");
$no_telepon = trim($_POST["no_telepon"] ?? "");
$email      = trim($_POST["email"] ?? "");
$alamat     = trim($_POST["alamat"] ?? "");
$jenis      = trim($_POST["jenis"] ?? "");
$merek      = trim($_POST["merek"] ?? "");
$model      = trim($_POST["model"] ?? "");
$nomor_seri = trim($_POST["nomor_seri"] ?? "");
$keluhan    = trim($_POST["keluhan"] ?? "");

// Jenis perangkat yang diperbolehkan
$jenisDiizinkan = [
    "Laptop",
    "Desktop",
    "Printer",
    "Monitor"
];

try {

    // Validasi data wajib
    if (
        $nama === "" ||
        $no_telepon === "" ||
        $email === "" ||
        $jenis === "" ||
        $merek === "" ||
        $nomor_seri === "" ||
        $keluhan === ""
    ) {
        throw new RuntimeException(
            "Mohon lengkapi seluruh data yang wajib diisi."
        );
    }

    // Validasi email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException(
            "Format email tidak valid."
        );
    }

    // Validasi jenis perangkat
    if (!in_array($jenis, $jenisDiizinkan, true)) {
        throw new RuntimeException(
            "Jenis perangkat tidak valid."
        );
    }

    // Validasi nomor seri: 1 sampai 10 angka
    if (!preg_match('/^[0-9]{1,10}$/', $nomor_seri)) {
        throw new RuntimeException(
            "Nomor seri harus terdiri dari 1 sampai 10 angka."
        );
    }

    // Memulai transaksi database
    mysqli_begin_transaction($koneksi);
    $transaksiAktif = true;

    // Memeriksa nomor seri duplikat
    $cekSeri = mysqli_prepare(
        $koneksi,
        "SELECT id_perangkat
         FROM perangkat
         WHERE nomor_seri = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param(
        $cekSeri,
        "s",
        $nomor_seri
    );

    mysqli_stmt_execute($cekSeri);
    mysqli_stmt_store_result($cekSeri);

    $seriTerdaftar =
        mysqli_stmt_num_rows($cekSeri) > 0;

    mysqli_stmt_close($cekSeri);

    if ($seriTerdaftar) {
        throw new RuntimeException(
            "Nomor seri perangkat sudah terdaftar. Gunakan nomor seri lain."
        );
    }

    // Mencari pelanggan berdasarkan email
    $cekPelanggan = mysqli_prepare(
        $koneksi,
        "SELECT id_pelanggan
         FROM pelanggan
         WHERE email = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param(
        $cekPelanggan,
        "s",
        $email
    );

    mysqli_stmt_execute($cekPelanggan);

    mysqli_stmt_bind_result(
        $cekPelanggan,
        $id_pelanggan
    );

    $pelangganAda =
        mysqli_stmt_fetch($cekPelanggan);

    mysqli_stmt_close($cekPelanggan);

    // Memperbarui pelanggan jika sudah terdaftar
    if ($pelangganAda) {

        $updatePelanggan = mysqli_prepare(
            $koneksi,
            "UPDATE pelanggan
             SET nama = ?, no_telepon = ?, alamat = ?
             WHERE id_pelanggan = ?"
        );

        mysqli_stmt_bind_param(
            $updatePelanggan,
            "sssi",
            $nama,
            $no_telepon,
            $alamat,
            $id_pelanggan
        );

        mysqli_stmt_execute($updatePelanggan);
        mysqli_stmt_close($updatePelanggan);

    } else {

        // Menambahkan pelanggan baru
        $insertPelanggan = mysqli_prepare(
            $koneksi,
            "INSERT INTO pelanggan
             (nama, no_telepon, email, alamat)
             VALUES (?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $insertPelanggan,
            "ssss",
            $nama,
            $no_telepon,
            $email,
            $alamat
        );

        mysqli_stmt_execute($insertPelanggan);

        $id_pelanggan =
            mysqli_insert_id($koneksi);

        mysqli_stmt_close($insertPelanggan);
    }

    // Menambahkan perangkat
    $insertPerangkat = mysqli_prepare(
        $koneksi,
        "INSERT INTO perangkat
         (id_pelanggan, jenis, merek, model, nomor_seri)
         VALUES (?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $insertPerangkat,
        "issss",
        $id_pelanggan,
        $jenis,
        $merek,
        $model,
        $nomor_seri
    );

    mysqli_stmt_execute($insertPerangkat);

    $id_perangkat =
        mysqli_insert_id($koneksi);

    mysqli_stmt_close($insertPerangkat);

    // Menambahkan pengajuan servis
    $insertServis = mysqli_prepare(
        $koneksi,
        "INSERT INTO servis
         (id_perangkat, keluhan)
         VALUES (?, ?)"
    );

    mysqli_stmt_bind_param(
        $insertServis,
        "is",
        $id_perangkat,
        $keluhan
    );

    mysqli_stmt_execute($insertServis);

    $id_servis =
        mysqli_insert_id($koneksi);

    mysqli_stmt_close($insertServis);

    // Menyimpan seluruh transaksi
    mysqli_commit($koneksi);
    $transaksiAktif = false;

    // Membuat nomor tiket otomatis
    $nomorTiket = str_pad(
        (string) $id_servis,
        4,
        "0",
        STR_PAD_LEFT
    );

    $berhasil = true;

} catch (Throwable $error) {

    // Membatalkan transaksi jika terjadi kesalahan
    if ($transaksiAktif) {
        mysqli_rollback($koneksi);
    }

    // Menangani nomor seri duplikat
    if (
        $error instanceof mysqli_sql_exception &&
        $error->getCode() == 1062
    ) {
        $pesanError =
            "Nomor seri perangkat sudah terdaftar. Gunakan nomor seri lain.";

    } elseif ($error instanceof RuntimeException) {

        $pesanError = $error->getMessage();

    } else {

        error_log(
            "Error ServisIT: " . $error->getMessage()
        );

        $pesanError =
            "Pengajuan gagal disimpan karena terjadi kesalahan database. Silakan coba kembali.";
    }
}
?>


<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hasil Pengajuan Servis - ServisIT</title>

    <link rel="stylesheet" href="style.css">
</head>

<body class="halaman-hasil">

    <main class="hasil-wrapper">

        <div class="hasil-card">

            <?php if ($berhasil): ?>

                <div class="hasil-icon berhasil-icon">
                    &#10003;
                </div>

                <span class="hasil-label">
                    PENGAJUAN BERHASIL
                </span>

                <h1>Pengajuan Servis Berhasil!</h1>

                <p class="hasil-deskripsi">
                    Terima kasih telah mempercayakan perangkat
                    Anda kepada ServisIT. Data pengajuan servis
                    Anda berhasil kami simpan.
                </p>

                <div class="nomor-tiket-card">

                    <span>Nomor Tiket Anda</span>

                    <strong>
                        #<?= e($nomorTiket) ?>
                    </strong>

                    <p>
                        Simpan nomor tiket ini untuk melacak
                        perkembangan servis perangkat Anda.
                    </p>

                    <button
                        type="button"
                        class="btn-salin"
                        onclick="salinTiket()">
                        Salin Nomor Tiket
                    </button>

                </div>

                <div class="hasil-actions">

                    <a
                        href="index.php?nomor_tiket=<?= e($nomorTiket) ?>#beranda"
                        class="btn-hasil-primary">
                        Lacak Status Servis
                    </a>

                    <a
                        href="index.php"
                        class="btn-hasil-secondary">
                        Kembali ke Beranda
                    </a>

                </div>

            <?php else: ?>

                <div class="hasil-icon gagal-icon">
                    !
                </div>

                <span class="hasil-label gagal-label">
                    PENGAJUAN GAGAL
                </span>

                <h1>Pengajuan Belum Berhasil</h1>

                <p class="hasil-deskripsi">
                    Maaf, pengajuan servis Anda belum dapat
                    diproses.
                </p>

                <div class="pesan-error">
                    <?= e($pesanError) ?>
                </div>

                <div class="hasil-actions">

                    <a
                        href="index.php"
                        class="btn-hasil-primary">
                        Kembali dan Coba Lagi
                    </a>

                </div>

            <?php endif; ?>

        </div>

        <p class="footer-hasil">
            &copy; <?= date("Y") ?> ServisIT.
            Solusi Perbaikan Perangkat Anda.
        </p>

    </main>

    <?php if ($berhasil): ?>
    <script>
        function salinTiket() {
            const nomor = "#<?= e($nomorTiket) ?>";

            navigator.clipboard.writeText(nomor)
                .then(function () {
                    alert("Nomor tiket berhasil disalin: " + nomor);
                })
                .catch(function () {
                    alert("Nomor tiket belum berhasil disalin. Silakan salin secara manual.");
                });
        }
    </script>
    <?php endif; ?>

</body>
</html>

