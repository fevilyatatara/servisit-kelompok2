<?php
require_once "auth.php";
require_once "koneksi.php";
?>

<?php
include "koneksi.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id_servis = filter_input(
        INPUT_POST,
        "id_servis",
        FILTER_VALIDATE_INT
    );

    $status = $_POST["status"] ?? "";

    // Status yang diperbolehkan
    $daftar_status = [
        "diajukan",
        "diproses",
        "selesai",
        "dibatalkan"
    ];

    if (!$id_servis || !in_array($status, $daftar_status, true)) {
        die("Data pengajuan atau status tidak valid.");
    }

    try {

        // Cek status servis saat ini
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT status FROM servis WHERE id_servis = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id_servis);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $status_lama);

        $ditemukan = mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if (!$ditemukan) {
            die("Data servis tidak ditemukan.");
        }

        // Status selesai tidak boleh diubah kembali
        if ($status_lama == "selesai") {
            die("Servis yang sudah selesai tidak dapat diubah.");
        }

        // Update status servis
        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE servis SET status = ? WHERE id_servis = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $status,
            $id_servis
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Trigger database akan mencatat perubahan status
        header("Location: admin.php");
        exit;

    } catch (mysqli_sql_exception $e) {
        echo "Gagal mengubah status servis.";
    }

} else {
    echo "Akses tidak valid.";
}
?>
