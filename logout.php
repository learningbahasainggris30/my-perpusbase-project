<?php
// logout.php
session_start();

if (isset($_SESSION['admin_id'])) {
    // Hapus hanya session admin
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_nama']);
    unset($_SESSION['admin_level']);
    unset($_SESSION['admin_foto']);
    unset($_SESSION['admin_foto_loaded']);

    if (!isset($_SESSION['siswa_id'])) session_destroy();
    header('Location: http://localhost/perpusbase/landing.php');

} elseif (isset($_SESSION['siswa_id'])) {
    // Hapus hanya session siswa
    unset($_SESSION['siswa_id']);
    unset($_SESSION['siswa_nama']);
    unset($_SESSION['siswa_foto']);
    unset($_SESSION['siswa_foto_loaded']);

    if (!isset($_SESSION['admin_id'])) session_destroy();
    header('Location: http://localhost/perpusbase/landing.php');

} else {
    session_destroy();
    header('Location: http://localhost/perpusbase/landing.php');
}

exit;
?>