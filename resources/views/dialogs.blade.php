<dialog x-ref="payer" @click.self="$el.close()"><article>
<button class="close" @click="$refs.payer.close()" aria-label="Закрыть">×</button>
<h2>Покупатель и плательщик</h2>
<p>{{ $payer['name'] }}</p>
@foreach(['inn'=>'ИНН','kpp'=>'КПП','address'=>'Адрес','email'=>'Эл. почта'] as $key=>$name)
<button class="detail" @click="copy($el.querySelector('b').textContent)">{{ $name }}<b>{{ $payer[$key] }}</b><i data-lucide="copy"></i></button>
@endforeach
<small x-text="toast || 'Учебные реквизиты'"></small>
</article></dialog>
<dialog x-ref="pdf" class="pdf" @click.self="$el.close()"><article>
<button class="close" @click="$refs.pdf.close()" aria-label="Закрыть">×</button>
<h2>Счёт № {{ $invoice }}</h2>
<iframe title="Учебный счёт" x-bind:src="'/invoice?preview=1&scenario='+scenario" loading="lazy"></iframe>
<a class="primary" x-bind:href="'/invoice?scenario='+scenario" download>Скачать PDF</a>
</article></dialog>
@if($employee)
<dialog x-ref="notes" @click.self="$el.close()"><article>
<button class="close" @click="$refs.notes.close()" aria-label="Закрыть">×</button>
<h2>Мои заметки</h2><small>Видны только вам в этой сессии. Используйте учебные данные.</small>
<form @submit.prevent="save(editing?'update':'create')">
<textarea x-model="body" aria-label="Текст заметки" maxlength="500" placeholder="Добавить заметку к заявке"></textarea>
<p class="error" x-text="error"></p>
<button class="primary" :disabled="saving" x-text="saving?'Сохраняем…':editing?'Сохранить':'Добавить'"></button>
<button type="button" x-show="editing" @click="resetForm()">Отменить</button>
</form>
<template x-for="note in notes" :key="note.id"><div class="note">
<p x-text="note.body"></p>
<button @click="editing=note;body=note.body;error=''" :disabled="saving">Изменить</button>
<button @click="if(confirm('Удалить заметку?'))save('delete',note)" :disabled="saving">Удалить</button>
</div></template>
</article></dialog>

@endif
