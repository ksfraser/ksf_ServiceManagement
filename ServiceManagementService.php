<?php
/**
 * FrontAccounting Service Management Module
 *
 * Comprehensive service call management, contracts, and field service operations.
 *
 * @package FA\Modules\ServiceManagement
 * @version 1.0.0
 * @author FrontAccounting Team
 * @license GPL-3.0
 */

namespace FA\Modules\ServiceManagement;

use FA\Events\EventDispatcherInterface;
use FA\Database\DBALInterface;
use FA\Modules\AssetManagement\AssetService;
use FA\Modules\EmployeeManagement\EmployeeService;
use Psr\Log\LoggerInterface;

/**
 * Service Management Service
 *
 * Handles service calls, contracts, field service operations, and service analytics
 */
class ServiceManagementService
{
    private DBALInterface $db;
    private EventDispatcherInterface $events;
    private LoggerInterface $logger;
    private AssetService $assetService;
    private EmployeeService $employeeService;

    public function __construct(
        DBALInterface $db,
        EventDispatcherInterface $events,
        LoggerInterface $logger,
        AssetService $assetService,
        EmployeeService $employeeService
    ) {
        $this->db = $db;
        $this->events = $events;
        $this->logger = $logger;
        $this->assetService = $assetService;
        $this->employeeService = $employeeService;
    }

    /**
     * Create a service call
     *
     * @param array $serviceCallData Service call information
     * @return ServiceCall The created service call
     * @throws ServiceException
     */
    public function createServiceCall(array $serviceCallData): ServiceCall
    {
        $this->logger->info('Creating service call', [
            'customerId' => $serviceCallData['customerId'] ?? '',
            'priority' => $serviceCallData['priority'] ?? ''
        ]);

        $this->validateServiceCallData($serviceCallData);

        $callId = $this->getNextServiceCallId();

        $serviceCall = new ServiceCall(
            $callId,
            $serviceCallData['customerId'],
            $serviceCallData['description'],
            $serviceCallData['priority']
        );

        // Set optional fields
        if (isset($serviceCallData['contactPerson'])) {
            $serviceCall->setContactPerson($serviceCallData['contactPerson']);
        }
        if (isset($serviceCallData['phone'])) {
            $serviceCall->setPhone($serviceCallData['phone']);
        }
        if (isset($serviceCallData['email'])) {
            $serviceCall->setEmail($serviceCallData['email']);
        }
        if (isset($serviceCallData['assetId'])) {
            $serviceCall->setAssetId($serviceCallData['assetId']);
        }
        if (isset($serviceCallData['contractId'])) {
            $serviceCall->setContractId($serviceCallData['contractId']);
        }
        if (isset($serviceCallData['assignedTo'])) {
            $serviceCall->setAssignedTo($serviceCallData['assignedTo']);
        }
        if (isset($serviceCallData['scheduledDate'])) {
            $serviceCall->setScheduledDate(new \DateTime($serviceCallData['scheduledDate']));
        }
        if (isset($serviceCallData['estimatedHours'])) {
            $serviceCall->setEstimatedHours((float)$serviceCallData['estimatedHours']);
        }
        if (isset($serviceCallData['estimatedCost'])) {
            $serviceCall->setEstimatedCost((float)$serviceCallData['estimatedCost']);
        }
        if (isset($serviceCallData['location'])) {
            $serviceCall->setLocation($serviceCallData['location']);
        }

        // Save to database
        $this->saveServiceCall($serviceCall);

        $this->events->dispatch(new ServiceCallCreatedEvent($serviceCall));

        $this->logger->info('Service call created successfully', ['callId' => $callId]);

        return $serviceCall;
    }

    /**
     * Create a service contract
     *
     * @param array $contractData Contract information
     * @return ServiceContract The created contract
     * @throws ServiceException
     */
    public function createServiceContract(array $contractData): ServiceContract
    {
        $this->logger->info('Creating service contract', [
            'customerId' => $contractData['customerId'] ?? '',
            'contractType' => $contractData['contractType'] ?? ''
        ]);

        $this->validateContractData($contractData);

        $contractId = $this->getNextContractId();

        $contract = new ServiceContract(
            $contractId,
            $contractData['customerId'],
            $contractData['contractType'],
            $contractData['description'],
            new \DateTime($contractData['startDate']),
            new \DateTime($contractData['endDate']),
            (float)$contractData['contractValue']
        );

        // Set optional fields
        if (isset($contractData['billingFrequency'])) {
            $contract->setBillingFrequency($contractData['billingFrequency']);
        }
        if (isset($contractData['responseTime'])) {
            $contract->setResponseTime($contractData['responseTime']);
        }
        if (isset($contractData['coverage'])) {
            $contract->setCoverage($contractData['coverage']);
        }
        if (isset($contractData['terms'])) {
            $contract->setTerms($contractData['terms']);
        }
        if (isset($contractData['autoRenew'])) {
            $contract->setAutoRenew((bool)$contractData['autoRenew']);
        }

        // Save to database
        $this->saveServiceContract($contract);

        $this->events->dispatch(new ServiceContractCreatedEvent($contract));

        $this->logger->info('Service contract created successfully', ['contractId' => $contractId]);

        return $contract;
    }

    /**
     * Update service call status
     *
     * @param string $callId Service call ID
     * @param string $status New status
     * @param array $updateData Additional update data
     * @return ServiceCall Updated service call
     * @throws ServiceException
     */
    public function updateServiceCallStatus(string $callId, string $status, array $updateData = []): ServiceCall
    {
        $this->logger->info('Updating service call status', ['callId' => $callId, 'status' => $status]);

        $serviceCall = $this->getServiceCall($callId);

        $oldStatus = $serviceCall->getStatus();
        $serviceCall->setStatus($status);

        // Update timestamps based on status
        $now = new \DateTime();
        switch ($status) {
            case 'In Progress':
                if (!$serviceCall->getStartedAt()) {
                    $serviceCall->setStartedAt($now);
                }
                break;
            case 'Completed':
                $serviceCall->setCompletedAt($now);
                break;
            case 'Closed':
                if (!$serviceCall->getCompletedAt()) {
                    $serviceCall->setCompletedAt($now);
                }
                $serviceCall->setClosedAt($now);
                break;
        }

        // Update other fields if provided
        if (isset($updateData['resolution'])) {
            $serviceCall->setResolution($updateData['resolution']);
        }
        if (isset($updateData['actualHours'])) {
            $serviceCall->setActualHours((float)$updateData['actualHours']);
        }
        if (isset($updateData['actualCost'])) {
            $serviceCall->setActualCost((float)$updateData['actualCost']);
        }
        if (isset($updateData['customerFeedback'])) {
            $serviceCall->setCustomerFeedback($updateData['customerFeedback']);
        }

        $this->updateServiceCall($serviceCall);

        $this->events->dispatch(new ServiceCallStatusUpdatedEvent($serviceCall, $oldStatus));

        $this->logger->info('Service call status updated successfully', ['callId' => $callId, 'status' => $status]);

        return $serviceCall;
    }

    /**
     * Assign technician to service call
     *
     * @param string $callId Service call ID
     * @param string $technicianId Technician employee ID
     * @param array $assignmentData Assignment details
     * @throws ServiceException
     */
    public function assignTechnician(string $callId, string $technicianId, array $assignmentData = []): void
    {
        $this->logger->info('Assigning technician to service call', [
            'callId' => $callId,
            'technicianId' => $technicianId
        ]);

        // Validate service call and technician exist
        $serviceCall = $this->getServiceCall($callId);
        $this->employeeService->getEmployee($technicianId);

        $serviceCall->setAssignedTo($technicianId);

        if (isset($assignmentData['scheduledDate'])) {
            $serviceCall->setScheduledDate(new \DateTime($assignmentData['scheduledDate']));
        }
        if (isset($assignmentData['estimatedHours'])) {
            $serviceCall->setEstimatedHours((float)$assignmentData['estimatedHours']);
        }
        if (isset($assignmentData['notes'])) {
            $serviceCall->setTechnicianNotes($assignmentData['notes']);
        }

        $this->updateServiceCall($serviceCall);

        $this->events->dispatch(new TechnicianAssignedEvent($serviceCall, $technicianId));
    }

    /**
     * Record service call activity
     *
     * @param string $callId Service call ID
     * @param array $activityData Activity information
     * @return ServiceCallActivity The recorded activity
     * @throws ServiceException
     */
    public function recordServiceActivity(string $callId, array $activityData): ServiceCallActivity
    {
        $this->logger->info('Recording service call activity', ['callId' => $callId]);

        $this->validateActivityData($activityData);

        $activityId = $this->getNextActivityId();

        $activity = new ServiceCallActivity(
            $activityId,
            $callId,
            $activityData['activityType'],
            $activityData['description'],
            new \DateTime($activityData['activityDate']),
            $activityData['performedBy']
        );

        // Set optional fields
        if (isset($activityData['hours'])) {
            $activity->setHours((float)$activityData['hours']);
        }
        if (isset($activityData['cost'])) {
            $activity->setCost((float)$activityData['cost']);
        }
        if (isset($activityData['parts'])) {
            $activity->setParts($activityData['parts']);
        }

        $this->saveServiceActivity($activity);

        $this->events->dispatch(new ServiceActivityRecordedEvent($activity));

        $this->logger->info('Service activity recorded successfully', ['activityId' => $activityId]);

        return $activity;
    }

    /**
     * Get service call by ID
     *
     * @param string $callId Service call ID
     * @return ServiceCall
     * @throws ServiceException
     */
    public function getServiceCall(string $callId): ServiceCall
    {
        $sql = "SELECT * FROM service_calls WHERE call_id = ?";
        $result = $this->db->fetchAssoc($sql, [$callId]);

        if (!$result) {
            throw new ServiceException("Service call {$callId} not found");
        }

        $serviceCall = new ServiceCall(
            $result['call_id'],
            $result['customer_id'],
            $result['description'],
            $result['priority']
        );

        // Set additional fields
        $serviceCall->setContactPerson($result['contact_person'] ?? '');
        $serviceCall->setPhone($result['phone'] ?? '');
        $serviceCall->setEmail($result['email'] ?? '');
        $serviceCall->setAssetId($result['asset_id'] ?? '');
        $serviceCall->setContractId($result['contract_id'] ?? '');
        $serviceCall->setAssignedTo($result['assigned_to'] ?? '');
        $serviceCall->setLocation($result['location'] ?? '');
        $serviceCall->setStatus($result['status'] ?? 'Open');
        $serviceCall->setEstimatedHours((float)($result['estimated_hours'] ?? 0));
        $serviceCall->setActualHours((float)($result['actual_hours'] ?? 0));
        $serviceCall->setEstimatedCost((float)($result['estimated_cost'] ?? 0));
        $serviceCall->setActualCost((float)($result['actual_cost'] ?? 0));

        if ($result['scheduled_date']) {
            $serviceCall->setScheduledDate(new \DateTime($result['scheduled_date']));
        }
        if ($result['started_at']) {
            $serviceCall->setStartedAt(new \DateTime($result['started_at']));
        }
        if ($result['completed_at']) {
            $serviceCall->setCompletedAt(new \DateTime($result['completed_at']));
        }
        if ($result['closed_at']) {
            $serviceCall->setClosedAt(new \DateTime($result['closed_at']));
        }

        return $serviceCall;
    }

    /**
     * Get service contract by ID
     *
     * @param string $contractId Contract ID
     * @return ServiceContract
     * @throws ServiceException
     */
    public function getServiceContract(string $contractId): ServiceContract
    {
        $sql = "SELECT * FROM service_contracts WHERE contract_id = ?";
        $result = $this->db->fetchAssoc($sql, [$contractId]);

        if (!$result) {
            throw new ServiceException("Service contract {$contractId} not found");
        }

        $contract = new ServiceContract(
            $result['contract_id'],
            $result['customer_id'],
            $result['contract_type'],
            $result['description'],
            new \DateTime($result['start_date']),
            new \DateTime($result['end_date']),
            (float)$result['contract_value']
        );

        // Set additional fields
        $contract->setBillingFrequency($result['billing_frequency'] ?? 'Monthly');
        $contract->setResponseTime($result['response_time'] ?? '24 hours');
        $contract->setCoverage($result['coverage'] ?? '');
        $contract->setTerms($result['terms'] ?? '');
        $contract->setStatus($result['status'] ?? 'Active');
        $contract->setAutoRenew((bool)($result['auto_renew'] ?? false));

        return $contract;
    }

    /**
     * Get service calls by criteria
     *
     * @param array $criteria Search criteria
     * @return ServiceCall[]
     */
    public function getServiceCalls(array $criteria = []): array
    {
        $sql = "SELECT * FROM service_calls WHERE 1=1";
        $params = [];

        if (isset($criteria['customerId'])) {
            $sql .= " AND customer_id = ?";
            $params[] = $criteria['customerId'];
        }

        if (isset($criteria['status'])) {
            $sql .= " AND status = ?";
            $params[] = $criteria['status'];
        }

        if (isset($criteria['assignedTo'])) {
            $sql .= " AND assigned_to = ?";
            $params[] = $criteria['assignedTo'];
        }

        if (isset($criteria['priority'])) {
            $sql .= " AND priority = ?";
            $params[] = $criteria['priority'];
        }

        $sql .= " ORDER BY created_at DESC";

        $results = $this->db->fetchAll($sql, $params);

        $serviceCalls = [];
        foreach ($results as $result) {
            $serviceCall = new ServiceCall(
                $result['call_id'],
                $result['customer_id'],
                $result['description'],
                $result['priority']
            );

            // Set additional fields (simplified)
            $serviceCall->setStatus($result['status'] ?? 'Open');
            $serviceCall->setAssignedTo($result['assigned_to'] ?? '');
            $serviceCall->setEstimatedHours((float)($result['estimated_hours'] ?? 0));
            $serviceCall->setActualHours((float)($result['actual_hours'] ?? 0));

            $serviceCalls[] = $serviceCall;
        }

        return $serviceCalls;
    }

    /**
     * Get service call activities
     *
     * @param string $callId Service call ID
     * @return ServiceCallActivity[]
     */
    public function getServiceCallActivities(string $callId): array
    {
        $sql = "SELECT * FROM service_call_activities WHERE call_id = ? ORDER BY activity_date DESC";
        $results = $this->db->fetchAll($sql, [$callId]);

        $activities = [];
        foreach ($results as $result) {
            $activity = new ServiceCallActivity(
                $result['activity_id'],
                $result['call_id'],
                $result['activity_type'],
                $result['description'],
                new \DateTime($result['activity_date']),
                $result['performed_by']
            );

            $activity->setHours((float)($result['hours'] ?? 0));
            $activity->setCost((float)($result['cost'] ?? 0));
            $activity->setParts($result['parts'] ?? '');

            $activities[] = $activity;
        }

        return $activities;
    }

    /**
     * Get service analytics
     *
     * @param array $filters Date range and other filters
     * @return array Analytics data
     */
    public function getServiceAnalytics(array $filters = []): array
    {
        $this->logger->info('Getting service analytics');

        $dateFrom = $filters['dateFrom'] ?? date('Y-m-01');
        $dateTo = $filters['dateTo'] ?? date('Y-m-t');

        // Service call metrics
        $callMetrics = $this->getServiceCallMetrics($dateFrom, $dateTo);

        // Contract metrics
        $contractMetrics = $this->getContractMetrics();

        // Technician performance
        $technicianMetrics = $this->getTechnicianPerformanceMetrics($dateFrom, $dateTo);

        // Customer satisfaction
        $satisfactionMetrics = $this->getCustomerSatisfactionMetrics($dateFrom, $dateTo);

        return [
            'period' => ['from' => $dateFrom, 'to' => $dateTo],
            'calls' => $callMetrics,
            'contracts' => $contractMetrics,
            'technicians' => $technicianMetrics,
            'satisfaction' => $satisfactionMetrics
        ];
    }

    /**
     * Validate service call data
     *
     * @param array $data
     * @throws ServiceException
     */
    private function validateServiceCallData(array $data): void
    {
        if (empty($data['customerId'])) {
            throw new ServiceException("Customer ID is required");
        }

        if (empty($data['description'])) {
            throw new ServiceException("Service call description is required");
        }

        if (empty($data['priority'])) {
            throw new ServiceException("Priority is required");
        }

        $validPriorities = ['Low', 'Medium', 'High', 'Critical'];
        if (!in_array($data['priority'], $validPriorities)) {
            throw new ServiceException("Invalid priority. Must be one of: " . implode(', ', $validPriorities));
        }
    }

    /**
     * Validate contract data
     *
     * @param array $data
     * @throws ServiceException
     */
    private function validateContractData(array $data): void
    {
        if (empty($data['customerId'])) {
            throw new ServiceException("Customer ID is required");
        }

        if (empty($data['contractType'])) {
            throw new ServiceException("Contract type is required");
        }

        if (empty($data['description'])) {
            throw new ServiceException("Contract description is required");
        }

        if (empty($data['startDate'])) {
            throw new ServiceException("Start date is required");
        }

        if (empty($data['endDate'])) {
            throw new ServiceException("End date is required");
        }

        if (!isset($data['contractValue']) || $data['contractValue'] <= 0) {
            throw new ServiceException("Valid contract value is required");
        }

        $startDate = new \DateTime($data['startDate']);
        $endDate = new \DateTime($data['endDate']);

        if ($endDate <= $startDate) {
            throw new ServiceException("End date must be after start date");
        }
    }

    /**
     * Validate activity data
     *
     * @param array $data
     * @throws ServiceException
     */
    private function validateActivityData(array $data): void
    {
        if (empty($data['activityType'])) {
            throw new ServiceException("Activity type is required");
        }

        if (empty($data['description'])) {
            throw new ServiceException("Activity description is required");
        }

        if (empty($data['activityDate'])) {
            throw new ServiceException("Activity date is required");
        }

        if (empty($data['performedBy'])) {
            throw new ServiceException("Performed by is required");
        }
    }

    /**
     * Get next service call ID
     *
     * @return string
     */
    private function getNextServiceCallId(): string
    {
        $sql = "SELECT MAX(CAST(call_id AS UNSIGNED)) + 1 as next_id FROM service_calls";
        $result = $this->db->fetchAssoc($sql);

        return (string)($result['next_id'] ?? 1);
    }

    /**
     * Get next contract ID
     *
     * @return string
     */
    private function getNextContractId(): string
    {
        $sql = "SELECT MAX(CAST(contract_id AS UNSIGNED)) + 1 as next_id FROM service_contracts";
        $result = $this->db->fetchAssoc($sql);

        return (string)($result['next_id'] ?? 1);
    }

    /**
     * Get next activity ID
     *
     * @return string
     */
    private function getNextActivityId(): string
    {
        $sql = "SELECT MAX(CAST(activity_id AS UNSIGNED)) + 1 as next_id FROM service_call_activities";
        $result = $this->db->fetchAssoc($sql);

        return (string)($result['next_id'] ?? 1);
    }

    /**
     * Save service call to database
     *
     * @param ServiceCall $serviceCall
     */
    private function saveServiceCall(ServiceCall $serviceCall): void
    {
        $sql = "INSERT INTO service_calls (
                    call_id, customer_id, contact_person, phone, email,
                    asset_id, contract_id, description, priority, location,
                    assigned_to, scheduled_date, estimated_hours, estimated_cost,
                    status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $this->db->executeUpdate($sql, [
            $serviceCall->getCallId(),
            $serviceCall->getCustomerId(),
            $serviceCall->getContactPerson(),
            $serviceCall->getPhone(),
            $serviceCall->getEmail(),
            $serviceCall->getAssetId(),
            $serviceCall->getContractId(),
            $serviceCall->getDescription(),
            $serviceCall->getPriority(),
            $serviceCall->getLocation(),
            $serviceCall->getAssignedTo(),
            $serviceCall->getScheduledDate()?->format('Y-m-d'),
            $serviceCall->getEstimatedHours(),
            $serviceCall->getEstimatedCost(),
            $serviceCall->getStatus()
        ]);
    }

    /**
     * Save service contract to database
     *
     * @param ServiceContract $contract
     */
    private function saveServiceContract(ServiceContract $contract): void
    {
        $sql = "INSERT INTO service_contracts (
                    contract_id, customer_id, contract_type, description,
                    start_date, end_date, contract_value, billing_frequency,
                    response_time, coverage, terms, auto_renew, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $this->db->executeUpdate($sql, [
            $contract->getContractId(),
            $contract->getCustomerId(),
            $contract->getContractType(),
            $contract->getDescription(),
            $contract->getStartDate()->format('Y-m-d'),
            $contract->getEndDate()->format('Y-m-d'),
            $contract->getContractValue(),
            $contract->getBillingFrequency(),
            $contract->getResponseTime(),
            $contract->getCoverage(),
            $contract->getTerms(),
            $contract->getAutoRenew() ? 1 : 0,
            $contract->getStatus()
        ]);
    }

    /**
     * Save service activity to database
     *
     * @param ServiceCallActivity $activity
     */
    private function saveServiceActivity(ServiceCallActivity $activity): void
    {
        $sql = "INSERT INTO service_call_activities (
                    activity_id, call_id, activity_type, description,
                    activity_date, performed_by, hours, cost, parts
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $this->db->executeUpdate($sql, [
            $activity->getActivityId(),
            $activity->getCallId(),
            $activity->getActivityType(),
            $activity->getDescription(),
            $activity->getActivityDate()->format('Y-m-d H:i:s'),
            $activity->getPerformedBy(),
            $activity->getHours(),
            $activity->getCost(),
            $activity->getParts()
        ]);
    }

    /**
     * Update service call in database
     *
     * @param ServiceCall $serviceCall
     */
    private function updateServiceCall(ServiceCall $serviceCall): void
    {
        $sql = "UPDATE service_calls SET
                    contact_person = ?, phone = ?, email = ?, asset_id = ?,
                    contract_id = ?, assigned_to = ?, scheduled_date = ?,
                    estimated_hours = ?, actual_hours = ?, estimated_cost = ?,
                    actual_cost = ?, status = ?, started_at = ?, completed_at = ?,
                    closed_at = ?, resolution = ?, customer_feedback = ?,
                    technician_notes = ?
                WHERE call_id = ?";

        $this->db->executeUpdate($sql, [
            $serviceCall->getContactPerson(),
            $serviceCall->getPhone(),
            $serviceCall->getEmail(),
            $serviceCall->getAssetId(),
            $serviceCall->getContractId(),
            $serviceCall->getAssignedTo(),
            $serviceCall->getScheduledDate()?->format('Y-m-d'),
            $serviceCall->getEstimatedHours(),
            $serviceCall->getActualHours(),
            $serviceCall->getEstimatedCost(),
            $serviceCall->getActualCost(),
            $serviceCall->getStatus(),
            $serviceCall->getStartedAt()?->format('Y-m-d H:i:s'),
            $serviceCall->getCompletedAt()?->format('Y-m-d H:i:s'),
            $serviceCall->getClosedAt()?->format('Y-m-d H:i:s'),
            $serviceCall->getResolution(),
            $serviceCall->getCustomerFeedback(),
            $serviceCall->getTechnicianNotes(),
            $serviceCall->getCallId()
        ]);
    }

    /**
     * Get service call metrics
     *
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     */
    private function getServiceCallMetrics(string $dateFrom, string $dateTo): array
    {
        $sql = "SELECT
                    COUNT(*) as total_calls,
                    COUNT(CASE WHEN status = 'Completed' THEN 1 END) as completed_calls,
                    COUNT(CASE WHEN status = 'Open' THEN 1 END) as open_calls,
                    AVG(CASE WHEN actual_hours > 0 THEN actual_hours END) as avg_resolution_time,
                    AVG(CASE WHEN actual_cost > 0 THEN actual_cost END) as avg_cost
                FROM service_calls
                WHERE created_at BETWEEN ? AND ?";

        $result = $this->db->fetchAssoc($sql, [$dateFrom, $dateTo]);

        return [
            'total' => (int)($result['total_calls'] ?? 0),
            'completed' => (int)($result['completed_calls'] ?? 0),
            'open' => (int)($result['open_calls'] ?? 0),
            'completion_rate' => $result['total_calls'] > 0 ? ($result['completed_calls'] / $result['total_calls']) * 100 : 0,
            'avg_resolution_hours' => round((float)($result['avg_resolution_time'] ?? 0), 2),
            'avg_cost' => round((float)($result['avg_cost'] ?? 0), 2)
        ];
    }

    /**
     * Get contract metrics
     *
     * @return array
     */
    private function getContractMetrics(): array
    {
        $sql = "SELECT
                    COUNT(*) as total_contracts,
                    COUNT(CASE WHEN status = 'Active' THEN 1 END) as active_contracts,
                    SUM(contract_value) as total_value,
                    AVG(contract_value) as avg_value
                FROM service_contracts";

        $result = $this->db->fetchAssoc($sql);

        return [
            'total' => (int)($result['total_contracts'] ?? 0),
            'active' => (int)($result['active_contracts'] ?? 0),
            'total_value' => round((float)($result['total_value'] ?? 0), 2),
            'avg_value' => round((float)($result['avg_value'] ?? 0), 2)
        ];
    }

    /**
     * Get technician performance metrics
     *
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     */
    private function getTechnicianPerformanceMetrics(string $dateFrom, string $dateTo): array
    {
        $sql = "SELECT
                    assigned_to,
                    COUNT(*) as total_calls,
                    COUNT(CASE WHEN status = 'Completed' THEN 1 END) as completed_calls,
                    AVG(CASE WHEN actual_hours > 0 THEN actual_hours END) as avg_resolution_time,
                    SUM(actual_cost) as total_cost
                FROM service_calls
                WHERE assigned_to IS NOT NULL
                AND created_at BETWEEN ? AND ?
                GROUP BY assigned_to
                ORDER BY total_calls DESC";

        $results = $this->db->fetchAll($sql, [$dateFrom, $dateTo]);

        $technicians = [];
        foreach ($results as $result) {
            $technicians[] = [
                'technician_id' => $result['assigned_to'],
                'total_calls' => (int)$result['total_calls'],
                'completed_calls' => (int)$result['completed_calls'],
                'completion_rate' => $result['total_calls'] > 0 ? ($result['completed_calls'] / $result['total_calls']) * 100 : 0,
                'avg_resolution_hours' => round((float)($result['avg_resolution_time'] ?? 0), 2),
                'total_cost' => round((float)($result['total_cost'] ?? 0), 2)
            ];
        }

        return $technicians;
    }

    /**
     * Get customer satisfaction metrics
     *
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     */
    private function getCustomerSatisfactionMetrics(string $dateFrom, string $dateTo): array
    {
        $sql = "SELECT
                    AVG(CASE
                        WHEN customer_feedback = 'Very Satisfied' THEN 5
                        WHEN customer_feedback = 'Satisfied' THEN 4
                        WHEN customer_feedback = 'Neutral' THEN 3
                        WHEN customer_feedback = 'Dissatisfied' THEN 2
                        WHEN customer_feedback = 'Very Dissatisfied' THEN 1
                        ELSE NULL
                    END) as avg_satisfaction,
                    COUNT(CASE WHEN customer_feedback IS NOT NULL THEN 1 END) as feedback_count
                FROM service_calls
                WHERE status = 'Closed'
                AND closed_at BETWEEN ? AND ?";

        $result = $this->db->fetchAssoc($sql, [$dateFrom, $dateTo]);

        return [
            'avg_rating' => round((float)($result['avg_satisfaction'] ?? 0), 2),
            'feedback_count' => (int)($result['feedback_count'] ?? 0),
            'response_rate' => 0 // Would need total closed calls for accurate calculation
        ];
    }
}