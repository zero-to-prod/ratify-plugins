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
    - [Places](#places)
    - [Selectors](#selectors)
    - [Calls](#calls)
- [General Purpose Rules](#general-purpose-rules)
- [Laravel Rules](#laravel-rules)
- [Recipes](#recipes)
    - [Plugin Arguments](#plugin-arguments)
- [Exempting Code](#exempting-code)
- [Writing Rules](#writing-rules)
    - [Registering Rules](#registering-rules)
    - [Rule Dependencies](#rule-dependencies)
    - [Public API](#public-api)
- [Upgrading](#upgrading)
    - [Clearing Caches](#clearing-caches)
    - [Upgrading From 4.x](#upgrading-from-4x)
    - [Upgrading From 3.x](#upgrading-from-3x)
    - [Upgrading From 2.x](#upgrading-from-2x)
    - [Upgrading From 1.x](#upgrading-from-1x)
- [Documentation Publishing](#documentation-publishing)
- [Local Development](#local-development)
    - [Testing Rules](#testing-rules)
- [Contributing](#contributing)

<a name="introduction"></a>
## Introduction

[Ratify](https://github.com/zero-to-prod/ratify) allows you to define all of your project's architectural rules in a single `ratify.php` file. Ratify Plugins provides everything you need to check those rules, including ready-made integrations for [PHPStan](https://phpstan.org), [Rector](https://getrector.com), [Pest](https://pestphp.com), and [Laravel Pint](https://laravel.com/docs/pint).

In addition, this package includes a variety of rules that those tools may check. Most of them name no framework, a few are about Laravel, and [recipes](#recipes) show how to combine them. For example, you may require that controllers do not make decisions inline, that only queries reach the database, or that sensitive values are never sent to the browser.

You are free to use only the plugins that you need.

<a name="installation"></a>
## Installation

Ratify Plugins requires PHP 8.4 or greater and Ratify 4.1 or greater. You may install Ratify Plugins into your project using the Composer package manager:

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
| `PhpStan`  | `phpstan/phpstan` ^2.2                                                                                                              |
| `Rector`   | `rector/rector` ^2.9                                                                                                                |
| `PestArch` | `pestphp/pest` ^5.1 and `pestphp/pest-plugin-arch` ^5.0                                                                             |
| `Pint`     | `laravel/pint` ^1.30                                                                                                                |

</div>

> [!NOTE]
> The [Laravel rules](#laravel-rules) and the lists of `Laravel\Calls` name classes of the `illuminate` packages ^13.17, all of which `laravel/framework` includes. If you would like PHPStan to understand Laravel's types, you should also install `larastan/larastan` ^3.16.

<a name="configuration"></a>
## Configuration

<a name="the-definition"></a>
### The Definition

To get started, create a `ratify.php` file in the root directory of your project. This file should return a `Ratify` instance that contains your tools and rules:

```php
<?php

use App\Layer;
use Zerotoprod\Ratify\CodeLivesIn;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\ForbiddenComment\ForbiddenComment;
use Zerotoprod\RatifyPlugins\ForbiddenDecision\ForbiddenDecision;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\Pint\Pint;
use Zerotoprod\RatifyPlugins\Rector\Rector;

return new Ratify(
    root: __DIR__,
    define: [
        new CodeLivesIn(Layer::app),
        new PestArch,
        new PhpStan(['app', 'tests'], level: 9),
        new Rector(paths: ['app', 'tests']),
        new Pint('laravel'),
        new ForbiddenDecision(in: [Layer::actions, Layer::controllers]),
        new ForbiddenComment('/\bTODO\b/', instead: 'Remove the to-do marker.', name: 'todo'),
    ],
    namespaces: ['App' => 'app'],
);
```

In addition to plugins, the `define` argument accepts all of Ratify's own rules, such as `ClassesIn`, `EveryClass`, `CodeLivesIn`, and `Exempt`. To learn more about these rules, please consult the [Ratify documentation](https://github.com/zero-to-prod/ratify).

<a name="defining-layers"></a>
### Defining Layers

As you may have noticed, the definition above references a `Layer` enum. This is an optional enum of your own that names your application's folders. Wherever a plugin takes a [place](#places), a case stands for its value:

```php
enum Layer: string
{
    case app = 'App';
    case actions = 'App\Actions';
    case controllers = 'App\Http\Controllers';
    case dataModels = 'App\DataModels';
}
```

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

Among the problems are the places that a PHPStan rule is about, both those of its `in` argument and those that are keys of its [`calls`](#calls): a folder, namespace, or class that is not there, and one where PHPStan does not look, such as `routes/` when it is not one of its `paths`. PHPStan by itself also refuses a namespace that is not there. A path that begins with `/` is not reported in this way. A selector that selects no class is reported as well.

<a name="tools"></a>
## Tools

<a name="phpstan"></a>
### PHPStan

The `PhpStan` plugin provides PHPStan with its level, its paths, and the rules of your other plugins:

```php
new PhpStan(['app', 'tests'], level: 9),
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

Since the level and paths are specified by your definition, you should remove them from your `phpstan.neon` file.

`except:` names are checked like `in:` names, and `ratify --test` reports one that is not there.

`owners:` is also left out of a rule, as `except:` is, but it is not an exemption. It names the places that own what the rule forbids, such as the folder of the actions that dispatch events. Nothing is accounted for in them, so a rule does not report one that changes nothing, and it is written in the definition as a plain list rather than as an exclusion, so adding one does not read as an exception:

```php
new ForbiddenCall(['event'], instead: 'Dispatch the event from an action.', name: 'events', in: [Layer::app], owners: [Layer::actions]),
```

<a name="phpstan-error-identifiers"></a>
#### Error Identifiers

By default, the identifier of each error begins with `app`, such as `app.todo`. You may specify a different prefix using the `identifierPrefix` argument:

```php
new PhpStan(['app'], level: 9, identifierPrefix: 'shop'),
```

<a name="excluding-paths"></a>
#### Excluding Paths

If you would like PHPStan to ignore some of your files, you may use the `skipping` argument:

```php
new PhpStan(['app'], level: 9, skipping: ['app/Generated']),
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

Rules are registered from the definition without reading the project. A rule that Pest cannot check at all, such as one whose expectations are checked only by another tool, has no Pest test. A rule that matches no classes, or whose classes are all exempt, still registers a test that passes. Filtering a run to one rule (`--filter`) reads only what that rule needs; the definition test and `EveryClass` rules may still read the whole project.

Shape expectations are checked directly from Ratify's parsed metadata. This keeps their results consistent with Ratify's documentation:

- `Extend` requires an ancestor; a class does not extend itself.
- `UseTraits` includes traits used by traits, at any depth.
- Method names in `HaveMethods` and `HaveNoPublicMethodsBesides` are compared without case, and the methods PHP gives every enum (`cases`, `from`, `tryFrom`) do not count.
- `HaveReturnType` only considers methods written in the declaration, not inherited ones.
- When an ancestor, interface, or trait cannot be found, checks that depend on it fail closed instead of passing silently. Name, kind, final, readonly, own attributes, and own return types are still checked from what is known.

<a name="forbidding-text"></a>
#### Forbidding Text

Sometimes you may need to check files that are not read by Pest or PHPStan, such as Blade views, Twig templates, or JavaScript. To accomplish this, you may use the `ForbiddenText` class, which searches the files of some folders for a regular expression. The `files` argument is `*.php` by default:

```php
new ForbiddenText('/<script>/', 'Move the script to a file.', 'noInlineScripts', ['resources/views']),
```

If several `ForbiddenText` rules search the same folder, its files are listed and read once.

The `except` argument names the files and folders, from the root, that the rule is not about:

```php
new ForbiddenText('/<script>/', 'Move the script to a file.', 'noInlineScripts', ['resources/views'], except: ['resources/views/legacy']),
```

Each `except` path, and each exemption of the rule, must have a file with the text under it. Otherwise it changes nothing, and the test fails. An exemption may be marked `mayChangeNothing: true` to allow this, but an `except` path may not, so remove it when nothing under it has the text. `ratify --test` also reports an `except` path, or an `in` folder, that is not there.

An `owners` path is left out in the same way, but nothing is accounted for in it, so it is not reported for changing nothing.

<a name="forbidding-functions"></a>
#### Forbidding Functions

Pest's `security` preset reads your whole project again in order to find calls to insecure functions. Since Ratify has already read it, you may use the `ForbiddenFunctions` class instead, which takes a fraction of the time. The `ForbiddenFunctions::security` constant contains the functions of the preset:

```php
new ForbiddenFunctions(ForbiddenFunctions::security, 'Use a secure alternative.', 'security'),
```

You should then remove `arch()->preset()->security()` from your tests. Functions are matched as they are written, and language constructs such as `eval` may be listed as well. Unlike the preset, every use is reported instead of only the first. In addition, `@pest-arch-ignore-line` comments have no effect, so you should use an `Exempt` instead:

```php
new Exempt('app/Support/Checksum.php', from: 'security', because: 'The checksum is not a secret.'),
```

<a name="pint"></a>
### Pint

Since Pint is only able to read a `pint.json` file, the `Pint` plugin writes this file for you:

```php
new Pint('laravel'),
```

You may use the `skipping` argument to specify any paths that Pint should ignore, and the `PintRule` class to configure one of Pint's rules:

```php
new Pint('laravel', skipping: ['app/Generated']),

new PintRule('ordered_imports', ['sort_algorithm' => 'length']),
```

> [!WARNING]
> Your `pint.json` file is overwritten whenever you run `vendor/bin/ratify`. You should run this command each time your definition changes, and run `vendor/bin/ratify --test` in your continuous integration pipeline to ensure that the file is up to date.

<a name="which-tool-checks-what"></a>
### Which Tool Checks What

Each expectation in your `ClassesIn` and `EveryClass` rules must be checked by a tool. The `PestArch` plugin checks every expectation other than `HaveParameterAttributes` and `OrderParametersBy`, which are checked by the `Rector` plugin. Therefore, rules that rely on these expectations, such as the [recipe for raw input](#recipe-raw-input), require the `Rector` plugin.

Rector checks these expectations by failing its dry run when it would change a file. For this reason, it will refuse one of them if the rule prohibits automatic fixes:

```shell
vendor/bin/rector process --dry-run
```

Rector is also able to fix the `BeFinal`, `BeReadonly`, `UseTraits`, and `HaveAttributes` expectations. However, these expectations must still be checked by another tool, such as Pest.

> [!NOTE]
> The `PhpStan` plugin checks the rules that are provided by plugins. It does not check the expectations of a `ClassesIn` or `EveryClass`.

<a name="preparing-your-project"></a>
## Preparing Your Project

<a name="places"></a>
### Places

Wherever a plugin asks where something is, you may give a namespace, a class, or a path from the root, such as `routes/`. In each of these, `*` is one segment or part of one, and `<Name>` is a segment that must be the same each time it appears. A case of one of your own enums stands for its value, so your [`Layer` enum](#defining-layers) may be used anywhere a place is taken:

```php
new ForbiddenType([Model::class], instead: 'Take the key.', name: 'modelParameter', in: [Layer::actions, 'App\Http\<Area>\Controllers']),
```

A place that does not exist is [reported](#checking-the-definition), since a rule about it would never report anything. If a place or class may be missing, such as a class of a package that is not installed, you may list it in the `mayMatchNothing` argument.

<a name="selectors"></a>
### Selectors

Some plugins are interested in what a class is instead of where it is located. These plugins accept Ratify's selectors, which you may assign to variables of your `ratify.php` file and share between plugins:

```php
$data = new UsingTrait(DataModel::class);
$pure = new AnyOf($data, new In(Layer::values, Layer::rules));
```

If your DataModels extend a base class, you may use `new AnyOf(new Extending(Record::class), new Named(Record::class))`. The code of the trait or base class itself is not selected, so list it in a plugin's `except` argument if a rule should not check it.

<a name="calls"></a>
### Calls

The plugins that are about calls accept them in a `calls` argument, which always has the same form:

```php
[
    'validator',                                   // a function
    'inertia' => 1,                                // a function, and the position of its argument
    Log::class => ['*' => 1, '!debug'],            // methods of a class, interface, or trait
    'App\Http\Requests' => ['from', '__construct'], // methods of any class in a place
]
```

- `*` is every method except `new`, which is written `__construct`. `with*` is every method that begins that way.
- A method that is only named when the code runs, as in `$Model->{$name}()`, is `{dynamic}`, which `*` includes.
- `!name` excludes a method, no matter which key lists it.
- In a chain of calls, only the first one that is reported is reported.
- A position may also be `'values'`, which is what a written array holds, as in `session([$key => $value])`, or `[1, 'values']`, which is that array's values or else the argument at position 1.

<a name="general-purpose-rules"></a>
## General Purpose Rules

The following plugins name no framework. Those that take a name may be registered as many times as you like. The name is used by the error's identifier and by [exemptions](#exempting-code).

> [!NOTE]
> The docblock of each plugin's constructor describes all of its arguments. If an argument would silently cause a rule to report less, such as a misspelled option, the argument will be refused.

<a name="class-name-string"></a>
#### ClassNameString

A string literal that names an existing class, interface, trait or enum is written as `Foo::class` instead, so that a rename reaches it and a misspelling is a missing class:

```php
new ClassNameString(name: 'classNameStrings', in: [Layer::app, 'tests']),
```

The name must be qualified, with at least one `\`. A single word and a namespace alone are not reported.

<a name="case-attributes"></a>
#### CaseAttributes

Every case of an enum in these places carries one of the attributes that say what it is. An enum carrying one of the `unless` attributes exempts all its cases:

```php
new CaseAttributes(
    attributes: [ArbitraryProperty::class, Composed::class, Derived::class, Column::class],
    name: 'caseAttributes',
    in: [Layer::sources],
    unless: [ConfigKeys::class],
),
```

<a name="const-keys"></a>
#### ConstKeys

A class constant whose string value is its own name, such as `const type = 'type'`, is a key written as a constant. Declare it as a case of an enum instead:

```php
new ConstKeys(name: 'constKeys', in: [Layer::app], except: [Layer::sources]),
```

<a name="forbidden-array-key"></a>
#### ForbiddenArrayKey

String literals are not written as array keys in array access, in arrays given to builders, or in returned arrays. Name the key with an expression, such as a case of an enum:

```php
new ForbiddenArrayKey(
    in: [Layer::app],
    name: 'sourceKeys',
    builders: ['from' => 0],
    instead: 'Write the key as a case of Source, as Source::key->value.',
),
```

`builders` maps call names to the position of their array argument (`[]` disables builder checks). `returns` and `access` turn off returned-array and `$array['key']` checks.

<a name="forbidden-call"></a>
#### ForbiddenCall

These [calls](#calls) are not made, or not here:

```php
new ForbiddenCall([Request::class => ['get']], instead: 'Take a request model.', name: 'input'),

new ForbiddenCall([Request::class => ['cookie']], instead: 'Take the visit.', name: 'cookies', except: ['App\Http\Middleware'], minArguments: 1),
```

<a name="every-argument"></a>
#### EveryArgument

What these calls are given is of a certain kind:

```php
new EveryArgument([Log::class => ['channel' => 0]], must: new BeCaseOf([LogChannel::class]), instead: 'Name the channel with a case of LogChannel.', name: 'logChannel'),
```

The `must` argument accepts one of the following, or a list of which any one will do:

`BeValueOf` is the strict value-only counterpart to `BeCaseOf`: `BeCaseOf` also accepts `Enum::case` and text beginning with a case value, while `BeValueOf` accepts only the value. Both string and integer backed enums are accepted.

<div class="overflow-auto">

| Argument                                 | Accepts                                                                    |
| ---------------------------------------- | -------------------------------------------------------------------------- |
| `NotBeText(enums, matching)`             | Anything but a written text. A variable passes. A text of a case is rewritten. |
| `BeCaseOf(enums, whole)`                 | A case of an enum. A variable does not pass.                               |
| `BeValueOf(enums)` | `Enum::case->value`, or `->value` of a variable of one of the enums. A literal or another enum's value does not pass; a unique matching literal is rewritten. |
| `BeFrom(places, attribute, through)`     | An object of a class from a place, or what is read from one.               |
| `BeResultOf(calls)`                      | What one of these calls returns.                                           |
| `BeWrittenAs(nodes)`                     | An expression of this form, such as an array or a closure.                 |
| `BeClassName(from, orMethod)`            | `Foo::class`, or `[Foo::class, 'method']`.                                 |
| `BeOfType(types)`                        | A value of a built-in type, such as `scalar`.                              |
| `BeStructuredArray(keys, values, nonEmpty, required)` | A structured array whose keys are values of `keys` enum and whose fixed string values are values of the `values` enum or enums. Nested arrays are checked; dynamic values pass; empty is refused unless `nonEmpty: false`. `required` lists cases of `keys` that the outer array must have as keys; a nested array does not need them. |

</div>

If you need something else, you may implement the `Argument` interface, or `Checked` if it names classes that have to exist. A call without the argument passes, unless you set `required` to `true`. For calls that give the argument by name, list its names in `parameters`.

<a name="expectation-argument"></a>
#### ExpectationArgument

The arguments of mock expectations, as in `$logger->shouldReceive('info')->with('message', $context)`, are of a kind. It takes the same `must` arguments as [`EveryArgument`](#every-argument):

```php
new ExpectationArgument(
    must: new BeStructuredArray(LogKey::class, [LogValue::class]),
    instead: 'Use LogKey and LogValue cases for log context keys and fixed values in tests.',
    name: 'logTestContexts',
    in: ['tests'],
    position: 'last',
    minArguments: 2,
),
```

`expectations` lists the expectation methods (default `shouldReceive` and `shouldHaveReceived`), `with` names the terminal method (default `with`), `position` is an index, `last`, or `null` for every argument, and `parameters` names a positional argument given by name.

<a name="one-call"></a>
#### OneCall

Each class in these places makes one of these calls, once, and not in a loop, closure, or constructor. What is called on the result of such a call belongs to the same operation, so `Order::query()->whereKey($id)->delete()` is one call:

```php
new OneCall(Laravel::cache, instead: 'Make one call to the cache.', name: 'cacheQuery', in: ['App\Storage\Cache']),
```

<a name="pure"></a>
#### Pure

The selected classes use only what is known to be pure. Any other class is reported, so a new dependency is noticed:

```php
new Pure($pure, except: [DataModel::class], mayUse: [...Pure::pure, ...Laravel::pure, Money::class]),
```

The `mayUse` argument lists the classes, places, and functions of packages that may be used. The `mustNotUse` argument lists, as [calls](#calls), what is reported after all, where the key `*` is any class. To add to `Pure::impure`, merge with `array_merge_recursive`. A `Pure` may be named, so a definition may hold several, each checking its own classes.

<a name="forbidden-class"></a>
#### ForbiddenClass

These classes and namespaces are not named here:

```php
new ForbiddenClass(['Illuminate\Support\Facades\DB', 'DB'], instead: 'Use Eloquent.', name: 'dbFacade'),
```

<a name="forbidden-syntax"></a>
#### ForbiddenSyntax

These syntax nodes are not written here:

```php
new ForbiddenSyntax([Match_::class], instead: 'Name the decision.', name: 'match'),
```

`ForbiddenSyntax::logic` contains the nodes of code that decides, calculates, or defers.

<a name="forbidden-comment"></a>
#### ForbiddenComment

These comments are not written here:

```php
new ForbiddenComment('/\bTODO\b/', instead: 'Remove the to-do marker.', name: 'todo'),

new ForbiddenComment('/\/\*\*[\s*]*[^@\s*\/]/', instead: 'Write the description as #[Documentation(\'...\')] on the attribute, not in a docblock.', name: 'attributeDescription', declaring: new HavingAttribute(Attribute::class)),
```

The `declaring` argument of any of the three takes a selector, and the rule applies in a namespace that declares a class it selects.

<a name="forbidden-string"></a>
#### ForbiddenString

These strings are not written as literals:

```php
new ForbiddenString(['pending_order', '/checkout'], instead: 'Use a case of SessionKey.', name: 'forbiddenString'),
```

The strings are matched exactly, as keys or values, in every string literal that PHPStan reads. A string that is only defined somewhere, such as the value of an enum case, is included unless its file or folder is left out with `except`.

<a name="forbidden-type"></a>
#### ForbiddenType

A declaration does not use these types. Parameters and properties are checked by default, and `targets` may also include `return` and `constant`. The `namesMatching` argument limits the rule to certain names:

```php
new ForbiddenType([Model::class], instead: 'Return its DataModel.', name: 'modelReturnType', targets: ['return']),

new ForbiddenType(['string'], instead: 'Take a value.', name: 'stringBucket', namesMatching: '/^bucket(name)?$/i'),
```

<a name="allowed-type"></a>
#### AllowedType

The parameters and return values of methods use only these types. Types from docblocks are included, and `null` is always allowed:

```php
new AllowedType(['bool', $data], instead: 'Return a DataModel.', name: 'readReturns', in: ['App\Storage\Read'], targets: ['return'], lists: true),
```

The `types` argument accepts `scalar`, `bool`, `int`, `float`, `string`, `null`, and `void`, each of which may end with `[]` to allow a list of them, or a selector for the classes that will do. The `lists` argument allows a list of each selected class. Constructors are not checked unless you change `methods`.

<a name="forbidden-operation"></a>
#### ForbiddenOperation

These operators are not applied to something of this name. The `operand` argument may be `literal`, so that only a written number is reported:

```php
new ForbiddenOperation(['+', '-'], namesMatching: '/^revision$/i', instead: 'Use RevisionValue.', name: 'revision', except: [RevisionValue::class], operand: 'literal'),

new ForbiddenOperation(['==', '===', '!=', '!=='], namesMatching: '/token$/i', instead: 'Use hash_equals().', name: 'timing'),
```

<a name="forbidden-decision"></a>
#### ForbiddenDecision

A condition here is an answer, not a calculation. Working it out belongs to a class that decides:

```php
new ForbiddenDecision(in: [Layer::actions, Layer::controllers], branching: Laravel::branching, computing: [...ForbiddenDecision::computing, ...Laravel::computing]),
```

The `asking` argument lists functions that only ask, such as `is_null`. The rule may be named, so a definition may hold several.

<a name="enum-branch"></a>
#### EnumBranch

A method does not choose by the cases of an enum. By default, two or more cases of one enum compared in a method are a lookup, and so is one case in a method of the enum itself. Each case carries its answer, as an attribute, and the method reads it from there:

```php
new EnumBranch(name: 'enumBranch', in: [Layer::app]),
```

A value read from a case, such as `Status::open->value`, is that case. Only `===` and `!==` are read, so `==`, `match` and `in_array()` are not seen. The `maxCases` argument allows a method to compare that many cases of one enum, and `instead` replaces the advice that ends each message.

<a name="known-keys"></a>
#### KnownKeys

When a class is built from an array, a key that none of its properties is read from is often ignored without an error. This plugin reports these keys:

```php
new KnownKeys($data, name: 'sourceKey', attribute: Source::class, attributeProperty: 'source'),
```

The `builders` argument lists what builds such a class, with the position of the array, and is `['from' => 0]` by default. If only the attribute may name a key, set `orPropertyName` to `false`.

<a name="replace-func-call"></a>
#### ReplaceFuncCall

This plugin does not report anything. It instructs Rector to replace calls to a function with calls to a static method:

```php
new ReplaceFuncCall([
    new Replacement('json_encode', Json::class, 'encode', pass: ['value']),
]),
```

The optional `where` argument gives the literal values that parameters must have for a call to be replaced.

<a name="laravel-rules"></a>
## Laravel Rules

These plugins are in the `Zerotoprod\RatifyPlugins\Laravel` namespace. The `Laravel\Calls` class lists the calls through which Laravel reaches outside, such as `http`, `database`, `filesystem`, `queue`, `redis`, `mail`, `events`, `cache`, `session`, `sessionWrites`, and `inertiaSessionWrites`, for use in your [recipes](#recipes). The functions of PHP are in `Zerotoprod\RatifyPlugins\Calls`: `files`, `processes`, `clock`, and `random`.

> [!NOTE]
> In the examples below, `Laravel` and `Calls` are imported with `use Zerotoprod\RatifyPlugins\Laravel\Calls as Laravel;` and `use Zerotoprod\RatifyPlugins\Calls;`. If your project does not have all of the `illuminate` packages, list the classes that are missing in `mayMatchNothing`.

<a name="branch-log"></a>
#### BranchLog

Every branch of an `if`, `elseif` or `else` starts with a log, so the trace shows which way the code went. By default the Laravel `logger()` helper, the `Log` facade, and the level methods (`emergency`, `alert`, `critical`, `error`, `warning`, `notice`, `info`, `debug`, `log`) count:

```php
new BranchLog(in: [Layer::actions, Layer::controllers, Layer::middleware]),

new BranchLog(
    in: [Layer::actions],
    calls: ['logger' => null, Log::class => ['info'], 'App\Actions' => ['Log*Action']],
),
```

`calls` takes the standard [calls](#calls) format and replaces the defaults.

<a name="forbidden-column-string"></a>
#### ForbiddenColumnString

Columns are named using the enum of their table instead of a string:

```php
new ForbiddenColumnString(['app/Columns/*.php'], attribute: Table::class),
```

<a name="loaded-relation"></a>
#### LoadedRelation

A relation is not read as a property, as in `$Order->items`, which queries the database when it was not already loaded:

```php
new LoadedRelation(except: ['App\Storage']),
```

<a name="routes"></a>
#### Routes

Every path is the case of an enum, whether it is being registered, requested, or matched, and a route is registered with one and a controller. Each enum is accompanied by the name of its method that returns the path to request, or `null`:

```php
new Routes(enums: [Web::class => 'uri', Api::class => null], controllers: [Layer::controllers]),
```

Only invokable controllers are permitted, unless you set `methods` or `closures` to `true`.

<a name="responses"></a>
#### Responses

The body of a response is a model, and its headers come from it:

```php
new Responses(in: [Layer::controllers, 'routes/'], models: [Layer::responses]),
```

The body of `json()` and of `new JsonResponse` is checked everywhere. Set `headers` to `false` to allow written headers.

<a name="recipes"></a>
## Recipes

Many rules depend on the shape of your project. Instead of a plugin, each of these is a block that you may paste into your `ratify.php` file and change. They use the following variables:

```php
$data = new UsingTrait(DataModel::class);
$queries = [Layer::models, Layer::databaseRead, Layer::databaseWrite];
$calls = ['App\Integrations\<System>\Read', 'App\Integrations\<System>\Write'];
$values = new AnyOf($data, new In(Layer::values), new OfKind(Kind::Enum));
```

A recipe that you have pasted does not improve when this package does. The constants limit this, since they are kept up to date.

<a name="recipe-outside"></a>
#### What Leads Outside Is Used In One Place

```php
new ForbiddenCall(Laravel::database, instead: 'Ask a query.', name: 'query', in: [Layer::app], except: $queries),
new ForbiddenCall([ConnectionInterface::class => ['transaction'], DB::class => ['transaction']], instead: 'Use a transaction class.', name: 'transaction', in: [Layer::app], except: [Layer::transactions, ...$queries]),
new ForbiddenCall([...Laravel::http, 'App\Integrations\<System>\<System>Client' => ['*', '__construct']], instead: 'Send a call.', name: 'http', in: [Layer::app], except: [Layer::integrations]),
new ForbiddenCall([
    ...Calls::files, ...Calls::processes,
    ...Laravel::filesystem, ...Laravel::queue, ...Laravel::redis, ...Laravel::mail, ...Laravel::events,
    'App\Integrations\<System>\Read' => ['*', '__construct'],
    'App\Integrations\<System>\Write' => ['*', '__construct'],
], instead: 'Do it in an action.', name: 'outside', in: [Layer::app], except: [Layer::actions, ...$queries]),
new LoadedRelation(in: [Layer::app], except: $queries),
```

<a name="recipe-sensitive-data"></a>
#### Sensitive Data

```php
new ForbiddenCall(['App\Values' => ['reveal'], SensitiveParameterValue::class => ['getValue']], instead: 'Pass the value on.', name: 'reveal', except: [Layer::values, Layer::integrations, Layer::casts]),
new ForbiddenType(['string'], instead: 'Take a value.', name: 'sensitiveString', in: [Layer::app], except: [Layer::values, Layer::responses], namesMatching: '/(?:token|secret|password)$/i'),
new EveryClass(new In(Layer::responses), must: [new NotUse([CredentialValue::class])], because: 'A secret is never given to the browser.', name: 'secretsNotSent'),
```

If one value may be opened elsewhere, add `PhoneValue::class => ['!*']` to the first entry, and give it an entry of its own.

<a name="recipe-raw-input"></a>
#### Raw Input Is Read In One Place

```php
new ForbiddenCall([
    Request::class => ['*', '!header', ...Laravel::requestMetadata],
    RequestFacade::class => ['*', '!header', ...Laravel::requestMetadata],
    ParameterBag::class => ['*'],
    HeaderBag::class => ['*'],
    ResponseHeaderBag::class => ['!*'], // it extends HeaderBag
], instead: 'Take the request model.', name: 'rawInput', except: [FromRequest::class]),
new ForbiddenCall([Request::class => ['header'], RequestFacade::class => ['header']], instead: 'Build a header model from $Request->header().', name: 'namedHeader', except: [FromRequest::class], minArguments: 1),
new ForbiddenCall(['App\Http\Requests' => ['from', '__construct']], instead: 'Take it as a parameter.', name: 'requestModel', except: [FromRequest::class, Layer::requests]),
new ForbiddenCall(['validator', Validator::class => ['*'], Factory::class => ['*']], instead: 'Validate in the request model.', name: 'validator', except: [FromRequest::class], minArguments: 1),
new ForbiddenClass([FormRequest::class], instead: 'Take the request model.', name: 'formRequests', in: [Layer::app]),
new EveryClass(new AllOf(new In(Layer::controllers), new OfKind(Kind::Class_)), must: [new HaveParameterAttributes(['App\Http\Requests' => FromRequest::class])], because: 'A request model is injected.', name: 'requests', mayMatchNothing: true),
```

The last entry is checked by the [`Rector`](#rector) plugin.

<a name="recipe-models"></a>
#### A Response Is Built In One Way

```php
new ForbiddenCall(['App\Http\Responses' => ['__construct']], instead: 'Use from().', name: 'response', except: [Layer::responses]),
new EveryArgument(['App\Http\Responses' => ['from' => 0]], must: new BeWrittenAs([Array_::class]), instead: 'Write the array here.', name: 'responseArray', except: [Layer::responses]),
```

<a name="recipe-page-props"></a>
#### The Props Of A Page Have A Shape

```php
new EveryArgument(['inertia' => 1, Inertia::class => ['render' => 1], ResponseFactory::class => ['render' => 1]], must: new BeFrom([Layer::props], attribute: Page::class, through: ['toArray']), instead: 'Pass a props model.', name: 'pageProps', parameters: ['props']),
```

<a name="recipe-outside-system"></a>
#### A Call To An Outside System

```php
new OneCall(['App\Integrations\<System>\<System>Client' => ['*', '!messageUrl']], instead: 'Send one request.', name: 'apiCall', in: $calls),
new AllowedType(['scalar', $values], instead: 'Take values and DataModels.', name: 'apiCallTakes', in: $calls, targets: ['parameter']),
new AllowedType(['scalar', new AnyOf($data, new Named(StreamInterface::class))], instead: 'Return a DataModel.', name: 'apiCallReturns', in: $calls, targets: ['return'], lists: true),
new ForbiddenCall(['App\Integrations\<System>\<System>Client' => ['__construct']], instead: 'Take the client in the constructor.', name: 'newClient', in: $calls),
new ClassesIn(['App\Integrations\<System>\Read', 'App\Integrations\<System>\Write'], must: [
    new HaveNoPublicMethodsBesides('__construct', '__invoke'),
    new UseOnly(['App\Integrations\<System>\<System>Client', 'App\Integrations\<System>\DataModels', 'App\Values', StreamInterface::class]),
]),
```

`!messageUrl` excludes a method of the client that sends nothing.

<a name="recipe-stores"></a>
#### A Store Is Reached By A Query, And Each Makes One Call

Register one block for each store. This one is for the cache:

```php
new ForbiddenCall(Laravel::cache, instead: 'Ask a query.', name: 'cache', in: [Layer::app], except: [Layer::cacheRead, Layer::cacheWrite]),
new OneCall(Laravel::cache, instead: 'Make one call to the cache.', name: 'cacheQuery', in: [Layer::cacheRead, Layer::cacheWrite]),
new ForbiddenCall([Cache::class => ['*', '!get', '!has', '!missing', '!many'], Repository::class => ['*', '!get', '!has', '!missing', '!many']], instead: 'A read changes nothing.', name: 'cacheReadWrites', in: [Layer::cacheRead]),
new ForbiddenCall([Cache::class => ['store', 'driver', 'tags', 'lock'], CacheFactory::class => ['store']], instead: 'Use the default store.', name: 'cacheStores', in: [Layer::cacheRead, Layer::cacheWrite]),
new ForbiddenSyntax(ForbiddenSyntax::logic, instead: 'Decide elsewhere.', name: 'cacheLogic', in: [Layer::cacheRead, Layer::cacheWrite]),
new EveryArgument([Cache::class => ['*' => 0], Repository::class => ['*' => 0]], must: new BeCaseOf([CacheKey::class]), instead: 'Use a case of CacheKey.', name: 'cacheKey', in: [Layer::cacheRead, Layer::cacheWrite], parameters: ['key', 'keys', 'values'], required: true),
new AllowedType(['scalar', 'scalar[]', $values], instead: 'Take values and DataModels.', name: 'cacheTakes', in: [Layer::cacheRead, Layer::cacheWrite], targets: ['parameter'], lists: true),
new AllowedType(['bool', $data], instead: 'Return a DataModel.', name: 'cacheReads', in: [Layer::cacheRead], targets: ['return'], lists: true),
new AllowedType(['bool'], instead: 'Return a bool, and fail by throwing.', name: 'cacheWrites', in: [Layer::cacheWrite], targets: ['return']),
new EveryClass(new In(Layer::cacheRead, Layer::cacheWrite), must: [new HaveNoPublicMethodsBesides('__construct', '__invoke')], because: 'A query does one thing.', name: 'cacheQueries', mayMatchNothing: true),
```

For the session, use `Laravel::session`, and also report `Laravel::sessionWrites` outside of its queries. When listing both in one argument, merge them with `array_merge_recursive`, since both have entries for a request. Its keys take two entries, since `session()` takes no key:

```php
new EveryArgument([Session::class => ['get' => 0, 'put' => 0, 'pull' => 0, 'push' => 0, 'has' => 0, 'forget' => 0, 'flash' => 0]], must: new BeCaseOf([SessionKey::class]), instead: 'Use a case of SessionKey.', name: 'sessionKey', parameters: ['key', 'keys'], required: true),
new EveryArgument(['session' => 0], must: new BeCaseOf([SessionKey::class]), instead: 'Use a case of SessionKey.', name: 'sessionFunctionKey'),
```

For the database, `Laravel::database` replaces the list of calls, and the `query` entry [above](#recipe-outside) already reports it elsewhere. Report the methods that write, such as `save`, `update`, and `delete`, in your read folder.

<a name="recipe-configuration"></a>
#### Configuration Is Injected

```php
new ForbiddenClass([Config::class, 'Config', 'Illuminate\Config', 'Illuminate\Contracts\Config', 'Illuminate\Container\Attributes\Config'], instead: 'Inject it.', name: 'config', except: ['App\Providers']),
new ForbiddenCall(['config', 'env'], instead: 'Inject it.', name: 'configCall', except: ['App\Providers']),
new EveryArgument([
    'app' => 0, 'resolve' => 0,
    Container::class => ['make' => 0, 'makeWith' => 0, 'get' => 0],
    App::class => ['make' => 0, 'makeWith' => 0, 'get' => 0],
], must: new NotBeText(matching: '/^config$/'), instead: 'Inject it.', name: 'configService', except: ['App\Providers'], parameters: ['abstract', 'name', 'id']),
new ForbiddenText(Laravel::configInText, 'Inject it.', 'configInViews', ['resources/views']),
```

<a name="recipe-debugging"></a>
#### Nothing Is Left From Debugging

```php
new ForbiddenCall(['dd', 'ddd', 'dump', 'ray', 'var_dump'], instead: 'Remove it.', name: 'debugging'),
new ForbiddenSyntax([Exit_::class], instead: 'Throw instead.', name: 'exit'),
new RectorRule(RemoveFuncCallRector::class, ['dd', 'dump', 'ray', 'var_dump']),
```

PHPStan does not check code that it knows is never reached, such as a call that follows `dd()`.

<a name="recipe-data-models"></a>
#### Data Models

```php
new EveryClass(new In(Layer::dataModels), must: [new BeOfKind(Kind::Class_)], because: 'A DataModel is a class.', name: 'dataModels.kind', mayMatchNothing: true),
new EveryClass(new AllOf(new In(Layer::dataModels), new OfKind(Kind::Class_)), must: [new BeFinal, new BeReadonly, new ExtendNothing, new UseTraits([DataModel::class])], because: 'A DataModel is a final readonly class that uses the trait.', name: 'dataModels', mayMatchNothing: true),
```

<a name="plugin-arguments"></a>
### Plugin Arguments

For convenience, the following table lists the arguments that are accepted by each plugin:

<div class="overflow-auto">

| Plugin | Arguments |
| --- | --- |
| `AllowedType` | `types`, `instead`, `name`, `in`, `except`, `mayMatchNothing`, `targets`, `lists`, `methods` |
| `ConstKeys` | `name`, `in`, `except`, `mayMatchNothing`, `identifier` |
| `EnumBranch` | `in`, `instead`, `name`, `except`, `mayMatchNothing`, `maxCases` |
| `EveryArgument` | `calls`, `must`, `instead`, `name`, `in`, `except`, `mayMatchNothing`, `parameters`, `required`, `identifier` |
| `ExpectationArgument` | `must`, `instead`, `name`, `in`, `except`, `mayMatchNothing`, `expectations`, `with`, `position`, `minArguments`, `parameters`, `identifier` |
| `ForbiddenArrayKey` | `in`, `instead`, `name`, `except`, `mayMatchNothing`, `builders`, `returns`, `access`, `identifier` |
| `ForbiddenCall` | `calls`, `instead`, `name`, `in`, `except`, `mayMatchNothing`, `minArguments`, `identifier` |
| `ForbiddenClass` | `classes`, `instead`, `name`, `in`, `except`, `mayMatchNothing`, `declaring`, `identifier` |
| `ForbiddenComment` | `matching`, `instead`, `name`, `in`, `except`, `mayMatchNothing`, `declaring`, `identifier` |
| `ForbiddenDecision` | `in`, `instead`, `name`, `except`, `mayMatchNothing`, `asking`, `branching`, `computing` |
| `ForbiddenString` | `strings`, `instead`, `name`, `in`, `except`, `mayMatchNothing`, `identifier` |
| `ForbiddenOperation` | `operators`, `namesMatching`, `instead`, `name`, `in`, `except`, `mayMatchNothing`, `operand` |
| `ForbiddenSyntax` | `nodes`, `instead`, `name`, `in`, `except`, `mayMatchNothing`, `declaring`, `identifier` |
| `ForbiddenType` | `types`, `instead`, `name`, `in`, `except`, `mayMatchNothing`, `targets`, `namesMatching` |
| `KnownKeys` | `of`, `instead`, `name`, `in`, `except`, `mayMatchNothing`, `builders`, `attribute`, `attributeProperty`, `orPropertyName`, `allowDynamic` |
| `OneCall` | `calls`, `instead`, `name`, `in`, `except`, `mayMatchNothing` |
| `Pure` | `of`, `instead`, `name`, `in`, `except`, `mayMatchNothing`, `mayUse`, `mustNotUse` |
| `ReplaceFuncCall` | `replacements` |
| `Laravel\ForbiddenColumnString` | `paths`, `instead`, `name`, `attribute`, `ignoredColumns` |
| `Laravel\LoadedRelation` | `instead`, `name`, `in`, `except`, `mayMatchNothing` |
| `Laravel\Responses` | `in`, `models`, `mayMatchNothing`, `headers` |
| `Laravel\Routes` | `enums`, `controllers`, `closures`, `methods`, `calls`, `patterns` |
| `PestArch` | None |
| `PhpStan` | `paths`, `level`, `skipping`, `identifierPrefix` |
| `Pint` | `preset`, `skipping` |
| `Rector` | `paths` |

</div>

<a name="exempting-code"></a>
## Exempting Code

Sometimes you may need to exempt part of your project from a rule. To accomplish this, you may use Ratify's `Exempt` class. When doing so, you must provide a reason:

```php
new Exempt('app/Legacy', from: ForbiddenDecisionRule::class, because: 'It is being replaced.'),
```

As you can see, a plugin's rule is exempted using the name of its rule class. If the plugin may be registered more than once, you should append the name that you gave it. You may also provide the identifier of any other PHPStan error:

```php
new Exempt('tests', from: [ForbiddenCommentRule::class.':todo', ForbiddenCallRule::class.':reveal', 'property.uninitializedReadonly'], because: 'Tests reveal what they check.'),
```

The expectations of a `ClassesIn` are exempted using the name of the expectation's class, while an `EveryClass` is exempted using its name.

> [!NOTE]
> PHPStan will report an exempted identifier that does not have any errors to ignore. If this is expected, you may set the exemption's `mayChangeNothing` argument to `true`.

The same applies to Pest. An exemption of `ForbiddenText` changes nothing when no file under it has the text, and an exemption of `ForbiddenFunctions` when the project uses none of its functions there. Such an exemption fails its test, unless it is marked `mayChangeNothing: true`. An `except` path of `ForbiddenText` has the same check, and cannot be marked.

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

        if ($Call === null || $Call->on !== null || ! $Call->is('sleep')) {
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

To register your rule, add a `PhpStanRule` to your `ratify.php` file. The `options` are passed to the constructor of your rule, while the `in` argument determines where the rule applies. Give it a `name` if a definition may hold it more than once or an exemption should name it:

```php
new PhpStanRule(NoSleepRule::class, ['seconds' => 1], name: 'noSleep', in: [Layer::actions]),
```

A case of an enum is passed to your rule as its value, such as `App\Actions`. A selector is passed to your rule as a `ClassMatcher`. A namespace or class is matched as Ratify matches it, whatever its case. `**` is refused, so write a name for each depth that you mean.

<a name="rule-dependencies"></a>
### Rule Dependencies

You may type-hint any of PHPStan's services in your rule's constructor, as well as the following classes. They will automatically be injected:

<div class="overflow-auto">

| Class          | Description                                                                    |
| -------------- | ------------------------------------------------------------------------------ |
| `Places`       | Determines whether a class or file is located in a given namespace or path.    |
| `Reflection`   | Determines whether a class is, or extends, another.                            |
| `ClassMatcher` | Asks a selector of a class, a type, or the code being checked. Given by an option. |

</div>

In addition, the `Call`, `CallList`, `Syntax`, and `EnumCases` classes provide a variety of helpful methods for inspecting a node.

<a name="public-api"></a>
### Public API

The following classes are considered to be public and may be safely used within your project:

- The plugins and tools, including their constructors.
- The values that are read by a tool: `PhpStanRule`, `PhpStanService`, `RectorRule`, `RectorSet`, `PintRule`, `ArchTest`, `ForbiddenText`, and `ForbiddenFunctions`.
- What `EveryArgument` is given: `Argument`, `Checked` and the classes that implement it, and `Replacement`.
- The lists of calls: `Calls` and `Laravel\Calls`.
- The classes that are used to write rules: `NodeCheck`, `FileCheck`, `Finding`, `Call`, `CallList`, `Matched`, `Syntax`, `Places`, `Place`, `Reflection`, `ClassMatcher`, `EnumCases`, `BuiltIn`, and `ImportsClasses`.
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

<a name="upgrading-from-4x"></a>
### Upgrading From 4.x

Every rule takes its arguments in one order, which reads as a sentence:

> **subject**, [**must**], **instead**, **name**, **in**, **except**, **mayMatchNothing**, then the rule's own options

Only the subject is given by position. Everything else is named. Classes and arguments whose names did not fit that sentence were renamed. There is no compatibility layer.

**Classes.** Rename each of the following:

<div class="overflow-auto">

| Before | After | Why |
| --- | --- | --- |
| `CallArgument` | [`EveryArgument`](#every-argument) | Reads like `EveryClass(..., must: ...)` |
| `ForbiddenCode` with `classes` | [`ForbiddenClass`](#forbidden-class) | One required subject each |
| `ForbiddenCode` with `nodes` | [`ForbiddenSyntax`](#forbidden-syntax) | One required subject each |
| `ForbiddenCode` with `comments` | [`ForbiddenComment`](#forbidden-comment) | One required subject each |
| `InlineDecision` | [`ForbiddenDecision`](#forbidden-decision) | It is what may not be |
| `Laravel\ColumnString` | [`Laravel\ForbiddenColumnString`](#forbidden-column-string) | It is what may not be |

</div>

Each rule class was renamed with its plugin, such as `EveryArgumentRule`. `ForbiddenCodeRule` became one rule class for each of the three plugins.

**Arguments.**

<div class="overflow-auto">

| Where | Before | After |
| --- | --- | --- |
| Every plugin that has it | `message`, `tip` | `instead` |
| `AllowedType` | `builtIn`, `classes` | `types`, one list of built-in names and selectors |
| `ForbiddenType`, `ForbiddenOperation` | `names` | `namesMatching` |
| `ForbiddenCode` | `comments` | `matching` of `ForbiddenComment` |
| `ForbiddenCode` | `of` | `declaring` |
| `ForbiddenText` | `pattern` | `matching` |
| `Pure` | `pure`, `impure` | `mayUse`, `mustNotUse` |
| `PhpStanRule` | `entry` | `name` |
| `PhpStan` | `excludePaths` | `skipping` |
| `Pint` | `exclude` | `skipping` |

</div>

**Constants.**

<div class="overflow-auto">

| Before | After |
| --- | --- |
| `ForbiddenCode::logic` | `ForbiddenSyntax::logic` |
| `InlineDecision::computing` | `ForbiddenDecision::computing` |

</div>

`Pure::pure` and `Pure::impure` keep their names.

`KnownKeys`, `ForbiddenDecision`, `Pure`, `LoadedRelation`, and `ForbiddenColumnString` now take an optional `name`. Without one, the identifier comes from the class, such as `app.forbiddenDecision`. With one, it is the name, such as `app.controllerDecisions`, so a definition may hold several.

**Exemptions.** Replace the rule classes of the renamed rules:

<div class="overflow-auto">

| Before | After |
| --- | --- |
| `CallArgumentRule::class` | `EveryArgumentRule::class` |
| `ForbiddenCodeRule::class.':name'` | The `Rule` of `ForbiddenClass`, `ForbiddenSyntax`, or `ForbiddenComment`, with `:name` |
| `InlineDecisionRule::class` | `ForbiddenDecisionRule::class` |
| `ColumnStringRule::class` | `ForbiddenColumnStringRule::class` |

</div>

An exemption from all of `ForbiddenCodeRule::class`, without a name, needs up to three entries.

**Default identifiers.** Rules without a name take their identifier from their class. PHPStan baselines and `@phpstan-ignore` comments have to follow:

<div class="overflow-auto">

| Before | After |
| --- | --- |
| `app.inlineDecision` | `app.forbiddenDecision` |
| `app.columnString` | `app.forbiddenColumnString` |

</div>

The identifiers of named rules do not change.

<a name="upgrading-from-3x"></a>
### Upgrading From 3.x

This release requires Ratify 4.0. Many plugins were replaced by more general ones, or by [recipes](#recipes), and the fixed layer names are gone.

**Places.** Layer names such as `'app'` are no longer known. Give a case of your enum, or a namespace. Remove the `layers` and `absentLayers` arguments of `PhpStan`, and any `LayerRole` and `ClassRole`. Instead of the `dataModel` role, pass a [selector](#selectors). `**` is refused, so write a name for each depth that you mean:

```php
// 3.x
new ForbiddenCall('query', calls: ['dd'], message: 'Remove it.', in: ['App\**\Read']),

// 4.x
new ForbiddenCall('query', calls: ['dd'], message: 'Remove it.', in: ['App\*\Read', 'App\*\*\Read']),
```

The settings that a tool reads itself, such as `excludePaths` of `PhpStan`, may still contain it. Ratify has its own [upgrade guide](https://github.com/zero-to-prod/ratify/blob/main/UPGRADING.md).

**Plugins.** Replace each of the following:

<div class="overflow-auto">

| Before | Now |
| --- | --- |
| `LiteralArgument`, `TypedArgument` | [`EveryArgument`](#every-argument) |
| `ArithmeticOnName` | [`ForbiddenOperation`](#forbidden-operation) |
| `SourceKey` | [`KnownKeys`](#known-keys) |
| `ImpureNoun` | [`Pure`](#pure) |
| `ApiCall` | [`OneCall`, `AllowedType`](#recipe-outside-system) |
| `Storage` | [A recipe for each store](#recipe-stores) |
| `AdapterOutsideAction` | [A recipe](#recipe-outside), and [`LoadedRelation`](#loaded-relation) |
| `ModelConstruction` | [A recipe](#recipe-models) |
| `Reveal`, `SensitiveData` | [A recipe](#recipe-sensitive-data) |
| `RequestsAreInjected`, `HeadersAreModels` | [A recipe](#recipe-raw-input) |
| `ConfigIsInjected` | [A recipe](#recipe-configuration) |
| `NoDebuggingCalls`, `ForbiddenFunctions` | [A recipe](#recipe-debugging) |
| `DataModels` | [A recipe](#recipe-data-models) |
| `ColumnString`, `Routes`, `Responses` | The same names in the `Laravel` namespace (`ColumnString` is now `ForbiddenColumnString`) |

</div>

**Arguments.** `ForbiddenCode` (now split into `ForbiddenClass`, `ForbiddenSyntax`, and `ForbiddenComment`) no longer takes `functions` (use `ForbiddenCall`) or `services` (use `EveryArgument`). `ForbiddenType` no longer takes `allowed`. `ForbiddenDecision` requires `in`, and its Laravel lists are now in `Laravel\Calls`. `ForbiddenColumnString` no longer takes `tableName`. `ForbiddenText` takes a list of folders. `ReplaceFuncCall` takes `Replacement` objects. Calls that were listed for `put([$key => $value])` now need the position `[1, 'values']`.

**What is no longer reported.** Automatic renaming of the variable that takes a model, arrays returned by controllers, a sensitive value opened by a dynamic method name, `$app['config']`, private helpers in a query or an outside call, and `Order::findOrFail()` in place of `Order::query()->findOrFail()`. Some errors are now on the line of the class.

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

- The `tests/Project` directory contains the project that the rules' fixtures are written for. Its `Recipes.php` file contains the recipes of this document, which the fixtures test.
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
