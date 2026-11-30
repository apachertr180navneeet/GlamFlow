@extends('admin.layouts.app')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <!-- Page Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="gf-section-icon">
                <i class="bx bx-git-branch"></i>
            </span>
            <div>
                <h4 class="fw-bold mb-0">Edit Branch</h4>
                <small class="text-muted">Update branch details and contact information</small>
            </div>
        </div>
        <a href="{{ route('admin.branches.index') }}" class="btn btn-outline-secondary">
            <i class="bx bx-arrow-back me-1"></i> Back to Branches
        </a>
    </div>

    <div class="row">
        <div class="col-xl-8 col-lg-10">
            <div class="card border-0">
                <div class="card-header bg-transparent border-bottom d-flex align-items-center gap-3">
                    <span class="gf-section-icon">
                        <i class="bx bx-edit"></i>
                    </span>
                    <div>
                        <h5 class="card-title mb-0">{{ $branch->name }}</h5>
                        <small class="text-muted">Modify branch details below</small>
                    </div>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('admin.branches.update', $branch->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="store_id">Store <span class="text-danger">*</span></label>
                                <select id="store_id" name="store_id" class="form-select @error('store_id') is-invalid @enderror" required>
                                    <option value="">Select Store</option>
                                    @foreach($stores as $store)
                                        <option value="{{ $store->id }}" {{ old('store_id', $branch->store_id) == $store->id ? 'selected' : '' }}>{{ $store->store_name }}</option>
                                    @endforeach
                                </select>
                                @error('store_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="name">Branch Name <span class="text-danger">*</span></label>
                                <div class="input-group gf-luxury-input-group">
                                    <span class="input-group-text"><i class="bx bx-git-branch"></i></span>
                                    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Downtown Luxury Lounge" value="{{ old('name', $branch->name) }}" required>
                                </div>
                                @error('name') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="phone">Phone</label>
                                <div class="input-group gf-luxury-input-group">
                                    <span class="input-group-text"><i class="bx bx-phone"></i></span>
                                    <input type="text" id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" placeholder="Enter phone number" value="{{ old('phone', $branch->phone) }}">
                                </div>
                                @error('phone') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="email">Email</label>
                                <div class="input-group gf-luxury-input-group">
                                    <span class="input-group-text"><i class="bx bx-envelope"></i></span>
                                    <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" placeholder="branch@glamora.com" value="{{ old('email', $branch->email) }}">
                                </div>
                                @error('email') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold" for="address">Address</label>
                                <textarea id="address" name="address" class="form-control gf-luxury-textarea @error('address') is-invalid @enderror" rows="3" placeholder="Enter branch address">{{ old('address', $branch->address) }}</textarea>
                                @error('address') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 pt-4 mt-4 border-top">
                            <a href="{{ route('admin.branches.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bx bx-save me-1"></i> Update Branch
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
