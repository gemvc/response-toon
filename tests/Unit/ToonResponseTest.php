<?php

declare(strict_types=1);

namespace Gemvc\Response\Toon\Tests\Unit;

use Gemvc\Response\Contracts\DocumentableResponseInterface;
use Gemvc\Response\Contracts\ResponseDocSpec;
use Gemvc\Response\Contracts\ResponseInterface;
use Gemvc\Response\Toon\ToonEncoder;
use Gemvc\Response\Toon\ToonResponse;
use PHPUnit\Framework\TestCase;

final class ToonResponseTest extends TestCase
{
    public function testEncodesTabularObjectsAndPrimitiveLists(): void
    {
        $toon = ToonEncoder::encode([
            'count' => 2,
            'tags' => ['php', 'gemvc', 'ai'],
            'users' => [
                ['id' => 1, 'name' => 'Alice', 'active' => true],
                ['id' => 2, 'name' => 'Bob, Jr.', 'active' => false],
            ],
        ]);

        $expected = implode("\n", [
            'count: 2',
            'tags[3]: php,gemvc,ai',
            'users[2]{id,name,active}:',
            '  1,Alice,true',
            '  2,"Bob, Jr.",false',
        ]);

        $this->assertSame($expected, $toon);
    }

    public function testToonResponseImplementsContractsAndSwooleEmission(): void
    {
        $response = ToonResponse::created(['id' => 42, 'status' => 'ready']);

        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertInstanceOf(DocumentableResponseInterface::class, $response);
        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame('text/toon; charset=utf-8', $response->getContentType());
        $this->assertSame("id: 42\nstatus: ready", $response->getBody());

        $capture = new class {
            public int $status = 0;
            public string $body = '';
            /** @var array<string, string> */
            public array $headers = [];
            public function header(string $k, string $v): void { $this->headers[$k] = $v; }
            public function status(int $c): void { $this->status = $c; }
            public function end(string $b): void { $this->body = $b; }
        };
        $response->showSwoole($capture);
        $this->assertSame(201, $capture->status);
        $this->assertSame('text/toon; charset=utf-8', $capture->headers['Content-Type']);
        $this->assertSame("id: 42\nstatus: ready", $capture->body);
    }

    public function testDocumentExampleFormatsArrayAsToon(): void
    {
        $spec = ToonResponse::documentExample([
            'items' => [['id' => 1, 'title' => 'Book']],
        ], 200);

        $this->assertSame('text/toon; charset=utf-8', $spec->mediaType);
        $this->assertSame(ResponseDocSpec::SYNTAX_TOON, $spec->syntaxHint);
        $this->assertSame("items[1]{id,title}:\n  1,Book", $spec->exampleBody);
        $this->assertFalse($spec->isStreaming);
        $this->assertFalse($spec->isBinary);
    }
}
