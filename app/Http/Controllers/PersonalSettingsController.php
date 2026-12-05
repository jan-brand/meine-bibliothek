<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PersonalSettingsController extends Controller
{
    public function index(Request $request){return view('library.profile',['user'=>$request->user()]);}

    public function update(Request $request){
        $user=$request->user();
        $data=$request->validate([
            'name'=>'required|string|max:255',
            'email'=>['required','email','max:255',Rule::unique('users')->ignore($user->id)],
            'theme'=>'required|in:system,light,dark',
            'catalog_view'=>'required|in:table,covers',
            'catalog_sort'=>'required|in:title,author,year,newest',
            'catalog_page_size'=>'required|integer|in:20,40,60',
        ]);
        if($data['email']!==$user->email){
            $request->validate(['current_password'=>'required|current_password']);
            $user->email_verified_at=null;
        }
        $user->forceFill($data)->save();
        return back()->with('success','Persönliche Einstellungen gespeichert.');
    }

    public function password(Request $request){
        $data=$request->validate(['current_password'=>'required|current_password','password'=>['required','confirmed',Password::min(12),'max:72','different:current_password']]);
        $user=$request->user();
        $user->password=$data['password'];
        $user->setRememberToken(\Illuminate\Support\Str::random(60));
        $user->save();
        if(config('session.driver')==='database'){
            \Illuminate\Support\Facades\DB::table(config('session.table','sessions'))->where('user_id',$user->id)->where('id','!=',$request->session()->getId())->delete();
        }
        $request->session()->regenerate();
        return back()->with('success','Passwort geändert.');
    }
}
