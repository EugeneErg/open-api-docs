# Security

Security schemes are registered in `components.securitySchemes`, and requirements refer to them — as everywhere in the package — by the object.

```php
$readPets = new Scope('Read your pets');
$writePets = new Scope('Modify your pets');

$oauth = new Oauth2Security\Scheme(flows: Oauth2Security\Flows::createAuthorizationCode(
    new AuthorizationCodeFlow(
        authorizationUrl: 'https://example.com/oauth/authorize',
        tokenUrl: 'https://example.com/oauth/token',
        // scope names with a colon cannot be named arguments
        scopes: new Scopes(...['pets:read' => $readPets, 'pets:write' => $writePets]),
    ),
));
$apiKey = new SecuritySchemes\ApiKeySecurity\Scheme(name: 'X-Api-Key', in: SecuritySchemes\ApiKeySecurity\In::Header);

$openapi = new Openapi(
    info: $info,
    components: new Components(securitySchemes: new SecuritySchemes(petstoreAuth: $oauth, apiKey: $apiKey)),
    // either the oauth2 scope or the API key
    security: new Securities(
        new Securities\SecuritySchemes($readPets),
        new Securities\SecuritySchemes($apiKey),
    ),
    paths: new Paths(...[
        '/pets' => new Paths\Path(
            get: new Paths\Operation(responses: $responses, security: new Securities()),
            post: new Paths\Operation(
                responses: $responses,
                security: new Securities(new Securities\SecuritySchemes($readPets, $writePets)),
            ),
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
  /pets:
    get:
      responses:
        "200":
          description: OK
      security: []
    post:
      responses:
        "200":
          description: OK
      security:
        - petstoreAuth:
            - pets:read
            - pets:write
security:
  - petstoreAuth:
      - pets:read
  - apiKey: []
components:
  securitySchemes:
    petstoreAuth:
      type: oauth2
      flows:
        authorizationCode:
          authorizationUrl: https://example.com/oauth/authorize
          tokenUrl: https://example.com/oauth/token
          scopes:
            pets:read: Read your pets
            pets:write: Modify your pets
    apiKey:
      type: apiKey
      name: X-Api-Key
      in: header
```

## Requirements

- `Securities` is the list of alternatives: any one of them is enough.
- `Securities\SecuritySchemes` is one alternative: everything in it is required together. It takes schemes, oauth2 `Scope`s, `ScopeName`s and `Role`s.
- A `Scope` knows its scheme and its name from where it was declared, so they cannot drift apart. Two scopes of one scheme in one alternative are printed as one entry with two scopes.
- On an operation, `security: null` (the default) means "as the document says", and `new Securities()` — an empty list — means the operation is open even when the document requires authorization. `new Securities\SecuritySchemes()` inside a list is the anonymous alternative, `{}`.

## The schemes

```php
$schemes = new SecuritySchemes(
    apiKey: new SecuritySchemes\ApiKeySecurity\Scheme(name: 'X-Api-Key', in: SecuritySchemes\ApiKeySecurity\In::Header),
    basic: new SecuritySchemes\BasicHttpSecurityScheme(),
    bearer: new SecuritySchemes\BearerHttpSecurityScheme(format: 'JWT'),
    digest: new SecuritySchemes\HttpSecurityScheme('Digest'),
    oidc: new SecuritySchemes\OpenIdConnectSecurityScheme('https://example.com/.well-known/openid-configuration'),
);
```

`HttpSecurityScheme` takes any IANA HTTP authentication scheme except `basic` and `bearer`, which have classes of their own. `MutualTlsSecurityScheme` is 3.1 only.

The oauth2 flows are combined through the named constructors of `Oauth2Security\Flows` — `createImplicit()`, `createPassword()`, `createClientCredentials()`, `createAuthorizationCode()` and, in 3.2, `createDeviceAuthorization()` — each taking its own flow first and the later ones as optional arguments, so a scheme always has at least one flow. The device flow, `oauth2MetadataUrl` and `deprecated` schemes are on the [OpenAPI 3.2](./oas-32#security) page.

## Scopes without a declaration, and roles

The specification does not require a scope to be declared: with OpenID Connect the provider publishes the list, and an oauth2 requirement may name a scope no flow lists. Such a scope is named by its string, `Securities\ScopeName`. In 3.1 the other schemes may require roles, `Securities\Role`; in 3.0 their list must be empty, and the build checks that.

```php
$bearer = new SecuritySchemes\BearerHttpSecurityScheme();
$oidc = new SecuritySchemes\OpenIdConnectSecurityScheme('https://example.com/.well-known/openid-configuration');

$security = new Securities(
    new Securities\SecuritySchemes(new Securities\Role($bearer, 'admin')), // 3.1 only
    new Securities\SecuritySchemes(new Securities\ScopeName($oidc, 'openid')),
    new Securities\SecuritySchemes(), // {}: anonymous access is allowed
);
```

## What the build refuses

```text
openapi.json: Scope "Unknown" is not declared in any oauth2 flow of this document.
openapi.json: Security scheme of type "apiKey" is not registered in components.securitySchemes of this document.
```

A Security Requirement refers to the schemes of its own document, so a requirement cannot use a scheme registered in a neighbouring file — that is the specification, not the package.
