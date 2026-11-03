<?php
use Illuminate\Support\Facades\Broadcast;
use App\Models\User;
Broadcast::channel('laporin', function (User $user) { return $user->status_aktif === true; });
