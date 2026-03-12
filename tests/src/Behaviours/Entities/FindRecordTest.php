<?php

declare(strict_types=1);

namespace Bytic\Actions\Tests\Behaviours\Entities;

use Bytic\Actions\Behaviours\Entities\FindRecord;
use Nip\Records\AbstractModels\RecordManager;
use PHPUnit\Framework\TestCase;

class FindRecordTest extends TestCase
{
    public function test_or_create_if_true_calls_or_create(): void
    {
        $action = new FindRecordTestAction();

        $result = $action->orCreateIf(true, ['name' => 'john']);

        self::assertSame($action, $result);
        self::assertTrue($action->orCreateCalled);
        self::assertSame(['name' => 'john'], $action->orCreateData);
    }

    public function test_or_create_if_false_does_not_call_or_create(): void
    {
        $action = new FindRecordTestAction();

        $result = $action->orCreateIf(false, ['name' => 'john']);

        self::assertSame($action, $result);
        self::assertFalse($action->orCreateCalled);
    }

    public function test_or_create_if_callable_condition_is_evaluated_once(): void
    {
        $action = new FindRecordTestAction();
        $calls = 0;

        $action->orCreateIf(function () use (&$calls) {
            $calls++;
            return true;
        }, ['status' => 'created']);

        self::assertSame(1, $calls);
        self::assertTrue($action->orCreateCalled);
        self::assertSame(['status' => 'created'], $action->orCreateData);
    }

    public function test_or_create_if_callable_with_required_argument_throws_exception(): void
    {
        $action = new FindRecordTestAction();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('orCreateIf callable condition must not require arguments.');

        $action->orCreateIf(function ($value) {
            return (bool) $value;
        });
    }
}

class FindRecordTestAction
{
    use FindRecord;

    public bool $orCreateCalled = false;

    /**
     * @var array<string, mixed>
     */
    public array $orCreateData = [];

    public function orCreate(array $data = []): self
    {
        $this->orCreateCalled = true;
        $this->orCreateData = $data;

        return $this;
    }

    protected function generateRepository(): RecordManager
    {
        throw new \LogicException('Repository is not required for orCreateIf tests.');
    }
}

