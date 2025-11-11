<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once 'config/Database.php';
include_once 'config/Auth.php';
include_once 'models/WishlistModel.php';

$database = new Database();
$db = $database->getConnection();

$auth = new Auth($db);
$wishlist = new WishlistModel($db);

$request_method = $_SERVER["REQUEST_METHOD"];
$path_info = isset($_SERVER['PATH_INFO']) ? $_SERVER['PATH_INFO'] : (isset($_GET['url']) ? $_GET['url'] : '');


if ($request_method !== 'GET' || strpos($path_info, '/api/wishlists/') === 0) { 
    $api_key = $_SERVER['HTTP_X_API_KEY'] ?? '';
    if (!$auth->authenticate($api_key)) {
        http_response_code(401);
        echo json_encode(array("message" => "Неавторизованный доступ."));
        exit();
    }
}

try {
    switch($request_method) {
        case 'GET':
            if (preg_match("/^\/api\/wishlists\/(\d+)$/", $path_info, $matches)) {
                $id = $matches[1];
                $item = $wishlist->getById($id);
                if ($item) {
                    http_response_code(200);
                    echo json_encode($item);
                } else {
                    http_response_code(404);
                    echo json_encode(array("message" => "Запись избранного не найдена."));
                }
            } else if (preg_match("/^\/api\/wishlists$/", $path_info)) {
                // Опционально: фильтрация по user_id через query параметр
                $user_id = $_GET['user_id'] ?? null;
                $items = $wishlist->getAll($user_id);
                http_response_code(200);
                echo json_encode($items);
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Endpoint не найден."));
            }
            break;
        case 'POST':
            if (preg_match("/^\/api\/wishlists$/", $path_info)) {
                $data = json_decode(file_get_contents("php://input"), true);
                if (!isset($data['user_id']) || !isset($data['product_id'])) {
                    http_response_code(400);
                    echo json_encode(array("message" => "user_id и product_id обязательны."));
                    break;
                }
                $new_id = $wishlist->create($data);
                if ($new_id) {
                    http_response_code(201);
                    echo json_encode(array("message" => "Запись успешно добавлена.", "id" => $new_id));
                } else {
                    http_response_code(500);
                    echo json_encode(array("message" => "Ошибка при добавлении записи."));
                }
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Endpoint не найден."));
            }
            break;
        case 'PUT':
            if (preg_match("/^\/api\/wishlists\/(\d+)$/", $path_info, $matches)) {
                $id = $matches[1];
                $data = json_decode(file_get_contents("php://input"), true);
                if (!isset($data['user_id']) || !isset($data['product_id'])) {
                    http_response_code(400);
                    echo json_encode(array("message" => "user_id и product_id обязательны."));
                    break;
                }
                if ($wishlist->update($id, $data)) {
                    http_response_code(200);
                    echo json_encode(array("message" => "Запись успешно обновлена."));
                } else {
                    http_response_code(500);
                    echo json_encode(array("message" => "Ошибка при обновлении записи."));
                }
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Endpoint не найден."));
            }
            break;
        case 'DELETE':
            if (preg_match("/^\/api\/wishlists\/(\d+)$/", $path_info, $matches)) {
                $id = $matches[1];
                if ($wishlist->delete($id)) {
                    http_response_code(200);
                    echo json_encode(array("message" => "Запись успешно удалена."));
                } else {
                    http_response_code(500);
                    echo json_encode(array("message" => "Ошибка при удалении записи."));
                }
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Endpoint не найден."));
            }
            break;
        default:
            http_response_code(405);
            echo json_encode(array("message" => "Метод не разрешен."));
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array("message" => "Произошла ошибка: " . $e->getMessage()));
}
?>