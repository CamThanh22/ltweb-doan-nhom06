<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('admin')->default(false);
            $t->boolean('locked')->default(false);
        });
        foreach (['categories', 'areas'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->id();
                $t->string('name')->unique();
            });
        }
        Schema::create('listings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('category_id')->constrained();
            $t->foreignId('area_id')->constrained();
            $t->string('title', 100);
            $t->string('search_title', 100);
            $t->text('description');
            $t->enum('condition', ['Mới', 'Như mới', 'Đã dùng']);
            $t->unsignedInteger('price');
            $t->enum('status', ['pending', 'live', 'held', 'sold', 'rejected', 'hidden', 'expired'])->default('pending');
            $t->string('reason', 500)->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'expires_at']);
        });
        Schema::create('listing_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $t->string('path');
        });
        Schema::create('purchase_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $t->foreignId('buyer_id')->constrained('users');
            $t->enum('status', ['pending', 'accepted', 'declined', 'done'])->default('pending');
            $t->timestamp('meeting_at')->nullable();
            $t->string('meeting_place', 120)->nullable();
            $t->timestamps();
            $t->unique(['listing_id', 'buyer_id']);
        });
        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_request_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->string('body', 500);
            $t->timestamp('read_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->string('reason', 500);
            $t->enum('status', ['pending', 'dismissed', 'confirmed'])->default('pending');
            $t->unique(['listing_id', 'user_id']);
        });
        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_request_id')->unique()->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->string('body', 500);
        });
    }

    public function down(): void
    {
        foreach (['reviews', 'reports', 'messages', 'purchase_requests', 'listing_images', 'listings', 'areas', 'categories'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['admin', 'locked']));
    }
};
