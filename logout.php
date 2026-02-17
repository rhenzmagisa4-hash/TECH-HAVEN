<?php
// In logout.php
session_start();
session_unset(); // Clears all session variables including 'cart'
session_destroy(); // Destroys the session
header("Location: index.php");
exit;
?>


