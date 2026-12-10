<?php
require_once 'auth.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php");
    exit;
}

$buku = ambilBukuSatu($conn, $id);

if (!$buku) {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Konfirmasi Hapus Buku</title>
</head>
<body>

<h2>Konfirmasi Hapus Buku</h2>

<p>Apakah kamu yakin ingin menghapus buku ini?</p>

<p><strong>Judul:</strong> <?= e($buku['judul']); ?></p>
<p><strong>Penulis:</strong> <?= e($buku['penulis']); ?></p>

<form action="hapus.php" method="POST">
    <input type="hidden" name="id" value="<?= e($buku['id']); ?>">
    <input type="hidden" name="csrf_token" value="<?= e(tokenCsrf()); ?>">

    <button type="submit">Ya, Hapus</button>
    <a href="index.php">Batal</a>
</form>

</body>
</html>
