@extends('layouts.admin')

@section('title', 'Edit Customer')
@section('content-header', 'Edit Customer')

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('customers.update', $customer) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="first_name">First Name</label>
                    <input type="text" name="first_name" class="form-control @error('first_name') is-invalid @enderror"
                           id="first_name" placeholder="First name" value="{{ old('first_name', $customer->first_name) }}" maxlength="20" required>
                    @error('first_name')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>

                <div class="form-group col-md-6">
                    <label for="last_name">Last Name</label>
                    <input type="text" name="last_name" class="form-control @error('last_name') is-invalid @enderror"
                           id="last_name" placeholder="Last name" value="{{ old('last_name', $customer->last_name) }}" maxlength="20" required>
                    @error('last_name')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="email">Email</label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                           id="email" placeholder="name@example.com" value="{{ old('email', $customer->email) }}">
                    @error('email')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>

                <div class="form-group col-md-6">
                    <label for="phone">Phone</label>
                    <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror"
                           id="phone" placeholder="Phone number" value="{{ old('phone', $customer->phone) }}" maxlength="20">
                    @error('phone')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="address">Address</label>
                <input type="text" name="address" class="form-control @error('address') is-invalid @enderror"
                       id="address" placeholder="Street address" value="{{ old('address', $customer->address) }}">
                @error('address')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="form-group">
                <label for="avatar">Avatar</label>
                @if ($customer->getAvatarUrl())
                    <div class="mb-2">
                        <img src="{{ $customer->getAvatarUrl() }}" alt="{{ $customer->first_name }}" class="img-thumbnail" style="max-height: 64px;">
                    </div>
                @endif
                <div class="custom-file">
                    <input type="file" class="custom-file-input @error('avatar') is-invalid @enderror" name="avatar" id="avatar" accept="image/*">
                    <label class="custom-file-label" for="avatar">Replace image (optional, max 2 MB)</label>
                </div>
                @error('avatar')
                <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="d-flex justify-content-end mt-4">
                <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary mr-2">Cancel</a>
                <button class="btn btn-primary" type="submit">Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('js')
<script src="{{ asset('plugins/bs-custom-file-input/bs-custom-file-input.min.js') }}"></script>
<script>
    $(function () { bsCustomFileInput.init(); });
</script>
@endsection
