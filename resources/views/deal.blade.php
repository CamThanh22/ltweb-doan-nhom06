@extends('layout')
@section('content')
<h1>{{ $deal->title }}</h1>
@php($seller = auth()->id() === $deal->seller_id)
@php($action = url('/giao-dich/'.$deal->id))
<p class="tag">{{ ['pending'=>'Chờ phản hồi','accepted'=>'Đã giữ món','declined'=>'Đã từ chối','done'=>'Đã giao dịch'][$deal->status] }}</p>
@if($deal->meeting_at)<p><strong>Lịch hẹn:</strong> {{ \Illuminate\Support\Carbon::parse($deal->meeting_at)->format('H:i d/m/Y') }} · {{ $deal->meeting_place }}</p>@endif
@if($seller && $deal->status === 'pending' && $deal->listing_status === 'live')
<form action="{{ $action.'/accept' }}" method="post">@include('partials.csrf')<button class="primary">Chấp nhận và giữ món</button></form>
@endif
@if($deal->status === 'accepted' && $deal->listing_status === 'held')
<form class="panel stack" action="{{ $action.'/meeting' }}" method="post">@include('partials.csrf')
<label>Giờ hẹn (giờ Việt Nam)<input type="datetime-local" name="meeting_at" required value="{{ $deal->meeting_at ? \Illuminate\Support\Carbon::parse($deal->meeting_at)->format('Y-m-d\TH:i') : '' }}"></label>
<label>Nơi gặp<input name="meeting_place" maxlength="120" required value="{{ $deal->meeting_place }}"></label><button>Lưu lịch hẹn</button></form>
@if($seller && $deal->meeting_at)<form action="{{ $action.'/complete' }}" method="post">@include('partials.csrf')<button class="primary">Xác nhận đã giao dịch</button></form>@endif
@endif
@if(!$seller && $deal->status === 'done' && !$reviewed)
<form class="panel stack" action="{{ $action.'/review' }}" method="post">@include('partials.csrf')
<label>Điểm<select name="rating">@foreach([5,4,3,2,1] as $rating)<option value="{{ $rating }}">{{ $rating }}/5</option>@endforeach</select></label>
<label>Nhận xét<textarea name="body" required maxlength="500"></textarea></label><button>Gửi đánh giá</button></form>
@endif
<section class="panel"><h2>Trò chuyện theo tin</h2>
<div data-thread="{{ route('deal.show', $deal->id) }}" data-last="{{ $messages->last()?->id ?? 0 }}" aria-live="polite">
@foreach($messages as $message)<p class="message"><strong>{{ $message->name }}</strong> · {{ $message->body }}</p>@endforeach
</div>
@if(in_array($deal->status, ['pending', 'accepted'], true) && in_array($deal->listing_status, ['live', 'held'], true))
<form class="stack" action="{{ $action.'/message' }}" method="post" data-message>@include('partials.csrf')<label>Tin nhắn<input name="body" required maxlength="500"></label><button>Gửi tin nhắn</button><p role="status" data-error></p></form>
@endif
</section>
@endsection
