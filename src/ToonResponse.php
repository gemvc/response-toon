<?php

declare(strict_types=1);

namespace Gemvc\Response\Toon;

use Gemvc\Response\Contracts\DocumentableResponseInterface;
use Gemvc\Response\Contracts\ResponseDocSpec;
use Gemvc\Response\Contracts\ResponseInterface;

/**
 * TOON (Token-Oriented Object Notation) HTTP response for LLM & AI-native GEMVC endpoints.
 */
class ToonResponse implements ResponseInterface, DocumentableResponseInterface
{
    private string $body;
    private int $statusCode;
    /** @var array<string, string|list<string>> */
    private array $headers;

    /**
     * @param mixed $data Structured array/scalar/object encoded to TOON (or pre-encoded string when `$raw = true`)
     * @param int $statusCode HTTP status code
     * @param array<string, string|list<string>> $headers Additional headers
     * @param bool $raw When true and `$data` is a string, emit `$data` verbatim without re-encoding
     */
    public function __construct(
        mixed $data,
        int $statusCode = 200,
        array $headers = [],
        bool $raw = false,
    ) {
        $this->statusCode = $statusCode;
        $this->body = ($raw && is_string($data)) ? $data : ToonEncoder::encode($data);
        $this->headers = array_merge(['Content-Type' => self::mediaType()], $headers);
    }

    /**
     * @param array<string, string|list<string>> $headers
     */
    public static function ok(mixed $data, array $headers = []): self
    {
        return new self($data, 200, $headers);
    }

    /**
     * @param array<string, string|list<string>> $headers
     */
    public static function created(mixed $data, array $headers = []): self
    {
        return new self($data, 201, $headers);
    }

    public static function error(string $message, int $statusCode = 400): self
    {
        return new self(['error' => $message, 'status' => $statusCode], $statusCode);
    }

    /**
     * @param string|list<string> $value
     */
    public function withHeader(string $name, string|array $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getContentType(): string
    {
        $ct = $this->headers['Content-Type'] ?? self::mediaType();
        return is_string($ct) ? $ct : self::mediaType();
    }

    /**
     * @return array<string, string|list<string>>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function show(): void
    {
        http_response_code($this->statusCode);
        foreach ($this->headers as $name => $value) {
            if (is_array($value)) {
                foreach ($value as $single) {
                    header("{$name}: {$single}", false);
                }
            } else {
                header("{$name}: {$value}", true);
            }
        }
        echo $this->body;
    }

    public function showSwoole(object $response): void
    {
        foreach ($this->headers as $name => $value) {
            if (is_array($value)) {
                foreach ($value as $single) {
                    // @phpstan-ignore-next-line
                    $response->header($name, $single);
                }
            } else {
                // @phpstan-ignore-next-line
                $response->header($name, $value);
            }
        }
        // @phpstan-ignore-next-line
        $response->status($this->statusCode);
        // @phpstan-ignore-next-line
        $response->end($this->body);
    }

    public static function mediaType(): string
    {
        return 'text/toon; charset=utf-8';
    }

    public static function documentExample(mixed $example, int $statusCode = 200): ResponseDocSpec
    {
        $body = is_string($example) && $example !== ''
            ? $example
            : ToonEncoder::encode($example !== [] && $example !== null ? $example : ['status' => 'ok']);

        return new ResponseDocSpec(
            mediaType: self::mediaType(),
            syntaxHint: ResponseDocSpec::SYNTAX_TOON,
            exampleBody: $body,
            statusCode: $statusCode,
        );
    }
}
