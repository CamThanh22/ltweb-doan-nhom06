<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_available_items_can_be_saved_once_and_sent_to_the_deal_flow(): void
    {
        $this->seed();
        $owner = User::where('email', 'linh@example.test')->firstOrFail();
        $buyer = User::where('email', 'nam@example.test')->firstOrFail();
        $listing = DB::table('listings')->where('user_id', $owner->id)->where('status', 'live')->first();
        $path = "/gio-hang/$listing->id";
        $key = "carts.$buyer->id";

        $this->post($path)->assertRedirect('/dang-nhap');
        $this->actingAs($owner)->post($path)->assertSessionHasErrors('cart');
        $this->actingAs($buyer)->post($path)->assertSessionHas($key, [$listing->id]);
        $this->post($path)->assertSessionHas($key, [$listing->id]);
        $this->get('/gio-hang')->assertOk()->assertSee($listing->title)->assertSee('Giỏ hàng (1)');
        $this->post("/tin/$listing->id/yeu-cau")->assertRedirect();
        $this->assertDatabaseHas('purchase_requests', ['listing_id' => $listing->id, 'buyer_id' => $buyer->id]);
        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'live']);

        DB::table('listings')->where('id', $listing->id)->update(['status' => 'hidden']);
        $this->get('/gio-hang')->assertOk()->assertDontSee($listing->title)->assertSee('Món này hiện không khả dụng.');
        $this->delete($path)->assertRedirect('/gio-hang')->assertSessionHas($key, []);
    }
}
