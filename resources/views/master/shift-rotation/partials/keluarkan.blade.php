<form method="POST" action="{{ route('master.shift-rotation.anggota.destroy', [$jadwal, $a]) }}" data-periksa="keluarkan-anggota" data-nama="{{ $a->user->nama_user }}" data-grup="{{ $jadwal->nama_jadwal }}" data-operator="{{ (int) ($a->user->hasPermission('operator.checkin')) }}">
    @csrf
    @method('DELETE')
    <button type="submit" class="l-x" aria-label="Keluarkan {{ $a->user->nama_user }}" title="Keluarkan dari grup"><x-ph name="trash" /></button>
</form>
