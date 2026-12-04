@if ($errors->any())
    <div role="alert" class="notice notice-danger">
        <x-icon name="alert" />
        <ul class="grid min-w-0 gap-1">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
