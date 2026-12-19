--TEST--
Content negotiation: Accept, Accept-Language and Vary
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$request = $mf('request');

$accepts = function ($header, array $types) use ($request) {
    if (is_null($header)) {
        unset($_SERVER['HTTP_ACCEPT']);
    } else {
        $_SERVER['HTTP_ACCEPT'] = $header;
    }

    return var_export($request->accepts($types), true);
};

$language = function ($header, array $languages, $default = null) use ($request) {
    if (is_null($header)) {
        unset($_SERVER['HTTP_ACCEPT_LANGUAGE']);
    } else {
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = $header;
    }

    return var_export($request->language($languages, $default), true);
};

// Accept: no header, the first one
echo $accepts(null, ['json', 'html']), ' ', $accepts('', ['text/html']), ' ', $accepts(null, []), "\n";

// the preference of the client
echo $accepts('text/html', ['json', 'html']), ' ';
echo $accepts('application/json', ['html', 'json']), ' ';
echo $accepts('text/html;q=0.5, application/json', ['html', 'json']), ' ';
echo $accepts('text/html, application/json;q=0.9', ['json', 'html']), "\n";

// ties are won by the server
echo $accepts('text/html, application/json', ['json', 'html']), ' ';
echo $accepts('*/*', ['json', 'html']), ' ';
echo $accepts('text/*', ['json', 'html', 'text']), "\n";

// the most specific range decides
echo $accepts('text/*;q=0.1, text/html;q=0.9, */*;q=0.5', ['text/plain', 'text/html', 'image/png']), ' ';
echo $accepts('text/html;q=0, */*', ['html', 'json']), ' ';
echo $accepts('text/html;q=0', ['html']), ' ';
echo $accepts('application/json', ['html', 'xml']), "\n";

// parameters, case, spaces and invalid ranges
echo $accepts('TEXT/HTML; level=1; q=0.8 , bad, */json', ['application/json', 'text/html']), ' ';
echo $accepts('application/xml', ['XML', 'json']), ' ';
echo $accepts('text/csv', ['csv']), ' ';
echo $accepts('text/plain, q=1', ['text']), "\n";

// the browsers
echo $accepts('text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8', ['json', 'html']), ' ';
echo $accepts('*/*', ['json']), "\n";

// Accept-Language
echo $language(null, ['en', 'it']), ' ', $language('', ['it', 'en']), ' ', $language(null, [], 'en'), ' ', $language(null, []), "\n";
echo $language('it', ['en', 'it']), ' ';
echo $language('it-IT,it;q=0.9,en;q=0.8', ['en', 'it']), ' ';
echo $language('en-US,en;q=0.5', ['it', 'en']), ' ';
echo $language('en;q=0.3, it;q=0.8', ['en', 'it']), ' ';
echo $language('fr, *;q=0.1', ['en', 'it']), "\n";

// variants: the language of the client, or a variant of it
echo $language('pt-BR', ['pt', 'en']), ' ';
echo $language('pt', ['pt-BR', 'en']), ' ';
echo $language('en-GB, en;q=0.1', ['en-US', 'en-GB']), ' ';
echo $language('en-us', ['en_US', 'it']), ' ';
echo $language('en;q=0.9, en-US;q=0.1', ['en-US']), ' ';
echo $language('enx', ['en']), "\n";

// not acceptable, with and without default
echo $language('fr, de', ['en', 'it']), ' ';
echo $language('fr, de', ['en', 'it'], 'it'), ' ';
echo $language('en;q=0', ['en', 'it']), ' ';
echo $language('en;q=0', ['en'], 'xx'), ' ';
echo $language('fr', []), "\n";

// Vary
$response = $mf('response');
var_dump($response->vary('Accept')->header('Vary'));
var_dump($response->vary('accept', 'Accept-Language')->header('Vary'));
var_dump($mf('response')->setHeader('Vary', 'Origin')->vary('Accept-Language')->header('Vary'));
var_dump($mf('response')->setHeader('Vary', '*')->vary('Accept')->header('Vary'));
var_dump($mf('response')->vary()->header('Vary'));

?>
--EXPECT--
'json' 'text/html' NULL
'html' 'json' 'json' 'html'
'json' 'json' 'html'
'text/html' 'json' NULL NULL
'text/html' 'XML' 'csv' 'text'
'html' 'json'
'en' 'it' 'en' NULL
'it' 'it' 'en' 'it' 'en'
'pt' 'pt-BR' 'en-GB' 'en_US' 'en-US' 'en'
'en' 'it' 'en' 'xx' NULL
string(6) "Accept"
string(23) "Accept, Accept-Language"
string(23) "Origin, Accept-Language"
string(1) "*"
NULL
