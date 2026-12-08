<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class BerandaController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        return redirect()->route('login');
    }
}