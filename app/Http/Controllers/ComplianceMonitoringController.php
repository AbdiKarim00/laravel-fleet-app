<?php

namespace App\Http\Controllers;

use App\Services\ComplianceMonitoringService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Compliance Monitoring Controller
 * 
 * Handles compliance monitoring functionality for drivers and vehicles.
 */
class ComplianceMonitoringController extends Controller
{
    public function __construct(
        private ComplianceMonitoringService $complianceService
    ) {}

    /**
     * Display compliance dashboard
     */
    public function index(Request $request): Response
    {
        $filters = $request->only(['type', 'severity', 'search']);
        
        // Get compliance violations
        $violations = $this->complianceService->checkAllCompliance();
        
        // Get compliance statistics
        $statistics = $this->complianceService->getComplianceStatistics();
        
        // Get compliance report
        $report = $this->complianceService->generateComplianceReport();
        
        // Filter violations based on request
        $filteredViolations = $this->filterViolations($violations, $filters);
        
        return Inertia::render('Compliance/Dashboard', [
            'violations' => $filteredViolations,
            'statistics' => $statistics,
            'report' => $report,
            'filters' => $filters,
        ]);
    }

    /**
     * Display driver compliance details
     */
    public function driverCompliance(Request $request): Response
    {
        $driverViolations = $this->complianceService->checkDriverCompliance();
        
        return Inertia::render('Compliance/Drivers', [
            'violations' => $driverViolations,
        ]);
    }

    /**
     * Display vehicle compliance details
     */
    public function vehicleCompliance(Request $request): Response
    {
        $vehicleViolations = $this->complianceService->checkVehicleCompliance();
        
        return Inertia::render('Compliance/Vehicles', [
            'violations' => $vehicleViolations,
        ]);
    }

    /**
     * Display assignment compliance details
     */
    public function assignmentCompliance(Request $request): Response
    {
        $assignmentViolations = $this->complianceService->checkAssignmentCompliance();
        
        return Inertia::render('Compliance/Assignments', [
            'violations' => $assignmentViolations,
        ]);
    }

    /**
     * Run compliance check manually
     */
    public function runCheck(Request $request)
    {
        try {
            $violations = $this->complianceService->checkAllCompliance();
            
            return response()->json([
                'success' => true,
                'message' => 'Compliance check completed successfully',
                'violations' => $violations,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to run compliance check: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate compliance report
     */
    public function generateReport(Request $request)
    {
        try {
            $report = $this->complianceService->generateComplianceReport();
            
            return response()->json([
                'success' => true,
                'report' => $report,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate compliance report: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get compliance statistics
     */
    public function getStatistics(Request $request)
    {
        try {
            $statistics = $this->complianceService->getComplianceStatistics();
            
            return response()->json([
                'success' => true,
                'statistics' => $statistics,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get compliance statistics: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Filter violations based on request filters
     */
    private function filterViolations(array $violations, array $filters): array
    {
        // If no filters, return all violations
        if (empty($filters)) {
            return $violations;
        }
        
        $filtered = [];
        
        // Filter by type
        if (!empty($filters['type'])) {
            foreach ($violations as $category => $categoryViolations) {
                $filtered[$category] = array_filter($categoryViolations, function ($violation) use ($filters) {
                    return isset($violation['type']) && $violation['type'] === $filters['type'];
                });
            }
        }
        
        // Filter by severity
        if (!empty($filters['severity'])) {
            foreach ($violations as $category => $categoryViolations) {
                $filtered[$category] = array_filter($categoryViolations, function ($violation) use ($filters) {
                    return isset($violation['severity']) && $violation['severity'] === $filters['severity'];
                });
            }
        }
        
        // Filter by search term
        if (!empty($filters['search'])) {
            foreach ($violations as $category => $categoryViolations) {
                $filtered[$category] = array_filter($categoryViolations, function ($violation) use ($filters) {
                    $searchTerm = strtolower($filters['search']);
                    return (isset($violation['message']) && stripos($violation['message'], $searchTerm) !== false) ||
                           (isset($violation['details']) && stripos(json_encode($violation['details']), $searchTerm) !== false);
                });
            }
        }
        
        return !empty($filters) ? $filtered : $violations;
    }
}