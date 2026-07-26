<?php
// config/koneksi.php

// Definisikan konstanta untuk koneksi database
define('DB_HOST', 'localhost');
define('DB_USER', 'root'); // ganti dengan user MySQL Anda
define('DB_PASS', ''); // ganti dengan password MySQL Anda
define('DB_NAME', 'Streamlit_db'); // ganti dengan nama database default Anda

// Buat variabel global
$db_host = DB_HOST;
$db_user = DB_USER;
$db_pass = DB_PASS;
$db_name = DB_NAME;

// Koneksi ke database
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek koneksi
if(!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8");
?>