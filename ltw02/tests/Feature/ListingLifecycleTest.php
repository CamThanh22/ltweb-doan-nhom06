<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ListingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_upload_images_and_renew_an_expired_listing(): void
    {
        $this->seed();
        Storage::fake('public');
        $owner = User::where('email', 'linh@example.test')->firstOrFail();
        $buyer = User::where('email', 'nam@example.test')->firstOrFail();
        $data = [
            'title' => 'Sách có ảnh', 'description' => 'Sách còn tốt',
            'category_id' => DB::table('categories')->value('id'),
            'area_id' => DB::table('areas')->value('id'),
            'condition' => 'Đã dùng', 'price' => 20000,
        ];

        $invalid = tmpfile();
        fwrite($invalid, 'text');
        $upload = new UploadedFile(stream_get_meta_data($invalid)['uri'], 'khong-phai-anh.png', 'image/png', UPLOAD_ERR_OK, true);
        $this->actingAs($owner)->post('/dang-tin', [...$data, 'images' => [$upload]])
            ->assertSessionHasErrors('images.0');
        fclose($invalid);
        $this->assertDatabaseMissing('listings', ['title' => $data['title']]);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aWf0AAAAASUVORK5CYII=');
        $this->post('/dang-tin', [...$data, 'images' => [
            UploadedFile::fake()->createWithContent('bia.png', $png),
            UploadedFile::fake()->createWithContent('trang.png', $png),
        ]])->assertRedirect();
        $id = DB::table('listings')->where('title', $data['title'])->value('id');
        $paths = DB::table('listing_images')->where('listing_id', $id)->pluck('path')->all();
        $this->assertCount(2, $paths);
        Storage::disk('public')->assertExists($paths);

        DB::table('listings')->where('id', $id)->update(['status' => 'live', 'expires_at' => now()->subMinute()]);
        $this->actingAs($buyer)->get("/tin/$id")->assertNotFound();
        $this->assertDatabaseHas('listings', ['id' => $id, 'status' => 'expired']);
        $this->post("/tin/$id/gia-han")->assertConflict();
        $this->actingAs($owner)->post("/tin/$id/gia-han")->assertRedirect();
        $this->assertDatabaseHas('listings', ['id' => $id, 'status' => 'pending', 'expires_at' => null]);
    }

    public function test_confirming_a_report_hides_the_listing_and_closes_pending_requests(): void
    {
        $this->seed();
        $owner = User::where('email', 'linh@example.test')->firstOrFail();
        $buyer = User::where('email', 'nam@example.test')->firstOrFail();
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $listing = DB::table('listings')->where('user_id', $owner->id)->where('status', 'live')->first();

        $this->actingAs($buyer)->postJson("/api/tin/$listing->id/yeu-cau")->assertOk();
        $this->post("/tin/$listing->id/bao-cao", ['reason' => 'Thông tin sai'])->assertRedirect();
        $report = DB::table('reports')->where('listing_id', $listing->id)->value('id');
        $this->post("/quan-tri/bao-cao/$report", ['decision' => 'confirmed'])->assertForbidden();
        $this->actingAs($admin)->post("/quan-tri/bao-cao/$report", ['decision' => 'confirmed'])->assertRedirect();
        $this->assertDatabaseHas('reports', ['id' => $report, 'status' => 'confirmed']);
        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'hidden']);
        $this->assertDatabaseHas('purchase_requests', ['listing_id' => $listing->id, 'status' => 'declined']);
        $this->actingAs($buyer)->get("/tin/$listing->id")->assertNotFound();
    }
}
