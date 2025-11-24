<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("location: login.php");
    exit;
}

include('database.php');

// Ambil ID barang dari URL
$id = $_GET['id'];

// Hapus semua transaksi terkait barang
mysqli_query($conn, "DELETE FROM transaksi WHERE barang_id = $id");

// Hapus barang
mysqli_query($conn, "DELETE FROM barang WHERE id = $id");

echo "<script>
        alert('Barang berhasil dihapus');
        window.location='dashboard.php';
      </script>";
?>
