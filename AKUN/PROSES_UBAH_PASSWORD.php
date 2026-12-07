<?php
session_start();


if (!isset($_SESSION['user_id'])) {
    header("Location: ../LOGIN.php");
    exit();
}


include '../KONEKSI.php';


if (!isset($koneksi)) {
    if (isset($conn)) { $koneksi = $conn; }
    elseif (isset($db)) { $koneksi = $db; }
    elseif (isset($connect)) { $koneksi = $connect; }
    elseif (isset($link)) { $koneksi = $link; }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id          = $_SESSION['user_id'];
    $old_password     = $_POST['old_password'];
    $new_password     = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    
    if ($new_password !== $confirm_password) {
        
        header("Location: UBAH_PASS.php?status=match_error");
        exit();
    }

    
    $query = "SELECT password FROM login WHERE id_user = ?";
    $stmt = $koneksi->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $db_password = $row['password'];

        
        if ($old_password === $db_password) {
            
            
            $password_fix = $new_password; 

            $update_query = "UPDATE login SET password = ? WHERE id_user = ?";
            $update_stmt = $koneksi->prepare($update_query);
            $update_stmt->bind_param("si", $password_fix, $user_id);

            if ($update_stmt->execute()) {
               
                header("Location: UBAH_PASS.php?status=success");
                exit();
            } else {
                
                header("Location: UBAH_PASS.php?status=failed");
                exit();
            }

        } else {
            
            header("Location: UBAH_PASS.php?status=wrong_old");
            exit();
        }
    } else {
        header("Location: UBAH_PASS.php?status=failed");
        exit();
    }
} else {
    
    header("Location: UBAH_PASS.php");
    exit();
}
?>