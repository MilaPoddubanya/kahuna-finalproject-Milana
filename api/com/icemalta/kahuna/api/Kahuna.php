<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'com/icemalta/kahuna/util/ApiUtil.php';
require_once 'com/icemalta/kahuna/model/Product.php';
require_once 'com/icemalta/kahuna/model/User.php';
require_once 'com/icemalta/kahuna/model/DBConnect.php';


use com\icemalta\kahuna\util\ApiUtil;
use com\icemalta\kahuna\model\Product;
use com\icemalta\kahuna\model\User;
use com\icemalta\kahuna\model\DBConnect;

cors();

$endpoints = [];
$requestData = [];
header("Content-Type: application/json; charset=UTF-8");

// BASE URI
$BASE_URI = '/kahuna/api/';

function sendResponse(mixed $data = null, int $code = 200, mixed $error = null): void
{
    $response = [];
    if (!is_null($data)) {
        $response['data'] = $data;
    }
    if (!is_null($error)) {
        $response['error'] = $error;
    }
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    http_response_code($code);
}

//get Request Data
$requestMethod = $_SERVER['REQUEST_METHOD'];
switch ($requestMethod) {
    case 'GET':
        $requestData = $_GET;
        break;
    case 'POST':
        
        $raw = file_get_contents("php://input");
        $decoded = json_decode($raw, true);
        $requestData = !empty($decoded) ? $decoded : $_POST;
        break;
    case 'PATCH':
        parse_str(file_get_contents('php://input'), $requestData);
        ApiUtil::parse_raw_http_request($requestData);
        $requestData = is_array($requestData) ? $requestData : [];
        break;
    case 'DELETE':
        break;
    default:
        sendResponse(null, 405, 'Method not allowed.');
}


$parsedURI = parse_url($_SERVER["REQUEST_URI"]);
$path = explode('/', str_replace($BASE_URI, "", $parsedURI["path"]));
$endPoint = strtolower($path[0] ?? '');
$requestData['dataId'] = $path[1] ?? null;
if (empty($endPoint)) {
    $endPoint = "/";
}

// extract Token 
if (isset($_SERVER["HTTP_X_API_USER"])) {
    $requestData["user"] = $_SERVER["HTTP_X_API_USER"];
}
if (isset($_SERVER["HTTP_X_API_KEY"])) {
    $requestData["token"] = $_SERVER["HTTP_X_API_KEY"];
}

// endPoint Handlers
$endpoints["/"] = function (string $requestMethod, array $requestData): void {
    sendResponse('Welcome to Kahuna API!');
};

$endpoints["404"] = function (string $requestMethod, array $requestData): void {
    sendResponse(null, 404, "Endpoint " . $requestData["endPoint"] . " not found.");
};

// ------------------ PRODUCT ENDPOINT 
$endpoints["product"] = function (string $requestMethod, array $requestData): void {
    if ($requestMethod === 'GET') {
        $products = Product::load();
        sendResponse($products);
    } elseif ($requestMethod === 'POST') {
        $serial = $requestData['serial'] ?? null;
        $name = $requestData['name'] ?? null;
        $warranty = (int) ($requestData['warranty'] ?? 0);

        if (!$serial || !$name || !$warranty) {
            sendResponse(null, 400, "Missing product data.");
            return;
        }

        $product = new Product($serial, $name, $warranty);
        $product = Product::save($product);
        sendResponse($product, 201);
    } else {
        sendResponse(null, 405, 'Method not allowed.');
    }
};

// ------------------ USER ENDPOINT 
$endpoints["user"] = function (string $requestMethod, array $requestData): void {
    if ($requestMethod === 'POST') {
        // Create account
        $email = $requestData['email'] ?? '';
        $password = $requestData['password'] ?? '';
        $role = $requestData['role'] ?? 'client';

        if (!$email || !$password) {
            sendResponse(null, 400, "Email and password are required.");
            return;
        }

        $user = new User($email, $password, $role);
        $saved = User::save($user);
        sendResponse($saved, 201);

    } else {
        sendResponse(null, 405, "Method not allowed for user.");
    }
};

// ------------------ LOGIN ENDPOINT ------------------
$endpoints["login"] = function (string $requestMethod, array $requestData): void {
    if ($requestMethod === 'POST') {
        $email = $requestData['email'] ?? '';
        $password = $requestData['password'] ?? '';

        if (!$email || !$password) {
            sendResponse(null, 400, "Email and password are required.");
            return;
        }

        $user = User::authenticate($email, $password);
        if ($user) {
            sendResponse($user, 200);
        } else {
            sendResponse(null, 401, "Invalid credentials.");
        }
    } else {
        sendResponse(null, 405, "Method not allowed for login.");
    }
};

// ------------------ REGISTER PRODUCT ------------------
$endpoints["register"] = function (string $requestMethod, array $requestData): void {
    if ($requestMethod === 'POST') {
        $userId = $requestData['user'] ?? null;
        $serial = $requestData['serial'] ?? null;

        if (!$userId || !$serial) {
            sendResponse(null, 400, "User ID and product serial are required.");
            return;
        }

        $db = DBConnect::getInstance()->getConnection();
        $sth = $db->prepare("SELECT id FROM Product WHERE serial = :serial");
        $sth->bindValue(':serial', $serial);
        $sth->execute();
        $product = $sth->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            sendResponse(null, 404, "Product not found.");
            return;
        }

        $sth = $db->prepare("INSERT INTO user_products (user_id, product_id) VALUES (:user_id, :product_id)");
        $sth->bindValue(':user_id', $userId);
        $sth->bindValue(':product_id', $product['id']);
        $sth->execute();

        sendResponse("Product registered successfully", 201);
    } else {
        sendResponse(null, 405, "Method not allowed for register.");
    }
};

// ------------------ VIEW REGISTERED PRODUCTS ------------------
$endpoints["myproducts"] = function (string $requestMethod, array $requestData): void {
    if ($requestMethod === 'GET') {
        $userId = $requestData['user'] ?? null;

        if (!$userId) {
            sendResponse(null, 400, "User ID required.");
            return;
        }

        $db = DBConnect::getInstance()->getConnection();
        $sql = "SELECT p.serial, p.name, p.warranty, up.purchase_date
                FROM user_products up
                JOIN Product p ON up.product_id = p.id
                WHERE up.user_id = :user_id";

        $sth = $db->prepare($sql);
        $sth->bindValue(':user_id', $userId);
        $sth->execute();
        $rows = $sth->fetchAll(PDO::FETCH_ASSOC);

        sendResponse($rows);
    } else {
        sendResponse(null, 405, "Method not allowed for myproducts.");
    }
};

// ------------------ VIEW SINGLE PRODUCT INFO ------------------
$endpoints["productinfo"] = function (string $requestMethod, array $requestData): void {
    if ($requestMethod === 'GET') {
        $serial = $requestData['serial'] ?? null;
        $userId = $requestData['user'] ?? null;

        if (!$serial || !$userId) {
            sendResponse(null, 400, "Serial and user ID are required.");
            return;
        }

        $db = DBConnect::getInstance()->getConnection();
        $sql = "SELECT p.name, p.warranty, up.purchase_date
                FROM user_products up
                JOIN product p ON up.product_id = p.id
                WHERE up.user_id = :user_id AND p.serial = :serial";
        $sth = $db->prepare($sql);
        $sth->bindValue(':user_id', $userId);
        $sth->bindValue(':serial', $serial);
        $sth->execute();
        $row = $sth->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            sendResponse(null, 404, "Product not found for this user.");
            return;
        }

        // Calculate warranty left
        $purchaseDate = new DateTime($row['purchase_date']);
        $expiryDate = (clone $purchaseDate)->modify("+" . $row['warranty'] . " years");
        $today = new DateTime();
        $interval = $today->diff($expiryDate);
        $yearsLeft = $interval->invert ? 0 : $interval->y;

        $row['warranty_left'] = $yearsLeft . " year(s)";

        sendResponse($row);
    } else {
        sendResponse(null, 405, "Method not allowed for productinfo.");
    }
};




// ------------------ CORS ------------------
function cors()
{
    if (isset($_SERVER['HTTP_ORIGIN'])) {
        header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400');
    }

    if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
        if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD']))
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PATCH, DELETE");

        if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']))
            header("Access-Control-Allow-Headers: {$_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']}");
        exit(0);
    }
}

// ------------------ EXECUTE ROUTER ------------------
try {
    if (isset($endpoints[$endPoint])) {
        $endpoints[$endPoint]($requestMethod, $requestData);
    } else {
        $endpoints["404"]($requestMethod, array("endPoint" => $endPoint));
    }
} catch (Exception $e) {
    sendResponse(null, 500, $e->getMessage());
} catch (Error $e) {
    sendResponse(null, 500, $e->getMessage());
}
