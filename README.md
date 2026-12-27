# Zerotoprod\RatifyPlugins

![](art/logo.png)

[![Repo](https://img.shields.io/badge/github-gray?logo=github)](https://github.com/zero-to-prod/ratify-plugins)
[![GitHub Actions Workflow Status](https://img.shields.io/github/actions/workflow/status/zero-to-prod/ratify-plugins/test.yml?label=test)](https://github.com/zero-to-prod/ratify-plugins/actions)
[![GitHub Actions Workflow Status](https://img.shields.io/github/actions/workflow/status/zero-to-prod/ratify-plugins/backwards_compatibility.yml?label=backwards_compatibility)](https://github.com/zero-to-prod/ratify-plugins/actions)
[![Packagist Downloads](https://img.shields.io/packagist/dt/zero-to-prod/ratify-plugins?color=blue)](https://packagist.org/packages/zero-to-prod/ratify-plugins/stats)
[![php](https://img.shields.io/packagist/php-v/zero-to-prod/ratify-plugins.svg?color=purple)](https://packagist.org/packages/zero-to-prod/ratify-plugins/stats)
[![Packagist Version](https://img.shields.io/packagist/v/zero-to-prod/ratify-plugins?color=f28d1a)](https://packagist.org/packages/zero-to-prod/ratify-plugins)
[![License](https://img.shields.io/packagist/l/zero-to-prod/ratify-plugins?color=pink)](https://github.com/zero-to-prod/ratify-plugins/blob/main/LICENSE.md)
[![wakatime](https://wakatime.com/badge/github/zero-to-prod/ratify-plugins.svg)](https://wakatime.com/badge/github/zero-to-prod/ratify-plugins)
[![Hits-of-Code](https://hitsofcode.com/github/zero-to-prod/ratify-plugins?branch=main)](https://hitsofcode.com/github/zero-to-prod/ratify-plugins/view?branch=main)

## Contents

- [Introduction](#introduction)
- [Requirements](#requirements)
- [Installation](#installation)
- [Documentation Publishing](#documentation-publishing)
    - [Automatic Documentation Publishing](#automatic-documentation-publishing)
- [Usage](#usage)
    - [The definition](#the-definition)
    - [PHPStan](#phpstan), [Rector](#rector), [Pest](#pest) and [Pint](#pint)
- [What a project provides](#what-a-project-provides)
- [Plugins](#plugins)
- [Writing a rule](#writing-a-rule)
- [What is public](#what-is-public)
- [After an upgrade](#after-an-upgrade)
- [Local Development](#local-development)
- [Contributing](#contributing)

## Introduction

Plugins for [ratify](https://github.com/zero-to-prod/ratify), which holds one definition of an architecture for every tool that checks it.

Four of them are tools, which read the definition: PHPStan, Rector, Pest and Pint. The others are rules that those tools check, made for
projects that are laid out as Laravel's are and keep pure data apart from what does something. Take the ones you want: each is a line in
`ratify.php`.

## Requirements

- PHP 8.4 or higher.
- `zero-to-prod/ratify` 2.0 or higher.
- The tools that you register. Each is only suggested, and a definition loads without the ones that it does not name:

| Tool | Packages |
| --- | --- |
| `PhpStan` | `phpstan/phpstan` ^2.2, and `illuminate/database`, `http` and `support` ^13.17, which `laravel/framework` has. `larastan/larastan` ^3.16 for the types of Laravel |
| `Rector` | `rector/rector` ^2.9 |
| `PestArch` | `pestphp/pest` ^5.1 and `pestphp/pest-plugin-arch` ^5.0 |
| `Pint` | `laravel/pint` ^1.30 |

## Installation

Install `Zerotoprod\RatifyPlugins` via [Composer](https://getcomposer.org/):

```bash
composer require --dev zero-to-prod/ratify-plugins
```

This will add the package to your project’s dependencies and create an autoloader entry for it. It has no service provider, and loads nothing
until something names it.

## Documentation Publishing

You can publish this README to your local documentation directory.

This can be useful for providing documentation for AI agents.

This can be done using the included script:

```bash
# Publish to default location (./docs/zero-to-prod/ratify-plugins)
vendor/bin/zero-to-prod-ratify-plugins

# Publish to custom directory
vendor/bin/zero-to-prod-ratify-plugins /path/to/your/docs
```

#### Automatic Documentation Publishing

You can automatically publish documentation by adding the following to your `composer.json`:

```json
{
  "scripts": {
    "post-install-cmd": [
      "zero-to-prod-ratify-plugins"
    ],
    "post-update-cmd": [
      "zero-to-prod-ratify-plugins"
    ]
  }
}
```

## Usage

### The definition

Return the definition from `ratify.php`, at the root of the project:

```php
<?php

use App\Layer;
use App\Traits\DataModel;
use Zerotoprod\Ratify\Covers;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\DataModels\DataModels;
use Zerotoprod\RatifyPlugins\ForbiddenCode\ForbiddenCode;
use Zerotoprod\RatifyPlugins\InlineDecision\InlineDecision;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\Pint\Pint;
use Zerotoprod\RatifyPlugins\Rector\Rector;

return new Ratify(
    root: __DIR__,
    define: [
        new Covers(Layer::app),
        new PestArch,
        new PhpStan(level: 9, paths: ['app', 'tests'], layers: Layer::class),
        new Rector(paths: ['app', 'tests']),
        new Pint(preset: 'laravel'),
        new DataModels(DataModel::class, in: [Layer::dataModels]),
        new InlineDecision,
        new ForbiddenCode('todo', message: 'Remove the to-do marker.', comments: '/\bTODO\b/'),
    ],
    source: ['App' => 'app'],
);
```

What `define` takes, such as `Shape`, `Rule`, `Covers` and `Exemption`, is described by [ratify](https://github.com/zero-to-prod/ratify).
`vendor/bin/ratify` writes the files of the tools and lists what is wrong with the definition. Run `vendor/bin/ratify --test` in CI.

`Layer` is an enum of your own, with a case for each folder that [the rules ask for](#layers):

```php
enum Layer: string
{
    case app = 'App';
    case actions = 'App\Actions';
    case controllers = 'App\Http\Controllers';
    case dataModels = 'App\DataModels';
}
```

### PHPStan

`phpstan.neon` includes a PHP file, which gives PHPStan what the definition says:

```neon
includes:
    - vendor/larastan/larastan/extension.neon
    - phpstan.php
```

```php
<?php // phpstan.php

use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;

$Ratify = Ratify::load(__DIR__.'/ratify.php');

return ['includes' => [$Ratify->tool(PhpStan::class)->file($Ratify)]];
```

The level, the paths and the layers are in the definition, so leave them out of `phpstan.neon`. An error of a rule has the identifier `app.<name>`, or
begins with the `identifierPrefix` that you give.

### Rector

```php
<?php // rector.php

use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\Rector\Rector;

$Ratify = Ratify::load(__DIR__.'/ratify.php');

return $Ratify->tool(Rector::class)->configure($Ratify);
```

`configure()` returns Rector's own builder, so anything that it can do may follow.

### Pest

One test file registers every arch test. **Without it none of them runs, and nothing says so:**

```php
<?php // tests/ArchitectureTest.php

use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;

PestArch::register(Ratify::load(dirname(__DIR__).'/ratify.php'));
```

If other tests load files that declare functions, call `PestArch::listFunctions()` in `tests/Pest.php`, so that Pest lists those of the project first.

### Pint

Pint reads only `pint.json`, so the plugin writes that file. Run `vendor/bin/ratify` whenever the definition changes, and
`vendor/bin/ratify --test` in CI to check that it is up to date.

## What a project provides

### Layers

The rules know a folder by the name of its case in the enum of layers. A rule that asks for a layer which is not there is **refused**, as it would
report nothing. Name the layers that the project does not have in `absentLayers` of `PhpStan`, which turns off what depends on them.

| Layer | What it holds | Asked for by |
| --- | --- | --- |
| `app` | The whole application | `AdapterOutsideAction`, `RequestsAreInjected`, `SensitiveData`, `SourceKey`, `Storage` |
| `actions` | What does something | `AdapterOutsideAction`, `InlineDecision` |
| `controllers` | What answers a request | `InlineDecision`, `Routes` |
| `values` | Data that must be valid to exist | `ApiCall`, `ImpureNoun`, `Reveal`, `SensitiveData`, `Storage` |
| `rules`, `mappers` | What decides, and what shapes results | `ImpureNoun` |
| `casts` | What turns a column into a value | `Reveal`, `SensitiveData` |
| `integrations` | The clients of outside systems | `AdapterOutsideAction`, `Reveal`, `SensitiveData` |
| `models` | Eloquent models | `AdapterOutsideAction` |
| `databaseRead`, `databaseWrite` | One query each | `AdapterOutsideAction`, `Storage` |
| `transactions` | Several queries run as one | `AdapterOutsideAction` |
| `<store>Read`, `<store>Write` | One call each to a store, such as `sessionRead` and `cacheWrite` | `Storage` |

Many of these are only the defaults of an argument, so a project with other folders gives its own.

### Roles

Some rules ask what a class is rather than where it is. A plugin says so, or you do with `ClassRole` and `LayerRole` of `PhpStan`:

| Role | What it is | Given by |
| --- | --- | --- |
| `dataModel` | The trait or base class of a DataModel | `DataModels` |
| `client` | The client of an outside system | `ApiCall` |
| `calls`, a layer | The folders that hold one request each | `ApiCall`, or `new LayerRole('calls', [...])` |
| `adapters` | Classes of the project that lead out of it | `AdapterOutsideAction` |
| `http`, `persistence` | What sends a request, and what reaches the database | `PhpStan`, for Laravel. A `ClassRole` adds to them |

### Conventions

- A DataModel is built with a static `from()`. `SourceKey` and `RequestsAreInjected` take other names as well.
- A value is sensitive when it is in `values` and has a property of the type `SensitiveParameterValue`. It is opened with `reveal()`, unless
  `Reveal` is given another name.

## Plugins

A plugin is a `Tool`, a `Preset` that brings others, or both. The docblock of each constructor says what every argument does. Most take a `$tip`, a line of advice that is printed under each error.
An argument that would make a rule report less without saying so, such as a misspelled option, is refused.

### Tools

| Plugin | Arguments | What it does |
| --- | --- | --- |
| `PhpStan` | `level`, `paths`, `excludePaths`, `identifierPrefix`, `absentLayers`, `layers` | Gives PHPStan its settings and the rules below |
| `Rector` | `paths` | Has Rector write what it can of what is asked and is to be fixed. `RectorRule` and `RectorSet` add others |
| `PestArch` | none | Registers an arch test for each rule, and one that fails for a problem of the definition. `ForbiddenFunctions` and `ForbiddenText` add others |
| `Pint` | `preset`, `exclude` | Writes `pint.json`. `PintRule` sets a rule |

### Rules for one thing, registered once for each reason

| Plugin | Arguments | What is reported |
| --- | --- | --- |
| `ForbiddenCode` | `name`, `message`, `classes`, `functions`, `services`, `nodes`, `comments`, `in`, `except`, `identifier` | Code that the project does without, by what it names or how it is written |
| `ForbiddenCall` | `name`, `calls`, `message`, `minArguments`, `in`, `except`, `identifier` | A call of one of these functions or methods |
| `ForbiddenType` | `name`, `types`, `message`, `targets`, `names`, `in`, `except`, `allowed` | A parameter, property or result that is declared with one of these types |
| `ArithmeticOnName` | `name`, `names`, `use`, `operators`, `operand`, `in`, `except` | Counting what has one of these names, outside the class that does |
| `LiteralArgument` | `name`, `message`, `enums`, `calls`, `parameters`, `text` | A text given to a call that takes the case of an enum |
| `TypedArgument` | `name`, `message`, `from`, `calls`, `parameters`, `attribute`, `unwrap`, `identifier` | An argument that is not a class of some folders, or read from one |
| `ModelConstruction` | `name`, `layer`, `builders`, `argument`, `message`, `variable`, `except` | A class of a layer that is built another way |
| `ReplaceFuncCall` | `replacements` | Nothing. Rector writes a static call of the project in place of a function |

### Rules for a way of working

| Plugin | Arguments | What it holds the project to |
| --- | --- | --- |
| `DataModels` | `trait`, `in` | A DataModel is a final readonly class that extends nothing and uses the trait |
| `ImpureNoun` | `alsoPure`, `alsoPureLayers`, `alsoPureHelpers`, `alsoImpureMethods`, `alsoImpureFunctions`, `tip` | A DataModel, value, rule or mapper does no I/O, and reads no clock, configuration or container |
| `InlineDecision` | `tip`, `in`, `allowedFunctions`, `alsoBranching`, `alsoComputing` | Actions and controllers branch on answers, and do not work them out |
| `AdapterOutsideAction` | `allowedIn`, `httpAllowedIn`, `queriesAllowedIn`, `transactionsAllowedIn`, `adapters`, `alsoOutside`, `alsoFunctions`, `alsoConfiguring`, `tip` | Only actions use what leads out of the application, and only queries reach the database |
| `ApiCall` | `calls`, `clients`, `method`, `dependencies`, `results`, `tip` | A call is a class that sends one request to an outside system |
| `Storage` | `stores`, `method`, `alsoInputClasses`, `alsoForbiddenSyntax` | Only queries reach the database, session and cache, and each does one thing |
| `ColumnString` | `paths`, `attribute`, `tableName`, `ignoredColumns`, `tip` | A column is named by its case in the enum of its table |
| `SourceKey` | `attribute`, `attributeProperty`, `keysFrom`, `dynamicKeys`, `alsoMethods`, `tip` | A DataModel is built from keys that a property of it reads |
| `Routes` | `enums`, `action`, `alsoAllowedCalls`, `alsoPatternMethods`, `registrationTip` | Every path is a case of an enum, and a route is registered with one and a controller |
| `RequestsAreInjected` | `requests`, `controllers`, `attribute`, `builders`, `layer` | A request model is a parameter of a controller, and no FormRequest |
| `HeadersAreModels` | `headers` | Headers are read by a model, which is built from all of them |
| `Responses` | `in`, `models`, `props`, `attribute`, `checks`, `unwrap`, `bodyTip`, `pageTip` | A response body and the props of an Inertia page are models |
| `SensitiveData` | `names`, `message`, `secrets`, `sent`, `allowed`, `alsoRevealedIn` | What is sensitive is a value of its own, and a secret is never sent to the browser |
| `Reveal` | `alsoAllowedIn`, `method` | A sensitive value is opened only where it is sent or stored. `SensitiveData` brings it |
| `ConfigIsInjected` | `except`, `views`, `instead` | Configuration is read in one place |
| `NoDebuggingCalls` | none | Nothing is left that was only for debugging |

### Exemptions

An `Exemption` names what a `Shape` asks by the class of the expectation, a `Rule` by its name, and a rule of a tool by its class, its class
and entry, or an identifier of the tool:

```php
new Exemption([ForbiddenCodeRule::class.':todo', RevealRule::class, 'property.uninitializedReadonly'], in: 'tests', because: 'Tests reveal what they check.'),
```

PHPStan reports an identifier that has nothing to ignore in a folder, unless the exemption is `optional`.

### What checks what

`PestArch` checks every expectation but `ParametersInjected` and `ParametersOrdered`, which only `Rector` does: its dry run fails for what
it would write, and it refuses one that is not to be fixed. So a plugin that brings one, such as `RequestsAreInjected`, needs `Rector`.
Rector also writes `IsFinal`, `IsReadonly`, `UsesTraits` and `HasAttributes`, which another tool has to check.

## Writing a rule

A rule of your own implements `NodeCheck` for one kind of node, or `FileCheck` for a file, and returns a `Finding` for each thing that is wrong.
Where it applies, what is exempt and how an error is written are not its concern. A plugin registers it:

```php
new PhpStanRule(NoSleepRule::class, options: ['seconds' => 1], in: [Layer::actions]);
```

`options` are the arguments of its constructor. It may also take `Places`, `Boundaries` and `Signature`, and PHPStan's own services, by their types.
`Call`, `Syntax` and `EnumCases` answer what most rules ask of a node.

## What is public

- The plugins and tools, with their constructors, and the values that a tool reads: `PhpStanRule`, `PhpStanService`, `LayerRole`, `ClassRole`,
  `RectorRule`, `RectorSet`, `PintRule`, `ArchTest`, `ForbiddenFunctions` and `ForbiddenText`.
- What a rule is written with: `NodeCheck`, `FileCheck`, `Finding`, `Call`, `Syntax`, `Places`, `Place`, `Boundaries`, `Signature`,
  `EnumCases`, `Functions` and `ImportsClasses`.
- The names of the rule classes, as exemptions use them. Their constructors are not.

Everything else is marked `@internal`, and may change in any version. The classes that test the rules are not installed.

## After an upgrade

### From 1.x

This version needs `zero-to-prod/ratify` 2.0, whose [README](https://github.com/zero-to-prod/ratify#upgrading) lists what changed in the
definition. Of these plugins:

| Before | Now |
| --- | --- |
| `architecture.php`, `new Architecture(...)` | `ratify.php`, `new Ratify(root, define, source)` |
| `layers:` of the definition | `layers:` of `PhpStan` |
| `plugins`, `shapes`, `rules`, `exemptions` | `define`, one list |
| `$Architecture->plugin(Rector::class)` | `$Ratify->tool(Rector::class)` |
| A file that calls `$Architecture->files()` | `vendor/bin/ratify` |
| `Leaf` and `plugins()` on a plugin of your own | `Preset` and `define()`, or `Contribution` and `key()` |
| `rule:<name>` in an exemption | The name of the `Rule`, or the class of the expectation |
| `register(Architecture)` of an `ArchTest` | `register(Ratify)` |

Folders are no longer accounted for by having a shape. Give them to `Covers`.

### Of any version

PHPStan does not see that the class of a rule has changed, and keeps its old results. Clear them after a new version of this package:

```bash
vendor/bin/phpstan clear-result-cache
```

Pest's TIA mode does not watch `vendor` either. Run it once with `--fresh`.

## Local Development

```bash
composer install
composer check # Pint, Rector, PHPStan, and the tests with 100% coverage, which needs pcov
composer fix   # what Rector and Pint can fix
composer test  # the tests alone
```

Development needs `ext-intl` as well. `docker/8.4` has all of it:

```bash
docker build --target composer -t ratify-plugins-8.4 docker/8.4
docker run --rm -v "$PWD":/app ratify-plugins-8.4 sh -c 'composer update && composer check'
```

Through the file sharing of Docker on a Mac, a test may now and then fail with `Laravel framework bootstrap failed`. Run it again: the workers write
one cache of Testbench, and that is not safe there as it is on Linux.

This package is checked by its own plugins. Its definition is `ratify.php`, and `composer fix` writes `pint.json` from it.

- `tests/Project` is the project that the fixtures of the rules are written for.
- `tests/PhpStan/Foreign` is another, with other names, which shows that a rule works from its configuration alone. Each plugin plants what breaks
  its rules in its own `Foreign/`, and lists the errors in `expected.txt`.
- In a fixture, a line that ends with `// report` is one that the rule must report.

## Contributing

Contributions, issues, and feature requests are welcome!
Feel free to check the [issues](https://github.com/zero-to-prod/ratify-plugins/issues) page if you want to contribute.

1. Fork the repository.
2. Create a new branch (`git checkout -b feature-branch`).
3. Commit changes (`git commit -m 'Add some feature'`).
4. Push to the branch (`git push origin feature-branch`).
5. Create a new Pull Request.
