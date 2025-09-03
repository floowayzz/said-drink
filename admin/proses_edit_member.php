<?php
session_start();
require "../config.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_member = $_POST["id_member"];
    $nama_member = trim($_POST["nama_member"]);
    $email = trim($_POST["email"]);
    $no_telp = trim($_POST["no_telp"]);
    $status = trim($_POST["status"]);
    $point = isset($_POST["point"]) ? (int)$_POST["point"] : 0;
    $point_adjustment = isset($_POST["point_adjustment"]) ? (int)$_POST["point_adjustment"] : 0;
    $point_action = isset($_POST["point_action"]) ? $_POST["point_action"] : 'add';

    // Validasi input tidak boleh kosong
    if (empty($nama_member) || empty($email) || empty($no_telp) || empty($status)) {
        echo "<script>alert('Semua kolom harus diisi!'); location.href='edit_member.php?id=$id_member';</script>";
        exit;
    }

    // Validasi point tidak boleh negatif
    if ($point < 0) {
        echo "<script>alert('Point tidak boleh negatif!'); location.href='edit_member.php?id=$id_member';</script>";
        exit;
    }

    // Cek duplikat nama_member
    $stmt = $conn->prepare("SELECT id_member FROM member WHERE nama_member = ? AND id_member != ?");
    $stmt->bind_param("si", $nama_member, $id_member);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        echo "<script>alert('Nama member sudah digunakan oleh member lain!'); location.href='edit_member.php?id=$id_member';</script>";
        $stmt->close();
        exit;
    }
    $stmt->close();

    // Cek duplikat email
    $stmt = $conn->prepare("SELECT id_member FROM member WHERE email = ? AND id_member != ?");
    $stmt->bind_param("si", $email, $id_member);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        echo "<script>alert('Email sudah digunakan oleh member lain!'); location.href='edit_member.php?id=$id_member';</script>";
        $stmt->close();
        exit;
    }
    $stmt->close();

    // Cek duplikat no_telp
    $stmt = $conn->prepare("SELECT id_member FROM member WHERE no_telp = ? AND id_member != ?");
    $stmt->bind_param("si", $no_telp, $id_member);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        echo "<script>alert('Nomor telepon sudah digunakan oleh member lain!'); location.href='edit_member.php?id=$id_member';</script>";
        $stmt->close();
        exit;
    }
    $stmt->close();

    // Proses penyesuaian point
    $final_point = $point;
    
    if ($point_adjustment != 0) {
        if ($point_action === 'add') {
            $final_point += $point_adjustment;
        } else {
            $final_point -= $point_adjustment;
            // Pastikan point tidak negatif setelah dikurangi
            if ($final_point < 0) {
                echo "<script>alert('Point tidak boleh menjadi negatif!'); location.href='edit_member.php?id=$id_member';</script>";
                exit;
            }
        }
        
        // Catat riwayat perubahan point
        $jenis_transaksi = ($point_action === 'add') ? 'Penambahan' : 'Pengurangan';
        $keterangan = "Penyesuaian point oleh admin";
        
        $stmt = $conn->prepare("INSERT INTO riwayat_point (id_member, jenis_transaksi, jumlah_point, keterangan) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isis", $id_member, $jenis_transaksi, $point_adjustment, $keterangan);
        $stmt->execute();
        $stmt->close();
    }

    // Update ke database termasuk point
    $stmt = $conn->prepare("UPDATE member SET nama_member = ?, email = ?, no_telp = ?, status = ?, point = ? WHERE id_member = ?");
    $stmt->bind_param("ssssii", $nama_member, $email, $no_telp, $status, $final_point, $id_member);

    if ($stmt->execute()) {
        echo "<script>alert('Member berhasil diperbarui!'); location.href='member.php';</script>";
    } else {
        echo "<script>alert('Gagal memperbarui member!'); location.href='edit_member.php?id=$id_member';</script>";
    }

    $stmt->close();
    $conn->close();
}
?>