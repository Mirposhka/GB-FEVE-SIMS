@extends('layouts.admin')

@section('title', 'Categories')
@section('content-header', 'Categories')

@section('content-actions')
    <a href="{{ route('categories.create') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-plus mr-1"></i> Add Category
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-clean">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Created</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="num">#{{ $category->id }}</td>
                            <td class="font-weight-medium">{{ $category->categ_name }}</td>
                            <td class="text-muted">{{ $category->description ?: '—' }}</td>
                            <td class="text-muted small num">{{ $category->created_at->format('Y-m-d') }}</td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('categories.edit', $category) }}" class="btn btn-outline-secondary btn-sm"
                                   aria-label="Edit {{ $category->categ_name }}" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger btn-sm btn-delete"
                                    data-url="{{ route('categories.destroy', $category) }}"
                                    data-label="{{ $category->categ_name }}"
                                    aria-label="Delete {{ $category->categ_name }}" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">
                                No categories yet. <a href="{{ route('categories.create') }}">Create a category</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($categories->hasPages())
        <div class="card-footer bg-white">
            {{ $categories->links() }}
        </div>
    @endif
</div>
@endsection
