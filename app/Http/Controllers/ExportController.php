<?php

namespace App\Http\Controllers;

use App\Models\Export;
use App\Models\ExportTemplate;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ExportController extends Controller
{
    public function __construct(
        private ExportService $exportService
    ) {}

    /**
     * Start a new export
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:service_providers',
            'format' => 'required|in:excel,csv,pdf',
            'criteria' => 'array',
            'template_id' => 'nullable|exists:export_templates,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = $this->exportService->exportServiceProviders(
                $request->input('criteria', []),
                $request->input('format'),
                $request->input('template_id'),
                Auth::id()
            );

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Export failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get export progress
     */
    public function show(int $id): JsonResponse
    {
        try {
            $export = Export::where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            $progress = $this->exportService->getExportProgress($id);

            return response()->json([
                'success' => true,
                'data' => $progress,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Export not found',
            ], 404);
        }
    }

    /**
     * Download export file
     */
    public function download(int $id)
    {
        try {
            $export = Export::where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            return $this->exportService->downloadExport($id);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Export file not available: ' . $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Get user's export history
     */
    public function index(Request $request): JsonResponse
    {
        $limit = min($request->input('limit', 20), 100);
        
        $exports = $this->exportService->getUserExports(Auth::id(), $limit);

        return response()->json([
            'success' => true,
            'data' => $exports->map(function ($export) {
                return [
                    'id' => $export->id,
                    'type' => $export->type,
                    'format' => $export->format,
                    'status' => $export->status,
                    'file_name' => $export->file_name,
                    'file_size' => $export->file_size,
                    'total_records' => $export->total_records,
                    'processed_records' => $export->processed_records,
                    'download_count' => $export->download_count,
                    'download_url' => $export->status === 'completed' ? 
                        route('exports.download', $export->id) : null,
                    'error_message' => $export->error_message,
                    'created_at' => $export->created_at,
                    'completed_at' => $export->completed_at,
                    'last_downloaded_at' => $export->last_downloaded_at,
                ];
            }),
        ]);
    }

    /**
     * Delete an export
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $export = Export::where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            // Delete file if exists
            if ($export->file_path && \Storage::exists($export->file_path)) {
                \Storage::delete($export->file_path);
            }

            $export->delete();

            return response()->json([
                'success' => true,
                'message' => 'Export deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete export',
            ], 404);
        }
    }

    /**
     * Get available export templates
     */
    public function templates(Request $request): JsonResponse
    {
        $type = $request->input('type', 'service_providers');
        $format = $request->input('format');

        $query = ExportTemplate::where('type', $type);
        
        if ($format) {
            $query->where('format', $format);
        }

        $templates = $query->orderBy('is_default', 'desc')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $templates->map(function ($template) {
                return [
                    'id' => $template->id,
                    'name' => $template->name,
                    'description' => $template->description,
                    'type' => $template->type,
                    'format' => $template->format,
                    'is_default' => $template->is_default,
                    'columns' => $template->columns,
                    'created_at' => $template->created_at,
                ];
            }),
        ]);
    }

    /**
     * Create or update export template
     */
    public function storeTemplate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'type' => 'required|in:service_providers',
            'format' => 'required|in:excel,csv,pdf',
            'columns' => 'required|array',
            'is_default' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            // If setting as default, remove default from others
            if ($request->boolean('is_default')) {
                ExportTemplate::where('type', $request->input('type'))
                    ->where('format', $request->input('format'))
                    ->update(['is_default' => false]);
            }

            $template = ExportTemplate::create([
                'name' => $request->input('name'),
                'description' => $request->input('description'),
                'type' => $request->input('type'),
                'format' => $request->input('format'),
                'columns' => $request->input('columns'),
                'is_default' => $request->boolean('is_default', false),
                'created_by' => Auth::id(),
            ]);

            return response()->json([
                'success' => true,
                'data' => $template,
                'message' => 'Template created successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create template: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update export template
     */
    public function updateTemplate(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'columns' => 'required|array',
            'is_default' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $template = ExportTemplate::where('id', $id)
                ->where('created_by', Auth::id())
                ->firstOrFail();

            // If setting as default, remove default from others
            if ($request->boolean('is_default') && !$template->is_default) {
                ExportTemplate::where('type', $template->type)
                    ->where('format', $template->format)
                    ->update(['is_default' => false]);
            }

            $template->update([
                'name' => $request->input('name'),
                'description' => $request->input('description'),
                'columns' => $request->input('columns'),
                'is_default' => $request->boolean('is_default', false),
            ]);

            return response()->json([
                'success' => true,
                'data' => $template,
                'message' => 'Template updated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update template',
            ], 404);
        }
    }

    /**
     * Delete export template
     */
    public function destroyTemplate(int $id): JsonResponse
    {
        try {
            $template = ExportTemplate::where('id', $id)
                ->where('created_by', Auth::id())
                ->firstOrFail();

            $template->delete();

            return response()->json([
                'success' => true,
                'message' => 'Template deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete template',
            ], 404);
        }
    }
}