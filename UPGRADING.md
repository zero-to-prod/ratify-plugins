# Upgrading from version 5.14 to 5.15

Version 5.15 checks the `except:` names of a rule, as it already checks the `in:` names. A name that is not there excludes nothing, so it is usually a leftover, such as a class that was renamed or removed. `ratify --test` reports it. The PHPStan configuration still builds.

```php
// Version 5.14: no report
new ForbiddenCall(['dump'], instead: 'Remove it.', name: 'debugging', except: ['App\Support\Debugging']),

// Version 5.15: ratify --test reports "missingFolder: There is no App\Support\Debugging, which ... is about."
```

Fix it in one of these ways:

1. Remove the name from `except:`, if nothing of it is left.
2. Write the name that is there now, if the class or folder was renamed.
3. Also list it in `mayMatchNothing:`, if it is meant to match nothing.

`ratify --test` also reports an `except:` name in a folder that PHPStan does not read, as `unchecked`, as it does for an `in:` name. Such a name excludes nothing that PHPStan checks. Remove it, or check the folder with PHPStan.
