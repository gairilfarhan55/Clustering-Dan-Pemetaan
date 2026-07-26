<?php
session_start();
include '../config/koneksi.php';

$username = $_POST['username'];
$password = $_POST['password'];

// DEBUG (tampilkan input)
echo "USER: $username <br>";
echo "PASS: $password <br>";

$query = mysqli_query($conn, "
    SELECT * FROM users 
    WHERE username='$username' AND password='$password'
");

if (!$query) {
    die("Query error: " . mysqli_error($conn));
}

$data = mysqli_fetch_assoc($query);

// DEBUG hasil query
var_dump($data);

if ($data) {
    $_SESSION['login'] = true;
    $_SESSION['nama'] = $data['username'];
    header("Location: ../pages/dashboard.php");
} else {
    echo "LOGIN GAGAL";
}
?>