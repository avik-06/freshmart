<?php
/**
 * Ends the session. One line to clear it, one to destroy it, then
 * straight back to the login page.
 */
require 'functions.php';

$_SESSION = [];
session_destroy();
redirect('login.php');
