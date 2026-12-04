<?php

declare(strict_types=1);

namespace Twila\Credicarro\Proposals;

use Twila\Credicarro\Internal\Masking\MasksSensitiveData;

/**
 * Conta de recebimento do vendedor da intermediação. O titular é o CPF do vendedor pessoa física ou o CNPJ do lojista.
 */
final class SellerDepositAccount
{
    use MasksSensitiveData;

    /** @var string CPF ou CNPJ do titular, até 18 caracteres (`documentoTitular`) */
    public $holderDocument;

    /** @var string código do banco (COMPE) com 3 dígitos (`codigoBanco`) */
    public $bankCode;

    /** @var string agência, até 4 dígitos, sem o dígito (`agencia`) */
    public $branch;

    /** @var string dígito da agência, número ou X (`digitoAgencia`) */
    public $branchDigit;

    /** @var string conta, de 4 a 13 dígitos, sem o dígito (`conta`) */
    public $accountNumber;

    /** @var string dígito da conta, número ou X (`digitoConta`) */
    public $accountDigit;

    /** @var string um dos DepositAccountType::* (`tipoConta`) */
    public $accountType;

    public function __construct(
        #[\SensitiveParameter]
        string $holderDocument,
        string $bankCode,
        string $branch,
        string $branchDigit,
        string $accountNumber,
        string $accountDigit,
        string $accountType
    ) {
        $this->holderDocument = $holderDocument;
        $this->bankCode = $bankCode;
        $this->branch = $branch;
        $this->branchDigit = $branchDigit;
        $this->accountNumber = $accountNumber;
        $this->accountDigit = $accountDigit;
        $this->accountType = $accountType;
    }

    /**
     * @return array<string, string>
     */
    protected function sensitiveFields(): array
    {
        return [
            'holderDocument' => 'cpf',
            'branch' => 'full',
            'branchDigit' => 'full',
            'accountNumber' => 'full',
            'accountDigit' => 'full',
        ];
    }
}
