import { defineConfig } from 'vitepress'
import { groups } from '../../scripts/packages.mjs'
import { productsFooter, productsNav } from '../../scripts/products.mjs'

export default defineConfig({
  title: 'OpenAPI',
  description: 'OpenAPI 3.0, 3.1 and 3.2 documents as PHP objects: automatic $refs, every version from the same objects, JSON and YAML, reading back.',
  base: '/open-api-docs/',
  cleanUrls: true,
  lastUpdated: true,
  themeConfig: {
    nav: [
      { text: 'Guide', link: '/guide/why' },
      { text: 'Schemas', link: '/guide/schemas' },
      { text: 'Recipes', link: '/guide/recipes' },
      { text: 'Comparison', link: '/guide/comparison' },
      { text: 'Packages', link: '/packages/' },
      productsNav('OpenAPI'),
    ],
    sidebar: {
      '/guide/': [
        {
          text: 'Guide',
          items: [
            { text: 'Why this library', link: '/guide/why' },
            { text: 'Getting started', link: '/guide/getting-started' },
            { text: 'References', link: '/guide/references' },
          ],
        },
        {
          text: 'The document',
          items: [
            { text: 'Schemas', link: '/guide/schemas' },
            { text: 'Enumerations', link: '/guide/enumerations' },
            { text: 'Paths and operations', link: '/guide/paths' },
            { text: 'Parameters', link: '/guide/parameters' },
            { text: 'Security', link: '/guide/security' },
            { text: 'Names, maps and extensions', link: '/guide/names' },
          ],
        },
        {
          text: 'Building and reading',
          items: [
            { text: 'Versions', link: '/guide/versions' },
            { text: 'OpenAPI 3.2', link: '/guide/oas-32' },
            { text: 'Errors', link: '/guide/errors' },
            { text: 'Reading documents', link: '/guide/reading' },
            { text: 'Recipes', link: '/guide/recipes' },
            { text: 'Comparison', link: '/guide/comparison' },
          ],
        },
      ],
      '/packages/': groups.map((group) => ({
        text: group.title,
        items: group.packages.map((pkg) => ({ text: pkg.name, link: `/packages/${pkg.slug}` })),
      })),
    },
    search: { provider: 'local' },
    socialLinks: [{ icon: 'github', link: 'https://github.com/EugeneErg/OpenApi' }],
    editLink: {
      pattern: 'https://github.com/EugeneErg/open-api-docs/edit/main/docs/:path',
    },
    footer: { message: `MIT licensed · Also: ${productsFooter('OpenAPI')}` },
  },
})
