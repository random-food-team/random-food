<?php
declare(strict_types=1);

final class RandomFoodOAuthProvider
{
    public static function isConfigured(string $provider): bool
    {
        $settings = self::settings($provider);
        return $settings['client_id'] !== ''
            && $settings['client_secret'] !== ''
            && self::isValidRedirectUri($settings['redirect_uri']);
    }

    public static function start(string $provider): never
    {
        $settings = self::settings($provider);
        if (!self::isConfigured($provider)) {
            throw new RuntimeException('Đăng nhập ' . self::providerName($provider) . ' chưa được cấu hình.');
        }

        $state = bin2hex(random_bytes(32));
        $_SESSION['oauth_state'][$provider] = [
            'value' => $state,
            'created_at' => time(),
        ];

        $parameters = [
            'client_id' => $settings['client_id'],
            'redirect_uri' => $settings['redirect_uri'],
            'response_type' => 'code',
            'state' => $state,
        ];

        if ($provider === 'google') {
            $parameters['scope'] = 'openid email profile';
            $parameters['prompt'] = 'select_account';
            $url = 'https://accounts.google.com/o/oauth2/v2/auth';
        } else {
            $parameters['scope'] = 'email,public_profile';
            $url = 'https://www.facebook.com/dialog/oauth';
        }

        header('Location: ' . $url . '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986), true, 302);
        exit;
    }

    public static function identityFromCallback(string $provider, string $code, string $state): array
    {
        $settings = self::settings($provider);
        $savedState = $_SESSION['oauth_state'][$provider] ?? null;
        unset($_SESSION['oauth_state'][$provider]);

        if (!is_array($savedState)
            || !isset($savedState['value'], $savedState['created_at'])
            || !is_string($savedState['value'])
            || !is_int($savedState['created_at'])
            || $savedState['created_at'] > time()
            || time() - $savedState['created_at'] > 600
            || !hash_equals($savedState['value'], $state)) {
            throw new RuntimeException('Phiên đăng nhập mạng xã hội đã hết hạn. Vui lòng thử lại.');
        }

        if (!self::isConfigured($provider)) {
            throw new RuntimeException('Đăng nhập ' . self::providerName($provider) . ' chưa được cấu hình.');
        }

        $tokenEndpoint = $provider === 'google'
            ? 'https://oauth2.googleapis.com/token'
            : 'https://graph.facebook.com/oauth/access_token';
        $tokenParameters = [
            'client_id' => $settings['client_id'],
            'client_secret' => $settings['client_secret'],
            'redirect_uri' => $settings['redirect_uri'],
            'code' => $code,
        ];
        if ($provider === 'google') {
            $tokenParameters['grant_type'] = 'authorization_code';
        }
        $token = self::requestJson($tokenEndpoint, $provider, $tokenParameters);
        if (!isset($token['access_token']) || !is_string($token['access_token']) || $token['access_token'] === '') {
            throw new RuntimeException('Không thể xác thực tài khoản với ' . self::providerName($provider) . '.');
        }

        if ($provider === 'google') {
            $profile = self::requestJson(
                'https://openidconnect.googleapis.com/v1/userinfo',
                $provider,
                null,
                ['Authorization: Bearer ' . $token['access_token']]
            );
            $emailVerified = $profile['email_verified'] ?? false;
            if (!($emailVerified === true || $emailVerified === 1 || $emailVerified === 'true')) {
                throw new RuntimeException('Tài khoản Google cần có email đã xác minh.');
            }
        } else {
            $profile = self::requestJson(
                'https://graph.facebook.com/me?fields=id,name,email',
                $provider,
                null,
                ['Authorization: Bearer ' . $token['access_token']]
            );
        }

        $email = strtolower(trim((string)($profile['email'] ?? '')));
        $name = trim((string)($profile['name'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Nhà cung cấp không trả về email hợp lệ. Hãy cấp quyền email rồi thử lại.');
        }
        if ($name === '') {
            $name = strstr($email, '@', true) ?: $email;
        }

        return ['email' => $email, 'name' => $name];
    }

    private static function settings(string $provider): array
    {
        if (!in_array($provider, ['google', 'facebook'], true)) {
            throw new RuntimeException('Nhà cung cấp đăng nhập không hợp lệ.');
        }

        $prefix = strtoupper($provider);
        $configPath = __DIR__ . '/oauth.local.php';
        $config = is_file($configPath) ? require $configPath : [];
        if (!is_array($config)) {
            throw new RuntimeException('Cấu hình oauth.local.php không hợp lệ.');
        }
        $providerConfig = $config[$provider] ?? [];
        if (!is_array($providerConfig)) {
            $providerConfig = [];
        }

        return [
            'client_id' => self::configuredValue(
                $providerConfig['client_id'] ?? null,
                self::environmentValue($prefix . '_CLIENT_ID')
            ),
            'client_secret' => self::configuredValue(
                $providerConfig['client_secret'] ?? null,
                self::environmentValue($prefix . '_CLIENT_SECRET')
            ),
            'redirect_uri' => self::redirectUri(
                $provider,
                self::configuredValue(
                    $providerConfig['redirect_uri'] ?? null,
                    self::environmentValue($prefix . '_REDIRECT_URI')
                )
            ),
        ];
    }

    private static function redirectUri(string $provider, string $configuredUri): string
    {
        if ($configuredUri !== '') {
            return $configuredUri;
        }

        $host = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? '')));
        if ($host === '' || preg_match('/[\x00-\x20\x7f]/', $host)) {
            return '';
        }

        $forwardedProto = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || $forwardedProto === 'https'
            || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
        $scheme = $isHttps ? 'https' : 'http';

        $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        $basePath = $basePath === '/' ? '' : $basePath;

        return $scheme . '://' . $host . $basePath . '/oauth-' . rawurlencode($provider) . '-callback';
    }

    private static function configuredValue(mixed $localValue, string $environmentValue): string
    {
        $local = is_string($localValue) ? trim($localValue) : '';
        return $local !== '' ? $local : $environmentValue;
    }

    private static function isValidRedirectUri(string $redirectUri): bool
    {
        if ($redirectUri === '') {
            return false;
        }

        $parts = parse_url($redirectUri);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            return false;
        }

        return in_array(strtolower($parts['scheme']), ['http', 'https'], true);
    }

    private static function environmentValue(string $key): string
    {
        $value = getenv($key);
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }
        if (isset($_ENV[$key]) && is_string($_ENV[$key])) {
            $value = trim($_ENV[$key]);
            if ($value !== '') {
                return $value;
            }
        }
        if (isset($_SERVER[$key]) && is_string($_SERVER[$key])) {
            $value = trim($_SERVER[$key]);
            if ($value !== '') {
                return $value;
            }
        }
        return '';
    }

    private static function providerName(string $provider): string
    {
        return $provider === 'google' ? 'Google' : 'Facebook';
    }

    private static function requestJson(string $url, string $provider, ?array $postFields = null, array $headers = []): array
    {
        if (!extension_loaded('curl')) {
            throw new RuntimeException('Hãy bật extension cURL của PHP để đăng nhập mạng xã hội.');
        }

        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('Không thể khởi tạo kết nối với nhà cung cấp đăng nhập.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
        ];
        if ($postFields !== null) {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = http_build_query($postFields, '', '&', PHP_QUERY_RFC3986);
            $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/x-www-form-urlencoded';
        }
        curl_setopt_array($curl, $options);
        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($curl);
        unset($curl);

        if (!is_string($body)) {
            error_log('OAuth request failed for ' . $provider . ': ' . $curlError);
            throw new RuntimeException('Không thể kết nối tới ' . self::providerName($provider) . '. Vui lòng thử lại.');
        }

        try {
            $response = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            error_log('Invalid OAuth response from ' . $provider . ' (HTTP ' . $status . ').');
            throw new RuntimeException('Phản hồi từ ' . self::providerName($provider) . ' không hợp lệ.', 0, $error);
        }

        if ($status < 200 || $status >= 300 || !is_array($response)) {
            error_log('OAuth request returned HTTP ' . $status . ' for ' . $provider . '.');
            throw new RuntimeException('Không thể xác thực tài khoản với ' . self::providerName($provider) . '.');
        }

        return $response;
    }
}
