<?php
namespace App\Core;

class Controller {
    // Renders a page template view with data
    protected function view($viewName, $data = []) {
        // Extract variables to local scope
        extract($data);

        $viewFile = APP_PATH . "/Views/{$viewName}.php";
        
        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            Router::errorResponse(500, "View file {$viewName} not found.");
        }
    }

    // Sends a JSON response
    protected function json($data, $statusCode = 200) {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        echo json_encode($data);
        exit;
    }

    // Redirects to a relative path
    protected function redirect($path) {
        header("Location: " . APP_URL . $path);
        exit;
    }
}
