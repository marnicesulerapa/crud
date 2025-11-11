<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization");

require_once "../config/database.php";

// Ambil method HTTP
$method = $_SERVER['REQUEST_METHOD'];

// Ambil data JSON dari request body
$data = json_decode(file_get_contents("php://input"), true);

switch($method) {
    case "GET":
        if(isset($_GET['id'])){
            // Ambil user berdasarkan ID
            $stmt = $pdo->prepare("SELECT id, name, email, role, created_at, updated_at FROM users WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if($user){
                echo json_encode(["success"=>true, "data"=>$user]);
            } else {
                echo json_encode(["success"=>false, "message"=>"User not found"]);
            }
        } else {
            // Ambil semua user
            $stmt = $pdo->query("SELECT id, name, email, role, created_at, updated_at FROM users");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(["success"=>true, "data"=>$users]);
        }
        break;

    case "POST":
        if(isset($data['name'], $data['email'], $data['password'])){
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
            $role = $data['role'] ?? 'user';
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            if($stmt->execute([$data['name'], $data['email'], $hashedPassword, $role])){
                echo json_encode([
                    "success"=>true,
                    "message"=>"User created successfully",
                    "data"=>[
                        "id" => $pdo->lastInsertId(),
                        "name" => $data['name'],
                        "email" => $data['email'],
                        "role" => $role
                    ]
                ]);
            } else {
                echo json_encode(["success"=>false, "message"=>"Failed to create user"]);
            }
        } else {
            echo json_encode(["success"=>false, "message"=>"Missing required fields"]);
        }
        break;

    case "PUT":
        if(isset($data['id'], $data['name'], $data['email'])){
            $role = $data['role'] ?? 'user';
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, role=?, updated_at=NOW() WHERE id=?");
            if($stmt->execute([$data['name'], $data['email'], $role, $data['id']])){
                // Ambil data user yang baru diupdate
                $stmt2 = $pdo->prepare("SELECT id, name, email, role, created_at, updated_at FROM users WHERE id=?");
                $stmt2->execute([$data['id']]);
                $updatedUser = $stmt2->fetch(PDO::FETCH_ASSOC);

                echo json_encode([
                    "success" => true,
                    "message" => "User updated successfully",
                    "data" => $updatedUser
                ]);
            } else {
                echo json_encode(["success"=>false, "message"=>"Failed to update user"]);
            }
        } else {
            echo json_encode(["success"=>false, "message"=>"Missing required fields"]);
        }
        break;

    case "DELETE":
        if(isset($data['id'])){
            $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
            if($stmt->execute([$data['id']])){
                echo json_encode(["success"=>true, "message"=>"User deleted successfully"]);
            } else {
                echo json_encode(["success"=>false, "message"=>"Failed to delete user"]);
            }
        } else {
            echo json_encode(["success"=>false, "message"=>"Missing required field: id"]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["success"=>false, "message"=>"Method not allowed"]);
        break;
}
