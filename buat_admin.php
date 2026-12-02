<?php
include "koneksi.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    $cek = mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM admin");
    $data = mysqli_fetch_assoc($cek);

    if ($data["jumlah"] > 0) {
        $pesan = "Akun admin sudah dibuat. Pembuatan akun baru ditutup.";
    } elseif ($username == "" || strlen($password) < 8) {
        $pesan = "Username wajib diisi dan password minimal 8 karakter.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO admin (username, password) VALUES (?, ?)"
        );

        mysqli_stmt_bind_param($stmt, "ss", $username, $hash);
        mysqli_stmt_execute($stmt);

        $pesan = "Akun admin berhasil dibuat!";
    }
}
?>

<h2>Buat Akun Admin</h2>

<form method="POST">
    Username:<br>
    <input type="text" name="username" required>
    <br><br>

    Password:<br>
    <input type="password" name="password" required minlength="8">
    <br><br>

    <button type="submit">Buat Akun</button>
</form>

<p><?= htmlspecialchars($pesan) ?></p>