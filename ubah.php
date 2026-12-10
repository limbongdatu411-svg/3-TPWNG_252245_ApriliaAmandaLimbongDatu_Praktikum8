<?php
require_once 'auth.php';

// Mengambil ID buku
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php");
    exit;
}

// Mengambil data buku
$buku = ambilBukuSatu($conn, $id);

if (!$buku) {
    header("Location: index.php");
    exit;
}

$error = '';

// Mengambil jumlah buku yang sedang dipinjam
$stmtPinjam = mysqli_prepare(
    $conn,
    "SELECT COALESCE(SUM(jumlah_pinjam), 0) AS total_pinjam
     FROM peminjaman WHERE buku_id = ?"
);

mysqli_stmt_bind_param($stmtPinjam, "i", $id);
mysqli_stmt_execute($stmtPinjam);

$hasilPinjam = mysqli_stmt_get_result($stmtPinjam);
$dataPinjam = mysqli_fetch_assoc($hasilPinjam);

$totalPinjam = (int)$dataPinjam['total_pinjam'];

// Proses ketika tombol Simpan ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!tokenSah($_POST['csrf_token'] ?? '')) {
        die("Token CSRF tidak sah.");
    }

    $judul = trim($_POST['judul'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $kategori_id = filter_var(
        $_POST['kategori_id'] ?? '',
        FILTER_VALIDATE_INT
    );
    $tahun = filter_var(
        $_POST['tahun'] ?? '',
        FILTER_VALIDATE_INT
    );
    $stok = filter_var(
        $_POST['stok'] ?? '',
        FILTER_VALIDATE_INT
    );

    if (
        $judul === '' ||
        $penulis === '' ||
        !$kategori_id ||
        !$tahun ||
        $stok === false ||
        $stok < 0
    ) {
        $error = "Semua data harus diisi dengan benar.";
    } elseif ($stok < $totalPinjam) {
        $error = "Stok tidak boleh lebih kecil dari jumlah buku yang sedang dipinjam ($totalPinjam buku).";
    } else {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE buku
             SET judul = ?, penulis = ?, kategori_id = ?,
                 tahun = ?, stok = ?
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ssiiii",
            $judul,
            $penulis,
            $kategori_id,
            $tahun,
            $stok,
            $id
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: index.php?status=ubah_sukses");
            exit;
        } else {
            $error = "Gagal mengubah data buku.";
        }
    }

    // Mempertahankan isian form jika terjadi kesalahan
    $buku['judul'] = $judul;
    $buku['penulis'] = $penulis;
    $buku['kategori_id'] = $kategori_id;
    $buku['tahun'] = $tahun;
    $buku['stok'] = $stok;
}

// Mengambil kategori
$dataKategori = mysqli_query(
    $conn,
    "SELECT * FROM kategori ORDER BY nama ASC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ubah Buku - Perpus Mini</title>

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

.container {
    max-width: 700px;
    margin: 30px auto;
    background: white;
    padding: 25px;
    border: 1px solid #e8eaf0;
    border-radius: 7px;
}

h2 {
    margin-top: 0;
}

label {
    display: block;
    margin: 15px 0 7px;
    font-weight: bold;
}

input, select {
    width: 100%;
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 5px;
}

button {
    margin-top: 20px;
    background: #5145df;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 5px;
    cursor: pointer;
}

.batal {
    margin-left: 10px;
    color: #666;
    text-decoration: none;
}

.error {
    background: #ffe8e8;
    color: #b42332;
    padding: 12px;
    border-radius: 5px;
    margin: 15px 0;
}

.info {
    background: #f0f1ff;
    color: #5145df;
    padding: 12px;
    border-radius: 5px;
    margin: 15px 0;
}

footer {
    text-align: center;
    color: #999;
    font-size: 11px;
    padding: 25px;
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
        </nav>
    </div>
</header>

<main class="container">

    <h2>Ubah Buku</h2>

    <div class="info">
        Jumlah buku yang sedang dipinjam:
        <strong><?= $totalPinjam; ?> buku</strong>
    </div>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= e($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= e(tokenCsrf()); ?>">

        <label>Judul Buku</label>
        <input type="text" name="judul"
               value="<?= e($buku['judul']); ?>" required>

        <label>Penulis</label>
        <input type="text" name="penulis"
               value="<?= e($buku['penulis']); ?>" required>

        <label>Kategori</label>
        <select name="kategori_id" required>
            <?php while ($kat = mysqli_fetch_assoc($dataKategori)): ?>
                <option value="<?= (int)$kat['id']; ?>"
                    <?= $buku['kategori_id'] == $kat['id'] ? 'selected' : ''; ?>>
                    <?= e($kat['nama']); ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Tahun</label>
        <input type="number" name="tahun"
               value="<?= e($buku['tahun']); ?>" required>

        <label>Stok</label>
        <input type="number" name="stok" min="0"
               value="<?= e($buku['stok']); ?>" required>

        <button type="submit">Simpan Perubahan</button>
        <a class="batal" href="index.php">Batal</a>

    </form>

</main>

<footer>
    Perpus Mini — Praktikum 08, Pemrograman Web Native
</footer>

</body>
</html>
