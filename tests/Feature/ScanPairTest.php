<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ScanPairTest extends TestCase
{
    use RefreshDatabase;
    public function test_pair_is_account_and_session_bound_and_consumes_only_once(): void
    {
        $user=User::factory()->create();
        $this->actingAs($user);
        $token=$this->postJson('/scan-pair/create')->assertOk()->json('token');
        $desktop=session()->getId();
        $this->postJson('/scan-pair/connect',compact('token'))->assertNotFound();
        $phone=str_repeat('a',40);
        DB::table('scan_pairs')->where('id',hash('sha256',$token))->update(['phone_session'=>hash('sha256',$phone)]);
        // Simulate an event from the authenticated phone after binding.
        $this->actingAs(User::factory()->create())->postJson('/scan-pair/poll',compact('token'))->assertNotFound();
        $this->actingAs($user);
        $this->postJson('/scan-pair/send',['token'=>$token,'isbn'=>'9783161484101'])->assertUnprocessable();
        $this->postJson('/scan-pair/send',['token'=>$token,'isbn'=>'9783161484100'])->assertNotFound();
        $event=str_repeat('b',32);
        DB::table('scan_pairs')->where('id',hash('sha256',$token))->update(['isbn'=>'9783161484100','event_id'=>$event]);
        $this->postJson('/scan-pair/poll',compact('token'))->assertOk()->assertJson(['connected'=>true,'isbn'=>'9783161484100','event_id'=>$event]);
        $this->postJson('/scan-pair/ack',['token'=>$token,'event_id'=>$event])->assertOk();
        $this->postJson('/scan-pair/ack',['token'=>$token,'event_id'=>$event])->assertNotFound();
        $this->postJson('/scan-pair/poll',compact('token'))->assertJson(['isbn'=>null]);
        $this->postJson('/scan-pair/close',compact('token'))->assertOk();
        $this->postJson('/scan-pair/poll',compact('token'))->assertNotFound();
    }
    public function test_expired_pair_cannot_be_used(): void
    {
        $this->actingAs(User::factory()->create());
        $token=$this->postJson('/scan-pair/create')->assertOk()->json('token');
        $this->travel(31)->minutes();
        $this->postJson('/scan-pair/poll',compact('token'))->assertNotFound();
    }
}
