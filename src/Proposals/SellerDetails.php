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
    public $mobilePhone;

    /** @var string|null CPF do vendedor pessoa física (`cpf`) */
    public $cpf;

    /** @var string|null CNPJ do lojista (`cnpj`) */
    public $cnpj;

    public function __construct(
        string $personType,
        string $name,
        string $email,
        string $mobilePhone,
        #[\SensitiveParameter]
        ?string $cpf = null,
        ?string $cnpj = null
    ) {
        $this->personType = $personType;
        $this->name = $name;
        $this->email = $email;
        $this->mobilePhone = $mobilePhone;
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
        string $mobilePhone
    ): self {
        return new self(SellerPersonType::INDIVIDUAL, $name, $email, $mobilePhone, $cpf);
    }

    /**
     * Vendedor lojista.
     */
    public static function company(string $name, string $cnpj, string $email, string $mobilePhone): self
    {
        return new self(SellerPersonType::COMPANY, $name, $email, $mobilePhone, null, $cnpj);
    }

    /**
     * @return array<string, string>
     */
    protected function sensitiveFields(): array
    {
        return [
            'cpf' => 'cpf',
            'email' => 'full',
            'mobilePhone' => 'full',
        ];
    }
}
