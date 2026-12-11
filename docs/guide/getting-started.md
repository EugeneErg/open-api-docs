# Getting started

## Install

```bash
composer require eugene-erg/open-api
```

PHP 8.3+ with `ext-json`. There are no other dependencies. `ext-yaml` is needed only to *read* YAML documents; writing YAML is built in.

## The first document

```php
use EugeneErg\OpenApi\Builder;
use EugeneErg\OpenApi\Components;
use EugeneErg\OpenApi\Components\Parameters;
use EugeneErg\OpenApi\Components\RequestBodies;
use EugeneErg\OpenApi\Components\Responses;
use EugeneErg\OpenApi\Components\Schemas;
use EugeneErg\OpenApi\Info;
use EugeneErg\OpenApi\Openapi;
use EugeneErg\OpenApi\Paths;
use EugeneErg\OpenApi\Serialization\YamlEncoder;

$user = new Schemas\Object\Schema(properties: new Schemas\Object\Properties(
    id: new Schemas\Object\Property(new Schemas\Integer\Schema(), required: true),
    name: new Schemas\Object\Property(new Schemas\String\Schema(maxLength: 100), required: true),
));

$openapi = new Openapi(
    info: new Info(title: 'Example API', version: '1.0.0'),
    components: new Components(schemas: new Schemas\Untyped\Schemas(User: $user)),
    paths: new Paths(...[
        '/users/{id}' => new Paths\Path(
            get: new Paths\Operation(
                responses: new Responses(
                    x200: new Responses\Response(
                        description: 'The user',
                        content: RequestBodies\Contents::fromArray([
                            'application/json' => new RequestBodies\Content(schema: $user),
                        ]),
                    ),
                    x404: new Responses\Response(description: 'No such user'),
                ),
                id: 'getUser',
            ),
            parameters: new Parameters\Parameters(paths: new Parameters\Path\Paths(
                id: new Parameters\Path\SchemaParameter(new Schemas\Integer\Schema(minimum: 1)),
            )),
        ),
    ]),
);

echo (new Builder(...['openapi.yaml' => $openapi]))->encode(encoder: new YamlEncoder())['openapi.yaml'];
```

```yaml
openapi: 3.0.3
info:
  title: Example API
  version: 1.0.0
paths:
  /users/{id}:
    get:
      responses:
        "200":
          description: The user
          content:
            application/json:
              schema:
                $ref: "#/components/schemas/User"
        "404":
          description: No such user
      operationId: getUser
    parameters:
      - required: true
        schema:
          type: integer
          minimum: 1
        name: id
        in: path
components:
  schemas:
    User:
      type: object
      properties:
        id:
          type: integer
        name:
          type: string
          maxLength: 100
      required:
        - id
        - name
```

A few things to notice:

- **Names are named arguments.** `Schemas(User: $user)`, `Properties(id: …)`, `Paths\Paths(id: …)`. Names that are not PHP identifiers — `/users/{id}`, `application/json` — go in by unpacking an array or through `fromArray()`. See [Names, maps and extensions](./names).
- **Response codes have an `x` prefix**: a named argument cannot start with a digit, so `x200` is printed as `"200"`.
- **`$user` is printed as a `$ref`** in the response because the same object is in `components.schemas`. See [References](./references).
- **The path parameter has no `required` argument.** A path parameter is always required, so the class has no way to say otherwise. The template `{id}` and the parameter `id` are checked against each other when the document is constructed.

## Build, encode, save

`Builder` takes the documents with their **file names as keys**. The name is what references between files carry, so `new Builder($openapi)` without a key is refused.

```php
$builder = new Builder(...['openapi.json' => $openapi]);

$builder->prepareToSave();                  // ['openapi.json' => stdClass]
$builder->encode();                         // ['openapi.json' => '{ … }'], JSON by default
$builder->encode(encoder: new YamlEncoder());
$builder->save($output);                    // writes $output/openapi.json
$builder->save($output, new YamlEncoder()); // the same, as YAML
```

The encoder does not rename the file: the extension is whatever the key says. `JsonEncoder` takes `json_encode()` flags of your own; any `Serialization\EncoderInterface` can replace both.

### Brief and verbose

By default a value equal to its default is not printed: `required: false`, `deprecated: false`, `uniqueItems: false`. Pass `verbose: true` to `prepareToSave()`, `encode()` or `save()` to write them out — it is the same document either way.

```php
$builder->encode(verbose: true);
```

## What next

- [Schemas](./schemas) — the typed schema classes and how their names read.
- [Paths and operations](./paths) and [Parameters](./parameters).
- [Versions](./versions) — `version: Version::V310` and what changes, and [OpenAPI 3.2](./oas-32).
- [Reading documents](./reading) — the way back, from JSON or YAML to objects.
