@extends('layout')
@section('content')
<h1>{{ $item ? 'Sửa tin' : 'Đăng món đồ' }}</h1>
<form class="panel stack" method="post" enctype="multipart/form-data" data-post>
@include('partials.csrf')
<label>Tên món đồ<input name="title" required maxlength="100" value="{{ old('title', $item?->title) }}"></label>
<label>Danh mục<select name="category_id" required>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $item?->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></label>
<label>Khu vực<select name="area_id" required>@foreach($areas as $a)<option value="{{ $a->id }}" @selected(old('area_id', $item?->area_id) == $a->id)>{{ $a->name }}</option>@endforeach</select></label>
<label>Tình trạng<select name="condition">@foreach(['Mới','Như mới','Đã dùng'] as $condition)<option @selected(old('condition', $item?->condition) === $condition)>{{ $condition }}</option>@endforeach</select></label>
<label>Giá (₫), nhập 0 để cho tặng<input type="number" name="price" required min="0" max="999999999" value="{{ old('price', $item?->price) }}"></label>
<label>Mô tả<textarea name="description" required maxlength="2000">{{ old('description', $item?->description) }}</textarea></label>
<label>Ảnh JPG, PNG hoặc WebP (tối đa 4 ảnh, 1 MB mỗi ảnh)<input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" data-images></label>
@if($item)<p class="muted">Khi tải ảnh mới, ảnh cũ sẽ được thay thế.</p>@endif
<button class="primary">Gửi kiểm duyệt</button>
</form>
@endsection
