# Errors

A document the specification does not allow cannot be built. Some mistakes cannot even be written — a path parameter has no `required: false`, an enumeration has no `pattern`, a non-negative bound is `int<0, max>` for PHPStan — and the rest are refused with an exception.

## When

- **In a constructor**, for what an object knows about itself: inverted bounds, a `multipleOf` that is not positive, a discriminator without `oneOf`/`anyOf`/`allOf`, `example` together with `examples`, `value` together with `externalValue`, a repeated or impossible enumeration value, a path template that disagrees with its parameters, a 3.1 field in a 3.0 `Openapi`.
- **In the build** (`prepareToSave()`, `encode()`, `save()`), for what depends on the document: a reference to something registered nowhere, a keyword the document's version does not have, a parameter listed twice, an oauth2 scope that no flow declares.

## Where

The object that refuses is the deepest one, and it does not know where in the document it is. So on the way up every container adds its step, and the message starts with the place as a JSON pointer, file name first:

```php
$openapi = new Openapi(info: $info, paths: new Paths(...[
    '/users/{id}' => new Paths\Path(
        get: new Paths\Operation(responses: new Responses(x200: new Responses\Response(
            description: 'The user',
            content: RequestBodies\Contents::fromArray([
                'application/json' => new RequestBodies\Content(schema: new Schemas\Array\Schema()),
            ]),
        ))),
        parameters: new Parameters\Parameters(paths: new Parameters\Path\Paths(
            id: new Parameters\Path\SchemaParameter(new Schemas\Integer\Schema()),
        )),
    ),
]));

try {
    (new Builder(...['openapi.json' => $openapi]))->prepareToSave();
} catch (OpenapiExceptionInterface $exception) {
    echo $exception->getMessage(), "\n";
    echo $exception->place(), "\n";
}
```

```text
openapi.json/paths/~1users~1{id}/get/responses/200/content/application~1json/schema: An array schema must declare "items" in OpenAPI 3.0; it is optional only since 3.1.
openapi.json/paths/~1users~1{id}/get/responses/200/content/application~1json/schema
```

The pointer follows RFC 6901, so `/users/{id}` appears as `~1users~1{id}`. `place()` returns it separately. An object refused in its own constructor is not in any document yet: there `place()` is `null`, and the stack trace points at the line of your code that built it.

## What

Every exception of the package implements `EugeneErg\OpenApi\Exceptions\OpenapiExceptionInterface`:

| Exception | When |
|---|---|
| `InvalidSchemaOpenapiException` | a schema's keywords disagree with each other or with the version |
| `InvalidPathOpenapiException` | a path template disagrees with the path parameters |
| `ComponentsNotFoundOpenapiException` | a `$ref` is needed, but the object is in no `components` |
| `SecuritySchemeNotFoundOpenapiException` | a requirement uses a scheme not registered in `components.securitySchemes` |
| `ScopeNotFoundOpenapiException` | a `Scope` is declared in no oauth2 flow of the document |
| `OperationNotFoundOpenapiException` | a `Link` leads to an operation that is in none of the documents |
| `InvalidDocumentOpenapiException` | `Reader` met a document that is broken or that it cannot read |
| `InvalidArgumentOpenapiException` | the other invariants of the specification |

They extend the SPL exceptions — `InvalidArgumentException`, `LogicException`, `RuntimeException` — that fit them.

## What is not checked

The invariants of the specification are checked, not the meaning of the API: the package catches `{id}` without a parameter, but not a schema that describes something other than what the server returns. For that, test the server against the document.

Running a linter such as Redocly or Spectral over the output is still worth it — style rules are not the specification. The package's own test documents go through Redocly's structural rules, in JSON and in YAML.
