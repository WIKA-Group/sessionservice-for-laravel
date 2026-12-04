<?php

namespace WikaGroup\SessionService;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SessionService
{
    private readonly string $tenantId;

    private readonly string $clientId;

    private readonly string $clientSecret;

    private readonly string $baseUrl;

    private readonly string $redirectUri;

    private readonly string $scope;

    private readonly ?string $logoutRedirectUri;

    public function __construct()
    {
        $config = config('sessionservice.connection');

        $this->tenantId = $config['tenant_id'];
        $this->clientId = $config['client_id'];
        $this->clientSecret = $config['secret'];
        $this->baseUrl = rtrim($config['base_url'], '/');
        $this->redirectUri = $config['redirect_uri'];
        $this->scope = $config['scope'];
        $this->logoutRedirectUri = $config['logout_redirect_uri'] ?? null;
    }

    public function getLoginUrl(): string
    {
        return $this->baseUrl . '/session/auth/login?' . http_build_query([
            'redirect_uri' => $this->redirectUri,
        ]);
    }

    public function getLogoutUrl(): string
    {
        return $this->baseUrl . '/session/auth/logout?' . http_build_query([
            'redirect_uri' => $this->logoutRedirectUri ?: route('sessionservice.logout-callback'),
        ]);
    }

    /**
     * JS expression for embedded components (e.g. wire-extender): navigates the host page top-level to the
     * login route and returns to the host page afterwards. Skips the redirect if one was already triggered
     * within $loopGuardSeconds (e.g. session cookie not sent) to prevent redirect loops.
     */
    public function getLoginRedirectScript(int $loopGuardSeconds = 30): string
    {
        $loginUrl = json_encode(route('sessionservice.login'), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $guardMs = $loopGuardSeconds * 1000;

        return <<<JS
            (() => {
                const key = 'sessionservice-login-redirect';
                if (Date.now() - Number(sessionStorage.getItem(key) || 0) < {$guardMs}) return;
                sessionStorage.setItem(key, String(Date.now()));
                window.location.href = {$loginUrl} + '?return=' + encodeURIComponent(window.location.href);
            })()
            JS;
    }

    /**
     * @return array{session_token: string, expires_at: string, user_id: string, email: string, first_name: string, last_name: string, display_name: string}
     *
     * @throws RequestException
     */
    public function exchangeCode(string $code): array
    {
        $token = $this->getClientCredentialsToken();

        return Http::withToken($token)
            ->post($this->baseUrl . '/session/exchange', ['code' => $code])
            ->throw()
            ->json();
    }

    private function getClientCredentialsToken(): string
    {
        return Cache::remember('session-service:cc-token', 3300, function (): string {
            $response = Http::asForm()
                ->post("https://login.microsoftonline.com/{$this->tenantId}/oauth2/v2.0/token", [
                    'grant_type' => 'client_credentials',
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'scope' => $this->scope,
                ])
                ->throw();

            return $response->json('access_token');
        });
    }
}
