<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const SHEET_URL = 'https://script.google.com/macros/s/AKfycbzwV0-R3zEvhqCzlycrhasmbX-dH5V4Wask8xtqPrIqiJgI16TH1xk-J4fDZs9BQV3b/exec';
const OPTIONS = [
    'momento' => ['Executivo ou gestor', 'Especialista', 'Consultor', 'Instrutor', 'Mentor', 'Outro'],
    'objetivo' => ['Iniciar uma nova carreira', 'Construir renda paralela', 'Viver da consultoria', 'Profissionalizar meu negócio atual', 'Escalar'],
    'ja_vende' => ['Ainda não', 'Já realizei alguns projetos', 'Já tenho clientes', 'Tenho uma operação estruturada'],
    'desafio' => ['Definir nicho', 'Montar oferta', 'Criar método', 'Posicionamento', 'Conseguir clientes', 'Vendas', 'Profissionalizar', 'Escalar'],
    'renda_mensal' => ['Até R$ 3 mil/mês', 'R$ 3 mil a R$ 5 mil/mês', 'R$ 5 mil a R$ 10 mil/mês', 'R$ 10 mil a R$ 15 mil/mês', 'R$ 15 mil a R$ 20 mil/mês', 'R$ 20 mil a R$ 30 mil/mês', 'Acima de R$ 30 mil/mês'],
];
const UTMS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'];

function respond(int $status, array $extra = []): void
{
    http_response_code($status);
    echo json_encode(['ok' => $status === 200] + $extra);
    exit;
}

function uuid(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 15) | 64);
    $bytes[8] = chr((ord($bytes[8]) & 63) | 128);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

function payload(array $input): array
{
    $data = [];
    foreach (array_merge(['nome', 'whatsapp', 'email'], array_keys(OPTIONS), ['page_url'], UTMS, ['gclid']) as $key) {
        $data[$key] = is_string($input[$key] ?? null) ? $input[$key] : '';
    }
    $errors = [];
    $data['nome'] = preg_replace('/^\s+|\s+$/u', '', $data['nome']);
    if (!preg_match('/^.{2,}$/uD', $data['nome'])) {
        $errors[] = 'nome';
    }
    $phone = trim($data['whatsapp']);
    $digits = preg_replace('/\D/', '', $phone);
    if (!preg_match('/^\+?[\d ().-]+$/D', $phone) ||
        !preg_match('/^(?:55)?([1-9]{2}\d{8,9})$/D', $digits, $match)) {
        $errors[] = 'whatsapp';
    } else {
        $data['whatsapp'] = '55' . $match[1];
    }
    $data['email'] = trim($data['email']);
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'email';
    }
    foreach (OPTIONS as $key => $choices) {
        if (!in_array($data[$key], $choices, true)) {
            $errors[] = $key;
        }
    }
    if ($errors) {
        respond(422, ['errors' => $errors]);
    }
    $id = $input['lead_id'] ?? '';
    $data['lead_id'] = is_string($id) && preg_match('/^[a-f\d]{8}(?:-[a-f\d]{4}){3}-[a-f\d]{12}$/iD', $id)
        ? strtolower($id) : uuid();
    $date = $input['created_at'] ?? '';
    $data['created_at'] = is_string($date)
        && preg_match('/^(\d{4})-(\d{2})-(\d{2})T(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.\d+)?(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)$/D', $date, $parts)
        && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]) ? $date : gmdate('Y-m-d\TH:i:s\Z');
    $data['origem'] = 'LP do Axon Acelerador';
    $data['test'] = ($input['test'] ?? false) === true;
    return $data;
}

function post(string $url, string $type, string $body, int $timeout, bool $keepPost, bool $requireJsonOk = false): bool
{
    if (!preg_match('~^https?://~i', $url)) {
        return false;
    }
    $header = 'Content-Type: ' . $type;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => [$header],
            CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_POSTREDIR => $keepPost ? CURL_REDIR_POST_ALL : 0,
            CURLOPT_TIMEOUT => $timeout, CURLOPT_RETURNTRANSFER => true,
        ]);
        $result = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $result !== false && $status >= 200 && $status < 300
            && (!$requireJsonOk || (json_decode($result, true)['ok'] ?? null) === true);
    }

    // O Apps Script redireciona para leitura via GET. O Make precisa manter o POST.
    $deadline = microtime(true) + $timeout;
    for ($hop = 0; $hop <= 5; $hop++) {
        $remaining = $deadline - microtime(true);
        if ($remaining <= 0) {
            return false;
        }
        $context = stream_context_create(['http' => [
            'method' => 'POST', 'header' => $header, 'content' => $body,
            'timeout' => $remaining, 'follow_location' => !$keepPost, 'max_redirects' => 6,
        ]]);
        $http_response_header = [];
        $result = @file_get_contents($url, false, $context);
        $location = '';
        $status = 0;
        foreach ($http_response_header as $line) {
            if (preg_match('~^HTTP/\S+ (\d+)~', $line, $m)) {
                $status = (int)$m[1];
            } elseif (stripos($line, 'Location:') === 0) {
                $location = trim(substr($line, 9));
            }
        }
        if (!$keepPost || $status < 300 || $status >= 400 || !$location) {
            return $result !== false && $status >= 200 && $status < 300
                && (!$requireJsonOk || (json_decode($result, true)['ok'] ?? null) === true);
        }
        if ($location[0] === '/') {
            $location = preg_replace('~^(https?://[^/]+).*~', '$1', $url) . $location;
        }
        if (!preg_match('~^https?://~i', $location)) {
            return false;
        }
        $url = $location;
    }
    return false;
}

function sendSheet(string $url, array $data): bool
{
    $boundary = '----Axon' . bin2hex(random_bytes(16));
    $body = '';
    foreach (array_merge(['nome', 'whatsapp', 'email'], array_keys(OPTIONS), UTMS) as $key) {
        $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"$key\"\r\n\r\n" . $data[$key] . "\r\n";
    }
    return post($url, 'multipart/form-data; boundary=' . $boundary, $body . "--$boundary--\r\n", 8, false, true);
}

function recordDirectory(): string
{
    $dir = dirname($_SERVER['DOCUMENT_ROOT']) . '/.axon-acelerador';
    if ((is_dir($dir) || @mkdir($dir, 0700) || is_dir($dir)) && is_writable($dir)) {
        return $dir;
    }
    throw new RuntimeException();
}

function saveRecord(string $path, array $record): void
{
    $json = json_encode($record, JSON_THROW_ON_ERROR);
    if (file_put_contents($path . '.tmp', $json) !== strlen($json)
        || !chmod($path . '.tmp', 0600) || !rename($path . '.tmp', $path)) {
        throw new RuntimeException();
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405);
}
if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
    respond(415);
}
$raw = file_get_contents('php://input', false, null, 0, 16385);
if (strlen($raw) > 16384) {
    respond(413);
}
$input = json_decode($raw, true, 8);
if (!is_array($input) || !empty($input['website'])) {
    respond(422, ['errors' => ['form']]);
}

try {
    $data = payload($input);
    $id = $data['lead_id'];
    $path = recordDirectory() . '/' . $id . '.json';
    $lock = fopen($path . '.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        respond(409);
    }
    // O lock permanece até o fim da requisição, inclusive durante as chamadas externas.
    $record = is_file($path) ? json_decode(file_get_contents($path), true, 8, JSON_THROW_ON_ERROR)
        : ['created_at' => $data['created_at'], 'sheet_attempted' => false, 'accepted' => false, 'data' => $data];
    if ($record['accepted']) {
        respond(200, ['duplicate' => true]);
    }
    $data['created_at'] = $record['created_at'];
    $file = __DIR__ . '/make-config.php';
    $config = is_file($file) ? require $file : [];
    $make = getenv('MAKE_AXON_WEBHOOK_URL') ?: ($_SERVER['MAKE_AXON_WEBHOOK_URL'] ?? '');
    $make = $make ?: ($config['MAKE_AXON_WEBHOOK_URL'] ?? '');
    $make = $make ?: (defined('MAKE_AXON_WEBHOOK_URL') ? MAKE_AXON_WEBHOOK_URL : '');

    if (!$record['sheet_attempted']) {
        $record['sheet_attempted'] = true;
        saveRecord($path, $record);
        try {
            $sheet = $data;
            $sheet['whatsapp'] = $input['whatsapp'];
            $record['sheet_ok'] = sendSheet($config['APPS_SCRIPT_URL'] ?? SHEET_URL, $sheet);
        } catch (Throwable $e) {
            $record['sheet_ok'] = false;
        }
        if (!$record['sheet_ok']) {
            error_log("Axon: falha na planilha para $id");
        }
        saveRecord($path, $record);
    }
    if (!post($make, 'application/json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 15, true)) {
        error_log("Axon: falha no Make para $id");
        respond(502);
    }
    $record['accepted'] = true;
    saveRecord($path, $record);
    respond(200);
} catch (Throwable $e) {
    error_log('Axon: falha interna no processamento');
    respond(500);
}
