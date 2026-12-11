# References

There is no `$ref` string to write in this package. A reference is the object itself: put it into a section of `components`, use the same instance somewhere else, and the builder prints a `$ref` there.

## Components and identity

```php
$error = new Schemas\Object\Schema(properties: new Schemas\Object\Properties(
    message: new Schemas\Object\Property(new Schemas\String\Schema(), required: true),
));
$notFound = new Responses\Response(
    description: 'Not found',
    content: RequestBodies\Contents::fromArray([
        'application/json' => new RequestBodies\Content(schema: $error),
    ]),
);

$openapi = new Openapi(
    info: $info,
    components: new Components(
        schemas: new Schemas\Untyped\Schemas(Error: $error),
        responses: new Responses(NotFound: $notFound),
    ),
    paths: new Paths(...[
        '/users' => new Paths\Path(get: new Paths\Operation(responses: new Responses(
            x200: new Responses\Response(description: 'OK'),
            x404: $notFound,
        ))),
    ]),
);
```

`x404` is printed as `$ref: "#/components/responses/NotFound"`, and inside `NotFound` the schema as `$ref: "#/components/schemas/Error"`.

Objects are compared by **identity**, not by value. Two schemas that print the same are still two schemas, and one that is not in `components` is written out in full wherever it is used — which is what you want for a small inline schema and the reason to register a shared one.

Every section of `components` works this way: `schemas`, `responses`, `parameters`, `examples`, `requestBodies`, `headers`, `securitySchemes`, `links`, `callbacks` and, in 3.1, `pathItems`.

## Several files

Hand the builder several documents, and a reference into another file carries its name:

```php
$components = new Openapi(
    info: $info,
    components: new Components(
        schemas: new Schemas\Untyped\Schemas(Error: $error),
        responses: new Responses(NotFound: $notFound),
    ),
);
$api = new Openapi(
    info: $info,
    paths: new Paths(...[
        '/users' => new Paths\Path(get: new Paths\Operation(responses: new Responses(
            x200: new Responses\Response(description: 'OK'),
            x404: $notFound,
        ))),
    ]),
);

$files = (new Builder(...[
    'components.yaml' => $components,
    'openapi.yaml' => $api,
]))->encode(encoder: new YamlEncoder());

echo $files['openapi.yaml'];
```

```yaml
openapi: 3.0.3
info:
  title: Example API
  version: 1.0.0
paths:
  /users:
    get:
      responses:
        "200":
          description: OK
        "404":
          $ref: components.yaml#/components/responses/NotFound
```

Documents that refer to each other have to be of the same version: a 3.0 document pointing into a 3.1 one would read 3.1 schemas as 3.0. The build refuses that and names both files. One `Builder` may still hold a 3.0 and a 3.1 document side by side as long as they do not refer to each other.

## A file per object

A description may also keep single objects in files of their own — a schema, a path item, a response — the way `redocly split` lays it out. Pass such an object beside the documents, under its file name:

```php
$users = new Paths\Path(get: new Paths\Operation(
    responses: new Responses(x200: new Responses\Response(
        description: 'The users.',
        content: RequestBodies\Contents::fromArray([
            'application/json' => new RequestBodies\Content(schema: new Schemas\Array\Schema(items: $user)),
        ]),
    )),
    id: 'listUsers',
));

$files = (new Builder(...[
    'openapi.yaml' => new Openapi(
        info: $info,
        components: new Components(schemas: new Schemas\Untyped\Schemas(User: $user)),
        paths: new Paths(...['/users' => $users]),
    ),
    'schemas/User.yaml' => $user,
    'paths/users.yaml' => $users,
]))->encode(encoder: new YamlEncoder());

echo $files['paths/users.yaml'];
```

```yaml
get:
  responses:
    "200":
      description: The users.
      content:
        application/json:
          schema:
            type: array
            items:
              $ref: "../schemas/User.yaml"
  operationId: listUsers
```

Every use of the object becomes a reference to its file, relative to the file it stands in: in `openapi.yaml` the path is `$ref: paths/users.yaml` and the declaration of `User` is `$ref: schemas/User.yaml`; a schema that refers to itself is `$ref: "#"`; an operation without an id is reached by `operationRef: paths/users.yaml#/get`.

Such a file has no `openapi` field and so no version of its own: it is written in the version of the document that refers to it, and documents of different versions cannot share it. One object passed as two files is kept in the first, and the second becomes a reference to it. `Reader::readDescription()` reads such a description back — see [Reading documents](./reading#a-file-per-object).

## A reference with a description of its own

When a use has to say something different from the component, wrap it in `Reference`. In 3.1 a reference may carry its own `summary` and `description`:

```php
$responses = new Responses(
    x404: new Reference($notFound, description: 'The user was not found.'),
    x410: $notFound, // a plain $ref
);
```

`Reference` takes the target object too, so there is still only one way to refer to something. It works for schemas, responses, request bodies, parameters, headers, examples, links and path items. 3.0 has no such override: there the build refuses a `Reference` with a `summary` or a `description`.

## Recursive schemas

A schema cannot be passed to its own constructor, so the inner use is deferred with a closure:

```php
$node = new Schemas\Object\Schema(properties: new Schemas\Object\Properties(
    value: new Schemas\Object\Property(new Schemas\String\Schema(), required: true),
    children: new Schemas\Object\Property(new Schemas\Array\Schema(
        items: new DeferredSchema(static function () use (&$node): Schemas\Object\Schema {
            return $node;
        }),
    )),
));

$openapi = new Openapi(info: $info, components: new Components(
    schemas: new Schemas\Untyped\Schemas(Node: $node),
));
```

`children.items` becomes `$ref: "#/components/schemas/Node"`. A recursive schema has to be registered in `components`: written out in place, it would never end. The same trick with `Paths\DeferredOperation` lets an operation [link to itself](./paths#links).

## `$defs`, `$dynamicRef`

In 3.1 a schema may keep schemas of its own in `$defs`; one used from there is referred to by the same rule:

```php
$street = new Schemas\String\Schema(minLength: 1);

$address = new Schemas\Object\Schema(
    properties: new Schemas\Object\Properties(
        street: new Schemas\Object\Property($street),
    ),
    resource: new Schemas\Abstract\Resource(defs: new Schemas\Untyped\Schemas(Street: $street)),
);

$openapi = new Openapi(
    info: $info,
    components: new Components(schemas: new Schemas\Untyped\Schemas(Address: $address)),
    version: Version::V310,
);
// street: {"$ref": "#/components/schemas/Address/$defs/Street"}
```

`$dynamicRef` takes the target schema as well, and the builder writes its `$dynamicAnchor`:

```php
$tree = new Schemas\Object\Schema(resource: new Schemas\Abstract\Resource(dynamicAnchor: 'node'));
$anyNode = new Schemas\Untyped\Schema(resource: new Schemas\Abstract\Resource(dynamicRef: $tree));
// {"$dynamicRef": "#node"}
```

The other core keywords — `$id`, `$schema`, `$vocabulary`, `$anchor`, `$comment` — live in the same `Resource` object.

## When a reference cannot be made

A reference that has nowhere to point is an error at build time, not a broken document:

- a schema in a discriminator's `mapping` that is in no `components.schemas` — `ComponentsNotFoundOpenapiException`;
- a `Link` to an operation that is in none of the documents — `OperationNotFoundOpenapiException`;
- an oauth2 `Scope` that no flow declares — `ScopeNotFoundOpenapiException`.

See [Errors](./errors).
