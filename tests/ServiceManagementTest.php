<?php
/**
 * Service Management Module Tests
 *
 * Basic tests for ServiceManagement module functionality.
 *
 * @package FA\Modules\ServiceManagement
 * @version 1.0.0
 */

namespace FA\Modules\ServiceManagement;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * ServiceManagementService Test
 */
class ServiceManagementServiceTest extends TestCase
{
    /** @var MockObject */
    private $dbal;

    /** @var MockObject */
    private $eventDispatcher;

    /** @var MockObject */
    private $logger;

    /** @var ServiceManagementService */
    private $service;

    protected function setUp(): void
    {
        $this->dbal = $this->createMock(\Doctrine\DBAL\Connection::class);
        $this->eventDispatcher = $this->createMock(\Psr\EventDispatcher\EventDispatcherInterface::class);
        $this->logger = $this->createMock(\Psr\Log\LoggerInterface::class);

        $this->service = new ServiceManagementService(
            $this->dbal,
            $this->eventDispatcher,
            $this->logger
        );
    }

    public function testCreateServiceCall()
    {
        $callData = [
            'customer_id' => 123,
            'asset_id' => 456,
            'priority' => 'high',
            'title' => 'Test Service Call',
            'description' => 'Test description',
            'scheduled_date' => '2024-01-15 10:00:00'
        ];

        $this->dbal->expects($this->once())
            ->method('insert')
            ->with('service_calls', $this->callback(function($data) {
                return isset($data['call_id']) && isset($data['created_at']);
            }))
            ->willReturn(1);

        $this->eventDispatcher->expects($this->once())
            ->method('dispatch')
            ->with($this->isInstanceOf(ServiceCallCreatedEvent::class));

        $serviceCall = $this->service->createServiceCall($callData);

        $this->assertInstanceOf(ServiceCall::class, $serviceCall);
        $this->assertEquals('Test Service Call', $serviceCall->getTitle());
        $this->assertEquals('high', $serviceCall->getPriority());
        $this->assertEquals('open', $serviceCall->getStatus());
    }

    public function testCreateServiceContract()
    {
        $contractData = [
            'customer_id' => 123,
            'asset_id' => 456,
            'contract_type' => 'maintenance',
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
            'sla_response_hours' => 4,
            'sla_resolution_hours' => 24,
            'monthly_fee' => 500.00,
            'terms' => 'Test contract terms'
        ];

        $this->dbal->expects($this->once())
            ->method('insert')
            ->with('service_contracts', $this->callback(function($data) {
                return isset($data['contract_id']) && isset($data['created_at']);
            }))
            ->willReturn(1);

        $this->eventDispatcher->expects($this->once())
            ->method('dispatch')
            ->with($this->isInstanceOf(ServiceContractCreatedEvent::class));

        $contract = $this->service->createServiceContract($contractData);

        $this->assertInstanceOf(ServiceContract::class, $contract);
        $this->assertEquals('maintenance', $contract->getContractType());
        $this->assertEquals(500.00, $contract->getMonthlyFee());
        $this->assertEquals('active', $contract->getStatus());
    }

    public function testUpdateServiceCallStatus()
    {
        $callId = 'SC-2024-001';

        $this->dbal->expects($this->once())
            ->method('fetchAssociative')
            ->with('SELECT * FROM service_calls WHERE call_id = ?', [$callId])
            ->willReturn([
                'call_id' => $callId,
                'status' => 'open',
                'title' => 'Test Call',
                'customer_id' => 123
            ]);

        $this->dbal->expects($this->once())
            ->method('update')
            ->with('service_calls', ['status' => 'in_progress'], ['call_id' => $callId])
            ->willReturn(1);

        $this->eventDispatcher->expects($this->once())
            ->method('dispatch')
            ->with($this->isInstanceOf(ServiceCallStatusUpdatedEvent::class));

        $serviceCall = $this->service->updateServiceCallStatus($callId, 'in_progress');

        $this->assertInstanceOf(ServiceCall::class, $serviceCall);
        $this->assertEquals('in_progress', $serviceCall->getStatus());
    }

    public function testServiceCallNotFound()
    {
        $this->expectException(ServiceCallNotFoundException::class);

        $this->dbal->expects($this->once())
            ->method('fetchAssociative')
            ->willReturn(false);

        $this->service->getServiceCall('INVALID-ID');
    }

    public function testInvalidServiceCallStatus()
    {
        $this->expectException(InvalidServiceCallStatusException::class);

        $this->service->updateServiceCallStatus('SC-2024-001', 'invalid_status');
    }

    public function testServiceCallValidation()
    {
        $this->expectException(ServiceCallValidationException::class);

        $invalidData = [
            'customer_id' => '', // Invalid empty customer_id
            'title' => '', // Invalid empty title
        ];

        $this->service->createServiceCall($invalidData);
    }
}

/**
 * ServiceCall Entity Test
 */
class ServiceCallTest extends TestCase
{
    public function testServiceCallCreation()
    {
        $data = [
            'call_id' => 'SC-2024-001',
            'customer_id' => 123,
            'asset_id' => 456,
            'priority' => 'high',
            'status' => 'open',
            'title' => 'Test Service Call',
            'description' => 'Test description',
            'technician_id' => 789,
            'scheduled_date' => '2024-01-15 10:00:00',
            'completed_date' => null,
            'estimated_hours' => 2.5,
            'actual_hours' => null,
            'created_at' => '2024-01-10 09:00:00',
            'updated_at' => '2024-01-10 09:00:00'
        ];

        $serviceCall = new ServiceCall($data);

        $this->assertEquals('SC-2024-001', $serviceCall->getCallId());
        $this->assertEquals(123, $serviceCall->getCustomerId());
        $this->assertEquals(456, $serviceCall->getAssetId());
        $this->assertEquals('high', $serviceCall->getPriority());
        $this->assertEquals('open', $serviceCall->getStatus());
        $this->assertEquals('Test Service Call', $serviceCall->getTitle());
        $this->assertEquals(2.5, $serviceCall->getEstimatedHours());
    }

    public function testServiceCallToArray()
    {
        $data = [
            'call_id' => 'SC-2024-001',
            'customer_id' => 123,
            'priority' => 'high',
            'status' => 'open',
            'title' => 'Test Service Call'
        ];

        $serviceCall = new ServiceCall($data);
        $array = $serviceCall->toArray();

        $this->assertIsArray($array);
        $this->assertEquals('SC-2024-001', $array['call_id']);
        $this->assertEquals('Test Service Call', $array['title']);
    }
}

/**
 * ServiceContract Entity Test
 */
class ServiceContractTest extends TestCase
{
    public function testServiceContractCreation()
    {
        $data = [
            'contract_id' => 'SC-2024-001',
            'customer_id' => 123,
            'asset_id' => 456,
            'contract_type' => 'maintenance',
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
            'sla_response_hours' => 4,
            'sla_resolution_hours' => 24,
            'monthly_fee' => 500.00,
            'status' => 'active',
            'terms' => 'Test contract terms',
            'created_at' => '2024-01-01 00:00:00',
            'updated_at' => '2024-01-01 00:00:00'
        ];

        $contract = new ServiceContract($data);

        $this->assertEquals('SC-2024-001', $contract->getContractId());
        $this->assertEquals('maintenance', $contract->getContractType());
        $this->assertEquals(500.00, $contract->getMonthlyFee());
        $this->assertEquals('active', $contract->getStatus());
        $this->assertTrue($contract->isActive());
        $this->assertFalse($contract->isExpired());
    }

    public function testServiceContractToArray()
    {
        $data = [
            'contract_id' => 'SC-2024-001',
            'contract_type' => 'maintenance',
            'monthly_fee' => 500.00,
            'status' => 'active'
        ];

        $contract = new ServiceContract($data);
        $array = $contract->toArray();

        $this->assertIsArray($array);
        $this->assertEquals('SC-2024-001', $array['contract_id']);
        $this->assertEquals(500.00, $array['monthly_fee']);
    }
}