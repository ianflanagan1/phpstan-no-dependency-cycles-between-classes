<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoDependencyCyclesBetweenClasses;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports classes that depend on each other in a cycle, from what ClassDependencyCollector
 * collects: one error for each group of classes that all depend on each other, where the first
 * by name uses the next.
 *
 * @implements Rule<CollectedDataNode>
 */
final readonly class NoDependencyCyclesBetweenClassesRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $graph = [];
        $uses = [];

        foreach ($node->get(ClassDependencyCollector::class) as $file => $classes) {
            foreach ($classes as $dependencies) {
                foreach ($dependencies as [$class, $dependency, $line]) {
                    $graph[$class][] = $dependency;
                    $uses[$class][$dependency] ??= [$file, $line];
                }
            }
        }

        $errors = [];

        foreach (DependencyCycles::in($graph) as $cycle) {
            $round = [...$cycle, $cycle[0]];
            [$file, $line] = $uses[$round[0]][$round[1]];

            $errors[] = RuleErrorBuilder::message(sprintf(
                '`%s` depends on itself: %s.',
                $cycle[0],
                implode(' → ', array_map(static fn (string $class): string => sprintf('`%s`', $class), $round)),
            ))
                ->identifier('noDependencyCyclesBetweenClasses.cycle')
                ->file($file)
                ->line($line)
                ->tip('Break it at one arrow: move what the two classes share into a class that depends on neither, or have one take the other through an interface it declares.')
                ->build();
        }

        return $errors;
    }
}
