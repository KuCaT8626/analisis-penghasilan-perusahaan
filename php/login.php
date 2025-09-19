<?php
session_start();
include 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Cek apakah username dan password cocok dengan owner
    $sql = "SELECT * FROM owner WHERE username = ? AND password = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        die('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['username'] = $username;
        $_SESSION['role'] = 'owner';
        header("Location: /projekcrt/php/owner.php");

        exit();
    }

    // Cek apakah username dan password cocok dengan manager (cabang)
    $sql = "SELECT * FROM cabang WHERE username = ? AND password = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        die('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['username'] = $username;
        $_SESSION['role'] = 'manager';
        header("Location: /projekcrt/php/manager.php");
        exit();
    }

    // Jika tidak ada kecocokan
    echo "<script>
                alert('Username atau Password yang anda masukan salah');
                document.location.href = '../login.html';
            </script>";
}
?>