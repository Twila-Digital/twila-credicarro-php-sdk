<?php

declare(strict_types=1);

namespace Twila\Credicarro\Proposals;

/**
 * Decisão do vendedor da intermediação (`decisao`). O valor é o texto da API.
 */
final class SellerDecision
{
    public const INFORMED = 'INFORMADO';
    public const ACCEPTED = 'ACEITO';
    public const REJECTED = 'RECUSADO';

    private function __construct()
    {
    }

    /**
     * Decisões aceitas em `ProposalsClient::sendSellerDecision()`.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return [self::ACCEPTED, self::REJECTED];
    }
}
