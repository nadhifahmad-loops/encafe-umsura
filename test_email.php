<?php
require 'config/email_config.php';

$send = send_email(
    'emailmu@gmail.com',
    'Test Email Encafe',
    '<h1>Berhasil!</h1><p>Email berjalan.</p>',
    'Berhasil! Email berjalan.'
);

echo $send ? "SUKSES" : "GAGAL";