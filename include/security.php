<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

if (!function_exists('csrf_token')) {
  function csrf_token()
  {
    if (empty($_SESSION['csrf_token'])) {
      $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
  }
}

if (!function_exists('csrf_input')) {
  function csrf_input()
  {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
  }
}

if (!function_exists('verify_csrf_or_die')) {
  function verify_csrf_or_die()
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      return;
    }
    $token = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
      http_response_code(403);
      exit('Security validation failed. Please refresh and try again.');
    }
  }
}

if (!function_exists('require_role')) {
  function require_role($role)
  {
    $ok = false;
    if ($role === 'patient') {
      $ok = !empty($_SESSION['pid']);
    } elseif ($role === 'doctor') {
      $ok = !empty($_SESSION['dname']);
    } elseif ($role === 'admin') {
      $ok = !empty($_SESSION['username']) || !empty($_SESSION['username1']);
    }
    if (!$ok) {
      header('Location:index.php');
      exit;
    }
  }
}

if (!function_exists('clean_text')) {
  function clean_text($value, $maxLen = 255)
  {
    $value = trim((string) $value);
    if (strlen($value) > $maxLen) {
      $value = substr($value, 0, $maxLen);
    }
    return $value;
  }
}

