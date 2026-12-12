<form method="post" action="{{ route($saved ? 'favorites.destroy' : 'favorites.store', $listingId) }}">
    @include('partials.csrf')
    @if($saved)
        @method('DELETE')
    @endif
    <button type="submit" aria-label="{{ $saved ? 'Bỏ lưu' : 'Lưu tin' }} {{ $listingTitle }}">
        <span aria-hidden="true">{{ $saved ? '♥' : '♡' }}</span> {{ $saved ? 'Bỏ lưu' : 'Lưu tin' }}
    </button>
</form>
