# Enumerations

A closed set of values has a schema of its own: the `EnumSchema` of its type.

```php
$status = new Schemas\String\EnumSchema(
    new Strings('active', 'blocked', 'deleted'),
    nullable: true,
    default: new Schemas\String\Value('active'),
);
$priority = new Schemas\Integer\EnumSchema(new Schemas\Integer\Integers(1, 2, 3));
$kind = new Schemas\String\EnumSchema(new Strings('user'));
$deleted = new Schemas\Boolean\EnumSchema(true);
$size = new Schemas\Untyped\EnumSchema(new Schemas\Untyped\Values('auto', 0));

$openapi = new Openapi(info: $info, components: new Components(schemas: new Schemas\Untyped\Schemas(
    Status: $status,
    Kind: $kind,
    Size: $size,
)));

echo json_encode((new Builder(...['openapi.json' => $openapi]))->prepareToSave()['openapi.json']->components->schemas, JSON_PRETTY_PRINT);
```

```json
{
    "Status": {
        "type": "string",
        "nullable": true,
        "default": "active",
        "enum": [
            "active",
            "blocked",
            "deleted",
            null
        ]
    },
    "Kind": {
        "type": "string",
        "enum": [
            "user"
        ]
    },
    "Size": {
        "enum": [
            "auto",
            0
        ]
    }
}
```

## Why not `enum:` on an ordinary schema

Once the values are listed, a keyword that checks something — `minLength`, `pattern`, `minimum`, `items`, `properties`, `allOf` — either holds for every value and adds nothing, or cuts some values off, and then it is a mistake. So `EnumSchema` has no such parameters. What is left are the annotations: `title`, `description`, `nullable`, `access`, `deprecated`, `xml`, `format`, `default`, `externalDocs`, the content annotations of strings and the 3.1 `Resource`.

When an enumeration really has to be combined with something else, that is an `allOf`:

```php
$deletedDog = new Schemas\Untyped\Schema(allOf: new Schemas\Untyped\Schemas(
    $dog,
    new Schemas\Object\EnumSchema(new Schemas\Object\Objects(
        new Schemas\Object\OpenapiObject(deleted: true),
    )),
));
```

## What the package does itself

- **`const`.** A single value is printed as `const` in 3.1 and as a one-element `enum` in 3.0: in 3.1 `Kind` above becomes `{"type": "string", "const": "user"}`. There is no separate `const` parameter — it is the same enumeration.
- **`nullable`.** `null` is added both to the type and to the list, as 3.0.3 requires. Writing `null` among the values yourself is an error.
- **The type.** Values of one type take the typed schema; `Untyped\EnumSchema` is only for mixed sets, and `new Schemas\Untyped\EnumSchema(new Schemas\Untyped\Values('a', 'b'))` is refused with a hint to use `String\EnumSchema`. `Boolean\EnumSchema` takes one value: a list of `true` and `false` restricts nothing.

## What it refuses

```php
$attempts = [
    fn () => new Schemas\String\EnumSchema(new Strings('a', 'a')),
    fn () => new Schemas\String\EnumSchema(new Strings('a'), default: new Schemas\String\Value('b')),
    fn () => new Schemas\String\EnumSchema(new Strings('2024-13-01'), format: Schemas\String\Format::Date),
];

foreach ($attempts as $attempt) {
    try {
        $attempt();
    } catch (OpenapiExceptionInterface $exception) {
        echo $exception->getMessage(), "\n";
    }
}
```

```text
Enum lists "a" more than once.
Default "b" is not one of the enum values.
Enum value "2024-13-01" does not match format "date".
```

An empty list is refused as well. Repeats are found by meaning: `1` and `1.0` are one value, and so are two objects with the same keys in another order. The values are checked against the known formats — `date`, `date-time`, `email`, `uuid`, `ipv4`, `ipv6`, `byte`, `int32`, `float`.

## Reading enumerations

A document from elsewhere often puts `enum` next to other keywords. [Reading](./reading) takes such a schema apart by meaning: an `example` and the keywords of other types are dropped; the simple checks (`maxLength`, `pattern`, the bounds) are applied to every value — if all values pass, the keyword is dropped, if some fail, the document is refused, because those values could never be valid. Anything else is kept through an `allOf`. A `nullable: true` without `null` in the list is read as nullable, which is how it is written in practice.
