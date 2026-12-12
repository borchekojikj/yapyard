<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('bio', 300)->nullable();
            $table->string('avatar')->nullable();
            $table->timestamp('suspended_at')->nullable();
            // Set when a deleted account is kept, without personal data, to hold a conversation together.
            $table->timestamp('erased_at')->nullable();
        });

        Schema::table('discussions', function (Blueprint $table) {
            $table->timestamp('rejected_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamp('pinned_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->unsignedBigInteger('best_comment_id')->nullable();
            $table->index(['approved', 'created_at']);
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            // Where the comment points at on the photo, in percent from the top left.
            $table->decimal('spot_x', 5, 2)->nullable();
            $table->decimal('spot_y', 5, 2)->nullable();
            $table->timestamp('edited_at')->nullable();
            // Set when a comment with replies is deleted, so the replies can stay.
            $table->timestamp('removed_at')->nullable();
        });

        // Descriptions were limited to 255 characters. SQLite never enforced that.
        match (DB::getDriverName()) {
            'mysql' => DB::statement('ALTER TABLE discussions MODIFY `desc` TEXT NOT NULL'),
            'pgsql' => DB::statement('ALTER TABLE discussions ALTER COLUMN "desc" TYPE TEXT'),
            default => null,
        };
    }

    /**
     * Reverse the migrations. Descriptions stay TEXT, so long ones are not cut off.
     */
    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropIndex(['parent_id']);
            $table->dropColumn(['parent_id', 'spot_x', 'spot_y', 'edited_at', 'removed_at']);
        });

        Schema::table('discussions', function (Blueprint $table) {
            $table->dropIndex(['approved', 'created_at']);
            $table->dropColumn(['rejected_at', 'rejection_reason', 'pinned_at', 'locked_at', 'best_comment_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bio', 'avatar', 'suspended_at', 'erased_at']);
        });
    }
};
