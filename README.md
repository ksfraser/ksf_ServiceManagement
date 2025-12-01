# Service Management Module for FrontAccounting

Comprehensive service call management, contracts, and field service operations for service-based businesses.

## Features

- **Service Calls**: Complete service request lifecycle management with priority levels, status tracking, and SLA monitoring
- **Contract Management**: Service contract creation, renewal, and SLA enforcement
- **Field Service Operations**: Technician scheduling, dispatch, and mobile integration
- **Service History**: Complete audit trail of all service activities per customer/asset
- **Preventive Maintenance**: Scheduled maintenance planning and automated notifications
- **Service Analytics**: Performance metrics, profitability analysis, and reporting
- **Asset Integration**: Seamless integration with Asset Management module
- **Employee Integration**: Technician assignment from Employee Management module

## Requirements

- FrontAccounting 2.4+
- PHP 8.0+
- Doctrine DBAL
- PSR-14 Event Dispatcher
- PSR-3 Logger

## Installation

1. Copy the ServiceManagement module to your FrontAccounting modules directory:
   ```bash
   cp -r ServiceManagement /path/to/frontaccounting/modules/
   ```

2. Install dependencies via Composer:
   ```bash
   composer require doctrine/dbal psr/event-dispatcher psr/log
   ```

3. Run the database migration:
   ```bash
   php modules/ServiceManagement/install.php
   ```

4. Enable the module in FrontAccounting admin panel

## Database Schema

### service_calls
```sql
CREATE TABLE service_calls (
    call_id VARCHAR(20) PRIMARY KEY,
    customer_id INT NOT NULL,
    asset_id INT,
    contract_id VARCHAR(20),
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    status ENUM('open', 'assigned', 'in_progress', 'on_hold', 'resolved', 'closed') DEFAULT 'open',
    title VARCHAR(255) NOT NULL,
    description TEXT,
    technician_id INT,
    scheduled_date DATETIME,
    completed_date DATETIME,
    estimated_hours DECIMAL(5,2),
    actual_hours DECIMAL(5,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES debtors_master(debtor_no),
    FOREIGN KEY (asset_id) REFERENCES fixed_assets(asset_id),
    FOREIGN KEY (contract_id) REFERENCES service_contracts(contract_id)
);
```

### service_contracts
```sql
CREATE TABLE service_contracts (
    contract_id VARCHAR(20) PRIMARY KEY,
    customer_id INT NOT NULL,
    asset_id INT,
    contract_type ENUM('warranty', 'maintenance', 'support', 'custom') DEFAULT 'maintenance',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    sla_response_hours INT DEFAULT 24,
    sla_resolution_hours INT DEFAULT 72,
    monthly_fee DECIMAL(10,2),
    status ENUM('active', 'expired', 'cancelled') DEFAULT 'active',
    terms TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES debtors_master(debtor_no),
    FOREIGN KEY (asset_id) REFERENCES fixed_assets(asset_id)
);
```

### service_call_activities
```sql
CREATE TABLE service_call_activities (
    activity_id VARCHAR(20) PRIMARY KEY,
    call_id VARCHAR(20) NOT NULL,
    technician_id INT NOT NULL,
    activity_type ENUM('note', 'status_change', 'assignment', 'resolution', 'parts_used', 'time_entry') DEFAULT 'note',
    description TEXT,
    time_spent DECIMAL(5,2),
    parts_cost DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (call_id) REFERENCES service_calls(call_id),
    FOREIGN KEY (technician_id) REFERENCES employees(employee_id)
);
```

## Usage Examples

### Creating a Service Call

```php
use FA\Modules\ServiceManagement\ServiceManagementService;
use FA\Modules\ServiceManagement\ServiceCall;

$service = new ServiceManagementService($dbal, $eventDispatcher, $logger);

$callData = [
    'customer_id' => 123,
    'asset_id' => 456,
    'priority' => 'high',
    'title' => 'Urgent Equipment Repair',
    'description' => 'Equipment is not functioning properly',
    'scheduled_date' => '2024-01-15 10:00:00'
];

try {
    $serviceCall = $service->createServiceCall($callData);
    echo "Service call created: " . $serviceCall->getCallId();
} catch (ServiceCallValidationException $e) {
    echo "Validation error: " . $e->getMessage();
}
```

### Creating a Service Contract

```php
use FA\Modules\ServiceManagement\ServiceManagementService;

$service = new ServiceManagementService($dbal, $eventDispatcher, $logger);

$contractData = [
    'customer_id' => 123,
    'asset_id' => 456,
    'contract_type' => 'maintenance',
    'start_date' => '2024-01-01',
    'end_date' => '2024-12-31',
    'sla_response_hours' => 4,
    'sla_resolution_hours' => 24,
    'monthly_fee' => 500.00,
    'terms' => 'Annual maintenance contract for equipment servicing'
];

try {
    $contract = $service->createServiceContract($contractData);
    echo "Contract created: " . $contract->getContractId();
} catch (ServiceContractValidationException $e) {
    echo "Validation error: " . $e->getMessage();
}
```

### Assigning a Technician

```php
use FA\Modules\ServiceManagement\ServiceManagementService;

$service = new ServiceManagementService($dbal, $eventDispatcher, $logger);

try {
    $service->assignTechnician('SC-2024-001', 789, '2024-01-15 10:00:00');
    echo "Technician assigned successfully";
} catch (TechnicianNotAvailableException $e) {
    echo "Technician not available: " . $e->getMessage();
}
```

### Recording Service Activity

```php
use FA\Modules\ServiceManagement\ServiceManagementService;

$service = new ServiceManagementService($dbal, $eventDispatcher, $logger);

$activityData = [
    'call_id' => 'SC-2024-001',
    'technician_id' => 789,
    'activity_type' => 'time_entry',
    'description' => 'Diagnosed and repaired equipment fault',
    'time_spent' => 2.5,
    'parts_cost' => 150.00
];

try {
    $activity = $service->recordServiceActivity($activityData);
    echo "Activity recorded: " . $activity->getActivityId();
} catch (ServiceActivityValidationException $e) {
    echo "Validation error: " . $e->getMessage();
}
```

### Getting Service Analytics

```php
use FA\Modules\ServiceManagement\ServiceManagementService;

$service = new ServiceManagementService($dbal, $eventDispatcher, $logger);

try {
    $analytics = $service->getServiceAnalytics('2024-01-01', '2024-01-31');

    echo "Total Calls: " . $analytics['calls']['total'] . "\n";
    echo "Completion Rate: " . $analytics['calls']['completion_rate'] . "%\n";
    echo "Average Resolution Time: " . $analytics['calls']['avg_resolution_hours'] . " hours\n";
    echo "Total Revenue: $" . $analytics['revenue']['total'] . "\n";
} catch (ServiceAnalyticsException $e) {
    echo "Analytics error: " . $e->getMessage();
}
```

## API Reference

### ServiceManagementService

#### Methods

- `createServiceCall(array $data): ServiceCall` - Create a new service call
- `getServiceCall(string $callId): ServiceCall` - Retrieve a service call
- `updateServiceCallStatus(string $callId, string $status, array $context = []): ServiceCall` - Update call status
- `assignTechnician(string $callId, int $technicianId, string $scheduledDate): ServiceCall` - Assign technician
- `createServiceContract(array $data): ServiceContract` - Create service contract
- `getServiceContract(string $contractId): ServiceContract` - Retrieve contract
- `recordServiceActivity(array $data): ServiceCallActivity` - Record service activity
- `getServiceAnalytics(string $fromDate, string $toDate): array` - Get analytics data
- `getOverdueCalls(): array` - Get overdue service calls
- `getExpiringContracts(int $daysAhead = 30): array` - Get expiring contracts

### Events

- `ServiceCallCreatedEvent` - Fired when a service call is created
- `ServiceCallStatusUpdatedEvent` - Fired when call status changes
- `TechnicianAssignedEvent` - Fired when technician is assigned
- `ServiceContractCreatedEvent` - Fired when contract is created
- `ServiceActivityRecordedEvent` - Fired when activity is recorded
- `ServiceCallOverdueEvent` - Fired for overdue calls
- `ServiceContractExpiringEvent` - Fired for expiring contracts
- `ServiceAnalyticsGeneratedEvent` - Fired when analytics are generated

### Exceptions

- `ServiceCallNotFoundException` - Service call not found
- `ServiceContractNotFoundException` - Contract not found
- `InvalidServiceCallStatusException` - Invalid status transition
- `ServiceCallAlreadyClosedException` - Attempt to modify closed call
- `TechnicianNotAvailableException` - Technician scheduling conflict
- `ServiceContractExpiredException` - Contract has expired
- `InvalidServicePriorityException` - Invalid priority value
- `ServiceCallValidationException` - Validation error for calls
- `ServiceContractValidationException` - Validation error for contracts
- `ServiceActivityValidationException` - Validation error for activities
- `ServiceAnalyticsException` - Analytics processing error

## Configuration

### SLA Settings

Configure default SLA values in `config.php`:

```php
$config['service_management'] = [
    'default_response_hours' => 24,
    'default_resolution_hours' => 72,
    'critical_priority_response_hours' => 2,
    'high_priority_response_hours' => 4,
    'medium_priority_response_hours' => 24,
    'low_priority_response_hours' => 48
];
```

### Notification Settings

Configure email notifications for service events:

```php
$config['service_management']['notifications'] = [
    'overdue_calls' => true,
    'expiring_contracts' => true,
    'new_assignments' => true,
    'status_changes' => true
];
```

## Integration Points

### Asset Management Integration

The ServiceManagement module integrates with the AssetManagement module to:
- Link service calls to specific assets
- Track service history per asset
- Schedule preventive maintenance based on asset data
- Update asset status based on service activities

### Employee Management Integration

Integration with EmployeeManagement module provides:
- Technician availability and scheduling
- Employee skill tracking for service assignments
- Time tracking integration for service activities
- Performance metrics for technicians

### General Ledger Integration

Service activities can post to GL accounts:
- Service revenue recognition
- Parts cost accounting
- Technician time costing
- Contract revenue amortization

## Testing

Run the test suite:

```bash
php run-tests.php --module=ServiceManagement
```

Run specific test files:

```bash
php vendor/bin/phpunit modules/ServiceManagement/tests/
```

## Future Development

- **IoT Integration**: Predictive maintenance using sensor data
- **Route Optimization**: AI-powered field technician routing
- **Customer Portal**: Self-service scheduling and status tracking
- **Mobile App**: Native mobile application for field technicians
- **AI Recommendations**: Intelligent service scheduling and resource allocation
- **Advanced Analytics**: Machine learning for service prediction and optimization

## License

GPL-3.0

## Support

For support and documentation, visit the FrontAccounting community forums or GitHub repository.