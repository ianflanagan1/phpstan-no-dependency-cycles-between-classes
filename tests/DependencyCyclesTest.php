<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoDependencyCyclesBetweenClasses\Tests;

use IanFlanagan\PhpstanRules\NoDependencyCyclesBetweenClasses\DependencyCycles;
use PHPUnit\Framework\TestCase;

final class DependencyCyclesTest extends TestCase
{
    public function test_a_graph_with_no_way_back_has_no_cycle(): void
    {
        self::assertSame([], DependencyCycles::in(['a' => ['b', 'c'], 'b' => ['d'], 'c' => ['d'], 'd' => ['elsewhere']]));
    }

    public function test_the_cycle_is_a_shortest_one_from_the_first_unit_by_name(): void
    {
        self::assertSame([['a', 'c']], DependencyCycles::in(['c' => ['a'], 'b' => ['c'], 'a' => ['b', 'c']]));
    }

    public function test_units_that_all_reach_each_other_give_one_cycle_and_separate_groups_one_each(): void
    {
        self::assertSame(
            [['a', 'b'], ['x', 'y']],
            DependencyCycles::in(['a' => ['b'], 'b' => ['a', 'c'], 'c' => ['b', 'x'], 'x' => ['y'], 'y' => ['x']]),
        );
    }

    public function test_a_unit_that_leads_into_a_cycle_is_no_part_of_it(): void
    {
        self::assertSame([['b', 'c']], DependencyCycles::in(['a' => ['b'], 'b' => ['c'], 'c' => ['b']]));
    }
}
