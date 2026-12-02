<?php
require_once "auth.php";
require_once "koneksi.php";

// Mengambil ID pelanggan dari URL
$id_pelanggan = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$id_pelanggan || $id_pelanggan < 1) {
    exit("ID pelanggan tidak valid.");
}

// Mengambil data pelanggan berdasarkan ID
$query = "
    SELECT
        id_pelanggan,
        nama,
        no_telepon,
        email,
        alamat
    FROM pelanggan
    WHERE id_pelanggan = ?
";

$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "i", $id_pelanggan);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$pelanggan = mysqli_fetch_assoc($result);

if (!$pelanggan) {
    exit("Data pelanggan tidak ditemukan.");
}

// Fungsi keamanan output
function e($teks) {
    return htmlspecialchars(
        (string) $teks,
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Pelanggan - ServisIT</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <main class="section">

        <div class="section-head">
            <div>
                <span class="tab-labels">MANAJEMEN DATA</span>
                <h1>Edit Data Pelanggan</h1>
                <p>Perbarui informasi pelanggan ServisIT.</p>
            </div>

            <a href="pelanggan.php" class="btn">
                Kembali ke Data Pelanggan
            </a>
        </div>

        <form action="update_pelanggan.php" method="POST"
              class="form-edit-pelanggan">

            <input
                type="hidden"
                name="id_pelanggan"
                value="<?= e($pelanggan["id_pelanggan"]) ?>"
            >

            <div class="form-group">
                <label>Nama Pelanggan</label>
                <input
                    type="text"
                    name="nama"
                    value="<?= e($pelanggan["nama"]) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Nomor Telepon</label>
                <input
                    type="text"
                    name="no_telepon"
                    value="<?= e($pelanggan["no_telepon"]) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Email</label>
                <input
                    type="email"
                    name="email"
                    value="<?= e($pelanggan["email"]) ?>"
                >
            </div>

            <div class="form-group">
                <label>Alamat</label>
                <textarea
                    name="alamat"
                    rows="4"
                ><?= e($pelanggan["alamat"]) ?></textarea>
            </div>

            <button type="submit" class="btn">
                Simpan Perubahan
            </button>

        </form>

    </main>

</body>
</html>
