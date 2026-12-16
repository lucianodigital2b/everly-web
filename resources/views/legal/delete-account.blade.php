@extends('legal.layout')

@php($email = config('everly.support_email'))

@section('title', 'Delete your account')

@section('content')
<h1><span class="thin">Delete your</span><span class="bold">account</span></h1>
<p class="meta">Everly &middot; how to delete your account and data / como excluir sua conta e seus dados</p>

<h2>In the app</h2>
<p>Open Everly, go to <strong>Settings &rarr; Delete Account</strong> and confirm. This immediately deletes your account and every event you host, including their photos.</p>

<h2>Without the app</h2>
<p>Email <a href="mailto:{{ $email }}?subject=Everly%20-%20Delete%20my%20account">{{ $email }}</a> from the address you sign in with (Google or Apple) and ask us to delete your account. We confirm and delete it within 7 days.</p>

<h2>What is deleted</h2>
<p>Your account (name, email and sign-in identifiers), every event you host and all of their photos, and your wedding plan data stored on our servers. Nothing is kept afterwards, except purchase records that Google Play, Apple and RevenueCat keep for tax and billing, as required by law. See our <a href="{{ route('privacy') }}">Privacy Policy</a> for details.</p>

<div class="card">
  <strong>Português</strong><br>
  No app: <strong>Ajustes &rarr; Excluir conta</strong>. Sem o app: mande um e-mail para <a href="mailto:{{ $email }}?subject=Everly%20-%20Excluir%20minha%20conta">{{ $email }}</a> a partir do e-mail com que você entra (Google ou Apple) pedindo a exclusão. Confirmamos e excluímos em até 7 dias. São apagados a conta, todos os eventos que você criou, as fotos deles e os dados do seu planejamento no nosso servidor.
</div>
@endsection
