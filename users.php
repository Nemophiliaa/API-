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

switch($method) {
    case 'GET':
        // Get all users
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT id, name, email, created_at FROM users ORDER BY created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        $users = array();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $users[] = $row;
        }
        
        echo json_encode($users);
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents("php://input"));
        
        if (isset($data->action) && $data->action == 'login') {
            // Login user
            if (!empty($data->username) && !empty($data->password)) {
                if ($data->username == 'admin' && $data->password == 'admin') {
                    http_response_code(200);
                    echo json_encode(array("message" => "Login successful."));
                } else {
                    http_response_code(401);
                    echo json_encode(array("message" => "Invalid credentials."));
                }
            } else {
                http_response_code(400);
                echo json_encode(array("message" => "Username and password are required."));
            }
        } else {
            // Create new user
            if(!empty($data->name) && !empty($data->email)) {
                $database = new Database();
                $db = $database->getConnection();
                
                $query = "INSERT INTO users SET name=:name, email=:email";
                $stmt = $db->prepare($query);
                
                $stmt->bindParam(":name", $data->name);
                $stmt->bindParam(":email", $data->email);
                
                if($stmt->execute()) {
                    http_response_code(201);
                    echo json_encode(array("message" => "User created successfully."));
                } else {
                    http_response_code(503);
                    echo json_encode(array("message" => "Unable to create user."));
                }
            } else {
                http_response_code(400);
                echo json_encode(array("message" => "Unable to create user. Data is incomplete."));
            }
        }
        break;

    case 'PUT':
        // Update user
        $data = json_decode(file_get_contents("php://input"));
        
        if(!empty($data->id) && !empty($data->name) && !empty($data->email)) {
            $database = new Database();
            $db = $database->getConnection();
            
            $query = "UPDATE users SET name=:name, email=:email WHERE id=:id";
            $stmt = $db->prepare($query);
            
            $stmt->bindParam(":id", $data->id);
            $stmt->bindParam(":name", $data->name);
            $stmt->bindParam(":email", $data->email);
            
            if($stmt->execute()) {
                http_response_code(200);
                echo json_encode(array("message" => "User updated successfully."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Unable to update user."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Unable to update user. Data is incomplete."));
        }
        break;

    case 'DELETE':
        // Delete user
        $data = json_decode(file_get_contents("php://input"));
        
        if(!empty($data->id)) {
            $database = new Database();
            $db = $database->getConnection();
            
            $query = "DELETE FROM users WHERE id=:id";
            $stmt = $db->prepare($query);
            
            $stmt->bindParam(":id", $data->id);
            
            if($stmt->execute()) {
                http_response_code(200);
                echo json_encode(array("message" => "User deleted successfully."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Unable to delete user."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Unable to delete user. ID is missing."));
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(array("message" => "Method not allowed."));
        break;
}
?>