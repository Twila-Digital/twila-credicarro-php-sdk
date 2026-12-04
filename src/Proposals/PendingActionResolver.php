<?php

declare(strict_types=1);

namespace Twila\Credicarro\Proposals;

/**
 * @internal
 */
final class PendingActionResolver
{
    /**
     * @return array<int, PendingAction>
     */
    public static function resolve(
        ?ProposalParticipantState $buyer,
        ?ProposalSellerState $seller,
        ?ProposalParticipantState $store
    ): array {
        $participants = [
            ProposalParticipant::BUYER => $buyer,
            ProposalParticipant::SELLER => $seller,
            ProposalParticipant::STORE => $store,
        ];

        $actions = [];
        foreach ($participants as $participant => $state) {
            $action = self::actionFor($participant, $state);
            if ($action !== null) {
                $actions[] = $action;
            }
        }

        return $actions;
    }

    private static function actionFor(string $participant, ?ProposalParticipantState $state): ?PendingAction
    {
        if ($state === null || $state->activeStep === null) {
            return null;
        }

        $active = $state->activeStep;
        if (self::awaitsSellerDecision($participant, $active)) {
            return new PendingAction($participant, $active->step, PendingActionKind::SEND_SELLER_DECISION);
        }

        if ($active->actionOwner !== ActionOwner::INTEGRATOR) {
            return null;
        }

        switch ($active->step) {
            case ProposalStep::DOCUMENT_SUBMISSION:
                return new PendingAction(
                    $participant,
                    $active->step,
                    PendingActionKind::SEND_DOCUMENTS,
                    self::documentTypes($state, DocumentStatus::PENDING)
                );
            case ProposalStep::DOCUMENT_CORRECTION:
                return new PendingAction(
                    $participant,
                    $active->step,
                    PendingActionKind::CORRECT_DOCUMENTS,
                    self::documentTypes($state, DocumentStatus::INVALID)
                );
            case ProposalStep::VEHICLE_DETAILS:
                return new PendingAction($participant, $active->step, PendingActionKind::SEND_VEHICLE_DETAILS);
            case ProposalStep::DEPOSIT_ACCOUNT:
                $kind = $participant === ProposalParticipant::SELLER
                    ? PendingActionKind::SEND_SELLER_DEPOSIT_ACCOUNT
                    : PendingActionKind::SEND_DEPOSIT_ACCOUNT;

                return new PendingAction($participant, $active->step, $kind);
            case ProposalStep::SELLER_NOTIFICATION:
                return $participant === ProposalParticipant::STORE
                    ? new PendingAction($participant, $active->step, PendingActionKind::NOTIFY_SELLER)
                    : null;
            case ProposalStep::COMPANY_DETAILS:
                return $participant === ProposalParticipant::SELLER
                    ? new PendingAction($participant, $active->step, PendingActionKind::SEND_SELLER_COMPANY)
                    : null;
            default:
                return null;
        }
    }

    private static function awaitsSellerDecision(string $participant, ActiveStep $active): bool
    {
        return $participant === ProposalParticipant::SELLER
            && $active->step === ProposalStep::SELLER_ACCEPTANCE
            && $active->actionOwner === ActionOwner::CUSTOMER;
    }

    /**
     * @return array<int, int>
     */
    private static function documentTypes(ProposalParticipantState $state, int $status): array
    {
        $types = [];
        foreach ($state->documents as $document) {
            if ($document->status === $status && $document->typeRaw !== null) {
                $types[] = $document->typeRaw;
            }
        }

        return $types;
    }
}
