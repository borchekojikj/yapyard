@extends('layouts.app')

@section('title', 'Categories')

@section('content')
    <section class="wrap page stack stack--wide">
        <h1>Categories</h1>
        @include('partials.admin-tabs')

        <form class="inline-form" method="POST" action="{{ route('admin.categories.store') }}">
            @csrf
            <x-field name="title" label="New category" maxlength="40" required />
            <button type="submit" class="btn">Add</button>
        </form>

        <ul class="rows">
            @foreach ($categories as $category)
                <li class="member-row">
                    <form class="inline-form member-row__who" method="POST" action="{{ route('admin.categories.update', ['id' => $category->id]) }}">
                        @csrf
                        @method('PATCH')
                        <x-field name="title" id="category-{{ $category->id }}" bag="category{{ $category->id }}" label="Name" maxlength="40" required :value="$category->title" />
                        <button type="submit" class="link">Rename</button>
                    </form>
                    <p class="muted">{{ $category->discussions_count }} {{ Str::plural('discussion', $category->discussions_count) }}</p>
                    @unless ($category->discussions_count)
                        @include('partials.delete-button', [
                            'action' => route('admin.categories.destroy', ['id' => $category->id]),
                            'question' => "Delete the category {$category->title}?",
                        ])
                    @endunless
                </li>
            @endforeach
        </ul>
    </section>
@endsection
