<?php

use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\Class_;
use Rector\Application\Provider\CurrentFileProvider;
use Rector\Exception\Configuration\InvalidConfigurationException;
use Rector\ValueObject\Application\File;
use Tests\Project;
use Tests\Rector\FolderShapeRectorTestCase;
use Tests\Rector\Source\FirstTrait;
use Zerotoprod\RatifyPlugins\Rector\FolderShapeRector;

pest()->extend(FolderShapeRectorTestCase::class);

/* A fixture with one part is one the rule must leave alone. */
it('rewrites the fixture as expected', function (string $filePath) {
    $this->doTestFile($filePath);
})->with(fn (): Iterator => FolderShapeRectorTestCase::fixtures());

/* A fixture says after `// then:` what to run once PHP has loaded it, as some errors come only then. */
it('writes what PHP accepts', function (string $filePath) {
    $parts = explode("-----\n", (string) file_get_contents($filePath));
    $code = str_replace('?>', '', (string) end($parts));
    preg_match('#^// then: (.+)$#m', $code, $then);
    $file = (string) tempnam(sys_get_temp_dir(), 'shape');
    file_put_contents($file, $code.($then[1] ?? '').";\n");
    exec(sprintf('%s -d auto_prepend_file=%s %s 2>&1', PHP_BINARY, escapeshellarg(Project::root().'/vendor/autoload.php'), escapeshellarg($file)), $output, $status);
    unlink($file);

    expect($status)->toBe(0, implode("\n", $output));
})->with(fn (): Iterator => FolderShapeRectorTestCase::fixtures());

/* PHP would refuse it as well, so it is not among those above. */
it('does not make a class readonly for a trait that it cannot find', function () {
    $this->doTestFile(__DIR__.'/Fixtures/MissingTrait/trait_missing.php.inc');
});

it('writes a name in full, and nothing that needs reflection, for what neither Rector nor PHPStan has read', function () {
    $this->make(CurrentFileProvider::class)->setFile(new File('Unread.php', ''));
    $FolderShapeRector = $this->make(FolderShapeRector::class);
    $FolderShapeRector->configure([FolderShapeRector::CLASSES => ['Unread' => ['readonly' => true, 'traits' => [FirstTrait::class]]]]);
    $Class_ = new Class_('Unread');
    $Class_->namespacedName = new Name('Unread');
    $Written = $FolderShapeRector->refactor($Class_);

    expect($Written?->isReadonly())->toBeFalse()
        ->and($Written?->getTraitUses()[0]->traits[0])->toBeInstanceOf(FullyQualified::class);
});

it('refuses a configuration it does not know', function (array $configuration, string $message) {
    expect(fn () => $this->make(FolderShapeRector::class)->configure($configuration))->toThrow(InvalidConfigurationException::class, $message);
})->with([
    'classes at the top' => [['Acme\Fixture\Actions\OneAction' => ['final' => true]], 'Put the classes under'],
    'an old option' => [[FolderShapeRector::CLASSES => ['Acme\Fixture\Actions\OneAction' => ['except' => []]]], 'unknown options: except'],
    'a parameters option' => [[FolderShapeRector::CLASSES => ['Acme\Fixture\Actions\OneAction' => ['parameters' => ['sort' => []]]]], 'unknown parameters options: sort'],
]);
