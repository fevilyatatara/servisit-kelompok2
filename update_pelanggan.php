
<?php
require_once "auth.php";
require_once "koneksi.php";

// Memastikan data dikirim melalui POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: pelanggan.php");
    exit;
}

// Mengambil data dari formulir
$id_pelanggan = filter_input(
    INPUT_POST,
    "id_pelanggan",
    FILTER_VALIDATE_INT
);

$nama = trim($_POST["nama"] ?? "");
$no_telepon = trim($_POST["no_telepon"] ?? "");
$email = trim($_POST["email"] ?? "");
$alamat = trim($_POST["alamat"] ?? "");

// Validasi data
if (
    !$id_pelanggan ||
    $id_pelanggan < 1 ||
    $nama === "" ||
    $no_telepon === ""
) {
    exit("Data tidak lengkap atau tidak valid.");
}

if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Format email tidak valid.");
}

// Memperbarui data pelanggan
$query = "
    UPDATE pelanggan
    SET
        nama = ?,
        no_telepon = ?,
        email = ?,
        alamat = ?
    WHERE id_pelanggan = ?
";

$stmt = mysqli_prepare($koneksi, $query);

if (!$stmt) {
    exit("Gagal menyiapkan perubahan data.");
}

mysqli_stmt_bind_param(
    $stmt,
    "ssssi",
    $nama,
    $no_telepon,
    $email,
    $alamat,
    $id_pelanggan
);

if (mysqli_stmt_execute($stmt)) {
    header("Location: pelanggan.php?status=berhasil_edit");
    exit;
}

exit("Gagal memperbarui data pelanggan.");
?>
