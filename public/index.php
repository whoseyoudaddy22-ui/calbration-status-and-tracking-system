<?php

if (PHP_SAPI === 'cli-server') {
    $requestedPath = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if ($requestedPath !== '/' && !str_starts_with($requestedPath, '/api') && file_exists(__DIR__ . $requestedPath)) {
        return false;
    }
}

$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($requestPath === '/') {
    header('Location: /login.html');
    exit;
}

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/services/Validator.php';
require __DIR__ . '/../src/services/CertificateStorageService.php';
require __DIR__ . '/../src/services/ExcelImportService.php';
require __DIR__ . '/../src/services/ImportMappingService.php';
require __DIR__ . '/../src/models/Equipment.php';
require __DIR__ . '/../src/models/CalibrationRecord.php';
require __DIR__ . '/../src/models/ImportStaging.php';
require __DIR__ . '/../src/models/DashboardStats.php';
require __DIR__ . '/../src/models/NotificationLog.php';
require __DIR__ . '/../src/models/User.php';
require __DIR__ . '/../src/services/LineMessagingService.php';
require __DIR__ . '/../src/services/NotificationService.php';
require __DIR__ . '/../src/controllers/EquipmentController.php';
require __DIR__ . '/../src/controllers/CalibrationRecordController.php';
require __DIR__ . '/../src/controllers/ImportController.php';
require __DIR__ . '/../src/controllers/DashboardController.php';
require __DIR__ . '/../src/controllers/NotificationController.php';
require __DIR__ . '/../src/controllers/AuthController.php';
require __DIR__ . '/../src/controllers/UserController.php';

session_start();
header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $pdo = db_connection();

    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $path = preg_replace('#^/api#', '', rtrim($path, '/'));
    $segments = array_values(array_filter(explode('/', $path)));

    $input = [];
    if (in_array($method, ['POST', 'PUT'], true)) {
        $raw = file_get_contents('php://input');
        $input = json_decode($raw, true) ?? [];
    }

    if (($segments[0] ?? '') === 'auth') {
        $controller = new AuthController(new User($pdo));
        $action = $segments[1] ?? null;

        $result = match (true) {
            $method === 'POST' && $action === 'login' => $controller->login($input),
            $method === 'POST' && $action === 'logout' => $controller->logout(),
            $method === 'GET' && $action === 'me' => $controller->me(),
            default => ['status' => 405, 'body' => ['success' => false, 'error' => 'Method not allowed']],
        };

        respond($result['status'], $result['body']);
    }

    if (!isset($_SESSION['user_id'])) {
        respond(401, ['success' => false, 'error' => 'Authentication required']);
    }

    if (($segments[0] ?? '') === 'equipment') {
        $controller = new EquipmentController(new Equipment($pdo));
        $id = isset($segments[1]) ? (int) $segments[1] : null;

        $result = match (true) {
            $method === 'GET' && $id === null => $controller->index($_GET),
            $method === 'GET' && $id !== null => $controller->show($id),
            $method === 'POST' && $id === null => $controller->store($input),
            $method === 'PUT' && $id !== null => $controller->update($id, $input),
            $method === 'DELETE' && $id !== null => $controller->destroy($id),
            default => ['status' => 405, 'body' => ['success' => false, 'error' => 'Method not allowed']],
        };

        respond($result['status'], $result['body']);
    }

    if (($segments[0] ?? '') === 'calibration-records') {
        $controller = new CalibrationRecordController(new CalibrationRecord($pdo), new CertificateStorageService());
        $id = isset($segments[1]) ? (int) $segments[1] : null;
        $subAction = $segments[2] ?? null;

        if ($id !== null && $subAction === 'certificate') {
            $result = match (true) {
                $method === 'GET' => $controller->streamCertificate($id),
                $method === 'POST' => $controller->uploadCertificate($id, $_FILES),
                $method === 'DELETE' => $controller->deleteCertificate($id),
                default => ['status' => 405, 'body' => ['success' => false, 'error' => 'Method not allowed']],
            };

            respond($result['status'], $result['body']);
        }

        $result = match (true) {
            $method === 'GET' && $id === null => $controller->index($_GET),
            $method === 'GET' && $id !== null => $controller->show($id),
            $method === 'POST' && $id === null => $controller->store($input),
            $method === 'PUT' && $id !== null => $controller->update($id, $input),
            $method === 'DELETE' && $id !== null => $controller->destroy($id),
            default => ['status' => 405, 'body' => ['success' => false, 'error' => 'Method not allowed']],
        };

        respond($result['status'], $result['body']);
    }

    if (($segments[0] ?? '') === 'import') {
        $controller = new ImportController(
            new ExcelImportService(),
            new ImportMappingService(),
            new ImportStaging($pdo),
            new Equipment($pdo),
            new CalibrationRecord($pdo)
        );
        $action = $segments[1] ?? null;

        $result = match (true) {
            $method === 'POST' && $action === 'upload' => $controller->upload($_FILES),
            $method === 'GET' && $action === 'staging' => $controller->staging(),
            $method === 'DELETE' && $action === 'staging' => $controller->clearStaging(),
            $method === 'POST' && $action === 'commit' => $controller->commit(),
            default => ['status' => 405, 'body' => ['success' => false, 'error' => 'Method not allowed']],
        };

        respond($result['status'], $result['body']);
    }

    if (($segments[0] ?? '') === 'dashboard' && ($segments[1] ?? '') === 'summary') {
        $controller = new DashboardController(new DashboardStats($pdo));

        $result = match (true) {
            $method === 'GET' => $controller->summary(),
            default => ['status' => 405, 'body' => ['success' => false, 'error' => 'Method not allowed']],
        };

        respond($result['status'], $result['body']);
    }

    if (($segments[0] ?? '') === 'users') {
        if (($_SESSION['role'] ?? '') !== 'admin') {
            respond(403, ['success' => false, 'error' => 'Admin role required']);
        }

        $controller = new UserController(new User($pdo));
        $id = isset($segments[1]) ? (int) $segments[1] : null;

        $result = match (true) {
            $method === 'GET' && $id === null => $controller->index(),
            $method === 'GET' && $id !== null => $controller->show($id),
            $method === 'POST' && $id === null => $controller->store($input),
            $method === 'PUT' && $id !== null => $controller->update($id, $input),
            $method === 'DELETE' && $id !== null => $controller->destroy($id),
            default => ['status' => 405, 'body' => ['success' => false, 'error' => 'Method not allowed']],
        };

        respond($result['status'], $result['body']);
    }

    if (($segments[0] ?? '') === 'notifications') {
        $notificationLog = new NotificationLog($pdo);
        $lineMessagingService = new LineMessagingService();
        $controller = new NotificationController(
            new NotificationService($pdo, $notificationLog, $lineMessagingService),
            $notificationLog,
            $lineMessagingService
        );
        $action = $segments[1] ?? null;

        $result = match (true) {
            $method === 'POST' && $action === 'run' => $controller->run(),
            $method === 'GET' && $action === 'log' => $controller->log(),
            default => ['status' => 405, 'body' => ['success' => false, 'error' => 'Method not allowed']],
        };

        respond($result['status'], $result['body']);
    }

    respond(404, ['success' => false, 'error' => 'Route not found']);
} catch (Throwable $e) {
    respond(500, ['success' => false, 'error' => 'Internal server error']);
}
