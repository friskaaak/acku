<?php

namespace Tests\Feature;

use App\Models\ChatbotKnowledgeItem;
use Tests\Concerns\BuildsAckuData;
use Tests\Concerns\ChatbotTestHelpers;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

class AdminChatbotKnowledgeTest extends TestCase
{
    use SafeRefreshDatabase;
    use BuildsAckuData;
    use ChatbotTestHelpers;

    public function test_admin_dapat_menambah_mengubah_menonaktifkan_dan_menghapus_pengetahuan(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.chatbot.index'))
            ->assertOk();

        // Tambah item baru
        $this->actingAs($admin)
            ->post(route('admin.chatbot.store'), [
                'category' => 'layanan',
                'title' => 'Perawatan Berkala',
                'question' => 'Kapan AC perlu dicuci?',
                'answer' => 'Sebaiknya AC dicuci setiap 3 bulan sekali agar tetap dingin.',
                'keywords' => 'cuci berkala; perawatan rutin',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $item = ChatbotKnowledgeItem::where('title', 'Perawatan Berkala')->firstOrFail();
        $this->assertTrue($item->is_active);
        $this->assertSame('cuci berkala, perawatan rutin', $item->keywords);

        // Ubah item
        $this->actingAs($admin)
            ->put(route('admin.chatbot.update', $item), [
                'category' => 'layanan',
                'title' => 'Perawatan Berkala AC',
                'question' => 'Kapan AC perlu dicuci?',
                'answer' => 'Disarankan setiap 3 sampai 4 bulan sekali.',
                'keywords' => 'perawatan rutin',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('Perawatan Berkala AC', $item->fresh()->title);

        // Toggle nonaktif
        $this->actingAs($admin)
            ->patch(route('admin.chatbot.toggle', $item))
            ->assertRedirect();

        $this->assertFalse($item->fresh()->is_active);
        $this->assertSame(0, ChatbotKnowledgeItem::active()->count());

        // Hapus item
        $this->actingAs($admin)
            ->delete(route('admin.chatbot.destroy', $item))
            ->assertRedirect(route('admin.chatbot.index'));

        $this->assertDatabaseMissing('chatbot_knowledge_items', ['id' => $item->id]);
    }
}