// Every package of the family: the site takes its page from the readme of its repository.
export const owner = 'EugeneErg';

export const groups = [
  {
    title: 'Core',
    packages: [
      { slug: 'open-api', repo: 'OpenApi', name: 'eugene-erg/open-api', summary: 'OpenAPI 3.0, 3.1 and 3.2 documents as PHP objects: built with automatic $refs, written as JSON or YAML, read back.' },
    ],
  },
  {
    title: 'Integrations',
    packages: [
      { slug: 'assert', repo: 'assert-open-api', name: 'eugene-erg/assert-open-api', summary: 'Schemas from the validation rules of eugene-erg/assert, and rules from schemas.' },
    ],
  },
];

export const packages = groups.flatMap((group) => group.packages);
