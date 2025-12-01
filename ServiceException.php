<?php
/**
 * FrontAccounting Service Management Exceptions
 *
 * Custom exception classes for service management functionality.
 *
 * @package FA\Modules\ServiceManagement
 * @version 1.0.0
 * @author FrontAccounting Team
 * @license GPL-3.0
 */

namespace FA\Modules\ServiceManagement;

/**
 * Base Service Management Exception
 */
class ServiceException extends \Exception
{
    protected $context;

    public function __construct(string $message, array $context = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->context = $context;
    }

    public function getContext(): array
    {
        return $this->context;
    }
}

/**
 * Service Call Not Found Exception
 */
class ServiceCallNotFoundException extends ServiceException
{
    public function __construct(string $callId, array $context = [])
    {
        $message = "Service call with ID '{$callId}' not found.";
        parent::__construct($message, array_merge($context, ['call_id' => $callId]));
    }
}

/**
 * Service Contract Not Found Exception
 */
class ServiceContractNotFoundException extends ServiceException
{
    public function __construct(string $contractId, array $context = [])
    {
        $message = "Service contract with ID '{$contractId}' not found.";
        parent::__construct($message, array_merge($context, ['contract_id' => $contractId]));
    }
}

/**
 * Invalid Service Call Status Exception
 */
class InvalidServiceCallStatusException extends ServiceException
{
    public function __construct(string $status, array $validStatuses = [], array $context = [])
    {
        $validStatusesStr = implode(', ', $validStatuses);
        $message = "Invalid service call status '{$status}'. Valid statuses are: {$validStatusesStr}";
        parent::__construct($message, array_merge($context, [
            'status' => $status,
            'valid_statuses' => $validStatuses
        ]));
    }
}

/**
 * Service Call Already Closed Exception
 */
class ServiceCallAlreadyClosedException extends ServiceException
{
    public function __construct(string $callId, array $context = [])
    {
        $message = "Service call '{$callId}' is already closed and cannot be modified.";
        parent::__construct($message, array_merge($context, ['call_id' => $callId]));
    }
}

/**
 * Technician Not Available Exception
 */
class TechnicianNotAvailableException extends ServiceException
{
    public function __construct(string $technicianId, string $date, array $context = [])
    {
        $message = "Technician '{$technicianId}' is not available on {$date}.";
        parent::__construct($message, array_merge($context, [
            'technician_id' => $technicianId,
            'date' => $date
        ]));
    }
}

/**
 * Service Contract Expired Exception
 */
class ServiceContractExpiredException extends ServiceException
{
    public function __construct(string $contractId, array $context = [])
    {
        $message = "Service contract '{$contractId}' has expired.";
        parent::__construct($message, array_merge($context, ['contract_id' => $contractId]));
    }
}

/**
 * Invalid Service Priority Exception
 */
class InvalidServicePriorityException extends ServiceException
{
    public function __construct(string $priority, array $validPriorities = [], array $context = [])
    {
        $validPrioritiesStr = implode(', ', $validPriorities);
        $message = "Invalid service priority '{$priority}'. Valid priorities are: {$validPrioritiesStr}";
        parent::__construct($message, array_merge($context, [
            'priority' => $priority,
            'valid_priorities' => $validPriorities
        ]));
    }
}

/**
 * Service Activity Validation Exception
 */
class ServiceActivityValidationException extends ServiceException
{
    public function __construct(string $message, array $context = [])
    {
        parent::__construct($message, $context);
    }
}

/**
 * Service Contract Validation Exception
 */
class ServiceContractValidationException extends ServiceException
{
    public function __construct(string $message, array $context = [])
    {
        parent::__construct($message, $context);
    }
}

/**
 * Service Call Validation Exception
 */
class ServiceCallValidationException extends ServiceException
{
    public function __construct(string $message, array $context = [])
    {
        parent::__construct($message, $context);
    }
}

/**
 * Service Analytics Exception
 */
class ServiceAnalyticsException extends ServiceException
{
    public function __construct(string $message, array $context = [])
    {
        parent::__construct($message, $context);
    }
}