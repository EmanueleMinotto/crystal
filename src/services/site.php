<?php

/**
 * Route callbacks for the files that describe a website to the machines: the health
 * check of the monitoring tools, `/.well-known/security.txt` (RFC 9116), `robots.txt`
 * (RFC 9309) and the XML sitemap (sitemaps.org).
 *
 * Each method returns a route callback:
 *
 *     $mf->get('/health', $mf('site')->health(['database' => function () { return true; }]));
 *     $mf->get('/robots\.txt', $mf('site')->robots(['*' => ['disallow' => ['/admin']]]));
 */
$deps['site'] = new class ($deps) {
    /**
     * Dynamic set of dependencies, used to retrieve the response service.
     *
     * @var array
     */
    private $deps;

    /**
     * @param array $deps Dynamic set of dependencies.
     */
    public function __construct(array &$deps = [])
    {
        $this->deps = &$deps;
    }

    /**
     * Health check of the application, for load balancers and monitoring tools: the response is
     * JSON (`application/health+json`, IETF draft "Health Check Response Format for HTTP APIs") with
     * the `status` `pass`, `warn` or `fail`, and 503 when it fails.
     *
     * Every check is a callback returning `true` (or nothing) when it passes, `false` when it fails
     * or the status as a string (`pass`, `warn`, `fail`). A check throwing an exception fails.
     *
     * Options:
     *
     *   details  bool  show the status of each check, and not only the total (default false: the names
     *                  of the services are information for who attacks them)
     *
     * @param callable[] $checks  Name => callback
     * @param array      $options See above
     *
     * @return callable
     */
    public function health(array $checks = [], array $options = [])
    {
        return function () use ($checks, $options) {
            $order = ['pass' => 0, 'warn' => 1, 'fail' => 2];
            $total = 'pass';
            $details = [];

            foreach ($checks as $name => $check) {
                try {
                    $result = call_user_func($check);
                    $status = is_string($result) && isset($order[strtolower($result)]) ? strtolower($result) : (false === $result ? 'fail' : 'pass');
                } catch (\Throwable $exception) {
                    $status = 'fail';
                }

                $details[$name] = [['status' => $status]];

                if ($order[$status] > $order[$total]) {
                    $total = $status;
                }
            }

            $body = ['status' => $total];

            if (!empty($options['details']) && !empty($details)) {
                $body['checks'] = $details;
            }

            return $this->service('response')
                ->json($body, 'fail' === $total ? 503 : 200)
                ->setHeader('Content-Type', 'application/health+json')
                ->setHeader('Cache-Control', 'no-store');
        };
    }

    /**
     * The `security.txt` file, where the researchers who find a vulnerability learn how to report it (RFC 9116):
     * serve it at `/.well-known/security.txt`.
     *
     * Fields: `contact` (required, an address, `mailto:`, `tel:` or `https:` one, or a list), `expires` (required,
     * a date: the file shouldn't be trusted after it, renew it), `encryption`, `acknowledgments`, `preferred_languages`
     * (a list), `canonical`, `policy`, `hiring` and `csaf`.
     *
     * @param array $fields See above
     *
     * @return callable
     *
     * @throws InvalidArgumentException When `contact` or `expires` are missing or not valid, or a value has line breaks
     */
    public function securityTxt(array $fields)
    {
        if (empty($fields['contact']) || empty($fields['expires'])) {
            throw new InvalidArgumentException('security.txt needs the "contact" and "expires" fields.');
        }

        $expires = $fields['expires'] instanceof \DateTimeInterface ? $fields['expires']->getTimestamp() : (is_int($fields['expires']) ? $fields['expires'] : strtotime((string) $fields['expires']));

        if (false === $expires) {
            throw new InvalidArgumentException('The "expires" field of security.txt must be a date.');
        }

        $lines = [];
        $names = [
            'contact' => 'Contact',
            'expires' => 'Expires',
            'encryption' => 'Encryption',
            'acknowledgments' => 'Acknowledgments',
            'preferred_languages' => 'Preferred-Languages',
            'canonical' => 'Canonical',
            'policy' => 'Policy',
            'hiring' => 'Hiring',
            'csaf' => 'CSAF',
        ];

        foreach ($names as $key => $name) {
            if (empty($fields[$key])) {
                continue;
            }

            $values = 'expires' === $key
                ? [gmdate('Y-m-d\TH:i:s\Z', $expires)]
                : ('preferred_languages' === $key ? [implode(', ', (array) $fields[$key])] : array_values((array) $fields[$key]));

            foreach ($values as $value) {
                $value = (string) $value;

                if (preg_match('/[\r\n]/', $value)) {
                    throw new InvalidArgumentException('The fields of security.txt can\'t have line breaks.');
                }

                // a contact without a scheme is an email address
                if ('contact' === $key && !preg_match('#^[a-z][a-z0-9+.-]*:#i', $value)) {
                    $value = 'mailto:'.$value;
                }

                $lines[] = $name.': '.$value;
            }
        }

        return $this->text(implode("\n", $lines)."\n");
    }

    /**
     * The `robots.txt` file: what the crawlers can visit (RFC 9309).
     *
     * @param array    $groups   User agent => `['allow' => paths, 'disallow' => paths]`: `*` is every crawler,
     *                           an empty list of `disallow` allows everything
     * @param string[] $sitemaps Addresses of the sitemaps
     *
     * @return callable
     *
     * @throws InvalidArgumentException When a value has line breaks
     */
    public function robots(array $groups = ['*' => ['disallow' => []]], array $sitemaps = [])
    {
        $lines = [];

        foreach ($groups as $agent => $rules) {
            $lines[] = 'User-agent: '.$agent;

            foreach (['allow' => 'Allow', 'disallow' => 'Disallow'] as $key => $name) {
                $paths = (array) ($rules[$key] ?? []);

                // an empty "Disallow" is the only way to say that everything is allowed
                if ('disallow' === $key && empty($paths) && !isset($rules['allow'])) {
                    $paths = [''];
                }

                foreach ($paths as $path) {
                    $lines[] = rtrim($name.': '.$path);
                }
            }

            $lines[] = '';
        }

        foreach ($sitemaps as $sitemap) {
            $lines[] = 'Sitemap: '.$sitemap;
        }

        foreach ($lines as $line) {
            if (preg_match('/[\r\n]/', $line)) {
                throw new InvalidArgumentException('The values of robots.txt can\'t have line breaks.');
            }
        }

        return $this->text(rtrim(implode("\n", $lines))."\n");
    }

    /**
     * The XML sitemap, the list of the pages for the search engines (sitemaps.org).
     *
     * Every page is an address, or an array with `loc` and the optional `lastmod` (timestamp, date or
     * `DateTimeInterface`), `changefreq` (`always`, `hourly`, `daily`, `weekly`, `monthly`, `yearly`, `never`) and
     * `priority` (0 to 1). The pages can be a function returning them, so they're read from the database
     * only when the sitemap is requested.
     *
     * Options:
     *
     *   base  string  prefix of the relative addresses, like `https://example.com`
     *
     * A sitemap has up to 50,000 pages: use more files for more.
     *
     * @param array|callable $pages   Pages, or a function returning them
     * @param array          $options See above
     *
     * @return callable
     *
     * @throws InvalidArgumentException When a page isn't valid
     * @throws LengthException          When there are more than 50,000 pages
     */
    public function sitemap($pages, array $options = [])
    {
        return function () use ($pages, $options) {
            $pages = !is_array($pages) && is_callable($pages) ? call_user_func($pages) : $pages;
            $pages = is_array($pages) ? $pages : iterator_to_array($pages, false);

            if (count($pages) > 50000) {
                throw new LengthException('A sitemap has up to 50,000 pages.');
            }

            $escape = function ($value) {
                return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            };

            $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

            foreach ($pages as $page) {
                $page = is_array($page) ? $page : ['loc' => $page];
                $loc = (string) ($page['loc'] ?? '');

                if (!preg_match('#^https?://#i', $loc)) {
                    if (empty($options['base'])) {
                        throw new InvalidArgumentException('The pages of a sitemap need an absolute address or the "base" option: '.$loc);
                    }

                    $loc = rtrim($options['base'], '/').'/'.ltrim($loc, '/');
                }

                $xml .= "  <url>\n    <loc>".$escape($loc)."</loc>\n";

                if (isset($page['lastmod'])) {
                    $time = $page['lastmod'] instanceof \DateTimeInterface ? $page['lastmod']->getTimestamp() : (is_int($page['lastmod']) ? $page['lastmod'] : strtotime((string) $page['lastmod']));

                    if (false === $time) {
                        throw new InvalidArgumentException('Invalid lastmod of a sitemap page: '.$loc);
                    }

                    $xml .= '    <lastmod>'.gmdate('Y-m-d\TH:i:s\Z', $time)."</lastmod>\n";
                }

                if (isset($page['changefreq'])) {
                    if (!in_array($page['changefreq'], ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'], true)) {
                        throw new InvalidArgumentException('Invalid changefreq of a sitemap page: '.$loc);
                    }

                    $xml .= '    <changefreq>'.$page['changefreq']."</changefreq>\n";
                }

                if (isset($page['priority'])) {
                    if (!is_numeric($page['priority']) || $page['priority'] < 0 || $page['priority'] > 1) {
                        throw new InvalidArgumentException('Invalid priority of a sitemap page: '.$loc);
                    }

                    $xml .= '    <priority>'.number_format((float) $page['priority'], 1, '.', '')."</priority>\n";
                }

                $xml .= "  </url>\n";
            }

            return $this->service('response')
                ->setHeader('Content-Type', 'application/xml; charset=utf-8')
                ->setBody($xml.'</urlset>'."\n");
        };
    }

    /**
     * Route callback sending a plain text file.
     *
     * @return callable
     */
    private function text(string $content)
    {
        return function () use ($content) {
            return $this->service('response')
                ->setHeader('Content-Type', 'text/plain; charset=utf-8')
                ->setBody($content);
        };
    }

    /**
     * Retrieve a service, it can be replaced at runtime.
     *
     * @return object
     */
    private function service(string $name)
    {
        $service = $this->deps[$name];

        return is_callable($service)
            ? call_user_func($service)
            : $service;
    }
};
