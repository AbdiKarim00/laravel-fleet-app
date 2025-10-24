<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $flash = [];
        
        // Check for array of flash messages first
        if ($request->session()->has('flash')) {
            $sessionFlash = $request->session()->get('flash');
            
            // If it's an array of messages, add them all
            if (is_array($sessionFlash)) {
                // If it's an associative array with 'type' and 'message', treat as single message
                if (isset($sessionFlash['type']) && isset($sessionFlash['message'])) {
                    $flash[] = [
                        'type' => $sessionFlash['type'],
                        'message' => $sessionFlash['message']
                    ];
                } else {
                    // Otherwise assume it's an array of messages
                    foreach ($sessionFlash as $message) {
                        if (is_array($message) && isset($message['type']) && isset($message['message'])) {
                            $flash[] = [
                                'type' => $message['type'],
                                'message' => $message['message']
                            ];
                        }
                    }
                }
            }
        }
        
        // Also check for individual flash messages
        $flashMessages = ['success', 'error', 'warning', 'info'];
        
        foreach ($flashMessages as $type) {
            if ($request->session()->has($type)) {
                $flash[] = [
                    'type' => $type,
                    'message' => $request->session()->get($type)
                ];
            }
        }
        
        // Add validation errors to flash messages
        if ($errors = $request->session()->get('errors')) {
            $errorMessages = [];
            
            foreach ($errors->getMessages() as $field => $messages) {
                foreach ($messages as $message) {
                    $errorMessages[] = [
                        'type' => 'error',
                        'message' => $message,
                        'field' => $field
                    ];
                }
            }
            
            $flash = array_merge($flash, $errorMessages);
        }
        
        // Get validation errors if they exist
        $errorBag = $request->session()->get('errors');
        
        // Log the flash messages being sent to the frontend for debugging
        if (!empty($flash)) {
            \Log::debug('Sending flash messages to frontend', ['flash' => $flash]);
        }
        
        $user = $request->user();
        
        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->name,
                    'role_display_name' => $user->role?->display_name,
                    'permissions' => $user->role?->permissions ?? [],
                    'preferences' => $user->preferences ?? [],
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ] : null,
            ],
            'flash' => $flash,
            'errors' => $errorBag ? $errorBag->getMessages() : (object) [],
            'csrf_token' => csrf_token(),
            'csrfToken' => csrf_token(),
        ]);
    }
}
