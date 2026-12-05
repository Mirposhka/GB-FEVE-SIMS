@extends('layouts.admin')

@section('title', 'Create Supplier')
@section('content-header', 'Create Supplier')

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('supplier.store') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="supplier_name">Supplier Name</label>
                <input type="text" name="supplier_name" class="form-control @error('supplier_name') is-invalid @enderror" id="supplier_name" placeholder="Enter supplier name" value="{{ old('supplier_name') }}">
                @error('supplier_name')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            <div class="form-group">
                <label for="address">Address</label>
                <input type="text" name="address" class="form-control @error('address') is-invalid @enderror" id="address" placeholder="Enter supplier address" value="{{ old('address') }}">
                @error('address')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            <div class="form-group">
                <label for="contact">Contact Info</label>
                <input type="text" name="contact" class="form-control @error('contact') is-invalid @enderror" id="contact" placeholder="Enter contact info" value="{{ old('contact') }}">
                @error('contact')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" class="form-control @error('status') is-invalid @enderror" id="status">
                    <option value="1" {{ old('status') === 1 ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ old('status') === 0 ? 'selected' : '' }}>Inactive</option>
                </select>
                @error('status')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            <button class="btn btn-success btn-block btn-lg" type="submit">Submit</button>
        </form>
    </div>
</div>
@endsection
