<!doctype html><html lang="ru"><head><meta charset="utf-8">
<style>
@page{margin:38pt}
body{font-family:"DejaVu Sans";font-size:9pt;color:#192942}
h1{font-size:19pt;margin:20pt 0 7pt}
header{color:#2558de;font-weight:bold;font-size:12pt}
p{margin:5pt 0}
aside{background:#edf3ff;padding:10pt;margin:14pt 0}
table{width:100%;border-collapse:collapse}
td,th{overflow-wrap:break-word;word-wrap:break-word;border-bottom:1px solid #d7dfeb;text-align:right;padding:7pt 4pt}
th{background:#f0f4f9;font-size:8pt}
td:first-child,th:first-child{text-align:left;width:49%}
.total{text-align:right;font-size:14pt;font-weight:bold;margin-top:15pt}
</style></head><body>
<header>Снаблайн</header>
<h1>Учебный счёт № {{ $invoice }}</h1>
<p>Заявка № {{ $number }} · Пересчёт по изменённым позициям</p>
<aside>Документ для демонстрации. Не предназначен для оплаты.</aside>
<p>Плательщик — {{ $payer['name'] }}</p>
<p>ИНН {{ $payer['inn'] }} · КПП {{ $payer['kpp'] }}</p>
<p>{{ $payer['address'] }} · {{ $payer['email'] }}</p>
<br>
<table><thead><tr><th>Наименование</th><th>Кол-во</th><th>Цена, ₽</th><th>Сумма, ₽</th></tr></thead>
<tbody>
@foreach($items as $row)
@if($row['unitPriceKopecks']!==null)
<tr><td>{{ $row['supplierName'] }}</td><td>{{ $row['quantity'] }} {{ $row['unit'] }}</td><td>{{ str_replace(' ₽','',App\Offer::rub($row['unitPriceKopecks'])) }}</td><td>{{ str_replace(' ₽','',App\Offer::rub($row['lineTotalKopecks'])) }}</td></tr>
@endif
@endforeach
</tbody></table>
<p class="total">Итого {{ App\Offer::rub($total) }}</p>
<p>Включено позиций — {{ $matched }} из {{ count($items) }}. Товары без предложения в сумму не входят.</p>
</body></html>
