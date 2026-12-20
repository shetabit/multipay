<?php

namespace Shetabit\Multipay;

use Psr\Http\Message\ServerRequestInterface;

/**
 * The request the gateway sent the payer back to the callback url with.
 *
 * It only holds the data it was created with, so every payment reads its own request,
 * even in a process that handles many requests one after another or at the same time.
 */
final readonly class Request
{
    /**
     * @param array<array-key, mixed> $query the data of the query string, like $_GET
     * @param array<array-key, mixed> $body  the data of the body, like $_POST
     */
    public function __construct(
        private array $query = [],
        private array $body = [],
    ) {
    }

    /**
     * The request in the super globals.
     *
     * They hold the current request only where PHP starts afresh for every request, like PHP-FPM.
     */
    public static function fromGlobals(): self
    {
        return new self($_GET, $_POST);
    }

    /**
     * The given PSR-7 request, like the one a RoadRunner worker receives.
     */
    public static function fromPsr(ServerRequestInterface $request): self
    {
        return new self($request->getQueryParams(), (array) $request->getParsedBody());
    }

    /**
     * A field of the body, or of the query string when the body has none, like $_REQUEST.
     */
    public function input(string $name) : mixed
    {
        return array_key_exists($name, $this->body) ? $this->body[$name] : $this->get($name);
    }

    /**
     * A field of the body.
     */
    public function post(string $name) : mixed
    {
        return $this->body[$name] ?? null;
    }

    /**
     * A field of the query string.
     */
    public function get(string $name) : mixed
    {
        return $this->query[$name] ?? null;
    }

    /**
     * Every field of the body.
     *
     * @return array<array-key, mixed>
     */
    public function postData() : array
    {
        return $this->body;
    }
}
