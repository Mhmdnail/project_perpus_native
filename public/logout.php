<?php
require_once __DIR__ . '/../core/session.php';
require_once __DIR__ . '/../core/helpers.php';

Session::destroy();
redirect('login.php');
