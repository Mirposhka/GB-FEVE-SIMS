@extends('layouts.admin')

@section('title', 'Add Supplier')
@section('content-header', 'Add Supplier')

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('supplier.store') }}" method="POST">
            @csrf

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="supplier_name">Supplier Name</label>
                    <input type="text" name="supplier_name" class="form-control @error('supplier_name') is-invalid @enderror" id="supplier_name" placeholder="Enter supplier name" value="{{ old('supplier_name') }}" required>
                    @error('supplier_name')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>

                <div class="form-group col-md-6">
                    <label for="contact">Contact Info</label>
                    <input type="text" name="contact" class="form-control @error('contact') is-invalid @enderror" id="contact" placeholder="Phone or email" value="{{ old('contact') }}" required>
                    @error('contact')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="address">Address</label>
                <input type="text" name="address" class="form-control @error('address') is-invalid @enderror" id="address" placeholder="Enter supplier address" value="{{ old('address') }}" required>
                @error('address')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" class="form-control @error('status') is-invalid @enderror" id="status">
                    <option value="1" {{ (string) old('status', '1') === '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ (string) old('status', '1') === '0' ? 'selected' : '' }}>Inactive</option>
                </select>
                @error('status')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="d-flex justify-content-end mt-4">
                <a href="{{ route('supplier.index') }}" class="btn btn-outline-secondary mr-2">Cancel</a>
                <button class="btn btn-primary" type="submit">Add Supplier</button>
            </div>
        </form>
    </div>
</div>
@endsection
