<!doctype html>
<html lang="ru"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $item['clientName'] }} · Снаблайн</title>
<link rel="icon" href="/mark.svg">
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body @if($employee) x-data="itemEditor" @endif>
@php($ok=$item['status']==='matched')
@php($back='/?scenario='.$scenario.'#goods')
<header><div class="wrap bar">
<a href="{{ $back }}" class="brand"><img src="/mark.svg" width="34" alt="">Снаблайн</a>
<span class="subtitle">{{ $employee?'Кабинет сотрудника':'Кабинет покупателя' }}</span>
@include('mode', ['position'=>$item['id']])
</div></header>
@if($employee)
<script type="application/json" id="item-data">@json($item)</script>
<main class="wrap item-page">
<a class="return" href="{{ $back }}">← К товарам заявки № {{ $number }}</a>
<p class="employee-hint">Демо сотрудника · Изменения увидит покупатель в этой сессии.</p>
<form @submit.prevent="save" class="item-layout">
<article class="panel">
<div class="product-intro">
<div class="thumb">@if($ok && $item['id']<10)<img src="/parts/{{ $item['id'] }}.svg" alt="">@else<i data-lucide="package-search"></i>@endif</div>
<div><small>Позиция № {{ $item['id'] }} · {{ $stages[$scenario] }}</small>
<h1 x-text="item.clientName">{{ $item['clientName'] }}</h1></div>
</div>
<button type="button" class="price-jump" @click="openPrice()" :disabled="busy" aria-controls="supplier-fields">
    <span x-text="cents && cents <= 900000000 ? 'За единицу · ' + (cents / 100).toLocaleString('ru-RU') + ' ₽' : 'Цена не указана'"></span>
    <b><span x-text="fields.status === 'pending' ? 'Указать цену и товар' : 'К цене и срокам'"></span><i data-lucide="arrow-down"></i></b>
</button>
<fieldset :disabled="busy">
<legend>Данные заявки</legend>
<label>Название в заявке<textarea rows="2" name="clientName" required maxlength="220" x-model="fields.clientName"></textarea></label>
<div class="twocol">
<label>Количество<input name="quantity" type="number" min="1" max="1000000" required step="1" x-model.number="fields.quantity"></label>
<label>Единица измерения<input name="unit" required maxlength="16" x-model="fields.unit"></label>
</div>
</fieldset>
<fieldset id="supplier-fields" :disabled="busy">
<legend>Предложение поставщика</legend>
<label>Статус подбора<select name="status" x-model="fields.status" @change="if ($event.target.value === 'matched') openPrice()">
<option value="pending">Ожидает подбора</option>
<option value="matched">Подобрано</option>
</select></label>
<p x-show="fields.status==='pending'"><span x-show="item.editable?.status === 'matched'">При сохранении предложение поставщика будет очищено. Позиция не войдёт в сумму счёта.</span><span x-show="item.editable?.status === 'pending'">Выберите «Подобрано», чтобы указать товар, цену и срок отгрузки.</span></p>
<template x-if="fields.status==='matched'">
<div>
<label>Товар поставщика<textarea rows="2" name="supplierName" maxlength="220" required x-model="fields.supplierName"></textarea></label>
<div class="twocol">
<label>Артикул<input name="supplierSku" maxlength="80" x-model="fields.supplierSku"></label>
<label>Цена за единицу, ₽<input name="price" x-ref="priceInput" placeholder="0,00" inputmode="decimal" required x-model="price"></label>
</div>
<label>Срок отгрузки<input name="shippingEta" maxlength="120" placeholder="Например, 3 рабочих дня после оплаты" x-model="fields.shippingEta"></label>
</div>
</template>
</fieldset>
</article>
<article class="panel item-summary">
<h2>Сумма по позиции</h2>
<strong x-text="total"></strong>
<p>Количество × цена за единицу</p>
<button type="submit" class="primary" :disabled="busy" x-text="busy?'Сохранение…':'Сохранить изменения'"></button>
<p role="status" :class="{'error':failed}" x-text="message"></p>
<button type="button" class="restore" @click="fill(item.original);message='Исходные значения подставлены. Сохраните изменения.';failed=false" :disabled="busy">Вернуть исходные значения</button>
<small>Изменения действуют только в вашей демо-сессии. После сохранения сумма заявки и учебный счёт пересчитаются.</small>
@if($step===0)<p>На этапе «Получена» предложения скрыты. Выберите «Подбор товаров» через «Сменить статус» на странице заявки, чтобы увидеть цены.</p>@endif
</article>
</form>
</main>
@else
<main class="wrap item-page">
<a class="return" href="{{ $back }}">← К товарам заявки № {{ $number }}</a>
<section class="item-layout">
<article class="panel">
<div class="product-intro">
<div class="thumb">@if($ok && $item['id']<10)<img src="/parts/{{ $item['id'] }}.svg" alt="">@else<i data-lucide="package-search"></i>@endif</div>
<div><span class="badge {{ $ok?'green':'' }}">{{ $ok?'Подобрано':($step<2?'Ожидает подбора':'Нет у поставщика') }}</span>
<h1>{{ $item['clientName'] }}</h1></div>
</div>
<dl>
<dt>Количество</dt><dd>{{ $item['quantity'] }} {{ $item['unit'] }}</dd>
<dt>Товар поставщика</dt><dd>{{ $item['supplierName'] ?? ($step<2?'Подбираем товар':'Не предложен') }}</dd>
<dt>Артикул</dt><dd>{{ $item['supplierSku'] ?? '—' }}</dd>
<dt>Срок отгрузки</dt><dd>{{ $item['shippingEta'] ?? 'Не определён' }}</dd>
</dl>
</article>
<article class="panel item-summary">
<h2>Сумма по позиции</h2>
@if($ok)
<strong>{{ App\Offer::rub($item['lineTotalKopecks']) }}</strong>
<p>{{ $item['quantity'] }} {{ $item['unit'] }} × {{ App\Offer::rub($item['unitPriceKopecks']) }} за единицу</p>
@else
<p>{{ $step<2?'Цена появится после подбора товара.':'Поставщик не подтвердил наличие.' }} Позиция не включена в сумму заявки.</p>
@endif
</article>
</section>
</main>
@endif
</body></html>
