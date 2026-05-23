<?php
session_start();
include '../config/database.php';

$total=0;
?>

<h2>Keranjang</h2>

<?php foreach($_SESSION['cart'] as $id=>$c):
$p=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM produk WHERE id=$id"));
$subtotal=$p['harga']*$c['qty'];
$total+=$subtotal;
?>

<div>
  <?= $p['nama_produk'] ?> x<?= $c['qty'] ?>
  Rp <?= number_format($subtotal) ?>
</div>

<?php endforeach; ?>

<h3>Total: Rp <?= number_format($total) ?></h3>

<form action="checkout.php" method="post">
  Bayar: <input type="number" name="bayar">
  <button>Bayar</button>
</form>
