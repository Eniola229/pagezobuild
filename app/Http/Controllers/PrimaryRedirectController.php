<?php

namespace App\Http\Controllers;

use App\Support\Hosts;
use Illuminate\Http\Request;

class PrimaryRedirectController extends Controller
{
    public function __invoke(Request $request)
    {
        return redirect()->away(Hosts::primaryUrl($request->getRequestUri()), 301);
    }
}
