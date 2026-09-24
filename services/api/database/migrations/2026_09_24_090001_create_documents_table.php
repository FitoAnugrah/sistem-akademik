<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Uses string('status') and string('storage_scope') / string('category')
     * instead of ENUM to remain compatible with SQLite in development.
     * Validation of allowed values is enforced at the model/service layer.
     *
     * For PostgreSQL deployments, optional CHECK constraints are added
     * using the same driver-detection pattern established in other migrations.
     */
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            // UUID primary key — consistent with all other models in this project
            $table->uuid('id')->primary();

            // Owning student — cascade delete: student deletion removes their documents
            $table->foreignUuid('student_id')->constrained('students')->cascadeOnDelete();

            // Document category (validated at model layer):
            //   khs, transcript, payment_proof, letter, other
            $table->string('category', 30);

            // Storage scope determines which bucket/area on VM2 holds the file:
            //   private — requires VM1-issued signed URL (default for SIAKAD docs)
            //   public  — directly accessible via public URL
            $table->string('storage_scope', 20)->default('private');

            // Opaque object key/reference returned by StorageProviderInterface::upload().
            // Never exposed to clients. Used internally to generate signed URLs.
            $table->text('storage_object_key');

            // Human-readable document metadata
            $table->string('title', 255);
            $table->text('description')->nullable();

            // File metadata
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size_bytes')->nullable();

            // Lifecycle
            $table->string('status', 20)->default('active'); // active, archived
            $table->dateTime('issued_at')->nullable();
            $table->dateTime('expires_at')->nullable(); // null = no expiry

            // Audit: who uploaded this document
            $table->foreignUuid('uploaded_by')->nullable()->constrained('users')->nullOnDelete();

            // Extensible metadata bag: academic_period_id, invoice_id, etc.
            $table->json('metadata')->nullable();

            $table->timestamps();

            // Soft delete support
            $table->softDeletes();

            // Indexes for common query patterns
            $table->index(['student_id', 'category', 'status'], 'idx_documents_student_category_status');
            $table->index(['student_id', 'created_at'], 'idx_documents_student_recency');
            $table->index('status', 'idx_documents_status');
            $table->unique('storage_object_key', 'uq_documents_storage_object_key');
        });

        // PostgreSQL: add CHECK constraints for enum-like string columns
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE documents ADD CONSTRAINT chk_doc_category CHECK (category IN ('khs','transcript','payment_proof','letter','other'))");
            DB::statement("ALTER TABLE documents ADD CONSTRAINT chk_doc_scope CHECK (storage_scope IN ('private','public'))");
            DB::statement("ALTER TABLE documents ADD CONSTRAINT chk_doc_status CHECK (status IN ('active','archived'))");
        } elseif (DB::getDriverName() === 'sqlite') {
            // SQLite: trigger-based enforcement (same pattern as invoices migration)
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_doc_category_insert BEFORE INSERT ON documents
                FOR EACH ROW WHEN NEW.category NOT IN ('khs','transcript','payment_proof','letter','other')
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: document category');
                END;
            ");
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_doc_category_update BEFORE UPDATE ON documents
                FOR EACH ROW WHEN NEW.category NOT IN ('khs','transcript','payment_proof','letter','other')
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: document category');
                END;
            ");
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_doc_scope_insert BEFORE INSERT ON documents
                FOR EACH ROW WHEN NEW.storage_scope NOT IN ('private','public')
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: document storage_scope');
                END;
            ");
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_doc_scope_update BEFORE UPDATE ON documents
                FOR EACH ROW WHEN NEW.storage_scope NOT IN ('private','public')
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: document storage_scope');
                END;
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS chk_doc_category_insert');
            DB::statement('DROP TRIGGER IF EXISTS chk_doc_category_update');
            DB::statement('DROP TRIGGER IF EXISTS chk_doc_scope_insert');
            DB::statement('DROP TRIGGER IF EXISTS chk_doc_scope_update');
        }

        Schema::dropIfExists('documents');
    }
};
