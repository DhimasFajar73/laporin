<?php

echo "PHP Version: " . PHP_VERSION . PHP_EOL;
echo "OpenSSL Extension: ";
var_dump(extension_loaded('openssl'));

echo "OpenSSL Version: " . OPENSSL_VERSION_TEXT . PHP_EOL;

echo PHP_EOL . "Testing EC P-256 key generation..." . PHP_EOL;

$key = openssl_pkey_new([
    'private_key_type' => OPENSSL_KEYTYPE_EC,
    'curve_name' => 'prime256v1',
]);

if ($key === false) {
    echo "FAILED" . PHP_EOL;

    while ($error = openssl_error_string()) {
        echo $error . PHP_EOL;
    }
} else {
    echo "SUCCESS: EC P-256 key generated." . PHP_EOL;
}
