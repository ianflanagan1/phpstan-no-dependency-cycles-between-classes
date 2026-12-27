<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoDependencyCyclesBetweenClasses;

/**
 * The cycles in a dependency graph
 */
final readonly class DependencyCycles
{
    private function __construct()
    {
    }

    /**
     * A cycle for each group of units that all depend on each other, directly or through others: a
     * shortest one through the group's first unit by name, from that unit to the last before it
     * comes round again. The cycles are in order of that unit.
     *
     * @param array<string, list<string>> $graph the units each unit depends on; one that is no key is no part of a cycle
     * @return list<non-empty-list<string>>
     */
    public static function in(array $graph): array
    {
        ksort($graph);
        $cycles = [];
        $grouped = [];

        foreach (array_keys($graph) as $unit) {
            if (isset($grouped[$unit])) {
                continue;
            }

            $paths = self::shortestPathsFrom($graph, $unit);

            if (!isset($paths[$unit])) {
                continue;
            }

            $cycles[] = $paths[$unit];

            foreach (array_keys($paths) as $other) {
                if (isset(self::shortestPathsFrom($graph, $other)[$unit])) {
                    $grouped[$other] = true;
                }
            }
        }

        return $cycles;
    }

    /**
     * For each unit $start reaches, itself where it does, the units on a shortest way there,
     * $start first and the unit reached left out
     *
     * @param array<string, list<string>> $graph
     * @return array<string, non-empty-list<string>>
     */
    private static function shortestPathsFrom(array $graph, string $start): array
    {
        $paths = [];
        $pending = [[$start, [$start]]];

        for ($next = 0; $next < count($pending); $next++) {
            [$unit, $path] = $pending[$next];

            foreach ($graph[$unit] as $dependency) {
                if (isset($paths[$dependency]) || !isset($graph[$dependency])) {
                    continue;
                }

                $paths[$dependency] = $path;
                $pending[] = [$dependency, [...$path, $dependency]];
            }
        }

        return $paths;
    }
}
