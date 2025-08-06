<?php
$host = "localhost"; // host server
$user = "root";      // username MySQL
$pass = "";          // password MySQL (kosong kalau default XAMPP)
$db   = "si_rere";   // nama database

$conn = new mysqli($host, $user, $pass, $db);

// Cek koneksi
if ($conn->connect_error) {
    die(json_encode([
        "status"  => "error",
        "message" => "Koneksi gagal: " . $conn->connect_error,
    ]));
}

mysqli_set_charset($conn, "utf8"); // biar support UTF-8
