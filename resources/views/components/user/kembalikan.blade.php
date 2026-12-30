@props(['user'])
<form method="POST" action="{{ route('master.users.restore', $user->id_user) }}" data-periksa="kembalikan-user" data-nama="{{ $user->nama_user }}">
    @csrf
    @method('PUT')
    <button type="submit" {{ $attributes->class('l-btn') }}><x-ph name="arrow-counter-clockwise" />Kembalikan</button>
</form>
