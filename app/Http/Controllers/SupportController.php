<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SupportController extends Controller
{
    /**
     * Create a new support ticket
     */
    public function createTicket(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'required|string|in:low,medium,high,critical',
            'category' => 'required|string',
        ]);

        try {
            // Logic to create a support ticket
            // This would typically involve creating a record in the database
            
            return response()->json([
                'success' => true,
                'message' => 'Support ticket created successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create support ticket', ['error' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create support ticket'
            ], 500);
        }
    }
}