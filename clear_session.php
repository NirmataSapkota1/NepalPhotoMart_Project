<?php
session_start();
session_unset();
session_destroy();
header("Location: converter.php"); // or your actual file name
exit;
