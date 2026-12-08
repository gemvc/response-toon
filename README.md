# gemvc/response-toon

**TOON (Token-Oriented Object Notation)** HTTP response package for [GEMVC](https://gemvc.de) — designed for AI agents and LLM-consumed APIs to cut token usage by 30–60% vs JSON.

## Installation

```bash
composer require gemvc/response-toon
```

## Usage

```php
use Gemvc\Response\Toon\ToonResponse;

public function list(): ToonResponse
{
    return ToonResponse::ok([
        'users' => [
            ['id' => 1, 'name' => 'Alice', 'role' => 'admin'],
            ['id' => 2, 'name' => 'Bob', 'role' => 'user'],
        ],
    ]);
}
```

Output (`Content-Type: text/toon; charset=utf-8`):
```text
users[2]{id,name,role}:
  1,Alice,admin
  2,Bob,user
```

Automatically integrates with GEMVC `ApiRequestDispatcher`, Apache/Nginx/FrankenPHP/OpenSwoole emitters, APM, and `ApiDocGenerator` (`DocumentableResponseInterface`).

## License

MIT
