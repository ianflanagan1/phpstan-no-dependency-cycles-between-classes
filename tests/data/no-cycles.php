<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoDependencyCyclesBetweenClasses\Tests\data\NoCycles;

use DateTimeImmutable;
use Exception;

/**
 * A sealed type and its variants name each other, and count as one
 *
 * @phpstan-sealed Paid|Refused
 */
interface Outcome
{
    public static function paid(): Paid;
}

final class Paid implements Outcome
{
    public static function paid(): Paid
    {
        return new Paid();
    }

    public function refused(): Refused
    {
        return new Refused();
    }
}

final class Refused implements Outcome
{
    public static function paid(): Paid
    {
        return new Paid();
    }
}

final class Tree
{
    /**
     * @param list<Tree> $branches
     */
    public function __construct(public array $branches, public ?self $parent)
    {
    }
}

// A diamond is no cycle
final class Top
{
    public function __construct(public Left $left, public Right $right)
    {
    }
}

final class Left
{
    public function __construct(public Bottom $bottom)
    {
    }
}

final class Right
{
    public function __construct(public Bottom $bottom)
    {
    }
}

final class Bottom extends Exception
{
    public ?DateTimeImmutable $at = null;

    /**
     * See {@see Top}: prose is no dependency
     */
    public function top(): int
    {
        return strlen(PHP_VERSION);
    }
}
