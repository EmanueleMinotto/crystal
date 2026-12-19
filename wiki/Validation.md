Rules are arrays: rules without parameters are values (`'required'`), rules with parameters are keys (`'max' => 255`).

```php
$mf->post('/users', function ($request) {
    $data = $request->validate([
        'email' => ['required', 'email', 'max' => 255],
        'name' => ['required', 'string', 'between' => [2, 100]],
        'age' => ['integer', 'min' => 18],
        'role' => ['required', 'in' => ['admin', 'editor']],
        'password' => ['required', 'min' => 8, 'confirmed'],
    ]);

    // $data contains only the validated fields
});
```

## Validating the request

`$request->validate($rules, $messages)` validates the query string and the body (a form or a JSON object) together, and the body wins.
A malformed JSON body throws an exception with status 400 (a 400 response with the [[Errors]] handling enabled) instead of being validated as empty.

Any array can be validated with the `validator` service:

```php
$data = $mf('validator')->validate(['email' => 'alice@example.com'], ['email' => ['required', 'email']]);
```

## Results

`validate()` returns the fields that have rules and are present, ignoring the others.
Invalid data throws an exception with status 422: with the [[Errors]] handling enabled, the client receives a 422 response listing the errors, also available with `getErrors()`.

```json
{"error":{"status":422,"title":"Unprocessable Content","message":"The given data is invalid.","errors":{"email":["The email field must be a valid email address."]}}}
```

`check()` returns the errors instead of throwing, for HTML forms that show them next to the fields:

```php
$rules = ['email' => ['required', 'email'], 'message' => ['required', 'max' => 1000]];

$mf->post('/contact', function ($request, $response, $validator, $template) use ($rules) {
    $errors = $validator->check($request->input(), $rules);

    if (!empty($errors)) {
        // the form again, with the errors and the values sent
        return $response->setStatus(422)->setBody($template->render(__DIR__.'/templates/contact.html.php', [
            'errors' => $errors, // ['email' => ['The email field is required.']]
            'old' => $request->input(),
        ]));
    }

    // send the message...
});
```

```html
<input name="email" value="<?php echo $this->e($old['email'] ?? ''); ?>">
<?php foreach ($errors['email'] ?? [] as $error): ?>
    <p class="error"><?php echo $this->e($error); ?></p>
<?php endforeach; ?>
```

The [contact form](Cookbook-Contact-Form) of the [[Cookbook]] is a complete example.

## Empty fields

Missing fields, `null`, empty strings and empty arrays are valid unless `required`, and the other rules aren't checked: optional fields need no other rules.

## Rules

| Rule | Description |
| --- | --- |
| `required` | not missing, `null`, empty string or empty array |
| `string`, `integer`, `numeric`, `array` | type; integers and numbers can be strings (`'42'`) |
| `boolean` | `true`, `false`, `0`, `1`, `'0'`, `'1'`, `'true'`, `'false'` |
| `email`, `url`, `ip` | [filter_var](https://www.php.net/manual/en/function.filter-var.php) |
| `date`, `'date' => 'Y-m-d'` | any date `strtotime` accepts, or a date in the given format |
| `datetime` | an [RFC 3339](https://www.rfc-editor.org/rfc/rfc3339) date and time, as in JSON APIs: `2026-10-25T14:30:00Z`, `2026-10-25T14:30:00.5+02:00`; the offset is required |
| `timezone` | a PHP time zone identifier like `Europe/Rome` or `UTC` (case sensitive) |
| `'before' => '2026-12-31'`, `'before_or_equal'`, `'after'`, `'after_or_equal'` | before or after a date (any `strtotime` text, like `'now'`) or another field, like `'after' => 'start_date'`; instants are compared, so time zones count; a field that isn't a date or is missing isn't compared: give it its own rules |
| `uuid`, `'uuid' => 7`, `'uuid' => [4, 7]`, `ulid` | a UUID ([RFC 9562](https://www.rfc-editor.org/rfc/rfc9562)) of any or the given versions, a ULID; see [[Identifiers]] |
| `'min' => 3`, `'max' => 3`, `'between' => [2, 5]` | characters of strings, items of arrays, value of numbers (and of `integer`/`numeric` fields) |
| `'in' => ['a', 'b']` | one of the values, compared as strings |
| `'regex' => '/^[a-z]+$/'` | matches the regular expression |
| `'same' => 'field'` | equal to another field |
| `confirmed` | equal to the `<field>_confirmation` field |
| `'unique' => ['users', 'email']` | no row of the table has this value in the column |
| `'exists' => ['roles', 'id']` | a row of the table has this value in the column |
| `'file' => ['max_size' => 1048576]` | a valid uploaded file |

A rule parameter that is neither a date nor a field name (like `'after' => 'not a date'`) throws `InvalidArgumentException`: it's a mistake in the code, not in the data.

```php
$request->validate([
    'start' => ['required', 'date' => 'Y-m-d', 'after_or_equal' => 'today'],
    'end' => ['required', 'date' => 'Y-m-d', 'after' => 'start'],
    'timezone' => ['required', 'timezone'],
    'created_at' => ['datetime'],
]);
```

### Database rules

`unique` and `exists` use the [[Database]] service. The parameter is `[table, column]`, and `'unique' => 'users'` uses the field name as column.
The value is always a query parameter.

```php
$rules = [
    // creating a user
    'email' => ['required', 'email', 'unique' => ['users', 'email']],
    'role_id' => ['required', 'exists' => ['roles', 'id']],
];

// updating the user 42: its own email is valid
$rules['email'] = ['required', 'email', 'unique' => ['users', 'email', 42]];

// the ignored row is found with another column (`id` by default)
$rules['email'] = ['unique' => ['users', 'email', $uuid, 'uuid']];
```

-   table and column names must come from your code, never from the user
-   the comparison follows the collation of the database (`alice@example.com` and `Alice@example.com` are the same in a default MySQL table)
-   keep a unique index anyway: two simultaneous requests can both pass the rule

### Files

The `file` rule checks an uploaded file like `$mf('upload')->check()`, with the same options (`max_size`, `types`, `extensions`, see [[Upload]]).
`$request->validate()` adds the files of the fields that have the rule:

```php
$data = $request->validate([
    'title' => ['required', 'max' => 100],
    'avatar' => ['required', 'file' => ['max_size' => 1048576, 'types' => ['image/*']]],
]);

$mf('upload')->store($data['avatar'], __DIR__.'/storage/avatars');
```

A form without a selected file is empty: valid unless `required`.
With `$mf('validator')` pass the files in the data (`$request->file('avatar')`).
Only top level fields are supported.

## Custom rules

A callable is an inline rule: it receives the value, the field name and the data, and returns `true`, `false` or an error message:

```php
$rules = [
    'password' => ['required', function ($value, $field, $data) {
        return $value !== $data['username'] ? true : 'The :field field must differ from the username.';
    }],
];
```

A reusable rule receives the value, the parameter, the field name and the data:

```php
$mf('validator')->rule('multiple', function ($value, $param) {
    return 0 === $value % $param;
}, 'The :field field must be a multiple of :param.');

$rules = ['count' => ['integer', 'multiple' => 5]];
```

## Messages

Customize messages by field and rule, or by rule:

```php
$mf('validator')->validate($data, $rules, [
    'email.required' => 'We need your email address.',
    'required' => 'The :field field is mandatory.',
]);
```

Placeholders: `:field` (underscores become spaces), `:param` (the rule parameter), `:min` and `:max` (for `between`).
Nested fields use the pattern (`items.*.sku.required`) or the path of an item (`items.0.sku.required`).

## Nested fields

Dots select array keys (like in a JSON body), `*` each item of an array:

```php
$data = $mf('request')->validate([
    'address.city' => ['required', 'string'],
    'items' => ['required', 'array'],
    'items.*.sku' => ['required', 'string'],
    'items.*.quantity' => ['integer', 'min' => 1],
]);
```

-   errors use the path of the item: `items.1.quantity`
-   `*` on a missing value or a non-array checks nothing, so add rules to the array itself (`'items' => ['required', 'array']`)
-   the validated data keeps the structure, `['address' => ['city' => 'Rome'], 'items' => [...]]`, with only the validated keys of nested arrays (unless the array has rules too)
-   a key that contains dots, like `tags.main`, is validated as a single field

## Types of the validated values

Values from forms and query strings are strings: `castTypes()` converts the validated `integer`, `numeric` and `boolean` fields, including those of `$request->validate()`.

```php
$mf('validator')->castTypes();

$mf('validator')->validate(['age' => '30', 'price' => '9.90', 'active' => 'false'], [
    'age' => ['integer'],
    'price' => ['numeric'],
    'active' => ['boolean'],
]);
// ['age' => 30, 'price' => 9.9, 'active' => false]
```

Empty values aren't converted, and the conversion is off by default.
