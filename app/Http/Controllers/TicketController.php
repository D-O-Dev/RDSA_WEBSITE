<?php

namespace App\Http\Controllers;

use App\Models\Participation;
use App\Models\Ticket;
use App\Services\ParticipationService;
use App\Services\TicketQrService;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TicketController extends Controller
{
    public function find()
    {
        return response()->view('tickets.find')->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    // Un seul champ : la référence OU le téléphone.
    public function lookup(Request $request, TicketService $service)
    {
        $data = $request->validate(['query' => ['required', 'string', 'max:50']]);
        $query = trim($data['query']);
        $isPhone = (bool) preg_match('/^(?:\+|00)?[0-9\s().-]{8,25}$/', $query);
        $phone = $isPhone ? ParticipationService::normalizePhone($query) : '';

        if ($isPhone && strlen($phone) >= 8) {
            // Numéros comparés une fois normalisés, quel que soit le format enregistré.
            $suffix = '%'.substr($phone, -8);
            $digitsOnly = fn ($p) => $p->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '.', ''), '(', '') LIKE ?", [$suffix]);
            $ticket = Ticket::with('participation.participant')
                ->whereHas('participation.participant', $digitsOnly)
                ->whereIn('status', [Ticket::STATUS_PENDING, Ticket::STATUS_VALID])
                ->latest('id')->get()
                ->first(fn ($t) => ParticipationService::normalizePhone($t->participation->participant->phone) === $phone);
            $record = $ticket?->participation
                ?? Participation::with('participant')->whereHas('participant', $digitsOnly)
                    ->latest('id')->get()
                    ->first(fn ($r) => ParticipationService::normalizePhone($r->participant->phone) === $phone);
        } else {
            $reference = strtoupper(preg_replace('/\s+/', '', $query));
            $ticket = Ticket::with('participation.participant')
                ->where('reference', $reference)
                ->orWhereHas('participation', fn ($p) => $p->whereRaw('UPPER(reference) = ?', [$reference]))
                ->latest('id')->first();
            $record = $ticket?->participation ?? Participation::with('participant')->whereRaw('UPPER(reference) = ?', [$reference])->first();
        }

        if ($ticket && $ticket->isPresentable()) {
            $url = $service->publicUrl($ticket);
        } elseif ($record) {
            $request->session()->put('reservation_requests.'.$record->reference, $record->id);
            $url = route('participations.confirmation', ['reference' => $record->reference]);
        } else {
            throw ValidationException::withMessages(['query' => 'Aucune réservation ne correspond. Vérifie la référence ou le téléphone.']);
        }

        if ($request->expectsJson()) return response()->json(['url' => $url])->header('Cache-Control', 'private, no-store');
        return redirect()->to($url)->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function show(Request $request, string $reference, string $token, TicketQrService $qr)
    {
        $ticket = Ticket::with(['participation.participant', 'participation.edition'])->where('reference', $reference)->first();
        abort_unless($ticket && $ticket->access_token_hash
            && hash_equals($ticket->access_token_hash, hash('sha256', $token)), 404);
        if ($request->boolean('qr')) {
            abort_unless($ticket->isPresentable(), 409);
            $uri = $qr->dataUri($ticket);
            return response(base64_decode(explode(',', $uri, 2)[1]))->header('Content-Type', 'image/svg+xml')
                ->header('Content-Disposition', 'attachment; filename="' . $ticket->reference . '-qr.svg"')->header('Cache-Control', 'private, no-store');
        }
        if ($request->boolean('download')) {
            return response(app(\App\Services\TicketDocumentService::class)->pdf($ticket))
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="' . $ticket->reference . '.pdf"')
                ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer')
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }
        $data = app(\App\Services\TicketDocumentService::class)->data($ticket);
        $download = false;
        $response = response()->view('tickets.show', [...$data, 'download' => $download])
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('X-Content-Type-Options', 'nosniff');
        return $response;
    }
}
