@extends('admin.layouts.app')
@section('title', $advertiser->exists ? 'Editar anunciante' : 'Novo anunciante')
@section('content')
<form class="card" method="post" action="{{ $advertiser->exists ? route('admin.advertisers.update', $advertiser) : route('admin.advertisers.store') }}" style="max-width:760px">
    @csrf @if ($advertiser->exists) @method('PUT') @endif
    <div class="row"><div class="field"><label>Nome / empresa</label><input type="text" name="name" value="{{ old('name', $advertiser->name) }}" required></div><div class="field"><label>CPF/CNPJ</label><input type="text" name="document" value="{{ old('document', $advertiser->document) }}"></div></div>
    <div class="row-3"><div class="field"><label>Contato</label><input type="text" name="contact_name" value="{{ old('contact_name', $advertiser->contact_name) }}"></div><div class="field"><label>E-mail</label><input type="email" name="email" value="{{ old('email', $advertiser->email) }}"></div><div class="field"><label>Telefone</label><input type="text" name="phone" value="{{ old('phone', $advertiser->phone) }}"></div></div>
    <div class="field"><label>Observações (contrato, valores, vencimento...)</label><textarea name="notes" rows="4">{{ old('notes', $advertiser->notes) }}</textarea></div>
    <button class="btn">Salvar</button>
    @if ($advertiser->exists)<button class="link link-danger" style="margin-left:12px" type="submit" form="del-adv" data-confirm-click="Excluir este anunciante?">Excluir</button>@endif
</form>
@if ($advertiser->exists)<form id="del-adv" method="post" action="{{ route('admin.advertisers.destroy', $advertiser) }}">@csrf @method('DELETE')</form>@endif
@endsection
