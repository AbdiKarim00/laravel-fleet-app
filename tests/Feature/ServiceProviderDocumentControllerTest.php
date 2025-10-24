<?php

namespace Tests\Feature;

use App\Models\ServiceProvider;
use App\Models\ServiceProviderDocument;
use App\Models\ServiceProviderWorkOrder;
use App\Models\User;
use App\Services\DocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceProviderDocumentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $transportOfficer;
    protected User $systemAdmin;
    protected User $regularUser;
    protected ServiceProvider $serviceProvider;
    protected ServiceProviderWorkOrder $workOrder;

    protected function setUp(): void
    {
        parent::setUp();

        // Create users with different roles
        $this->transportOfficer = User::factory()->create();
        $this->transportOfficer->assignRole('transport_officer');

        $this->systemAdmin = User::factory()->create();
        $this->systemAdmin->assignRole('system_admin');

        $this->regularUser = User::factory()->create();

        $this->serviceProvider = ServiceProvider::factory()->create();
        $this->workOrder = ServiceProviderWorkOrder::factory()->create([
            'service_provider_id' => $this->serviceProvider->id
        ]);

        Storage::fake('local');
    }

    public function test_index_displays_documents_for_authorized_users()
    {
        $this->actingAs($this->transportOfficer);

        ServiceProviderDocument::factory()->count(3)->create([
            'service_provider_id' => $this->serviceProvider->id
        ]);

        $response = $this->get(route('transport.maintenance.providers.documents.index', $this->serviceProvider));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Transport/Maintenance/Providers/Documents/Index')
                 ->has('documents.data', 3)
                 ->has('statistics')
                 ->has('categories')
        );
    }

    public function test_index_denies_access_to_unauthorized_users()
    {
        $this->actingAs($this->regularUser);

        $response = $this->get(route('transport.maintenance.providers.documents.index', $this->serviceProvider));

        $response->assertForbidden();
    }

    public function test_index_applies_category_filter()
    {
        $this->actingAs($this->transportOfficer);

        ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'document_category' => 'certification'
        ]);

        ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'document_category' => 'insurance'
        ]);

        $response = $this->get(route('transport.maintenance.providers.documents.index', [
            $this->serviceProvider,
            'category' => 'certification'
        ]));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->has('documents.data', 1)
                 ->where('documents.data.0.document_category', 'certification')
        );
    }

    public function test_index_applies_search_filter()
    {
        $this->actingAs($this->transportOfficer);

        ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'document_name' => 'Important Certificate'
        ]);

        ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'document_name' => 'Regular Document'
        ]);

        $response = $this->get(route('transport.maintenance.providers.documents.index', [
            $this->serviceProvider,
            'search' => 'Important'
        ]));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->has('documents.data', 1)
                 ->where('documents.data.0.document_name', 'Important Certificate')
        );
    }

    public function test_create_displays_form_for_authorized_users()
    {
        $this->actingAs($this->transportOfficer);

        $response = $this->get(route('transport.maintenance.providers.documents.create', $this->serviceProvider));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Transport/Maintenance/Providers/Documents/Create')
                 ->has('serviceProvider')
                 ->has('categories')
        );
    }

    public function test_store_uploads_document_successfully()
    {
        $this->actingAs($this->transportOfficer);

        $file = UploadedFile::fake()->create('test.pdf', 1000);

        $response = $this->post(route('transport.maintenance.providers.documents.store', $this->serviceProvider), [
            'file' => $file,
            'document_category' => 'certification',
            'document_name' => 'Test Certificate',
            'description' => 'Test description'
        ]);

        $response->assertRedirect(route('transport.maintenance.providers.documents.index', $this->serviceProvider));
        $response->assertSessionHas('toast.type', 'success');

        $this->assertDatabaseHas('service_provider_documents', [
            'service_provider_id' => $this->serviceProvider->id,
            'document_category' => 'certification',
            'document_name' => 'Test Certificate',
            'uploaded_by' => $this->transportOfficer->id
        ]);

        // Check file was stored
        $document = ServiceProviderDocument::first();
        Storage::assertExists($document->file_path);
    }

    public function test_store_validates_file_requirements()
    {
        $this->actingAs($this->transportOfficer);

        // Test missing file
        $response = $this->post(route('transport.maintenance.providers.documents.store', $this->serviceProvider), [
            'document_category' => 'certification',
            'document_name' => 'Test Certificate'
        ]);

        $response->assertSessionHasErrors(['file']);

        // Test invalid file type
        $file = UploadedFile::fake()->create('test.exe', 1000);

        $response = $this->post(route('transport.maintenance.providers.documents.store', $this->serviceProvider), [
            'file' => $file,
            'document_category' => 'certification',
            'document_name' => 'Test Certificate'
        ]);

        $response->assertSessionHasErrors(['file']);

        // Test file too large
        $file = UploadedFile::fake()->create('large.pdf', 11000); // 11MB

        $response = $this->post(route('transport.maintenance.providers.documents.store', $this->serviceProvider), [
            'file' => $file,
            'document_category' => 'certification',
            'document_name' => 'Test Certificate'
        ]);

        $response->assertSessionHasErrors(['file']);
    }

    public function test_store_validates_required_fields()
    {
        $this->actingAs($this->transportOfficer);

        $file = UploadedFile::fake()->create('test.pdf', 1000);

        $response = $this->post(route('transport.maintenance.providers.documents.store', $this->serviceProvider), [
            'file' => $file
            // Missing required fields
        ]);

        $response->assertSessionHasErrors(['document_category', 'document_name']);
    }

    public function test_show_displays_document_for_authorized_users()
    {
        $document = ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id
        ]);

        $this->actingAs($this->transportOfficer);

        $response = $this->get(route('transport.maintenance.providers.documents.show', [
            $this->serviceProvider,
            $document
        ]));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Transport/Maintenance/Providers/Documents/Show')
                 ->has('document')
                 ->has('canVerify')
                 ->has('canDelete')
        );
    }

    public function test_download_serves_file_for_authorized_users()
    {
        Storage::put('test-file.pdf', 'test content');

        $document = ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'file_path' => 'test-file.pdf',
            'original_filename' => 'original.pdf'
        ]);

        $this->actingAs($this->transportOfficer);

        $response = $this->get(route('transport.maintenance.providers.documents.download', [
            $this->serviceProvider,
            $document
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Disposition', 'attachment; filename=original.pdf');
    }

    public function test_download_returns_404_for_missing_file()
    {
        $document = ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'file_path' => 'non-existent-file.pdf'
        ]);

        $this->actingAs($this->transportOfficer);

        $response = $this->get(route('transport.maintenance.providers.documents.download', [
            $this->serviceProvider,
            $document
        ]));

        $response->assertNotFound();
    }

    public function test_verify_marks_document_as_verified()
    {
        $document = ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'is_verified' => false,
            'uploaded_by' => $this->regularUser->id // Different user uploaded it
        ]);

        $this->actingAs($this->transportOfficer);

        $response = $this->patch(route('transport.maintenance.providers.documents.verify', [
            $this->serviceProvider,
            $document
        ]));

        $response->assertRedirect();
        $response->assertSessionHas('toast.type', 'success');

        $document->refresh();
        $this->assertTrue($document->is_verified);
        $this->assertEquals($this->transportOfficer->id, $document->verified_by);
        $this->assertNotNull($document->verified_at);
    }

    public function test_verify_denies_verifying_own_uploads()
    {
        $document = ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'is_verified' => false,
            'uploaded_by' => $this->transportOfficer->id // Same user uploaded it
        ]);

        $this->actingAs($this->transportOfficer);

        $response = $this->patch(route('transport.maintenance.providers.documents.verify', [
            $this->serviceProvider,
            $document
        ]));

        $response->assertForbidden();
    }

    public function test_destroy_deletes_document_and_file()
    {
        Storage::put('test-file.pdf', 'test content');

        $document = ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'file_path' => 'test-file.pdf',
            'uploaded_by' => $this->transportOfficer->id
        ]);

        $this->actingAs($this->systemAdmin); // System admin can delete any document

        $response = $this->delete(route('transport.maintenance.providers.documents.destroy', [
            $this->serviceProvider,
            $document
        ]));

        $response->assertRedirect(route('transport.maintenance.providers.documents.index', $this->serviceProvider));
        $response->assertSessionHas('toast.type', 'success');

        $this->assertDatabaseMissing('service_provider_documents', ['id' => $document->id]);
        Storage::assertMissing('test-file.pdf');
    }

    public function test_bulk_upload_processes_multiple_files()
    {
        $this->actingAs($this->transportOfficer);

        $files = [
            UploadedFile::fake()->create('doc1.pdf', 1000),
            UploadedFile::fake()->create('doc2.pdf', 1000),
            UploadedFile::fake()->image('image1.jpg', 100, 100)
        ];

        $response = $this->post(route('transport.maintenance.providers.documents.bulk-upload', $this->serviceProvider), [
            'files' => $files,
            'document_category' => 'certification',
            'description' => 'Bulk uploaded documents'
        ]);

        $response->assertRedirect(route('transport.maintenance.providers.documents.index', $this->serviceProvider));
        $response->assertSessionHas('toast.type', 'success');

        $this->assertEquals(3, ServiceProviderDocument::count());
    }

    public function test_bulk_upload_validates_file_limits()
    {
        $this->actingAs($this->transportOfficer);

        // Test too many files (more than 20)
        $files = [];
        for ($i = 0; $i < 25; $i++) {
            $files[] = UploadedFile::fake()->create("doc{$i}.pdf", 1000);
        }

        $response = $this->post(route('transport.maintenance.providers.documents.bulk-upload', $this->serviceProvider), [
            'files' => $files,
            'document_category' => 'certification'
        ]);

        $response->assertSessionHasErrors(['files']);
    }

    public function test_export_generates_csv_file()
    {
        ServiceProviderDocument::factory()->count(3)->create([
            'service_provider_id' => $this->serviceProvider->id
        ]);

        $this->actingAs($this->transportOfficer);

        $response = $this->get(route('transport.maintenance.providers.documents.export', $this->serviceProvider));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContains('documents_', $response->headers->get('Content-Disposition'));
    }

    public function test_expiry_notifications_returns_notifications()
    {
        ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'expiry_date' => now()->addDays(15) // Expiring soon
        ]);

        ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'expiry_date' => now()->subDays(5) // Already expired
        ]);

        $this->actingAs($this->transportOfficer);

        $response = $this->get(route('transport.maintenance.providers.documents.expiry-notifications'));

        $response->assertOk();
        $response->assertJsonCount(2);
    }

    public function test_thumbnail_serves_image_thumbnail()
    {
        $document = ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'mime_type' => 'image/jpeg',
            'file_path' => 'test-image.jpg'
        ]);

        // Create a fake thumbnail file
        $thumbnailPath = 'documents/providers/' . $this->serviceProvider->id . '/certification/thumbnails/test-image_thumb.jpg';
        Storage::put($thumbnailPath, 'thumbnail content');

        $this->actingAs($this->transportOfficer);

        $response = $this->get(route('transport.maintenance.providers.documents.thumbnail', [
            $this->serviceProvider,
            $document
        ]));

        $response->assertOk();
    }

    public function test_thumbnail_returns_404_for_non_images()
    {
        $document = ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'mime_type' => 'application/pdf'
        ]);

        $this->actingAs($this->transportOfficer);

        $response = $this->get(route('transport.maintenance.providers.documents.thumbnail', [
            $this->serviceProvider,
            $document
        ]));

        $response->assertNotFound();
    }
}