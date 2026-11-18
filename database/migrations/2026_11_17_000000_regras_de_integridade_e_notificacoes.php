<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->unique('matricula');
        });

        // Uma reivindicação pendente por aluno em cada item (recusadas não contam).
        DB::statement("CREATE UNIQUE INDEX reivindicacoes_pendente_unica ON reivindicacoes (item_id, aluno_id) WHERE status = 'pendente'");

        Schema::dropIfExists('notificacoes');

        // Tabela padrão do sistema de notificações do Laravel (ids de usuário são UUID).
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->uuidMorphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        $this->protegerNoSupabase();
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');

        Schema::create('notificacoes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->text('mensagem');
            $table->boolean('lida')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });

        DB::statement('DROP INDEX IF EXISTS reivindicacoes_pendente_unica');

        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropUnique(['matricula']);
        });
    }

    /** Mesma proteção da migration de RLS, aplicada à tabela nova. */
    private function protegerNoSupabase(): void
    {
        $roles = DB::table('pg_roles')->whereIn('rolname', ['anon', 'authenticated'])->count();

        if ($roles === 2) {
            DB::statement('ALTER TABLE "public"."notifications" ENABLE ROW LEVEL SECURITY');
        }
    }
};
