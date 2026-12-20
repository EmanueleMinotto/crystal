--TEST--
Translator: files, fallbacks, placeholders and plurals
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$t = $mf('translator');
$t->setDirectory(__DIR__.'/lang');
$t->setFallback('en');
$t->add('en', [
    'welcome' => 'Welcome, :name!',
    'apples' => '{0} No apples|{1} One apple|[2,*] :count apples',
    'cat' => 'one cat|:count cats',
    'only_en' => 'Only English',
    'only_selectors' => '{0} none|{1} one',
]);

echo $t->locale(), ': ', $t->get('welcome', ['name' => 'Ada']), "\n";

$t->setLocale('it');
echo $t->get('welcome', ['name' => 'Ada']), ' ', $t->get('auth.failed'), ' ', $t->get('only_en'), "\n";
echo $t->choice('apples', 0), ' | ', $t->choice('apples', 1), ' | ', $t->choice('apples', 7), "\n";

// regional variants fall back to the language, then to the fallback
$t->setLocale('pt-BR');
echo $t->get('welcome', ['name' => 'Ada']), ' | ', $t->choice('cat', 1), ' | ', $t->choice('cat', 3), ' | ', $t->get('only_en'), "\n";

// missing keys, other locales, existence
echo $t->get('nothing.here'), ' ', $t->get('welcome', ['name' => 'Ada'], 'it'), "\n";
var_dump($t->has('auth.failed'), $t->has('auth.failed', 'it'), $t->has('missing'));

// placeholders: case variants, and longer names first
$t->add('en', ['hi' => ':name :Name :NAME :names', 'num' => ':count items']);
$t->setLocale('en');
echo $t->get('hi', ['name' => 'ada', 'names' => 'many']), ' ', $t->choice('num', 5), "\n";

// plural rule of a language
$t->add('fr', ['cat' => 'un chat|:count chats']);
$t->setPluralRule('fr', function ($count) {
    return $count < 2 ? 0 : 1;
});
echo $t->choice('cat', 0, [], 'fr'), ' | ', $t->choice('cat', 1.5, [], 'fr'), ' | ', $t->choice('cat', 2, [], 'fr'), "\n";

// the names of the files are not trusted
$t->setLocale('../lang/it');
echo $t->get('welcome', ['name' => 'Ada']), "\n";

// no form matches: the message is used as it is
echo $t->choice('only_selectors', 5), "\n";

// a file must return an array
$t->setLocale('bad');

try {
    $t->get('x');
} catch (UnexpectedValueException $e) {
    echo substr($e->getMessage(), -22), "\n";
}

// invalid files
file_put_contents($file = sys_get_temp_dir().'/crystal-bad.json', '{');
$bad = $mf('translator');
$bad->setDirectory(sys_get_temp_dir());
$bad->setLocale('crystal-bad');

try {
    $bad->get('x');
} catch (UnexpectedValueException $e) {
    echo substr($e->getMessage(), -17), "\n";
}

unlink($file);

?>
--EXPECT--
en: Welcome, Ada!
Benvenuto, Ada! Credenziali errate Only English
Nessuna mela | Una mela | 7 mele
Bem-vindo, Ada! | um gato | 3 gatos | Only English
nothing.here Benvenuto, Ada!
bool(false)
bool(true)
bool(false)
ada Ada ADA many 5 items
un chat | un chat | 2 chats
Welcome, Ada!
{0} none|{1} one
 must return an array.
isn't valid JSON.
