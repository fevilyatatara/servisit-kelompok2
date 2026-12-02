<?php
require_once "auth.php";
require_once "koneksi.php";

// Fungsi untuk mengamankan output
function h($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, "UTF-8");
}

// Mengambil jumlah data
function hitungData($koneksi, $sql) {
    $hasil = mysqli_query($koneksi, $sql);
    $data = mysqli_fetch_assoc($hasil);
    return $data["total"] ?? 0;
}

$totalServis = hitungData($koneksi,
    "SELECT COUNT(*) AS total FROM servis");

$servisDiajukan = hitungData($koneksi,
    "SELECT COUNT(*) AS total FROM servis WHERE status='diajukan'");

$servisDiproses = hitungData($koneksi,
    "SELECT COUNT(*) AS total FROM servis WHERE status='diproses'");

$servisSelesai = hitungData($koneksi,
    "SELECT COUNT(*) AS total FROM servis WHERE status='selesai'");

$totalPelanggan = hitungData($koneksi,
    "SELECT COUNT(*) AS total FROM pelanggan");

$totalPerangkat = hitungData($koneksi,
    "SELECT COUNT(*) AS total FROM perangkat");

$totalTeknisi = hitungData($koneksi,
    "SELECT COUNT(*) AS total FROM teknisi");

// Mengambil data servis terbaru
$sql = "SELECT
            s.id_servis,
            p.nama AS nama_pelanggan,
            p.no_telepon,
            d.jenis,
            d.merek,
            d.model,
            s.keluhan,
            s.tanggal_masuk,
            s.status,
            t.nama AS nama_teknisi
        FROM servis s
        JOIN perangkat d ON s.id_perangkat = d.id_perangkat
        JOIN pelanggan p ON d.id_pelanggan = p.id_pelanggan
        LEFT JOIN teknisi t ON s.id_teknisi = t.id_teknisi
        ORDER BY s.tanggal_masuk DESC";

$dataServis = mysqli_query($koneksi, $sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - ServisIT</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f5f9;
            color: #1e293b;
        }

        .sidebar {
            width: 230px;
            height: 100vh;
            background: #0f172a;
            color: white;
            position: fixed;
            padding: 25px 18px;
        }

        .sidebar h2 {
            color: #38bdf8;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: #cbd5e1;
            text-decoration: none;
            padding: 13px;
            margin-bottom: 8px;
            border-radius: 8px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #1e40af;
            color: white;
        }

        .main {
            margin-left: 230px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .topbar p {
            color: #64748b;
            margin-top: 6px;
        }

        .logout {
            background: #dc2626;
            color: white;
            padding: 10px 17px;
            border-radius: 7px;
            text-decoration: none;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 2px 8px #0000000a;
        }

        .card p {
            color: #64748b;
            font-size: 14px;
        }

        .card h2 {
            margin-top: 12px;
            font-size: 30px;
        }

        .blue { border-left: 5px solid #2563eb; }
        .orange { border-left: 5px solid #f59e0b; }
        .purple { border-left: 5px solid #8b5cf6; }
        .green { border-left: 5px solid #16a34a; }

        .section {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px #0000000a;
        }

        .section h3 {
            margin-bottom: 18px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
        }

        th {
            background: #f8fafc;
        }

        .status {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .diajukan {
            background: #fef3c7;
            color: #92400e;
        }

        .diproses {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .selesai {
            background: #dcfce7;
            color: #166534;
        }

        .dibatalkan {
            background: #fee2e2;
            color: #991b1b;
        }

        select, button {
            padding: 8px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
        }

        button {
            background: #2563eb;
            color: white;
            border: none;
            cursor: pointer;
            margin-top: 5px;
        }

        button:hover {
            background: #1d4ed8;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        @media(max-width: 1000px) {
            .cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 700px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
                padding: 18px;
            }

            .cards, .info-grid {
                grid-template-columns: 1fr;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>ServisIT</h2>

    <a href="admin.php" class="active">Dashboard</a>
    <a href="#data-servis">Data Servis</a>
    <a href="#data-informasi">Informasi</a>
    <a href="pelanggan.php">Data Pelanggan</a>
    <a href="logout.php">Logout</a>
</div>

<div class="main">

    <div class="topbar">
        <div>
            <h1>Dashboard Admin</h1>
            <p>Selamat datang, <?= h($_SESSION["username"]) ?>!</p>
        </div>

        <a href="logout.php" class="logout">Logout</a>
    </div>

    <h3 style="margin-bottom:15px;">Statistik Servis</h3>

    <div class="cards">

        <div class="card blue">
            <p>Total Servis</p>
            <h2><?= $totalServis ?></h2>
        </div>

        <div class="card orange">
            <p>Servis Diajukan</p>
            <h2><?= $servisDiajukan ?></h2>
        </div>

        <div class="card purple">
            <p>Servis Diproses</p>
            <h2><?= $servisDiproses ?></h2>
        </div>

        <div class="card green">
            <p>Servis Selesai</p>
            <h2><?= $servisSelesai ?></h2>
        </div>

    </div>

    <div class="section" id="data-informasi">
        <h3>Informasi Sistem</h3>

        <div class="info-grid">
            <div>
                <p>Total Pelanggan</p>
                <h2><?= $totalPelanggan ?></h2>
            </div>

            <div>
                <p>Total Perangkat</p>
                <h2><?= $totalPerangkat ?></h2>
            </div>

            <div>
                <p>Total Teknisi</p>
                <h2><?= $totalTeknisi ?></h2>
            </div>
        </div>
    </div>

    <div class="section" id="data-servis">
        <h3>Data Servis Terbaru</h3>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pelanggan</th>
                        <th>Perangkat</th>
                        <th>Keluhan</th>
                        <th>Teknisi</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Ubah Status</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (mysqli_num_rows($dataServis) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($dataServis)): ?>

                    <tr>
                        <td><?= h($row["id_servis"]) ?></td>

                        <td>
                            <?= h($row["nama_pelanggan"]) ?><br>
                            <small><?= h($row["no_telepon"]) ?></small>
                        </td>

                        <td>
                            <?= h($row["jenis"]) ?> -
                            <?= h($row["merek"]) ?>
                            <?= h($row["model"]) ?>
                        </td>

                        <td><?= h($row["keluhan"]) ?></td>

                        <td><?= h($row["nama_teknisi"] ?? "Belum ditentukan") ?></td>

                        <td><?= h($row["tanggal_masuk"]) ?></td>

                        <td>
                            <span class="status <?= h($row["status"]) ?>">
                                <?= ucfirst(h($row["status"])) ?>
                            </span>
                        </td>

                        <td>
                            <?php if ($row["status"] != "selesai"
                                && $row["status"] != "dibatalkan"): ?>

                            <form action="update_status.php" method="POST">
                                <input type="hidden"
                                       name="id_servis"
                                       value="<?= h($row["id_servis"]) ?>">

                                <select name="status" required>
                                    <option value="diajukan"
                                        <?= $row["status"] == "diajukan" ? "selected" : "" ?>>
                                        Diajukan
                                    </option>

                                    <option value="diproses"
                                        <?= $row["status"] == "diproses" ? "selected" : "" ?>>
                                        Diproses
                                    </option>

                                    <option value="selesai">Selesai</option>
                                    <option value="dibatalkan">Dibatalkan</option>
                                </select>

                                <button type="submit">Simpan</button>
                            </form>

                            <?php else: ?>
                                <small>Status terkunci</small>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8">Belum ada data servis.</td>
                    </tr>

                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>
