<?php
function e($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

function ambilBukuSatu($conn, $id) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM buku WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($hasil);
}

function tokenCsrf() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function tokenSah($token) {
    return isset($_SESSION['csrf_token']) &&
        hash_equals($_SESSION['csrf_token'], $token);
}
?>
