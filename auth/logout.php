<?php
// auth/logout.php
require_once '../config/session.php';
session_destroy();
header('Location: /bibliotheque/index.php');
exit;