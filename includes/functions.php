<?php
// /includes/functions.php

// --- Session Management ---

/**
 * Safely starts a new or resumes an existing session.
 */
function safe_session_start() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

// --- Security and Sanitization ---

/**
 * Sanitizes user input to prevent XSS and other attacks.
 *
 * @param mixed $data The input data to sanitize.
 * @return mixed The sanitized data.
 */
function sanitize_input($data) {
    if (is_array($data)) {
        // If it's an array, recursively sanitize each element
        return array_map('sanitize_input', $data);
    } else {
        // If it's a string, trim whitespace, remove backslashes, and escape special HTML characters
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }
}

// --- Geolocation ---

/**
 * Calculates the distance between two points on Earth using the Haversine formula.
 *
 * @param float $lat1 Latitude of point 1.
 * @param float $lon1 Longitude of point 1.
 * @param float $lat2 Latitude of point 2.
 * @param float $lon2 Longitude of point 2.
 * @return float The distance in kilometers.
 */
function haversine_distance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371; // Earth's radius in kilometers

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    $distance = $earth_radius * $c;

    return $distance;
}

// --- Authentication & Authorization Helpers ---

/**
 * Checks if a user is logged in for a specific role or one of several roles.
 *
 * @param string|array $roles The role or an array of roles to check.
 * @return bool True if the user is logged in with the specified role, false otherwise.
 */
function is_logged_in($roles) {
    safe_session_start();
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
        return false;
    }

    if (is_array($roles)) {
        return in_array($_SESSION['user_role'], $roles, true);
    } else {
        return $_SESSION['user_role'] === $roles;
    }
}

/**
 * Enforces that a user must be logged in with a specific role (or one of several) to access a page.
 * If not, redirects them to the appropriate login page.
 *
 * @param string|array $roles The role or array of roles to enforce.
 * @param string $redirect_path The path to redirect to if not logged in.
 */
function require_login($roles, $redirect_path) {
    if (!is_logged_in($roles)) {
        // Store the intended location in session to redirect after login
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: " . $redirect_path);
        exit();
    }
}

// --- Utility Functions ---

/**
 * Redirects to a given URL.
 *
 * @param string $url The URL to redirect to.
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Formats a number as currency.
 *
 * @param float $number The number to format.
 * @param string $currencySymbol The currency symbol to prepend.
 * @return string The formatted currency string.
 */
function format_currency($number, $currencySymbol = '$') {
    return $currencySymbol . number_format($number, 2);
}

?>
