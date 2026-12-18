<?php

use App\Domain\Workspaces\Tenancy\CurrentWorkspace;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

function useWorkspace(Workspace $workspace): Workspace
{
    app(CurrentWorkspace::class)->set($workspace);

    return $workspace;
}

/**
 * @return array{0: User, 1: User}
 */
function ownersOfTwoWorkspaces(): array
{
    return [User::factory()->owner()->create(), User::factory()->owner()->create()];
}

/**
 * Asserts that $call is refused with a validation error on $field, which the API returns as a 422.
 */
function expectValidationError(string $field, Closure $call): void
{
    expect($call)->toThrow(function (ValidationException $e) use ($field) {
        expect($e->errors())->toHaveKey($field);
    });
}
