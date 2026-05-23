<?php
if (!isset($_SESSION['user_session'])) {
    header("Location: ../auth/login.php");
    exit;
}