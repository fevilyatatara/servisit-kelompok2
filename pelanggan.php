<?php
require_once "auth.php";
require_once "koneksi.php";

// Mengambil kata kunci pencarian
$cari = trim($_GET["cari"] ?? "");

// Mengambil data pelanggan
if ($cari !== "") {
    $query = "
        SELECT
            id_pelanggan,
            nama,
            no_telepon,
            email,
            alamat
        FROM pelanggan
        WHERE nama LIKE ? OR no_telepon LIKE ?
        ORDER BY id_pelanggan DESC
    ";

    $stmt = mysqli_prepare($koneksi, $query);

    if (!$stmt) {
        die("Gagal menyiapkan pencarian pelanggan.");
    }

    $kataKunci = "%" . $cari . "%";

    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $kataKunci,
        $kataKunci
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

} else {
    $query = "
        SELECT
            id_pelanggan,
            nama,
            no_telepon,
            email,
            alamat
        FROM pelanggan
        ORDER BY id_pelanggan DESC
    ";

    $result = mysqli_query($koneksi, $query);
}

if (!$result) {
    die("Gagal mengambil data pelanggan.");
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

    <title>Data Pelanggan - ServisIT</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <main class="section">

        <div class="section-head">
            <div>
                <span class="tab-labels">MANAJEMEN DATA</span>
                <h1>Data Pelanggan</h1>
                <p>Daftar pelanggan yang terdaftar pada ServisIT.</p>
            </div>

            <a href="admin.php" class="btn">
                Kembali ke Dashboard
            </a>
        </div>


<!-- Form Pencarian Pelanggan -->
<form action="pelanggan.php" method="GET" class="form-cari-pelanggan">

    <input
        type="text"
        name="cari"
        placeholder="Cari nama atau nomor telepon pelanggan..."
        value="<?= e($cari) ?>"
    >

    <button type="submit" class="btn">
        Cari
    </button>

    <a href="pelanggan.php" class="btn btn-reset">
        Reset
    </a>

</form>

        <div class="tabel-pelanggan">

            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Pelanggan</th>
                        <th>No. Telepon</th>
                        <th>Email</th>
                        <th>Alamat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                
            <tbody>

                <?php if (mysqli_num_rows($result) > 0): ?>

                <?php $no = 1; ?>

                <?php while ($pelanggan = mysqli_fetch_assoc($result)): ?>

            <tr>
                <td><?= $no++ ?></td>
                <td><?= e($pelanggan["nama"]) ?></td>
                <td><?= e($pelanggan["no_telepon"]) ?></td>
                <td><?= e($pelanggan["email"]) ?></td>
                <td><?= e($pelanggan["alamat"]) ?></td>

                <td>
                    <a
                        href="edit_pelanggan.php?id=<?= e($pelanggan["id_pelanggan"]) ?>"
                        class="btn btn-edit"
                    >
                        Edit
                    </a>
                </td>
            </tr>

            <?php endwhile; ?>

            <?php else: ?>

            <tr>
                <td colspan="6">
                    Belum ada data pelanggan.
                </td>
            </tr>

                <?php endif; ?>

            </tbody>

            </table>

        </div>

    </main>

</body>
</html>
