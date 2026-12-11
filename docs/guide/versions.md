# Versions

The version is an argument of the document, and `3.0.3` is the default:

```php
$openapi = new Openapi(info: $info, version: Version::V310);
```

`Version` has a case for every published version: `V300` to `V304`, `V310` to `V312`, `V320` and `V321`. A patch version names no feature set — the specification says tooling "SHOULD NOT" consider it — so documents of `3.1.0` and `3.1.1`, or of `3.2.0` and `3.2.1`, refer to each other freely.

This page is about 3.0 and 3.1, which write the same schemas differently. 3.2 writes its schemas as 3.1 does and adds fields around them: see [OpenAPI 3.2](./oas-32).

## What changes in the output

The schema objects stay the same; the document prints them in the form its version expects.

| Objects | 3.0 | 3.1 |
|---|---|---|
| `new Schemas\String\Schema(nullable: true)` | `{"type": "string", "nullable": true}` | `{"type": ["string", "null"]}` |
| `new Schemas\Number\Schema(minimum: 0, exclusiveMinimum: true)` | `{"type": "number", "minimum": 0, "exclusiveMinimum": true}` | `{"type": "number", "exclusiveMinimum": 0}` |
| `new Schemas\String\EnumSchema(new Strings('a'))` | `{"type": "string", "enum": ["a"]}` | `{"type": "string", "const": "a"}` |
| a nullable enumeration | `nullable: true` and `null` in `enum` | `null` in `type` and in `enum` |
| an operation without responses | refused | `responses` left out |
| a document without paths | `paths: {}` | `paths` left out |

So one set of objects can be published in both dialects — two documents in one `Builder`, as long as they do not refer to each other:

```php
$components = new Components(schemas: new Schemas\Untyped\Schemas(User: $user));
$paths = new Paths(...['/users' => new Paths\Path(get: $listUsers)]);

(new Builder(...[
    'openapi-3.0.json' => new Openapi(info: $info, components: $components, paths: $paths),
    'openapi-3.1.json' => new Openapi(info: $info, components: $components, paths: $paths, version: Version::V310),
]))->save($output);
```

## What exists only in 3.1

These are refused in a 3.0 document, with the place:

- `webhooks`, `jsonSchemaDialect`, `components.pathItems`, `Info(summary:)`, `License(identifier:)`, the `mutualTLS` security scheme, roles in a security requirement;
- `summary` and `description` on a `Reference`;
- the `null` type (`Null\Schema`) and the JSON Schema 2020-12 keywords: `if`/`then`/`else`, `prefixItems`, `contains`, `patternProperties`, `propertyNames`, `dependentRequired`, `dependentSchemas`, `unevaluated*`, `content*`, and the `Resource` keywords (`$id`, `$defs`, `$anchor`…).

```text
openapi.json/components/schemas/Order: "prefixItems" is only available in OpenAPI 3.1, got 3.0.3.
```

`webhooks` and the other document-level fields are refused by the `Openapi` constructor; schema keywords by the build, since a schema does not know which document it will be in.

## Not in 3.0, not in 3.1

The specification leaves some keywords to one version and the package follows it. In 3.0 an array schema must have `items`; 3.1 makes it optional:

```text
openapi.json/paths/~1users/get/responses/200/content/application~1json/schema: An array schema must declare "items" in OpenAPI 3.0; it is optional only since 3.1.
```

## Converting a document

`Openapi` is a readonly object, so converting is building a new one from the parts of the old — the [recipe](./recipes#upgrade-a-document-from-3-0-to-3-1) reads a 3.0 document and writes it as 3.1.

The same works from 3.1 to 3.2 — set `version: Version::V320` — since 3.2 changes no schema.
