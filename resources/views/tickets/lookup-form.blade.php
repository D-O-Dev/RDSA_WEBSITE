<form method="POST" action="{{ route('tickets.lookup') }}" class="ticket-lookup-form" data-ticket-lookup>
@csrf
<div class="form-heading"><h2 id="ticket-dialog-title">Retrouver mon billet</h2><p>Entre ta référence ou ton numéro de téléphone.</p></div>
<label for="ticket-query">Référence ou téléphone</label><input class="form-control" id="ticket-query" name="query" value="{{ old('query') }}" placeholder="RDSA-TK-… ou 07 00 00 00 00" maxlength="50" required autocomplete="off" autocapitalize="characters" spellcheck="false">
<div class="form-feedback" data-lookup-feedback role="status" aria-live="polite">{{ $errors->first('query') }}</div><button class="primary-action" type="submit">Afficher mon billet <i class="bi bi-arrow-up-right"></i></button>
</form>
