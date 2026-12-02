<?php

$host = "localhost";
$user = "root";
$password = "";
$database = "servisit";

// Membuat koneksi database
$koneksi = mysqli_connect(
    $host,
    $user,
    $password,
    $database
);

// Memeriksa koneksi
if (!$koneksi) {
    error_log("Koneksi database gagal: " . mysqli_connect_error());

    die("Terjadi kesalahan koneksi database. Silakan coba kembali.");
}

// Mengatur karakter database
mysqli_set_charset($koneksi, "utf8mb4");

?>
