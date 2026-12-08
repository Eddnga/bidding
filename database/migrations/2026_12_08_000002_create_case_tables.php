<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instructions', function (Blueprint $table) {
            $table->id();
            $table->string('reg_no')->unique();
            $table->string('source');                 // Letter of instruction / Court warrant
            $table->string('client');                 // instructing bank, SACCO or court
            $table->string('client_ref');
            $table->string('debtor');
            $table->string('debtor_phone')->nullable();
            $table->string('property_type', 20);      // movable / immovable
            $table->text('description');
            $table->string('location');
            $table->decimal('amount', 14, 2);         // amount to recover
            $table->decimal('reserve', 14, 2)->nullable();
            $table->date('received_on');
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('active'); // active / redeemed / completed / withdrawn
            $table->string('buyer')->nullable();
            $table->decimal('sale_price', 14, 2)->nullable();
            $table->decimal('charges', 14, 2)->default(0);
            $table->timestamps();
            $table->index(['status', 'property_type']);
        });

        Schema::create('workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instruction_id')->constrained()->cascadeOnDelete();
            $table->string('key', 30);
            $table->string('label');
            $table->unsignedTinyInteger('position');
            $table->date('done_on')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['instruction_id', 'key']);
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instruction_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->string('condition')->nullable();
            $table->decimal('value', 14, 2)->nullable();
            $table->string('photo_path')->nullable();
            $table->foreignId('captured_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instruction_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30);
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instruction_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->decimal('amount', 14, 2);
            $table->date('spent_on');
            $table->timestamps();
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instruction_id')->constrained()->cascadeOnDelete();
            $table->string('number')->unique();
            $table->string('received_from');
            $table->decimal('amount', 14, 2);
            $table->string('method', 30);
            $table->string('reference')->nullable();   // M-Pesa code, bank ref, cheque no.
            $table->date('received_on');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instruction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('message', 500);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'receipts', 'expenses', 'documents', 'inventory_items', 'workflow_steps', 'instructions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
