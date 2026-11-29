<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class AboutController extends Controller
{
    public function __invoke(): Response
    {
        // Static data galing sa config/team.php (course at members): walang input, walang query
        return Inertia::render('about', config('team'));
    }
}