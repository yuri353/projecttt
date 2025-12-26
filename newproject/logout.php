<?php
require_once 'config.php';

// Ջնջել բոլոր սեսիայի տվյալները
session_unset();
session_destroy();

// Ուղղորդել գլխավոր էջ
header("Location: index.php");
exit();
?>