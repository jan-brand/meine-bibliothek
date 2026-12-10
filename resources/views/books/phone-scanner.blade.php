@extends('layouts.app')
@section('title','Handy-Scanner')
@section('content')
<section class="panel stack" data-phone-scanner>
    <h1>Handy als ISBN-Scanner</h1>
    <p>Am PC und Handy mit demselben Bibliothekskonto anmelden. Nur ISBN-Nummern werden übertragen, keine Kamerabilder.</p>
    <div class="field"><label for="pair-code">Verbindungscode</label><input id="pair-code" autocomplete="off" autocapitalize="off" maxlength="64" class="input"></div>
    <button type="button" class="btn btn-primary" data-phone-connect>Verbinden</button>
    <p role="status" data-phone-status>Bitte zuerst verbinden.</p>
    <div data-phone-controls hidden>
        <div class="scanner-panel" data-scanner>
            <button type="button" class="btn btn-outline" data-scanner-start>Kamera starten</button>
            <video hidden playsinline muted aria-label="Kameravorschau"></video>
            <button type="button" class="btn btn-outline" data-scanner-stop hidden>Scan beenden</button>
            <div class="field"><label for="phone-photo">Barcode fotografieren</label><input id="phone-photo" type="file" accept="image/*" capture="environment" data-scanner-photo></div>
            <p role="status" data-scanner-feedback></p>
        </div>
        <div class="field"><label for="isbn">ISBN</label><input id="isbn" class="input" inputmode="numeric" maxlength="13"></div>
        <button type="button" class="btn btn-primary" data-phone-send>ISBN an PC senden</button>
        <p class="help" role="status" data-phone-queue></p>
        <button type="button" class="btn btn-outline" data-phone-disconnect>Scanner beenden</button>
    </div>
</section>
@endsection
