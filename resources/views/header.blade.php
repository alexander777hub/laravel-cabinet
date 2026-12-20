<header>
    <div class="wrap bar">
        <a class="brand" href="/" aria-label="Снаблайн, на главную"><img src="/mark.svg" width="34" alt="">Снаблайн</a>
        <nav class="main-nav" aria-label="Основная навигация">
            <a href="/orders" @if(request()->is('orders*')) aria-current="location" @endif>
                <i data-lucide="list-checks"></i>Мои заявки
            </a>
            <a href="/" @if(request()->is('/')) aria-current="page" @endif>
                <i data-lucide="file-text"></i>Учебная заявка
            </a>
        </nav>
        @isset($stages)
<div class="demo" @click.outside="menu=false">
<button class="secondary" @click="menu=!menu" :aria-expanded="menu"><i data-lucide="sliders-horizontal"></i>Демо<span class="wide">-режим</span><i data-lucide="chevron-down"></i></button>
<div class="options" x-show="menu" x-cloak>
<small>Сценарий заявки</small>
@foreach($stages as $key=>$label)
<a href="?scenario={{ $key }}" @click.prevent="switchTo('{{ $key }}')" :class="{active:scenario==='{{ $key }}'}">{{ $label }}<i x-show="scenario==='{{ $key }}'" data-lucide="check"></i></a>
@endforeach
</div></div>
        @endisset
<button class="account" @click="$refs.payer.showModal()" aria-label="Реквизиты покупателя"><span>УП</span><b>{{ $payer['name'] }}</b><i data-lucide="chevron-down"></i></button>
    </div>
</header>
@include('payer')
