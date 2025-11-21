<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Data;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;

final readonly class FaultStringResponseExceptionData implements DataInterface
{
    /** @param iterable<FaultStringData> $faults */
    public function __construct(public iterable $faults)
    {
    }

    public function toArray(): array
    {
        $faultsArray = is_array($this->faults)
            ? $this->faults
            : iterator_to_array($this->faults);

        return [
            'faults' => array_map(
                static fn (FaultStringData $fault) => $fault->toArray(),
                $faultsArray
            ),
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return static
     * @throws InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        // Variant A: { "fault": { ... } }
        if (isset($data['fault']) && is_array($data['fault'])) {
            return new self([
                FaultStringData::fromArray($data['fault']),
            ]);
        }

        // Variant B: { "faults": [ { ... }, ... ] }
        if (isset($data['faults']) && is_array($data['faults'])) {
            $faultData = [];

            foreach ($data['faults'] as $fault) {
                if (!is_array($fault)) {
                    throw new InvalidArgumentException('Fault entry must be an array');
                }

                $faultData[] = FaultStringData::fromArray($fault);
            }

            return new self($faultData);
        }

        throw new InvalidArgumentException('Missing fault or faults key');
    }
}
