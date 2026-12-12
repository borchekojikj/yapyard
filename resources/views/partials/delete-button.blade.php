<form method="POST" action="{{ $action }}" onsubmit="return confirm(this.dataset.question)" data-question="{{ $question }}">
    @csrf
    @method('DELETE')
    <button type="submit" class="link">Delete</button>
</form>
