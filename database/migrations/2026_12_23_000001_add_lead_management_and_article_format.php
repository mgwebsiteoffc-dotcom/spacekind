<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_briefs', function (Blueprint $t) {
            $t->string('status', 20)->default('new')->index();
            $t->string('source', 20)->default('page');
            $t->date('follow_up_on')->nullable()->index();
        });
        Schema::create('platform_brief_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('platform_brief_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('body');
            $t->timestamp('created_at');
        });
        // Existing revisions are Markdown; the rich editor saves HTML.
        Schema::table('blog_revisions', function (Blueprint $t) {
            $t->string('body_format', 10)->default('markdown');
            $t->mediumText('body')->change();
        });
    }

    public function down(): void
    {
        Schema::table('blog_revisions', fn (Blueprint $t) => $t->dropColumn('body_format'));
        Schema::dropIfExists('platform_brief_notes');
        Schema::table('platform_briefs', function (Blueprint $t) {
            $t->dropIndex(['status']);
            $t->dropIndex(['follow_up_on']);
            $t->dropColumn(['status', 'source', 'follow_up_on']);
        });
    }
};
