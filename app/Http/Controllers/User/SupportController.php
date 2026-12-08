<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;

class SupportController extends Controller
{
    /**
     * Show dashboard support resources.
     */
    public function index()
    {
        return view('dashboard.support.index');
    }
}
