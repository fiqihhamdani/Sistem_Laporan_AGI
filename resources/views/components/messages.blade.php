@if(session('notice'))
    <div class="flash success" role="status"><x-icon name="check" :size="18" /> {{ session('notice') }}</div>
@endif
@if(session('warning'))
    <div class="flash" role="status">{{ session('warning') }}</div>
@endif
@if($errors->any())
    <div class="flash error" role="alert">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif
