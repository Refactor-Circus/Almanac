<div align="center">
    <h1>Almanac</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/refactor-circus/almanac"><img src="https://img.shields.io/packagist/v/refactor-circus/almanac.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/refactor-circus/almanac"><img src="https://img.shields.io/packagist/php-v/refactor-circus/almanac.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://packagist.org/packages/refactor-circus/almanac"><img src="https://badge.laravel.cloud/badge/refactor-circus/almanac?style=flat" alt="Laravel versions"></a>
    <a href="https://github.com/refactor-circus/almanac/actions"><img alt="GitHub Workflow Status (main)" src="https://img.shields.io/github/actions/workflow/status/refactor-circus/almanac/tests.yml?branch=main&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/refactor-circus/almanac"><img src="https://img.shields.io/packagist/dt/refactor-circus/almanac.svg?style=flat-square" alt="Total Downloads"></a>
</p>

Document library with hybrid search and RAG retrieval on Elasticsearch: structure-aware chunks, grounded citations, access-scoped retrieval and IR evaluation

## Installation

You can install the package via Composer:

```bash
composer require refactor-circus/almanac
```

You may publish all of the package's resources at once:

```bash
php artisan vendor:publish --tag="almanac"
```

Or, you may publish each resource individually:

### Publishing the Configuration File

```bash
php artisan vendor:publish --tag="almanac-config"
```

### Publishing and Running the Migrations

```bash
php artisan vendor:publish --tag="almanac-migrations"
php artisan migrate
```

## Usage

<!-- Add a basic usage example here. -->

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Thank you for considering contributing to Almanac! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Jay Fletcher](https://github.com/refactor-circus)
- [All Contributors](../../contributors)

## License

Almanac is open-sourced software licensed under the [MIT license](LICENSE.md).
