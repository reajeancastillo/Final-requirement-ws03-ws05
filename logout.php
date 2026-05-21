<?php

require_once "config.php";
require_once "functions.php";

logoutUser($pdo);

header("Location: login.php");
exit();
?>