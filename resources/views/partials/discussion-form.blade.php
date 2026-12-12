{{-- Expects $heading, $action, $button, $categories and, when editing, $discussion. --}}
@php($discussion = $discussion ?? null)
@php($maxPhotoKilobytes = \App\Support\Photos::maxKilobytes())
@php($needsApproval = !Auth::user()->canPublishDirectly())

<div class="wrap page columns">
    <form class="columns__main stack" action="{{ $action }}" method="post" enctype="multipart/form-data" data-preview-form>
        @csrf
        <h1>{{ $heading }}</h1>

        <x-field name="title" label="Title" :value="old('title', $discussion?->title)" maxlength="255" required />

        <fieldset class="field">
            <legend>Category</legend>
            <div class="pills">
                @foreach ($categories as $category)
                    <div>
                        <input type="radio" id="category-{{ $category->id }}" name="category_id" value="{{ $category->id }}"
                            data-label="{{ $category->title }}" required @checked(old('category_id', $discussion?->category_id) == $category->id)>
                        <label class="pill" for="category-{{ $category->id }}">{{ $category->title }}</label>
                    </div>
                @endforeach
            </div>
            @error('category_id')
                <span class="field__error">{{ $message }}</span>
            @enderror
        </fieldset>

        <x-field name="desc" label="Description" type="textarea" rows="7" :value="old('desc', $discussion?->desc)" maxlength="5000" required />

        <x-field name="photo" label="Photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif" :required="!$discussion"
            :hint="'JPG, PNG, WebP or GIF. Large photos are made smaller before they are sent.'" data-resize="2000" :data-max-bytes="$maxPhotoKilobytes * 1024" />

        @if ($discussion)
            <label class="check">
                <input type="checkbox" name="keep_photo" value="1" checked>
                Keep the current photo
            </label>
        @endif

        <div class="actions">
            <button type="submit" class="btn">{{ $needsApproval ? 'Send for approval' : $button }}</button>
            <a class="link" href="{{ route('home') }}">Cancel</a>
        </div>
    </form>

    <aside class="columns__side panel stack preview" aria-label="Preview">
        <h2>Preview</h2>
        <div class="card">
            <div class="card__photo" data-preview="photo">
                @if ($discussion)
                    <img src="{{ $discussion->photoUrl() }}" alt="">
                @else
                    Your photo
                @endif
            </div>
            <div class="card__body">
                <h3 data-preview="title" data-empty="Your title">Your title</h3>
                <p class="card__text" data-preview="desc" data-empty="Your description">Your description</p>
                <p class="muted"><span data-preview="category">Category</span> · {{ $discussion?->user->name ?? Auth::user()->name }}</p>
            </div>
        </div>
        @if ($needsApproval)
            <p>An admin looks at it before it goes public. Until then only {{ $discussion ? 'the author' : 'you' }} and the admins can see it.</p>
        @endif
        @if ($discussion && $discussion->comments()->whereNotNull('spot_x')->exists())
            <p>A new photo removes the spots people pinned. Their comments stay.</p>
        @endif
    </aside>
</div>
