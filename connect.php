<?php
session_start();

$servername = "googzell\\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
];
$connect = sqlsrv_connect($servername,$connectionOptions);

if ($connect == false) {
    die(print_r(sqlsrv_errors(), true));
}
?>