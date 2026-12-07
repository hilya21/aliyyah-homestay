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
    $user_id = $_SESSION['user_id'];
    
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $no_hp = trim($_POST['no_hp']);
    $alamat = trim($_POST['alamat']);
    $password_konfirmasi = $_POST['password_konfirmasi'];

    
    $query_check = "SELECT password, foto FROM user WHERE id_user = ?";
    $stmt_check = $koneksi->prepare($query_check);
    $stmt_check->bind_param("i", $user_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check && $result_check->num_rows > 0) {
        $user_data = $result_check->fetch_assoc();
        $password_db = $user_data['password'];
        $foto_lama = $user_data['foto'];

        if ($password_konfirmasi !== $password_db && !password_verify($password_konfirmasi, $password_db)) {
            header("Location: EDIT_PROFIL.php?status=wrong_password");
            exit();
        }
    } else {
        header("Location: EDIT_PROFIL.php?status=failed");
        exit();
    }

   
    $nama_foto_baru = $foto_lama; // Default menggunakan foto lama jika tidak ganti
    
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === 0) {
        $file_tmp = $_FILES['foto_profil']['tmp_name'];
        $file_name = $_FILES['foto_profil']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        
        $ekstensi_diizinkan = array('jpg', 'jpeg', 'png');
        
        if (in_array($file_ext, $ekstensi_diizinkan)) {
            
            $nama_foto_baru = 'uploads/profile_' . $user_id . '_' . time() . '.' . $file_ext;
            
            
            $target_file = '../' . $nama_foto_baru;
            
           
            if (!is_dir('../uploads')) {
                mkdir('../uploads', 0755, true);
            }

            
            if (move_uploaded_file($file_tmp, $target_file)) {
                
                if (!empty($foto_lama) && $foto_lama !== 'default-profile.png' && file_exists('../' . $foto_lama)) {
                    unlink('../' . $foto_lama);
                }
            } else {
                $nama_foto_baru = $foto_lama; 
            }
        }
    }

   
    $query_update = "UPDATE user SET nama = ?, email = ?, no_hp = ?, alamat = ?, foto = ? WHERE id_user = ?";
    $stmt_update = $koneksi->prepare($query_update);
    $stmt_update->bind_param("sssssi", $nama, $email, $no_hp, $alamat, $nama_foto_baru, $user_id);

    if ($stmt_update->execute()) {
        $_SESSION['nama'] = $nama;
        $_SESSION['email'] = $email;
        $_SESSION['no_hp'] = $no_hp;
        $_SESSION['alamat'] = $alamat;
        
        header("Location: EDIT_PROFIL.php?status=success");
        exit();
    } else {
        header("Location: EDIT_PROFIL.php?status=failed");
        exit();
    }
} else {
    header("Location: EDIT_PROFIL.php");
    exit();
}
?>