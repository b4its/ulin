<?php

namespace App\Http\Controllers;

use App\Support\UlinDummyData;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function index(): View
    {
        return view('public.home', [
            'featuredRequest' => UlinDummyData::findRequest('UL-0151'),
            'users' => UlinDummyData::users(),
        ]);
    }
}
