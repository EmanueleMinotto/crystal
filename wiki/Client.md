The `client` service sends HTTP requests to other servers (APIs, webhooks, ...) with the `curl` extension when available, otherwise PHP streams (`allow_url_fopen`).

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
| `max_size` | maximum size of the body in bytes, the request fails with a `RuntimeException` when the response is larger; `0` (no limit) by default |
| `public_only` | `true` to refuse hosts with private or reserved addresses, see [Security](#security); needs `curl`, `false` by default |

Unknown options, invalid headers and URLs that aren't absolute `http` or `https` throw `InvalidArgumentException`.

## Responses

| Method | Description |
| --- | --- |
| `status()` / `ok()` | status code, whether it's 2xx |
| `header($name)` / `headers()` | names are case insensitive in `header()`, lowercase in `headers()` |
| `body()` | the body as a string |
| `json()` | the decoded JSON body, `null` when it isn't valid JSON |

4xx and 5xx statuses aren't exceptions: check `ok()`. An unreachable server or a timeout throws `RuntimeException`.

## Security

-   the certificates of HTTPS servers are verified
-   only `http` and `https` are allowed, also in redirects
-   with PHP streams redirects are followed one by one, and `Authorization`, `Proxy-Authorization` and `Cookie` aren't sent to another host; with `curl` it depends on the version of libcurl (`public_only` removes them with any version)
-   don't build the URL from user input without checking it, or visitors can make your server request anything, like your internal network (SSRF). With `'public_only' => true` a host resolving to a private or reserved address (`127.0.0.1`, `10.0.0.0/8`, `192.168.0.0/16`, `169.254.169.254` of the clouds, `100.64.0.0/10`, `::1`, ...) throws `RuntimeException`. The check is repeated at every redirect, redirects are followed one by one, `Authorization`, `Proxy-Authorization` and `Cookie` aren't sent to another host and the connection goes to the address that was checked, so the name can't change it meanwhile. Names are resolved to IPv4 addresses (IPv6 addresses written in the URL are accepted), a name with only IPv6 addresses is refused. It needs the `curl` extension
-   retries repeat the whole request, use them with idempotent requests (GET, PUT, DELETE)
