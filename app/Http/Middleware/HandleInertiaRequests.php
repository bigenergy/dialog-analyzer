<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => ['value' => $user->role->value, 'label' => $user->role->label()],
                    'is_admin' => $user->isAdmin(),
                ] : null,
            ],
            'flash' => function () use ($request) {
                $messages = [
                    'success' => $request->session()->get('success'),
                    'warning' => $request->session()->get('warning'),
                    'error' => $request->session()->get('error'),
                ];

                // id отличает новое сообщение от того же, восстановленного из истории браузера.
                return ['id' => array_filter($messages) ? (string) Str::uuid() : null, ...$messages];
            },
        ];
    }
}
