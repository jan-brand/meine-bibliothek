<?php
namespace App\Http\Controllers;

use App\Support\Isbn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScanPairController extends Controller
{
    private function sessionHash(Request $request): string {
        return hash('sha256',$request->session()->getId());
    }
    private function pair(Request $request) {
        $data=$request->validate(['token'=>'required|string|regex:/^[a-f0-9]{64}$/']);
        return DB::table('scan_pairs')->where('id',hash('sha256',$data['token']))
            ->where('user_id',$request->user()->id)->where('expires_at','>',now());
    }
    private function desktop(Request $request) {
        return $this->pair($request)->where('desktop_session',$this->sessionHash($request));
    }
    public function create(Request $request) {
        $token=bin2hex(random_bytes(32));
        DB::table('scan_pairs')->where('expires_at','<=',now())->delete();
        DB::table('scan_pairs')->where('user_id',$request->user()->id)->where('desktop_session',$this->sessionHash($request))->delete();
        DB::table('scan_pairs')->insert(['id'=>hash('sha256',$token),'user_id'=>$request->user()->id,'desktop_session'=>$this->sessionHash($request),'expires_at'=>now()->addMinutes(30)]);
        return response()->json(['token'=>$token,'expires_at'=>now()->addMinutes(30)->toIso8601String()]);
    }
    public function phone() { return view('books.phone-scanner'); }
    public function connect(Request $request) {
        $session=$this->sessionHash($request);
        $query=$this->pair($request)->where('desktop_session','!=',$session);
        $query->where(fn($q)=>$q->whereNull('phone_session')->orWhere('phone_session',$session))->update(['phone_session'=>$session]);
        abort_unless($this->pair($request)->where('phone_session',$session)->exists(),404);
        return response()->json(['connected'=>true]);
    }
    public function send(Request $request) {
        $data=$request->validate(['isbn'=>'required|string|regex:/^97[89][0-9]{10}$/']);
        abort_unless(Isbn::toIsbn13($data['isbn'])===$data['isbn'],422,'Ungültige ISBN.');
        $query=$this->pair($request)->where('phone_session',$this->sessionHash($request));
        abort_unless((clone $query)->exists(),404);
        abort_unless($query->whereNull('event_id')->update(['isbn'=>$data['isbn'],'event_id'=>bin2hex(random_bytes(16))]),409,'Vorheriger Scan noch nicht übernommen.');
        return response()->json(['sent'=>true]);
    }
    public function poll(Request $request) {
        $pair=$this->desktop($request)->first();
        abort_unless($pair,404);
        return response()->json(['connected'=>$pair->phone_session!==null,'isbn'=>$pair->isbn,'event_id'=>$pair->event_id,'expires_at'=>\Illuminate\Support\Carbon::parse($pair->expires_at)->toIso8601String()]);
    }
    public function acknowledge(Request $request) {
        $data=$request->validate(['event_id'=>'required|string|regex:/^[a-f0-9]{32}$/']);
        abort_unless($this->desktop($request)->where('event_id',$data['event_id'])->update(['isbn'=>null,'event_id'=>null]),404);
        return response()->json(['ok'=>true]);
    }
    public function phoneStatus(Request $request) {
        $pair=$this->pair($request)->where('phone_session',$this->sessionHash($request))->first();
        abort_unless($pair,404);
        return response()->json(['pending'=>$pair->event_id!==null,'expires_at'=>\Illuminate\Support\Carbon::parse($pair->expires_at)->toIso8601String()]);
    }
    public function close(Request $request) {
        $this->desktop($request)->delete();
        return response()->json(['ok'=>true]);
    }
}
