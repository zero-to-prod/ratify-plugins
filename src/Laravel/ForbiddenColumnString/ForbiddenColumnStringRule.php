<?php

namespace Zerotoprod\RatifyPlugins\Laravel\ForbiddenColumnString;

use BackedEnum;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Str;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use PHPStan\Analyser\DependencyTracker;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Reflection;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * A column is named by its case in the enum of its table, as in Users::email->value, never by a string.
 *
 * The columns are the values of the enums that EnumDiscovery finds, which refuses to find none. A table name stays a string, as no constant holds it. A string is reported when it spells a column, alone, qualified or aliased,
 * where the database reads it: in the arguments of a call on a model, builder, relation, factory or
 * Eloquent collection, and in the declarations of a model or factory. A string that is the value of an array key is data, and passes, as does one that
 * reaches a call through a variable or another constant.
 *
 * `phpstan analyse --fix` writes the case where the call or class belongs to one known model that has the column.
 *
 * @implements NodeCheck<Node>
 */
final class ForbiddenColumnStringRule implements NodeCheck
{
    /** @var array<string, string>|null each column, with a case that has it, such as Users::email */
    private ?array $columns = null;

    private readonly EnumDiscovery $EnumDiscovery;

    /** What takes table and column names. */
    private const array persistence = [Model::class, Builder::class, QueryBuilder::class, Relation::class, ConnectionInterface::class];

    /**
     * @internal
     *
     * @param  list<string>  $paths  the files of the enums, as globs from the root
     * @param  class-string|null  $attribute  what names the table of an enum
     * @param  list<string>  $ignoredColumns  columns whose names are common words
     */
    public function __construct(
        private readonly Reflection $Reflection,
        private readonly ReflectionProvider $ReflectionProvider,
        Places $Places,
        array $paths,
        ?string $attribute,
        private readonly array $ignoredColumns,
    ) {
        $this->EnumDiscovery = new EnumDiscovery($ReflectionProvider, $Places, $paths, $attribute);
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    /** @param  Scope&DependencyTracker  $Scope */
    public function findings(Node $Node, Scope $Scope): array
    {
        if ($Node instanceof Node\Stmt\Class_) {
            $class = (string) $Node->namespacedName;

            return $this->isA($class, Model::class) || $this->isA($class, Factory::class)
                ? $this->errors($Scope, $this->declared($Node), $this->modelOfClass($class))
                : [];
        }

        $Call = Call::visited($Node, $Scope);

        if ($Call === null || ! $this->readsNames($Call)) {
            return [];
        }

        $strings = array_merge([], ...array_map(fn (Node\Arg $Arg): array => $this->written($Arg->value), Syntax::args($Call->Node)));
        $model = $this->modelOfCall($Call);

        return $this->errors($Scope, $strings, $model, $model === null ? [] : $this->unfixable($Call));
    }

    /** The one model whose table the call names columns of, when there is one. */
    private function modelOfCall(Call $Call): ?string
    {
        // These name relations, or columns of another table.
        if (preg_match('/has|belongsTo|morph|join|relation|pivot|through|attached|^(with|load)./i', (string) $Call->name) === 1) {
            return null;
        }

        $Type = $Call->Type();
        $classes = $Call->classes();

        if ($Type === null || count($classes) !== 1) {
            return null;
        }

        $TemplateType = $this->templateModel($Type, $classes[0]);

        if ($TemplateType === null) {
            return $this->model($classes[0]);
        }

        $models = $TemplateType->getObjectClassNames();

        return count($models) === 1 ? $this->model($models[0]) : null;
    }

    /** The model a generic receiver was given, or null for a receiver that is not one of these. */
    private function templateModel(Type $Type, string $class): ?Type
    {
        if ($this->isA($class, Builder::class)) {
            return $Type->getTemplateType(Builder::class, 'TModel');
        }

        if ($this->isA($class, Relation::class)) {
            return $Type->getTemplateType(Relation::class, 'TRelatedModel');
        }

        if ($this->isA($class, Factory::class)) {
            return $Type->getTemplateType(Factory::class, 'TModel');
        }

        return $this->isA($class, Collection::class) ? $Type->getTemplateType(Collection::class, 'TModel') : null;
    }

    /** The model a model or factory class declares columns of. */
    private function modelOfClass(string $class): ?string
    {
        if (! $this->isA($class, Factory::class)) {
            return $this->model($class);
        }

        $models = (new ObjectType($class))->getTemplateType(Factory::class, 'TModel')->getObjectClassNames();

        return count($models) === 1 ? $this->model($models[0]) : null;
    }

    private function model(string $class): ?string
    {
        return $this->isA($class, Model::class) && ! $this->ReflectionProvider->getClass($class)->isAbstract() ? $class : null;
    }

    /**
     * The strings of a call that are reported but not rewritten: parts of a longer name, and what a
     * condition compares with, which is a value even when it spells a column.
     *
     * @return array<int, true> by object id
     */
    private function unfixable(Call $Call): array
    {
        $NodeFinder = new NodeFinder;
        $method = (string) $Call->name;
        $args = Syntax::args($Call->Node);
        $values = preg_match('/where|having/i', $method) === 1 && stripos($method, 'column') === false ? array_slice($args, 1) : [];
        $strings = $NodeFinder->findInstanceOf($values, String_::class);

        foreach ($NodeFinder->findInstanceOf($args, Expr\BinaryOp\Concat::class) as $Concat) {
            array_push($strings, ...$NodeFinder->findInstanceOf([$Concat], String_::class));
        }

        return array_fill_keys(array_map(spl_object_id(...), $strings), true);
    }

    /** Whether the call's receiver is something that takes table and column names. */
    private function readsNames(Call $Call): bool
    {
        return array_any($Call->classes(), fn (string $class): bool => $this->Reflection->isAny($class, self::persistence)
            || $this->isA($class, Factory::class)
            || $this->isA($class, Collection::class));
    }

    /**
     * The strings written into an argument. Those inside a further call belong to that call.
     *
     * @return list<String_>
     */
    private function written(Expr $Expr): array
    {
        if ($Expr instanceof String_) {
            return [$Expr];
        }

        return array_merge([], ...array_map(
            fn (?Expr $part): array => $part === null ? [] : $this->written($part),
            $this->parts($Expr),
        ));
    }

    /** @return array<int, Expr|null> the expressions an argument is built from */
    private function parts(Expr $Expr): array
    {
        if ($Expr instanceof Expr\Array_) {
            return array_merge([], ...array_map(
                fn (Node\ArrayItem $ArrayItem): array => $this->isData($ArrayItem) ? [$ArrayItem->key] : [$ArrayItem->key, $ArrayItem->value],
                array_values($Expr->items),
            ));
        }

        if ($Expr instanceof Expr\BinaryOp) {
            return [$Expr->left, $Expr->right];
        }

        if ($Expr instanceof Expr\Ternary) {
            return [$Expr->if, $Expr->else];
        }

        return $Expr instanceof Expr\ArrowFunction ? [$Expr->expr] : [];
    }

    /**
     * The strings of a class that are neither arguments nor data: property defaults, attributes and returned arrays.
     *
     * @return list<String_>
     */
    private function declared(Node\Stmt\Class_ $Class_): array
    {
        $NodeFinder = new NodeFinder;
        $skipped = [];

        foreach ($NodeFinder->findInstanceOf([$Class_], Expr\CallLike::class) as $CallLike) {
            foreach ($NodeFinder->findInstanceOf($CallLike->getRawArgs(), String_::class) as $String) {
                $skipped[spl_object_id($String)] = true;
            }
        }

        foreach ($NodeFinder->findInstanceOf([$Class_], Node\ArrayItem::class) as $ArrayItem) {
            if ($this->isData($ArrayItem)) {
                $skipped[spl_object_id($ArrayItem->value)] = true;
            }
        }

        return array_values(array_filter(
            $NodeFinder->findInstanceOf([$Class_], String_::class),
            fn (String_ $String): bool => ! isset($skipped[spl_object_id($String)]),
        ));
    }

    private function isData(Node\ArrayItem $ArrayItem): bool
    {
        return $ArrayItem->key !== null && $ArrayItem->value instanceof String_;
    }

    /**
     * @param  Scope&DependencyTracker  $Scope
     * @param  list<String_>  $strings
     * @param  string|null  $model  whose columns the strings name, when known
     * @param  array<int, true>  $unfixable
     * @return list<Finding>
     */
    private function errors(Scope $Scope, array $strings, ?string $model, array $unfixable = []): array
    {
        if ($strings !== []) {
            // PHPStan does not see that this reads the enums, and would keep its answer when a column is added.
            foreach ($this->EnumDiscovery->folders() as $folder) {
                $Scope->trackDirectoryDependency($folder, '*.php');
            }
        }

        $errors = [];

        foreach ($strings as $String) {
            $example = $this->exampleOf($String->value);

            if ($example === null) {
                continue;
            }

            $Case = $model === null || isset($unfixable[spl_object_id($String)]) ? null : $this->caseOf($model, $String->value);

            $errors[] = new Finding(
                $String->getStartLine(),
                "'$String->value' names a column. Use its enum case, such as {$example}->value.",
                replacements: $Case === null ? [] : [[$String, Syntax::caseValue($Case)]],
            );
        }

        return $errors;
    }

    /** The case naming the column in the enum of the model's table, if only one has it. */
    private function caseOf(string $model, string $column): ?BackedEnum
    {
        // PHPStan reads a class that PHP cannot load, and none of its values can be asked for.
        if (! class_exists($model)) {
            return null;
        }

        /** @var Model $Model */
        $Model = $this->ReflectionProvider->getClass($model)->getNativeReflection()->newInstanceWithoutConstructor();
        // Reads #[Table], which the constructor would.
        $Model->initializeModelAttributes();

        $cases = [];

        foreach ($this->EnumDiscovery->enums() as $ClassReflection) {
            $case = $this->isTable($ClassReflection, $Model->getTable()) ? array_search($column, $this->casesOf($ClassReflection), true) : false;

            if (is_string($case)) {
                $cases[] = constant($ClassReflection->getName()."::$case");
            }
        }

        return count($cases) === 1 && $cases[0] instanceof BackedEnum ? $cases[0] : null;
    }

    /** Whether the enum lists the columns of the table: by what its attribute says, or without one by its name. */
    private function isTable(ClassReflection $ClassReflection, string $table): bool
    {
        $attribute = $this->EnumDiscovery->attribute;

        if ($attribute === null) {
            return in_array(Syntax::basename($ClassReflection->getName()), [Str::studly($table), Str::studly(Str::singular($table))], true);
        }

        return array_any(
            $ClassReflection->getNativeReflection()->getAttributes($attribute),
            fn ($ReflectionAttribute): bool => $this->nameIn($ReflectionAttribute->getArguments()) === $table,
        );
    }

    /**
     * The table an attribute names: its argument `name` or `table`, `name` in an argument that is an array, or its first text.
     *
     * @param  array<array-key, mixed>  $arguments
     */
    private function nameIn(array $arguments): mixed
    {
        $within = array_find($arguments, fn (mixed $argument): bool => is_array($argument) && isset($argument['name']));

        return $arguments['name'] ?? $arguments['table'] ?? $within['name'] ?? array_find($arguments, fn (mixed $argument): bool => is_string($argument));
    }

    /** A case for the column the string is, as `column` or `table.column`, with or without an alias or a JSON path. */
    private function exampleOf(string $value): ?string
    {
        $segments = explode('.', (string) preg_replace('/(\s+as\s+\w+|->.*)$/i', '', $value));

        return $this->columns()[end($segments)] ?? null;
    }

    /** @return array<string, string> every column of every table */
    private function columns(): array
    {
        if ($this->columns !== null) {
            return $this->columns;
        }

        $this->columns = [];

        foreach ($this->EnumDiscovery->enums() as $ClassReflection) {
            foreach ($this->casesOf($ClassReflection) as $case => $column) {
                $this->columns[$column] ??= Syntax::basename($ClassReflection->getName())."::$case";
            }
        }

        return $this->columns = array_diff_key($this->columns, array_flip($this->ignoredColumns));
    }

    /** @return array<string, string> the column each case stands for */
    private function casesOf(ClassReflection $ClassReflection): array
    {
        $columns = [];

        foreach ($ClassReflection->getEnumCases() as $case => $EnumCaseReflection) {
            foreach ($EnumCaseReflection->getBackingValueType()?->getConstantStrings() ?? [] as $ConstantStringType) {
                $columns[$case] = $ConstantStringType->getValue();
            }
        }

        return $columns;
    }

    private function isA(string $class, string $parent): bool
    {
        return $this->Reflection->isA($class, $parent);
    }
}
