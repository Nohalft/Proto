<?php

echo "PHP mail : ";
var_dump(function_exists('mail'));

echo "cURL : ";
var_dump(function_exists('curl_init'));

echo "Sockets : ";
var_dump(function_exists('fsockopen'));

echo "OpenSSL : ";
var_dump(extension_loaded('openssl'));

?>