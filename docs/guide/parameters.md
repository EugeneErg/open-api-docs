# Parameters

Every location has a namespace and a class of its own, because the locations allow different things: a path parameter is always required and has no `allowEmptyValue`; a header parameter has no `allowReserved`; each location has its own set of `style`s.

| Location | List | Parameter | `style` |
|---|---|---|---|
| path | `Parameters\Path\Paths` | `Parameters\Path\SchemaParameter` | `Path\Style`: `simple`, `label`, `matrix` |
| query | `Parameters\Query\Queries` | `Parameters\Query\SchemaParameter` | `Query\Style`: `form`, `spaceDelimited`, `pipeDelimited`, `deepObject` |
| header | `Parameters\Header\Headers` | `Parameters\Header\SchemaParameter` | always `simple` |
| cookie | `Parameters\Cookie\Cookies` | `Parameters\Cookie\SchemaParameter` | `Cookie\Style`: `form`, `cookie` (3.2) |
| querystring (3.2) | `Parameters\Querystring\Querystrings` | `Parameters\ContentParameter` only | none: the whole query string is one value |

`allowReserved` is a query parameter's own until 3.1; 3.2 gives it to path parameters and form-style cookies too. The querystring location is described in [OpenAPI 3.2](./oas-32#the-query-string-as-a-whole).

The lists meet in `Parameters\Parameters`, which an operation or a whole path takes:

```php
$operation = new Paths\Operation(
    responses: $responses,
    parameters: new Parameters\Parameters(
        queries: new Parameters\Query\Queries(
            page: new Parameters\Query\SchemaParameter(
                new Schemas\Integer\Schema(minimum: 1, default: new Schemas\Integer\Value(1)),
                description: 'Page number',
            ),
            ids: new Parameters\Query\SchemaParameter(
                new Schemas\Array\Schema(items: new Schemas\Integer\Schema()),
                style: Parameters\Query\Style::PipeDelimited,
            ),
        ),
        headers: new Parameters\Header\Headers(...[
            'X-Request-Id' => new Parameters\Header\SchemaParameter(
                new Schemas\String\Schema(format: Schemas\String\Format::Uuid),
                required: true,
            ),
        ]),
        cookies: new Parameters\Cookie\Cookies(session: new Parameters\Cookie\SchemaParameter(new Schemas\String\Schema())),
    ),
);
```

The name of a parameter is its key, as everywhere in the package; `X-Request-Id` is not a PHP identifier, so it goes in by unpacking.

## A parameter with `content`

A parameter can carry a media type instead of a schema — a JSON object in a query string, say. That is `ContentParameter`, accepted by every location:

```php
$filter = new Parameters\ContentParameter(
    'application/json',
    new RequestBodies\Content(schema: new Schemas\Object\Schema(additionalProperties: new Schemas\String\Schema())),
);

$parameters = new Parameters\Parameters(queries: new Parameters\Query\Queries(filter: $filter));
```

```yaml
- content:
    application/json:
      schema:
        type: object
        additionalProperties:
          type: string
  name: filter
  in: query
```

## Shared parameters

A parameter used by many operations goes into `components.parameters`. The component has a name of its own, and the parameter keeps its name and location in a `Parameters\Parameter`:

```php
$page = new Parameters\Query\SchemaParameter(new Schemas\Integer\Schema(minimum: 1), description: 'Page number');

$openapi = new Openapi(
    info: $info,
    components: new Components(parameters: new Parameters(
        Page: new Parameters\Parameter('page', $page),
    )),
    paths: new Paths(...[
        '/users' => new Paths\Path(get: new Paths\Operation(
            responses: $responses,
            // registered, so passed without a name: it is printed as a $ref
            parameters: new Parameters\Parameters(queries: new Parameters\Query\Queries($page)),
        )),
    ]),
);
```

This is the one place where an item of a map may come without a name: the registration supplies it. An unregistered parameter without a name is refused at build time, and so is a nameless *path* parameter registered only in another file — the path template is checked against what the document itself declares.

A parameter in `components` with `content` is wrapped in `Parameters\CustomParameter`, which says its location: `new Parameters\CustomParameter(Parameters\In::Query, $filter)`.

## Path-level and operation-level

`Paths\Path(parameters: …)` applies to every operation of the path, which is the usual place for the path parameters. An operation may add more. Within one list a parameter is unique by name and location: a second `page` in query is refused — also when one of the two is passed by name and the other as a registered reference.

```text
openapi.json/paths/~1users/get/parameters: Parameter "page" in query is listed twice: a parameter is unique by its name and location.
```

## Headers of a response

Response headers use `Header\SchemaParameter` (or `ContentParameter`) too, collected in `Components\Headers`:

```php
$response = new Responses\Response(
    description: 'Created',
    headers: new Headers(Location: new Parameters\Header\SchemaParameter(
        new Schemas\String\Schema(format: Schemas\String\Format::Uri),
        required: true,
    )),
);
```

## Examples

`example` takes a value of the parameter's type, `examples` a map of named `Example` objects; both exist on parameters and on `Content`:

```php
$sort = new Parameters\Query\SchemaParameter(
    new Schemas\String\Schema(),
    examples: new Examples(
        newest: new Example(value: new Schemas\String\Value('-createdAt'), summary: 'Newest first'),
        byName: new Example(value: new Schemas\String\Value('name')),
    ),
);
```

`example` and `examples` together, or an `Example` with both `value` and `externalValue`, are refused.
