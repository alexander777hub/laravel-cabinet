<?php

namespace App;

class Offer
{
    public const STAGES = ['received' => 'Получена', 'processing' => 'Подбор товаров', 'ready' => 'Итоговый счёт', 'packing' => 'Сборка', 'shipped' => 'Отгружена'];

    public static function make(array $data, string $scenario): array
    {
        $step = array_search($scenario, array_keys(self::STAGES), true);
        if ($step === false) {
            $step = 1;
        }
        $total = $matched = 0;
        foreach ($data['items'] as &$row) {
            if (! $step) {
                $row['supplierName'] = $row['supplierSku'] = $row['shippingEta'] = $row['unitPriceKopecks'] = null;
                $row['status'] = 'pending';
            }
            if ($row['unitPriceKopecks'] === null) {
                $row['lineTotalKopecks'] = null;
                if ($step >= 2) {
                    $row['status'] = 'unavailable';
                }

                continue;
            }
            $matched++;
            $total += ($row['lineTotalKopecks'] = $row['quantity'] * $row['unitPriceKopecks']);
            if ($step === 4) {
                $row['shippingEta'] = 'Отгружено';
            }
        }

        return [
            'step' => $step, 'total' => $total, 'matched' => $matched, 'items' => $data['items'],
            'payer' => $data['payer'], 'number' => $data['number'], 'invoice' => $data['invoice']['number'],
            'payment' => ['Без счёта', 'Не оплачен', 'Ждёт оплаты', 'Оплачен', 'Оплачен'][$step],
            'title' => ['Заявка получена', 'Подбираем товары', 'Предложение готово', 'Собираем заказ', 'Заказ отгружен'][$step],
            'message' => [
                'Проверяем список из 10 позиций. Действий от вас пока не требуется.',
                'Уточняем наличие последнего товара у поставщика. Вам пока ничего делать не нужно.',
                'Тройник DN160/110 недоступен. Проверьте счёт на 9 позиций. В реальном заказе следующий шаг — оплата.',
                'Оплата получена. Готовим 9 позиций к отправке. Дождитесь отгрузки.',
                '9 позиций переданы перевозчику. При получении сверьте товары со счётом.',
            ][$step],
        ];
    }

    public static function rub(int $kopecks): string
    {
        return number_format($kopecks / 100, $kopecks % 100 ? 2 : 0, ',', ' ').' ₽';
    }
}
