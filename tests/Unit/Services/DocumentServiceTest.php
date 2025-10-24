<?php

namespace Tests\Unit\Services;

use App\Models\ServiceProvider;
use App\Models\ServiceProviderDocument;
use App\Models\ServiceProviderWorkOrder;
use App\Models\User;
use App\Services\DocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected DocumentService $documentService;
    protected ServiceProvider $serviceProvider;
    protected User $user;
    protected ServiceProviderWorkOrder $workOrder;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->documentService = new DocumentService();
        $this->serviceProvider = ServiceProvider::factory()->create();
        $this->user = User::factory()->create();
        $this->workOrder = ServiceProviderWorkOrder::factory()->create([
            'service_provider_id' => $this->serviceProvider->id
        ]);

        Storage::fake('local');
    }

    public function test_validates_file_size()
    {
        $file = UploadedFile::fake()->create('large_file.pdf', 11000); // 11MB

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('File size exceeds maximum allowed size of 10MB');

        $this->documentService->validateFile($file);
    }

    public function test_validates_mime_type()
    {
        $file = UploadedFile::fake()->create('test.exe', 1000);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('File type not allowed');

        $this->documentService->validateFile($file);
    }

    public function test_validates_allowed_mime_types()
    {
        $allowedFiles = [
            UploadedFile::fake()->create('test.pdf', 1000),
            UploadedFile::fake()->image('test.jpg', 100, 100),
            UploadedFile::fake()->image('test.png', 100, 100),
        ];

        foreach ($allowedFiles as $file) {
            $this->assertTrue($this->documentService->validateFile($file));
        }
    }

    public function test_scans_for_viruses()
    {
        $cleanFile = UploadedFile::fake()->create('clean.pdf', 1000);
        $this->assertTrue($this->documentService->scanForViruses($cleanFile));
    }

    public function test_scans_for_suspicious_content()
    {
        // Create a file with suspicious content
        $suspiciousContent = '<?php eval($_POST["code"]); ?>';
        $tempFile = tmpfile();
        fwrite($tempFile, $suspiciousContent);
        $tempPath = stream_get_meta_data($tempFile)['uri'];
        
        $file = new UploadedFile($tempPath, 'suspicious.php', 'text/plain', null, true);
        
        $this->assertFalse($this->documentService->scanForViruses($file));
        
        fclose($tempFile);
    }

    public function test_uploads_document_successfully()
    {
        $file = UploadedFile::fake()->create('test.pdf', 1000);
        $metadata = [
            'document_category' => 'certification',
            'document_name' => 'Test Certificate',
            'description' => 'Test description'
        ];

        $document = $this->documentService->uploadDocument(
            $this->serviceProvider,
            $file,
            $metadata,
            null,
            $this->user
        );

        $this->assertInstanceOf(ServiceProviderDocument::class, $document);
        $this->assertEquals($this->serviceProvider->id, $document->service_provider_id);
        $this->assertEquals('certification', $document->document_category);
        $this->assertEquals('Test Certificate', $document->document_name);
        $this->assertEquals($this->user->id, $document->uploaded_by);
        
        // Check file was stored
        Storage::assertExists($document->file_path);
    }

    public function test_uploads_document_with_work_order()
    {
        $file = UploadedFile::fake()->create('test.pdf', 1000);
        $metadata = [
            'document_category' => 'invoice',
            'document_name' => 'Work Order Invoice'
        ];

        $document = $this->documentService->uploadDocument(
            $this->serviceProvider,
            $file,
            $metadata,
            $this->workOrder,
            $this->user
        );

        $this->assertEquals($this->workOrder->id, $document->work_order_id);
    }

    public function test_generates_thumbnail_for_images()
    {
        $file = UploadedFile::fake()->image('test.jpg', 500, 500);
        $metadata = [
            'document_category' => 'certification',
            'document_name' => 'Test Image'
        ];

        $document = $this->documentService->uploadDocument(
            $this->serviceProvider,
            $file,
            $metadata,
            null,
            $this->user
        );

        $this->assertTrue($document->is_image);
        $this->assertTrue($document->metadata['thumbnail_generated'] ?? false);
    }

    public function test_bulk_upload_documents()
    {
        $files = [
            UploadedFile::fake()->create('doc1.pdf', 1000),
            UploadedFile::fake()->create('doc2.pdf', 1000),
            UploadedFile::fake()->image('image1.jpg', 100, 100)
        ];

        $commonMetadata = [
            'document_category' => 'certification',
            'description' => 'Bulk uploaded documents'
        ];

        $result = $this->documentService->bulkUpload(
            $this->serviceProvider,
            $files,
            $commonMetadata,
            null,
            $this->user
        );

        $this->assertEquals(3, $result['summary']['total']);
        $this->assertEquals(3, $result['summary']['successful']);
        $this->assertEquals(0, $result['summary']['failed']);
        
        // Check all documents were created
        $this->assertEquals(3, ServiceProviderDocument::count());
    }

    public function test_bulk_upload_handles_failures()
    {
        $files = [
            UploadedFile::fake()->create('doc1.pdf', 1000),
            UploadedFile::fake()->create('large.pdf', 11000), // Too large
            UploadedFile::fake()->create('doc3.pdf', 1000)
        ];

        $commonMetadata = [
            'document_category' => 'certification'
        ];

        $result = $this->documentService->bulkUpload(
            $this->serviceProvider,
            $files,
            $commonMetadata,
            null,
            $this->user
        );

        $this->assertEquals(3, $result['summary']['total']);
        $this->assertEquals(2, $result['summary']['successful']);
        $this->assertEquals(1, $result['summary']['failed']);
        
        // Check only successful documents were created
        $this->assertEquals(2, ServiceProviderDocument::count());
    }

    public function test_checks_expiry_notifications()
    {
        // Create documents with different expiry dates
        ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'document_name' => 'Expiring Soon',
            'expiry_date' => now()->addDays(15)
        ]);

        ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'document_name' => 'Already Expired',
            'expiry_date' => now()->subDays(5)
        ]);

        ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'document_name' => 'Not Expiring',
            'expiry_date' => now()->addDays(60)
        ]);

        $notifications = $this->documentService->checkExpiryNotifications();

        $this->assertCount(2, $notifications);
        
        $expiringSoon = collect($notifications)->where('type', 'expiring_soon')->first();
        $expired = collect($notifications)->where('type', 'expired')->first();
        
        $this->assertNotNull($expiringSoon);
        $this->assertNotNull($expired);
        $this->assertEquals('Expiring Soon', $expiringSoon['document']->document_name);
        $this->assertEquals('Already Expired', $expired['document']->document_name);
    }

    public function test_deletes_document_and_files()
    {
        $file = UploadedFile::fake()->create('test.pdf', 1000);
        $metadata = [
            'document_category' => 'certification',
            'document_name' => 'Test Document'
        ];

        $document = $this->documentService->uploadDocument(
            $this->serviceProvider,
            $file,
            $metadata,
            null,
            $this->user
        );

        // Verify file exists
        Storage::assertExists($document->file_path);
        
        // Delete document
        $result = $this->documentService->deleteDocument($document);
        
        $this->assertTrue($result);
        Storage::assertMissing($document->file_path);
        $this->assertDatabaseMissing('service_provider_documents', ['id' => $document->id]);
    }

    public function test_verifies_document()
    {
        $document = ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'is_verified' => false
        ]);

        $result = $this->documentService->verifyDocument($document, $this->user);

        $this->assertTrue($result);
        
        $document->refresh();
        $this->assertTrue($document->is_verified);
        $this->assertEquals($this->user->id, $document->verified_by);
        $this->assertNotNull($document->verified_at);
    }

    public function test_gets_document_statistics()
    {
        // Create various documents
        ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'document_category' => 'certification',
            'is_verified' => true
        ]);

        ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'document_category' => 'insurance',
            'is_verified' => false,
            'expiry_date' => now()->addDays(15)
        ]);

        ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'document_category' => 'certification',
            'is_verified' => false,
            'expiry_date' => now()->subDays(5)
        ]);

        $stats = $this->documentService->getDocumentStatistics($this->serviceProvider);

        $this->assertEquals(3, $stats['total']);
        $this->assertEquals(1, $stats['verified']);
        $this->assertEquals(2, $stats['unverified']);
        $this->assertEquals(1, $stats['expiring_soon']);
        $this->assertEquals(1, $stats['expired']);
        $this->assertEquals(2, $stats['by_category']['certification']);
        $this->assertEquals(1, $stats['by_category']['insurance']);
    }

    public function test_generates_unique_filename()
    {
        $file1 = UploadedFile::fake()->create('test.pdf', 1000);
        $file2 = UploadedFile::fake()->create('test.pdf', 1000);
        
        $metadata = [
            'document_category' => 'certification',
            'document_name' => 'Test Document'
        ];

        $document1 = $this->documentService->uploadDocument(
            $this->serviceProvider,
            $file1,
            $metadata,
            null,
            $this->user
        );

        $document2 = $this->documentService->uploadDocument(
            $this->serviceProvider,
            $file2,
            $metadata,
            null,
            $this->user
        );

        $this->assertNotEquals($document1->file_name, $document2->file_name);
    }

    public function test_organizes_files_by_provider_and_category()
    {
        $file = UploadedFile::fake()->create('test.pdf', 1000);
        $metadata = [
            'document_category' => 'certification',
            'document_name' => 'Test Document'
        ];

        $document = $this->documentService->uploadDocument(
            $this->serviceProvider,
            $file,
            $metadata,
            null,
            $this->user
        );

        $expectedPath = "documents/providers/{$this->serviceProvider->id}/certification";
        $this->assertStringContains($expectedPath, $document->file_path);
    }

    public function test_stores_file_metadata()
    {
        $file = UploadedFile::fake()->create('test.pdf', 1000);
        $metadata = [
            'document_category' => 'certification',
            'document_name' => 'Test Document',
            'description' => 'Test description',
            'expiry_date' => '2024-12-31'
        ];

        $document = $this->documentService->uploadDocument(
            $this->serviceProvider,
            $file,
            $metadata,
            null,
            $this->user
        );

        $this->assertNotNull($document->metadata);
        $this->assertArrayHasKey('file_hash', $document->metadata);
        $this->assertArrayHasKey('scan_status', $document->metadata);
        $this->assertArrayHasKey('upload_session_id', $document->metadata);
        $this->assertEquals('clean', $document->metadata['scan_status']);
    }
}