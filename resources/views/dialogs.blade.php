<dialog x-ref="pdf" class="pdf" @click.self="$el.close()"><article>
<button class="close" @click="$refs.pdf.close()" aria-label="Закрыть">×</button>
<h2>Счёт № {{ $invoice }}</h2>
<iframe title="Учебный счёт" src="/invoice?preview=1" loading="lazy"></iframe>
<a class="primary" href="/invoice" download>Скачать PDF</a>
</article></dialog>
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
