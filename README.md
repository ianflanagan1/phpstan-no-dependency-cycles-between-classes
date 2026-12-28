# phpstan-no-dependency-cycles-between-classes

A PHPStan rule that reports classes that depend on each other in a cycle, directly or through others. None of them can be read, tested or moved without the rest.

## Installation

```sh
composer require --dev ianflanagan1/phpstan-no-dependency-cycles-between-classes
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) the package is enabled automatically. Otherwise, include it in your `phpstan.neon`:

```neon
includes:
    - vendor/ianflanagan1/phpstan-no-dependency-cycles-between-classes/rules.neon
```

Requires PHP 8.3+ and PHPStan 2.4+.

## What it reports

One error for each group of classes, interfaces, traits and enums that all depend on each other, with a shortest cycle through the first of them by name:

> `App\Cart` depends on itself: `App\Cart` → `App\Customer` → `App\Cart`.

It is reported where that class uses the next. The identifier is `noDependencyCyclesBetweenClasses.cycle`. A group may hold more than one cycle, so breaking one may show another on the next run.

A class depends on each class that:

- its code names, anywhere: a type, `new`, a static call, `::class`, `instanceof`, `extends`, `implements`, a trait it uses, an attribute, or an anonymous class inside it
- the PHPDoc types of its properties, its methods, and what it extends or implements name, such as `Page` in `@param list<Page> $pages`

A sealed type (`@phpstan-sealed`) and its variants count as one class, so what they say of each other is no cycle, and a class that one variant uses must use neither the sealed type nor another variant.

A class that names itself is no cycle. Neither is a name in prose (`{@see Cart}`), or one in a function outside any class.

PHPStan must analyse every class of a cycle in one run to find it.

## Development

The tools come from [devbox](https://www.jetify.com/devbox) and the tasks from [Task](https://taskfile.dev):

```sh
devbox run -- task setup   # once after cloning: install the Composer dependencies and turn on the git pre-commit hook
devbox run -- task check   # PHP-CS-Fixer, PHPStan and PHPUnit, failing on any problem
```

Before each commit the hook runs `task pre-commit`, which formats with PHP-CS-Fixer, then runs PHPStan and PHPUnit. Stage everything first (`git add -A`): the hook refuses a commit that leaves changes unstaged or files untracked.

To run parallel Claude Code sessions, each in its own worktree, start each with `task agent:start` from the repository root. That needs the agent-worktrees repository checked out at `~/projects/go/agent-worktrees`; the other tasks work without it.

The test in `tests/` is built on PHPStan's `RuleTestCase`, with fixture files in `tests/data/`. The fixtures break the rule on purpose, so PHPStan and PHP-CS-Fixer skip them.

## License

MIT
