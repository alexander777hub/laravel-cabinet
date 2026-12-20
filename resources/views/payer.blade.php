<dialog x-ref="payer" @click.self="$el.close()"><article>
<button class="close" @click="$refs.payer.close()" aria-label="Закрыть">×</button>
<h2>Покупатель и плательщик</h2>
<p>{{ $payer['name'] }}</p>
@foreach(['inn'=>'ИНН','kpp'=>'КПП','address'=>'Адрес','email'=>'Эл. почта'] as $key=>$name)
<button class="detail" @click="copy($el.querySelector('b').textContent)">{{ $name }}<b>{{ $payer[$key] }}</b><i data-lucide="copy"></i></button>
@endforeach
<small x-text="toast || 'Учебные реквизиты'"></small>
</article></dialog>
