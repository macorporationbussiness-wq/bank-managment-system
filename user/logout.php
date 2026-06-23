<?php
session_start();

// Sab session variables clear karo
$_SESSION = [];

// Agar cookie based session hai to wo bhi clear karo
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Session destroy
session_destroy();

// Login page pe bhej do
header("Location: index.php");
exit();
