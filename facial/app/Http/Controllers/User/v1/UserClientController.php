<?php

namespace App\Http\Controllers\User\v1;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class UserClientController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load(['role', 'organisation', 'stream', 'studentProfile']);

        $todayClasses = collect();

        return view('user.home', compact('user', 'todayClasses'));
    }

    public function show(Request $request): View
    {
        $user = $request->user()->load(['role', 'organisation', 'stream']);

        return view('user.profile', compact('user'));
    }
}