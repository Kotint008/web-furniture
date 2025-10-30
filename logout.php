<?php
session_start();
session_destroy();
header("Location: Page/login.php");
exit;
?>