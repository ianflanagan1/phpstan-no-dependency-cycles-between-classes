<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoDependencyCyclesBetweenClasses;

use Override;
use PhpParser\Node;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\Type;

/**
 * Collects what each named class, interface, trait and enum depends on, for
 * NoDependencyCyclesBetweenClassesRule: each class its code names, and each that the PHPDoc types
 * of its properties, its methods and what it extends or implements name. A sealed type and its
 * variants are one, called by the sealed type's name, so what they say of each other is left out.
 *
 * @implements Collector<ClassLike, list<array{string, string, int}>>
 */
final readonly class ClassDependencyCollector implements Collector
{
    public function __construct(private ReflectionProvider $reflectionProvider)
    {
    }

    #[Override]
    public function getNodeType(): string
    {
        return ClassLike::class;
    }

    /**
     * @return list<array{string, string, int}>|null the class, one it depends on, and the line that says so
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): ?array
    {
        $name = $node->namespacedName?->toString();

        if ($name === null || !$this->reflectionProvider->hasClass($name)) {
            return null;
        }

        $class = $this->reflectionProvider->getClass($name);
        $unit = self::unitOf($class);
        $lines = [];

        foreach (ClassNames::in($node) as $used) {
            $lines[$used->toString()] ??= $used->getStartLine();
        }

        foreach (self::declaredTypes($node, $class) as [$type, $line]) {
            foreach ($type->getReferencedClasses() as $used) {
                $lines[$used] ??= $line;
            }
        }

        $dependencies = [];

        foreach ($lines as $used => $line) {
            if (!$this->reflectionProvider->hasClass($used)) {
                continue;
            }

            $dependency = self::unitOf($this->reflectionProvider->getClass($used));

            if ($dependency !== $unit) {
                $dependencies[] = [$unit, $dependency, $line];
            }
        }

        return $dependencies === [] ? null : $dependencies;
    }

    private static function unitOf(ClassReflection $class): string
    {
        foreach ($class->getAncestors() as $ancestor) {
            if ($ancestor->getName() !== $class->getName() && $ancestor->getSealedTags() !== []) {
                return self::unitOf($ancestor);
            }
        }

        return $class->getName();
    }

    /**
     * The types its PHPDoc gives, with its native types, each with the line it is for
     *
     * @return list<array{Type, int}>
     */
    private static function declaredTypes(ClassLike $node, ClassReflection $class): array
    {
        $types = [];

        foreach ([...$class->getExtendsTags(), ...$class->getImplementsTags()] as $tag) {
            $types[] = [$tag->getType(), $node->getStartLine()];
        }

        foreach ($node->getProperties() as $property) {
            foreach ($property->props as $item) {
                if ($class->hasNativeProperty($item->name->toString())) {
                    $types[] = [$class->getNativeProperty($item->name->toString())->getReadableType(), $item->getStartLine()];
                }
            }
        }

        foreach ($node->getMethods() as $method) {
            if (!$class->hasNativeMethod($method->name->toString())) {
                continue;
            }

            $lines = array_map(static fn (Param $param): int => $param->getStartLine(), array_values($method->params));

            foreach ($class->getNativeMethod($method->name->toString())->getVariants() as $variant) {
                $types[] = [$variant->getReturnType(), $method->name->getStartLine()];

                foreach ($variant->getParameters() as $position => $parameter) {
                    $types[] = [$parameter->getType(), $lines[$position] ?? $method->name->getStartLine()];
                }
            }
        }

        return $types;
    }
}
