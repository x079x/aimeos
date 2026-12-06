<?php
// Local HTTP smoke checks. No external requests or real orders.
$port = (int) (getenv('PORT') ?: 80);
$host = parse_url(getenv('APP_URL') ?: 'http://localhost', PHP_URL_HOST) ?: 'localhost';
function request(string $path): array {
    global $port, $host;
    $context = stream_context_create(['http'=>[
        'method'=>'GET', 'ignore_errors'=>true, 'follow_location'=>0, 'timeout'=>10,
        'header'=>"Host: ".$host."\r\nX-Forwarded-Proto: https\r\n",
    ]]);
    $body = @file_get_contents("http://127.0.0.1:".$port.$path, false, $context);
    $headers = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? []);
    preg_match('/^HTTP\/\S+\s+(\d+)/', $headers[0] ?? '', $match);
    return [(int)($match[1] ?? 0), (string)$body, $headers];
}
for ($attempt=0; $attempt<20; $attempt++) {
    if (request('/ready')[0] === 200) break;
    sleep(1);
}
$failures=0;
foreach (['/ready','/','/ar/default','/ar/default/register','/ar/default/login','/mawkeb/storefront-v1.css'] as $path) {
    [$status,$body] = request($path);
    $ok = $status === 200 && strlen($body)>0;
    echo 'MAWKEB HTTP '.($ok?'OK':'FAIL').": ".$path." status=".$status.PHP_EOL;
    if (!$ok) $failures++;
}
foreach (['/merchant/dashboard','/merchant/products','/merchant/orders','/merchant/settings','/merchant/orders/1/shipment-draft'] as $path) {
    [$status,$body,$headers] = request($path);
    $location = implode(' ', array_filter($headers, fn($header)=>stripos($header,'Location:')===0));
    $ok = in_array($status,[302,303],true) && str_contains($location,'/login');
    echo 'MAWKEB HTTP '.($ok?'OK':'FAIL').": guest protection ".$path." status=".$status.PHP_EOL;
    if (!$ok) $failures++;
}
exit($failures ? 1 : 0);
