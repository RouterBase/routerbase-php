# RouterBase PHP Client

[RouterBase](https://routerbase.com) provides an OpenAI-compatible API at `https://routerbase.com/v1`. This package is a small Composer-ready PHP client for chat completions and model listing.

## Install

```bash
composer require routerbase/client
```

## Usage

```php
<?php

use RouterBase\Client;

$client = new Client(getenv('ROUTERBASE_API_KEY'));

$response = $client->chatCompletion([
    ['role' => 'user', 'content' => 'Explain RouterBase in one sentence.'],
]);

echo $response['choices'][0]['message']['content'] . PHP_EOL;
```

## CLI

```bash
export ROUTERBASE_API_KEY="sk-rb-..."
vendor/bin/routerbase-chat "Write a short RouterBase tagline"
```

## Links

- [RouterBase](https://routerbase.com)
- [RouterBase docs](https://docs.routerbase.com/)
- [Chat completions docs](https://docs.routerbase.com/api-reference/chat-completions)

## License

MIT
