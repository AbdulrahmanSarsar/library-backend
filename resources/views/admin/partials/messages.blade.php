@if(session('success'))<div class="p-3 rounded-xl bg-green-50 text-green-800 border border-green-200" role="status">{{ session('success') }}</div>@endif
@if(session('error') || $errors->any())
<div class="p-4 rounded-xl bg-red-50 text-red-800 border border-red-200" role="alert">
    @if(session('error'))<p>{{ session('error') }}</p>@endif
    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
</div>
@endif