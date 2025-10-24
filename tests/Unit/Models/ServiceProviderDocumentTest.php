<?php

namespace Tests\Unit\Models;

use App\Models\ServiceProvider;
use App\Models\ServiceProviderDocument;
use App\Models\ServiceProviderWorkOrder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceProviderDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected ServiceProvider $serviceProvider;
    protected User $user;
    protected ServiceProviderWorkOrder $workOrder;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->serviceProvider = ServiceProvider::factory()->create();
        $this->user = User::factory()->create();
        $this->workOrder = ServiceProviderWorkOrder::factory()->create([
            'service_provider_id' => $this->serviceProvider->id
        ]);
    }

    public function test_fillable_attributes()
    {
        $fillable = [
            'service_provider_id',
            'work_order_id',
            'document_category',
            'document_name',
            'file_path',
            'file_name',
            'file_size',
            'mime_type',
            'original_filename',
            'storage_path',
            'description',
            'is_verified',
            'verified_by',
            'verified_at',
            'expiry_date',
            'metadata',
            'uploaded_by',
        ];

        $document = new ServiceProviderDocument();
        $this->assertEquals($fillable, $document->getFillable());
    }

    public function test_casts_attributes_correctly()
    {
        $document = ServiceProviderDocument::factory()->create([
            'is_verified' => '1',
            'verified_at' => '2024-01-01 12:00:00',
            'expiry_date' => '2024-12-31',
            'metadata' => ['key' => 'value']
        ]);

        $this->assertIsBool($document->is_verified);
        $this->assertInstanceOf(Carbon::class, $document->verified_at);
        $this->assertInstanceOf(Carbon::class, $document->expiry_date);
        $this->assertIsArray($document->metadata);
    }

    public function test_service_provider_relationship()
    {
        $document = ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id
        ]);

        $this->assertInstanceOf(ServiceProvider::class, $document->serviceProvider);
        $this->assertEquals($this->serviceProvider->id, $document->serviceProvider->id);
    }

    public function test_work_order_relationship()
    {
        $document = ServiceProviderDocument::factory()->create([
            'work_order_id' => $this->workOrder->id
        ]);

        $this->assertInstanceOf(ServiceProviderWorkOrder::class, $document->workOrder);
        $this->assertEquals($this->workOrder->id, $document->workOrder->id);
    }

    public function test_uploaded_by_relationship()
    {
        $document = ServiceProviderDocument::factory()->create([
            'uploaded_by' => $this->user->id
        ]);

        $this->assertInstanceOf(User::class, $document->uploadedBy);
        $this->assertEquals($this->user->id, $document->uploadedBy->id);
    }

    public function test_verified_by_relationship()
    {
        $document = ServiceProviderDocument::factory()->create([
            'verified_by' => $this->user->id
        ]);

        $this->assertInstanceOf(User::class, $document->verifiedBy);
        $this->assertEquals($this->user->id, $document->verifiedBy->id);
    }

    public function test_document_category_label_attribute()
    {
        $document = ServiceProviderDocument::factory()->create([
            'document_category' => 'certification'
        ]);

        $this->assertEquals('Certification', $document->document_category_label);
    }

    public function test_document_category_label_for_unknown_category()
    {
        $document = ServiceProviderDocument::factory()->create([
            'document_category' => 'unknown'
        ]);

        $this->assertEquals('Unknown', $document->document_category_label);
    }

    public function test_is_expiring_soon_returns_true_for_documents_expiring_within_30_days()
    {
        $document = ServiceProviderDocument::factory()->create([
            'expiry_date' => now()->addDays(15)
        ]);

        $this->assertTrue($document->isExpiringSoon());
    }

    public function test_is_expiring_soon_returns_false_for_documents_expiring_after_30_days()
    {
        $document = ServiceProviderDocument::factory()->create([
            'expiry_date' => now()->addDays(45)
        ]);

        $this->assertFalse($document->isExpiringSoon());
    }

    public function test_is_expiring_soon_returns_false_for_documents_without_expiry_date()
    {
        $document = ServiceProviderDocument::factory()->create([
            'expiry_date' => null
        ]);

        $this->assertFalse($document->isExpiringSoon());
    }

    public function test_is_expiring_soon_returns_false_for_expired_documents()
    {
        $document = ServiceProviderDocument::factory()->create([
            'expiry_date' => now()->subDays(5)
        ]);

        $this->assertFalse($document->isExpiringSoon());
    }

    public function test_is_expired_returns_true_for_past_expiry_date()
    {
        $document = ServiceProviderDocument::factory()->create([
            'expiry_date' => now()->subDays(5)
        ]);

        $this->assertTrue($document->isExpired());
    }

    public function test_is_expired_returns_false_for_future_expiry_date()
    {
        $document = ServiceProviderDocument::factory()->create([
            'expiry_date' => now()->addDays(5)
        ]);

        $this->assertFalse($document->isExpired());
    }

    public function test_is_expired_returns_false_for_documents_without_expiry_date()
    {
        $document = ServiceProviderDocument::factory()->create([
            'expiry_date' => null
        ]);

        $this->assertFalse($document->isExpired());
    }

    public function test_get_download_url()
    {
        $document = ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id
        ]);

        $expectedUrl = route('transport.maintenance.providers.documents.download', [
            'provider' => $this->serviceProvider->id,
            'document' => $document->id
        ]);

        $this->assertEquals($expectedUrl, $document->getDownloadUrl());
    }

    public function test_get_thumbnail_url_for_image()
    {
        $document = ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id,
            'mime_type' => 'image/jpeg'
        ]);

        $expectedUrl = route('transport.maintenance.providers.documents.thumbnail', [
            'provider' => $this->serviceProvider->id,
            'document' => $document->id
        ]);

        $this->assertEquals($expectedUrl, $document->getThumbnailUrl());
    }

    public function test_get_thumbnail_url_returns_null_for_non_image()
    {
        $document = ServiceProviderDocument::factory()->create([
            'mime_type' => 'application/pdf'
        ]);

        $this->assertNull($document->getThumbnailUrl());
    }

    public function test_file_size_human_attribute()
    {
        $document = ServiceProviderDocument::factory()->create([
            'file_size' => 1024
        ]);

        $this->assertEquals('1 KB', $document->file_size_human);
    }

    public function test_file_size_human_attribute_for_large_files()
    {
        $document = ServiceProviderDocument::factory()->create([
            'file_size' => 1048576 // 1MB
        ]);

        $this->assertEquals('1 MB', $document->file_size_human);
    }

    public function test_is_image_attribute_returns_true_for_images()
    {
        $document = ServiceProviderDocument::factory()->create([
            'mime_type' => 'image/jpeg'
        ]);

        $this->assertTrue($document->is_image);
    }

    public function test_is_image_attribute_returns_false_for_non_images()
    {
        $document = ServiceProviderDocument::factory()->create([
            'mime_type' => 'application/pdf'
        ]);

        $this->assertFalse($document->is_image);
    }

    public function test_download_url_attribute()
    {
        $document = ServiceProviderDocument::factory()->create([
            'service_provider_id' => $this->serviceProvider->id
        ]);

        $expectedUrl = route('transport.maintenance.providers.documents.download', [
            'provider' => $this->serviceProvider->id,
            'document' => $document->id
        ]);

        $this->assertEquals($expectedUrl, $document->download_url);
    }

    public function test_of_category_scope()
    {
        ServiceProviderDocument::factory()->create(['document_category' => 'certification']);
        ServiceProviderDocument::factory()->create(['document_category' => 'insurance']);
        ServiceProviderDocument::factory()->create(['document_category' => 'certification']);

        $certificationDocs = ServiceProviderDocument::ofCategory('certification')->get();
        $this->assertCount(2, $certificationDocs);
        
        foreach ($certificationDocs as $doc) {
            $this->assertEquals('certification', $doc->document_category);
        }
    }

    public function test_verified_scope()
    {
        ServiceProviderDocument::factory()->create(['is_verified' => true]);
        ServiceProviderDocument::factory()->create(['is_verified' => false]);
        ServiceProviderDocument::factory()->create(['is_verified' => true]);

        $verifiedDocs = ServiceProviderDocument::verified()->get();
        $this->assertCount(2, $verifiedDocs);
        
        foreach ($verifiedDocs as $doc) {
            $this->assertTrue($doc->is_verified);
        }
    }

    public function test_unverified_scope()
    {
        ServiceProviderDocument::factory()->create(['is_verified' => true]);
        ServiceProviderDocument::factory()->create(['is_verified' => false]);
        ServiceProviderDocument::factory()->create(['is_verified' => false]);

        $unverifiedDocs = ServiceProviderDocument::unverified()->get();
        $this->assertCount(2, $unverifiedDocs);
        
        foreach ($unverifiedDocs as $doc) {
            $this->assertFalse($doc->is_verified);
        }
    }

    public function test_expiring_soon_scope()
    {
        ServiceProviderDocument::factory()->create(['expiry_date' => now()->addDays(15)]);
        ServiceProviderDocument::factory()->create(['expiry_date' => now()->addDays(45)]);
        ServiceProviderDocument::factory()->create(['expiry_date' => now()->subDays(5)]);
        ServiceProviderDocument::factory()->create(['expiry_date' => null]);

        $expiringSoonDocs = ServiceProviderDocument::expiringSoon()->get();
        $this->assertCount(1, $expiringSoonDocs);
    }

    public function test_expired_scope()
    {
        ServiceProviderDocument::factory()->create(['expiry_date' => now()->addDays(15)]);
        ServiceProviderDocument::factory()->create(['expiry_date' => now()->subDays(5)]);
        ServiceProviderDocument::factory()->create(['expiry_date' => now()->subDays(10)]);
        ServiceProviderDocument::factory()->create(['expiry_date' => null]);

        $expiredDocs = ServiceProviderDocument::expired()->get();
        $this->assertCount(2, $expiredDocs);
    }

    public function test_for_work_order_scope()
    {
        ServiceProviderDocument::factory()->create(['work_order_id' => $this->workOrder->id]);
        ServiceProviderDocument::factory()->create(['work_order_id' => null]);
        ServiceProviderDocument::factory()->create(['work_order_id' => $this->workOrder->id]);

        $workOrderDocs = ServiceProviderDocument::forWorkOrder($this->workOrder->id)->get();
        $this->assertCount(2, $workOrderDocs);
        
        foreach ($workOrderDocs as $doc) {
            $this->assertEquals($this->workOrder->id, $doc->work_order_id);
        }
    }

    public function test_for_provider_scope()
    {
        ServiceProviderDocument::factory()->create(['work_order_id' => $this->workOrder->id]);
        ServiceProviderDocument::factory()->create(['work_order_id' => null]);
        ServiceProviderDocument::factory()->create(['work_order_id' => null]);

        $providerDocs = ServiceProviderDocument::forProvider()->get();
        $this->assertCount(2, $providerDocs);
        
        foreach ($providerDocs as $doc) {
            $this->assertNull($doc->work_order_id);
        }
    }

    public function test_deleting_document_removes_file_from_storage()
    {
        Storage::fake('local');
        
        $filePath = 'documents/test-file.pdf';
        Storage::put($filePath, 'test content');
        
        $document = ServiceProviderDocument::factory()->create([
            'file_path' => $filePath
        ]);

        $this->assertTrue(Storage::exists($filePath));
        
        $document->delete();
        
        $this->assertFalse(Storage::exists($filePath));
    }

    public function test_document_categories_constant()
    {
        $expectedCategories = [
            'certification' => 'Certification',
            'insurance' => 'Insurance',
            'license' => 'License',
            'contract' => 'Contract',
            'invoice' => 'Invoice',
            'receipt' => 'Receipt',
            'report' => 'Report',
            'other' => 'Other',
        ];

        $this->assertEquals($expectedCategories, ServiceProviderDocument::DOCUMENT_CATEGORIES);
    }
}