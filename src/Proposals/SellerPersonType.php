<?php

declare(strict_types=1);

namespace Twila\Credicarro\Proposals;

/**
 * Tipo de pessoa do vendedor da intermediação (`tipo_pessoa`). O valor é o texto da API.
 */
final class SellerPersonType
{
    public const INDIVIDUAL = 'FISICA';
    public const COMPANY = 'JURIDICA';

    private function __construct()
    {
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return [self::INDIVIDUAL, self::COMPANY];
    }
}
