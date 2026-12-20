The `translator` service shows the messages of the application in the language of the user: files with the translations, placeholders and plurals, with no extension.

```php
$translator = $mf('translator');
$translator->setDirectory(__DIR__.'/lang');       // lang/en.php, lang/it.php, lang/pt-BR.json...
$translator->setFallback('en');                   // for the missing messages, 'en' by default
$translator->setLocale($mf('request')->language(['en', 'it']));

echo $translator->get('welcome', ['name' => 'Ada']); // Benvenuto, Ada!
```

`lang/it.php` returns an array (nested arrays become keys with dots), a `.json` file works the same:

```php
<?php

return [
    'welcome' => 'Benvenuto, :name!',
    'auth' => ['failed' => 'Credenziali errate'],
    'apples' => '{0} Nessuna mela|{1} Una mela|[2,*] :count mele',
];
```

| Method | |
| --- | --- |
| `setLocale($locale)` / `locale()` | language of the messages, like `it` or `pt-BR` (`en` by default) |
| `setFallback($locale)` | language used for the messages missing in the current one |
| `setDirectory($directory)` | directory with a file for each language, read when needed |
| `add($locale, $messages)` | add messages without files, they take precedence over the ones of the files |
| `get($key, $replace = [], $locale = null)` | the message, or the key when it doesn't exist |
| `choice($key, $count, $replace = [], $locale = null)` | the plural form for a number |
| `has($key, $locale = null)` | whether the message exists |
| `setPluralRule($locale, $callable)` | the plural form of a language, see below |

`pt-BR` falls back to `pt`, then to the fallback language.

## Placeholders

`:name` is replaced by the value, `:Name` by the value with the first letter in uppercase and `:NAME` in uppercase. The values aren't escaped: escape them in the [[Template Engine]] (`$this->e()`), or pass already safe text.

```php
// 'greeting' => 'Hi :name, :Name!'
$translator->get('greeting', ['name' => 'ada']); // Hi ada, Ada!
```

## Plurals

`choice()` picks a form by the number and replaces `:count` with it. Forms are separated by `|`:

-   with selectors: `{0}` an exact number, `[2,5]` a range, `[6,*]` no upper limit
-   without selectors: `one apple|:count apples`, the first form for 1 and the second for the other numbers

Languages with more forms (or where 0 is singular, like French) need a rule, a function returning the index of the form:

```php
$translator->setPluralRule('fr', function ($count) {
    return $count < 2 ? 0 : 1;
});

$translator->choice('cat', 0, [], 'fr'); // "un chat" for "un chat|:count chats"
```

## In templates

```php
$mf('template')->share('t', [$mf('translator'), 'get']);
```

```html
<h1><?= $this->e($t('welcome', ['name' => $user['name']])) ?></h1>
```

## Details

-   a message that doesn't exist in any language is returned as its key, so a missing translation is visible but doesn't break the page
-   the locale names from a request can't read other files: only letters, numbers, `-` and `_` are accepted
-   a file that isn't an array, or an invalid JSON file, throws `UnexpectedValueException`
-   send `Vary: Accept-Language` when the response depends on the negotiated language, see [[Request Response]]
