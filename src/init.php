<?php
session_start();
define('MAX_ROUNDS', 5);
if(!isset($_SESSION['round'])){
    $_SESSION['round'] = 1;
    $_SESSION['total'] = 0;
}
