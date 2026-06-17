<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
},['guards' => ['sanctum']]);

Broadcast::channel('user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
}, ['guards' => ['sanctum']]);

Broadcast::channel('presence-auction.{id}', function ($user, $id) {
    return ['id' => $user->id, 'name' => $user->name];
}, ['guards' => ['sanctum']]);

Broadcast::channel('auction.{id}', function ($user, $id) {
    return true;
}, ['guards' => ['sanctum']]);