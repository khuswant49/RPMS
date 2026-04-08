<?php
/**
 * editor_logout.php — Destroy editor session
 */
session_start();
session_unset();
session_destroy();
header('Location: index.php');
exit;
