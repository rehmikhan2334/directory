<?php
require 'includes/init.php';
$_SESSION = [];
session_destroy();
session_start();
flash('success', 'Aap logout ho gaye hain.');
redirect('index.php');
