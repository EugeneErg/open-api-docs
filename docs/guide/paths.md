# Paths and operations

`Paths` maps path templates to `Paths\Path` objects; a path holds an operation per HTTP method, plus what its operations share.

```php
$openapi = new Openapi(
    info: $info,
    paths: new Paths(...[
        '/users' => new Paths\Path(
            get: new Paths\Operation(responses: $responses, summary: 'List users', id: 'listUsers'),
            post: new Paths\Operation(responses: $responses, summary: 'Create a user', id: 'createUser'),
        ),
        '/users/{id}' => new Paths\Path(
            get: new Paths\Operation(responses: $responses, id: 'getUser'),
            delete: new Paths\Operation(responses: $responses, id: 'deleteUser', deprecated: true),
            parameters: new Parameters\Parameters(paths: new Parameters\Path\Paths(
                id: new Parameters\Path\SchemaParameter(new Schemas\Integer\Schema()),
            )),
        ),
    ]),
);
```

A path has to start with a slash, may not name the same `{variable}` twice, and every `{variable}` needs a path parameter — on the path or on each of its operations — and every path parameter a `{variable}`. The constructor of `Openapi` checks that:

```text
Operation GET /users/{id} has no path parameter for {id}.
```

Path keys are not PHP identifiers, so they go in by unpacking an array; `Paths::fromArray()` does the same and also takes the `x-` extensions of the Paths Object. See [Names, maps and extensions](./names).

## Operations

`Paths\Operation` takes `responses`, `summary`, `description`, `id` (printed as `operationId`), `deprecated`, `parameters`, `requestBody`, `tags`, `security`, `servers`, `callbacks`, `externalDocs` and `extensions`.

In 3.0 an operation needs at least one response; 3.1 allows none.

## Responses

A named argument cannot start with a digit, so status codes are written with an `x` that the build drops. Ranges and `default` work too:

```php
$responses = new Responses(
    x200: new Responses\Response(description: 'OK'),
    x404: $notFound,
    x4XX: new Responses\Response(description: 'Client error'),
    default: new Responses\Response(description: 'Unexpected error'),
);
```

On an operation every key has to be a code, a range or `default` — `new Responses(ok: …)` does not build. The same class in `components.responses` takes ordinary names.

A response has a `description`, `content`, `headers` and `links`:

```php
$page = new Responses\Response(
    description: 'A page of users',
    headers: new Headers(...[
        'X-Total-Count' => new Parameters\Header\SchemaParameter(new Schemas\Integer\Schema(minimum: 0)),
    ]),
    content: RequestBodies\Contents::fromArray([
        'application/json' => new RequestBodies\Content(schema: new Schemas\Array\Schema(items: $user)),
    ]),
);
```

## Request bodies

`RequestBody` takes the same `Contents` as a response. Media types are keys; `Content` holds the `schema`, an `example` or named `examples`, and, for forms and multipart, an `encoding` per property:

```php
$upload = new RequestBodies\RequestBody(
    content: RequestBodies\Contents::fromArray([
        'multipart/form-data' => new RequestBodies\Content(
            schema: new Schemas\Object\Schema(properties: new Schemas\Object\Properties(
                file: new Schemas\Object\Property(new Schemas\String\Schema(format: Schemas\String\Format::Binary), required: true),
                meta: new Schemas\Object\Property(new Schemas\Object\Schema()),
            )),
            encoding: new RequestBodies\Encodings(
                file: new RequestBodies\Encoding(contentType: 'image/png, image/jpeg'),
                meta: new RequestBodies\Encoding(contentType: 'application/json'),
            ),
        ),
    ]),
    required: true,
);

$putAvatar = new Paths\Operation(
    responses: new Responses(x204: new Responses\Response(description: 'Saved')),
    requestBody: $upload,
);
```

`encoding` means something only for `application/x-www-form-urlencoded` and `multipart/*`; `Contents` refuses it on any other media type.

## Links

A `Link` names the operation it leads to by the object, not by a string, so it cannot lead to an operation that does not exist. An operation that links to itself — the next page — cannot be passed to its own constructor, so the reference is deferred:

```php
$listUsers = new Paths\Operation(
    responses: new Responses(x200: new Responses\Response(
        description: 'A page of users',
        links: new Links(next: new Link(
            operation: new DeferredOperation(static function () use (&$listUsers): Paths\Operation {
                return $listUsers;
            }),
            parameters: new Link\Parameters(page: Link\Parameter::responseBody('/nextPage')),
        )),
    )),
    id: 'listUsers',
    parameters: new Parameters\Parameters(queries: new Parameters\Query\Queries(
        page: new Parameters\Query\SchemaParameter(new Schemas\Integer\Schema()),
    )),
);

$openapi = new Openapi(info: $info, paths: new Paths(...['/users' => new Paths\Path(get: $listUsers)]));

echo (new Builder(...['openapi.yaml' => $openapi]))->encode(encoder: new YamlEncoder())['openapi.yaml'];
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
          description: A page of users
          links:
            next:
              operationId: listUsers
              parameters:
                page: $response.body#/nextPage
      operationId: listUsers
      parameters:
        - schema:
            type: integer
          name: page
          in: query
```

An operation with an `id` is printed as `operationId`; one without, as an `operationRef` pointer to its place. The target may be in `paths`, `webhooks`, `components.pathItems` or a callback, of this document or another one handed to the same `Builder`. `Link\Parameter` has a constructor for every runtime expression — `requestPath()`, `requestQuery()`, `requestHeader()`, `requestBody()`, `responseHeader()`, `responseBody()`, `expression()` — and `constant()` / `json()` for literal values.

## Callbacks and webhooks

A callback is a map of runtime expressions to path items:

```php
$subscribe = new Paths\Operation(
    responses: new Responses(x201: new Responses\Response(description: 'Subscribed')),
    callbacks: new Callbacks(onEvent: PathItems::fromArray([
        '{$request.body#/callbackUrl}' => new Paths\Path(post: new Paths\Operation(
            responses: new Responses(x200: new Responses\Response(description: 'Received')),
        )),
    ])),
);
```

Webhooks are 3.1 only; a 3.0 document refuses them in the constructor:

```php
$openapi = new Openapi(
    info: $info,
    version: Version::V310,
    webhooks: PathItems::fromArray([
        'userCreated' => new Paths\Path(post: new Paths\Operation(responses: $responses)),
    ]),
);
```

## Servers and tags

```php
$openapi = new Openapi(
    info: $info,
    servers: new Servers(new Servers\Server(
        url: 'https://{region}.api.example.com/v1',
        description: 'Production',
        variables: new Servers\Variables(
            region: new Servers\Variable(default: 'eu', enum: new Strings('eu', 'us')),
        ),
    )),
    tags: new Tags(new Tags\Tag('users', description: 'Everything about users')),
    paths: new Paths(...[
        '/users' => new Paths\Path(get: new Paths\Operation(
            responses: $responses,
            tags: new Tags(new Tags\Tag('users')),
        )),
    ]),
);
```

`servers` exist on the document, on a path and on an operation. An operation's tags are printed by name; the document's `tags` are where they get a description and `externalDocs`.
