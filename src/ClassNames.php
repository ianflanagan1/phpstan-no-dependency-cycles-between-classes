<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoDependencyCyclesBetweenClasses;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;

/**
 * Finds each class name the code of a class writes, one in an anonymous class inside it among
 * them
 */
final class ClassNames extends NodeVisitorAbstract
{
    /**
     * @var list<Name>
     */
    private array $names = [];

    /**
     * @var array<int, true> by spl_object_id(), the names of functions and constants
     */
    private array $others = [];

    private function __construct()
    {
    }

    /**
     * @return list<Name>
     */
    public static function in(Node $class): array
    {
        $visitor = new self();
        $traverser = new NodeTraverser($visitor);
        $traverser->traverse([$class]);

        return $visitor->names;
    }

    #[Override]
    public function enterNode(Node $node): null
    {
        if ($node instanceof FuncCall || $node instanceof ConstFetch) {
            $this->others[spl_object_id($node->name)] = true;
        }

        if ($node instanceof Name && !$node->isSpecialClassName() && !isset($this->others[spl_object_id($node)])) {
            $this->names[] = $node;
        }

        return null;
    }
}
