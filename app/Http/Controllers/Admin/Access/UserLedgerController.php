<?php

namespace App\Http\Controllers\Admin\Access;

use App\Http\Controllers\Controller;
use App\Http\Resources\Access\UserResource;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserLedgerController extends Controller
{
    public function show(Request $request, User $user): Response
    {
        abort_unless($request->user()?->can('users.view'), 403);

        $transactions = Transaction::query()
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Admin/Users/Ledger', [
            'user' => new UserResource($user->load('roles:id,name,display_name,panel')),
            'transactions' => $transactions,
        ]);
    }
}
