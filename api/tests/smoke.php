<?php

declare(strict_types=1);

// composer test — контракт із docs/API.md у вигляді коду.
// Скрипт створює тимчасову базу, запускає вбудований сервер PHP і перевіряє кожен ендпоінт
// справжніми HTTP-запитами. Поки є хоч один ✗ — задача не готова.

$root = dirname(__DIR__);
$port = 8097;
$base = "http://127.0.0.1:$port";
$origin = 'http://localhost:5173';

// окрема база, щоб тести не змішувалися з вашими замовленнями
$dbFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazar-test-' . getmypid() . '.sqlite';
@unlink($dbFile);
$env = array_merge(getenv(), ['DB_DSN' => "sqlite:$dbFile", 'CORS_ORIGIN' => $origin]);

// 1. база
$init = proc_open([PHP_BINARY, "$root/bin/init-db.php"], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $env);
$initOut = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
if (proc_close($init) !== 0) {
    fwrite(STDERR, "Не вдалося створити тестову базу:\n$initOut");
    exit(1);
}

// 2. сервер (вивід сервера — у нікуди, щоб не змішувався з результатами)
$null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
$server = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:$port", '-t', "$root/public", "$root/public/index.php"],
    [1 => ['file', $null, 'w'], 2 => ['file', $null, 'w']],
    $pipes,
    $root,
    $env,
);
register_shutdown_function(function () use ($server, $dbFile) {
    proc_terminate($server);
    proc_close($server);
    @unlink($dbFile);
});
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
    usleep(100_000);
}

/** @return array{status: int, headers: array<string, string>, json: mixed} */
function http(string $method, string $url, ?string $body = null): array
{
    $context = stream_context_create(['http' => [
        'method' => $method,
        'header' => "Content-Type: application/json\r\nOrigin: http://localhost:5173\r\n",
        'content' => $body ?? '',
        'ignore_errors' => true, // 4xx/5xx — теж відповідь, а не виняток
        'timeout' => 5,
    ]]);
    $raw = @file_get_contents($url, false, $context);
    $lines = $http_response_header ?? [];
    $status = preg_match('#HTTP/\S+ (\d{3})#', $lines[0] ?? '', $m) ? (int) $m[1] : 0;
    $headers = [];
    foreach (array_slice($lines, 1) as $line) {
        [$name, $value] = array_map('trim', explode(':', $line, 2)) + [1 => ''];
        $headers[strtolower($name)] = $value;
    }

    return ['status' => $status, 'headers' => $headers, 'json' => json_decode((string) $raw, true)];
}

$failed = 0;
function check(string $name, bool $ok, string $details = ''): void
{
    global $failed;
    echo ($ok ? '✓ ' : '✗ ') . $name . ($ok || $details === '' ? '' : "  → $details") . PHP_EOL;
    $failed += $ok ? 0 : 1;
}

$order = fn (array $data) => http('POST', "$base/api/orders", json_encode($data, JSON_UNESCAPED_UNICODE));

// ----- каталог -----
$r = http('GET', "$base/api/products");
$products = is_array($r['json']) ? $r['json'] : [];
$byId = array_column($products, null, 'id');
check('GET /api/products → 200 і 16 товарів', $r['status'] === 200 && count($products) === 16, "{$r['status']}, " . count($products));
check(
    'відповідь — JSON у форматі каталогу (imageSmall, createdAt, ціна — число)',
    str_starts_with($r['headers']['content-type'] ?? '', 'application/json')
        && isset($products[0]['imageSmall'], $products[0]['createdAt']) && is_int($products[0]['price'] ?? null),
);

$r = http('GET', "$base/api/products?category=" . rawurlencode('Електроніка'));
$cats = array_unique(array_column($r['json'] ?? [], 'category'));
check('GET ?category=Електроніка → лише електроніка', $r['status'] === 200 && $cats === ['Електроніка'], implode(',', $cats));

$r = http('GET', "$base/api/products?category=" . rawurlencode('Електроніка') . '&city=' . rawurlencode('Київ'));
$wrong = array_filter($r['json'] ?? [], fn ($p) => $p['city'] !== 'Київ' || $p['category'] !== 'Електроніка');
check('GET ?category=…&city=Київ → обидва фільтри разом', $r['status'] === 200 && $r['json'] && !$wrong);

$r = http('GET', "$base/api/products?category=" . rawurlencode("' OR '1'='1"));
check("SQL-ін'єкція в category → 0 товарів", $r['status'] === 200 && $r['json'] === [], count($r['json'] ?? []) . ' товарів');

$r = http('GET', "$base/api/products/p1");
check('GET /api/products/p1 → 200 і цей товар', $r['status'] === 200 && ($r['json']['id'] ?? null) === 'p1');

$r = http('GET', "$base/api/products/999");
check('GET /api/products/999 → 404 з полем error', $r['status'] === 404 && isset($r['json']['error']), (string) $r['status']);

// ----- власні ендпоінти: схожі товари й промокоди -----
$r = http('GET', "$base/api/products/p1/related");
$rel = $r['json'] ?? [];
check(
    'GET /api/products/p1/related → до 4 товарів тієї ж категорії без самого товару',
    $r['status'] === 200 && count($rel) > 0 && count($rel) <= 4
        && array_unique(array_column($rel, 'category')) === [$byId['p1']['category']]
        && !in_array('p1', array_column($rel, 'id'), true),
);
check('GET /api/products/999/related → 404', http('GET', "$base/api/products/999/related")['status'] === 404);

$r = http('GET', "$base/api/promo-codes/kpi2026");
check('GET /api/promo-codes/kpi2026 → 200, регістр не важливий', $r['status'] === 200 && ($r['json']['code'] ?? '') === 'KPI2026' && ($r['json']['minTotal'] ?? 0) === 1000);
check('GET /api/promo-codes/NOPE → 404', http('GET', "$base/api/promo-codes/NOPE")['status'] === 404);

// ----- замовлення -----
$client = [
    'customer' => 'Олена Коваленко', 'phone' => '+380 50 123 45 67', 'email' => 'test@example.com',
    'delivery' => 'nova', 'city' => 'Київ', 'address' => 'Відділення №12', 'payment' => 'cash', 'comment' => '',
];
$p1 = $byId['p1']['price'];
$p3 = $byId['p3']['price'];

$r = $order($client + ['items' => [['id' => 'p1', 'qty' => 2, 'price' => 1], ['id' => 'p3', 'qty' => 1]], 'total' => 1]);
check(
    'POST /api/orders → 201, сума з бази (ціна 1 ₴ з кошика ігнорується)',
    $r['status'] === 201 && ($r['json']['total'] ?? null) === 2 * $p1 + $p3 && ($r['json']['count'] ?? 0) === 3,
    json_encode($r['json']),
);

$r = $order($client + ['items' => [['id' => 'p1', 'qty' => 2]], 'promo' => 'KPI2026']);
$expected = (int) round(2 * $p1 * 0.15);
check('промокод −15% → знижку рахує сервер', $r['status'] === 201 && ($r['json']['discount'] ?? null) === $expected, json_encode($r['json']));

$r = $order($client + ['items' => [['id' => 'p1', 'qty' => 2]], 'promo' => 'MINUS300']);
check('промокод −300 ₴ від 2 000 ₴ → фіксована знижка', $r['status'] === 201 && ($r['json']['discount'] ?? null) === 300, json_encode($r['json']));

$r = $order($client + ['items' => [['id' => 'p3', 'qty' => 1]], 'promo' => 'KPI2026']);
check('сума менша за поріг промокоду → знижка 0', $r['status'] === 201 && ($r['json']['discount'] ?? null) === 0, json_encode($r['json']));

$r = $order($client + ['items' => [['id' => 'p1', 'qty' => 1]], 'promo' => 'NOPE']);
check('вигаданий промокод → 422', $r['status'] === 422 && isset($r['json']['errors']['promo']));

$r = $order(['items' => []]);
check(
    'POST з порожніми полями → 422 і помилка для кожного поля',
    $r['status'] === 422 && array_keys($r['json']['errors'] ?? []) === ['customer', 'phone', 'email', 'delivery', 'payment', 'items'],
    json_encode($r['json'], JSON_UNESCAPED_UNICODE),
);

$r = $order(['city' => '', 'address' => ''] + $client + ['items' => [['id' => 'p1', 'qty' => 1]]]);
check('Нова пошта без міста й відділення → 422', $r['status'] === 422 && isset($r['json']['errors']['city'], $r['json']['errors']['address']));

$r = $order(['delivery' => 'pickup', 'city' => '', 'address' => ''] + $client + ['items' => [['id' => 'p1', 'qty' => 1]]]);
check('самовивіз без адреси → 201', $r['status'] === 201, (string) $r['status']);

$bad = [0, 11, -1, '2', 1.5];
$statuses = array_map(fn ($qty) => $order($client + ['items' => [['id' => 'p1', 'qty' => $qty]]])['status'], $bad);
check('кількість 0, 11, −1, "2", 1.5 → 422', array_unique($statuses) === [422], implode(',', $statuses));

$r = $order($client + ['items' => [['id' => 'nope', 'qty' => 1]]]);
check('товару немає в каталозі → 422', $r['status'] === 422 && isset($r['json']['errors']['items']));

check('POST з некоректним JSON → 400', http('POST', "$base/api/orders", '{не json')['status'] === 400);

// у базі рівно 5 прийнятих замовлень: відхилені нічого не записали
$pdo = new PDO("sqlite:$dbFile");
$saved = $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$phone = $pdo->query('SELECT phone FROM orders LIMIT 1')->fetchColumn();
check('у базі лише прийняті замовлення, телефон — +380XXXXXXXXX', (int) $saved === 5 && $phone === '+380501234567', "$saved, $phone");
$pdo = null;

// ----- правила HTTP -----
$r = http('DELETE', "$base/api/products");
check('DELETE /api/products → 405 і заголовок Allow', $r['status'] === 405 && ($r['headers']['allow'] ?? '') === 'GET');

$r = http('GET', "$base/api/src/Database.php");
check('невідомий шлях (і код сервера) → 404 JSON', $r['status'] === 404 && isset($r['json']['error']));

$r = http('OPTIONS', "$base/api/orders");
check(
    'OPTIONS (preflight) → 204 + CORS',
    $r['status'] === 204 && ($r['headers']['access-control-allow-origin'] ?? '') === $origin
        && str_contains($r['headers']['access-control-allow-methods'] ?? '', 'POST'),
);

echo PHP_EOL . ($failed ? "✗ Не пройдено: $failed" : 'Усе зелене') . PHP_EOL;
exit($failed ? 1 : 0);
