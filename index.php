
<?php
require_once 'auth.php';

// Pencarian buku
$cari = trim($_GET['cari'] ?? '');
$kategori_id = $_GET['kategori'] ?? '';

$sql = "SELECT buku.*, kategori.nama AS nama_kategori
        FROM buku
        LEFT JOIN kategori ON buku.kategori_id = kategori.id
        WHERE 1=1";

if ($cari !== '') {
    $kata = mysqli_real_escape_string($conn, $cari);
    $sql .= " AND (buku.judul LIKE '%$kata%'
              OR buku.penulis LIKE '%$kata%')";
}

if ($kategori_id !== '' && ctype_digit($kategori_id)) {
    $sql .= " AND buku.kategori_id = " . (int)$kategori_id;
}

$sql .= " ORDER BY buku.judul ASC";

$query = mysqli_query($conn, $sql);

if (!$query) {
    die("Query gagal: " . mysqli_error($conn));
}

// Kategori
$dataKategori = mysqli_query($conn,
    "SELECT * FROM kategori ORDER BY nama ASC");

// Ringkasan
$ringkasan = mysqli_query($conn,
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(stok),0) AS total
     FROM buku");

$hasilRingkasan = mysqli_fetch_assoc($ringkasan);

// Pesan
$pesan = $_GET['status'] ?? '';

$daftarPesan = [
    'ubah_sukses' => 'Perubahan berhasil disimpan.',
    'hapus_sukses' => 'Buku berhasil dihapus.'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Perpus Mini</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f7f8fc;
    color: #202735;
    font-size: 14px;
}

.navbar {
    background: white;
    padding: 20px 0;
    border-bottom: 1px solid #eee;
}

.nav-inner {
    max-width: 1100px;
    margin: auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo {
    color: #5145df;
    font-size: 20px;
    font-weight: bold;
    text-decoration: none;
}

.menu a {
    text-decoration: none;
    color: #777;
    margin-left: 18px;
}

.menu a:last-child {
    color: #5145df;
}

.container {
    max-width: 1100px;
    margin: 25px auto;
    display: grid;
    grid-template-columns: 3fr 1fr;
    gap: 20px;
}

.katalog, .sidebar {
    background: white;
    border: 1px solid #e8eaf0;
    border-radius: 7px;
    padding: 22px;
}

h2 {
    margin-top: 0;
    font-size: 21px;
}

.keterangan {
    color: #888;
    font-size: 12px;
    line-height: 1.7;
}

.pesan {
    background: #e6f8ef;
    color: #23794b;
    padding: 12px;
    border-radius: 5px;
    margin: 15px 0;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    font-size: 13px;
}

th {
    background: #f0f2f7;
    text-align: left;
}

th, td {
    padding: 11px 9px;
    border: 1px solid #e8eaf0;
    overflow-wrap: anywhere;
}

.ubah {
    color: #5145df;
    text-decoration: none;
    font-weight: bold;
}

.hapus {
    color: #d93645;
    text-decoration: none;
    font-weight: bold;
    margin-left: 10px;
}

.sidebar h3 {
    font-size: 15px;
    margin-top: 0;
}

.sidebar-section {
    margin-bottom: 25px;
}

.sidebar input {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 5px;
    margin: 8px 0 12px;
}

.cari-btn {
    width: 100%;
    background: #5145df;
    color: white;
    border: none;
    padding: 11px;
    border-radius: 5px;
    cursor: pointer;
}

.kategori-link {
    display: block;
    color: #555;
    text-decoration: none;
    padding: 9px;
    border-radius: 4px;
}

.kategori-link:hover,
.kategori-link.aktif {
    background: #f0f1ff;
    color: #5145df;
}

.ringkasan {
    display: flex;
    justify-content: space-between;
    margin: 13px 0;
    color: #777;
}

.ringkasan strong {
    color: #202735;
}

footer {
    text-align: center;
    color: #999;
    font-size: 11px;
    padding: 25px 10px;
}

@media(max-width: 750px) {
    .nav-inner {
        padding: 0 15px;
    }

    .container {
        grid-template-columns: 1fr;
        margin: 15px;
    }
}
</style>
</head>

<body>

<header class="navbar">
    <div class="nav-inner">
        <a href="index.php" class="logo">Perpus Mini</a>

        <nav class="menu">
            <a href="index.php">Katalog</a>
            <a href="tambah.php">Tambah Buku</a>
            <a href="#">Idris</a>
            <a href="#">Keluar</a>
        </nav>
    </div>
</header>

<main class="container">

<section class="katalog">

    <h2>Katalog Buku</h2>

    <div class="keterangan">
        Menampilkan <?= mysqli_num_rows($query); ?> dari
        <?= $hasilRingkasan['jumlah']; ?> judul<br>
        <i>Koleksi Perpus Mini</i>
    </div>

    <?php if (isset($daftarPesan[$pesan])): ?>
        <div class="pesan">
            <?= e($daftarPesan[$pesan]); ?>
        </div>
    <?php endif; ?>

    <div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Judul</th>
                <th>Penulis</th>
                <th>Kategori</th>
                <th>Tahun</th>
                <th>Stok</th>
                <th>Waktu Diubah</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
        <?php while ($buku = mysqli_fetch_assoc($query)): ?>
            <tr>
                <td><strong><?= e($buku['judul']); ?></strong></td>
                <td><?= e($buku['penulis']); ?></td>
                <td><?= e($buku['nama_kategori'] ?? '-'); ?></td>
                <td><?= e($buku['tahun']); ?></td>

                <td>
                    <?= e($buku['stok']); ?> ·
                    <?= $buku['stok'] <= 2 ? 'Menipis' : 'Tersedia'; ?>
                </td>

                <td><?= e($buku['waktu_diubah']); ?></td>

                <td>
                    <a class="ubah"
                       href="ubah.php?id=<?= (int)$buku['id']; ?>">
                       Ubah
                    </a>

                    <a class="hapus"
                       href="konfirmasi_hapus.php?id=<?= (int)$buku['id']; ?>">
                       Hapus
                    </a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    </div>

</section>

<aside class="sidebar">

    <div class="sidebar-section">
        <h3>Cari buku</h3>

        <form method="GET" action="index.php">
            <label>Judul atau penulis</label>

            <input type="text" name="cari"
                   value="<?= e($cari); ?>">

            <button class="cari-btn" type="submit">
                Cari
            </button>
        </form>
    </div>

    <div class="sidebar-section">
        <h3>Kategori</h3>

        <a class="kategori-link <?= $kategori_id === '' ? 'aktif' : ''; ?>"
           href="index.php">
           Semua kategori
        </a>

        <?php while ($kat = mysqli_fetch_assoc($dataKategori)): ?>
            <a class="kategori-link <?= $kategori_id == $kat['id'] ? 'aktif' : ''; ?>"
               href="index.php?kategori=<?= (int)$kat['id']; ?>">
                <?= e($kat['nama']); ?>
            </a>
        <?php endwhile; ?>
    </div>

    <div class="sidebar-section">
        <h3>Ringkasan</h3>

        <div class="ringkasan">
            <span>Judul terdaftar</span>
            <strong><?= $hasilRingkasan['jumlah']; ?></strong>
        </div>

        <div class="ringkasan">
            <span>Total stok</span>
            <strong><?= $hasilRingkasan['total']; ?></strong>
        </div>
    </div>

</aside>

</main>

<footer>
    Perpus Mini — Praktikum 08, Pemrograman Web Native<br><br>
    Tanggal server: <?= date('d-m-Y'); ?>
</footer>

</body>
</html>
