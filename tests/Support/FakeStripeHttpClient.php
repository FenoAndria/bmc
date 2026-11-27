<?php

namespace Tests\Support;

use Closure;
use RuntimeException;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;
use Stripe\Util\CaseInsensitiveArray;

/**
 * Replaces the Stripe SDK's HTTP layer so tests run the real SDK code without network access.
 * Any request without a stubbed response fails the test.
 */
class FakeStripeHttpClient implements ClientInterface
{
    /** @var array<string, array{0: int, 1: array<string, mixed>|Closure(int): array<string, mixed>}> */
    private array $responses = [];

    /** @var list<array{method: string, path: string, headers: array<int, string>, params: array<string, mixed>}> */
    public array $requests = [];

    public static function install(): self
    {
        $client = new self;
        ApiRequestor::setHttpClient($client);

        return $client;
    }

    public static function uninstall(): void
    {
        ApiRequestor::setHttpClient(CurlClient::instance());
    }

    /**
     * @param  array<string, mixed>|Closure(int): array<string, mixed>  $body  A closure receives the call number (1, 2…).
     */
    public function stub(string $method, string $path, array|Closure $body, int $status = 200): self
    {
        $this->responses[strtoupper($method).' '.$path] = [$status, $body];

        return $this;
    }

    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
    {
        $path = (string) parse_url($absUrl, PHP_URL_PATH);
        $key = strtoupper($method).' '.$path;

        $this->requests[] = ['method' => strtoupper($method), 'path' => $path, 'headers' => $headers, 'params' => $params];

        if (! isset($this->responses[$key])) {
            throw new RuntimeException("Unexpected Stripe request: {$key}");
        }

        [$status, $body] = $this->responses[$key];

        if ($body instanceof Closure) {
            $calls = count(array_filter($this->requests, fn (array $request) => $key === $request['method'].' '.$request['path']));
            $body = $body($calls);
        }

        return [json_encode($body), $status, new CaseInsensitiveArray(['request-id' => 'req_test'])];
    }
}
