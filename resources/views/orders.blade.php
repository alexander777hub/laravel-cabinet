<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Мои заявки · Снаблайн</title>
<link rel="icon" href="/mark.svg">
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body x-data="orders" class="orders-page">
<script type="application/json" id="initial">@json([$orders,$number])</script>
<header><div class="wrap bar">
<a href="/" class="brand"><img src="/mark.svg" width="34" alt="">Снаблайн</a>
<span class="subtitle">Кабинет покупателя</span>
<span class="account"><span>УП</span><b>{{ $payer['name'] }}</b></span>
</div></header>
<main class="wrap">
<a class="backlink" :href="selected?'/orders':'/'" x-text="selected?'← Все заявки':'← Учебная заявка'"></a>
<template x-if="!selected"><section>
<div class="heading"><h1>Мои заявки</h1>
<button class="primary" @click="edit()" :disabled="saving">+ Создать заявку</button></div>
<div class="panel order-list">
<div class="order-row">
<a class="order-name" href="/">Заявка № 853933<small>Учебный пример · 10 позиций · 131 786 ₽</small></a>
<span class="badge">Подбор товаров</span>
<a class="secondary" href="/">Открыть</a>
</div>
<template x-for="row in rows" :key="row.number">
<div class="order-row">
<a class="order-name" :href="'/orders/'+row.number"><span x-text="row.details.title"></span>
<small x-text="'№ '+row.number+' · Позиций: '+row.details.items.length+' · '+new Date(row.created_at).toLocaleDateString('ru')"></small></a>
<span class="badge green">Получена</span>
<div class="row-actions"><button class="secondary" @click="edit(row)" :disabled="saving">Изменить</button>
<button class="danger" @click="remove(row)" :disabled="saving">Удалить</button></div>
</div>
</template>
</div></section></template>
<template x-if="selected">
<section>
<div class="heading"><div><h1 x-text="selected.details.title"></h1><p x-text="'Заявка № '+selected.number+' · {{ $payer['name'] }}'"></p></div>
<div class="row-actions"><button class="secondary" @click="edit(selected)" :disabled="saving">Изменить</button>
<button class="danger" @click="remove(selected)" :disabled="saving">Удалить</button></div>
</div>
<article class="panel progress"><h2>Заявка получена</h2><p>Товары ожидают подбора. Цены и сроки пока неизвестны. Счёт ещё не выставлен, оплата не требуется.</p></article>
<article class="panel order-list"><h2>Товары</h2>
<template x-for="(item,index) in selected.details.items" :key="index"><div class="order-row"><b x-text="item.clientName"></b><span x-text="item.quantity+' '+item.unit"></span></div></template>
</article>
</section>
</template>
<p class="hint">Созданные заявки видны только в этой сессии. Используйте учебные данные. Заявка № 853933 доступна только для просмотра.</p>
</main>
<dialog x-ref="editor" @click.self="$el.close()">
<article>
<button class="close" @click="$refs.editor.close()" aria-label="Закрыть">×</button>
<h2 x-text="draft.number?'Изменить заявку':'Новая заявка'"></h2>
<form @submit.prevent="submit(draft.number?'PATCH':'POST')">
<label>Название заявки<input required maxlength="100" placeholder="Например, материалы для склада" x-model="draft.title"></label>
<template x-for="(item,i) in draft.items" :key="i">
<fieldset>
<label>Товар<input required maxlength="250" placeholder="Название и характеристики" x-model="item.clientName"></label>
<label>Кол-во<input required type="number" min="1" max="1000000" x-model.number="item.quantity"></label>
<label>Ед. изм.<input required maxlength="16" x-model="item.unit"></label>
<button type="button" aria-label="Убрать товар" :disabled="draft.items.length===1" @click="draft.items.splice(i,1)">×</button>
</fieldset>
</template>
<button type="button" class="add-line" x-show="draft.items.length<50" @click="add()">+ Ещё товар</button>
<p class="error" role="alert" x-text="error"></p>
<button type="submit" class="primary" :disabled="saving" x-text="draft.number?'Сохранить':'Создать заявку'"></button>
</form>
</article></dialog>
<div class="toast" x-show="toast" x-cloak role="status"><span x-text="toast"></span><button @click="toast=''">×</button></div>
</body></html>
