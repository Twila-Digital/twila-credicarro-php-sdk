<?php

declare(strict_types=1);

namespace Twila\Credicarro\Proposals;

/**
 * Dados da empresa do vendedor lojista na consulta da proposta (`vendedor.empresa`).
 */
final class ProposalSellerCompany
{
    /** @var string|null `razao_social` */
    public $legalName;

    /** @var string|null `nome_fantasia` */
    public $tradeName;

    /** @var string|null `cnpj` */
    public $cnpj;

    /** @var string|null `data_abertura` */
    public $openingDate;

    public function __construct(?string $legalName, ?string $tradeName, ?string $cnpj, ?string $openingDate)
    {
        $this->legalName = $legalName;
        $this->tradeName = $tradeName;
        $this->cnpj = $cnpj;
        $this->openingDate = $openingDate;
    }
}
