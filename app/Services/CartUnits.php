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
     * @param  list<array<string, mixed>>  $units
     * @return list<array{details: array<string, mixed>, indexes: list<int>}>
     */
    public function groupedDetails(array $units): array
    {
        $groups = [];

        foreach ($units as $index => $details) {
            $signature = $this->detailsSignature($details);
            $groups[$signature] ??= [
                'details' => $details,
                'indexes' => [],
            ];
            $groups[$signature]['indexes'][] = $index;
        }

        return array_values($groups);
    }

    /**
     * @param  list<array<string, mixed>>  $units
     * @return list<int>
     */
    public function groupIndexes(array $units, int $unitIndex): array
    {
        if (! array_key_exists($unitIndex, $units)) {
            return [];
        }

        $signature = $this->detailsSignature($units[$unitIndex]);
        $indexes = [];
        foreach ($units as $index => $details) {
            if ($this->detailsSignature($details) === $signature) {
                $indexes[] = $index;
            }
        }

        return $indexes;
    }

    /**
     * @return list<int>
     */
    public function selectedIndexes(mixed $selection, int $quantity, ?array $units = null): array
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
        $indexes = array_values(array_unique($indexes));

        if ($units === null) {
            return $indexes;
        }

        $selectedGroups = [];
        foreach ($indexes as $unitIndex) {
            if (! array_key_exists($unitIndex, $units)) {
                $this->invalidSelection();
            }

            $selectedGroups[$this->detailsSignature($units[$unitIndex])] = true;
        }

        $selectedIndexes = [];
        foreach ($units as $unitIndex => $details) {
            if (isset($selectedGroups[$this->detailsSignature($details)])) {
                $selectedIndexes[] = $unitIndex;
            }
        }

        return $selectedIndexes;
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function detailsSignature(array $details): string
    {
        return json_encode($details, JSON_THROW_ON_ERROR);
    }

    private function invalidSelection(): void
    {
        throw ValidationException::withMessages([
            'items' => __('store.cart_item_unavailable'),
        ]);
    }
}
