<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Edition;
use App\Models\Participant;
use App\Models\Participation;
use App\Models\WhatsappDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationDeletionService
{
    // Suppression définitive : réservation, billet, présences et anciens enregistrements de paiement.
    public function delete(Participation $participation): void
    {
        DB::transaction(function () use ($participation) {
            // Same order as registration; check-in also locks participation before tickets.
            Edition::whereKey($participation->edition_id)->lockForUpdate()->firstOrFail();
            $record = Participation::whereKey($participation->id)->lockForUpdate()->firstOrFail();
            $tickets = $record->tickets()->orderBy('id')->lockForUpdate()->get();
            $deliveries = WhatsappDelivery::whereIn('ticket_id', $tickets->modelKeys())->lockForUpdate()->get();
            if ($deliveries->whereIn('status', ['processing', 'uncertain'])->isNotEmpty()) {
                throw ValidationException::withMessages(['deletion' => 'Un envoi WhatsApp est en cours ou incertain. Vérifie son résultat avant de supprimer la réservation.']);
            }
            // Anciens paiements (fonction retirée) : supprimés avec la réservation pour ne pas bloquer la suppression.
            $paymentIds = DB::table('payments')->where('participation_id', $record->id)->pluck('id');
            if ($paymentIds->isNotEmpty()) {
                DB::table('payment_proofs')->whereIn('payment_id', $paymentIds)->delete();
                DB::table('payments')->whereIn('id', $paymentIds)->delete();
            }
            WhatsappDelivery::whereIn('ticket_id', $tickets->modelKeys())->delete();
            Attendance::whereIn('ticket_id', $tickets->modelKeys())->delete();
            $record->tickets()->delete();
            $person = Participant::whereKey($record->participant_id)->lockForUpdate()->firstOrFail();
            $record->delete();
            if (! $person->participations()->exists()) {
                $person->delete();
            }
        });
    }
}
