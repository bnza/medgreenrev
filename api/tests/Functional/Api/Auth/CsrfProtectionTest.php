<?php

namespace App\Tests\Functional\Api\Auth;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use ApiPlatform\Symfony\Bundle\Test\Client;
use App\Tests\Functional\ApiTestRequestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Regression tests for the CSRF invariants of the API (see docs/dev/security-csrf.md):
 * - the JWT is accepted from the Authorization header only, never from a cookie;
 * - refresh tokens are accepted from a JSON body only (never from a cookie, the query string or a form body);
 * - non-JSON bodies (what a cross-site HTML form can send) cannot authenticate or write;
 * - CORS never allows credentials.
 */
class CsrfProtectionTest extends ApiTestCase
{
    use ApiTestRequestTrait;

    private const string ALLOWED_ORIGIN = 'http://localhost:3000';
    private const string SITES_URL = '/api/data/archaeological_sites';

    protected function setUp(): void
    {
        parent::setUp();
        static::$alwaysBootKernel = false;
        $this->parameterBag = self::getContainer()->get(ParameterBagInterface::class);
    }

    protected function tearDown(): void
    {
        $this->parameterBag = null;
        parent::tearDown();
    }

    /**
     * @return array{token: string, refresh_token: string}
     */
    private function login(Client $client, string $username = 'user_editor'): array
    {
        $response = $this->apiRequest($client, 'POST', '/api/login', [
            'json' => [
                'email' => "$username@example.com",
                'password' => $this->parameterBag->get("app.alice.parameters.{$username}_pw"),
            ],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $data = $response->toArray();
        $this->assertArrayHasKey('token', $data);
        $this->assertArrayHasKey('refresh_token', $data);

        return $data;
    }

    private function setCookie(Client $client, string $name, string $value): void
    {
        $client->getKernelBrowser()->getCookieJar()->set(new Cookie($name, $value));
    }

    private function jsonRefresh(Client $client, string $refreshToken): ResponseInterface
    {
        return $client->request('POST', '/api/token/refresh', [
            'json' => ['refresh_token' => $refreshToken],
        ]);
    }

    private function assertNoTokenIssued(ResponseInterface $response): void
    {
        $this->assertNotSame(200, $response->getStatusCode());
        $content = $response->getContent(false);
        $data = json_decode($content, true);
        if (is_array($data)) {
            $this->assertArrayNotHasKey('token', $data);
            $this->assertArrayNotHasKey('refresh_token', $data);
        }
    }

    private function getSitePayload(): array
    {
        return [
            'code' => $this->generateRandomSiteCode(),
            'name' => 'CSRF test site '.uniqid(),
            'description' => 'CSRF test site',
            'region' => $this->getVocabulary('regions')[0]['@id'],
        ];
    }

    // JWT access token

    public function testWriteWithAuthorizationHeaderSucceeds(): void
    {
        $client = self::createClient();
        $token = $this->login($client)['token'];

        $response = $this->createTestSite($client, $token);

        $this->assertSame(201, $response->getStatusCode());
    }

    public static function jwtCookieProvider(): array
    {
        return [
            'lexik default cookie name' => ['BEARER', false],
            'nuxt-auth token cookie' => ['auth.token', true],
            'nuxt-auth token cookie (php mangled name)' => ['auth_token', true],
        ];
    }

    #[DataProvider('jwtCookieProvider')]
    public function testWriteWithJwtInCookieOnlyIsRejected(string $cookieName, bool $withBearerPrefix): void
    {
        $client = self::createClient();
        $token = $this->login($client)['token'];
        $this->setCookie($client, $cookieName, $withBearerPrefix ? "Bearer $token" : $token);

        $response = $this->apiRequest($client, 'POST', self::SITES_URL, [
            'json' => $this->getSitePayload(),
        ]);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testJwtInQueryStringIsRejected(): void
    {
        $client = self::createClient();
        $token = $this->login($client)['token'];

        $response = $this->apiRequest($client, 'GET', '/api/users/me?bearer='.urlencode($token));

        $this->assertSame(401, $response->getStatusCode());
    }

    public static function nonJsonContentTypeProvider(): array
    {
        return [
            'form urlencoded' => ['application/x-www-form-urlencoded'],
            'text plain' => ['text/plain'],
        ];
    }

    #[DataProvider('nonJsonContentTypeProvider')]
    public function testLoginWithNonJsonBodyIssuesNoToken(string $contentType): void
    {
        $client = self::createClient();
        $email = 'user_editor@example.com';
        $password = $this->parameterBag->get('app.alice.parameters.user_editor_pw');

        $body = 'application/x-www-form-urlencoded' === $contentType
            ? http_build_query(['email' => $email, 'password' => $password])
            : json_encode(['email' => $email, 'password' => $password]);

        $response = $client->request('POST', '/api/login', [
            'headers' => ['Content-Type' => $contentType],
            'body' => $body,
        ]);

        $this->assertNoTokenIssued($response);
    }

    #[DataProvider('nonJsonContentTypeProvider')]
    public function testWriteWithNonJsonBodyIsRejected(string $contentType): void
    {
        $client = self::createClient();
        $token = $this->login($client)['token'];
        $payload = $this->getSitePayload();
        $body = 'application/x-www-form-urlencoded' === $contentType
            ? http_build_query($payload)
            : json_encode($payload);

        // Even with the victim's JWT in a cookie, a form-like request cannot write.
        $this->setCookie($client, 'auth.token', "Bearer $token");
        $response = $client->request('POST', self::SITES_URL, [
            'headers' => ['Content-Type' => $contentType],
            'body' => $body,
        ]);
        $this->assertContains($response->getStatusCode(), [401, 415]);

        // Even an authenticated request cannot write with a body an HTML form can produce.
        $response = $client->request('POST', self::SITES_URL, [
            'headers' => [
                'Content-Type' => $contentType,
                'Authorization' => "Bearer $token",
            ],
            'body' => $body,
        ]);
        $this->assertSame(415, $response->getStatusCode());
    }

    // CORS

    public function testPreflightFromAllowedOriginDoesNotAllowCredentials(): void
    {
        $client = self::createClient();

        $response = $client->request('OPTIONS', self::SITES_URL, [
            'headers' => [
                'Origin' => self::ALLOWED_ORIGIN,
                'Access-Control-Request-Method' => 'POST',
                'Access-Control-Request-Headers' => 'authorization, content-type',
            ],
        ]);

        $headers = $response->getHeaders(false);
        $this->assertSame(self::ALLOWED_ORIGIN, $headers['access-control-allow-origin'][0] ?? null);
        $this->assertStringContainsStringIgnoringCase('authorization', $headers['access-control-allow-headers'][0] ?? '');
        $this->assertArrayNotHasKey('access-control-allow-credentials', $headers);
    }

    public function testPreflightFromForeignOriginIsNotAllowed(): void
    {
        $client = self::createClient();

        $response = $client->request('OPTIONS', self::SITES_URL, [
            'headers' => [
                'Origin' => 'https://localhost.attacker.example',
                'Access-Control-Request-Method' => 'POST',
                'Access-Control-Request-Headers' => 'authorization, content-type',
            ],
        ]);

        $headers = $response->getHeaders(false);
        $this->assertArrayNotHasKey('access-control-allow-origin', $headers);
        $this->assertArrayNotHasKey('access-control-allow-credentials', $headers);
    }

    // Refresh token

    public function testRefreshWithJsonBodySucceeds(): void
    {
        $client = self::createClient();
        $refreshToken = $this->login($client)['refresh_token'];

        $response = $this->jsonRefresh($client, $refreshToken);

        $this->assertSame(200, $response->getStatusCode());
        $data = $response->toArray();
        $this->assertArrayHasKey('token', $data);
        $this->assertArrayHasKey('refresh_token', $data);
        // single_use: the token has been rotated
        $this->assertNotSame($refreshToken, $data['refresh_token']);
        $this->assertNoTokenIssued($this->jsonRefresh($client, $refreshToken));
    }

    public static function rejectedRefreshTokenVectorProvider(): array
    {
        return [
            'refresh_token cookie' => ['cookie:refresh_token'],
            'nuxt-auth refresh cookie' => ['cookie:auth.refresh-token'],
            'nuxt-auth refresh cookie (php mangled name)' => ['cookie:auth_refresh-token'],
            'GET query string' => ['query:GET'],
            'POST query string' => ['query:POST'],
            'form urlencoded body' => ['form'],
            'text plain JSON body' => ['text'],
        ];
    }

    #[DataProvider('rejectedRefreshTokenVectorProvider')]
    public function testRefreshTokenOutsideJsonBodyIsRejected(string $vector): void
    {
        $client = self::createClient();
        $refreshToken = $this->login($client)['refresh_token'];

        [$kind, $arg] = array_pad(explode(':', $vector, 2), 2, null);
        $response = match ($kind) {
            'cookie' => (function () use ($client, $arg, $refreshToken) {
                $this->setCookie($client, $arg, $refreshToken);

                return $client->request('POST', '/api/token/refresh');
            })(),
            'query' => $client->request($arg, '/api/token/refresh?refresh_token='.urlencode($refreshToken)),
            'form' => $client->request('POST', '/api/token/refresh', [
                'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
                'body' => http_build_query(['refresh_token' => $refreshToken]),
            ]),
            'text' => $client->request('POST', '/api/token/refresh', [
                'headers' => ['Content-Type' => 'text/plain'],
                'body' => json_encode(['refresh_token' => $refreshToken]),
            ]),
        };

        $this->assertNoTokenIssued($response);

        // The rejected attempt must not have rotated (single_use) or deleted the token.
        $client->getKernelBrowser()->getCookieJar()->clear();
        $this->assertSame(200, $this->jsonRefresh($client, $refreshToken)->getStatusCode());
    }

    public function testInvalidateWithJsonBodyDeletesRefreshToken(): void
    {
        $client = self::createClient();
        $tokens = $this->login($client);

        $response = $client->request('POST', '/api/token/invalidate', [
            'headers' => ['Authorization' => "Bearer {$tokens['token']}"],
            'json' => ['refresh_token' => $tokens['refresh_token']],
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertNoTokenIssued($this->jsonRefresh($client, $tokens['refresh_token']));
    }

    public static function rejectedInvalidateVectorProvider(): array
    {
        return [
            'GET query string' => ['query'],
            'refresh_token cookie' => ['cookie'],
            'form urlencoded body' => ['form'],
        ];
    }

    #[DataProvider('rejectedInvalidateVectorProvider')]
    public function testInvalidateWithRefreshTokenOutsideJsonBodyDoesNotDeleteIt(string $vector): void
    {
        $client = self::createClient();
        $tokens = $this->login($client);
        $headers = ['Authorization' => "Bearer {$tokens['token']}"];

        $response = match ($vector) {
            'query' => $client->request('GET', '/api/token/invalidate?refresh_token='.urlencode($tokens['refresh_token']), [
                'headers' => $headers,
            ]),
            'cookie' => (function () use ($client, $tokens, $headers) {
                $this->setCookie($client, 'refresh_token', $tokens['refresh_token']);

                return $client->request('POST', '/api/token/invalidate', ['headers' => $headers]);
            })(),
            'form' => $client->request('POST', '/api/token/invalidate', [
                'headers' => $headers + ['Content-Type' => 'application/x-www-form-urlencoded'],
                'body' => http_build_query(['refresh_token' => $tokens['refresh_token']]),
            ]),
        };

        $this->assertSame(400, $response->getStatusCode());

        $client->getKernelBrowser()->getCookieJar()->clear();
        $this->assertSame(200, $this->jsonRefresh($client, $tokens['refresh_token'])->getStatusCode());
    }
}
