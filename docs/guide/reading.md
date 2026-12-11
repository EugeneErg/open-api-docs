# Reading documents

`Reader` does the opposite of `Builder`: it takes a finished document and gives the objects back, so a document from another tool can be changed and written again.

```php
$json = <<<'JSON'
{
  "openapi": "3.0.3",
  "info": {"title": "Pets", "version": "1.0.0"},
  "paths": {
    "/pets": {"get": {"responses": {"200": {"description": "All pets", "content": {"application/json": {
      "schema": {"type": "array", "items": {"$ref": "#/components/schemas/Pet"}}}}}}}},
    "/pets/{id}": {"get": {
      "parameters": [{"name": "id", "in": "path", "required": true, "schema": {"type": "integer"}}],
      "responses": {"200": {"description": "A pet", "content": {"application/json": {
        "schema": {"$ref": "#/components/schemas/Pet"}}}}}}}
  },
  "components": {"schemas": {"Pet": {"type": "object", "properties": {"name": {"type": "string"}}, "required": ["name"]}}}
}
JSON;

$openapi = Reader::read($json);

$pet = $openapi->components->schemas->items['Pet'];
$list = $openapi->paths->items['/pets']->get->responses->items['200']->content->items['application/json']->schema;

var_dump($list->items === $pet);
```

```text
bool(true)
```

**One reference, one object.** Every `$ref` to `Pet` gives the same instance, so writing the document back gives references again, not copies. A recursive schema comes back as a real cycle, through `DeferredSchema`. A component that only refers to another one (`PetBase: {$ref: Pet}`) stays a component of its own.

## Several files

`readAll()` takes the documents by file name, as `Builder` does — the names are what the references between them carry:

```php
$documents = Reader::readAll([
    'components.json' => file_get_contents('components.json'),
    'paths.json' => file_get_contents('paths.json'),
]);
```

## A file per object

A description split into files of one object each — as `redocly split` writes it — is read the same way. `readDescription()` gives every file: the documents as `Openapi`, the other files as the objects they hold, ready to go back into `Builder`:

```php
$files = Reader::readDescription([
    'openapi.json' => '{"openapi":"3.1.0","info":{"title":"Pets","version":"1.0.0"},'
        . '"paths":{"/pets":{"$ref":"paths/pets.json"}}}',
    'paths/pets.json' => '{"get":{"operationId":"listPets","responses":{"200":{"description":"Pets.",'
        . '"content":{"application/json":{"schema":{"$ref":"../schemas/Pet.json"}}}}}}}',
    'schemas/Pet.json' => '{"type":"object","properties":{"name":{"type":"string"}}}',
]);

foreach ($files as $name => $object) {
    echo $name, ': ', $object::class, "\n";
}
```

```text
openapi.json: EugeneErg\OpenApi\Openapi
paths/pets.json: EugeneErg\OpenApi\Paths\Path
schemas/Pet.json: EugeneErg\OpenApi\Components\Schemas\Object\Schema
```

A file without the `openapi` field is read as what the place that refers to it expects — a schema, a response, a path item — and in the version of the document that does. References are resolved relative to the file they stand in, as RFC 3986 resolves any. A file nothing refers to is read by its directory (`components/schemas/`, `components/responses/` and so on — `redocly split` leaves unused components so); elsewhere that is an error, and so is a file one place takes for a schema and another for a response.

`new Builder(...$files)` writes the same layout back. `readAll()` keeps only the documents: the objects of the other files live on inside them, so writing those back bundles the description into self-contained documents:

```php
$documents = Reader::readAll([
    'openapi.json' => '{"openapi":"3.1.0","info":{"title":"Pets","version":"1.0.0"},'
        . '"paths":{"/pets":{"$ref":"paths/pets.json"}}}',
    'paths/pets.json' => '{"get":{"operationId":"listPets","responses":{"200":{"description":"Pets."}}}}',
]);

echo (new Builder(...$documents))->encode(encoder: new YamlEncoder())['openapi.json'];
```

```yaml
openapi: 3.1.0
info:
  title: Pets
  version: 1.0.0
paths:
  /pets:
    get:
      responses:
        "200":
          description: Pets.
      operationId: listPets
```

## YAML

JSON is parsed by `ext-json`. For YAML pass a `YamlDecoder`, which needs `ext-yaml`:

<!-- not run -->
```php
$openapi = Reader::read(file_get_contents('openapi.yaml'), new YamlDecoder());
```

`YamlDecoder` reads by the YAML 1.2 core schema, as OpenAPI requires; ext-yaml itself follows YAML 1.1, where `no` and `on` are booleans and `12:30` is a number. One limitation remains: ext-yaml hands `1e3` and `0o17` over as strings before the decoder sees them.

Without ext-yaml — or with `symfony/yaml` already in the project — a decoder is a few lines over `DecoderInterface`:

<!-- not run -->
```php
use EugeneErg\OpenApi\Serialization\DecoderInterface;
use EugeneErg\OpenApi\Serialization\Structure;
use Symfony\Component\Yaml\Yaml;

final readonly class SymfonyYamlDecoder implements DecoderInterface
{
    public function decode(string $content): \stdClass
    {
        return Structure::toObject(Yaml::parse($content));
    }
}
```

## By meaning, not word for word

A document is read for what it means. What changes nothing is dropped, and equivalent forms are brought to one:

- values equal to their default, and empty lists and maps;
- an `example` that does not fit its schema's type;
- `encoding` on content other than forms and multipart;
- the siblings of a `$ref` in 3.0, where they do not apply. In 3.1 `{$ref, description}` is read as `{allOf: [$ref], description}`, and a schema of a single `allOf` becomes that member again when written;
- a keyword about another type — `uniqueItems` on a string. kube-openapi writes `uniqueItems: true` on every query parameter, 550 places in the Kubernetes description;
- a union of types, `{"type": ["string", "integer"]}`, becomes an `anyOf` with the keywords of each type in its branch;
- enumerations, as described in [Enumerations](./enumerations#reading-enumerations).

A `null` in `example`, `default` or `value` is kept: that is a value.

## Strict reading

What the list above drops, the package drops knowing why. A field the specification does not define at all is different: dropping it in silence would lose it from a document that is being edited. So reading is strict by default and names every such place:

```php
try {
    Reader::read('{"openapi": "3.0.3", "info": {"title": "Pets", "version": "1", "slogan": "Woof"}, "paths": {}}');
} catch (OpenapiExceptionInterface $exception) {
    echo $exception->getMessage();
}
```

```text
The specification does not define this field: openapi.json/info/slogan. Pass strict: false to read the document without it.
```

`Reader::read($content, strict: false)` reads the document and drops such fields. Real documents have them: NestJS, for one, writes `in` and `name` on a security scheme of type `http`, where the specification defines them only for `apiKey`.

A document that contradicts itself is refused in either mode, with the place — a path parameter that the template does not have, a requirement for a scope no flow declares, an enumeration value that its own `maxLength` excludes.

## Changing and writing back

Every object is readonly, so a change is a new object made of the old parts. The parts are public: `$openapi->info`, `->components`, `->paths`, and each map's `items`.

```php
$renamed = new Openapi(
    info: new Info(title: 'Pet Store', version: '2.0.0'),
    components: $openapi->components,
    paths: $openapi->paths,
    servers: $openapi->servers,
    security: $openapi->security,
    tags: $openapi->tags,
    externalDocs: $openapi->externalDocs,
    version: $openapi->version,
    extensions: $openapi->extensions,
);

echo (new Builder(...['openapi.json' => $renamed]))->encode()['openapi.json'];
```

The [recipes](./recipes) split a document into files, merge two, and upgrade 3.0 to 3.1 the same way.

The package's round trip is tested on seventeen large public descriptions — GitHub, Stripe, Twilio, Asana, Discord, Kubernetes and documents from FastAPI, NestJS, drf-spectacular, Spring Boot and other generators — comparing meaning before and after.
