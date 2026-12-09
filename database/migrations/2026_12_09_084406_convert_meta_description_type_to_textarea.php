<?php

use Illuminate\Database\Migrations\Migration;
use Karabin\Fabriq\Models\ContentTemplateField;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        ContentTemplateField::query()
            ->where('group', 'meta')
            ->where('key', 'meta_description')
            ->first()
            ->update([
                'type' => 'textarea',
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        ContentTemplateField::query()
            ->where('group', 'meta')
            ->where('key', 'meta_description')
            ->first()
            ->update([
                'type' => 'text',
            ]);
    }
};
