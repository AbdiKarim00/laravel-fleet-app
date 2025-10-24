@extends('layouts.app')

@section('title', 'Email Monitoring Dashboard')

@section('content')
<div class="container-fluid">
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ $statistics['total_failures'] }}</h3>
                    <p>Total Failures</p>
                </div>
                <div class="icon">
                    <i class="fas fa-envelope-open-text"></i>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ $statistics['recent_failures'] }}</h3>
                    <p>Recent (24h)</p>
                </div>
                <div class="icon">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>{{ $statistics['unresolved_failures'] }}</h3>
                    <p>Unresolved</p>
                </div>
                <div class="icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ number_format($statistics['failure_rate_24h'], 1) }}%</h3>
                    <p>Failure Rate</p>
                </div>
                <div class="icon">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Unresolved Failures -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-exclamation-circle text-danger"></i>
                        Unresolved Email Failures
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" id="refresh-failures">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                    </div>
                </div>
                
                <div class="card-body">
                    @if($unresolvedFailures->isEmpty())
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            No unresolved email failures. All emails are being delivered successfully!
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-striped" id="failures-table">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Recipient</th>
                                        <th>Error</th>
                                        <th>Time</th>
                                        <th>Retries</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($unresolvedFailures as $failure)
                                        <tr data-failure-id="{{ $failure['id'] }}">
                                            <td>
                                                <span class="badge badge-info">{{ $failure['type'] }}</span>
                                            </td>
                                            <td>
                                                <strong>{{ $failure['recipient_name'] }}</strong><br>
                                                <small class="text-muted">{{ $failure['recipient_email'] }}</small>
                                            </td>
                                            <td>
                                                <span class="text-danger" title="{{ $failure['error'] }}">
                                                    {{ Str::limit($failure['error'], 50) }}
                                                </span>
                                            </td>
                                            <td>
                                                <small>{{ \Carbon\Carbon::parse($failure['timestamp'])->diffForHumans() }}</small>
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary">{{ $failure['retry_count'] ?? 0 }}</span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-warning retry-email" 
                                                            data-failure-id="{{ $failure['id'] }}">
                                                        <i class="fas fa-redo"></i>
                                                    </button>
                                                    <button class="btn btn-success resolve-failure" 
                                                            data-failure-id="{{ $failure['id'] }}">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Statistics and Actions -->
        <div class="col-md-4">
            <!-- Failure Types -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Failures by Type</h3>
                </div>
                <div class="card-body">
                    @if(empty($statistics['failures_by_type']))
                        <p class="text-muted">No failures recorded</p>
                    @else
                        @foreach($statistics['failures_by_type'] as $type => $count)
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge badge-info">{{ $type }}</span>
                                <span class="badge badge-secondary">{{ $count }}</span>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

            <!-- Common Errors -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Most Common Errors</h3>
                </div>
                <div class="card-body">
                    @if(empty($statistics['most_common_errors']))
                        <p class="text-muted">No errors recorded</p>
                    @else
                        @foreach($statistics['most_common_errors'] as $error => $count)
                            <div class="mb-2">
                                <small class="text-muted">{{ Str::limit($error, 40) }}</small>
                                <span class="badge badge-danger float-right">{{ $count }}</span>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

            <!-- Actions -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Actions</h3>
                </div>
                <div class="card-body">
                    <a href="{{ route('admin.email-monitoring.cleanup') }}" 
                       class="btn btn-warning btn-block"
                       onclick="return confirm('Clean up old resolved failures?')">
                        <i class="fas fa-broom"></i> Cleanup Old Failures
                    </a>
                    
                    <button id="refresh-all" class="btn btn-info btn-block">
                        <i class="fas fa-sync-alt"></i> Refresh Data
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Auto-refresh every 30 seconds
    setInterval(refreshFailureData, 30000);
    
    // Manual refresh button
    $('#refresh-failures, #refresh-all').click(function() {
        refreshFailureData();
    });
    
    // Retry email
    $(document).on('click', '.retry-email', function() {
        const failureId = $(this).data('failure-id');
        const button = $(this);
        
        button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        
        $.post('{{ route("admin.email-monitoring.retry") }}', {
            failure_id: failureId,
            _token: '{{ csrf_token() }}'
        })
        .done(function(response) {
            if (response.success) {
                showAlert('Email retry initiated successfully', 'success');
                refreshFailureData();
            } else {
                showAlert('Failed to retry email: ' + response.message, 'danger');
            }
        })
        .fail(function() {
            showAlert('Failed to retry email', 'danger');
        })
        .always(function() {
            button.prop('disabled', false).html('<i class="fas fa-redo"></i>');
        });
    });
    
    // Resolve failure
    $(document).on('click', '.resolve-failure', function() {
        const failureId = $(this).data('failure-id');
        const row = $(this).closest('tr');
        
        $.post('{{ route("admin.email-monitoring.resolve") }}', {
            failure_id: failureId,
            _token: '{{ csrf_token() }}'
        })
        .done(function(response) {
            if (response.success) {
                row.fadeOut();
                showAlert('Failure marked as resolved', 'success');
            }
        })
        .fail(function() {
            showAlert('Failed to resolve failure', 'danger');
        });
    });
    
    function refreshFailureData() {
        $.get('{{ route("admin.email-monitoring.data") }}')
        .done(function(data) {
            // Update statistics
            updateStatistics(data.statistics);
            
            // Update failures table
            updateFailuresTable(data.unresolved_failures);
        });
    }
    
    function updateStatistics(stats) {
        $('.small-box .inner h3').eq(0).text(stats.total_failures);
        $('.small-box .inner h3').eq(1).text(stats.recent_failures);
        $('.small-box .inner h3').eq(2).text(stats.unresolved_failures);
        $('.small-box .inner h3').eq(3).text(stats.failure_rate_24h.toFixed(1) + '%');
    }
    
    function updateFailuresTable(failures) {
        // This would require more complex logic to update the table
        // For now, we'll just reload the page if there are changes
        if (failures.length !== $('#failures-table tbody tr').length) {
            location.reload();
        }
    }
    
    function showAlert(message, type) {
        const alert = `<div class="alert alert-${type} alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            ${message}
        </div>`;
        
        $('.card-body').first().prepend(alert);
        
        setTimeout(function() {
            $('.alert').fadeOut();
        }, 5000);
    }
});
</script>
@endpush
@endsection