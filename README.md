# open-api docs

The documentation site of [eugene-erg/open-api](https://github.com/EugeneErg/OpenApi): https://eugeneerg.github.io/open-api-docs/

The guides live here, in `docs/guide/`. The package pages are built from the readme of each package's repository (`scripts/packages.mjs`), so a package is documented in one place; the site is rebuilt every night to follow them.

The "Products" menu and the footer link to the author's other sites (`scripts/products.mjs`); the same file is in every docs repository.

Every PHP example of the guides is run against the package (`scripts/check-examples.php`), and where an example prints something, the block right after it has to be what it prints. CI does that before each build.

```bash
npm ci
npm run dev                                  # readmes from GitHub
READMES_FROM=~/src npm run dev               # readmes from local clones in ~/src/<repo>

mkdir -p /tmp/oa && composer require --working-dir=/tmp/oa eugene-erg/open-api
php scripts/check-examples.php /tmp/oa/vendor/autoload.php
```
