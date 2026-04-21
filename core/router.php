<?php
class Router {
    private $routes = [];
    private $notFound;
    
    public function __construct() {
        $this->notFound = function() {
            http_response_code(404);
            $this->render('404', ['title' => 'Page non trouvée']);
        };
    }
    
    public function get($path, $handler) {
        $this->addRoute('GET', $path, $handler);
    }
    
    public function post($path, $handler) {
        $this->addRoute('POST', $path, $handler);
    }
    
    public function put($path, $handler) {
        $this->addRoute('PUT', $path, $handler);
    }
    
    public function delete($path, $handler) {
        $this->addRoute('DELETE', $path, $handler);
    }
    
    private function addRoute($method, $path, $handler) {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler
        ];
    }
    
    public function setNotFound($handler) {
        $this->notFound = $handler;
    }
    
    public function dispatch() {
        $requestMethod = $_SERVER['REQUEST_METHOD'];
        $requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Nettoyer le chemin
        $requestPath = '/' . trim($requestPath, '/');
        
        foreach ($this->routes as $route) {
            if ($route['method'] !== $requestMethod) {
                continue;
            }
            
            $pattern = $this->convertPathToRegex($route['path']);
            
            if (preg_match($pattern, $requestPath, $matches)) {
                array_shift($matches); // Enlever le match complet
                call_user_func_array($route['handler'], $matches);
                return;
            }
        }
        
        call_user_func($this->notFound);
    }
    
    private function convertPathToRegex($path) {
        $pattern = preg_replace('/\{([^}]+)\}/', '([^/]+)', $path);
        return '#^' . $pattern . '$#';
    }
    
    public function redirect($url, $statusCode = 302) {
        header("Location: $url", true, $statusCode);
        exit();
    }
    
    public function render($template, $data = []) {
        extract($data);
        
        $templatePath = __DIR__ . '/../templates/' . $template . '.php';
        
        if (!file_exists($templatePath)) {
            throw new Exception("Template $template not found");
        }
        
        ob_start();
        include $templatePath;
        $content = ob_get_clean();
        
        include __DIR__ . '/../templates/layout.php';
    }
    
    public function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
    
    public function requireAuth($role = null) {
        session_start();
        
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }
        
        if ($role && $_SESSION['role'] !== $role) {
            $this->redirect('/dashboard');
        }
    }
}
?>
