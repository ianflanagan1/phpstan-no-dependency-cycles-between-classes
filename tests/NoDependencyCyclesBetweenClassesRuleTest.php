<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoDependencyCyclesBetweenClasses\Tests;

use IanFlanagan\PhpstanRules\NoDependencyCyclesBetweenClasses\ClassDependencyCollector;
use IanFlanagan\PhpstanRules\NoDependencyCyclesBetweenClasses\NoDependencyCyclesBetweenClassesRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoDependencyCyclesBetweenClassesRule>
 */
final class NoDependencyCyclesBetweenClassesRuleTest extends RuleTestCase
{
    private const string DATA = 'IanFlanagan\PhpstanRules\NoDependencyCyclesBetweenClasses\Tests\data\Cycles\\';

    public function test_each_group_of_classes_that_depend_on_each_other_is_reported_once_by_a_shortest_cycle(): void
    {
        $this->analyse([__DIR__ . '/data/cycles.php'], [
            self::cycle(12, 'Alpha', 'Beta'),
            self::cycle(31, 'Cart', 'Customer', 'Invoice', 'CartBase', 'CartNames'),
            self::cycle(69, 'Folder', 'Page'),
            self::cycle(94, 'Marked', 'Marks'),
            self::cycle(102, 'Painter', 'Shape'),
        ]);
    }

    public function test_a_sealed_type_and_its_variants_and_a_class_that_uses_itself_are_no_cycle(): void
    {
        $this->analyse([__DIR__ . '/data/no-cycles.php'], []);
    }

    /**
     * @return array{string, int, string}
     */
    private static function cycle(int $line, string $first, string ...$others): array
    {
        $round = implode(' → ', array_map(
            static fn (string $class): string => '`' . self::DATA . $class . '`',
            [$first, ...array_values($others), $first],
        ));

        return [
            '`' . self::DATA . $first . "` depends on itself: {$round}.",
            $line,
            'Break it at one arrow: move what the two classes share into a class that depends on neither, or have one take the other through an interface it declares.',
        ];
    }

    #[Override]
    protected function getCollectors(): array
    {
        return [self::getContainer()->getByType(ClassDependencyCollector::class)];
    }

    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../rules.neon'];
    }

    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(NoDependencyCyclesBetweenClassesRule::class);
    }
}
