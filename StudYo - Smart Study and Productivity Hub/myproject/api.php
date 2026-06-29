<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// api.php
header('Content-Type: application/json');
require_once 'functions.php'; // Includes db.php

// --- Security & Session ---
session_start();

// This is a placeholder for user authentication.
// In a real application, you would have a robust login system.
if (!isset($_SESSION['user_id']) && !in_array($_REQUEST['action'] ?? null, ['login', 'register'])) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit;
}

$userId = (int)($_SESSION['user_id'] ?? 0);

// --- Input Handling ---
$action = $_REQUEST['action'] ?? null;
$input = json_decode(file_get_contents('php://input'), true);

// --- Simple Router ---
try {
    switch ($action) {
        case 'register':
            // Assumes POST with JSON: {"username": "test", "email": "a@b.com", "password": "123"}
            $username = filter_var($input['username'] ?? '', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $email = filter_var($input['email'] ?? '', FILTER_VALIDATE_EMAIL);
            $password = $input['password'] ?? '';

            if ($username && $email && strlen($password) >= 4) {
                $result = registerUser($pdo, $username, $email, $password);
                echo json_encode($result);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid data. Ensure email is valid and password is at least 4 characters.']);
            }
            break;
        
        case 'login':
            // Assumes POST with JSON: {"email": "a@b.com", "password": "123"}
            $email = filter_var($input['email'] ?? '', FILTER_VALIDATE_EMAIL);
            $password = $input['password'] ?? '';

            if ($email && $password) {
                $result = loginUser($pdo, $email, $password);
                echo json_encode($result);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid email or password provided.']);
            }
            break;

        case 'log_session':
            // Assumes POST with JSON: {"minutes": 25, "category": "Physics"}
            $minutes = filter_var($input['minutes'] ?? 0, FILTER_VALIDATE_INT);
            $category = filter_var($input['category'] ?? 'General', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            if ($minutes > 0) {
                $result = logSession($pdo, $userId, $minutes, $category);
                echo json_encode(['success' => $result]);
            } else {
                http_response_code(400); // Bad Request
                echo json_encode(['success' => false, 'message' => 'Invalid minutes provided.']);
            }
            break;

        case 'update_task_status':
            // Assumes POST with JSON: {"task_id": 123, "is_done": true}
            $taskId = filter_var($input['task_id'] ?? 0, FILTER_VALIDATE_INT);
            $isDone = filter_var($input['is_done'] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($taskId > 0 && $isDone !== null) {
                $result = updateTaskStatus($pdo, $userId, $taskId, $isDone);
                echo json_encode($result);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid task ID or status provided.']);
            }
            break;

        case 'get_dashboard_stats':
            // Assumes GET request
            $stats = getDashboardStats($pdo, $userId);
            echo json_encode(['success' => true, 'data' => $stats]);
            break;

        case 'get_analytics_data':
            // Assumes GET request
            $analytics = getAnalyticsData($pdo, $userId);
            echo json_encode(['success' => true, 'data' => $analytics]);
            break;

        case 'create_task':
            // Assumes POST with JSON: {"title": "My new task", "due_date": "2025-12-25"}
            $title = filter_var($input['title'] ?? '', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $dueDate = $input['due_date'] ?? null; // Can be null

            if (!empty($title)) {
                $result = createTask($pdo, $userId, $title, $dueDate);
                echo json_encode($result);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Task title is required.']);
            }
            break;

        case 'get_tasks':
            // Assumes GET request
            $tasks = getTasks($pdo, $userId);
            echo json_encode(['success' => true, 'tasks' => $tasks]);
            break;

        case 'update_username':
            // Assumes POST with JSON: {"username": "NewName"}
            $newUsername = trim($input['username'] ?? '');
            
            if (!empty($newUsername)) {
                $result = updateUsername($pdo, $userId, $newUsername);
                echo json_encode($result);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Username cannot be empty.']);
            }
            break;

        case 'delete_task':
            // Assumes POST with JSON: {"task_id": 123}
            $taskId = filter_var($input['task_id'] ?? 0, FILTER_VALIDATE_INT);

            if ($taskId > 0) {
                $result = deleteTask($pdo, $userId, $taskId);
                echo json_encode($result);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid Task ID.']);
            }
            break;

        default:
            http_response_code(404); // Not Found
            echo json_encode(['success' => false, 'message' => 'Action not found.']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500); // Internal Server Error
    error_log("API Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An internal server error occurred.'
    ]);
}