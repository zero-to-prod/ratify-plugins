<?php

namespace Zerotoprod\RatifyPlugins\Rector;

use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use PhpParser\NodeFinder;
use Rector\PhpParser\Node\FileNode;
use Rector\StaticTypeMapper\ValueObject\Type\FullyQualifiedObjectType;

/** How a rule of ours names a class it writes into a file. The rule needs a `$reflectionProvider`, as the one of AbstractRector is private. */
trait ImportsClasses
{
    /** A name added here is not resolved until the file is read again, so it remembers its class. */
    private const string addedClass = 'addedClass';

    /** The short name of a class, importing it, or its full name when the short one means something else. */
    private function nameOf(string $class): Name
    {
        $class = ltrim($class, '\\');
        $FileNode = $this->getFile()->getFileNode();

        if (! $FileNode instanceof FileNode) {
            return new FullyQualified($class);
        }

        $Type = new FullyQualifiedObjectType($class);
        $short = $Type->getShortName();

        foreach ($FileNode->getUsesAndGroupUses() as $Use) {
            foreach ($Use->uses as $UseItem) {
                if (! $this->importsClass($Use, $UseItem)) {
                    continue;
                }

                $imported = ($Use instanceof GroupUse ? $Use->prefix->toString().'\\' : '').$UseItem->name->toString();
                $alias = $UseItem->getAlias()->toString();

                if (strcasecmp(ltrim($imported, '\\'), $class) === 0) {
                    return new Name($alias, [self::addedClass => $class]);
                }

                if (strcasecmp($alias, $short) === 0) {
                    return new FullyQualified($class);
                }
            }
        }

        if ($this->isTaken($FileNode, $class, $short)) {
            return new FullyQualified($class);
        }

        $FileNode->getPendingImports()->addUseImport($Type);

        return new Name($short, [self::addedClass => $class]);
    }

    /** Whether the short name, without an import, already means a class of the file, of its namespace, or one about to be imported. */
    private function isTaken(FileNode $FileNode, string $class, string $short): bool
    {
        $namespace = $FileNode->getNamespace()?->name?->toString();
        $beside = $namespace === null ? $short : "$namespace\\$short";

        if (strcasecmp($beside, $class) === 0) {
            return false;
        }

        foreach ($FileNode->getPendingImports()->getUseImports() as $Type) {
            if (strcasecmp($Type->getShortName(), $short) === 0 && strcasecmp($Type->getClassName(), $class) !== 0) {
                return true;
            }
        }

        // The class itself may be in a file that reflection has not seen, as when it is new.
        return $this->reflectionProvider->hasClass($beside) || new NodeFinder()->findFirst(
            $FileNode->stmts,
            fn ($Node): bool => $Node instanceof ClassLike && $Node->name !== null && strcasecmp($Node->name->toString(), $short) === 0,
        ) !== null;
    }

    /** `use function` and `use const` have names of their own. */
    private function importsClass(Use_|GroupUse $Use, UseItem $UseItem): bool
    {
        return ! in_array(Use_::TYPE_FUNCTION, [$Use->type, $UseItem->type], true) && ! in_array(Use_::TYPE_CONSTANT, [$Use->type, $UseItem->type], true);
    }
}
