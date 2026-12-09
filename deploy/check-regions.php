<?php
require __DIR__.'/../app/Support/DeliveryRegion.php';

$cases = [
    ['PS', 'NAB', 'mawkeb-westbank'],
    ['PS', 'JRS', 'mawkeb-jerusalem'],
    ['IL', 'JERUSALEM', 'mawkeb-jerusalem'],
    ['IL', 'HAIFA', 'mawkeb-interior'],
    ['PS', 'WB', 'mawkeb-westbank'],
    ['IL', 'INT', 'mawkeb-interior'],
    ['IL', 'WB', null],
    ['PS', 'INT', null],
    ['PS', 'HAIFA', null],
    ['IL', 'NAB', null],
    [null, null, null],
];
foreach ($cases as [$country, $state, $expected]) {
    if (\App\Support\DeliveryRegion::code($country, $state) !== $expected) {
        fwrite(STDERR, "Region mapping failed\n");
        exit(1);
    }
}
echo "Delivery region checks passed\n";
