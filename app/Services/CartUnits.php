<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use UnexpectedValueException;

class CartUnits
{
    /**
     * @return list<array<string, mixed>>
     */
    public function decryptDetails(?string $encryptedDetails, int $quantity): array
    {
        if ($quantity < 1) {
            return [];
        }

        if ($encryptedDetails === null) {
            return array_fill(0, $quantity, []);
        }

        $decoded = json_decode(Crypt::decryptString($encryptedDetails), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($decoded)) {
            throw new UnexpectedValueException('Cart unit details must decode to an array.');
        }

        $units = isset($decoded['units']) && is_array($decoded['units'])
            ? array_values($decoded['units'])
            : array_fill(0, $quantity, $decoded);
        $units = array_slice($units, 0, $quantity);

        foreach ($units as $unit) {
            if (! is_array($unit)) {
                throw new UnexpectedValueException('Cart unit details must contain arrays.');
            }
        }

        while (count($units) < $quantity) {
            $units[] = [];
        }

        return $units;
    }

    /**
     * @param  list<array<string, mixed>>  $units
     */
    public function encryptDetails(array $units): string
    {
        return Crypt::encryptString(json_encode(['units' => array_values($units)], JSON_THROW_ON_ERROR));
    }

    /**
     * @return list<int>
     */
    public function selectedIndexes(mixed $selection, int $quantity): array
    {
        if ($quantity < 1) {
            $this->invalidSelection();
        }

        if (! is_array($selection)) {
            if (in_array($selection, [1, '1', true], true)) {
                return range(0, $quantity - 1);
            }

            $this->invalidSelection();
        }

        $indexes = [];
        foreach ($selection as $index => $value) {
            if (! ctype_digit((string) $index) || (string) $value !== '1') {
                $this->invalidSelection();
            }

            $unitIndex = (int) $index;
            if ($unitIndex >= $quantity) {
                $this->invalidSelection();
            }

            $indexes[] = $unitIndex;
        }

        if ($indexes === []) {
            $this->invalidSelection();
        }

        sort($indexes);

        return array_values(array_unique($indexes));
    }

    private function invalidSelection(): void
    {
        throw ValidationException::withMessages([
            'items' => __('store.cart_item_unavailable'),
        ]);
    }
}
