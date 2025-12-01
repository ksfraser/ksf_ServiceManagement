<?php
/**
 * FrontAccounting Service Management Entities
 *
 * Data models for service call management functionality.
 *
 * @package FA\Modules\ServiceManagement
 * @version 1.0.0
 * @author FrontAccounting Team
 * @license GPL-3.0
 */

namespace FA\Modules\ServiceManagement;

/**
 * Service Call Entity
 *
 * Represents a service call or ticket
 */
class ServiceCall
{
    private string $callId;
    private string $customerId;
    private string $contactPerson = '';
    private string $phone = '';
    private string $email = '';
    private string $assetId = '';
    private string $contractId = '';
    private string $description;
    private string $priority;
    private string $location = '';
    private string $assignedTo = '';
    private ?\DateTime $scheduledDate = null;
    private float $estimatedHours = 0.0;
    private float $actualHours = 0.0;
    private float $estimatedCost = 0.0;
    private float $actualCost = 0.0;
    private string $status = 'Open';
    private ?\DateTime $startedAt = null;
    private ?\DateTime $completedAt = null;
    private ?\DateTime $closedAt = null;
    private string $resolution = '';
    private string $customerFeedback = '';
    private string $technicianNotes = '';

    public function __construct(
        string $callId,
        string $customerId,
        string $description,
        string $priority
    ) {
        $this->callId = $callId;
        $this->customerId = $customerId;
        $this->description = $description;
        $this->priority = $priority;
    }

    public function getCallId(): string
    {
        return $this->callId;
    }

    public function getCustomerId(): string
    {
        return $this->customerId;
    }

    public function getContactPerson(): string
    {
        return $this->contactPerson;
    }

    public function setContactPerson(string $contactPerson): void
    {
        $this->contactPerson = $contactPerson;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function setPhone(string $phone): void
    {
        $this->phone = $phone;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getAssetId(): string
    {
        return $this->assetId;
    }

    public function setAssetId(string $assetId): void
    {
        $this->assetId = $assetId;
    }

    public function getContractId(): string
    {
        return $this->contractId;
    }

    public function setContractId(string $contractId): void
    {
        $this->contractId = $contractId;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getPriority(): string
    {
        return $this->priority;
    }

    public function setPriority(string $priority): void
    {
        $this->priority = $priority;
    }

    public function getLocation(): string
    {
        return $this->location;
    }

    public function setLocation(string $location): void
    {
        $this->location = $location;
    }

    public function getAssignedTo(): string
    {
        return $this->assignedTo;
    }

    public function setAssignedTo(string $assignedTo): void
    {
        $this->assignedTo = $assignedTo;
    }

    public function getScheduledDate(): ?\DateTime
    {
        return $this->scheduledDate;
    }

    public function setScheduledDate(?\DateTime $scheduledDate): void
    {
        $this->scheduledDate = $scheduledDate;
    }

    public function getEstimatedHours(): float
    {
        return $this->estimatedHours;
    }

    public function setEstimatedHours(float $estimatedHours): void
    {
        $this->estimatedHours = $estimatedHours;
    }

    public function getActualHours(): float
    {
        return $this->actualHours;
    }

    public function setActualHours(float $actualHours): void
    {
        $this->actualHours = $actualHours;
    }

    public function getEstimatedCost(): float
    {
        return $this->estimatedCost;
    }

    public function setEstimatedCost(float $estimatedCost): void
    {
        $this->estimatedCost = $estimatedCost;
    }

    public function getActualCost(): float
    {
        return $this->actualCost;
    }

    public function setActualCost(float $actualCost): void
    {
        $this->actualCost = $actualCost;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getStartedAt(): ?\DateTime
    {
        return $this->startedAt;
    }

    public function setStartedAt(?\DateTime $startedAt): void
    {
        $this->startedAt = $startedAt;
    }

    public function getCompletedAt(): ?\DateTime
    {
        return $this->completedAt;
    }

    public function setCompletedAt(?\DateTime $completedAt): void
    {
        $this->completedAt = $completedAt;
    }

    public function getClosedAt(): ?\DateTime
    {
        return $this->closedAt;
    }

    public function setClosedAt(?\DateTime $closedAt): void
    {
        $this->closedAt = $closedAt;
    }

    public function getResolution(): string
    {
        return $this->resolution;
    }

    public function setResolution(string $resolution): void
    {
        $this->resolution = $resolution;
    }

    public function getCustomerFeedback(): string
    {
        return $this->customerFeedback;
    }

    public function setCustomerFeedback(string $customerFeedback): void
    {
        $this->customerFeedback = $customerFeedback;
    }

    public function getTechnicianNotes(): string
    {
        return $this->technicianNotes;
    }

    public function setTechnicianNotes(string $technicianNotes): void
    {
        $this->technicianNotes = $technicianNotes;
    }

    /**
     * Check if service call is overdue
     *
     * @return bool
     */
    public function isOverdue(): bool
    {
        if (!$this->scheduledDate || in_array($this->status, ['Completed', 'Closed'])) {
            return false;
        }

        return $this->scheduledDate < new \DateTime();
    }

    /**
     * Get service call age in days
     *
     * @return int
     */
    public function getAgeInDays(): int
    {
        $startDate = $this->startedAt ?? new \DateTime(); // Use creation time if not started
        $now = new \DateTime();
        return $startDate->diff($now)->days;
    }

    /**
     * Check if service call is within SLA
     *
     * @param int $slaHours SLA in hours
     * @return bool
     */
    public function isWithinSLA(int $slaHours): bool
    {
        if (in_array($this->status, ['Completed', 'Closed'])) {
            return true; // Completed calls are within SLA
        }

        $startDate = $this->startedAt ?? new \DateTime();
        $slaDeadline = $startDate->add(new \DateInterval("PT{$slaHours}H"));
        $now = new \DateTime();

        return $now <= $slaDeadline;
    }
}

/**
 * Service Contract Entity
 *
 * Represents a service contract with a customer
 */
class ServiceContract
{
    private string $contractId;
    private string $customerId;
    private string $contractType;
    private string $description;
    private \DateTime $startDate;
    private \DateTime $endDate;
    private float $contractValue;
    private string $billingFrequency = 'Monthly';
    private string $responseTime = '24 hours';
    private string $coverage = '';
    private string $terms = '';
    private bool $autoRenew = false;
    private string $status = 'Active';

    public function __construct(
        string $contractId,
        string $customerId,
        string $contractType,
        string $description,
        \DateTime $startDate,
        \DateTime $endDate,
        float $contractValue
    ) {
        $this->contractId = $contractId;
        $this->customerId = $customerId;
        $this->contractType = $contractType;
        $this->description = $description;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->contractValue = $contractValue;
    }

    public function getContractId(): string
    {
        return $this->contractId;
    }

    public function getCustomerId(): string
    {
        return $this->customerId;
    }

    public function getContractType(): string
    {
        return $this->contractType;
    }

    public function setContractType(string $contractType): void
    {
        $this->contractType = $contractType;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getStartDate(): \DateTime
    {
        return $this->startDate;
    }

    public function setStartDate(\DateTime $startDate): void
    {
        $this->startDate = $startDate;
    }

    public function getEndDate(): \DateTime
    {
        return $this->endDate;
    }

    public function setEndDate(\DateTime $endDate): void
    {
        $this->endDate = $endDate;
    }

    public function getContractValue(): float
    {
        return $this->contractValue;
    }

    public function setContractValue(float $contractValue): void
    {
        $this->contractValue = $contractValue;
    }

    public function getBillingFrequency(): string
    {
        return $this->billingFrequency;
    }

    public function setBillingFrequency(string $billingFrequency): void
    {
        $this->billingFrequency = $billingFrequency;
    }

    public function getResponseTime(): string
    {
        return $this->responseTime;
    }

    public function setResponseTime(string $responseTime): void
    {
        $this->responseTime = $responseTime;
    }

    public function getCoverage(): string
    {
        return $this->coverage;
    }

    public function setCoverage(string $coverage): void
    {
        $this->coverage = $coverage;
    }

    public function getTerms(): string
    {
        return $this->terms;
    }

    public function setTerms(string $terms): void
    {
        $this->terms = $terms;
    }

    public function getAutoRenew(): bool
    {
        return $this->autoRenew;
    }

    public function setAutoRenew(bool $autoRenew): void
    {
        $this->autoRenew = $autoRenew;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    /**
     * Check if contract is active
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->status === 'Active' &&
               $this->startDate <= new \DateTime() &&
               $this->endDate >= new \DateTime();
    }

    /**
     * Check if contract is expired
     *
     * @return bool
     */
    public function isExpired(): bool
    {
        return $this->endDate < new \DateTime();
    }

    /**
     * Check if contract is expiring soon
     *
     * @param int $days Number of days to check
     * @return bool
     */
    public function isExpiringSoon(int $days = 30): bool
    {
        $warningDate = new \DateTime("+{$days} days");
        return $this->endDate <= $warningDate && $this->endDate >= new \DateTime();
    }

    /**
     * Get contract duration in months
     *
     * @return int
     */
    public function getDurationInMonths(): int
    {
        $interval = $this->startDate->diff($this->endDate);
        return $interval->y * 12 + $interval->m;
    }

    /**
     * Get monthly contract value
     *
     * @return float
     */
    public function getMonthlyValue(): float
    {
        $months = $this->getDurationInMonths();
        return $months > 0 ? $this->contractValue / $months : 0;
    }
}

/**
 * Service Call Activity Entity
 *
 * Represents an activity or work performed on a service call
 */
class ServiceCallActivity
{
    private string $activityId;
    private string $callId;
    private string $activityType;
    private string $description;
    private \DateTime $activityDate;
    private string $performedBy;
    private float $hours = 0.0;
    private float $cost = 0.0;
    private string $parts = '';

    public function __construct(
        string $activityId,
        string $callId,
        string $activityType,
        string $description,
        \DateTime $activityDate,
        string $performedBy
    ) {
        $this->activityId = $activityId;
        $this->callId = $callId;
        $this->activityType = $activityType;
        $this->description = $description;
        $this->activityDate = $activityDate;
        $this->performedBy = $performedBy;
    }

    public function getActivityId(): string
    {
        return $this->activityId;
    }

    public function getCallId(): string
    {
        return $this->callId;
    }

    public function getActivityType(): string
    {
        return $this->activityType;
    }

    public function setActivityType(string $activityType): void
    {
        $this->activityType = $activityType;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getActivityDate(): \DateTime
    {
        return $this->activityDate;
    }

    public function setActivityDate(\DateTime $activityDate): void
    {
        $this->activityDate = $activityDate;
    }

    public function getPerformedBy(): string
    {
        return $this->performedBy;
    }

    public function setPerformedBy(string $performedBy): void
    {
        $this->performedBy = $performedBy;
    }

    public function getHours(): float
    {
        return $this->hours;
    }

    public function setHours(float $hours): void
    {
        $this->hours = $hours;
    }

    public function getCost(): float
    {
        return $this->cost;
    }

    public function setCost(float $cost): void
    {
        $this->cost = $cost;
    }

    public function getParts(): string
    {
        return $this->parts;
    }

    public function setParts(string $parts): void
    {
        $this->parts = $parts;
    }

    /**
     * Check if activity is billable
     *
     * @return bool
     */
    public function isBillable(): bool
    {
        return $this->cost > 0;
    }

    /**
     * Get activity cost per hour
     *
     * @return float
     */
    public function getCostPerHour(): float
    {
        return $this->hours > 0 ? $this->cost / $this->hours : 0;
    }
}