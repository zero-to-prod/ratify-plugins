# Upgrading from version 5.14 to 5.15

Version 5.15 checks the exemptions and `except:` paths of a `ForbiddenText` rule, and the exemptions of a `ForbiddenFunctions` rule. Before, one that changed nothing was silent. Now it fails the test of its rule, because it is usually left behind when the code it named has gone:

```php
// Version 5.14: no report, once nothing under resources/views/legacy has the text.
new Exempt('resources/views/legacy', from: 'noInlineScripts', because: 'It is being replaced.'),

// Version 5.15: noInlineScripts has an exemption or except that changes nothing.
// - The exemption of noInlineScripts in resources/views/legacy changes nothing: no file there has the text.
```

A `ForbiddenFunctions` exemption fails in the same way, and its message says that the project uses none of the functions there.

Fix it in one of these ways:

1. Remove the exemption, or the path in `except:`, if nothing under it is left.
2. Write the path that is there now, if it was renamed.
3. Set `mayChangeNothing: true` on the exemption, if nothing under its path may have the text or use the function. An `except:` path cannot be set this way. Remove it, or write the path that is there.

Version 5.15 also adds an `except:` argument to `ForbiddenText`, which names the files and folders that the rule is not about. It comes after `files`, so the arguments before it are unchanged. `ratify --test` now reports an `except:` path, or an `in:` folder, that is not there.
