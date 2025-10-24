@extends('layouts.app')

@section('title', 'Manual User Provisioning')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Failed Auto-Provisioning Requests</h3>
                    <div class="card-tools">
                        <span class="badge badge-warning">{{ $failedRequests->count() }} pending</span>
                    </div>
                </div>
                
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                            {{ session('success') }}
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                            {{ session('error') }}
                        </div>
                    @endif

                    @if($failedRequests->isEmpty())
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            No failed provisioning requests found. All approved requests have been successfully processed.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Request ID</th>
                                        <th>Requester</th>
                                        <th>Email</th>
                                        <th>Requested Role</th>
                                        <th>Approved Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($failedRequests as $request)
                                        <tr>
                                            <td>{{ $request->id }}</td>
                                            <td>{{ $request->full_name }}</td>
                                            <td>{{ $request->email }}</td>
                                            <td>
                                                <span class="badge badge-info">{{ $request->requested_role ?? 'Not specified' }}</span>
                                            </td>
                                            <td>{{ $request->updated_at->format('M d, Y H:i') }}</td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('admin.manual-provisioning.create', $request) }}" 
                                                       class="btn btn-primary btn-sm">
                                                        <i class="fas fa-user-plus"></i> Manual Create
                                                    </a>
                                                    <form method="POST" 
                                                          action="{{ route('admin.manual-provisioning.retry', $request) }}" 
                                                          class="d-inline">
                                                        @csrf
                                                        <button type="submit" 
                                                                class="btn btn-warning btn-sm"
                                                                onclick="return confirm('Retry automatic user creation?')">
                                                            <i class="fas fa-redo"></i> Retry Auto
                                                        </button>
                                                    </form>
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
    </div>
</div>
@endsection