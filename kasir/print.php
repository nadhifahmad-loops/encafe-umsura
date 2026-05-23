<?php
include '../config/database.php';
$id=$_GET['id'];

$t=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM transaksi WHERE id=$id"));
$d=mysqli_query($conn,"SELECT * FROM transaksi_detail WHERE transaksi_id=$id");
?>

<h2>NOTA</h2>
<?php while($r=mysqli_fetch_assoc($d)): ?>
<?= $r['qty'] ?> x <?= $r['harga'] ?> = <?= $r['subtotal'] ?><br>
<?php endwhile; ?>

<hr>
Total: <?= $t['total'] ?><br>
Bayar: <?= $t['bayar'] ?><br>
Kembali: <?= $t['kembalian'] ?><br>

<button onclick="window.print()">Cetak</button>
