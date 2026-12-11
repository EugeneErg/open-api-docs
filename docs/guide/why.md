# Why this library

An OpenAPI document is a large tree with references in it. Written by hand in YAML, it drifts: a schema is copied instead of referenced, a `$ref` points at a component that was renamed, a path says `{id}` and the parameter is called `userId`. Nothing complains until a client generator or a validator does.

This library makes the document out of PHP objects:

```php
$user = new Schemas\Object\Schema(properties: new Schemas\Object\Properties(
    id: new Schemas\Object\Property(new Schemas\Integer\Schema(format: Schemas\Integer\Format::Int64), required: true),
    email: new Schemas\Object\Property(new Schemas\String\Schema(format: Schemas\String\Format::Email)),
));

$openapi = new Openapi(
    info: new Info(title: 'Example API', version: '1.0.0'),
    components: new Components(schemas: new Schemas\Untyped\Schemas(User: $user)),
    paths: new Paths(...[
        '/users' => new Paths\Path(get: new Paths\Operation(
            responses: new Responses(x200: new Responses\Response(
                description: 'All users',
                content: RequestBodies\Contents::fromArray([
                    'application/json' => new RequestBodies\Content(schema: new Schemas\Array\Schema(items: $user)),
                ]),
            )),
        )),
    ]),
);

(new Builder(...['openapi.yaml' => $openapi]))->save($output, new YamlEncoder());
```

`$user` lies in `components.schemas`, so in the response it is printed as `$ref: "#/components/schemas/User"`. There is no reference string anywhere in the code.

What sets it apart:

- **References are objects.** The same object in two places is one component and a `$ref`. A schema, a response, a parameter, a security scope or a linked operation is referred to by passing it, so a reference cannot point at something that does not exist. See [References](./references).
- **One set of objects, every version.** OpenAPI 3.0 and 3.1 disagree on `nullable`, `exclusiveMinimum`, `const` and the `null` type. The objects stay the same; the version of the document decides how they are printed, and 3.2 adds its own fields on top. See [Versions](./versions) and [OpenAPI 3.2](./oas-32).
- **The types say what is allowed.** A path parameter has no `allowEmptyValue` and is always required; an enumeration has no `minLength`; a non-negative bound is `int<0, max>` for PHPStan. What the types cannot say, the constructors check. See [Errors](./errors).
- **It reads documents too.** `Reader` turns JSON or YAML back into the same objects, keeping shared references shared, so a document from another tool can be edited and written back. See [Reading documents](./reading).

## Who it is for

- **APIs whose documentation is written in code** but not as attributes on controllers: a document assembled from the same value objects, enums and constants the application already has.
- **Generators**: anything that produces OpenAPI from another description — routes, validation rules ([eugene-erg/assert-open-api](/packages/assert) does that for `eugene-erg/assert`), database schemas.
- **Tools that change existing documents**: merge two specifications, split one into files, upgrade 3.0 to 3.1, add an `x-` field to every operation.
- **Tests** that build a small document and check what a client or a validator does with it.

## When not to use it

- **You want the documentation next to each controller action**, as attributes scanned from the source: zircote/swagger-php does exactly that, or a framework bundle built on it.
- **You want it inferred from a Laravel application** with no description at all: a route-and-type inspector such as dedoc/scramble.
- **The project runs on PHP 8.2 or older.** The package needs PHP 8.3+, for typed class constants among other things.
- **You validate HTTP requests against a document.** This package builds and reads documents; a PSR-7 validator such as league/openapi-psr7-validator checks traffic against them.
