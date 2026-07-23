<?php

namespace Tests\Unit\Services;

use App\Models\Warehouse;
use App\Repositories\WarehouseRepository;
use App\Services\WarehouseService;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class WarehouseServiceTest extends TestCase
{
    private WarehouseService $service;
    private MockInterface $warehouseRepo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->warehouseRepo = Mockery::mock(WarehouseRepository::class);
        $this->service       = new WarehouseService($this->warehouseRepo);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function test_get_all_delegates_to_repository(): void
    {
        $this->warehouseRepo->shouldReceive('getAll')
            ->with(['*'], 10)
            ->once()
            ->andReturn(collect([]));

        $result = $this->service->getAll(['*']);

        $this->assertNotNull($result);
    }

    /** @test */
    public function test_get_by_id_delegates_to_repository(): void
    {
        $warehouse = (object) ['id' => 1, 'name' => 'Test Warehouse'];

        $this->warehouseRepo->shouldReceive('getById')
            ->with(1, ['*'])
            ->once()
            ->andReturn($warehouse);

        $result = $this->service->getById(1, ['*']);

        $this->assertEquals('Test Warehouse', $result->name);
    }

    /** @test */
    public function test_create_delegates_to_repository_without_photo(): void
    {
        $data = ['name' => 'New Warehouse', 'address' => 'Jl. Test', 'phone' => '021123'];

        $this->warehouseRepo->shouldReceive('create')
            ->with($data)
            ->once()
            ->andReturn((object) array_merge($data, ['id' => 1]));

        $result = $this->service->create($data);

        $this->assertEquals('New Warehouse', $result->name);
    }

    /** @test */
    public function test_delete_delegates_to_repository(): void
    {
        $warehouse = (object) ['id' => 1, 'photo' => null];

        $this->warehouseRepo->shouldReceive('getById')
            ->with(1, ['*'])
            ->once()
            ->andReturn($warehouse);

        $this->warehouseRepo->shouldReceive('delete')
            ->with(1)
            ->once();

        $this->service->delete(1);
    }
}
