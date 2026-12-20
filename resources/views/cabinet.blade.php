<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Заявка № {{ $number }} · Снаблайн</title>
<link rel="icon" href="/mark.svg">
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body data-status-url="{{ url('/orders/'.rawurlencode($number).'/status') }}" data-mode="{{ $employee?'employee':'buyer' }}" x-data="cabinet" @keydown.escape.window="menu=false">
<header><div class="wrap bar">
<div class="brand"><img src="/mark.svg" width="34" alt="">Снаблайн</div>
<span class="subtitle">{{ $employee?'Кабинет сотрудника':'Кабинет покупателя' }}</span>
@include('mode')
<button class="account" @click="$refs.payer.showModal()" aria-label="Реквизиты покупателя"><span>{{ mb_strtoupper(mb_substr(preg_replace('/^(ООО|АО|ИП)\s+/u', '', $payer['name']), 0, 2)) }}</span><b>{{ $payer['name'] }}</b><i data-lucide="chevron-down"></i></button>
</div></header>
<main class="wrap">
@if(session('demo_reset'))
<div class="reset-message" role="status">Исходная заявка восстановлена</div>
@endif
<div class="heading {{ $employee?'staff-heading':'' }}">
<div><h1>Заявка № {{ $number }} <button aria-label="Скопировать номер" data-number="{{ $number }}" @click="copy($el.dataset.number)"><i data-lucide="copy"></i></button></h1>
<button class="payer" @click="$refs.payer.showModal()"><i data-lucide="building-2"></i>{{ $payer['name'] }}<span>Реквизиты</span><i data-lucide="chevron-right"></i></button></div>
@if($employee)
<div class="employee-tools">
<div class="demo" @click.outside="menu=false">
<button class="secondary" :disabled="busy" @click="menu=!menu" :aria-expanded="menu"><i data-lucide="sliders-horizontal"></i>Сменить статус<i data-lucide="chevron-down"></i></button>
<div class="options" x-show="menu" x-cloak>
<small>Этап обработки<br>Для итогового счёта подберите все товары.</small>
@foreach($stages as $key=>$label)
<a href="?scenario={{ $key }}" @click.prevent="switchTo('{{ $key }}')" :class="{active:scenario==='{{ $key }}'}">{{ $label }}<i x-show="scenario==='{{ $key }}'" data-lucide="check"></i></a>
@endforeach
<form action="/demo/reset" method="post" @submit="if (!confirm('Восстановить исходную заявку? Сбросятся правки товаров, статус и заметки в этой сессии.')) $event.preventDefault()">
@csrf
<button class="reset-demo" :disabled="busy || saving">Восстановить исходную заявку</button>
</form>
</div></div>
<button class="secondary notes" @click="openNotes()" aria-label="Мои заметки"><i data-lucide="notebook-pen"></i><span>Мои заметки</span></button>
</div>
@endif
</div>
<div id="offer" data-scenario="{{ $scenario }}" :aria-busy="busy">
<section class="overview">
<article class="panel progress">
<img class="art" src="/cargo.svg" alt="">
<div class="eyebrow">Статус заявки</div>
<h2>{{ $title }}</h2>
<p>{{ $message }}</p>
<ol>
@foreach($stages as $label)
<li class="{{ $loop->index<$step?'done':($loop->index===$step?'now':'') }}" @if($loop->index===$step) aria-current="step" @endif>
<div><i data-lucide="{{ $loop->index<$step?'check':['inbox','package-search','file-text','package','truck'][$loop->index] }}"></i></div>{{ $label }}</li>
@endforeach
</ol>
<button class="history" @click="$refs.history.showModal()"><i data-lucide="history"></i>История заявки</button>
</article>
<article class="panel summary">
<div class="payment"><span>{{ $step<2?'Предварительная сумма':'Сумма счёта' }}</span><span class="badge {{ $step>=3?'green':'' }}">{{ $payment }}</span></div>
<strong>{{ $matched ? App\Offer::rub($total) : 'Уточняется' }}</strong>
<p>{{ $summary }}</p>
@if($matched)
<div class="actions"><a class="primary" href="/invoice?scenario={{ $scenario }}" download><i data-lucide="download"></i>Скачать счёт <span>PDF</span></a>
<button class="secondary" aria-label="Посмотреть счёт" title="Посмотреть счёт" @click="$refs.pdf.showModal()"><i data-lucide="eye"></i></button></div>
<small>{{ $changed?'Пересчитанный':($step===1?'Предварительный':'Учебный') }} счёт · Не для оплаты</small>
@else <small>Счёт ещё не выставлен</small> @endif
</article>
</section>
<section id="goods" class="panel goods" x-data="products">
<div class="toolbar"><h2>Товары <span>{{ count($items) }}</span></h2>
<label class="search"><i data-lucide="search"></i><input type="search" placeholder="Поиск по товарам" aria-label="Поиск по товарам" x-model="q"></label></div>
<nav aria-label="Фильтр товаров">
@foreach(['all'=>['Все',count($items)],'matched'=>['Подобраны',$matched],'pending'=>['Ждут подбора',count($items)-$matched]] as $key=>[$label,$count])
<button @click="filter='{{ $key }}'" :aria-pressed="filter==='{{ $key }}'">@if($loop->last)<em></em>@endif{{ $label }} <span>{{ $count }}</span></button>
@endforeach
</nav>
<table><thead><tr><th>Товар в заявке</th><th>Кол-во</th><th>Цена за ед.</th><th>Сумма</th><th>Отгрузка</th></tr></thead>
<tbody>
@foreach($items as $item)
@php($ok=$item['status']==='matched')
<tr data-text="{{ implode(' ',[$item['supplierName'],$item['clientName'],$item['supplierSku']]) }}" data-status="{{ $item['status'] }}" x-show="visible.includes({{ $loop->index }})">
<td><a class="product" href="/products/{{ $item['id'] }}?scenario={{ $scenario }}" @click="remember()">
<div class="thumb">@if($ok && $item['id']<10)<img alt="" src="/parts/{{ $item['id'] }}.svg">@else<i data-lucide="package-search"></i>@endif</div>
<div><b>{{ $item['clientName'] }}</b>
@if($ok)<small>Товар поставщика: {{ $item['supplierName'] }}</small>@else<span class="badge">{{ App\Offer::ITEM_STATUS_LABELS[$item['status']] }}</span>@endif</div>
</a></td>
<td data-label="Количество">{{ $item['quantity'] }} {{ $item['unit'] }}</td>
<td data-label="Цена за ед.">{{ $ok?App\Offer::rub($item['unitPriceKopecks']):'—' }}</td>
<td data-label="Сумма"><b>{{ $ok?App\Offer::rub($item['lineTotalKopecks']):'—' }}</b></td>
<td data-label="Отгрузка">@if($ok && $item['shippingEta'])<div class="eta"><i data-lucide="truck"></i><div>{{ str_replace(' после оплаты','',$item['shippingEta']) }}@if(str_ends_with($item['shippingEta'],' после оплаты'))<small>после оплаты</small>@endif</div></div>@else — @endif</td>
</tr>
@endforeach
</tbody></table>
<div class="pages">
<label>На странице <select x-model.number="size" aria-label="Товаров на странице">
@foreach([2,5,10,20,50] as $size)<option value="{{ $size }}">{{ $size }}</option>@endforeach
</select></label>
<div class="page-buttons" x-show="pages>1" x-cloak>
<button class="secondary" :disabled="page===1" @click="showPage(page-1)">Назад</button>
<span x-text="page+' из '+pages" aria-live="polite"></span>
<button class="secondary" :disabled="page>=pages" @click="showPage(page+1)">Далее</button></div>
</div>
<div class="empty">Товаров не найдено. <button @click="filter='all';q=''">Сбросить фильтры</button></div>
</section>
<dialog x-ref="history" @click.self="$el.close()"><article><button class="close" @click="$refs.history.close()" aria-label="Закрыть">×</button><h2>История заявки</h2>
@foreach(array_slice($stages,0,$step+1) as $stage)
<p>{{ $stage }} · {{ $loop->last?'Текущий этап':'Завершено' }}</p>
@endforeach
</article></dialog>
</div>
<footer>@if(!$employee)Чтобы изменить этап обработки, выберите «Сотрудник» вверху страницы.<br>@endif Снаблайн · Демонстрационная версия · Все данные учебные</footer>
</main>
@include('dialogs')
<div class="toast" x-cloak x-show="toast" role="status"><span x-text="toast"></span><button @click="toast=''" aria-label="Скрыть">×</button></div>
</body></html>
