<?php

declare(strict_types=1);

namespace Twila\Credicarro\Proposals;

use Twila\Credicarro\Internal\Masking\MasksSensitiveData;

/**
 * Vendedor da intermediação informado pelo integrador. CPF para pessoa física, CNPJ para lojista.
 */
final class SellerDetails
{
    use MasksSensitiveData;

    /** @var string um dos SellerPersonType::* (`tipo_pessoa`) */
    public $personType;

    /** @var string nome do vendedor ou razão social do lojista, até 150 caracteres (`nome`) */
    public $name;

    /** @var string e-mail do vendedor (`email`) */
    public $email;

    /** @var string celular no formato `+55 (DD) 99999-9999` (`celular`) */
    public $phoneNumber;

    /** @var string|null CPF do vendedor pessoa física (`cpf`) */
    public $cpf;

    /** @var string|null CNPJ do lojista (`cnpj`) */
    public $cnpj;

    public function __construct(
        string $personType,
        string $name,
        string $email,
        string $phoneNumber,
        #[\SensitiveParameter]
        ?string $cpf = null,
        ?string $cnpj = null
    ) {
        $this->personType = $personType;
        $this->name = $name;
        $this->email = $email;
        $this->phoneNumber = $phoneNumber;
        $this->cpf = $cpf;
        $this->cnpj = $cnpj;
    }

    /**
     * Vendedor pessoa física.
     */
    public static function individual(
        string $name,
        #[\SensitiveParameter]
        string $cpf,
        string $email,
        string $phoneNumber
    ): self {
        return new self(SellerPersonType::INDIVIDUAL, $name, $email, $phoneNumber, $cpf);
    }

    /**
     * Vendedor lojista.
     */
    public static function company(string $name, string $cnpj, string $email, string $phoneNumber): self
    {
        return new self(SellerPersonType::COMPANY, $name, $email, $phoneNumber, null, $cnpj);
    }

    /**
     * @return array<string, string>
     */
    protected function sensitiveFields(): array
    {
        return [
            'cpf' => 'cpf',
            'email' => 'full',
            'phoneNumber' => 'full',
        ];
    }
}
