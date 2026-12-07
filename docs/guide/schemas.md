# Schemas

A schema is an object of the class of its type. The class decides which keywords exist: a string schema has `minLength` and `pattern`, an array schema has `items`, and neither has the other's.

| Class | `type` | Keywords of its own |
|---|---|---|
| `String\Schema` | `string` | `minLength`, `maxLength`, `pattern`, `format`, `contentEncoding`, `contentMediaType`, `contentSchema` |
| `Integer\Schema`, `Number\Schema` | `integer`, `number` | `minimum`, `maximum`, `exclusiveMinimum`, `exclusiveMaximum`, `multipleOf`, `format` |
| `Boolean\Schema` | `boolean` | |
| `Array\Schema` | `array` | `items`, `prefixItems`, `minItems`, `maxItems`, `uniqueItems`, `contains`, `minContains`, `maxContains`, `unevaluatedItems` |
| `Object\Schema` | `object` | `properties`, `required`, `additionalProperties`, `patternProperties`, `propertyNames`, `minProperties`, `maxProperties`, `dependentRequired`, `dependentSchemas`, `unevaluatedProperties` |
| `Null\Schema` | `null` (3.1 only) | |
| `Untyped\Schema` | none | only the composition and annotation keywords |

All of them live under `EugeneErg\OpenApi\Components\Schemas`, and all share the annotations — `title`, `description`, `nullable`, `access`, `deprecated`, `default`, `example`, `examples`, `externalDocs`, `xml`, `extensions` — and the applicators `allOf`, `anyOf`, `oneOf`, `not`, `if`/`then`/`else`, `discriminator`.

## A typical object

```php
use EugeneErg\OpenApi\Components\Schemas;
use EugeneErg\OpenApi\Components\Schemas\Abstract\Access;

$product = new Schemas\Object\Schema(
    properties: new Schemas\Object\Properties(
        id: new Schemas\Object\Property(
            new Schemas\String\Schema(format: Schemas\String\Format::Uuid, access: Access::ReadOnly),
            required: true,
        ),
        name: new Schemas\Object\Property(new Schemas\String\Schema(minLength: 1, maxLength: 200), required: true),
        price: new Schemas\Object\Property(
            new Schemas\Number\Schema(minimum: 0, exclusiveMinimum: true, multipleOf: 0.01),
            required: true,
        ),
        tags: new Schemas\Object\Property(
            new Schemas\Array\Schema(items: new Schemas\String\Schema(), maxItems: 10, uniqueItems: true),
        ),
        discontinued: new Schemas\Object\Property(
            new Schemas\Boolean\Schema(default: new Schemas\Boolean\Value(false)),
        ),
        note: new Schemas\Object\Property(
            new Schemas\String\Schema(nullable: true, example: new Schemas\String\Value('Fragile')),
        ),
    ),
    description: 'A product of the catalogue.',
    additionalProperties: false,
);

$openapi = new Openapi(info: $info, components: new Components(
    schemas: new Schemas\Untyped\Schemas(Product: $product),
));

echo (new Builder(...['openapi.yaml' => $openapi]))->encode(encoder: new YamlEncoder())['openapi.yaml'];
```

```yaml
openapi: 3.0.3
info:
  title: Example API
  version: 1.0.0
paths: {}
components:
  schemas:
    Product:
      type: object
      description: A product of the catalogue.
      properties:
        id:
          type: string
          readOnly: true
          format: uuid
        name:
          type: string
          minLength: 1
          maxLength: 200
        price:
          type: number
          minimum: 0
          exclusiveMinimum: true
          multipleOf: 0.01
        tags:
          type: array
          items:
            type: string
          maxItems: 10
          uniqueItems: true
        discontinued:
          type: boolean
          default: false
        note:
          type: string
          nullable: true
          example: Fragile
      required:
        - id
        - name
        - price
      additionalProperties: false
```

The same object in a 3.1 document prints `exclusiveMinimum: 0` and `type: [string, "null"]` — see [3.0 and 3.1](./versions).

- **`required` is a flag of the property**, so a required name cannot be misspelt. Names that `properties` does not describe (their shape comes from `additionalProperties`, `patternProperties` or a composition) go into the schema's own `required: new Strings(…)`.
- **`format`** takes the enum of the known formats — `String\Format`, `Integer\Format`, `Number\Format` — or any string: JSON Schema declares `format` an open annotation.
- **Bounds are checked**: `minLength: 5, maxLength: 2` or a `multipleOf` that is not positive is refused when the schema is constructed.

## How the class names read

Every type's namespace holds the same four kinds of class, and the ending tells them apart:

| Name | What it is | Example |
|---|---|---|
| `Schema`, `EnumSchema` | a schema | `String\Schema`, `String\EnumSchema` |
| `Schemas` | a set of **schemas**: `allOf`, `$defs`, `components.schemas` | `Untyped\Schemas` |
| `Value` | one **value**: a `default`, an `example` | `String\Value('a')` |
| the plural of the type | a set of **values**: the members of an enumeration | `String\Strings`, `Integer\Integers` |

`Object\OpenapiObject` and `Array\OpenapiArray` are the JSON literals that object and array values are made of (`Object` and `Array` are reserved words in PHP, hence the prefix):

```php
$point = new Schemas\Object\Schema(
    properties: new Schemas\Object\Properties(
        x: new Schemas\Object\Property(new Schemas\Number\Schema(), required: true),
        y: new Schemas\Object\Property(new Schemas\Number\Schema(), required: true),
    ),
    example: new Schemas\Object\Value(new Schemas\Object\OpenapiObject(x: 1.5, y: -2)),
);
```

## Composition and polymorphism

`allOf`, `anyOf` and `oneOf` take a `Schemas` without names; `not` takes a schema.

```php
$pet = new Schemas\Untyped\Schema(
    oneOf: new Schemas\Untyped\Schemas($dog, $cat),
    discriminator: new Discriminator(
        propertyName: 'petType',
        mapping: new Schemas\Untyped\Schemas(dog: $dog, cat: $cat),
    ),
);

$openapi = new Openapi(info: $info, components: new Components(
    schemas: new Schemas\Untyped\Schemas(Pet: $pet, Dog: $dog, Cat: $cat),
));
```

A discriminator needs `oneOf`, `anyOf` or `allOf` beside it, and the schemas of its `mapping` have to be registered in `components.schemas`; the mapping is printed as their references.

A schema that is *also* an object, an array and so on is written with the typed class and its applicators: `new Schemas\Object\Schema(allOf: …, properties: …)`.

## A check without a type

`{"minLength": 3}` is not "a string of three or more": a number passes it, because a string keyword does not apply to a number. To write a keyword without declaring the type, pass `declareType: false`:

```php
$atLeastThree = new Schemas\String\Schema(minLength: 3, declareType: false); // {"minLength": 3}
```

That is how "exactly one of two shapes" is usually written, as objects that only list what is required:

```php
$target = new Schemas\Untyped\Schema(oneOf: new Schemas\Untyped\Schemas(
    new Schemas\Object\Schema(declareType: false, required: new Strings('id')),
    new Schemas\Object\Schema(declareType: false, required: new Strings('owner', 'repo')),
));
```

## Several types, and null

`nullable: true` exists on every typed schema. In 3.0 it is printed as `nullable: true`, in 3.1 as a second type, `["string", "null"]`.

A union of different types is an `anyOf` of their schemas — each branch keeps the keywords of its own type:

```php
$sizeOrAuto = new Schemas\Untyped\Schema(anyOf: new Schemas\Untyped\Schemas(
    new Schemas\String\Schema(maxLength: 5),
    new Schemas\Integer\Schema(minimum: 0),
));
```

`Null\Schema` is `{"type": "null"}`. 3.0 has no such type, and a 3.0 document refuses it.

## JSON Schema 2020-12

In 3.1 a schema is a full JSON Schema, and the whole vocabulary is there: `const`, `if`/`then`/`else`, `prefixItems`, `contains`, `patternProperties`, `propertyNames`, `dependentRequired`, `dependentSchemas`, `unevaluatedItems`, `unevaluatedProperties`, `contentEncoding`, `contentMediaType`, `contentSchema`. Those a 3.0 document does not know are refused there, with the place.

```php
$withPostcode = new Schemas\Object\Schema(
    properties: new Schemas\Object\Properties(
        country: new Schemas\Object\Property(new Schemas\String\Schema(), required: true),
        postcode: new Schemas\Object\Property(new Schemas\String\Schema()),
    ),
    if: new Schemas\Object\Schema(
        properties: new Schemas\Object\Properties(
            country: new Schemas\Object\Property(new Schemas\String\EnumSchema(new Strings('GB'))),
        ),
        declareType: false,
    ),
    then: new Schemas\Object\Schema(declareType: false, required: new Strings('postcode')),
);
```

The core keywords — `$id`, `$schema`, `$anchor`, `$dynamicAnchor`, `$dynamicRef`, `$defs`, `$vocabulary`, `$comment` — are passed together as a `Resource`; see [References](./references#defs-dynamicref).

Lists of values, single values and `const` are the subject of [Enumerations](./enumerations).
