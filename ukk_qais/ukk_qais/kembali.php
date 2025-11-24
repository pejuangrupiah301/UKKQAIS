<?php
session_start();

// Cek login
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

include("database.php");

// Ambil ID barang dari URL
$id = $_GET['id'];

// Ambil data barang
$data = mysqli_query($conn, "SELECT * FROM barang WHERE id = $id");
$barang = mysqli_fetch_assoc($data);

if (!$barang) die("Barang tidak ditemukan");

// Hitung barang yang sedang dipinjam
$dipinjam = $barang['jumlah'] - $barang['tersedia'];
$error = "";

/* ====================================================
   AMBIL PEMINJAM TERAKHIR DARI TABEL TRANSAKSI
   (kolom yang dipakai = pinjaman)
======================================================*/
$qPeminjam = mysqli_query($conn, "
    SELECT pinjaman 
    FROM transaksi 
    WHERE barang_id = $id AND jenis='pinjam'
    ORDER BY id DESC LIMIT 1
");

$trxPeminjam = mysqli_fetch_assoc($qPeminjam);
$peminjam_terakhir = $trxPeminjam ? $trxPeminjam['pinjaman'] : null;

if (isset($_POST['submit'])) {

    // Data form
    $peminjam = trim($_POST['peminjam']);
    $jumlah = $_POST['jumlah'];
    $catatan = $_POST['catatan'];

    // Validasi dasar
    if ($peminjam === "" || $jumlah <= 0) {
        $error = "Isi nama pengembali dan jumlah dengan benar.";
    }
    elseif ($dipinjam <= 0) {
        $error = "Tidak ada barang yang sedang dipinjam.";
    }
    elseif (strcasecmp($peminjam, $peminjam_terakhir) !== 0) {
        $error = "Nama pengembali tidak sesuai dengan peminjam terakhir ($peminjam_terakhir).";
        echo "<script>alert('Nama tidak sesuai dengan peminjam terakhir!');</script>";
    }
    elseif ($jumlah > $dipinjam) {
        $error = "Jumlah pengembalian melebihi jumlah yang dipinjam.";
    }
    else {

        /* SIMPAN TRANSAKSI PENGEMBALIAN */
        mysqli_query($conn, "
            INSERT INTO transaksi (barang_id, id_user, pinjaman, jenis, jumlah, tanggal, catatan)
            VALUES ($id, NULL, '$peminjam', 'kembali', $jumlah, NOW(), '$catatan')
        ");

        /* UPDATE STOK BARANG (tersedia bertambah) */
        mysqli_query($conn, "
            UPDATE barang 
            SET tersedia = LEAST(jumlah, tersedia + $jumlah)
            WHERE id = $id
        ");

        echo "<script>alert('Barang berhasil dikembalikan'); window.location='dashboard.php';</script>";
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kembalikan Barang</title>

  <style>
    /* ======================= GLOBAL ======================= */
    body {
        margin: 0;
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;

        background: radial-gradient(circle at top,
            rgba(255,255,255,1) 0%,
            rgba(230,242,255,0.95) 30%,
            rgba(0,110,255,0.18) 100%
        );

        font-family: "Poppins", sans-serif;
    }

    /* ======================= CONTAINER ======================= */
    .container {
        width: 92%;
        max-width: 520px;
        padding: 36px;
        border-radius: 18px;
        position: relative;
        background: linear-gradient(135deg, #ffffff, #eaf3ff);
        box-shadow:
            0 0 40px rgba(0,110,255,0.12),
            0 18px 40px rgba(0,0,0,0.10),
            inset 0 0 10px rgba(0,110,255,0.06);
        overflow: hidden;
    }

    .container::after {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: 18px;
        background: linear-gradient(120deg,
            rgba(0,110,255,0.85),
            rgba(0,110,255,0.25),
            rgba(0,110,255,0.85)
        );
        padding: 2px;

        -webkit-mask:
            linear-gradient(#fff 0 0) content-box,
            linear-gradient(#fff 0 0);
        -webkit-mask-composite: xor;
                mask-composite: exclude;

        box-shadow:
            0 0 25px rgba(0,110,255,0.28),
            0 0 45px rgba(0,110,255,0.18);
        pointer-events: none;
    }

    .container::before {
        content: "";
        position: absolute;
        top: -60px;
        left: 50%;
        width: 210px;
        height: 210px;
        transform: translateX(-50%);
        border-radius: 50%;
        background: radial-gradient(rgba(0,120,255,0.20), transparent 70%);
        filter: blur(30px);
        animation: rotateLight 14s linear infinite;
        pointer-events: none;
    }

    @keyframes rotateLight {
        0% { transform: translateX(-50%) rotate(0deg); }
        100% { transform: translateX(-50%) rotate(360deg); }
    }

    /* ======================= TITLE ======================= */
    .container h2 {
        text-align: center;
        margin-bottom: 10px;
        font-weight: 700;
        color: #004aad;
        text-shadow: 0 0 6px rgba(0,110,255,0.22);
        font-size: 20px;
    }

    /* ======================= FORM ITEMS ======================= */
    label {
        color: #003a80;
        font-weight: 600;
        display: block;
        margin-bottom: 6px;
        font-size: 14px;
    }

    input[type="text"],
    input[type="number"],
    textarea {
        width: 100%;
        padding: 12px;
        margin-bottom: 14px;
        border-radius: 10px;
        background: #f9fbff;
        border: 1px solid #cfe4ff;
        color: #003a80;
        outline: none;
        font-size: 14px;
        transition: 0.18s;
    }

    input:focus,
    textarea:focus {
        border-color: #006eff;
        box-shadow: 0 0 12px rgba(0,110,255,0.18);
    }

    textarea {
        min-height: 100px;
        resize: vertical;
    }

    /* ======================= ERROR ======================= */
    .error {
        margin-bottom: 12px;
        padding: 10px 12px;
        border-radius: 8px;
        background: rgba(255, 60, 60, 0.12);
        border-left: 4px solid #ff4d4d;
        color: #8b0000;
        font-weight: 700;
        animation: shake 0.25s ease;
    }

    @keyframes shake {
        0%,100% { transform: translateX(0); }
        25% { transform: translateX(-5px); }
        75% { transform: translateX(5px); }
    }

    /* ======================= BUTTON ======================= */
    button {
        width: 100%;
        padding: 12px;
        background: #006eff;
        color: white;
        border: none;
        border-radius: 10px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
    }

    button:hover {
        background: #0052c4;
        box-shadow: 0 0 14px rgba(0,110,255,0.30);
        transform: translateY(-2px);
    }

    /* ======================= LINK ======================= */
    a {
        display: block;
        margin-top: 14px;
        text-align: center;
        text-decoration: none;
        color: #0058d4;
        font-weight: 600;
        padding: 10px;
        border-radius: 8px;
        transition: 0.2s;
    }

    a:hover {
        background: #e8f0ff;
        color: #003f9e;
    }

    /* ======================= RESPONSIVE ======================= */
    @media (max-width: 480px) {
        .container {
            padding: 22px;
        }
        .container h2 {
            font-size: 18px;
        }
    }
  </style>
</head>

<body>
  <div class="container">
    <h2>Kembalikan Barang: <?= $barang['nama'] ?></h2>
    <p><b>Jumlah yang sedang dipinjam: <?= $dipinjam ?></b></p>

    <?php if ($error): ?>
      <p class="error"><?= $error ?></p>
    <?php endif; ?>

    <form action="" method="POST">
      
      <label>Nama Pengembali:</label>
      <input type="text" name="peminjam" required>

      <label>Jumlah yang Dikembalikan:</label>
      <input type="number" name="jumlah" min="1" max="<?= $dipinjam ?>" value="1" required>

      <label>Catatan:</label>
      <textarea name="catatan" required></textarea>

      <button type="submit" name="submit">Kembalikan</button>
      <a href="dashboard.php">Kembali</a>

    </form>

  </div>
</body>
</html>
