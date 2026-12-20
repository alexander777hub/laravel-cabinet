<?php

namespace App;

class Offer
{
    public const STAGES = ['received' => 'Получена', 'processing' => 'Подбор товаров', 'ready' => 'Итоговый счёт', 'packing' => 'Сборка', 'shipped' => 'Отгружена'];

    public const ITEM_STATUS_LABELS = [
        'pending' => 'Ожидает подбора',
        'matched' => 'Подобрано',
    ];

    public const INCOMPLETE_MESSAGE = 'Подберите все товары, чтобы сформировать итоговый счёт или перейти к следующему этапу.';

    public static function requiresCompleteOffer(string $stage): bool
    {
        return in_array($stage, ['ready', 'packing', 'shipped'], true);
    }

    public static function isComplete(array $items): bool
    {
        return $items !== [] && count(array_filter($items, fn ($item) => $item['status'] === 'matched')) === count($items);
    }

    public static function make(array $data, string $scenario): array
    {
        $step = array_search($scenario, array_keys(self::STAGES), true);
        if ($step === false) {
            $step = 1;
        }
        if (self::requiresCompleteOffer($scenario) && ! self::isComplete($data['items'])) {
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

                continue;
            }
            $matched++;
            $total += ($row['lineTotalKopecks'] = $row['quantity'] * $row['unitPriceKopecks']);
            if ($step === 4) {
                $row['shippingEta'] = 'Отгружено';
            }
        }

        $count = count($data['items']);
        $missing = $count - $matched;
        $summary = match ($step) {
            0 => 'Цена появится после подбора товаров.',
            1 => "Подобрано $matched из $count позиций.".($missing ? ' После подбора остальных товаров сумма может измениться.' : ' Проверяем итоговую сумму.'),
            2 => "В счёт включено позиций: $matched из $count.",
            default => "Оплачено позиций: $matched из $count.",
        };

        return [
            'summary' => $summary,
            'step' => $step, 'total' => $total, 'matched' => $matched, 'items' => $data['items'],
            'payer' => $data['payer'], 'number' => $data['number'], 'invoice' => $data['invoice']['number'],
            'payment' => ! $matched ? 'Без счёта' : ['Без счёта', (($data['paymentStatus'] ?? 'unpaid') === 'paid' ? 'Оплачен' : 'Не оплачен'), 'Ждёт оплаты', 'Оплачен', 'Оплачен'][$step],
            'title' => ['Заявка получена', 'Подбираем товары', 'Предложение готово', 'Собираем заказ', 'Заказ отгружен'][$step],
            'message' => match ($step) {
                0 => "Проверяем список из $count позиций. Действий от вас пока не требуется.",
                1 => ($missing ? 'Уточняем наличие у поставщика.' : 'Все товары подобраны. Готовим итоговый счёт.').' Вам пока ничего делать не нужно.',
                2 => 'Все товары подобраны. Проверьте состав и сумму. Следующий шаг — оплата.',
                3 => 'Оплата получена. Готовим товары к отправке. Дождитесь отгрузки.',
                4 => 'Заказ передан перевозчику. При получении сверьте товары со счётом.',
            },
        ];
    }

    public static function invoiceSignature(array $offer): string
    {
        $payer = array_map(fn ($key) => $offer['payer'][$key], ['name', 'inn', 'kpp', 'address', 'email']);
        $items = [];
        foreach ($offer['items'] as $row) {
            if ($row['unitPriceKopecks'] !== null) {
                $items[] = [$row['supplierName'], (int) $row['quantity'], $row['unit'], (int) $row['unitPriceKopecks']];
            }
        }

        return hash('sha256', json_encode([$offer['number'], $offer['invoice'], $payer, count($offer['items']), $items], JSON_THROW_ON_ERROR));
    }

    public static function rub(int $kopecks): string
    {
        return number_format($kopecks / 100, $kopecks % 100 ? 2 : 0, ',', ' ').' ₽';
    }
}
