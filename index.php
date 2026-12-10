<?php
require_once 'bootstrap.php';

pindah(isset($_SESSION['user']) ? $_SESSION['user']['home'] : 'login.php');
