<?php

namespace App\Http\Controllers;

class HomeController extends Controller
{
    public function index()
    {
        // Seluruh konten landing (kontak, peta, layanan) diatur di resources/views/home.blade.php
        return view('home');
    }
}
