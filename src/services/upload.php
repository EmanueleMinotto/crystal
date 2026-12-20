<?php

/**
 * Uploaded files: they're checked and stored with a name chosen by the server.
 *
 * The name, the type and the size sent by the client can't be trusted, so
 * the size is the real one, the type is detected from the content (with the
 * `fileinfo` extension) and the stored name is random. The extension of the
 * stored file comes from the detected type, or from the name when the type
 * isn't known, executable extensions are always refused.
 *
 * Errors are exceptions with a `getStatusCode()` method (413, 415 or 422),
 * the errors service renders them as responses.
 *
 * @link https://www.php.net/manual/en/features.file-upload.php
 */
$deps['upload'] = new class ($deps) {
    /**
     * Dynamic set of dependencies, used to retrieve the listener service.
     *
     * @var array
     */
    private $deps;

    public function __construct(array &$deps = [])
    {
        $this->deps = &$deps;
    }

    /**
     * Extensions of the most common types.
     *
     * @var string[]
     */
    private $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'text/plain' => 'txt',
        'text/csv' => 'csv',
        'application/json' => 'json',
        'application/zip' => 'zip',
    ];

    /**
     * Extensions of the files a server can execute, never accepted.
     *
     * @var string
     */
    private $executables = '/^(php\d*|phtml|phar|pht|phps|cgi|pl|py|rb|sh|bash|exe|bat|cmd|com|jsp|asp|aspx|htaccess)$/i';

    /**
     * Extensions of the files a browser runs when it opens them, refused with `block_active`.
     *
     * @var string
     */
    private $active = '/^(html?|xhtml|shtml|svgz?|xml|xsl|js|mjs)$/i';

    /**
     * Check an uploaded file.
     *
     * Options:
     * - max_size: maximum size in bytes, 2 MB by default
     * - types: allowed types detected from the content, like `image/png` or `image/*`, any by default
     * - extensions: allowed extensions of the name sent by the client, like `csv`, any by default
     * - block_active: refuse the files a browser runs when it opens them (HTML, SVG, XML, JavaScript), by
     *   extension and by type, `false` by default: use it when the directory is served by the website
     *
     * @param array|null $file    Item of `$_FILES`, like the one returned by `request->file()`
     * @param array      $options Options
     *
     * @throws InvalidArgumentException For unknown options
     *
     * @return string|null The reason why the file is refused, null when it's valid
     */
    public function check($file, array $options = [])
    {
        $problem = $this->inspect($file, $options);

        return is_null($problem) ? null : $problem[1];
    }

    /**
     * Check an uploaded file and move it to a directory, see `check()` for the options.
     *
     * @param array|null $file      Item of `$_FILES`, like the one returned by `request->file()`
     * @param string     $directory Directory of the file, created when it doesn't exist
     * @param array      $options   Options
     *
     * @throws InvalidArgumentException For unknown options
     * @throws RuntimeException         When the file is refused or can't be stored, with a `getStatusCode()` method
     *
     * @return array Stored file: `name` (random), `path`, `original` (name sent by the client), `type` and `size`
     */
    public function store($file, string $directory, array $options = []): array
    {
        $problem = $this->inspect($file, $options);

        if (!is_null($problem)) {
            $this->fail($problem[0], $problem[1]);
        }

        $type = $this->type($file['tmp_name']);
        $extension = $this->extension($file, $type);
        $name = bin2hex(random_bytes(16)).('' === $extension ? '' : '.'.$extension);
        $directory = rtrim($directory, '/\\');

        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            $this->fail(500, 'The upload directory can\'t be created.');
        }

        $path = $directory.DIRECTORY_SEPARATOR.$name;
        $size = (int) filesize($file['tmp_name']);

        // the command line has no uploads: scripts (and tests) hand over a plain file
        $moved = is_uploaded_file($file['tmp_name'])
            ? move_uploaded_file($file['tmp_name'], $path)
            : ('cli' === PHP_SAPI && @rename($file['tmp_name'], $path));

        if (!$moved) {
            $this->fail(500, 'The uploaded file can\'t be stored.');
        }

        $stored = [
            'name' => $name,
            'path' => $path,
            'original' => basename(str_replace('\\', '/', (string) $file['name'])),
            'type' => $type,
            'size' => $size,
        ];

        $this->emit('upload:stored', ['file' => $stored]);

        return $stored;
    }

    /**
     * Reason why a file is refused.
     *
     * @return array|null [status, message], null when the file is valid
     */
    private function inspect($file, array $options)
    {
        $unknown = array_diff_key($options, ['max_size' => 1, 'types' => 1, 'extensions' => 1, 'block_active' => 1]);

        if (!empty($unknown)) {
            throw new InvalidArgumentException(sprintf('Unknown upload options: %s.', implode(', ', array_keys($unknown))));
        }

        $options += ['max_size' => 2097152, 'types' => [], 'extensions' => [], 'block_active' => false];

        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['name']) || is_array($file['error']) || !is_string($file['tmp_name'])) {
            return [422, 'No file was uploaded.'];
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;

            case UPLOAD_ERR_NO_FILE:
                return [422, 'No file was uploaded.'];

            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return [413, 'The file is too large.'];

            case UPLOAD_ERR_PARTIAL:
                return [422, 'The file was only partially uploaded.'];

            default:
                return [500, 'The file can\'t be received by the server.'];
        }

        if (!is_file($file['tmp_name'])) {
            return [422, 'No file was uploaded.'];
        }

        if (filesize($file['tmp_name']) > $options['max_size']) {
            return [413, 'The file is too large.'];
        }

        $extension = strtolower((string) pathinfo((string) $file['name'], PATHINFO_EXTENSION));

        // every extension counts: "shell.php.jpg" is refused too
        foreach (array_slice(explode('.', basename(str_replace('\\', '/', (string) $file['name']))), 1) as $part) {
            if (preg_match($this->executables, $part)) {
                return [415, 'This type of file is not allowed.'];
            }
        }

        if ($options['block_active']) {
            $type = (string) $this->type($file['tmp_name']);

            if (preg_match($this->active, $extension) || preg_match('#^(text/(html|xml|javascript)|application/(xhtml\+xml|xml|javascript)|image/svg)#', $type)) {
                return [415, 'This type of file is not allowed.'];
            }

            // the detection depends on the version of libmagic: the files that aren't a known binary format are
            // checked by what they start with
            if (!preg_match('#^(image|audio|video)/|^application/(pdf|zip)$#', $type)) {
                $head = (string) @file_get_contents($file['tmp_name'], false, null, 0, 2048);

                if (preg_match('/<\s*(?:svg|html|script|iframe|body|head|!doctype\s+html|\?xml)/i', $head)) {
                    return [415, 'This type of file is not allowed.'];
                }
            }
        }

        if (!empty($options['extensions']) && !in_array($extension, array_map('strtolower', $options['extensions']), true)) {
            return [415, 'This type of file is not allowed.'];
        }

        if (!empty($options['types'])) {
            $type = $this->type($file['tmp_name']);

            $allowed = array_any($options['types'], function ($pattern) use ($type) {
                // "image/*" allows every image
                return str_ends_with($pattern, '*')
                    ? str_starts_with((string) $type, substr($pattern, 0, -1))
                    : $type === $pattern;
            });

            if (!$allowed) {
                return [415, 'This type of file is not allowed.'];
            }
        }

        return null;
    }

    /**
     * Type detected from the content, null without the `fileinfo` extension.
     *
     * @return string|null
     */
    private function type(string $path)
    {
        if (!class_exists('finfo')) {
            return null;
        }

        $type = (new finfo(FILEINFO_MIME_TYPE))->file($path);

        return false === $type ? null : $type;
    }

    /**
     * Extension of the stored file, empty when there isn't a safe one.
     */
    private function extension(array $file, $type): string
    {
        if (isset($this->extensions[$type])) {
            return $this->extensions[$type];
        }

        $extension = strtolower((string) pathinfo((string) $file['name'], PATHINFO_EXTENSION));

        return preg_match('/^[a-z0-9]{1,8}$/', $extension) ? $extension : '';
    }

    /**
     * @throws RuntimeException Always, with the `getStatusCode` method
     */
    private function fail(int $status, string $message)
    {
        throw new class ($status, $message) extends RuntimeException {
            private $status;

            public function __construct(int $status, string $message)
            {
                parent::__construct($message);
                $this->status = $status;
            }

            public function getStatusCode(): int
            {
                return $this->status;
            }
        };
    }

    /**
     * Dispatch an event of the service, when the listener service can do it.
     */
    private function emit(string $name, array $data = [])
    {
        $listener = $this->deps['listener'] ?? null;

        if (is_object($listener) && method_exists($listener, 'emit')) {
            $listener->emit($name, $data);
        }
    }
};
