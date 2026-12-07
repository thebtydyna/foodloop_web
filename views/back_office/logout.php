<?php
require_once __DIR__ . '/../partials/helpers.php';
unset($_SESSION['user'], $_SESSION['activite']);
session_regenerate_id(true);
flash('Vous êtes déconnecté.');
redirect('login.php');
