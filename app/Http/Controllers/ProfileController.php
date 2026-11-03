<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Profile and password updates are handled by Fortify's routes.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/profile');
    }
}
