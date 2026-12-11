# OpenAPI 3.2

3.2 keeps the schemas of 3.1 — the same JSON Schema 2020-12 — and adds what lies around them. A document becomes 3.2 by its version:

```php
$openapi = new Openapi(info: $info, version: Version::V320);
```

Everything on this page is refused, with its place, in a document of an earlier version. `Version::V321` is 3.2 as well, and documents of 3.2.0 and 3.2.1 refer to each other freely: the patch version "SHOULD NOT be considered by tooling".

## QUERY and other methods

`query` is a field of its own, like `get`; any other method goes into `additionalOperations`, under the name it is sent with:

```php
$search = new Paths\Operation(
    responses: $responses,
    id: 'searchUsers',
    requestBody: new RequestBodies\RequestBody(RequestBodies\Contents::fromArray([
        'application/json' => new RequestBodies\Content(schema: new Schemas\Object\Schema()),
    ])),
);
$purge = new Paths\Operation(responses: new Responses(x204: new Responses\Response(summary: 'Purged')));

$path = new Paths\Path(
    query: $search,
    additionalOperations: new Paths\Operations(PURGE: $purge),
);
```

`Operations` refuses the methods that have a field of their own, in any capitalization — `new Paths\Operations(Post: …)` points at `post` — and anything that is not an HTTP token. A `Link` reaches these operations as it reaches the others, and the path template is checked against them too.

A response may have a `summary`, and its `description` is no longer required.

## The query string as a whole

A `querystring` parameter is the entire query string as one value, described by `content`:

```php
$criteria = new Parameters\ContentParameter(
    'application/x-www-form-urlencoded',
    new RequestBodies\Content(schema: new Schemas\Object\Schema(properties: new Schemas\Object\Properties(
        name: new Schemas\Object\Property(new Schemas\String\Schema()),
        limit: new Schemas\Object\Property(new Schemas\Integer\Schema(minimum: 1)),
    ))),
);

$parameters = new Parameters\Parameters(
    querystring: new Parameters\Querystring\Querystrings(criteria: $criteria),
);
```

There is at most one, it takes only a `ContentParameter`, and query parameters beside it — on the same operation or on its path — are refused: the query string is described either whole or by its parts.

Cookies have the `cookie` style of RFC 6265 (`n1=v1; n2=v2`, no percent-encoding), and `allowReserved` now applies to path parameters and form-style cookies as well:

```php
$session = new Parameters\Cookie\SchemaParameter(
    new Schemas\String\Schema(),
    required: true,
    style: Parameters\Cookie\Style::Cookie,
);
$file = new Parameters\Path\SchemaParameter(new Schemas\String\Schema(), allowReserved: true);
```

## A tree of tags

Tags nest, which is what `x-tagGroups` and `x-displayName` used to do:

```php
$accounts = new Tags\Tag('accounts', summary: 'Accounts', kind: 'nav');
$users = new Tags\Tag('users', parent: $accounts, kind: 'nav');
$beta = new Tags\Tag('beta', kind: 'badge');

$openapi = new Openapi(info: $info, tags: new Tags($accounts, $users, $beta), version: Version::V320);
```

The parent is passed as the object and written by name. The build requires a tag of that name in the tags of some document of the description; a cycle cannot be built from objects, and the reader refuses one in a document. `kind` is any string — the registry of the OpenAPI Initiative lists `nav`, `badge` and `audience`.

A server has a `name`, unique within its list: `new Servers\Server('https://api.example.com', name: 'production')`.

## Streams and multipart parts

`itemSchema` describes each item of a sequential media type — `application/jsonl`, `text/event-stream`, `multipart/mixed` — as the items stream in, while `schema` describes the content as a whole:

```php
$event = new Schemas\Object\Schema(properties: new Schemas\Object\Properties(
    data: new Schemas\Object\Property(new Schemas\String\Schema(contentMediaType: 'application/json'), required: true),
    event: new Schemas\Object\Property(new Schemas\String\Schema()),
));

$stream = new Responses\Response(
    description: 'Events as they happen.',
    content: RequestBodies\Contents::fromArray([
        'text/event-stream' => new RequestBodies\Content(itemSchema: $event),
    ]),
);
```

Multipart parts can be matched by position, the way `prefixItems` and `items` match array items, and encodings nest:

```php
$batch = new RequestBodies\Content(
    schema: new Schemas\Array\Schema(items: new Schemas\Untyped\Schema()),
    prefixEncoding: new RequestBodies\PrefixEncoding(
        new RequestBodies\Encoding(contentType: 'application/json'),
    ),
    itemEncoding: new RequestBodies\Encoding(contentType: 'image/*'),
);

$body = new RequestBodies\RequestBody(RequestBodies\Contents::fromArray(['multipart/mixed' => $batch]));
```

`encoding` (by name) and `prefixEncoding`/`itemEncoding` (by position) exclude each other, and positional encoding is refused on content that is not multipart.

A Media Type Object can be reused: register the `Content` in `components.mediaTypes`, and every other use of the same object is written as a `$ref`:

```php
$events = new RequestBodies\Content(itemSchema: $event);

$openapi = new Openapi(
    info: $info,
    components: new Components(mediaTypes: new Components\MediaTypes(Events: $events)),
    paths: new Paths(...['/events' => new Paths\Path(get: new Paths\Operation(responses: new Responses(
        x200: new Responses\Response(
            description: 'Events.',
            content: RequestBodies\Contents::fromArray(['text/event-stream' => $events]),
        ),
    )))]),
    version: Version::V320,
);

echo json_encode((new Builder(...['openapi.json' => $openapi]))->prepareToSave()['openapi.json']->paths, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
```

```json
{
    "/events": {
        "get": {
            "responses": {
                "200": {
                    "description": "Events.",
                    "content": {
                        "text/event-stream": {
                            "$ref": "#/components/mediaTypes/Events"
                        }
                    }
                }
            }
        }
    }
}
```

## Security

The OAuth 2.0 device authorization grant (RFC 8628) — a TV shows a code, a phone confirms it — is the fifth flow. Every `Flows::create…()` takes it as its last argument, and `createDeviceAuthorization()` makes a scheme of it alone:

```php
$watch = new Scope('Watch the channels');

$tv = new Oauth2Security\Scheme(
    flows: Oauth2Security\Flows::createDeviceAuthorization(
        new Oauth2Security\Flows\DeviceAuthorizationFlow(
            deviceAuthorizationUrl: 'https://auth.example.com/device',
            tokenUrl: 'https://auth.example.com/token',
            scopes: new Scopes(...['tv:watch' => $watch]),
        ),
    ),
    oauth2MetadataUrl: 'https://auth.example.com/.well-known/oauth-authorization-server',
);

$legacy = new SecuritySchemes\ApiKeySecurity\Scheme(
    name: 'X-Api-Key',
    in: SecuritySchemes\ApiKeySecurity\In::Header,
    deprecated: true,
);
```

`oauth2MetadataUrl` points at the authorization server metadata (RFC 8414); `deprecated` exists on every scheme.

## Examples, discriminators, XML

An example can be given as data and as it is sent; `value` is deprecated for anything that is not JSON:

```php
$example = new Example(
    dataValue: new Schemas\Untyped\Value(new Schemas\Array\OpenapiArray('small', 'grey')),
    serializedValue: 'tags=small&tags=grey',
);
```

`value` beside `dataValue` or `serializedValue`, and `serializedValue` beside `externalValue`, are refused.

A discriminator gets a fallback for payloads without the property, or with a value nothing maps:

```php
$pet = new Schemas\Untyped\Schema(
    oneOf: new Schemas\Untyped\Schemas($dog, $cat),
    discriminator: new Discriminator(
        propertyName: 'petType',
        mapping: new Schemas\Untyped\Schemas(dog: $dog),
        defaultMapping: $cat,
    ),
);
```

Like the mapping, `defaultMapping` has to be registered in `components.schemas`. When reading, both also accept schema names (`defaultMapping: OtherPet`), not only references.

The XML Object has `nodeType` — `element`, `attribute`, `text`, `cdata` or `none` — instead of the deprecated `attribute` and `wrapped`, and refuses them beside it:

```php
$name = new Schemas\String\Schema(xml: new Xml(nodeType: NodeType::Attribute));
```

## `$self`

A document may name its own URI:

```php
$openapi = new Openapi(info: $info, version: Version::V320, self: 'https://example.com/specs/users.json');
```

A reference into a document with `$self` is written with that URI, since a file name would be resolved against the `$self` of the referring document. The reader resolves every reference against the `$self` of the document it stands in and finds the target by its `$self` — `../common/types.json#/components/schemas/Id` reaches the document that calls itself `https://example.com/specs/common/types.json`, whatever its file is named.
