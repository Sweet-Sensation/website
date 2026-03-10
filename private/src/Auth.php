<?php

namespace App;

use PDO;

class Auth {
    private $db;

    public function __construct(Database $db) {
        $this->db = $db->connect();
    }

    public static function initSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params(86400 * 30); // 30 days
            session_start();
        }
    }

    public function register($name, $email, $password, $phone = '') {
        // Check if email already exists
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            return ['status' => false, 'message' => 'Email already registered.'];
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);

        // Insert user
        $stmt = $this->db->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, 'student')");
        try {
            $stmt->execute([
                'name' => $name,
                'email' => $email,
                'password' => $hashed_password
            ]);

            // Send Welcome Email
            try {
                $mailService = new MailService();
                $mailService->sendWelcomeEmail(['name' => $name, 'email' => $email]);
            } catch (\Exception $e) {
                error_log("Failed to send welcome email: " . $e->getMessage());
            }

            return ['status' => true, 'message' => 'Registration successful. Please login.'];
        } catch (\PDOException $e) {
            return ['status' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }

    public function login($email, $password) {
        $stmt = $this->db->prepare("SELECT id, name, email, password, role FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Start session and set user data
            self::initSession();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            return ['status' => true, 'message' => 'Login successful.'];
        }

        return ['status' => false, 'message' => 'Invalid email or password.'];
    }

    public function logout() {
         self::initSession();
        session_unset();
        session_destroy();
    }

    public function isLoggedIn() {
        self::initSession();
        return isset($_SESSION['user_id']);
    }
    
    public function getCurrentUser() {
        if ($this->isLoggedIn()) {
             return [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'],
                'email' => $_SESSION['user_email'],
                'role' => $_SESSION['user_role']
            ];
        }
        return null;
    }
}
