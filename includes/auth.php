<?php
/**
 * Authentication functions for CFRS
 * Handles user registration, login, logout, and session management
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

/**
 * Validate student email domain
 * Must end with .edu, .edu.ng or match common educational domains
 * @param string $email
 * @return bool
 */
function isValidStudentEmail($email) {
    // Extract domain from email
    $parts = explode('@', $email);
    if (count($parts) !== 2) {
        return false;
    }
    $domain = strtolower($parts[1]);
    
    // List of valid educational domain patterns (check END of domain)
    $valid_patterns = array(
        '.edu', '.ac.uk', '.ac.au', '.ac.ca', '.ac.nz', 
        '.edu.au', '.edu.sg', '.edu.my', '.sch.uk', '.uni-', '.university.',
        '.edu.ng'  // Nigerian university domains
    );
    
    // Check if domain ends with any valid pattern
    foreach ($valid_patterns as $pattern) {
        if (str_ends_with($domain, $pattern)) {
            return true;
        }
    }
    
    // Also allow specific university domains (add more as needed)
    $specific_domains = array(
        'harvard.edu', 'mit.edu', 'stanford.edu', 'yale.edu',
        'unilag.edu.ng', 'uniben.edu.ng', 'uniport.edu.ng', 'abu.edu.ng',
        'oau.edu.ng', 'unical.edu.ng', 'futa.edu.ng', 'futminna.edu.ng',
        'st.lasu.edu.ng', 'lasu.edu.ng'  // Lagos State University domains
    );
    
    if (in_array($domain, $specific_domains)) {
        return true;
    }
    
    return false;
}

/**
 * Register a new student user
 * @param string $email
 * @param string $password
 * @param string $full_name
 * @param string $phone
 * @return array ['success' => bool, 'message' => string, 'user_id' => int|null]
 */
function registerUser($email, $password, $full_name, $phone = null) {
    $pdo = getDBConnection();
    
    // Validate email domain for students
    if (!isValidStudentEmail($email)) {
        return array('success' => false, 'message' => 'Invalid email domain. Please use a valid educational email (.edu or university domain).');
    }
    
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(array($email));
    if ($stmt->fetch()) {
        return array('success' => false, 'message' => 'Email already registered.');
    }
    
    // Hash password securely
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        // Insert new user (match actual users table schema)
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, full_name, phone) VALUES (?, ?, ?, ?)");
        $stmt->execute(array($email, $password_hash, $full_name, $phone));
        
        return array('success' => true, 'message' => 'Registration successful.', 'user_id' => $pdo->lastInsertId());
    } catch (PDOException $e) {
        if (isset($_GET['debug'])) {
            var_dump(array(
                'pdo_exception_message' => $e->getMessage(),
                'pdo_exception_code' => $e->getCode(),
            ));
            exit;
        }
        return array('success' => false, 'message' => 'Database error: ' . $e->getMessage());
    }
}

/**
 * Authenticate a user (student or donor)
 * @param string $email
 * @param string $password
 * @return array ['success' => bool, 'message' => string, 'user' => array|null]
 */
function loginUser($email, $password) {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("SELECT id, email, password_hash, full_name, is_active FROM users WHERE email = ?");
    $stmt->execute(array($email));
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return array('success' => false, 'message' => 'Invalid email or password.');
    }
    
    if (!$user['is_active']) {
        return array('success' => false, 'message' => 'Account is deactivated.');
    }
    
    // Prevent mixed sessions (admin vars leaking into user session)
    unset($_SESSION['admin_id'], $_SESSION['admin_email'], $_SESSION['admin_name'], $_SESSION['admin_role']);

    // Set session variables
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_role'] = 'user';
    
    return array('success' => true, 'message' => 'Login successful.', 'user' => $user);
}

/**
 * Authenticate an admin
 * @param string $email
 * @param string $password
 * @return array ['success' => bool, 'message' => string, 'admin' => array|null]
 */
function loginAdmin($email, $password) {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("SELECT id, email, password_hash, full_name, role FROM admins WHERE email = ?");
    $stmt->execute(array($email));
    $admin = $stmt->fetch();
    
    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        return array('success' => false, 'message' => 'Invalid admin credentials.');
    }
    
    // Prevent mixed sessions (user vars leaking into admin session)
    unset($_SESSION['user_id'], $_SESSION['user_email'], $_SESSION['user_name'], $_SESSION['user_role']);

    // Update last login
    $stmt = $pdo->prepare("UPDATE admins SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute(array($admin['id']));
    
    // Set session variables
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_email'] = $admin['email'];
    $_SESSION['admin_name'] = $admin['full_name'];
    $_SESSION['admin_role'] = $admin['role'];
    
    return array('success' => true, 'message' => 'Admin login successful.', 'admin' => $admin);
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if admin is logged in
 * @return bool
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

/**
 * Check if current admin is super admin
 * @return bool
 */
function isSuperAdmin() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'super_admin';
}

/**
 * Logout current user or admin
 * Destroys session and starts fresh one for redirect
 */
function logout() {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session cookie if exists
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
    
    // Start fresh session for messages if needed
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Redirect if not logged in (user)
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /fundraiser/index.php');
        exit();
    }
}

/**
 * Redirect if not logged in as admin
 */
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: /fundraiser/admin/login.php');
        exit();
    }
}

/**
 * Escape output to prevent XSS
 * @param string $string
 * @return string
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}
?>