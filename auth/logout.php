<?php
require_once '../includes/helpers.php';
startSession();
session_destroy();
header('Location: ../index.php');
exit;
