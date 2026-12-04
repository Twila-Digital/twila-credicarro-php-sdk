<?php

declare(strict_types=1);

namespace Twila\Credicarro\Internal\Mapping;

use Twila\Credicarro\Proposals\ProposalSellerCompany;
use Twila\Credicarro\Proposals\ProposalSellerState;
use Twila\Credicarro\Proposals\SellerCompany;
use Twila\Credicarro\Proposals\SellerDepositAccount;
use Twila\Credicarro\Proposals\SellerDetails;
use Twila\Credicarro\Proposals\SellerNotificationRequest;

/**
 * @internal
 */
final class SellerMapper
{
    /**
     * @return array<string, mixed>
     */
    public static function notificationToWire(SellerNotificationRequest $request): array
    {
        return [
            'tipo_pessoa' => $request->personType,
            'email' => $request->email,
            'celular' => $request->phoneNumber,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function sellerToWire(SellerDetails $seller): array
    {
        return Wire::withoutNulls([
            'tipo_pessoa' => $seller->personType,
            'nome' => $seller->name,
            'cpf' => $seller->cpf,
            'cnpj' => $seller->cnpj,
            'email' => $seller->email,
            'celular' => $seller->phoneNumber,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function decisionToWire(string $decision): array
    {
        return ['decisao' => $decision];
    }

    /**
     * @return array<string, mixed>
     */
    public static function depositAccountToWire(SellerDepositAccount $account): array
    {
        return [
            'documentoTitular' => $account->holderDocument,
            'codigoBanco' => $account->bankCode,
            'agencia' => $account->branch,
            'digitoAgencia' => $account->branchDigit,
            'conta' => $account->accountNumber,
            'digitoConta' => $account->accountDigit,
            'tipoConta' => $account->accountType,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function companyToWire(SellerCompany $company): array
    {
        return [
            'razao_social' => $company->legalName,
            'nome_fantasia' => $company->tradeName,
            'cnpj' => $company->cnpj,
            'email' => $company->email,
            'telefone' => $company->phoneNumber,
            'data_abertura' => $company->openingDate,
        ];
    }

    /**
     * Vendedor de `ProposalV2Response` e do payload do webhook.
     *
     * @param array<mixed>|null $wire
     */
    public static function stateFromWire(?array $wire): ?ProposalSellerState
    {
        $base = ProposalMapper::participantFromWire($wire, 'cpf');
        if ($wire === null || $base === null) {
            return null;
        }

        $cnpj = Wire::nullableString($wire, 'cnpj');

        return new ProposalSellerState(
            $base->document ?? $cnpj,
            $base->biometry,
            $base->biometryRaw,
            $base->biometryName,
            $base->activeStep,
            $base->completedSteps,
            $base->documents,
            Wire::nullableString($wire, 'tipo_pessoa'),
            $cnpj,
            Wire::nullableString($wire, 'decisao'),
            Wire::nullableString($wire, 'data_decisao'),
            Wire::nullableString($wire, 'link_biometria'),
            self::companyFromWire(Wire::object($wire, 'empresa'))
        );
    }

    /**
     * @param array<mixed>|null $wire
     */
    private static function companyFromWire(?array $wire): ?ProposalSellerCompany
    {
        if ($wire === null) {
            return null;
        }

        return new ProposalSellerCompany(
            Wire::nullableString($wire, 'razao_social'),
            Wire::nullableString($wire, 'nome_fantasia'),
            Wire::nullableString($wire, 'cnpj'),
            Wire::nullableString($wire, 'data_abertura')
        );
    }
}
