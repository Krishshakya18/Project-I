<?php
$host = "localhost:8889";
$username = "root";
$password = "root";
$database = "decorhub_db";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8");
?>