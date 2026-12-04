<?php

declare(strict_types=1);

namespace Twila\Credicarro\Proposals;

/**
 * Dados da empresa do vendedor lojista da intermediação.
 */
final class SellerCompany
{
    /** @var string razão social, até 150 caracteres (`razao_social`) */
    public $legalName;

    /** @var string nome fantasia, até 150 caracteres (`nome_fantasia`) */
    public $tradeName;

    /** @var string CNPJ, o mesmo do titular da conta de recebimento do vendedor (`cnpj`) */
    public $cnpj;

    /** @var string e-mail da empresa (`email`) */
    public $email;

    /** @var string telefone no formato `+55 (DD) 99999-9999` (`telefone`) */
    public $phoneNumber;

    /** @var string data de abertura `AAAA-MM-DD`, não futura (`data_abertura`) */
    public $openingDate;

    public function __construct(
        string $legalName,
        string $tradeName,
        string $cnpj,
        string $email,
        string $phoneNumber,
        string $openingDate
    ) {
        $this->legalName = $legalName;
        $this->tradeName = $tradeName;
        $this->cnpj = $cnpj;
        $this->email = $email;
        $this->phoneNumber = $phoneNumber;
        $this->openingDate = $openingDate;
    }
}
