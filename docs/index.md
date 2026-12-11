---
layout: home

hero:
  name: OpenAPI
  text: OpenAPI documents as PHP objects
  tagline: Describe schemas, operations and security schemes with ordinary objects. The builder writes the $refs, prints the document as OpenAPI 3.0 or 3.1, and refuses a document the specification does not allow — and the reader turns a finished document back into the same objects.
  actions:
    - theme: brand
      text: Get started
      link: /guide/getting-started
    - theme: alt
      text: Why?
      link: /guide/why
    - theme: alt
      text: Comparison
      link: /guide/comparison

features:
  - title: No $refs to write
    details: Put a schema into components.schemas and use the same object anywhere else — it is printed as a $ref there. Objects are compared by identity, so ten uses give ten references to one schema.
  - title: 3.0, 3.1 and 3.2 from the same objects
    details: nullable, exclusive bounds, const and the null type are printed in the form each version expects, and the fields of 3.2 — QUERY, querystring, tag trees, streams — are refused in older documents. The version is the only thing that changes.
  - title: Invalid documents do not build
    details: A path template without its parameter, inverted bounds, a discriminator without oneOf — refused with the place in the document, as a JSON pointer.
  - title: Several files
    details: Hand the builder components.yaml and paths.yaml at once, or a schema per file as redocly split lays it out — the references between the files are written, and read back, by themselves.
  - title: Reading back
    details: Reader turns a JSON or YAML document into the same objects — one reference, one instance — so a document can be changed and written back. Unknown fields are named, not lost in silence.
  - title: No dependencies
    details: PHP 8.3+ and ext-json. JSON and YAML writers are in the package; ext-yaml is needed only to read YAML.
---
