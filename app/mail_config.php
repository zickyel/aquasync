<?php
/**
 * Loads environment variables from the project root .env file
 * and returns the Hostinger SMTP configuration.
 */
$envPath = dirname(__DIR__) . '/.env';

if (is_file($envPath) && is_readable($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));

            if (strlen($val) >= 2) {
                $first = $val[0];
                $last  = $val[strlen($val) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $val = substr($val, 1, -1);
                }
            }

            if ($key !== '' && !array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $val;
                putenv("{$key}={$val}");
            }
        }
    }
}

$env = static function (string $key, string $default = ''): string {
    $val = $_ENV[$key] ?? getenv($key);
    return ($val !== false && $val !== null && $val !== '') ? (string)$val : $default;
};

return [
    'host'       => $env('SMTP_HOST', 'smtp.hostinger.com'),
    'port'       => (int)$env('SMTP_PORT', '465'),
    'encryption' => $env('SMTP_ENCRYPTION', 'ssl'),
    'username'   => $env('SMTP_USERNAME'),
    'password'   => $env('SMTP_PASSWORD'),
    'from_email' => $env('SMTP_FROM_EMAIL', $env('SMTP_USERNAME')),
    'from_name'  => $env('SMTP_FROM_NAME', 'AquaSync System'),
];
