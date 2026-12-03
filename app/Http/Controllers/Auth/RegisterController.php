<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RegisterController extends Controller
{
    public function create(): Response
    {
        return response('Halaman Registrasi');
    }

    public function store(Request $request): Response
    {
        return response(
            'Proses registrasi belum diimplementasikan.',
            501
        );
    }
}
