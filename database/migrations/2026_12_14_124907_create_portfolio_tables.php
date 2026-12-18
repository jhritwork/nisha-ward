<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('assistant');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('member_profiles', function (Blueprint $table) {
            $table->id();
            foreach (['name', 'designation', 'ward_number', 'locality', 'city', 'district', 'state', 'profile_photo', 'phone', 'whatsapp', 'email', 'office_hours'] as $field) {
                $table->string($field)->nullable();
            }
            $table->text('short_intro')->nullable();
            $table->longText('biography')->nullable();
            $table->text('responsibilities')->nullable();
            $table->text('office_address')->nullable();
            $table->string('location_url', 2048)->nullable();
            $table->json('social_links')->nullable();
            $table->timestamps();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value');
            $table->timestamps();
        });
        foreach (['activities', 'events', 'announcements', 'galleries'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->string('title');
                $table->string('slug')->unique();
                $table->text('summary')->nullable();
                $table->longText('description')->nullable();
                $table->string('cover_image')->nullable();
                $table->boolean('is_published')->default(false)->index();
                $table->timestamp('published_at')->nullable()->index();
                if ($name === 'activities') {
                    $table->string('category');
                    $table->string('location')->nullable();
                    $table->date('activity_date')->nullable();
                    $table->string('status')->default('proposed');
                }
                if ($name === 'events') {
                    $table->timestamp('event_date')->index();
                    $table->string('venue');
                    $table->string('location_url', 2048)->nullable();
                    $table->string('status')->default('upcoming');
                }
                if ($name === 'announcements') {
                    $table->timestamp('expires_at')->nullable();
                }
                $table->timestamps();
                $table->softDeletes();
            });
        }
        foreach (['activity_media' => 'activities', 'gallery_media' => 'galleries'] as $name => $parent) {
            Schema::create($name, function (Blueprint $table) use ($parent) {
                $table->id();
                $table->foreignId($parent === 'activities' ? 'activity_id' : 'gallery_id')->constrained($parent)->cascadeOnDelete();
                $table->string('file_path')->nullable();
                $table->string('media_type')->default('image');
                $table->string('video_url', 2048)->nullable();
                $table->string('alt_text')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }
        Schema::create('citizen_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number')->unique();
            $table->string('citizen_name');
            $table->string('mobile');
            $table->string('submission_type');
            $table->string('category')->index();
            $table->string('locality')->nullable();
            $table->text('description');
            $table->string('attachment_path')->nullable();
            $table->string('status')->default('new')->index();
            $table->timestamp('privacy_consent_at');
            $table->string('privacy_notice_version');
            $table->timestamp('received_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
        Schema::create('request_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('citizen_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('old_status')->nullable();
            $table->string('new_status')->nullable();
            $table->text('note')->nullable();
            $table->string('visibility')->default('internal');
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['audit_logs', 'request_updates', 'citizen_requests', 'gallery_media', 'activity_media', 'galleries', 'announcements', 'events', 'activities', 'settings', 'member_profiles'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
