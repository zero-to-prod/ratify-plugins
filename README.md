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

- [Introduction](#introduction)
- [Installation](#installation)
- [Configuration](#configuration)
    - [The Definition](#the-definition)
    - [Defining Layers](#defining-layers)
    - [Checking the Definition](#checking-the-definition)
- [Tools](#tools)
    - [PHPStan](#phpstan)
    - [Rector](#rector)
    - [Pest](#pest)
    - [Pint](#pint)
    - [Which Tool Checks What](#which-tool-checks-what)
- [Preparing Your Project](#preparing-your-project)
    - [Layers](#layers)
    - [Roles](#roles)
    - [Conventions](#conventions)
- [General Purpose Rules](#general-purpose-rules)
- [Architectural Rules](#architectural-rules)
    - [Data and Decisions](#data-and-decisions)
    - [Outside Systems and Storage](#outside-systems-and-storage)
    - [Requests and Responses](#requests-and-responses)
    - [Security and Configuration](#security-and-configuration)
    - [Plugin Arguments](#plugin-arguments)
- [Exempting Code](#exempting-code)
- [Writing Rules](#writing-rules)
    - [Registering Rules](#registering-rules)
    - [Rule Dependencies](#rule-dependencies)
    - [Public API](#public-api)
- [Upgrading](#upgrading)
    - [Clearing Caches](#clearing-caches)
    - [Upgrading From 2.x](#upgrading-from-2x)
    - [Upgrading From 1.x](#upgrading-from-1x)
- [Documentation Publishing](#documentation-publishing)
- [Local Development](#local-development)
    - [Testing Rules](#testing-rules)
- [Contributing](#contributing)

<a name="introduction"></a>
## Introduction

[Ratify](https://github.com/zero-to-prod/ratify) allows you to define all of your project's architectural rules in a single `ratify.php` file. Ratify Plugins provides everything you need to check those rules, including ready-made integrations for [PHPStan](https://phpstan.org), [Rector](https://getrector.com), [Pest](https://pestphp.com), and [Laravel Pint](https://laravel.com/docs/pint).

In addition, this package includes a variety of rules that those tools may check. These rules are designed for projects that share Laravel's directory structure and keep pure data apart from the code that performs work. For example, you may require that controllers do not make decisions inline, that only queries reach the database, or that sensitive values are never sent to the browser.

You are free to use only the plugins that you need. Each plugin is a single line in your `ratify.php` file.

<a name="installation"></a>
## Installation

Ratify Plugins requires PHP 8.4 or greater and Ratify 3.1 or greater. You may install Ratify Plugins into your project using the Composer package manager:

```shell
composer require --dev zero-to-prod/ratify-plugins
```

This package does not register a service provider and does not load anything until it is named by your `ratify.php` file.

<a name="installing-tools"></a>
#### Installing Tools

The tools themselves are not installed automatically, so you only need to install the tools that your `ratify.php` file uses:

<div class="overflow-auto">

| Plugin     | Required Packages                                                                                                                   |
| ---------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| `PhpStan`  | `phpstan/phpstan` ^2.2, as well as `illuminate/database`, `illuminate/http`, and `illuminate/support` ^13.17                        |
| `Rector`   | `rector/rector` ^2.9                                                                                                                |
| `PestArch` | `pestphp/pest` ^5.1 and `pestphp/pest-plugin-arch` ^5.0                                                                             |
| `Pint`     | `laravel/pint` ^1.30                                                                                                                |

</div>

> [!NOTE]
> The `laravel/framework` package already includes each of the `illuminate` packages. If you would like PHPStan to understand Laravel's types, you should also install `larastan/larastan` ^3.16.

<a name="configuration"></a>
## Configuration

<a name="the-definition"></a>
### The Definition

To get started, create a `ratify.php` file in the root directory of your project. This file should return a `Ratify` instance that contains your tools and rules:

```php
<?php

use App\Layer;
use App\Traits\DataModel;
use Zerotoprod\Ratify\CodeLivesIn;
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
        new CodeLivesIn(Layer::app),
        new PestArch,
        new PhpStan(level: 9, paths: ['app', 'tests'], layers: Layer::class),
        new Rector(paths: ['app', 'tests']),
        new Pint(preset: 'laravel'),
        new DataModels(DataModel::class, in: [Layer::dataModels]),
        new InlineDecision,
        new ForbiddenCode('todo', message: 'Remove the to-do marker.', comments: '/\bTODO\b/'),
    ],
    namespaces: ['App' => 'app'],
);
```

In addition to plugins, the `define` argument accepts all of Ratify's own rules, such as `ClassesIn`, `EveryClass`, `CodeLivesIn`, and `Exempt`. To learn more about these rules, please consult the [Ratify documentation](https://github.com/zero-to-prod/ratify).

<a name="defining-layers"></a>
### Defining Layers

As you may have noticed, the definition above references a `Layer` enum. This is an enum of your own that contains a case for each of your application's folders. Plugins use the names of these cases to locate your folders:

```php
enum Layer: string
{
    case app = 'App';
    case actions = 'App\Actions';
    case controllers = 'App\Http\Controllers';
    case dataModels = 'App\DataModels';
}
```

For a complete list of the names that plugins look for, please consult the [layers documentation](#layers).

<a name="checking-the-definition"></a>
### Checking the Definition

Once your definition has been created, you may invoke the `ratify` binary to write the configuration files of your tools and list any problems with the definition:

```shell
vendor/bin/ratify
```

In your continuous integration pipeline, you should use the `--test` option. When using this option, Ratify will not write any files and will exit with a non-zero exit code if a file is out of date or the definition has a problem:

```shell
vendor/bin/ratify --test
```

Among the problems are the places of the `in` argument of a PHPStan rule: a folder, namespace, or class that is not there, and one where PHPStan does not look, such as `routes/` when it is not one of its `paths`. PHPStan by itself also refuses a namespace that is not there. A layer, a path that begins with `/`, and a pattern with `**` are not reported in this way.

<a name="tools"></a>
## Tools

<a name="phpstan"></a>
### PHPStan

The `PhpStan` plugin provides PHPStan with its level, its paths, and the rules of your other plugins:

```php
new PhpStan(level: 9, paths: ['app', 'tests'], layers: Layer::class),
```

Next, create a `phpstan.php` file in the root directory of your project. This file provides your definition to PHPStan:

```php
<?php // phpstan.php

use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;

$Ratify = Ratify::load(__DIR__.'/ratify.php');

return ['includes' => [$Ratify->tool(PhpStan::class)->file($Ratify)]];
```

Finally, include this file from your project's `phpstan.neon` file:

```neon
includes:
    - vendor/larastan/larastan/extension.neon
    - phpstan.php
```

Since the level, paths, and layers are specified by your definition, you should remove them from your `phpstan.neon` file.

<a name="phpstan-error-identifiers"></a>
#### Error Identifiers

By default, the identifier of each error begins with `app`, such as `app.todo`. You may specify a different prefix using the `identifierPrefix` argument:

```php
new PhpStan(level: 9, paths: ['app'], identifierPrefix: 'shop', layers: Layer::class),
```

<a name="excluding-paths"></a>
#### Excluding Paths

If you would like PHPStan to ignore some of your files, you may use the `excludePaths` argument:

```php
new PhpStan(level: 9, paths: ['app'], excludePaths: ['app/Generated'], layers: Layer::class),
```

<a name="rector"></a>
### Rector

The `Rector` plugin allows Rector to fix the code that breaks your rules:

```php
new Rector(paths: ['app', 'tests']),
```

After adding the plugin to your definition, return the plugin's configuration from your project's `rector.php` file:

```php
<?php // rector.php

use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\Rector\Rector;

$Ratify = Ratify::load(__DIR__.'/ratify.php');

return $Ratify->tool(Rector::class)->configure($Ratify);
```

The `configure` method returns Rector's own configuration builder, so you may continue to chain any of Rector's methods onto it.

For `HaveParameterAttributes`, Rector gives a parameter the attributes of every rule and every key that fits its type, where a key is a namespace or a class.

<a name="adding-rector-rules"></a>
#### Adding Rector Rules

You may add additional rules and sets to Rector using the `RectorRule` and `RectorSet` classes:

```php
new RectorRule(RemoveFuncCallRector::class, ['var_dump']),

new RectorSet(PestSetList::CODING_STYLE),
```

<a name="pest"></a>
### Pest

The `PestArch` plugin registers a Pest architecture test for each of your rules, as well as a test that fails if your definition has a problem:

```php
new PestArch,
```

Next, create a `tests/ArchitectureTest.php` file that registers the tests:

```php
<?php // tests/ArchitectureTest.php

use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;

PestArch::register(Ratify::load(dirname(__DIR__).'/ratify.php'));
```

> [!WARNING]
> If you do not create this file, none of the architecture tests will run and you will not be notified.

If your other tests load files that declare functions, you should invoke the `listFunctions` method within your `tests/Pest.php` file. This ensures that Pest discovers your project's functions first:

```php
PestArch::listFunctions();
```

<a name="forbidding-functions-and-text"></a>
#### Forbidding Functions and Text

You may use the `ForbiddenFunctions` class to add a test that fails when your project calls any of the given functions:

```php
new ForbiddenFunctions('noSleeping', functions: ['sleep', 'usleep']),
```

Sometimes you may need to check files that are not read by Pest or PHPStan, such as Blade views. To accomplish this, you may use the `ForbiddenText` class, which searches every PHP file in a folder for the given regular expression:

```php
new ForbiddenText('noInlineScripts', in: 'resources/views', pattern: '/<script>/', message: 'Move the script to a file.'),
```

<a name="pint"></a>
### Pint

Since Pint is only able to read a `pint.json` file, the `Pint` plugin writes this file for you:

```php
new Pint(preset: 'laravel'),
```

You may use the `exclude` argument to specify any paths that Pint should ignore, and the `PintRule` class to configure one of Pint's rules:

```php
new Pint(preset: 'laravel', exclude: ['app/Generated']),

new PintRule('ordered_imports', ['sort_algorithm' => 'length']),
```

> [!WARNING]
> Your `pint.json` file is overwritten whenever you run `vendor/bin/ratify`. You should run this command each time your definition changes, and run `vendor/bin/ratify --test` in your continuous integration pipeline to ensure that the file is up to date.

<a name="which-tool-checks-what"></a>
### Which Tool Checks What

Each expectation in your `ClassesIn` and `EveryClass` rules must be checked by a tool. The `PestArch` plugin checks every expectation other than `HaveParameterAttributes` and `OrderParametersBy`, which are checked by the `Rector` plugin. Therefore, plugins that rely on these expectations, such as [`RequestsAreInjected`](#requests-are-injected), require the `Rector` plugin.

Rector checks these expectations by failing its dry run when it would change a file. For this reason, it will refuse one of them if the rule prohibits automatic fixes:

```shell
vendor/bin/rector process --dry-run
```

Rector is also able to fix the `BeFinal`, `BeReadonly`, `UseTraits`, and `HaveAttributes` expectations. However, these expectations must still be checked by another tool, such as Pest.

> [!NOTE]
> The `PhpStan` plugin checks the rules that are provided by plugins. It does not check the expectations of a `ClassesIn` or `EveryClass`.

<a name="preparing-your-project"></a>
## Preparing Your Project

<a name="layers"></a>
### Layers

Many plugins need to know where certain types of classes are located in your project. A plugin locates a folder using the name of its case in your [`Layer` enum](#defining-layers):

<div class="overflow-auto">

| Layer                           | Contents                                                                   | Used By                                                                     |
| ------------------------------- | -------------------------------------------------------------------------- | --------------------------------------------------------------------------- |
| `app`                           | The entire application.                                                    | `AdapterOutsideAction`, `RequestsAreInjected`, `SensitiveData`, `SourceKey`, `Storage` |
| `actions`                       | Classes that perform work.                                                 | `AdapterOutsideAction`, `InlineDecision`                                    |
| `controllers`                   | Classes that respond to requests.                                          | `InlineDecision`, `Routes`                                                  |
| `values`                        | Data that must be valid to exist.                                          | `ApiCall`, `ImpureNoun`, `Reveal`, `SensitiveData`, `Storage`               |
| `rules`, `mappers`              | Classes that make decisions, and classes that shape results.               | `ImpureNoun`                                                                |
| `casts`                         | Classes that convert a column to a value.                                  | `Reveal`, `SensitiveData`                                                   |
| `integrations`                  | The clients of outside systems.                                            | `AdapterOutsideAction`, `Reveal`, `SensitiveData`                           |
| `models`                        | Eloquent models.                                                           | `AdapterOutsideAction`                                                      |
| `databaseRead`, `databaseWrite` | Classes that perform a single query.                                       | `AdapterOutsideAction`, `Storage`                                           |
| `transactions`                  | Classes that run several queries as one.                                   | `AdapterOutsideAction`                                                      |
| `<store>Read`, `<store>Write`   | Classes that call a store once, such as `sessionRead` and `cacheWrite`.    | `Storage`                                                                   |

</div>

Many of these names are only the default value of a plugin's argument. If your folders are organized differently, you may provide your own.

<a name="absent-layers"></a>
#### Absent Layers

If a rule needs a layer that is missing from your enum, your definition will be refused, since the rule would never report anything. If your project does not have such a folder, you may list the layer in the `absentLayers` argument of the `PhpStan` plugin. This will turn off anything that depends on the layer:

```php
new PhpStan(level: 9, paths: ['app'], absentLayers: ['casts', 'mappers'], layers: Layer::class),
```

You should only list layers that a rule actually needs. If a listed layer is present in your enum, or none of your rules ask for it, your definition will be refused.

<a name="roles"></a>
### Roles

Some rules are interested in what a class is instead of where it is located. These rules use "roles", which are typically assigned by a plugin:

<div class="overflow-auto">

| Role                    | Description                                                         | Assigned By                      |
| ----------------------- | ------------------------------------------------------------------- | -------------------------------- |
| `dataModel`             | The trait or base class of your DataModels.                         | `DataModels`                     |
| `client`                | The client of an outside system.                                    | `ApiCall`                        |
| `calls`                 | The folders whose classes each send a single request.               | `ApiCall`                        |
| `adapters`              | Classes of your project that communicate with the outside.          | `AdapterOutsideAction`           |
| `http`, `persistence`   | Classes that send requests, and classes that reach the database.    | `PhpStan`, for Laravel's classes |

</div>

If you would like to assign a role yourself, you may use the `ClassRole` class. When assigning the `http` and `persistence` roles, your classes will be added to those of Laravel:

```php
new ClassRole('dataModel', [Record::class]),
```

Since the `calls` role consists of folders, it should be assigned using the `LayerRole` class:

```php
new LayerRole('calls', [Layer::integrationsRead, Layer::integrationsWrite]),
```

<a name="conventions"></a>
### Conventions

Finally, the plugins make a few assumptions about your classes:

- A DataModel is built using a static `from` method. The `SourceKey` and `RequestsAreInjected` plugins accept additional method names.
- A value is sensitive when it is located in the `values` layer and has a property whose type is `SensitiveParameterValue`. It is opened using a `reveal` method, unless you provide another name to the `Reveal` plugin.

<a name="general-purpose-rules"></a>
## General Purpose Rules

The following plugins may be registered as many times as you like. When registering one of them, you should provide a unique name, which is used by the error's identifier and by [exemptions](#exempting-code), and a message that explains what to do instead.

Unless otherwise noted, these plugins accept `in` and `except` arguments, which determine where the rule applies. You may provide folders, namespaces, classes, or paths.

> [!NOTE]
> The docblock of each plugin's constructor describes all of its arguments. If an argument would silently cause a rule to report less, such as a misspelled option, the argument will be refused.

<a name="forbidden-code"></a>
#### ForbiddenCode

The `ForbiddenCode` plugin reports code based on what it names or how it is written. You may forbid `classes`, `functions`, container `services`, syntax `nodes`, or the contents of `comments`:

```php
new ForbiddenCode('dbFacade', message: 'Use Eloquent.', classes: ['Illuminate\Support\Facades\DB', 'DB']),

new ForbiddenCode('match', message: 'Name the decision.', nodes: [Match_::class]),

new ForbiddenCode('todo', message: 'Remove the to-do marker.', comments: '/\bTODO\b/'),
```

<a name="forbidden-call"></a>
#### ForbiddenCall

The `ForbiddenCall` plugin reports calls to the given functions or methods. Methods should be keyed by their class:

```php
new ForbiddenCall('input', calls: [Request::class => ['get']], message: 'Take a request model.'),
```

You may use `*` to forbid every method of a class, and `!` to allow a method after all. If a call should only be reported when it has a certain number of arguments, you may use the `minArguments` argument:

```php
new ForbiddenCall('validator', calls: ['validator', Validator::class => ['*', '!extend']], message: 'Use a request model.'),

new ForbiddenCall('cookies', calls: [Request::class => ['cookie']], message: 'Take the visit.', minArguments: 1),
```

<a name="forbidden-type"></a>
#### ForbiddenType

The `ForbiddenType` plugin reports parameters, properties, or return values that are declared using one of the given types. By default, parameters and properties are checked. However, you may customize this using the `targets` argument:

```php
new ForbiddenType('modelReturnType', types: [Model::class], message: 'Return its DataModel.', targets: ['return']),
```

If the type should only be forbidden for certain names, you may provide a regular expression to the `names` argument:

```php
new ForbiddenType('stringBucket', types: ['string'], message: 'Take a value.', names: '/^bucket(name)?$/i'),
```

<a name="arithmetic-on-name"></a>
#### ArithmeticOnName

The `ArithmeticOnName` plugin ensures that something is only counted by the class that is responsible for it. In the following example, only the `RevisionValue` class may add to or subtract from a `$revision`:

```php
new ArithmeticOnName('revisionArithmetic', names: '/^revision$/i', use: [RevisionValue::class]),
```

<a name="literal-argument"></a>
#### LiteralArgument

The `LiteralArgument` plugin reports a literal string that is passed to a call that should receive the case of an enum. The `calls` argument contains the position of the argument for each function or method. This plugin does not accept the `in` and `except` arguments:

```php
new LiteralArgument('logChannel', message: 'Name the channel with', enums: [LogChannel::class => null], calls: [Log::class => ['channel' => 0]]),
```

<a name="typed-argument"></a>
#### TypedArgument

The `TypedArgument` plugin requires that an argument is a class from one of the given folders, or is read from such a class. This plugin accepts a `from` argument instead of the `in` and `except` arguments:

```php
new TypedArgument('logContext', message: 'Log a DataModel.', from: [Layer::dataModels], calls: [Log::class => ['info' => 1]], parameters: ['context']),
```

<a name="model-construction"></a>
#### ModelConstruction

The `ModelConstruction` plugin ensures that the classes of a layer are always built in the same way. The `builders` argument contains the static methods that may build the class, while the `argument` option specifies what those methods may receive: `never`, `requestHeaders`, `arrayLiteral`, or `any`. This plugin does not accept the `in` argument:

```php
new ModelConstruction('response', layer: Layer::responses, builders: ['from'], argument: 'any', message: 'Use the from method.'),
```

<a name="replace-func-call"></a>
#### ReplaceFuncCall

The `ReplaceFuncCall` plugin does not report anything. Instead, it instructs Rector to replace calls to a function with calls to one of your project's static methods. This plugin only accepts a list of replacements:

```php
new ReplaceFuncCall([
    ['function' => 'json_encode', 'class' => Json::class, 'method' => 'encode', 'pass' => ['value']],
]),
```

The optional `where` key specifies the literal values that the function's parameters must have for the call to be replaced, while the optional `pass` key specifies which parameters should be passed to your method.

<a name="architectural-rules"></a>
## Architectural Rules

The following plugins each hold your project to a particular way of working. Most of them accept a `tip` argument, which contains a line of advice that is displayed beneath each error:

```php
new InlineDecision(tip: 'Move the decision to a class in App\Rules.'),
```

<a name="data-and-decisions"></a>
### Data and Decisions

<a name="data-models"></a>
#### DataModels

The `DataModels` plugin requires every class in the given folders to be a final, readonly class that uses the given trait and does not extend another class. It also informs the other plugins what a DataModel is:

```php
new DataModels(DataModel::class, in: [Layer::dataModels]),
```

<a name="impure-noun"></a>
#### ImpureNoun

The `ImpureNoun` plugin ensures that your DataModels, values, rules, and mappers are pure. They may not perform I/O or read the clock, configuration, or container:

```php
new ImpureNoun(alsoPure: [Money::class]),
```

This plugin requires the `calls` role, which is assigned by the [`ApiCall`](#api-call) plugin. If your project does not call any outside systems, you should add `calls` to your [absent layers](#absent-layers).

<a name="inline-decision"></a>
#### InlineDecision

The `InlineDecision` plugin ensures that actions and controllers branch on answers without working out those answers themselves. Decisions should be made by a dedicated class:

```php
new InlineDecision,
```

<a name="source-key"></a>
#### SourceKey

When building a DataModel, any key that is not read by one of its properties is silently ignored. The `SourceKey` plugin reports these keys. The given attribute specifies the key that a property is read from:

```php
new SourceKey(attribute: Source::class),
```

This plugin requires the `dataModel` role, which is assigned by the [`DataModels`](#data-models) plugin.

<a name="outside-systems-and-storage"></a>
### Outside Systems and Storage

<a name="adapter-outside-action"></a>
#### AdapterOutsideAction

The `AdapterOutsideAction` plugin ensures that only actions communicate with anything outside of your application, and that only queries reach the database:

```php
new AdapterOutsideAction,
```

If your project uses different layers, you may customize them using the `allowedIn`, `httpAllowedIn`, `queriesAllowedIn`, and `transactionsAllowedIn` arguments.

This plugin requires the `calls` role, which is assigned by the [`ApiCall`](#api-call) plugin. If your project does not call any outside systems, you should add `calls` to your [absent layers](#absent-layers).

<a name="api-call"></a>
#### ApiCall

The `ApiCall` plugin requires each class in the given folders to send a single request to an outside system using that system's client:

```php
new ApiCall(
    calls: [Layer::integrationsRead, Layer::integrationsWrite],
    clients: ['App\Integrations\<System>\<System>Client'],
),
```

<a name="storage"></a>
#### Storage

The `Storage` plugin ensures that only queries reach the database, session, cache, and any other store, and that each query does one thing. A store is checked once you have provided its `keyEnum` or defined its `<store>Read` or `<store>Write` layer:

```php
new Storage(stores: [
    'session' => ['keyEnum' => SessionKey::class, 'keysChecked' => 'everywhere'],
    'cache' => ['keyEnum' => CacheKey::class, 'keysChecked' => 'queries'],
]),
```

This plugin requires a read and a write layer for each store. If your project does not have one of these layers, such as `cacheWrite`, you should add it to your [absent layers](#absent-layers).

<a name="column-string"></a>
#### ColumnString

The `ColumnString` plugin requires columns to be named using the enum of their table instead of a string. You should provide the paths of the enums, as well as the attribute that specifies each enum's table:

```php
new ColumnString(paths: ['app/Columns/*.php'], attribute: Table::class),
```

<a name="requests-and-responses"></a>
### Requests and Responses

<a name="routes"></a>
#### Routes

The `Routes` plugin requires every path to be the case of an enum, whether the path is being registered, requested, or matched. In addition, routes must be registered using a controller. Each enum should be accompanied by the name of its method that returns the path to request, or `null` if it does not have one:

```php
new Routes(enums: [Web::class => 'uri', Api::class => null]),
```

By default, only invokable controllers are permitted. You may allow controller methods and closures by setting the `action` argument to `any`.

<a name="requests-are-injected"></a>
#### RequestsAreInjected

The `RequestsAreInjected` plugin requires request models to be injected as controller parameters using the given attribute. They may not be built or validated manually, and form requests are not permitted:

```php
new RequestsAreInjected(requests: Layer::requests, controllers: Layer::controllers, attribute: FromRequest::class),
```

> [!WARNING]
> This plugin requires the [`Rector`](#rector) plugin, which checks the attributes of your controllers' parameters.

<a name="headers-are-models"></a>
#### HeadersAreModels

The `HeadersAreModels` plugin requires headers to be read by a model that is built from all of the request's headers:

```php
new HeadersAreModels(headers: Layer::headers),
```

<a name="responses"></a>
#### Responses

The `Responses` plugin requires the body of a response and the props of an Inertia page to be models. You should specify where requests are answered and where the models are located:

```php
new Responses(
    in: [Layer::controllers, 'routes/'],
    models: [Layer::responses, Layer::props],
    props: [Layer::props],
    attribute: Page::class,
),
```

<a name="security-and-configuration"></a>
### Security and Configuration

<a name="sensitive-data"></a>
#### SensitiveData

The `SensitiveData` plugin requires sensitive data to be a value of its own, and prevents secrets from being sent to the browser. You should provide a regular expression that matches the names of sensitive data, the values that are secret, and the folders that contain what is sent to the browser:

```php
new SensitiveData(
    names: '/(?:token|secret|password)$/i',
    message: 'Take a value.',
    secrets: [CredentialValue::class],
    sent: [Layer::props, Layer::responses],
),
```

This plugin also registers the `Reveal` plugin for you.

<a name="reveal"></a>
#### Reveal

The `Reveal` plugin ensures that a sensitive value is only opened where it is sent or stored. If one of your values may be opened elsewhere, you may use the `alsoAllowedIn` argument:

```php
new Reveal(alsoAllowedIn: [PhoneValue::class => [Layer::actions]]),
```

If you are using the [`SensitiveData`](#sensitive-data) plugin, you should use its `alsoRevealedIn` argument instead.

<a name="config-is-injected"></a>
#### ConfigIsInjected

The `ConfigIsInjected` plugin ensures that configuration is only read in one place, and that everything else is given what it needs. This includes your views:

```php
new ConfigIsInjected(except: ['App\Providers'], views: 'resources/views'),
```

<a name="no-debugging-calls"></a>
#### NoDebuggingCalls

The `NoDebuggingCalls` plugin ensures that debugging code is not left in your project. Rector will remove calls to functions such as `dump` and `var_dump`, while Pest will report calls to functions that end the process:

```php
new NoDebuggingCalls,
```

<a name="plugin-arguments"></a>
### Plugin Arguments

For convenience, the following table lists the arguments that are accepted by each plugin:

<div class="overflow-auto">

| Plugin                 | Arguments |
| ---------------------- | --------- |
| `AdapterOutsideAction` | `allowedIn`, `httpAllowedIn`, `queriesAllowedIn`, `transactionsAllowedIn`, `adapters`, `alsoOutside`, `alsoFunctions`, `alsoConfiguring`, `tip` |
| `ApiCall`              | `calls`, `clients`, `method`, `dependencies`, `results`, `tip` |
| `ArithmeticOnName`     | `name`, `names`, `use`, `operators`, `operand`, `in`, `except` |
| `ColumnString`         | `paths`, `attribute`, `tableName`, `ignoredColumns`, `tip` |
| `ConfigIsInjected`     | `except`, `views`, `instead` |
| `DataModels`           | `trait`, `in` |
| `ForbiddenCall`        | `name`, `calls`, `message`, `minArguments`, `in`, `except`, `identifier` |
| `ForbiddenCode`        | `name`, `message`, `classes`, `functions`, `services`, `nodes`, `comments`, `in`, `except`, `identifier` |
| `ForbiddenType`        | `name`, `types`, `message`, `targets`, `names`, `in`, `except`, `allowed` |
| `HeadersAreModels`     | `headers` |
| `ImpureNoun`           | `alsoPure`, `alsoPureLayers`, `alsoPureHelpers`, `alsoImpureMethods`, `alsoImpureFunctions`, `tip` |
| `InlineDecision`       | `tip`, `in`, `allowedFunctions`, `alsoBranching`, `alsoComputing` |
| `LiteralArgument`      | `name`, `message`, `enums`, `calls`, `parameters`, `text` |
| `ModelConstruction`    | `name`, `layer`, `builders`, `argument`, `message`, `variable`, `except` |
| `NoDebuggingCalls`     | None |
| `PestArch`             | None |
| `PhpStan`              | `level`, `paths`, `excludePaths`, `identifierPrefix`, `absentLayers`, `layers` |
| `Pint`                 | `preset`, `exclude` |
| `Rector`               | `paths` |
| `ReplaceFuncCall`      | `replacements` |
| `RequestsAreInjected`  | `requests`, `controllers`, `attribute`, `builders`, `layer` |
| `Responses`            | `in`, `models`, `props`, `attribute`, `checks`, `unwrap`, `bodyTip`, `pageTip` |
| `Reveal`               | `alsoAllowedIn`, `method` |
| `Routes`               | `enums`, `action`, `alsoAllowedCalls`, `alsoPatternMethods`, `registrationTip` |
| `SensitiveData`        | `names`, `message`, `secrets`, `sent`, `allowed`, `alsoRevealedIn` |
| `SourceKey`            | `attribute`, `attributeProperty`, `keysFrom`, `dynamicKeys`, `alsoMethods`, `tip` |
| `Storage`              | `stores`, `method`, `alsoInputClasses`, `alsoForbiddenSyntax` |
| `TypedArgument`        | `name`, `message`, `from`, `calls`, `parameters`, `attribute`, `unwrap`, `identifier` |

</div>

<a name="exempting-code"></a>
## Exempting Code

Sometimes you may need to exempt part of your project from a rule. To accomplish this, you may use Ratify's `Exempt` class. When doing so, you must provide a reason:

```php
new Exempt('app/Legacy', from: InlineDecisionRule::class, because: 'It is being replaced.'),
```

As you can see, a plugin's rule is exempted using the name of its rule class. If the plugin may be registered more than once, you should append the name that you gave it. You may also provide the identifier of any other PHPStan error:

```php
new Exempt('tests', from: [ForbiddenCodeRule::class.':todo', RevealRule::class, 'property.uninitializedReadonly'], because: 'Tests reveal what they check.'),
```

The expectations of a `ClassesIn` are exempted using the name of the expectation's class, while an `EveryClass` is exempted using its name.

> [!NOTE]
> PHPStan will report an exempted identifier that does not have any errors to ignore. If this is expected, you may set the exemption's `mayChangeNothing` argument to `true`.

<a name="writing-rules"></a>
## Writing Rules

If none of the included rules fit your needs, you may write your own. A rule should implement the `NodeCheck` interface to inspect a single type of syntax node, or the `FileCheck` interface to inspect an entire file. The rule should return a `Finding` for each problem that it discovers.

For example, let's write a rule that reports calls to the `sleep` function that are too long:

```php
<?php

namespace Tools;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar\Int_;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;

/** @implements NodeCheck<Expr> */
final readonly class NoSleepRule implements NodeCheck
{
    public function __construct(private int $seconds) {}

    public function getNodeType(): string
    {
        return Expr::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $Call = Call::visited($Node, $Scope);

        if ($Call === null || ! $Call->isOneOf(['sleep'])) {
            return [];
        }

        $Seconds = $Call->argument(0, 'seconds');

        return $Seconds instanceof Int_ && $Seconds->value > $this->seconds
            ? [new Finding($Node->getStartLine(), "Do not sleep for more than $this->seconds second(s).")]
            : [];
    }
}
```

Your rule does not need to consider where it applies, what is exempt, or how its errors are displayed, since these are handled for you.

<a name="registering-rules"></a>
### Registering Rules

To register your rule, add a `PhpStanRule` to your `ratify.php` file. The `options` are passed to the constructor of your rule, while the `in` argument determines where the rule applies:

```php
new PhpStanRule(NoSleepRule::class, options: ['seconds' => 1], in: [Layer::actions]),
```

A case of an enum is passed to your rule as its value, such as `App\Actions`. A namespace or class is matched as Ratify matches it, whatever its case, unless it contains `**`.

<a name="rule-dependencies"></a>
### Rule Dependencies

You may type-hint any of PHPStan's services in your rule's constructor, as well as the following classes. They will automatically be injected:

<div class="overflow-auto">

| Class        | Description                                                                       |
| ------------ | --------------------------------------------------------------------------------- |
| `Places`     | Determines whether a class or file is located in a given layer, namespace, or path. |
| `Boundaries` | Determines what a class is, such as a DataModel or the client of an outside system. |
| `Signature`  | Inspects what the method of a class accepts and returns.                          |

</div>

In addition, the `Call`, `Syntax`, and `EnumCases` classes provide a variety of helpful methods for inspecting a node.

<a name="public-api"></a>
### Public API

The following classes are considered to be public and may be safely used within your project:

- The plugins and tools, including their constructors.
- The values that are read by a tool: `PhpStanRule`, `PhpStanService`, `LayerRole`, `ClassRole`, `RectorRule`, `RectorSet`, `PintRule`, `ArchTest`, `ForbiddenFunctions`, and `ForbiddenText`.
- The classes that are used to write rules: `NodeCheck`, `FileCheck`, `Finding`, `Call`, `Syntax`, `Places`, `Place`, `Boundaries`, `Signature`, `EnumCases`, `Functions`, and `ImportsClasses`.
- The names of the rule classes, since they are used by exemptions. However, their constructors are not public.

> [!WARNING]
> Everything else is marked as `@internal` and may change in any release. In addition, the classes that are used to test the rules are not included when installing this package.

<a name="upgrading"></a>
## Upgrading

<a name="clearing-caches"></a>
### Clearing Caches

PHPStan does not detect that one of this package's rules has changed and will continue to use its previous results. Therefore, you should clear PHPStan's result cache each time you upgrade this package:

```shell
vendor/bin/phpstan clear-result-cache
```

Likewise, Pest's TIA mode does not watch your `vendor` directory. If you use this feature, you should run Pest once using the `--fresh` option.

<a name="upgrading-from-2x"></a>
### Upgrading From 2.x

This release requires Ratify 3.0, which renames most of Ratify's API. To get started, please follow Ratify's [upgrade guide](https://github.com/zero-to-prod/ratify/blob/main/UPGRADING.md). Then, make the following changes:

- The names of your definition's rules have changed. For example, `App\Http.isFinal` is now `App\Http.beFinal`. You should update any exemptions and ignored messages that contain one of these names.
- If you have written an adapter that uses the `PestArch`, `PhpStan`, `Pint`, or `Rector` plugins, you should replace calls to the `supports`, `fixes`, and `reaches` methods with `canCheck`, `canFix`, and `looksAt`.

<a name="upgrading-from-1x"></a>
### Upgrading From 1.x

If you are upgrading from 1.x, you should first make the changes that were introduced by Ratify 2.0, which are listed in its [documentation](https://github.com/zero-to-prod/ratify/blob/v2.0.0/README.md#upgrading). The following table lists what has changed in this package:

<div class="overflow-auto">

| Before | Now |
| --- | --- |
| `architecture.php`, `new Architecture(...)` | `ratify.php`, `new Ratify(root, define, source)` |
| `layers:` of the definition | `layers:` of `PhpStan` |
| `plugins`, `shapes`, `rules`, `exemptions` | `define`, one list |
| `$Architecture->plugin(Rector::class)` | `$Ratify->tool(Rector::class)` |
| A file that calls `$Architecture->files()` | `vendor/bin/ratify` |
| `Leaf` and `plugins()` on a plugin of your own | `Preset` and `define()`, or `Contribution` and `key()` |
| `rule:<name>` in an exemption | The name of the `EveryClass`, or the class of the expectation |
| `register(Architecture)` of an `ArchTest` | `register(Ratify)` |

</div>

In addition, a folder is no longer accounted for simply because it has a `ClassesIn`. You should provide these folders to `CodeLivesIn`.

<a name="documentation-publishing"></a>
## Documentation Publishing

You may publish this documentation to your project so that it is available to your AI agents. By default, it will be placed in the `docs/zero-to-prod/ratify-plugins` directory:

```shell
vendor/bin/zero-to-prod-ratify-plugins
```

If you would like to publish the documentation to a different directory, you may provide its path to the command:

```shell
vendor/bin/zero-to-prod-ratify-plugins /path/to/your/docs
```

You may also automate this process by adding the command to the `scripts` section of your project's `composer.json` file:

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

<a name="local-development"></a>
## Local Development

When contributing to this package, you may use the `check` script to run Pint, Rector, PHPStan, and the tests. The tests must cover all of the package's code, which requires the `pcov` extension. The `intl` extension is also required:

```shell
composer install

composer check
```

To fix any issues that can be fixed automatically, you may use the `fix` script. Or, you may use the `test` script to only run the tests:

```shell
composer fix

composer test
```

If you do not have the required extensions installed, you may use the included Docker image:

```shell
docker build --target composer -t ratify-plugins-8.4 docker/8.4

docker run --rm -v "$PWD":/app ratify-plugins-8.4 sh -c 'composer update && composer check'
```

> [!NOTE]
> When using Docker on macOS, a test may occasionally fail with a `Laravel framework bootstrap failed` message. This happens because the test workers share a single Testbench cache, which is not safe when using Docker's file sharing. If this occurs, simply run the tests again.

<a name="testing-rules"></a>
### Testing Rules

This package is checked by its own plugins. Its definition is located in the `ratify.php` file, and the `fix` script writes the `pint.json` file from it. When working on a rule, you should be familiar with the following directories:

- The `tests/Project` directory contains the project that the rules' fixtures are written for.
- The `tests/PhpStan/Foreign` directory contains a second project that uses different names, which ensures that each rule works using only its configuration. Each plugin places code that breaks its rules in its own `Foreign` directory and lists the expected errors in an `expected.txt` file.

Within a fixture, a line that ends with `// report` must be reported by the rule.

<a name="contributing"></a>
## Contributing

Thank you for considering contributing to Ratify Plugins! Contributions, issues, and feature requests are welcome. If you are looking for a place to start, feel free to check the [issues](https://github.com/zero-to-prod/ratify-plugins/issues) page.

To submit a change:

1. Fork the repository.
2. Create a new branch (`git checkout -b feature-branch`).
3. Commit your changes (`git commit -m 'Add some feature'`).
4. Push to the branch (`git push origin feature-branch`).
5. Create a new pull request.
