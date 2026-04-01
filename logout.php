<?php
require_once 'includes/helpers.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    doLogout();
}
header('Location: index.php');
