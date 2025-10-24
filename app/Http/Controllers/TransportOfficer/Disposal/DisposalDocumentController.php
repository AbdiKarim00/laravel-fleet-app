<?php

namespace App\Http\Controllers\TransportOfficer\Disposal;

use App\Http\Controllers\Controller;
use App\Models\DisposalDocument;
use App\Models\AssetDisposal;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class DisposalDocumentController extends Controller
{
    /**
     * Display a listing of disposal documents
     */
    public function index(Request $request)
    {
        $documents = DisposalDocument::query()
            ->with(['assetDisposal.vehicle', 'uploadedBy'])
            ->when($request->search, fn($query, $search) =>
                $query->whereHas('assetDisposal.vehicle', fn($q) =>
                    $q->where('registration_number', 'ILIKE', "%{$search}%")
                      ->orWhere('make_model', 'ILIKE', "%{$search}%")
                )
                ->orWhere('document_name', 'ILIKE', "%{$search}%")
                ->orWhere('document_type', 'ILIKE', "%{$search}%")
            )
            ->when($request->type, fn($query, $type) =>
                $query->where('document_type', $type)
            )
            ->when($request->status, fn($query, $status) =>
                $query->where('status', $status)
            )
            ->orderBy($request->sort ?? 'created_at', $request->direction ?? 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('TransportOfficer/Disposal/Documentation/Index', [
            'documents' => $documents,
            'filters' => $request->only(['search', 'type', 'status', 'sort', 'direction']),
            'documentTypes' => DisposalDocument::DOCUMENT_TYPES,
            'statuses' => DisposalDocument::STATUSES,
            'stats' => [
                'total' => DisposalDocument::count(),
                'pending_review' => DisposalDocument::where('status', 'pending_review')->count(),
                'approved' => DisposalDocument::where('status', 'approved')->count(),
                'expired' => DisposalDocument::where('status', 'expired')->count(),
            ]
        ]);
    }

    /**
     * Show the form for creating a new document
     */
    public function create(Request $request)
    {
        $assetDisposal = null;
        if ($request->asset_disposal_id) {
            $assetDisposal = AssetDisposal::with('vehicle')->find($request->asset_disposal_id);
        }

        $disposalsNeedingDocs = AssetDisposal::with('vehicle')
            ->whereIn('status', ['approved', 'in_progress', 'completed'])
            ->get();

        return Inertia::render('TransportOfficer/Disposal/Documentation/Create', [
            'disposalsNeedingDocs' => $disposalsNeedingDocs,
            'selectedDisposal' => $assetDisposal,
            'documentTypes' => DisposalDocument::DOCUMENT_TYPES,
        ]);
    }

    /**
     * Store a newly created document
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'asset_disposal_id' => 'required|exists:asset_disposals,id',
            'document_type' => ['required', Rule::in(array_keys(DisposalDocument::DOCUMENT_TYPES))],
            'document_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240', // 10MB max
            'issued_by' => 'nullable|string',
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after:issue_date',
            'compliance_requirements' => 'nullable|array',
            'metadata' => 'nullable|array',
        ]);

        // Handle file upload
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('disposal-documents', $filename, 'public');
            
            $validated['file_path'] = $path;
            $validated['file_name'] = $file->getClientOriginalName();
            $validated['file_size'] = $file->getSize();
            $validated['mime_type'] = $file->getMimeType();
        }

        $validated['uploaded_by'] = auth()->id();
        $validated['status'] = 'pending_review';

        $document = DisposalDocument::create($validated);

        return redirect()->route('transport.disposal.documentation.show', $document)
            ->with('success', 'Disposal document uploaded successfully.');
    }

    /**
     * Display the specified document
     */
    public function show(DisposalDocument $document)
    {
        $document->load(['assetDisposal.vehicle', 'uploadedBy', 'reviewedBy']);

        return Inertia::render('TransportOfficer/Disposal/Documentation/Show', [
            'document' => $document,
            'assetDisposal' => $document->assetDisposal,
            'vehicle' => $document->assetDisposal->vehicle,
            'canDownload' => Storage::disk('public')->exists($document->file_path),
        ]);
    }

    /**
     * Show the form for editing the specified document
     */
    public function edit(DisposalDocument $document)
    {
        $document->load(['assetDisposal.vehicle']);

        return Inertia::render('TransportOfficer/Disposal/Documentation/Edit', [
            'document' => $document,
            'documentTypes' => DisposalDocument::DOCUMENT_TYPES,
            'statuses' => DisposalDocument::STATUSES,
        ]);
    }

    /**
     * Update the specified document
     */
    public function update(Request $request, DisposalDocument $document)
    {
        $validated = $request->validate([
            'document_type' => ['required', Rule::in(array_keys(DisposalDocument::DOCUMENT_TYPES))],
            'document_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'issued_by' => 'nullable|string',
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after:issue_date',
            'compliance_requirements' => 'nullable|array',
            'metadata' => 'nullable|array',
            'status' => ['required', Rule::in(array_keys(DisposalDocument::STATUSES))],
        ]);

        // Handle file replacement
        if ($request->hasFile('file')) {
            // Delete old file
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }

            $file = $request->file('file');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('disposal-documents', $filename, 'public');
            
            $validated['file_path'] = $path;
            $validated['file_name'] = $file->getClientOriginalName();
            $validated['file_size'] = $file->getSize();
            $validated['mime_type'] = $file->getMimeType();
        }

        $document->update($validated);

        return redirect()->route('transport.disposal.documentation.show', $document)
            ->with('success', 'Disposal document updated successfully.');
    }

    /**
     * Remove the specified document
     */
    public function destroy(DisposalDocument $document)
    {
        // Delete file from storage
        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();

        return redirect()->route('transport.disposal.documentation.index')
            ->with('success', 'Disposal document deleted successfully.');
    }

    /**
     * Download document file
     */
    public function download(DisposalDocument $document)
    {
        if (!$document->file_path || !Storage::disk('public')->exists($document->file_path)) {
            return back()->withErrors([
                'document' => 'Document file not found.'
            ]);
        }

        return Storage::disk('public')->download($document->file_path, $document->file_name);
    }

    /**
     * Approve document
     */
    public function approve(Request $request, DisposalDocument $document)
    {
        $validated = $request->validate([
            'review_notes' => 'nullable|string',
        ]);

        $document->update([
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_notes' => $validated['review_notes'],
        ]);

        return back()->with('success', 'Document approved successfully.');
    }

    /**
     * Reject document
     */
    public function reject(Request $request, DisposalDocument $document)
    {
        $validated = $request->validate([
            'review_notes' => 'required|string',
        ]);

        $document->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_notes' => $validated['review_notes'],
        ]);

        return back()->with('success', 'Document rejected.');
    }

    /**
     * Mark document as expired
     */
    public function markExpired(DisposalDocument $document)
    {
        $document->update([
            'status' => 'expired',
        ]);

        return back()->with('success', 'Document marked as expired.');
    }

    /**
     * Generate compliance report
     */
    public function complianceReport(Request $request)
    {
        $validated = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'document_type' => 'nullable|string',
        ]);

        $query = DisposalDocument::with(['assetDisposal.vehicle']);

        if ($validated['date_from']) {
            $query->where('created_at', '>=', $validated['date_from']);
        }

        if ($validated['date_to']) {
            $query->where('created_at', '<=', $validated['date_to']);
        }

        if ($validated['document_type']) {
            $query->where('document_type', $validated['document_type']);
        }

        $documents = $query->get();

        $report = [
            'summary' => [
                'total_documents' => $documents->count(),
                'approved_documents' => $documents->where('status', 'approved')->count(),
                'pending_documents' => $documents->where('status', 'pending_review')->count(),
                'expired_documents' => $documents->where('status', 'expired')->count(),
                'compliance_rate' => $documents->count() > 0 
                    ? ($documents->where('status', 'approved')->count() / $documents->count()) * 100 
                    : 0,
            ],
            'by_type' => $documents->groupBy('document_type')->map(function ($docs, $type) {
                return [
                    'type' => $type,
                    'total' => $docs->count(),
                    'approved' => $docs->where('status', 'approved')->count(),
                    'pending' => $docs->where('status', 'pending_review')->count(),
                ];
            })->values(),
            'expiring_soon' => DisposalDocument::where('expiry_date', '<=', now()->addDays(30))
                ->where('expiry_date', '>', now())
                ->with(['assetDisposal.vehicle'])
                ->get(),
        ];

        return response()->json($report);
    }

    /**
     * Get document analytics
     */
    public function analytics()
    {
        $analytics = [
            'summary' => [
                'total_documents' => DisposalDocument::count(),
                'pending_review' => DisposalDocument::where('status', 'pending_review')->count(),
                'approved_documents' => DisposalDocument::where('status', 'approved')->count(),
                'expired_documents' => DisposalDocument::where('status', 'expired')->count(),
            ],
            'by_type' => DisposalDocument::selectRaw('document_type, COUNT(*) as count')
                ->groupBy('document_type')
                ->get(),
            'monthly_uploads' => DisposalDocument::selectRaw('DATE_TRUNC(\'month\', created_at) as month, COUNT(*) as count')
                ->groupBy('month')
                ->orderBy('month')
                ->get(),
            'compliance_status' => DisposalDocument::selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->get(),
        ];

        return response()->json($analytics);
    }
}