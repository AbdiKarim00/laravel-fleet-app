<?php

namespace Tests\Unit\Models;

use App\Models\Vehicle;
use Tests\TestCase;

class VehicleScopesTest extends TestCase
{

    // Test static methods that don't require database

    public function test_normalize_condition_counts_static_method()
    {
        $counts = [
            Vehicle::CONDITION_SERVICEABLE => 5,
            Vehicle::CONDITION_UNSERVICEABLE => 3,
            Vehicle::CONDITION_MARKED_FOR_DISPOSAL => 2,
            Vehicle::CONDITION_UNKNOWN => 1
        ];
        
        $normalized = Vehicle::normalizeConditionCounts($counts);
        
        $this->assertEquals([
            'serviceable' => 5,
            'unserviceable' => 3,
            'maintenance' => 3, // Should be same as unserviceable
            'marked_for_disposal' => 2,
            'unknown' => 1
        ], $normalized);
    }

    public function test_get_valid_conditions_static_method()
    {
        $conditions = Vehicle::getValidConditions();
        
        $this->assertIsArray($conditions);
        $this->assertContains(Vehicle::CONDITION_SERVICEABLE, $conditions);
        $this->assertContains(Vehicle::CONDITION_UNSERVICEABLE, $conditions);
        $this->assertContains(Vehicle::CONDITION_MARKED_FOR_DISPOSAL, $conditions);
        $this->assertContains(Vehicle::CONDITION_UNKNOWN, $conditions);
    }

    public function test_get_condition_display_names_static_method()
    {
        $displayNames = Vehicle::getConditionDisplayNames();
        
        $this->assertIsArray($displayNames);
        $this->assertEquals('Serviceable', $displayNames[Vehicle::CONDITION_SERVICEABLE]);
        $this->assertEquals('Unserviceable', $displayNames[Vehicle::CONDITION_UNSERVICEABLE]);
        $this->assertEquals('Marked for Disposal', $displayNames[Vehicle::CONDITION_MARKED_FOR_DISPOSAL]);
        $this->assertEquals('Unknown', $displayNames[Vehicle::CONDITION_UNKNOWN]);
    }
}