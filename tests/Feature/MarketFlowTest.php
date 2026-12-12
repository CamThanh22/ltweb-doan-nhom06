<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MarketFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_moves_through_moderation_reservation_and_review(): void
    {
        $this->seed();
        $seller = User::where('email', 'linh@example.test')->firstOrFail();
        $buyer = User::where('email', 'nam@example.test')->firstOrFail();
        $other = User::where('email', 'an@example.test')->firstOrFail();
        $admin = User::where('email', 'admin@example.test')->firstOrFail();

        $this->get('/')->assertOk();
        $this->getJson('/api/tin?q=GIAO%20TRINH')->assertOk()->assertJsonPath('total', 3);
        $this->actingAs($seller)->post('/dang-tin', [
            'title' => 'Sách kiểm thử', 'description' => 'Còn tốt',
            'category_id' => DB::table('categories')->value('id'), 'area_id' => DB::table('areas')->value('id'),
            'condition' => 'Đã dùng', 'price' => 20000,
        ])->assertRedirect();
        $id = DB::table('listings')->where('title', 'Sách kiểm thử')->value('id');

        $this->actingAs($buyer)->get("/tin/$id")->assertNotFound();
        $this->post("/quan-tri/tin/$id", ['decision' => 'live'])->assertForbidden();
        $this->actingAs($admin)->get('/quan-tri')->assertOk()->assertSee('Sách kiểm thử');
        $this->post("/quan-tri/tin/$id", ['decision' => 'live'])->assertRedirect();
        $this->actingAs($buyer)->get("/tin/$id")->assertOk();
        $first = $this->postJson("/api/tin/$id/yeu-cau")->assertOk()->json('id');
        $second = $this->actingAs($other)->postJson("/api/tin/$id/yeu-cau")->assertOk()->json('id');
        $this->get("/giao-dich/$first")->assertNotFound();
        $this->actingAs($buyer)->post("/giao-dich/$first/accept")->assertForbidden();

        $this->actingAs($seller)->get('/giao-dich')->assertOk()->assertSee('1 tin chưa đọc');
        $this->post("/giao-dich/$first/accept")->assertRedirect();
        $this->post("/giao-dich/$second/accept")->assertConflict();
        $this->post("/giao-dich/$first/accept")->assertConflict();
        $this->assertDatabaseHas('listings', ['id' => $id, 'status' => 'held']);
        $this->assertDatabaseHas('purchase_requests', ['id' => $first, 'status' => 'accepted']);
        $this->assertDatabaseHas('purchase_requests', ['id' => $second, 'status' => 'declined']);
        $this->assertSame(1, DB::table('purchase_requests')
            ->where('listing_id', $id)->where('status', 'accepted')->count());
        $this->post("/giao-dich/$first/meeting", [
            'meeting_at' => now()->addDay()->format('Y-m-d\TH:i'), 'meeting_place' => 'Cổng trường',
        ])->assertRedirect();
        $this->get("/giao-dich/$first")->assertOk()->assertSee('Cổng trường');
        $this->post("/giao-dich/$first/complete")->assertRedirect();
        $this->assertDatabaseHas('listings', ['id' => $id, 'status' => 'sold']);
        $this->actingAs($buyer)->post("/giao-dich/$first/review", ['rating' => 5, 'body' => 'Đúng hẹn'])->assertRedirect();
        $this->get("/ho-so/$seller->id")->assertOk()->assertSee('Đúng hẹn');
    }
}
