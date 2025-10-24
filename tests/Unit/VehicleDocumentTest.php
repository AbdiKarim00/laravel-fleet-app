<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleDocumentTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_create_a_vehicle_document()
    {
        $vehicle = Vehicle::factory()->create();
        $user = User::factory()->create();

        $document = VehicleDocument::factory()->create([
            'vehicle_id' => $vehicle->id,
            'uploaded_by' => $user->id,
            'document_type' => VehicleDocument::TYPE_INSURANCE,
            'title' => 'Test Insurance Document',
            'status' => VehicleDocument::STATUS_APPROVED,
        ]);

        $this->assertInstanceOf(VehicleDocument::class, $document);
        $this->assertEquals('Test Insurance Document', $document->title);
        $this->assertEquals(VehicleDocument::TYPE_INSURANCE, $document->document_type);
        $this->assertEquals(VehicleDocument::STATUS_APPROVED, $document->status);
        $this->assertEquals($vehicle->id, $document->vehicle_id);
        $this->assertEquals($user->id, $document->uploaded_by);
    }

    /** @test */
    public function it_has_relationship_with_vehicle()
    {
        $document = VehicleDocument::factory()
            ->for(Vehicle::factory())
            ->create();

        $this->assertInstanceOf(Vehicle::class, $document->vehicle);
    }

    /** @test */
    public function it_has_relationship_with_uploader()
    {
        $document = VehicleDocument::factory()
            ->for(User::factory(), 'uploader')
            ->create();

        $this->assertInstanceOf(User::class, $document->uploader);
    }

    /** @test */
    public function it_has_relationship_with_approver()
    {
        $document = VehicleDocument::factory()
            ->approved()
            ->for(User::factory(), 'approver')
            ->create();

        $this->assertInstanceOf(User::class, $document->approver);
    }

    /** @test */
    public function it_can_scope_by_document_type()
    {
        $vehicle = Vehicle::factory()->create();
        
        // Create documents of different types
        VehicleDocument::factory()
            ->count(3)
            ->for($vehicle)
            ->type(VehicleDocument::TYPE_INSURANCE)
            ->create();
            
        VehicleDocument::factory()
            ->count(2)
            ->for($vehicle)
            ->type(VehicleDocument::TYPE_REGISTRATION)
            ->create();

        $insuranceCount = $vehicle->insuranceDocuments()->count();
        $registrationCount = $vehicle->registrationDocuments()->count();

        $this->assertEquals(3, $insuranceCount);
        $this->assertEquals(2, $registrationCount);
    }

    /** @test */
    public function it_can_scope_by_status()
    {
        $vehicle = Vehicle::factory()->create();
        
        // Create documents with different statuses
        VehicleDocument::factory()
            ->count(3)
            ->for($vehicle)
            ->approved()
            ->create();
            
        VehicleDocument::factory()
            ->count(2)
            ->for($vehicle)
            ->pending()
            ->create();

        $approvedCount = $vehicle->approvedDocuments()->count();
        $pendingCount = $vehicle->documents()->pending()->count();

        $this->assertEquals(3, $approvedCount);
        $this->assertEquals(2, $pendingCount);
    }

    /** @test */
    public function it_can_determine_if_expired()
    {
        $document = VehicleDocument::factory()
            ->expired()
            ->create();

        $this->assertTrue($document->is_expired);
        $this->assertEquals(VehicleDocument::STATUS_EXPIRED, $document->status);
    }

    /** @test */
    public function it_can_determine_if_expiring_soon()
    {
        $document = VehicleDocument::factory()
            ->expiringSoon(10) // Expires in 10 days
            ->create();

        $this->assertTrue($document->is_expiring_soon);
        $this->assertEquals(VehicleDocument::STATUS_EXPIRING_SOON, $document->status);
    }

    /** @test */
    public function it_can_be_approved()
    {
        $user = User::factory()->create();
        $document = VehicleDocument::factory()
            ->pending()
            ->create();

        $document->approve($user);

        $this->assertEquals(VehicleDocument::STATUS_APPROVED, $document->status);
        $this->assertEquals($user->id, $document->approved_by);
        $this->assertNotNull($document->approved_at);
    }

    /** @test */
    public function it_can_be_rejected()
    {
        $user = User::factory()->create();
        $document = VehicleDocument::factory()
            ->pending()
            ->create();

        $reason = 'Incomplete information';
        $document->reject($user, $reason);

        $this->assertEquals(VehicleDocument::STATUS_REJECTED, $document->status);
        $this->assertEquals($reason, $document->rejection_reason);
    }

    /** @test */
    public function it_has_document_status_summary()
    {
        $vehicle = Vehicle::factory()->create();
        
        // Create documents with different statuses
        VehicleDocument::factory()
            ->count(2)
            ->for($vehicle)
            ->approved()
            ->create();
            
        VehicleDocument::factory()
            ->count(1)
            ->for($vehicle)
            ->pending()
            ->create();
            
        VehicleDocument::factory()
            ->count(1)
            ->for($vehicle)
            ->expired()
            ->create();
            
        $statusSummary = $vehicle->document_status;

        $this->assertEquals(4, $statusSummary['total']);
        $this->assertEquals(2, $statusSummary['approved']);
        $this->assertEquals(1, $statusSummary['pending']);
        $this->assertEquals(1, $statusSummary['expired']);
    }

    /** @test */
    public function it_updates_status_based_on_expiry_date()
    {
        $document = VehicleDocument::factory()
            ->approved()
            ->create([
                'expiry_date' => now()->subDay(), // Expired yesterday
            ]);

        // Refresh to trigger the boot method
        $document->refresh();

        $this->assertEquals(VehicleDocument::STATUS_EXPIRED, $document->status);
    }

    /** @test */
    public function it_has_file_url_accessor()
    {
        $document = VehicleDocument::factory()->create([
            'file_path' => 'documents/test.pdf',
        ]);

        $this->assertStringContainsString('storage/documents/test.pdf', $document->file_url);
    }

    /** @test */
    public function it_has_download_url_accessor()
    {
        $document = VehicleDocument::factory()->create([
            'file_path' => 'documents/test.pdf',
        ]);

        $this->assertStringContainsString('documents/test/download', $document->download_url);
    }

    /** @test */
    public function it_has_badge_class_based_on_status()
    {
        $approvedDoc = VehicleDocument::factory()->approved()->make();
        $pendingDoc = VehicleDocument::factory()->pending()->make();
        $expiredDoc = VehicleDocument::factory()->expired()->make();
        $rejectedDoc = VehicleDocument::factory()->rejected()->make();
        $expiringSoonDoc = VehicleDocument::factory()->expiringSoon()->make();

        $this->assertEquals('bg-success', $approvedDoc->status_badge_class);
        $this->assertEquals('bg-warning', $pendingDoc->status_badge_class);
        $this->assertEquals('bg-danger', $expiredDoc->status_badge_class);
        $this->assertEquals('bg-danger', $rejectedDoc->status_badge_class);
        $this->assertEquals('bg-warning', $expiringSoonDoc->status_badge_class);
    }
}
