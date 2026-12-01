<?php

declare(strict_types=1);

namespace App\Tests\Filter;

use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use App\Filter\TaskFilter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\InputBag;

final class TaskFilterTest extends TestCase
{
    public function testEmptyQueryProducesInactiveFilter(): void
    {
        $filter = TaskFilter::fromQuery(new InputBag());

        self::assertFalse($filter->isActive());
        self::assertNull($filter->status);
        self::assertNull($filter->priority);
        self::assertNull($filter->assigneeId);
        self::assertFalse($filter->unassigned);
        self::assertSame([], $filter->toQuery());
    }

    public function testValidQueryParametersAreParsed(): void
    {
        $filter = TaskFilter::fromQuery(new InputBag([
            'status' => 'in_progress',
            'priority' => 'urgent',
            'assignee' => '42',
        ]));

        self::assertTrue($filter->isActive());
        self::assertSame(TaskStatus::IN_PROGRESS, $filter->status);
        self::assertSame(TaskPriority::URGENT, $filter->priority);
        self::assertSame(42, $filter->assigneeId);
        self::assertFalse($filter->unassigned);
        self::assertSame([
            'status' => 'in_progress',
            'priority' => 'urgent',
            'assignee' => '42',
        ], $filter->toQuery());
    }

    public function testUnassignedAssigneeParameterIsParsed(): void
    {
        $filter = TaskFilter::fromQuery(new InputBag(['assignee' => 'none']));

        self::assertTrue($filter->isActive());
        self::assertTrue($filter->unassigned);
        self::assertNull($filter->assigneeId);
        self::assertSame(['assignee' => 'none'], $filter->toQuery());
    }

    public function testInvalidParametersAreSafelyIgnored(): void
    {
        $filter = TaskFilter::fromQuery(new InputBag([
            'status' => 'unknown_status',
            'priority' => 'critical',
            'assignee' => 'not-an-id',
        ]));

        self::assertFalse($filter->isActive());
        self::assertSame([], $filter->toQuery());
    }

    public function testOversizedNumericAssigneeIsIgnored(): void
    {
        $filter = TaskFilter::fromQuery(new InputBag([
            'assignee' => '99999999999999999999',
        ]));

        self::assertFalse($filter->isActive());
        self::assertNull($filter->assigneeId);
    }
}
