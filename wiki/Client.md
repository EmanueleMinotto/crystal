The `client` service sends HTTP requests to other servers: APIs, webhooks...
It uses the `curl` extension when available, PHP streams otherwise (they need `allow_url_fopen`). No dependencies to install.

```php
$mf->get('/weather/{city}', function ($city, $client, $response) {
    $weather = $client->get('https://api.example.com/weather', [
        'query' => ['city' => $city],
        'bearer' => getenv('WEATHER_TOKEN'),
        'timeout' => 5,
    ]);

    if (!$weather->ok()) {
        return $response->json(['error' => 'Weather service unavailable'], 502);
    }

    return $weather->json();
});
```

## Requests

`get()`, `post()`, `put()`, `patch()` and `delete()` take the URL and the options, `request($method, $url, $options)` any method:

```php
$client->post('https://api.example.com/users', ['json' => ['name' => 'Alice']]);
$client->post('https://example.com/login', ['form' => ['user' => 'alice', 'password' => 'secret']]);
$client->put('https://example.com/file', ['body' => $content, 'headers' => ['Content-Type' => 'text/plain']]);
```

| Option | Description |
| --- | --- |
| `query` | array added to the query string |
| `headers` | array of `name => value` |
| `json` | data sent as JSON (`Content-Type` and `Accept` headers are added unless set) |
| `form` | array sent as `application/x-www-form-urlencoded` |
| `body` | raw body |
| `bearer` | token of the `Authorization` header |
| `timeout` | seconds, `10` by default |
| `redirects` | maximum redirects followed, `5` by default, `0` to follow none |
| `retries` | other attempts after a connection error or a 429, 502, 503 or 504 status, `0` by default |
| `retry_delay` | milliseconds before the first retry, doubled on each one, `200` by default |
| `curl` | `false` to use PHP streams even when the `curl` extension is available |

Unknown options, invalid headers and URLs that aren't absolute `http` or `https` ones throw an `InvalidArgumentException`.

## Responses

| Method | Description |
| --- | --- |
| `status()` / `ok()` | status code, whether it's 2xx |
| `header($name)` / `headers()` | names are case insensitive in `header()`, lowercase in `headers()` |
| `body()` | the body as a string |
| `json()` | the decoded JSON body, `null` when it isn't valid JSON |

Error statuses (4xx and 5xx) aren't exceptions, check `ok()`.
When the server can't be reached (or the timeout expires) a `RuntimeException` is thrown.

## Security

-   the certificates of HTTPS servers are verified
-   only `http` and `https` are allowed, also in redirects
-   don't build the URL from the input of a user without checking it: the server would make requests where the visitor wants (SSRF), for example to your internal network
-   retries repeat the whole request, use them with idempotent requests (GET, PUT, DELETE)
