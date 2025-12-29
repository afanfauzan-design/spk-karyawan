<?php
session_start();
include 'db.php';

// =======================
// CEK LOGIN
// =======================
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// =======================
// AMBIL BOBOT KRITERIA
// =======================
$bobotRes = $conn->query("SELECT * FROM bobot_kriteria LIMIT 1");

if ($bobotRes && $bobotRes->num_rows > 0) {
    $bobot = $bobotRes->fetch_assoc();
    $w = [
        (float)$bobot['performance'],
        (float)$bobot['attendance'],
        (float)$bobot['experience'],
        (float)$bobot['education'],
        (float)$bobot['disciplinary']
    ];
} else {
    $w = [0.40, 0.20, 0.15, 0.15, 0.10];
}

// =======================
// AMBIL DATA KARYAWAN
// =======================
$data = [];
$result = $conn->query("SELECT * FROM karyawan");

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

// =======================
// PROSES SAW
// =======================
if (count($data) > 0) {

    $maxPerf = max(array_column($data, 'performance'));
    $maxAtt  = max(array_column($data, 'attendance'));
    $maxExp  = max(array_column($data, 'experience'));
    $maxEdu  = max(array_column($data, 'education'));
    $minDisc = min(array_column($data, 'disciplinary'));

    foreach ($data as $i => $d) {

        $score =
            ($w[0] * ($d['performance'] / $maxPerf)) +
            ($w[1] * ($d['attendance'] / $maxAtt)) +
            ($w[2] * ($d['experience'] / $maxExp)) +
            ($w[3] * ($d['education'] / $maxEdu)) +
            ($w[4] * ($minDisc / max(1, $d['disciplinary'])));

        $data[$i]['score'] = round($score, 4);
    }

    usort($data, fn($a, $b) => $b['score'] <=> $a['score']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>SPK Karyawan Terbaik</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #e3f2fd, #f8f9fa);
}
.navbar {
    background: linear-gradient(90deg, #0d6efd, #42a5f5);
}
.card {
    border-radius: 16px;
    box-shadow: 0 6px 15px rgba(0,0,0,.1);
}
.gold {
    background-color: #fff8dc;
    font-weight: bold;
}
</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-dark mb-4">
<div class="container">
    <span class="navbar-brand fw-bold">🧮 SPK Karyawan Terbaik (SAW)</span>
    <div>
    <a href="tambah_karyawan.php" class="btn btn-success btn-sm">➕ Tambah</a>
    <a href="atur_bobot.php" class="btn btn-warning btn-sm">⚙️ Bobot</a>

    <!-- TOMBOL HASIL -->
    <a href="hasil.php" class="btn btn-primary btn-sm">📊 Hasil SAW</a>

    <a href="cetak_pdf.php" class="btn btn-danger btn-sm">🧾 PDF</a>
    <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
</div>

</div>
</nav>

<div class="container">

<!-- TABEL -->
<div class="card p-3 mb-4">
<table class="table table-bordered text-center align-middle">
<thead class="table-primary">
<tr>
    <th>Rank</th>
    <th>Nama</th>
    <th>Performance</th>
    <th>Attendance</th>
    <th>Experience</th>
    <th>Education</th>
    <th>Disciplinary</th>
    <th>Nilai SAW</th>
    <th>Aksi</th>
</tr>
</thead>

<tbody>
<?php if (count($data) == 0): ?>
<tr>
    <td colspan="9">Belum ada data</td>
</tr>
<?php else: ?>
<?php $rank = 1; foreach ($data as $d): ?>
<tr class="<?= $rank == 1 ? 'gold' : '' ?>">
    <td><?= $rank++ ?></td>
    <td><?= htmlspecialchars($d['nama']) ?></td>
    <td><?= $d['performance'] ?></td>
    <td><?= $d['attendance'] ?></td>
    <td><?= $d['experience'] ?></td>
    <td><?= $d['education'] ?></td>
    <td><?= $d['disciplinary'] ?></td>
    <td><b><?= $d['score'] ?></b></td>
    <td>
        <a href="edit_karyawan.php?id=<?= $d['id'] ?>" class="btn btn-warning btn-sm">✏️</a>
        <a href="hapus_karyawan.php?id=<?= $d['id'] ?>"
           onclick="return confirm('Yakin hapus data ini?')"
           class="btn btn-danger btn-sm">🗑️</a>
    </td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>

<!-- GRAFIK -->
<?php if (count($data) > 0): ?>
<div class="card p-4">
<h5 class="text-center mb-3">📊 Grafik Nilai Akhir Karyawan</h5>
<canvas id="chart"></canvas>
</div>

<script>
new Chart(document.getElementById('chart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($data, 'nama')) ?>,
        datasets: [{
            label: 'Nilai SAW',
            data: <?= json_encode(array_column($data, 'score')) ?>,
            backgroundColor: 'rgba(13,110,253,.7)',
            borderRadius: 8
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, max: 1 }
        }
    }
});
</script>
<?php endif; ?>

</div>
</body>
</html>
