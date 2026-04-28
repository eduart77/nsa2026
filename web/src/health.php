<?php
declare(strict_types=1);
header('Content-Type: text/plain; charset=utf-8');
$h = gethostname();
echo "ok host={$h} ip=" . gethostbyname($h) . " ts=" . date('c') . "\n";
