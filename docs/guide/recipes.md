# Recipes

## Generic wrappers as functions

A document is code, so the repeated shapes — a page of items, an envelope, an error — are functions:

```php
function pageOf(Schemas\Abstract\AbstractSchema $item): Schemas\Object\Schema
{
    return new Schemas\Object\Schema(properties: new Schemas\Object\Properties(
        items: new Schemas\Object\Property(new Schemas\Array\Schema(items: $item), required: true),
        nextPage: new Schemas\Object\Property(new Schemas\String\Schema(format: Schemas\String\Format::Uri, nullable: true), required: true),
    ));
}

function json(Schemas\Abstract\AbstractSchema $schema): RequestBodies\Contents
{
    return RequestBodies\Contents::fromArray(['application/json' => new RequestBodies\Content(schema: $schema)]);
}

$listUsers = new Paths\Operation(
    responses: new Responses(x200: new Responses\Response(description: 'A page of users', content: json(pageOf($user)))),
    id: 'listUsers',
);
```

`$user` inside the page is still a `$ref` when it is registered in `components`.

## One error response for every operation

```php
$problem = new Schemas\Object\Schema(properties: new Schemas\Object\Properties(
    title: new Schemas\Object\Property(new Schemas\String\Schema(), required: true),
    detail: new Schemas\Object\Property(new Schemas\String\Schema()),
));
$error = new Responses\Response(
    description: 'An error',
    content: RequestBodies\Contents::fromArray([
        'application/problem+json' => new RequestBodies\Content(schema: $problem),
    ]),
);

function operation(Responses\Response $success, string $id, Responses\Response $error): Paths\Operation
{
    return new Paths\Operation(responses: new Responses(x200: $success, default: $error), id: $id);
}

$openapi = new Openapi(
    info: $info,
    components: new Components(
        schemas: new Schemas\Untyped\Schemas(Problem: $problem),
        responses: new Responses(Error: $error),
    ),
    paths: new Paths(...[
        '/users' => new Paths\Path(get: operation($ok, 'listUsers', $error)),
        '/orders' => new Paths\Path(get: operation($ok, 'listOrders', $error)),
    ]),
);
```

Every `default` is printed as `$ref: "#/components/responses/Error"`.

## Keep the committed document up to date

Build the document in one place, write it with a Composer script, and let a test fail when the file in the repository is stale:

```php
// docs/openapi.php
function buildOpenapi(): Builder
{
    $info = new Info(title: 'Example API', version: '1.0.0');

    return new Builder(...['openapi.yaml' => new Openapi(info: $info, paths: new Paths())]);
}

// bin/openapi.php, run by "composer openapi"
buildOpenapi()->save($output, new YamlEncoder());

// tests/OpenapiTest.php
$expected = buildOpenapi()->encode(encoder: new YamlEncoder())['openapi.yaml'];
$committed = file_get_contents($output . '/openapi.yaml');
assert($committed === $expected, 'Run composer openapi and commit the result.');
```

## Serve the document

`encode()` returns strings, so any framework can return them:

```php
$contents = $builder->encode()['openapi.json'];
// return new Response($contents, 200, ['Content-Type' => 'application/json']);
```

For a document that does not change between deployments, build it once at deploy time with `save()` and serve the file.

## Upgrade a document from 3.0 to 3.1

Read the old document, and build a new one from its parts with the other version. `nullable`, the exclusive bounds and single-value enumerations change their form by themselves:

```php
$old = Reader::read('{"openapi": "3.0.3", "info": {"title": "Pets", "version": "1"}, "paths": {},
    "components": {"schemas": {
        "Name": {"type": "string", "nullable": true},
        "Age": {"type": "integer", "minimum": 0, "exclusiveMinimum": true}
    }}}');

$new = new Openapi(
    info: $old->info,
    components: $old->components,
    paths: $old->paths,
    servers: $old->servers,
    security: $old->security,
    tags: $old->tags,
    externalDocs: $old->externalDocs,
    version: Version::V310,
    extensions: $old->extensions,
);

echo (new Builder(...['openapi.json' => $new]))->encode()['openapi.json'];
```

```json
{
    "openapi": "3.1.0",
    "info": {
        "title": "Pets",
        "version": "1"
    },
    "components": {
        "schemas": {
            "Name": {
                "type": [
                    "string",
                    "null"
                ]
            },
            "Age": {
                "type": "integer",
                "exclusiveMinimum": 0
            }
        }
    }
}
```

The other way, 3.1 to 3.0, works the same as long as the document uses nothing 3.0 lacks; whatever it does use is refused with its place.

## Split a document into files

Put the components into one document and the paths into another: the references between them get the file name by themselves.

```php
$openapi = Reader::read(file_get_contents('openapi.json'));

$files = (new Builder(...[
    'components.json' => new Openapi(info: $openapi->info, components: $openapi->components),
    'openapi.json' => new Openapi(info: $openapi->info, paths: $openapi->paths),
]))->save($output);
```

A reference that was `#/components/schemas/Pet` becomes `components.json#/components/schemas/Pet`.

## A file per schema

`redocly split` keeps every component in a file of its own. The same layout from objects: pass each schema beside the document, under the name of its file.

```php
$openapi = Reader::read('{"openapi": "3.1.0", "info": {"title": "Pets", "version": "1"},
    "paths": {"/pets": {"get": {"responses": {"200": {"description": "Pets", "content":
        {"application/json": {"schema": {"$ref": "#/components/schemas/Pet"}}}}}}}},
    "components": {"schemas": {"Pet": {"type": "object", "properties": {"tag": {"$ref": "#/components/schemas/Tag"}}},
        "Tag": {"type": "string"}}}}');

$files = ['openapi.json' => $openapi];

foreach ($openapi->components->schemas->items as $name => $schema) {
    $files['components/schemas/' . $name . '.json'] = $schema;
}

$written = (new Builder(...$files))->encode();

echo $written['components/schemas/Pet.json'];
```

```json
{
    "type": "object",
    "properties": {
        "tag": {
            "$ref": "Tag.json"
        }
    }
}
```

The declarations stay in `components` as references to the files, and `Reader::readDescription()` reads the layout back. To go the other way — one self-contained document from a split description — read it with `Reader::readAll()` and write what it returns.

## Merge two documents

Each map's `items` is a plain array, so documents are merged with `+` and `fromArray()`:

```php
$pets = Reader::read('{"openapi": "3.0.3", "info": {"title": "Pets", "version": "1"},
    "paths": {"/pets": {"get": {"responses": {"200": {"description": "Pets"}}}}},
    "components": {"schemas": {"Pet": {"type": "object"}}}}');
$orders = Reader::read('{"openapi": "3.0.3", "info": {"title": "Orders", "version": "1"},
    "paths": {"/orders": {"get": {"responses": {"200": {"description": "Orders"}}}}},
    "components": {"schemas": {"Order": {"type": "object"}}}}');

$shop = new Openapi(
    info: new Info(title: 'Shop', version: '2.0.0'),
    components: new Components(schemas: Schemas\Untyped\Schemas::fromArray(
        $pets->components->schemas->items + $orders->components->schemas->items,
    )),
    paths: Paths::fromArray($pets->paths->items + $orders->paths->items),
);
```

`+` keeps the first of two equal keys; check `array_intersect_key()` first if two documents may name a schema the same way.

## Schemas from validation rules

If the application validates input with [eugene-erg/assert](https://eugeneerg.github.io/assert-docs/), [eugene-erg/assert-open-api](/packages/assert) turns the rules into schemas of this package — and schemas back into rules — so the documentation and the validation are written once.
