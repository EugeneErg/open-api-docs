# Names, maps and extensions

## Maps take names as named arguments

Everything in a document that has a name — a schema in `components`, a property, a parameter, a media type, a path — is the key of a map, and maps take their keys as named arguments:

```php
$properties = new Schemas\Object\Properties(
    id: new Schemas\Object\Property(new Schemas\Integer\Schema(), required: true),
    name: new Schemas\Object\Property(new Schemas\String\Schema()),
);
```

A name that is not a PHP identifier — `application/json`, `/users/{id}`, `X-Request-Id`, `pets:read` — goes in by unpacking an array:

```php
$headers = new Parameters\Header\Headers(...[
    'X-Request-Id' => new Parameters\Header\SchemaParameter(new Schemas\String\Schema()),
]);
```

PHP does not allow unpacking after named arguments, so a call is either all named or all unpacked.

## `fromArray()` and the names '7' and '-1'

Unpacking has one trap: PHP stores the key `'7'` or `'-1'` as an integer, and an integer key becomes a *positional* argument — the name would silently disappear. So every map refuses an item without a name, and every map has `fromArray()`, which takes any names at all:

```php
$reactions = Schemas\Object\Properties::fromArray([
    '+1' => new Schemas\Object\Property(new Schemas\Integer\Schema()),
    '-1' => new Schemas\Object\Property(new Schemas\Integer\Schema()),
]);

try {
    new Schemas\Object\Properties(...['7' => new Schemas\Object\Property(new Schemas\Integer\Schema())]);
} catch (OpenapiExceptionInterface $exception) {
    echo $exception->getMessage();
}
```

```text
Properties needs a name for every item. Integer-like names such as "7" or "-1" turn into positions when PHP spreads an array: pass such names through Properties::fromArray().
```

`fromArray()` is the usual choice for keys coming from data — the paths of a router, the media types of a controller.

## Lists refuse names

Lists — `Strings`, `Tags`, `Servers`, `Securities`, `allOf`, `oneOf` — are the other way round: a name would be lost when the list is written, so a named item is refused. `Untyped\Schemas` serves both: as `components.schemas`, a `mapping` or `$defs` it needs names; as `allOf`, `anyOf`, `oneOf` or `prefixItems` it refuses them.

The one map whose items may come without a name is an operation's parameter list: a parameter registered in `components.parameters` takes its name from the registration. See [Parameters](./parameters#shared-parameters).

## Extensions

Almost every object has an `extensions` argument for the `x-` fields. The prefix is added by the package, so it is never written:

```php
$schema = new Schemas\String\Schema(extensions: new Extensions(...[
    'internal' => true,
    'code-samples' => new Schemas\Array\OpenapiArray('curl …'),
]));
```

```yaml
type: string
x-internal: true
x-code-samples:
  - curl …
```

- A value is any JSON value; objects and lists are `Object\OpenapiObject` and `Array\OpenapiArray`, the same literals as in examples.
- The rule has no exceptions: `x-legacy` written by hand becomes `x-x-legacy`. That is legal — the specification asks only that the name start with `x-` — and it keeps one spelling for every field.
- The `x-oai-` and `x-oas-` prefixes are reserved by the OpenAPI Initiative in 3.1. The package accepts them, since a document with them is legal, but your own extensions are better named otherwise.

Three objects look like plain maps but have extensions of their own: the Paths Object, the Responses Object of an operation and the Callback Object. Theirs go into the second argument of `fromArray()`:

```php
$paths = Paths::fromArray(
    ['/users' => new Paths\Path(get: $listUsers)],
    new Extensions(section: 'users'),
);
```

`webhooks` and the sections of `components` are declared by the specification as plain `Map[string, …]`: extensions there belong to the `Openapi` or `Components` object, and setting them on the map is refused. An `x-…` key in such a map is the name of an entry — in GitHub's description, `components.headers` really has a header called `x-common-marker-version` — and it is read as one.
