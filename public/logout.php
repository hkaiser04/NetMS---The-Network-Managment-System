<?php require __DIR__."/../lib/core.php"; remember_logout(); session_destroy(); header("Location: login.php");
