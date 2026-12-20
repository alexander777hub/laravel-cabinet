<form class="role-switch" method="post" action="/demo/mode">
    @csrf
    @isset($position)
        <input type="hidden" name="position" value="{{ $position }}">
    @endisset
    <input type="hidden" name="scenario" value="{{ $scenario }}" @if(!isset($position)) :value="scenario" @endif>
    <label>
        <span>Демо</span>
        <select name="mode" aria-label="Режим демонстрации" onchange="this.form.requestSubmit()" @if(!isset($position)) :disabled="busy || saving" @elseif($employee) :disabled="busy" @endif>
            <option value="buyer" @selected(!$employee)>Покупатель</option>
            <option value="employee" @selected($employee)>Сотрудник</option>
        </select>
    </label>
</form>
