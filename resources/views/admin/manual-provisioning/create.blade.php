@extends('layouts.app')

@section('title', 'Manual User Creation')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Create User Account Manually</h3>
                    <div class="card-tools">
                        <a href="{{ route('admin.manual-provisioning.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left"></i> Back to List
                        </a>
                    </div>
                </div>
                
                <form method="POST" action="{{ route('admin.manual-provisioning.store', $accessRequest) }}">
                    @csrf
                    
                    <div class="card-body">
                        @if(session('error'))
                            <div class="alert alert-danger alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                {{ session('error') }}
                            </div>
                        @endif

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="name">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" 
                                           class="form-control @error('name') is-invalid @enderror" 
                                           id="name" 
                                           name="name" 
                                           value="{{ old('name', $accessRequest->full_name) }}" 
                                           required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" 
                                           class="form-control @error('email') is-invalid @enderror" 
                                           id="email" 
                                           name="email" 
                                           value="{{ old('email', $accessRequest->email) }}" 
                                           required>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="personal_number">Personal Number</label>
                                    <input type="text" 
                                           class="form-control @error('personal_number') is-invalid @enderror" 
                                           id="personal_number" 
                                           name="personal_number" 
                                           value="{{ old('personal_number', $accessRequest->personal_number) }}">
                                    @error('personal_number')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="role">Role</label>
                                    <select class="form-control @error('role') is-invalid @enderror" 
                                            id="role" 
                                            name="role">
                                        <option value="">Select Role</option>
                                        @foreach($roles as $role)
                                            <option value="{{ $role->name }}" 
                                                    {{ old('role', $accessRequest->requested_role) == $role->name ? 'selected' : '' }}>
                                                {{ $role->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('role')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="password">Password (leave blank for auto-generated)</label>
                                    <input type="password" 
                                           class="form-control @error('password') is-invalid @enderror" 
                                           id="password" 
                                           name="password" 
                                           placeholder="Auto-generated if empty">
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">
                                        If left blank, a secure password will be generated automatically.
                                    </small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <div class="custom-control custom-checkbox mt-4">
                                        <input type="checkbox" 
                                               class="custom-control-input" 
                                               id="must_change_password" 
                                               name="must_change_password" 
                                               value="1" 
                                               {{ old('must_change_password', true) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="must_change_password">
                                            Require password change on first login
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Create User Account
                        </button>
                        <a href="{{ route('admin.manual-provisioning.index') }}" class="btn btn-secondary">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Access Request Details</h3>
                </div>
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-5">Request ID:</dt>
                        <dd class="col-sm-7">{{ $accessRequest->id }}</dd>
                        
                        <dt class="col-sm-5">Status:</dt>
                        <dd class="col-sm-7">
                            <span class="badge badge-success">{{ ucfirst($accessRequest->status) }}</span>
                        </dd>
                        
                        <dt class="col-sm-5">Submitted:</dt>
                        <dd class="col-sm-7">{{ $accessRequest->created_at->format('M d, Y H:i') }}</dd>
                        
                        <dt class="col-sm-5">Approved:</dt>
                        <dd class="col-sm-7">{{ $accessRequest->updated_at->format('M d, Y H:i') }}</dd>
                        
                        <dt class="col-sm-5">Business Justification:</dt>
                        <dd class="col-sm-7">{{ $accessRequest->business_justification ?? 'Not provided' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection