<?php
// CORS Headers - PENTING untuk akses dari mobile app
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents("php://input"));

if ($method === 'POST') {
    if (!isset($data->action)) {
        http_response_code(400);
        echo json_encode(array("message" => "Action is required."));
        exit();
    }
    
    $action = $data->action;
    
    // REGISTER
    if ($action === 'register') {
        // Validasi input
        if (empty($data->username) || empty($data->email) || empty($data->password) || empty($data->full_name)) {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Semua field wajib diisi."
            ));
            exit();
        }
        
        // Validasi panjang username
        if (strlen($data->username) < 3) {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Username minimal 3 karakter."
            ));
            exit();
        }
        
        // Validasi panjang password
        if (strlen($data->password) < 6) {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Password minimal 6 karakter."
            ));
            exit();
        }
        
        // Validasi format email
        if (!filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Format email tidak valid."
            ));
            exit();
        }
        
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Cek apakah username sudah digunakan
            $query = "SELECT id FROM users_auth WHERE username = :username";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":username", $data->username);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                http_response_code(409);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Username sudah digunakan."
                ));
                exit();
            }
            
            // Cek apakah email sudah digunakan
            $query = "SELECT id FROM users_auth WHERE email = :email";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":email", $data->email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                http_response_code(409);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Email sudah digunakan."
                ));
                exit();
            }
            
            // Hash password
            $hashed_password = password_hash($data->password, PASSWORD_BCRYPT);
            
            // Insert user baru
            $query = "INSERT INTO users_auth (username, email, password, full_name) VALUES (:username, :email, :password, :full_name)";
            $stmt = $db->prepare($query);
            
            $stmt->bindParam(":username", $data->username);
            $stmt->bindParam(":email", $data->email);
            $stmt->bindParam(":password", $hashed_password);
            $stmt->bindParam(":full_name", $data->full_name);
            
            if ($stmt->execute()) {
                http_response_code(201);
                echo json_encode(array(
                    "success" => true,
                    "message" => "Registrasi berhasil! Silakan login."
                ));
            } else {
                http_response_code(503);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Gagal melakukan registrasi."
                ));
            }
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(array(
                "success" => false,
                "message" => "Database error: " . $e->getMessage()
            ));
        }
    }
    
    // LOGIN
    else if ($action === 'login') {
        // Validasi input
        if (empty($data->username) || empty($data->password)) {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Username dan password wajib diisi."
            ));
            exit();
        }
        
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Cari user berdasarkan username
            $query = "SELECT id, username, email, password, full_name FROM users_auth WHERE username = :username";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":username", $data->username);
            $stmt->execute();
            
            if ($stmt->rowCount() === 0) {
                http_response_code(401);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Username atau password salah."
                ));
                exit();
            }
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Verifikasi password
            if (password_verify($data->password, $user['password'])) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "message" => "Login berhasil!",
                    "user" => array(
                        "id" => $user['id'],
                        "username" => $user['username'],
                        "email" => $user['email'],
                        "full_name" => $user['full_name']
                    )
                ));
            } else {
                http_response_code(401);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Username atau password salah."
                ));
            }
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(array(
                "success" => false,
                "message" => "Database error: " . $e->getMessage()
            ));
        }
    }
    
    else {
        http_response_code(400);
        echo json_encode(array(
            "success" => false,
            "message" => "Action tidak valid."
        ));
    }
    
} else {
    http_response_code(405);
    echo json_encode(array(
        "success" => false,
        "message" => "Method not allowed."
    ));
}
?>
