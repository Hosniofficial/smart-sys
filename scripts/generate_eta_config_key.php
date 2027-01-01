<?php

declare(strict_types=1);

echo 'ETA_CONFIG_ENCRYPTION_KEY='
    . base64_encode(random_bytes(32))
    . PHP_EOL;
