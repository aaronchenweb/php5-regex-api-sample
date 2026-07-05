<?php
/**
 * PHP5-compatible native CRUD API using regex URI matching.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    sendJson(array('message' => 'OK'), 200);
}

class Database
{
    private $host = 'localhost';
    private $database = 'php5_regex_api_sample';
    private $username = 'root';
    private $password = '0000';
    private $connection = null;

    public function getConnection()
    {
        if ($this->connection === null) {
            $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->database . ';charset=utf8';
            $this->connection = new PDO($dsn, $this->username, $this->password);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }

        return $this->connection;
    }
}

class UserRepository
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findAll()
    {
        $stmt = $this->db->query('SELECT id, name, email, job, created_at, updated_at FROM users ORDER BY id');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById($id)
    {
        $stmt = $this->db->prepare('SELECT id, name, email, job, created_at, updated_at FROM users WHERE id = :id');
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($data)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, job) VALUES (:name, :email, :job)'
        );
        $stmt->bindValue(':name', $data['name']);
        $stmt->bindValue(':email', $data['email']);
        $stmt->bindValue(':job', $data['job']);
        $stmt->execute();

        return $this->findById($this->db->lastInsertId());
    }

    public function update($id, $data)
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET name = :name, email = :email, job = :job WHERE id = :id'
        );
        $stmt->bindValue(':name', $data['name']);
        $stmt->bindValue(':email', $data['email']);
        $stmt->bindValue(':job', $data['job']);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();

        return $this->findById($id);
    }

    public function patch($id, $data)
    {
        $current = $this->findById($id);
        if (!$current) {
            return false;
        }

        $updated = array(
            'name' => isset($data['name']) ? $data['name'] : $current['name'],
            'email' => isset($data['email']) ? $data['email'] : $current['email'],
            'job' => isset($data['job']) ? $data['job'] : $current['job']
        );

        return $this->update($id, $updated);
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}

function sendJson($payload, $statusCode)
{
    if (function_exists('http_response_code')) {
        http_response_code($statusCode);
    } else {
        header('HTTP/1.1 ' . $statusCode);
    }

    echo json_encode($payload);
    exit();
}

function readJsonBody()
{
    $rawBody = file_get_contents('php://input');
    if ($rawBody === '') {
        return array();
    }

    $data = json_decode($rawBody, true);
    if (!is_array($data)) {
        sendJson(array('error' => 'Invalid JSON body'), 400);
    }

    return $data;
}

function requireUserPayload($data)
{
    $required = array('name', 'email', 'job');
    foreach ($required as $field) {
        if (!isset($data[$field]) || trim($data[$field]) === '') {
            sendJson(array('error' => 'Missing required field: ' . $field), 400);
        }
    }
}

function handleUsersCollection($method, UserRepository $repository)
{
    if ($method === 'GET') {
        sendJson(array('data' => $repository->findAll()), 200);
    }

    if ($method === 'POST') {
        $data = readJsonBody();
        requireUserPayload($data);
        sendJson(array('data' => $repository->create($data)), 201);
    }

    sendJson(array('error' => 'Method Not Allowed'), 405);
}

function handleUserResource($method, UserRepository $repository, $userId)
{
    if ($method === 'GET') {
        $user = $repository->findById($userId);
        if (!$user) {
            sendJson(array('error' => 'User not found'), 404);
        }
        sendJson(array('data' => $user), 200);
    }

    if ($method === 'PUT') {
        $data = readJsonBody();
        requireUserPayload($data);
        $user = $repository->update($userId, $data);
        if (!$user) {
            sendJson(array('error' => 'User not found'), 404);
        }
        sendJson(array('data' => $user), 200);
    }

    if ($method === 'PATCH') {
        $user = $repository->patch($userId, readJsonBody());
        if (!$user) {
            sendJson(array('error' => 'User not found'), 404);
        }
        sendJson(array('data' => $user), 200);
    }

    if ($method === 'DELETE') {
        if (!$repository->delete($userId)) {
            sendJson(array('error' => 'User not found'), 404);
        }
        sendJson(array('message' => 'User deleted'), 200);
    }

    sendJson(array('error' => 'Method Not Allowed'), 405);
}

try {
    $database = new Database();
    $repository = new UserRepository($database->getConnection());

    $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $requestMethod = $_SERVER['REQUEST_METHOD'];

    if ($requestUri === '/api/users') {
        handleUsersCollection($requestMethod, $repository);
    } elseif (preg_match('#^/api/users/(\d+)$#', $requestUri, $matches)) {
        $userId = $matches[1];
        handleUserResource($requestMethod, $repository, $userId);
    } else {
        sendJson(array('error' => 'Route not found'), 404);
    }
} catch (PDOException $exception) {
    sendJson(array('error' => 'Database error', 'details' => $exception->getMessage()), 500);
} catch (Exception $exception) {
    sendJson(array('error' => 'Server error', 'details' => $exception->getMessage()), 500);
}
