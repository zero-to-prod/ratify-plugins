# Upgrading from version 5.17 to 5.18

Version 5.18 requires `zero-to-prod/ratify` `^5.7`, as 5.17 does. If your project is on `ratify` 5.6 or older, move `ratify` first.

This section covers the checks added in 5.15, 5.16 and 5.18, so a project on 5.14 or later can read it in one place.

## `except:` names of a PHPStan rule (5.15)

Version 5.15 checks the `except:` names of a rule, as it already checks the `in:` names. A name that is not there excludes nothing, so it is usually a leftover, such as a class that was renamed or removed. `ratify --test` reports it. The PHPStan configuration still builds, and a path in `except:` that is not there no longer stops the PHPStan run. Before 5.18, a missing path in `except:` stopped it with an error.

```php
// Version 5.14: no report
new ForbiddenCall(['dump'], instead: 'Remove it.', name: 'debugging', except: ['App\\Support\\Debugging']),

// Version 5.15: ratify --test reports "missingFolder: There is no App\Support\Debugging, which ... is about."
```

Fix it in one of these ways:

1. Remove the name from `except:`, if nothing of it is left.
2. Write the name that is there now, if the class or folder was renamed.
3. Also list it in `mayMatchNothing:`, if it is meant to match nothing.

`ratify --test` also reports an `except:` name in a folder that PHPStan does not read, as `unchecked`, as it does for an `in:` name. Such a name excludes nothing that PHPStan checks. Remove it, or check the folder with PHPStan.

## Exemptions and `except:` paths of a text rule (5.16)

Version 5.16 checks the exemptions and `except:` paths of a `ForbiddenText` rule, and the exemptions of a `ForbiddenFunctions` rule. Before, one that changed nothing was silent. Now it fails the test of its rule, because it is usually left behind when the code it named has gone:

```php
// Version 5.15: no report, once nothing under resources/views/legacy has the text.
new Exempt('resources/views/legacy', from: 'noInlineScripts', because: 'It is being replaced.'),

// Version 5.16: noInlineScripts has an exemption or except that changes nothing.
// - The exemption of noInlineScripts in resources/views/legacy changes nothing: no file there has the text.
```

A `ForbiddenFunctions` exemption fails in the same way, and its message says that the project uses none of the functions there.

Fix it in one of these ways:

1. Remove the exemption, or the path in `except:`, if nothing under it is left.
2. Write the path that is there now, if it was renamed.
3. Set `mayChangeNothing: true` on the exemption, if nothing under its path may have the text or use the function. An `except:` path cannot be set this way. Remove it, or write the path that is there.

Version 5.16 also adds an `except:` argument to `ForbiddenText`, which names the files and folders that the rule is not about. It comes after `files`, so the arguments before it are unchanged. `ratify --test` now reports an `except:` path, or an `in:` folder, that is not there.

## Exemptions and `except:` of a plugin rule (5.18)

Version 5.18 reports an exemption of a plugin rule, and an `except:` of one, that changes nothing. PHPStan reports each one as an ignored error that matches nothing, as it already does for an exemption of its own identifiers. Before, such an exemption or `except:` was silent. It is usually left behind when the code it named has gone, and the report names it.

```php
// Version 5.17: no report, once nothing in app/Legacy breaks the rule.
new Exempt('app/Legacy', from: ForbiddenCallRule::class.':strlen', because: 'It is being replaced.'),

// Version 5.18: Ignored error pattern app.exempt.strlen.app.Legacy was not matched in reported errors.
```

Fix it in one of these ways:

1. Remove the exemption, or the name in `except:`, if nothing of it is left.
2. Write the class or folder that is there now, if it was renamed.
3. Set `mayChangeNothing: true` on the exemption, if nothing in its place may break the rule. An `except:` name cannot be set this way. Remove it, or write the name that is there.

An exemption or `except:` that is used still suppresses the findings in its place, and `phpstan analyse --fix` does not change a file in that place.

Each exempted or excepted place has a tag, `exempt.<identifier>.<place>`, made of the identifier of the rule and the place. Each run of characters in the place that are not letters or digits becomes one dot, and dots at either end are dropped. The tag for the folder `app/Legacy` is `exempt.strlen.app.Legacy`, and the tag for the namespace `Acme\Legacy` is `exempt.strlen.Acme.Legacy`. The ignored error for it is `app.exempt.strlen.app.Legacy`, where `app` is the identifier prefix of PHPStan, which is the default.

Two different places can have one tag. For example, the namespace `Acme\Legacy_Ui` and the namespace `Acme\Legacy\Ui` both have the tag `exempt.strlen.Acme.Legacy.Ui`. The PHPStan configuration is then refused with an `InvalidArgumentException` that names both places and the tag. Give one of the rules another identifier, or write the places apart.
