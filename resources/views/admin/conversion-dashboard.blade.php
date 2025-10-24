@extends('layouts.app')

@section('title', 'Post-Conversion Monitoring Dashboard')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h1 class="h3 mb-0">
                        <i class="fas fa-chart-line me-2"></i>
                        Post-Conversion Monitoring Dashboard
                    </h1>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="refreshDashboard()">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                        <button class="btn btn-primary btn-sm" onclick="runValidation()">
                            <i class="fas fa-check-circle"></i> Run Validation
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- System Status Overview -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4 class="mb-0" id="system-status">Healthy</h4>
                                            <p class="mb-0">System Status</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-heartbeat fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4 class="mb-0" id="response-time">0ms</h4>
                                            <p class="mb-0">Avg Response Time</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-tachometer-alt fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4 class="mb-0" id="memory-usage">0MB</h4>
                                            <p class="mb-0">Memory Usage</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-memory fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-secondary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4 class="mb-0" id="active-users">0</h4>
                                            <p class="mb-0">Active Users</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-users fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Conversion Validation Status -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-check-double me-2"></i>
                                        Conversion Validation Status
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="validation-item">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span>Tenant References</span>
                                                    <span class="badge bg-success" id="tenant-refs-status">Clean</span>
                                                </div>
                                            </div>
                                            <div class="validation-item">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span>Database Integrity</span>
                                                    <span class="badge bg-success" id="db-integrity-status">Healthy</span>
                                                </div>
                                            </div>
                                            <div class="validation-item">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span>Branding System</span>
                                                    <span class="badge bg-success" id="branding-status">Functional</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="validation-item">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span>Authentication System</span>
                                                    <span class="badge bg-success" id="auth-status">Functional</span>
                                                </div>
                                            </div>
                                            <div class="validation-item">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span>Export System</span>
                                                    <span class="badge bg-success" id="export-status">Functional</span>
                                                </div>
                                            </div>
                                            <div class="validation-item">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span>Configuration System</span>
                                                    <span class="badge bg-success" id="config-status">Functional</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Performance Metrics -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-chart-bar me-2"></i>
                                        Performance Metrics
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="performanceChart" width="400" height="200"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-database me-2"></i>
                                        Database Metrics
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="metric-item">
                                                <h6>Total Queries</h6>
                                                <span class="h4" id="total-queries">0</span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="metric-item">
                                                <h6>Slow Queries</h6>
                                                <span class="h4" id="slow-queries">0</span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="metric-item">
                                                <h6>DB Size</h6>
                                                <span class="h4" id="db-size">0MB</span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="metric-item">
                                                <h6>Connections</h6>
                                                <span class="h4" id="db-connections">0</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Active Alerts -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        Active Alerts
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div id="alerts-container">
                                        <div class="alert alert-success">
                                            <i class="fas fa-check-circle me-2"></i>
                                            No active alerts. System is operating normally.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recommendations -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-lightbulb me-2"></i>
                                        Recommendations
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div id="recommendations-container">
                                        <ul class="list-unstyled">
                                            <li class="mb-2">
                                                <i class="fas fa-check text-success me-2"></i>
                                                Tenant conversion completed successfully - monitor for performance improvements
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- System Information -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-info-circle me-2"></i>
                                        System Information
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm">
                                        <tr>
                                            <td><strong>Architecture:</strong></td>
                                            <td>Single-Tenant</td>
                                        </tr>
                                        <tr>
                                            <td><strong>PHP Version:</strong></td>
                                            <td id="php-version">{{ PHP_VERSION }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Laravel Version:</strong></td>
                                            <td>{{ app()->version() }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Environment:</strong></td>
                                            <td>{{ app()->environment() }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Last Updated:</strong></td>
                                            <td id="last-updated">{{ now()->format('Y-m-d H:i:s') }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-cogs me-2"></i>
                                        Quick Actions
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-outline-primary" onclick="clearCaches()">
                                            <i class="fas fa-broom me-2"></i>
                                            Clear All Caches
                                        </button>
                                        <button class="btn btn-outline-info" onclick="runHealthCheck()">
                                            <i class="fas fa-stethoscope me-2"></i>
                                            Run Health Check
                                        </button>
                                        <button class="btn btn-outline-success" onclick="generateReport()">
                                            <i class="fas fa-file-alt me-2"></i>
                                            Generate Report
                                        </button>
                                        <button class="btn btn-outline-warning" onclick="viewLogs()">
                                            <i class="fas fa-file-text me-2"></i>
                                            View System Logs
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Validation Modal -->
<div class="modal fade" id="validationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-check-circle me-2"></i>
                    Conversion Validation
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="validation-progress" class="text-center mb-3" style="display: none;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Running validation...</span>
                    </div>
                    <p class="mt-2">Running comprehensive validation...</p>
                </div>
                <div id="validation-results"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="downloadReport()" id="download-report-btn" style="display: none;">
                    <i class="fas fa-download me-2"></i>
                    Download Report
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.validation-item {
    padding: 0.5rem 0;
    border-bottom: 1px solid #eee;
}

.validation-item:last-child {
    border-bottom: none;
}

.metric-item {
    text-align: center;
    padding: 1rem 0;
}

.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: 1px solid rgba(0, 0, 0, 0.125);
}

.badge {
    font-size: 0.75em;
}

#alerts-container .alert {
    margin-bottom: 0.5rem;
}

#alerts-container .alert:last-child {
    margin-bottom: 0;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let performanceChart;
let dashboardData = {};

// Initialize dashboard
document.addEventListener('DOMContentLoaded', function() {
    initializePerformanceChart();
    loadDashboardData();
    
    // Auto-refresh every 30 seconds
    setInterval(loadDashboardData, 30000);
});

// Initialize performance chart
function initializePerformanceChart() {
    const ctx = document.getElementById('performanceChart').getContext('2d');
    performanceChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                label: 'Response Time (ms)',
                data: [],
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

// Load dashboard data
async function loadDashboardData() {
    try {
        const response = await fetch('/api/admin/conversion-dashboard');
        dashboardData = await response.json();
        
        updateDashboard(dashboardData);
    } catch (error) {
        console.error('Failed to load dashboard data:', error);
        showAlert('Failed to load dashboard data', 'error');
    }
}

// Update dashboard with new data
function updateDashboard(data) {
    // Update system status
    updateSystemStatus(data.system_health);
    
    // Update performance metrics
    updatePerformanceMetrics(data.performance_metrics);
    
    // Update database metrics
    updateDatabaseMetrics(data.database_metrics);
    
    // Update validation status
    updateValidationStatus(data.conversion_validation);
    
    // Update alerts
    updateAlerts(data.alerts);
    
    // Update recommendations
    updateRecommendations(data.recommendations);
    
    // Update last updated time
    document.getElementById('last-updated').textContent = new Date().toLocaleString();
}

// Update system status
function updateSystemStatus(healthData) {
    const statusElement = document.getElementById('system-status');
    const statusCard = statusElement.closest('.card');
    
    if (healthData.overall_status === 'healthy') {
        statusElement.textContent = 'Healthy';
        statusCard.className = 'card bg-success text-white';
    } else {
        statusElement.textContent = 'Issues';
        statusCard.className = 'card bg-danger text-white';
    }
    
    // Update memory usage
    if (healthData.memory_usage) {
        document.getElementById('memory-usage').textContent = healthData.memory_usage.used_mb + 'MB';
    }
}

// Update performance metrics
function updatePerformanceMetrics(perfData) {
    if (perfData.average_response_time) {
        document.getElementById('response-time').textContent = perfData.average_response_time + 'ms';
    }
    
    // Update chart (simplified)
    const now = new Date().toLocaleTimeString();
    performanceChart.data.labels.push(now);
    performanceChart.data.datasets[0].data.push(perfData.average_response_time || 0);
    
    // Keep only last 10 data points
    if (performanceChart.data.labels.length > 10) {
        performanceChart.data.labels.shift();
        performanceChart.data.datasets[0].data.shift();
    }
    
    performanceChart.update();
}

// Update database metrics
function updateDatabaseMetrics(dbData) {
    if (dbData.total_queries) {
        document.getElementById('total-queries').textContent = dbData.total_queries.toLocaleString();
    }
    
    if (dbData.slow_queries) {
        document.getElementById('slow-queries').textContent = dbData.slow_queries.count_24h || 0;
    }
    
    if (dbData.database_size) {
        document.getElementById('db-size').textContent = dbData.database_size.size_mb + 'MB';
    }
    
    if (dbData.connection_pool) {
        document.getElementById('db-connections').textContent = dbData.connection_pool.active_connections;
    }
}

// Update validation status
function updateValidationStatus(validationData) {
    const statusMap = {
        'tenant-refs-status': validationData.tenant_references_found,
        'db-integrity-status': validationData.database_integrity,
        'branding-status': validationData.branding_system_status,
        'auth-status': validationData.authentication_status,
        'export-status': validationData.export_system_status,
        'config-status': validationData.configuration_status
    };
    
    Object.entries(statusMap).forEach(([elementId, status]) => {
        const element = document.getElementById(elementId);
        if (element && status) {
            updateStatusBadge(element, status.status || status);
        }
    });
}

// Update status badge
function updateStatusBadge(element, status) {
    element.className = 'badge';
    
    switch (status) {
        case 'healthy':
        case 'clean':
        case 'functional':
            element.className += ' bg-success';
            element.textContent = 'Healthy';
            break;
        case 'warning':
        case 'needs_attention':
            element.className += ' bg-warning';
            element.textContent = 'Warning';
            break;
        case 'error':
        case 'issues_found':
            element.className += ' bg-danger';
            element.textContent = 'Error';
            break;
        default:
            element.className += ' bg-secondary';
            element.textContent = 'Unknown';
    }
}

// Update alerts
function updateAlerts(alerts) {
    const container = document.getElementById('alerts-container');
    
    if (!alerts || alerts.length === 0) {
        container.innerHTML = `
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i>
                No active alerts. System is operating normally.
            </div>
        `;
        return;
    }
    
    let html = '';
    alerts.forEach(alert => {
        const alertClass = alert.type === 'error' ? 'alert-danger' : 'alert-warning';
        const icon = alert.type === 'error' ? 'fas fa-exclamation-circle' : 'fas fa-exclamation-triangle';
        
        html += `
            <div class="alert ${alertClass}">
                <i class="${icon} me-2"></i>
                ${alert.message}
            </div>
        `;
    });
    
    container.innerHTML = html;
}

// Update recommendations
function updateRecommendations(recommendations) {
    const container = document.getElementById('recommendations-container');
    
    if (!recommendations || recommendations.length === 0) {
        container.innerHTML = `
            <ul class="list-unstyled">
                <li class="mb-2">
                    <i class="fas fa-check text-success me-2"></i>
                    No specific recommendations at this time.
                </li>
            </ul>
        `;
        return;
    }
    
    let html = '<ul class="list-unstyled">';
    recommendations.forEach(recommendation => {
        html += `
            <li class="mb-2">
                <i class="fas fa-lightbulb text-info me-2"></i>
                ${recommendation}
            </li>
        `;
    });
    html += '</ul>';
    
    container.innerHTML = html;
}

// Refresh dashboard
function refreshDashboard() {
    loadDashboardData();
    showAlert('Dashboard refreshed', 'success');
}

// Run validation
async function runValidation() {
    const modal = new bootstrap.Modal(document.getElementById('validationModal'));
    modal.show();
    
    document.getElementById('validation-progress').style.display = 'block';
    document.getElementById('validation-results').innerHTML = '';
    document.getElementById('download-report-btn').style.display = 'none';
    
    try {
        const response = await fetch('/api/admin/run-validation', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        });
        
        const result = await response.json();
        
        document.getElementById('validation-progress').style.display = 'none';
        displayValidationResults(result);
        document.getElementById('download-report-btn').style.display = 'inline-block';
        
    } catch (error) {
        document.getElementById('validation-progress').style.display = 'none';
        document.getElementById('validation-results').innerHTML = `
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i>
                Failed to run validation: ${error.message}
            </div>
        `;
    }
}

// Display validation results
function displayValidationResults(result) {
    const container = document.getElementById('validation-results');
    
    const statusClass = result.overall_status === 'passed' ? 'success' : 'danger';
    const statusIcon = result.overall_status === 'passed' ? 'check-circle' : 'exclamation-circle';
    
    let html = `
        <div class="alert alert-${statusClass}">
            <h5><i class="fas fa-${statusIcon} me-2"></i>${result.overall_status.toUpperCase()}</h5>
            <p class="mb-0">Validation completed in ${result.execution_time} seconds</p>
        </div>
        
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="text-center">
                    <h6>Validation</h6>
                    <span class="badge ${result.summary.validation_passed ? 'bg-success' : 'bg-danger'}">
                        ${result.summary.validation_passed ? 'Passed' : 'Failed'}
                    </span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center">
                    <h6>Tests</h6>
                    <span class="badge ${result.summary.tests_passed ? 'bg-success' : 'bg-danger'}">
                        ${result.summary.tests_passed ? 'Passed' : 'Failed'}
                    </span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center">
                    <h6>System Health</h6>
                    <span class="badge ${result.summary.system_healthy ? 'bg-success' : 'bg-danger'}">
                        ${result.summary.system_healthy ? 'Healthy' : 'Issues'}
                    </span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center">
                    <h6>Documentation</h6>
                    <span class="badge ${result.summary.docs_updated ? 'bg-success' : 'bg-warning'}">
                        ${result.summary.docs_updated ? 'Updated' : 'Not Updated'}
                    </span>
                </div>
            </div>
        </div>
    `;
    
    if (result.critical_issues && result.critical_issues.length > 0) {
        html += '<h6 class="text-danger">Critical Issues:</h6><ul>';
        result.critical_issues.forEach(issue => {
            html += `<li class="text-danger">${issue}</li>`;
        });
        html += '</ul>';
    }
    
    if (result.warnings && result.warnings.length > 0) {
        html += '<h6 class="text-warning">Warnings:</h6><ul>';
        result.warnings.forEach(warning => {
            html += `<li class="text-warning">${warning}</li>`;
        });
        html += '</ul>';
    }
    
    if (result.recommendations && result.recommendations.length > 0) {
        html += '<h6 class="text-info">Recommendations:</h6><ul>';
        result.recommendations.forEach(recommendation => {
            html += `<li>${recommendation}</li>`;
        });
        html += '</ul>';
    }
    
    container.innerHTML = html;
}

// Quick actions
async function clearCaches() {
    try {
        const response = await fetch('/api/admin/clear-caches', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        });
        
        if (response.ok) {
            showAlert('Caches cleared successfully', 'success');
        } else {
            showAlert('Failed to clear caches', 'error');
        }
    } catch (error) {
        showAlert('Failed to clear caches: ' + error.message, 'error');
    }
}

async function runHealthCheck() {
    try {
        const response = await fetch('/api/admin/health-check');
        const result = await response.json();
        
        if (result.status === 'healthy') {
            showAlert('Health check passed', 'success');
        } else {
            showAlert('Health check failed: ' + result.message, 'error');
        }
    } catch (error) {
        showAlert('Health check failed: ' + error.message, 'error');
    }
}

function generateReport() {
    window.open('/api/admin/generate-report', '_blank');
}

function viewLogs() {
    window.open('/admin/logs', '_blank');
}

function downloadReport() {
    window.open('/api/admin/download-validation-report', '_blank');
}

// Show alert
function showAlert(message, type) {
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    // Insert at top of page
    document.querySelector('.container-fluid').insertAdjacentHTML('afterbegin', alertHtml);
    
    // Auto-dismiss after 5 seconds
    setTimeout(() => {
        const alert = document.querySelector('.alert');
        if (alert) {
            alert.remove();
        }
    }, 5000);
}
</script>
@endpush