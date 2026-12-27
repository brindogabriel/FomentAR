<?php

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_port = (int) (getenv('DB_PORT') ?: 3306);
$db_name = getenv('DB_NAME') ?: 'fomentar';
$db_user = getenv('DB_USERNAME') ?: 'root';
$db_pass = getenv('DB_PASSWORD') ?: '';

$conexion = mysqli_connect($db_host, $db_user, $db_pass, $db_name, $db_port);
mysqli_query($conexion, "SET CHARACTER SET utf8");
mysqli_query($conexion, "SET NAMES utf8");