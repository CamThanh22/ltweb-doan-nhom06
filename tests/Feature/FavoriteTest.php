<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_favorites_persist_per_account_and_show_listing_changes(): void
    {
        $this->seed();
        $member = User::where('email', 'nam@example.test')->firstOrFail();
        $other = User::where('email', 'an@example.test')->firstOrFail();
        $listing = DB::table('listings')->where('status', 'live')->first();
        $path = "/yeu-thich/$listing->id";

        $this->post($path)->assertRedirect('/dang-nhap');
        $this->actingAs($member)->post($path)->assertRedirect();
        $this->post($path)->assertRedirect();
        $this->assertDatabaseCount('listing_favorites', 1);
        $this->get("/tin/$listing->id")->assertOk()->assertSee('Bỏ lưu');
        $this->get('/?'.http_build_query(['q' => $listing->title]))->assertOk()->assertSee('Bỏ lưu');
        $this->post('/dang-xuat')->assertRedirect();
        $this->actingAs($other)->get('/yeu-thich')->assertOk()->assertDontSee($listing->title);
        $this->delete($path)->assertRedirect();
        $this->assertDatabaseCount('listing_favorites', 1);

        $this->actingAs($member)->get('/yeu-thich')->assertOk()->assertSee($listing->title);
        foreach (['held' => 'Đã có người giữ', 'sold' => 'Đã bán', 'expired' => 'Hết hạn'] as $state => $label) {
            DB::table('listings')->where('id', $listing->id)->update(['status' => $state]);
            $this->get('/yeu-thich')->assertOk()->assertSee($label);
        }
        DB::table('listings')->where('id', $listing->id)->update(['status' => 'hidden']);
        $this->get('/yeu-thich')->assertOk()->assertDontSee($listing->title);
        $this->post($path)->assertNotFound();
        $this->delete($path)->assertRedirect();
        $this->assertDatabaseCount('listing_favorites', 0);
    }
}
