@extends('layout')
@push('scripts')
<script src="{{ asset('assets/chart.umd.min.js') }}" defer></script>
@endpush
@section('content')
<h1>Kiểm duyệt và thống kê</h1>
<form class="lineup toolbar" method="get">
<label>Từ ngày<input type="date" name="from" value="{{ request('from') }}"></label>
<label>Đến ngày<input type="date" name="to" value="{{ request('to') }}"></label>
<button class="primary">Lọc thống kê</button>
</form>
<section class="panel"><h2>Trạng thái tin theo ngày đăng</h2>
@php($max = max(1, $stats->max()))
@foreach(['pending','live','held','sold','rejected','hidden','expired'] as $state)
<p><label class="lineup">{{ \App\Models\Listing::LABELS[$state] }} <meter data-stat="{{ \App\Models\Listing::LABELS[$state] }}" min="0" max="{{ $max }}" value="{{ $stats[$state] ?? 0 }}"></meter> {{ $stats[$state] ?? 0 }}</label></p>
@endforeach
<canvas data-chart hidden role="img" aria-label="Biểu đồ số tin theo trạng thái"></canvas>
</section>
<h2>Tin chờ duyệt</h2>
@forelse($items as $item)
<article class="panel"><h3><a href="{{ route('listing.show', $item->id) }}">{{ $item->title }}</a></h3>
<form class="stack" method="post" action="{{ url('/quan-tri/tin/'.$item->id) }}">
@include('partials.csrf')<label>Lý do nếu từ chối<input name="reason" maxlength="500"></label>
<div class="lineup"><button class="primary" name="decision" value="live">Duyệt tin</button><button name="decision" value="rejected">Từ chối</button></div>
</form></article>
@empty<p>Không có tin chờ duyệt.</p>@endforelse
{{ $items->withQueryString()->links() }}
<h2>Báo cáo vi phạm</h2>
@forelse($reports as $report)
<article class="panel"><h3><a href="{{ route('listing.show', $report->listing_id) }}">{{ $report->title }}</a></h3><p>{{ $report->reason }}</p>
<form class="lineup" method="post" action="{{ url('/quan-tri/bao-cao/'.$report->id) }}">@include('partials.csrf')<button name="decision" value="dismissed">Bỏ qua</button><button class="primary" name="decision" value="confirmed">Ẩn tin và ghi nhận</button></form></article>
@empty<p>Không có báo cáo đang chờ.</p>@endforelse
{{ $reports->withQueryString()->links() }}
<h2>Danh mục</h2>
<form class="panel lineup" method="post" action="{{ url('/quan-tri/danh-muc') }}">@include('partials.csrf')<label>Tên danh mục mới<input name="name" maxlength="100" required></label><button>Thêm danh mục</button></form>
@foreach($categories as $category)
<div class="panel lineup">
<form class="lineup" method="post" action="{{ url('/quan-tri/danh-muc/'.$category->id) }}">@include('partials.csrf')<label>Tên danh mục<input name="name" value="{{ $category->name }}" maxlength="100" required></label><button>Lưu</button></form>
<form class="lineup" method="post" action="{{ url('/quan-tri/danh-muc/'.$category->id) }}">@include('partials.csrf') @method('DELETE')<label><input type="checkbox" name="confirm" value="yes" required> Xác nhận xóa danh mục</label><button>Xóa</button></form>
</div>
@endforeach
<h2>Quản lý tin</h2>
@foreach($all as $item)
<div class="panel"><a href="{{ route('listing.show', $item->id) }}">{{ $item->title }}</a> · {{ \App\Models\Listing::LABELS[$item->status] }}
@if(in_array($item->status, ['pending','live','rejected','expired'], true))
<a class="btn" href="{{ url('/quan-tri/sua-tin/'.$item->id) }}">Sửa tin</a>
@endif
@if(in_array($item->status, ['pending','rejected','hidden','expired'], true))
<form class="lineup" method="post" action="{{ url('/quan-tri/tin/'.$item->id) }}">@include('partials.csrf') @method('DELETE')<label><input type="checkbox" name="confirm" value="yes" required> Xác nhận xóa tin</label><button>Xóa</button></form>
@endif
</div>
@endforeach
{{ $all->withQueryString()->links() }}
@endsection
