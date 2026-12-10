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
        $desktop=str_repeat('d',40);
        $phone=str_repeat('a',40);
        $cookie=config('session.cookie');
        $this->actingAs($user)->withCredentials()->withCookie($cookie,$desktop);
        $token=$this->postJson('/scan-pair/create')->assertOk()->json('token');
        $this->assertDatabaseHas('scan_pairs',['id'=>hash('sha256',$token),'desktop_session'=>hash('sha256',$desktop)]);
        $this->postJson('/scan-pair/connect',compact('token'))->assertNotFound();
        $this->actingAs(User::factory()->create())->withCredentials()->withCookie($cookie,$phone)->postJson('/scan-pair/connect',compact('token'))->assertNotFound();
        $this->actingAs($user)->withCredentials()->withCookie($cookie,$phone);
        $this->postJson('/scan-pair/connect',compact('token'))->assertOk();
        $this->postJson('/scan-pair/phone-status',compact('token'))->assertOk()->assertJson(['pending'=>false])->assertJsonStructure(['expires_at']);
        $this->postJson('/scan-pair/send',['token'=>$token,'isbn'=>'9783161484101'])->assertUnprocessable();
        $this->postJson('/scan-pair/send',['token'=>$token,'isbn'=>'9783161484100'])->assertOk();
        $this->postJson('/scan-pair/send',['token'=>$token,'isbn'=>'9783161484100'])->assertConflict();
        $this->postJson('/scan-pair/phone-status',compact('token'))->assertOk()->assertJson(['pending'=>true]);
        $this->postJson('/scan-pair/poll',compact('token'))->assertNotFound();
        $this->withCredentials()->withCookie($cookie,$desktop);
        $event=$this->postJson('/scan-pair/poll',compact('token'))->assertOk()->assertJson(['connected'=>true,'isbn'=>'9783161484100'])->json('event_id');
        $this->postJson('/scan-pair/ack',['token'=>$token,'event_id'=>$event])->assertOk();
        $this->postJson('/scan-pair/ack',['token'=>$token,'event_id'=>$event])->assertNotFound();
        $this->postJson('/scan-pair/poll',compact('token'))->assertJson(['isbn'=>null]);
        $this->postJson('/scan-pair/phone-status',compact('token'))->assertNotFound();
        $this->postJson('/scan-pair/close',compact('token'))->assertOk();
        $this->withCookie($cookie,$phone)->postJson('/scan-pair/phone-status',compact('token'))->assertNotFound();
        $this->postJson('/scan-pair/poll',compact('token'))->assertNotFound();
    }
    public function test_expired_pair_cannot_be_used(): void
    {
        $this->actingAs(User::factory()->create());
        $this->withCredentials()->withCookie(config('session.cookie'),str_repeat('e',40));
        $token=$this->postJson('/scan-pair/create')->assertOk()->json('token');
        $this->travel(31)->minutes();
        $this->postJson('/scan-pair/poll',compact('token'))->assertNotFound();
    }
}
