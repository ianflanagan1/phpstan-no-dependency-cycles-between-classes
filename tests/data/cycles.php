<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoDependencyCyclesBetweenClasses\Tests\data\Cycles;

use Attribute;

// Two that name each other in their code
final class Alpha
{
    public function beta(): Beta // reported
    {
        return new Beta();
    }
}

final class Beta
{
    public function isAlpha(object $value): bool
    {
        return $value instanceof Alpha;
    }
}

// Three in a ring, and a fourth that only one of them uses
final class Cart
{
    public static function owner(): string // Cart uses Customer below
    {
        return Customer::class; // reported
    }
}

final class Customer
{
    public function __construct(public Invoice $invoice, public Leaf $leaf)
    {
    }
}

final class Invoice extends CartBase
{
}

abstract class CartBase
{
    use CartNames;
}

trait CartNames
{
    public function cart(): Cart
    {
        return new Cart();
    }
}

final class Leaf
{
}

// One that names the other only in PHPDoc
final class Folder
{
    /**
     * @param list<Page> $pages
     */
    public function __construct(public array $pages) // reported
    {
    }
}

final class Page
{
    public ?Folder $folder = null;
}

// Through an attribute and an anonymous class
#[Attribute]
final class Marks
{
    public function target(): object
    {
        return new class {
            public function made(): Marked
            {
                return new Marked();
            }
        };
    }
}

#[Marks] // reported
final class Marked
{
}

// A sealed type's variant uses a class that uses the sealed type
final class Painter
{
    public function paint(Shape $shape): Shape // reported
    {
        return $shape;
    }
}

/**
 * @phpstan-sealed Circle|Square
 */
interface Shape
{
}

final class Circle implements Shape
{
    public function painter(): Painter
    {
        return new Painter();
    }
}

final class Square implements Shape
{
}
