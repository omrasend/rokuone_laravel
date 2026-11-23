<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function home()
    {
        return view('home', [
            'title' => 'Smart Environment Monitor',
            'description' => 'Monitoring lingkungan berbasis IoT Kampus.'
        ]);
    }
}