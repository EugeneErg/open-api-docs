# Comparison

PHP has two families of OpenAPI tools: generators that scan code for attributes, and object models of the document itself. This package is of the second kind.

| | OpenAPI (this) | zircote/swagger-php | cebe/php-openapi | goldspecdigital/oooas | specdocular/php-openapi |
|---|---|---|---|---|---|
| The document is written as | objects with named arguments | attributes or docblock annotations on your classes | objects, or read from a file | fluent immutable objects | fluent objects |
| `$ref` | automatic, from object identity | written: `ref: '#/components/…'` or a class | written: a `Reference` with the pointer | written: `::ref()` with an object ID | automatic collection of components |
| One object model, 3.0 and 3.1 output | yes | 3.0, 3.1, 3.2 | 3.0; 3.1 in forks | 3.0 | 3.1 only |
| Reads existing documents | yes, references kept as shared objects | | yes, with reference resolution | | |
| Multi-file documents | built and read | | read, references resolved | | |
| YAML | written built-in, read with ext-yaml | yes | yes, through symfony/yaml | through another package | |
| Invalid documents refused | when constructed and built, with the place | validation with hints during generation | `validate()` on demand | `validate()` on demand | |
| Typed per schema type and parameter location | yes | | | | |
| PHP | 8.3+ | 8.2+ | 7.1+ | 7.1+ | 8.2+ |

An empty cell means the feature is not a stated part of that package, not that it is impossible with it. The packages change — check their pages before choosing.

## When to pick something else

- **You want the documentation on the controllers themselves**, scanned from attributes, with a CLI and wide framework support (NelmioApiDocBundle, L5-Swagger): zircote/swagger-php. It is also the one that writes OpenAPI 3.2.
- **You only read documents** — for a client generator, a router, a request validator — and want references resolved into a plain tree: cebe/php-openapi or one of its 3.1 forks. Several validators and generators already build on it.
- **You want the specification inferred from a Laravel application** without describing it: dedoc/scramble.
- **You need PHP 8.2 or older**: this package requires 8.3.

## Why objects and not attributes

Attributes put the documentation next to the code it describes, which is their strength. Their limit is that an attribute is a constant expression: it cannot call a function, loop over routes, or share a schema except by name. Objects can — a [page-of-items wrapper is a function](./recipes#generic-wrappers-as-functions), a shared response is a variable, and a renamed component cannot leave a dangling `$ref`, because there is no name to dangle.
