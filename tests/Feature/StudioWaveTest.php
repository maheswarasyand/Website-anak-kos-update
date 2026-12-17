<?php

namespace Tests\Feature;

use App\Livewire\Shopping\ShoppingItems;
use App\Livewire\Shopping\ShoppingLists;
use App\Models\ShoppingList;
use App\Models\User;
use App\Models\ChatSession;
use App\Services\KostBot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudioWaveTest extends TestCase
{
    use RefreshDatabase;

    public function test_shopping_count_refreshes_and_link_cannot_select_another_users_list(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $own = ShoppingList::create(['user_id'=>$owner->id,'name'=>'Belanja sendiri','status'=>'active']);
        $foreign = ShoppingList::create(['user_id'=>$other->id,'name'=>'Belanja rahasia','status'=>'active']);
        $item = $own->items()->create(['item_name'=>'Beras','quantity'=>1,'is_purchased'=>false]);
        $this->actingAs($owner);
        $parent = Livewire::withQueryParams(['daftar'=>$foreign->id])->test(ShoppingLists::class)
            ->assertSet('activeListId',$own->id)->assertSee('1 barang belum dibeli')->assertDontSee('Belanja rahasia');
        Livewire::test(ShoppingItems::class,['listId'=>$own->id])->call('togglePurchased',$item->id)->assertDispatched('shopping-items-changed');
        $parent->dispatch('shopping-items-changed')->assertSee('0 barang belum dibeli');
    }

    public function test_kostbot_reads_only_owned_shopping_data(): void
    {
        config(['services.kostbot.api_key'=>null]);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        ShoppingList::create(['user_id'=>$owner->id,'name'=>'Belanja sendiri','status'=>'active']);
        ShoppingList::create(['user_id'=>$other->id,'name'=>'Belanja rahasia','status'=>'active']);
        $chat = ChatSession::create(['user_id'=>$owner->id,'title'=>'Belanja']);
        $chat->messages()->create(['sender'=>'user','message'=>'cek daftar belanja','created_at'=>now()]);
        $answer = app(KostBot::class)->reply($chat,$owner);
        $this->assertStringContainsString('Belanja sendiri',$answer);
        $this->assertStringNotContainsString('Belanja rahasia',$answer);
    }
}
