@extends('layouts.app')
@section('title', 'Categories')

@section('content')
<h1 class="h3 fw-bold mb-3">Categories</h1>

@php $blank = new \App\Models\Category(['sort' => 0, 'is_active' => true]); @endphp
@foreach ($categories->getCollection()->prepend($blank) as $category)
    <form class="card rounded-4 mb-2" method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-4"><label class="form-label small">Name</label><input class="form-control" name="name" value="{{ $category->name }}" required></div>
            <div class="col-md-3"><label class="form-label small">Lucide icon</label><input class="form-control" name="icon" value="{{ $category->icon }}"></div>
            <div class="col-4 col-md-1"><label class="form-label small">Order</label><input class="form-control" type="number" min="0" name="sort" value="{{ $category->sort }}" required></div>
            <div class="col-4 col-md-2"><label class="form-label small">State</label>
                <select class="form-select" name="is_active">
                    <option value="1" @selected($category->is_active)>Active</option>
                    <option value="0" @selected(! $category->is_active)>Hidden</option>
                </select></div>
            <div class="col-4 col-md-2"><button class="btn {{ $category->exists ? 'btn-outline-secondary' : 'btn-primary' }} w-100">{{ $category->exists ? 'Save' : 'Add' }}</button></div>
        </div>
    </form>
@endforeach
<div class="mt-3">{{ $categories->links() }}</div>
@endsection
