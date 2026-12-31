<?php

use App\Models\NotificationTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The words first: a shop with other columns stops here, before a table is made.
        NotificationTemplate::firstOrNew(['key' => 'bxguard_allowed'])->forceFill([
            'subject' => 'You can order now', 'body' => "# You can order now\n\nThank you for waiting. We looked at your order, and everything is fine. What you chose is still in your cart.\n\n<div class=\"action\">\n<a class=\"button button-blue\" href=\"{{ route('cart') }}\">\nOpen the cart\n</a>\n</div>",
            'enabled' => true, 'mail_enabled' => 'force', 'in_app_enabled' => 'force', 'in_app_title' => 'You can order now', 'in_app_body' => 'Thank you for waiting. Everything is fine.', 'in_app_url' => '{{ route("cart") }}', 'edit_preference_message' => 'Tell me when I can order',
        ])->save();
        Schema::create('ext_bloxent_guard_browsers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('print', 64)->index();
            $table->string('name', 80)->nullable();
            $table->ipAddress()->nullable();
            $table->dateTime('trusted_until')->nullable();
            $table->dateTime('last_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['user_id', 'print']);
        });
        Schema::create('ext_bloxent_guard_people', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('step', 10)->nullable();
            $table->boolean('is_fine')->default(false);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_guard_blocks', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 10);
            $table->string('value');
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('note')->nullable();
            $table->dateTime('until')->nullable();
            $table->timestamps();
            $table->index(['kind', 'user_id']);
        });
        Schema::create('ext_bloxent_guard_findings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('points');
            $table->json('reasons');
            $table->ipAddress()->nullable();
            $table->boolean('is_stopped')->default(false);
            $table->unsignedInteger('times')->default(1);
            $table->string('state', 10)->default('open')->index();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
        });
        Schema::create('ext_bloxent_guard_wishes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('state', 12)->default('waiting');
            $table->dateTime('due_at');
            $table->dateTime('done_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['state', 'due_at']);
        });
    }

    public function down(): void
    {
        NotificationTemplate::where('key', 'bxguard_allowed')->delete();
        foreach (['wishes', 'findings', 'blocks', 'people', 'browsers'] as $one) {
            Schema::dropIfExists("ext_bloxent_guard_$one");
        }
    }
};
