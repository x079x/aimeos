<?php
require __DIR__.'/../app/Support/Phone.php';
use App\Support\Phone;
$cases = [
    ['0599123456', '0599123456'], ['059 912 3456', '0599123456'], ['+970599123456', '0599123456'], ['00972541239876', '0541239876'],
    ['972541239876', '0541239876'], ['٠٥٩٩١٢٣٤٥٦', '0599123456'], ['599123456', '0599123456'], ['0561234560', '0561234560'],
    ['0500000000', null], ['0591234567', '0591234567'], ['0599999999', null], ['022951234', null], ['12', null], ['', null], ['0599-12-34-5', null], ['+1 555 123 4567', null],
];
foreach ($cases as [$in, $out]) {
    if (Phone::normalize($in) !== $out) { fwrite(STDERR, "Phone check failed for '$in'\n"); exit(1); }
}
$local = [['0599123456', '0599123456'], ['059 912 3456', '0599123456'], ['٠٥٩٩١٢٣٤٥٦', '0599123456'], ['0541-239-876', '0541239876'],
    ['+970599123456', null], ['00972541239876', null], ['972541239876', null], ['599123456', null], ['0500000000', null], ['05991234567', null]];
foreach ($local as [$in, $out]) {
    if (Phone::local($in) !== $out) { fwrite(STDERR, "Phone local check failed for '$in'\n"); exit(1); }
}
if (Phone::international('0599123456') !== '970599123456' || Phone::international('0541239876') !== '972541239876') { fwrite(STDERR, "Phone international failed\n"); exit(1); }
echo "Phone checks passed\n";
