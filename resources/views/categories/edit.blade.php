@extends('layouts.admin')

@section('title', 'Edit Category')
@section('content-header', 'Edit Category')

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('categories.update', $category) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="categ_name">Category Name</label>
                <input type="text" name="categ_name" class="form-control @error('categ_name') is-invalid @enderror" id="categ_name" placeholder="Enter category name" value="{{ old('categ_name', $category->categ_name) }}" required>
                @error('categ_name')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea name="description" rows="3" class="form-control @error('description') is-invalid @enderror" id="description" placeholder="Optional description">{{ old('description', $category->description) }}</textarea>
                @error('description')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="d-flex justify-content-end mt-4">
                <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary mr-2">Cancel</a>
                <button class="btn btn-primary" type="submit">Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection
