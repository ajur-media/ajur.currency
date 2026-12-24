<?php

declare(strict_types=1);

namespace AJUR\Toolkit\Tests\Support;

use Mj4444\SimpleHttpClient\Contracts\HttpClientInterface;
use Mj4444\SimpleHttpClient\Contracts\HttpRequestInterface;
use Mj4444\SimpleHttpClient\Contracts\HttpResponseInterface;
use Mj4444\SimpleHttpClient\HttpRequest\HttpRequest;
use Mj4444\SimpleHttpClient\HttpResponse\HttpResponse;

final class FakeHttpClient implements HttpClientInterface
{
    /**
     * @var list<HttpRequestInterface>
     */
    public array $requests = [];

    public int $httpCode = 200;
    public string $body = '';
    public ?\Throwable $exception = null;

    public function request(HttpRequestInterface $request): HttpResponseInterface
    {
        $this->requests[] = $request;

        if ($this->exception !== null) {
            throw $this->exception;
        }

        if (!$request instanceof HttpRequest) {
            throw new \LogicException('FakeHttpClient supports only HttpRequest.');
        }

        $url = $request->getUrl();

        return new HttpResponse(
            $request,
            $this->httpCode,
            $url,
            $url,
            null,
            [],
            'application/xml',
            $this->body,
            null
        );
    }
}
