<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Site\PageController;

/** The home page is the marketing home. */
class HomeController extends Controller
{
    public function __invoke(PageController $page)
    {
        return $page->home();
    }
}
