<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Periksa status login admin
if (!isset($_SESSION["id_admin"])) {
    header("Location: index.php");
    exit;
}
