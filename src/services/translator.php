<?php

/**
 * Translations of the messages of the application, with placeholders and plurals.
 *
 * The messages of a language are an array (nested arrays become keys with dots) from a PHP file returning it
 * or a JSON file, found in a directory (`setDirectory()`, one file for each language, like `it.php`) or added
 * with `add()`. A language like `pt-BR` falls back to `pt`, then to the fallback language.
 *
 *     $translator = $mf('translator');
 *     $translator->setDirectory(__DIR__.'/lang');
 *     $translator->setLocale($request->language(['en', 'it']));
 *
 *     $translator->get('welcome', ['name' => 'Ada']); // "Welcome, Ada!" for "welcome" => "Welcome, :name!"
 *     $translator->choice('apples', 3);               // "3 apples" for "apples" => "{0} No apples|{1} One apple|[2,*] :count apples"
 */
$deps['translator'] = new class () {
    /**
     * @var string
     */
    private $locale = 'en';

    /**
     * @var string
     */
    private $fallback = 'en';

    /**
     * @var string|null
     */
    private $directory;

    /**
     * Messages by locale, flattened.
     *
     * @var array[]
     */
    private $messages = [];

    /**
     * Locales whose files were already read.
     *
     * @var bool[]
     */
    private $loaded = [];

    /**
     * Rules of the plural forms, locale => callable returning the index of the form of a number.
     *
     * @var callable[]
     */
    private $rules = [];

    /**
     * Language of the messages, like `en` or `pt-BR`.
     */
    public function setLocale(string $locale)
    {
        $this->locale = $locale;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    /**
     * Language of the messages that are missing in the current one.
     */
    public function setFallback(string $locale)
    {
        $this->fallback = $locale;
    }

    /**
     * Directory with a file for each language (`it.php` or `it.json`, `pt-BR.php`...): they're read when needed.
     */
    public function setDirectory(string $directory)
    {
        $this->directory = rtrim($directory, '/\\');
        $this->loaded = [];
    }

    /**
     * Add messages, merged with the ones of the language.
     *
     * @param array $messages Messages by key, nested arrays become keys with dots (`['auth' => ['failed' => '...']]` is `auth.failed`)
     */
    public function add(string $locale, array $messages)
    {
        $this->messages[$locale] = array_replace($this->messages[$locale] ?? [], $this->flatten($messages));
    }

    /**
     * Function returning the index of the plural form used by a number, for the languages with more forms
     * than "one" and "other" (the default: the first form for 1, the second for the other numbers).
     * It's used by the messages with the forms separated by `|` and no selectors, like `one apple|:count apples`.
     *
     *     $translator->setPluralRule('fr', function ($count) { return $count < 2 ? 0 : 1; });
     */
    public function setPluralRule(string $locale, callable $rule)
    {
        $this->rules[$locale] = $rule;
    }

    /**
     * Whether the message exists in the current language (or in its fallbacks).
     */
    public function has(string $key, $locale = null): bool
    {
        return !is_null($this->find($key, $locale));
    }

    /**
     * Translate a message, the key itself when it doesn't exist.
     *
     * @param array $replace Values of the placeholders: `:name` is replaced by `$replace['name']`,
     *                       `:Name` with the first letter in uppercase and `:NAME` in uppercase
     */
    public function get(string $key, array $replace = [], $locale = null): string
    {
        $message = $this->find($key, $locale);

        return $this->replace(is_null($message) ? $key : $message, $replace);
    }

    /**
     * Translate a message by a number, using `:count` as a placeholder. The forms are separated by `|`:
     *
     * - with selectors: `{0} none|{1} one|[2,5] a few|[6,*] many` (`{n}` an exact number, `[from,to]` a range, `*` no limit)
     * - without selectors: `one apple|:count apples`, see `setPluralRule()`
     *
     * @param int|float $count
     */
    public function choice(string $key, $count, array $replace = [], $locale = null): string
    {
        $locale = $locale ?? $this->locale;
        $message = $this->find($key, $locale);
        $message = is_null($message) ? $key : $message;
        $forms = explode('|', $message);

        $text = null;

        foreach ($forms as $form) {
            if (preg_match('/^\s*(?:\{(-?[0-9.]+)\}|\[(-?[0-9.]+),\s*(-?[0-9.]+|\*)\])\s*(.*)$/s', $form, $match)) {
                $exact = '' !== $match[1];

                if (($exact && (float) $match[1] === (float) $count)
                    || (!$exact && $count >= (float) $match[2] && ('*' === $match[3] || $count <= (float) $match[3]))
                ) {
                    $text = $match[4];

                    break;
                }

                continue;
            }
        }

        if (is_null($text)) {
            // the forms with selectors that don't match are ignored, the plain ones are chosen by the rule
            $plain = array_values(array_filter($forms, function ($form) {
                return !preg_match('/^\s*(?:\{-?[0-9.]+\}|\[-?[0-9.]+,\s*(?:-?[0-9.]+|\*)\])/', $form);
            }));

            if (empty($plain)) {
                $plain = [$message];
            }

            $rule = $this->rules[$locale] ?? $this->rules[strtok($locale, '-')] ?? function ($count) {
                return 1 == $count ? 0 : 1;
            };

            $text = trim($plain[min((int) call_user_func($rule, $count), count($plain) - 1)]);
        }

        return $this->replace($text, ['count' => $count] + $replace);
    }

    /**
     * Message in the first locale that has it, in order: `pt-BR`, `pt`, the fallback.
     *
     * @param string|null $locale
     *
     * @return string|null
     */
    private function find(string $key, $locale = null)
    {
        $locale = $locale ?? $this->locale;
        $candidates = [$locale];

        if (false !== strpos($locale, '-')) {
            $candidates[] = strtok($locale, '-');
        }

        $candidates[] = $this->fallback;

        foreach (array_unique($candidates) as $candidate) {
            $this->read($candidate);

            if (isset($this->messages[$candidate][$key]) && is_string($this->messages[$candidate][$key])) {
                return $this->messages[$candidate][$key];
            }
        }

        return null;
    }

    /**
     * Read the file of a locale from the directory, once.
     */
    private function read(string $locale)
    {
        if (is_null($this->directory) || isset($this->loaded[$locale])) {
            return;
        }

        $this->loaded[$locale] = true;

        // the name comes from the application or from a request: it must be a plain language tag
        if (!preg_match('/^[a-zA-Z0-9]+([_-][a-zA-Z0-9]+)*$/', $locale)) {
            return;
        }

        $messages = [];

        if (is_file($file = $this->directory.'/'.$locale.'.php')) {
            $messages = (function ($file) {
                return include $file;
            })($file);
        } elseif (is_file($file = $this->directory.'/'.$locale.'.json')) {
            $messages = json_decode((string) file_get_contents($file), true);

            if (!is_array($messages)) {
                throw new UnexpectedValueException(sprintf('The translations file %s isn\'t valid JSON.', $file));
            }
        }

        if (!is_array($messages)) {
            throw new UnexpectedValueException(sprintf('The translations file %s must return an array.', $file));
        }

        // messages added with add() take precedence over the files
        $this->messages[$locale] = array_replace($this->flatten($messages), $this->messages[$locale] ?? []);
    }

    private function flatten(array $messages, string $prefix = ''): array
    {
        $flat = [];

        foreach ($messages as $key => $value) {
            if (is_array($value)) {
                $flat += $this->flatten($value, $prefix.$key.'.');
            } else {
                $flat[$prefix.$key] = $value;
            }
        }

        return $flat;
    }

    private function replace(string $message, array $replace): string
    {
        if (empty($replace)) {
            return $message;
        }

        $pairs = [];

        foreach ($replace as $name => $value) {
            $value = (string) $value;
            $pairs[':'.$name] = $value;
            $pairs[':'.ucfirst($name)] = ucfirst($value);
            $pairs[':'.strtoupper($name)] = strtoupper($value);
        }

        // the longest names first: `:name` doesn't replace the start of `:names`
        uksort($pairs, function ($a, $b) {
            return strlen($b) - strlen($a);
        });

        return strtr($message, $pairs);
    }
};
