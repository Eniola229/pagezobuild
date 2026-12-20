<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;

/** Ownership proof file for custom domains: /.well-known/pagezo-verify/{token}. */
class VerifyController extends Controller
{
    public function show(string $token)
    {
        return response('pagezo-verify: '.$token, 200, ['Content-Type' => 'text/plain']);
    }
}
