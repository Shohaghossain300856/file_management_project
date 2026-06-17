<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MyDriveController extends Controller
{
    public function index()
    {
        return view('backend.mydrive.index');
    }
}
