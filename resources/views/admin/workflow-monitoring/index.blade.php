@extends('layouts.app')

@section('title', 'Workflow Monitoring Dashboard')

@section('content')
<div class="container-fluid">
    <!-- Overall Health Status -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-heartbeat"></i>
                        Workflow Health Status
                    </h3>
                    <div class="card-tools">
                        <span class="badge badge-{{ $healthStatus['overall_status'] === 'healthy' ? 'success' : ($healthStatus['overall_status'] === 'warning' ? 'warning' : 'danger') }}">
                            {{ strtoupper($healthStatus['overall_status']) }}
                        </span>
                    </div>
                </div>
                
                <div class="card-body">
                    <div class="row">
                        <!-- Metrics -->
                        <div class="col-md-8">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-info">
                                            <i class="fas fa-clock"></i>
                                        </span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Pending</span>
                                            <span class="info-box-number">{{ $healthStatus['metrics']['pending_requests'] }}</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-success">
                                            <i class="fas fa-check"></i>
                                        </span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Approved Today</span>
                                            <span class="info-box-number">{{ $healthStatus['metrics']['approved_today'] }}</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-danger">
                                            <i class="fas fa-times"></i>
                                        </span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Rejected Today</span>
                                            <span class="info-box-number">{{ $healthStatus['metrics']['rejected_today'] }}</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-warning">
                                            <i class="fas fa-envelope"></i>
                                        </span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Email Failures</span>
                                            <span class="info-box-number">{{ $healthStatus['metrics']['unresolved_email_failures'] }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Actions -->
                        <div class="col-md-4">
                            <div class="d-flex flex-column h-100 justify-content-center">
                                <a href="{{ route('admin.workflow-monitoring.report') }}" 
                                   class="btn btn-primary mb-2">
                                    <i class="fas fa-download"></i> Download Health Report
                                </a>
                                <button id="refresh-health" class="btn btn-info">
                                    <i class="fas fa-sync-alt"></i> Refresh Status
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Current Issues -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-exclamation-triangle text-warning"></i>
                        Current Issues
                    </h3>
                    <div class="card-tools">
                        <span class="badge badge-warning">{{ count($healthStatus['issues']) }} issues</span>
                    </div>
                </div>
                
                <div class="card-body">
                    @if(empty($healthStatus['issues']))
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            No issues detected. All workflows are operating normally.
                        </div>
                    @else
                        @foreach($healthStatus['issues'] as $issue)
                            <div class="alert alert-{{ $issue['severity'] === 'high' ? 'danger' : 'warning' }}">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5>
                                            <i class="fas fa-{{ $issue['severity'] === 'high' ? 'exclamation-circle' : 'exclamation-triangle' }}"></i>
                                            {{ ucfirst(str_replace('_', ' ', $issue['type'])) }}
                                        </h5>
                                        <p class="mb-1">{{ $issue['description'] }}</p>
                                        @if(isset($issue['count']))
                                            <small class="text-muted">Count: {{ $issue['count'] }}</small>
                                        @endif
                                        @if(isset($issue['rate']))
                                            <small class="text-muted">Rate: {{ number_format($issue['rate'], 1) }}%</small>
                                        @endif
                                    </div>
                                    <span class="badge badge-{{ $issue['severity'] === 'high' ? 'danger' : 'warning' }}">
                                        {{ strtoupper($issue['severity']) }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>

        <!-- Active Alerts -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-bell text-danger"></i>
                        Active Alerts
                    </h3>
                    <div class="card-tools">
                        <span class="badge badge-danger">{{ $alerts->count() }} alerts</span>
                    </div>
                </div>
                
                <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                    @if($alerts->isEmpty())
                        <div class="text-center text-muted">
                            <i class="fas fa-bell-slash fa-2x mb-2"></i>
                            <p>No active alerts</p>
                        </div>
                    @else
                        @foreach($alerts as $alert)
                            <div class="alert alert-{{ $alert['severity'] === 'high' ? 'danger' : 'warning' }} alert-sm" 
                                 data-alert-id="{{ $alert['id'] }}">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <strong>{{ ucfirst(str_replace('_', ' ', $alert['type'])) }}</strong>
                                        <br>
                                        <small class="text-muted">
                                            {{ \Carbon\Carbon::parse($alert['timestamp'])->diffForHumans() }}
                                        </small>
                                        @if($alert['acknowledged'])
                                            <br><small class="text-success">✓ Acknowledged</small>
                                        @endif
                                    </div>
                                    <div class="btn-group-vertical btn-group-sm">
                                        @if(!$alert['acknowledged'])
                                            <button class="btn btn-warning btn-xs acknowledge-alert" 
                                                    data-alert-id="{{ $alert['id'] }}">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        @endif
                                        <button class="btn btn-success btn-xs resolve-alert" 
                                                data-alert-id="{{ $alert['id'] }}">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Recommendations -->
    @if(!empty($healthReport['recommendations']))
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-lightbulb text-warning"></i>
                        Recommendations
                    </h3>
                </div>
                
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        @foreach($healthReport['recommendations'] as $recommendation)
                            <li class="list-group-item">
                                <i class="fas fa-arrow-right text-primary mr-2"></i>
                                {{ $recommendation }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Auto-refresh every 60 seconds
    setInterval(refreshHealthData, 60000);
    
    // Manual refresh
    $('#refresh-health').click(function() {
        refreshHealthData();
    });
    
    // Acknowledge alert
    $(document).on('click', '.acknowledge-alert', function() {
        const alertId = $(this).data('alert-id');
        const button = $(this);
        
        $.post('{{ route("admin.workflow-monitoring.acknowledge") }}', {
            alert_id: alertId,
            _token: '{{ csrf_token() }}'
        })
        .done(function(response) {
            if (response.success) {
                button.closest('.alert').find('small').append('<br><small class="text-success">✓ Acknowledged</small>');
                button.remove();
            }
        });
    });
    
    // Resolve alert
    $(document).on('click', '.resolve-alert', function() {
        const alertId = $(this).data('alert-id');
        const alertElement = $(this).closest('.alert');
        
        $.post('{{ route("admin.workflow-monitoring.resolve") }}', {
            alert_id: alertId,
            _token: '{{ csrf_token() }}'
        })
        .done(function(response) {
            if (response.success) {
                alertElement.fadeOut();
            }
        });
    });
    
    function refreshHealthData() {
        $.get('{{ route("admin.workflow-monitoring.data") }}')
        .done(function(data) {
            // Update metrics
            updateHealthMetrics(data.health.metrics);
            
            // Update overall status
            updateOverallStatus(data.health.overall_status);
            
            // Check for new alerts
            if (data.alerts.length !== $('.alert[data-alert-id]').length) {
                location.reload(); // Reload if alert count changed
            }
        });
    }
    
    function updateHealthMetrics(metrics) {
        $('.info-box-number').eq(0).text(metrics.pending_requests);
        $('.info-box-number').eq(1).text(metrics.approved_today);
        $('.info-box-number').eq(2).text(metrics.rejected_today);
        $('.info-box-number').eq(3).text(metrics.unresolved_email_failures);
    }
    
    function updateOverallStatus(status) {
        const badge = $('.card-tools .badge').first();
        badge.removeClass('badge-success badge-warning badge-danger');
        
        if (status === 'healthy') {
            badge.addClass('badge-success');
        } else if (status === 'warning') {
            badge.addClass('badge-warning');
        } else {
            badge.addClass('badge-danger');
        }
        
        badge.text(status.toUpperCase());
    }
});
</script>
@endpush
@endsection