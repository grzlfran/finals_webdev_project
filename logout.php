<?php
session_start();
session_destroy();
header("Location: finals.html");
exit();
?>