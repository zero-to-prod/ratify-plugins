<?php

use Symfony\Component\Process\Process;
use Tests\Project;
use Zerotoprod\RatifyPlugins\Rector\Rector;

/**
 * Has Rector write the shapes in a project of its own.
 *
 * @param  string  $shapes  PHP for them, as entries of `define`
 * @param  array<string, string>  $declarations  what each file declares, by its path below `src/`, without `.php`
 * @return array<string, string> the same, as Rector left it, on one line and without imports
 */
function written(string $shapes, array $declarations): array
{
    $root = (string) realpath(sys_get_temp_dir()).'/written-'.bin2hex(random_bytes(8));
    // Reflection has to find what is planted, to say whether a class may be readonly.
    $namespace = 'Acme\Written';

    foreach ($declarations as $path => $declaration) {
        $file = "$root/src/$path.php";
        is_dir(dirname($file)) || mkdir(dirname($file), recursive: true);
        file_put_contents($file, "<?php\n\nnamespace $namespace\\".str_replace('/', '\\', dirname($path)).";\n\n$declaration\n");
    }

    file_put_contents("$root/rector.php", sprintf(
        "<?php\nuse Zerotoprod\\Ratify as R;\nuse Zerotoprod\\Ratify\\Expectations as E;\nspl_autoload_register(function (\$class) { if (str_starts_with(\$class, 'Acme\\\\Written\\\\')) { require %s.'/src/'.str_replace('\\\\', '/', substr(\$class, 13)).'.php'; } });\n"
            ."\$checker = new R\\ExternalTool('checker', checks: [E\\BeFinal::class, E\\BeReadonly::class, E\\UseTraits::class, E\\HaveAttributes::class], in: ['src']);\n"
            ."\$Ratify = new R\\Ratify(%1\$s, [\$checker, new %s(['src']), %s], ['Acme\\\\Written' => 'src']);\n"
            .'return $Ratify->tool(%2$s::class)->configure($Ratify)->withoutParallel()->withCache(%1$s.\'/cache\');',
        var_export($root, true),
        '\\'.Rector::class,
        $shapes,
    ));

    try {
        new Process([PHP_BINARY, 'vendor/bin/rector', 'process', "--config=$root/rector.php", '--no-progress-bar'], Project::root(), timeout: 120)->mustRun();
        $written = [];

        foreach (array_keys($declarations) as $path) {
            $code = (string) file_get_contents("$root/src/$path.php");
            $code = (string) preg_replace('/^(<\?php|namespace .*;|use [\w\\\\]+;)$/m', '', $code);
            $written[$path] = trim((string) preg_replace('/\s+/', ' ', $code));
        }
    } finally {
        new Process(['rm', '-rf', $root])->run();
    }

    return $written;
}

it('writes each expectation that it can, and leaves what is excepted or not to be fixed', function () {
    $support = 'Acme\\Written\\Support';

    $written = written(<<<PHP
        new R\\ClassesIn('Acme\\Written\\Finals', must: new E\\BeFinal),
        new R\\ClassesIn('Acme\\Written\\Readonlys', must: new E\\BeReadonly),
        new R\\ClassesIn('Acme\\Written\\Traited', must: new E\\UseTraits('$support\\Helps')),
        new R\\ClassesIn('Acme\\Written\\Marked', must: new E\\HaveAttributes('$support\\Mark')),
        new R\\ClassesIn('Acme\\Written\\Injected', must: new E\\HaveParameterAttributes(['$support' => '$support\\Mark'])),
        new R\\ClassesIn('Acme\\Written\\Ordered', must: new E\\OrderParametersBy('$support\\First', '$support\\Second')),
        new R\\ClassesIn(
            'Acme\\Written\\Excepted',
            must: [new E\\BeFinal, new E\\BeReadonly],
            except: [
            new R\\Except('Acme\\Written\\Excepted\\Whole', 'So.'),
            new R\\Except('Acme\\Written\\Excepted\\Open', 'So.', from: E\\BeFinal::class),
        ],
        ),
        new R\\ClassesIn('Acme\\Written\\Finals\\Generated', must: new E\\BeFinal, mayAutoFix: false),
        PHP, [
        'Support/Helps' => 'trait Helps {}',
        'Support/Mark' => "#[\Attribute]\nfinal class Mark {}",
        'Support/First' => "#[\Attribute]\nfinal class First {}",
        'Support/Second' => "#[\Attribute]\nfinal class Second {}",
        'Finals/Subject' => 'class Subject {}',
        'Readonlys/Subject' => 'class Subject {}',
        'Traited/Subject' => 'class Subject {}',
        'Marked/Subject' => 'class Subject {}',
        'Injected/Subject' => "class Subject { public function handle(\\$support\\Mark \$one, int \$two) {} }",
        'Ordered/Subject' => "class Subject { public function handle(#[\\$support\\Second] int \$two, #[\\$support\\First] int \$one) {} }",
        'Excepted/Whole' => 'class Whole {}',
        'Excepted/Open' => 'class Open {}',
        'Finals/Generated/Subject' => 'class Subject {}',
    ]);

    expect(array_diff_key($written, array_flip(['Support/Helps', 'Support/Mark', 'Support/First', 'Support/Second'])))->toBe([
        'Finals/Subject' => 'final class Subject {}',
        'Readonlys/Subject' => 'readonly class Subject {}',
        'Traited/Subject' => 'class Subject { use Helps; }',
        'Marked/Subject' => '#[Mark] class Subject {}',
        'Injected/Subject' => 'class Subject { public function handle(#[Mark] \Acme\Written\Support\Mark $one, int $two) {} }',
        'Ordered/Subject' => 'class Subject { public function handle(#[\Acme\Written\Support\First] int $one, #[\Acme\Written\Support\Second] int $two) {} }',
        'Excepted/Whole' => 'class Whole {}',
        'Excepted/Open' => 'readonly class Open {}',
        'Finals/Generated/Subject' => 'class Subject {}',
    ]);
});
