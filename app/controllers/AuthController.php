<?php
/**
 * Authentication Controller - Handles login, logout, and session management
 * Author: Amazon Q Developer
 * Date: 2024
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $user;
    private $db;

    public function __construct() {
        $this->db = new Database();
        $this->user = new User($this->db);
        $this->startSession();
    }

    private function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Regenerate session ID to prevent session fixation
        if (!isset($_SESSION['initiated'])) {
            session_regenerate_id(true);
            $_SESSION['initiated'] = true;
        }
    }

    public function login() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validateCSRFToken()) {
                $this->setFlashMessage('Invalid security token', 'danger');
                $this->redirect('/login.php');
                return;
            }

            $username = $this->sanitizeInput($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($username) || empty($password)) {
                $this->setFlashMessage('Username and password are required', 'danger');
                $this->redirect('/login.php');
                return;
            }

            // Check for rate limiting (simple implementation)
            if ($this->isLoginAttemptLimited($username)) {
                $this->setFlashMessage('Too many login attempts. Please try again later.', 'danger');
                $this->redirect('/login.php');
                return;
            }

            $user = $this->user->authenticate($username, $password);
            
            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['last_activity'] = time();
                
                // Clear login attempts
                unset($_SESSION['login_attempts'][$username]);
                
                $this->setFlashMessage('Login successful', 'success');
                $this->redirect('/dashboard.php');
            } else {
                $this->recordLoginAttempt($username);
                $this->setFlashMessage('Invalid username or password', 'danger');
                $this->redirect('/login.php');
            }
        }
    }

    public function logout() {
        session_start();
        session_unset();
        session_destroy();
        
        // Clear session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        $this->redirect('/login.php');
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && $this->isSessionValid();
    }

    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            $this->redirect('/login.php');
            exit;
        }
    }

    public function requireRole($requiredRole) {
        $this->requireAuth();
        
        if ($_SESSION['role'] !== $requiredRole && $_SESSION['role'] !== 'admin') {
            $this->setFlashMessage('Access denied. Insufficient permissions.', 'danger');
            $this->redirect('/dashboard.php');
            exit;
        }
    }

    private function isSessionValid() {
        if (!isset($_SESSION['last_activity'])) {
            return false;
        }
        
        // Check session timeout
        if (time() - $_SESSION['last_activity'] > SESSION_LIFETIME) {
            session_unset();
            session_destroy();
            return false;
        }
        
        // Update last activity
        $_SESSION['last_activity'] = time();
        return true;
    }

    private function isLoginAttemptLimited($username) {
        if (!isset($_SESSION['login_attempts'][$username])) {
            return false;
        }
        
        $attempts = $_SESSION['login_attempts'][$username];
        return $attempts['count'] >= MAX_LOGIN_ATTEMPTS && 
               (time() - $attempts['last_attempt']) < LOGIN_LOCKOUT_TIME;
    }

    private function recordLoginAttempt($username) {
        if (!isset($_SESSION['login_attempts'][$username])) {
            $_SESSION['login_attempts'][$username] = ['count' => 0, 'last_attempt' => 0];
        }
        
        $_SESSION['login_attempts'][$username]['count']++;
        $_SESSION['login_attempts'][$username]['last_attempt'] = time();
    }

    public function generateCSRFToken() {
        if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }

    public function validateCSRFToken() {
        $token = $_POST[CSRF_TOKEN_NAME] ?? '';
        return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    }

    private function sanitizeInput($input) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }

    public function setFlashMessage($message, $type = 'info') {
        $_SESSION['flash_message'] = ['message' => $message, 'type' => $type];
    }

    public function getFlashMessage() {
        if (isset($_SESSION['flash_message'])) {
            $message = $_SESSION['flash_message'];
            unset($_SESSION['flash_message']);
            return $message;
        }
        return null;
    }

    public function redirect($path) {
        $baseUrl = rtrim(BASE_URL, '/');
        header("Location: {$baseUrl}{$path}");
        exit;
    }

    public function getCurrentUser() {
        if ($this->isLoggedIn()) {
            return $this->user->findById($_SESSION['user_id']);
        }
        return null;
    }
}
?>