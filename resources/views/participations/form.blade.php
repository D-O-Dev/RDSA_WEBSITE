@php($reservationsAvailable = $edition && $edition->reservationsOpen())
<section id="participer" class="rdsa-participation">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <div class="participation-intro"><span class="section-kicker">{{ $edition?->name ?? 'RDSA' }}</span>
                    <h2>JE <span>PARTICIPE</span></h2>
                    <div class="section-line"></div>
                    <p>Rejoins-nous pour cette nouvelle édition de la Réunion des Assoiffés de Prière & d’Adoration.</p>
                    <div class="participation-event-info">
                        <div class="event-info-icon"><i class="bi bi-calendar-event"></i></div>
                        <div><span>PROCHAINE ÉDITION</span><strong>{{ $edition?->name ?? 'Édition à confirmer' }}</strong>
                            <p>{{ $edition?->starts_at?->locale('fr')->translatedFormat('l d F Y') ?? 'Date à confirmer' }}</p>
                        </div>
                    </div>
                    <div class="participation-steps-preview">
                        <div class="step-preview"><span>01</span>
                            <p>Mes informations</p>
                        </div>
                        <div class="step-preview"><span>02</span>
                            <p>Vérification</p>
                        </div>
                        <div class="step-preview"><span>03</span>
                            <p>Confirmation et billet</p>
                        </div>
                    </div>
                    <button class="ticket-launch" type="button" data-ticket-open><i class="bi bi-ticket-perforated"></i><span>Déjà inscrit ?<strong>Retrouver ma demande ou mon billet</strong></span><i class="bi bi-arrow-up-right"></i></button>
                </div>
            </div>
            <div class="col-lg-7">
                <form method="POST" action="{{ route('participations.store') }}" class="participation-card" data-reservation-form>@csrf<input type="hidden" name="submission_token" value="{{ $submissionToken }}"><input type="hidden" name="edition_id" value="{{ $edition?->id }}"><input type="hidden" name="has_attended_before" value="{{ old('has_attended_before') }}">
                    @unless($reservationsAvailable)
                    <div class="reservation-closed" role="status"><i class="bi bi-calendar2-event" aria-hidden="true"></i>
                        <div><strong>Les réservations ne sont pas encore ouvertes</strong>
                            <p>Les réservations sont fermées, programmées pour plus tard ou complètes. Consulte les annonces pour connaître les prochaines disponibilités.</p>
                        </div>
                    </div>
                    @endunless
                    <div class="questions-honey" aria-hidden="true"><label>Site internet<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                    <div class="form-progress" aria-label="Étapes de la réservation">
                        <div class="form-step active" data-progress-step="1"><span>1</span><small>Informations</small></div>
                        <div class="progress-line"></div>
                        <div class="form-step" data-progress-step="2"><span>2</span><small>Vérification</small></div>
                        <div class="progress-line"></div>
                        <div class="form-step" data-progress-step="3"><span>3</span><small>Confirmation</small></div>
                    </div>
                    <div class="participation-form-step active" id="participation-step-1">
                        <div class="form-heading"><span>ÉTAPE 01</span>
                            <h3>Tes informations</h3>
                            <p>Quelques informations pour préparer ta participation.</p>
                        </div>
                        <div class="row g-3">
                            <div class="col-12 participation-field"><label for="participant_name">Nom complet</label><input type="text" id="participant_name" name="full_name" class="form-control rdsa-input" placeholder="Ex : Jean Daniel Ossan" autocomplete="name" value="{{ old('full_name') }}" minlength="2" maxlength="150" required @disabled(!$reservationsAvailable)></div>
                            <div class="col-12 participation-field"><label for="participant_phone">Numéro WhatsApp</label><input type="tel" id="participant_phone" name="phone" class="form-control rdsa-input" placeholder="+225 07 XX XX XX XX" autocomplete="tel" value="{{ old('phone') }}" maxlength="30" required @disabled(!$reservationsAvailable)></div>
                            <div class="participation-history"><label>As-tu déjà participé à une édition précédente de la RDSA ?</label>
                                <div class="history-options"><button type="button" class="history-option" data-history="no" aria-pressed="false" @disabled(!$reservationsAvailable)><i class="bi bi-circle"></i><span><strong>Non</strong><small>C’est ma première participation</small></span></button><button type="button" class="history-option" data-history="yes" aria-pressed="false" @disabled(!$reservationsAvailable)><i class="bi bi-circle"></i><span><strong>Oui</strong><small>J’ai déjà participé à la RDSA</small></span></button></div>
                                <div id="previous-editions-container" class="previous-editions-container" hidden><label>À quelle(s) édition(s) as-tu participé ?</label>
                                    <div class="previous-editions-list">@forelse($previousEditions as $past)<label class="previous-edition-option"><input type="checkbox" name="previous_edition_ids[]" value="{{ $past->id }}" data-edition-name="{{ $past->name }}" @checked(in_array($past->id, old('previous_edition_ids', [])))> {{ $past->name }}</label>@empty<p class="input-help">Aucune édition précédente n’est disponible.</p>@endforelse</div>
                                </div>
                            </div>
                            <div class="col-12"><label class="reservation-consent"><input type="checkbox" name="whatsapp_opt_in" value="1" @disabled(!$reservationsAvailable) @checked(old('whatsapp_opt_in'))><span>Recevoir mon billet et son PDF sur WhatsApp après validation par l’équipe, si l’envoi automatique est activé.</span></label></div>
                        </div>
                        <div class="form-actions"><button type="button" class="participation-next" onclick="nextParticipationStep(2)" @disabled(!$reservationsAvailable)>CONTINUER <i class="bi bi-arrow-right"></i></button></div>
                    </div>
                    <div class="participation-form-step" id="participation-step-2">
                        <div class="verification-header">
                            <div class="verification-icon"><i class="bi bi-shield-check"></i></div>
                            <div><span>ÉTAPE 02</span>
                                <h3>Vérifie avant d’envoyer</h3>
                                <p>Vérifie simplement les informations ci-dessous.</p>
                            </div>
                        </div>
                        <div class="verification-card">
                            <div class="verification-block">
                                <div class="verification-block-heading">
                                    <div><i class="bi bi-person"></i><span>PARTICIPANT</span></div><button type="button" onclick="nextParticipationStep(1)">MODIFIER</button>
                                </div>
                                <div class="verification-grid">
                                    <div class="verification-value"><small>Nom complet</small><strong id="review_name">—</strong></div>
                                    <div class="verification-value"><small>Téléphone</small><strong id="review_phone">—</strong></div>
                                </div>
                            </div>
                            <div class="verification-block">
                                <div class="verification-block-heading">
                                    <div><i class="bi bi-calendar-event"></i><span>LA RENCONTRE</span></div>
                                </div>
                                <div class="verification-grid">
                                    <div class="verification-value"><small>Édition</small><strong>{{ $edition?->name }}</strong></div>
                                    <div class="verification-value"><small>Date et heure</small><strong>{{ $edition?->starts_at?->locale('fr')->translatedFormat('d F Y') }} · {{ $edition?->starts_at?->format('H\hi') }}</strong></div>
                                    <div class="verification-value"><small>Participations précédentes</small><strong id="review_history">—</strong></div>
                                </div>
                            </div>
                        </div>
                        <div class="verification-notice"><i class="bi bi-info-circle"></i>
                            <p>En confirmant, ta demande est transmise à l’équipe pour vérification. Ton billet sera émis après sa validation.</p>
                        </div><label class="reservation-consent"><input type="checkbox" name="review_confirmed" value="1"><span>J’ai vérifié mon nom et mon téléphone.</span></label>
                        <div class="form-actions"><button type="button" class="participation-back" onclick="nextParticipationStep(1)"><i class="bi bi-arrow-left"></i>MODIFIER</button><button type="submit" class="participation-next" id="confirm-participation" @disabled(!$reservationsAvailable)>CONFIRMER <i class="bi bi-check-circle"></i></button></div>
                    </div>
                    <div data-reservation-feedback class="form-feedback" role="status" aria-live="polite">{{ $errors->first() }}</div>
                    <noscript>
                        <p>Active JavaScript pour passer de tes informations à la vérification avant confirmation.</p>
                    </noscript>
                </form>
            </div>
        </div>
    </div>
</section>