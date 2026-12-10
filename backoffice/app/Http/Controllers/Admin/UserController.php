<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\View\View;

// Liste des comptes (réservée à l'admin, lecture seule)
class UserController extends Controller
{
    public function index(): View
    {
        $users = User::withCount(['programs', 'workoutLogs'])
            ->withMax('workoutLogs', 'performed_on')   // date de la dernière séance
            ->orderBy('name')
            ->get();

        return view('admin.users.index', compact('users'));
    }
}
