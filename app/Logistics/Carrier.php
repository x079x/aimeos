<?php
namespace App\Logistics;

/**
 * Contract for a delivery carrier (MAWKEB / LogesTechs once documented).
 * Implementations must be idempotent on $draft['reference'].
 */
interface Carrier
{
    public function name(): string;

    /** False while no authorized credentials/documentation exist. */
    public function configured(): bool;

    public function submit(array $draft, array $account): CarrierResult;
}
