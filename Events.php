<?php
/**
 * FrontAccounting Service Management Events
 *
 * Event classes for service management functionality.
 *
 * @package FA\Modules\ServiceManagement
 * @version 1.0.0
 * @author FrontAccounting Team
 * @license GPL-3.0
 */

namespace FA\Modules\ServiceManagement;

/**
 * Base Service Event
 */
abstract class ServiceEvent
{
    protected $entity;

    public function __construct($entity)
    {
        $this->entity = $entity;
    }

    public function getEntity()
    {
        return $this->entity;
    }
}

/**
 * Service Call Created Event
 */
class ServiceCallCreatedEvent extends ServiceEvent
{
    public function __construct(ServiceCall $serviceCall)
    {
        parent::__construct($serviceCall);
    }

    public function getServiceCall(): ServiceCall
    {
        return $this->entity;
    }

    public function getCallId(): string
    {
        return $this->entity->getCallId();
    }
}

/**
 * Service Call Status Updated Event
 */
class ServiceCallStatusUpdatedEvent extends ServiceEvent
{
    private string $oldStatus;

    public function __construct(ServiceCall $serviceCall, string $oldStatus)
    {
        parent::__construct($serviceCall);
        $this->oldStatus = $oldStatus;
    }

    public function getServiceCall(): ServiceCall
    {
        return $this->entity;
    }

    public function getOldStatus(): string
    {
        return $this->oldStatus;
    }

    public function getNewStatus(): string
    {
        return $this->entity->getStatus();
    }

    public function getCallId(): string
    {
        return $this->entity->getCallId();
    }
}

/**
 * Technician Assigned Event
 */
class TechnicianAssignedEvent extends ServiceEvent
{
    private string $technicianId;

    public function __construct(ServiceCall $serviceCall, string $technicianId)
    {
        parent::__construct($serviceCall);
        $this->technicianId = $technicianId;
    }

    public function getServiceCall(): ServiceCall
    {
        return $this->entity;
    }

    public function getTechnicianId(): string
    {
        return $this->technicianId;
    }

    public function getCallId(): string
    {
        return $this->entity->getCallId();
    }
}

/**
 * Service Contract Created Event
 */
class ServiceContractCreatedEvent extends ServiceEvent
{
    public function __construct(ServiceContract $contract)
    {
        parent::__construct($contract);
    }

    public function getServiceContract(): ServiceContract
    {
        return $this->entity;
    }

    public function getContractId(): string
    {
        return $this->entity->getContractId();
    }
}

/**
 * Service Activity Recorded Event
 */
class ServiceActivityRecordedEvent extends ServiceEvent
{
    public function __construct(ServiceCallActivity $activity)
    {
        parent::__construct($activity);
    }

    public function getServiceActivity(): ServiceCallActivity
    {
        return $this->entity;
    }

    public function getActivityId(): string
    {
        return $this->entity->getActivityId();
    }

    public function getCallId(): string
    {
        return $this->entity->getCallId();
    }
}

/**
 * Service Call Overdue Event
 */
class ServiceCallOverdueEvent
{
    private ServiceCall $serviceCall;
    private int $daysOverdue;

    public function __construct(ServiceCall $serviceCall, int $daysOverdue)
    {
        $this->serviceCall = $serviceCall;
        $this->daysOverdue = $daysOverdue;
    }

    public function getServiceCall(): ServiceCall
    {
        return $this->serviceCall;
    }

    public function getDaysOverdue(): int
    {
        return $this->daysOverdue;
    }

    public function getCallId(): string
    {
        return $this->serviceCall->getCallId();
    }
}

/**
 * Service Contract Expiring Event
 */
class ServiceContractExpiringEvent
{
    private ServiceContract $contract;
    private int $daysUntilExpiry;

    public function __construct(ServiceContract $contract, int $daysUntilExpiry)
    {
        $this->contract = $contract;
        $this->daysUntilExpiry = $daysUntilExpiry;
    }

    public function getServiceContract(): ServiceContract
    {
        return $this->contract;
    }

    public function getDaysUntilExpiry(): int
    {
        return $this->daysUntilExpiry;
    }

    public function getContractId(): string
    {
        return $this->contract->getContractId();
    }
}

/**
 * Service Analytics Generated Event
 */
class ServiceAnalyticsGeneratedEvent
{
    private array $analyticsData;
    private string $periodFrom;
    private string $periodTo;

    public function __construct(array $analyticsData, string $periodFrom, string $periodTo)
    {
        $this->analyticsData = $analyticsData;
        $this->periodFrom = $periodFrom;
        $this->periodTo = $periodTo;
    }

    public function getAnalyticsData(): array
    {
        return $this->analyticsData;
    }

    public function getPeriodFrom(): string
    {
        return $this->periodFrom;
    }

    public function getPeriodTo(): string
    {
        return $this->periodTo;
    }

    public function getTotalCalls(): int
    {
        return $this->analyticsData['calls']['total'] ?? 0;
    }

    public function getCompletionRate(): float
    {
        return $this->analyticsData['calls']['completion_rate'] ?? 0.0;
    }
}