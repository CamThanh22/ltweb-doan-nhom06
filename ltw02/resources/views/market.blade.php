@extends('layout')

@section('content')
@php
    $isMine = !empty($mine);
    $samplePhotos = [
        'Giáo trình Lập trình web' => 'books.jpg',
        'Tai nghe Bluetooth' => 'headphones.jpg',
        'Xe đạp đi học 26 inch' => 'bike.jpg',
        'Đèn bàn học' => 'lamp.jpg',
        'Bàn phím USB' => 'keyboard.jpg',
    ];
    $icons = ['Giáo trình' => '📚', 'Điện tử' => '🎧', 'Xe đạp' => '🚲', 'Đồ phòng trọ' => '💡'];
@endphp

@if(!$isMine)
    <section class="hero market-hero">
        <div class="market-hero-copy">
            <div class="market-eyebrow">CHỢ ĐỒ CŨ QUANH TRƯỜNG</div>
            <h1>Đồ cũ, <span>chủ mới.</span></h1>
            <p>Tìm món đồ bạn cần từ các bạn sinh viên và hẹn gặp trực tiếp ở khu vực thuận tiện.</p>
        </div>
        <div class="market-hero-image" aria-hidden="true"></div>
    </section>

    <form class="lineup toolbar market-toolbar" action="{{ route('market') }}" method="get">
        <input type="hidden" name="category" value="{{ request('category') }}">
        <label class="market-search">Tìm món đồ
            <input type="search" name="q" maxlength="100" placeholder="Giáo trình, tai nghe, xe đạp…" value="{{ request('q') }}">
        </label>
        <label>Khu vực
            <select name="area">
                <option value="">Mọi khu vực</option>
                @foreach($areas as $area)
                    <option value="{{ $area->id }}" @selected((string) $area->id === (string) request('area'))>{{ $area->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Giá tối đa (₫)
            <input type="number" name="max" min="0" placeholder="0 để lọc đồ tặng" value="{{ request('max') }}">
        </label>
        <label>Sắp xếp
            <select name="sort">
                <option value="new">Mới nhất</option>
                <option value="cheap" @selected(request('sort') === 'cheap')>Giá thấp trước</option>
                <option value="high" @selected(request('sort') === 'high')>Giá cao trước</option>
            </select>
        </label>
        <button class="primary">Tìm kiếm</button>
    </form>

    @php($query = request()->only(['q', 'area', 'max', 'sort']))
    <nav class="market-chips" aria-label="Danh mục">
        <a class="btn" href="{{ route('market', $query) }}" aria-current="{{ request()->filled('category') ? 'false' : 'true' }}">Tất cả</a>
        @foreach($categories as $category)
            <a class="btn" href="{{ route('market', [...$query, 'category' => $category->id]) }}"
               aria-current="{{ (string) request('category') === (string) $category->id ? 'true' : 'false' }}">{{ $category->name }}</a>
        @endforeach
    </nav>

    <div class="market-heading">
        <h2>Tin đang bán</h2>
        <span class="muted">{{ $items->total() }} tin</span>
    </div>
@else
    <h1>Tin của tôi</h1>
@endif

<div class="grid market-grid">
    @forelse($items as $item)
        @php($sample = $samplePhotos[$item->title] ?? null)
        <article class="card market-card">
            <div class="cover">
                @if($item->image)
                    <img loading="lazy" src="{{ asset('storage/'.$item->image) }}" alt="{{ $item->title }}">
                @elseif($sample)
                    <img loading="lazy" src="{{ asset('assets/market-theme/photos/'.$sample) }}" alt="Ảnh minh họa {{ $item->title }}">
                @else
                    <span aria-hidden="true">{{ $icons[$item->category] ?? '📦' }}</span>
                @endif
                <span class="tag">{{ !$isMine && $item->status === 'live' ? ($item->price ? $item->category : 'Cho tặng') : \App\Models\Listing::LABELS[$item->status] }}</span>
            </div>
            <div class="card-body">
                <h3>{{ $item->title }}</h3>
                <div class="price">{{ $item->price ? number_format($item->price, 0, ',', '.').' ₫' : 'Cho tặng' }}</div>
                <p class="muted">{{ $item->area }} · {{ $item->condition }}</p>
                <div class="lineup">
                    <a class="btn" href="{{ route('listing.show', $item->id) }}">Xem chi tiết</a>
                    @if(!$isMine && auth()->user() && !auth()->user()->admin && !auth()->user()->locked)
                        @include('partials.favorite-button', ['saved' => in_array($item->id, $savedIds), 'listingId' => $item->id, 'listingTitle' => $item->title])
                    @endif
                </div>
            </div>
        </article>
    @empty
        <p>Chưa có tin phù hợp.</p>
    @endforelse
</div>

{{ $items->links() }}
@endsection
