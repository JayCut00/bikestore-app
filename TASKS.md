# Kettenblatt – Taken (Fase 1)

Opgedeeld uit [database/Kettenblatt-wishlist.md](database/Kettenblatt-wishlist.md). Elke taak is ~1 uur werk.
Al gebouwde punten staan niet in deze lijst. Verwijzingen als `§3.5` wijzen naar de wishlist.

**Deadlines:** beta op de tablet half januari 2027 · oplevering 28 februari 2027.

---

## A. Login en rollen (§2) ✅

> Gedeeld tablet-account "Werkstatt"; bij elke statuswijziging kiest de monteur zijn naam (`tickets.status_changed_by` → `users`).

- [x] **A1 – Personeel kan inloggen.** Laravel-sessielogin voor de Vue-app via Sanctum (stateful). Seeder met Jonas, Anja, Ali, Max en Lena.
- [x] **A2 – Rollen.** Kolom `role` op `users` (owner, admin, mechanic, apprentice) als enum, plus Gates/Policies. Tests per rol.
- [x] **A3 – API afschermen.** `/api/v1/*` achter `auth:sanctum`. Inlogscherm in Vue, en bij een 401 terug naar dat scherm.
- [x] **A4 – Monteurs uit de database.** Vervang de vaste lijst `MECHANICS` (frontend en `Ticket::MECHANICS`) door `tickets.mechanic_id` → `users`. Alleen gebruikers met de rol mechanic, apprentice of owner zijn kiesbaar.

## B. Klanten en fietsen (§3.1) ✅

> Klant: naam + e-mail óf telefoon (zonder e-mail → sms). Fietsen horen altijd bij een klant; prijs/bouwjaar vervallen; gravel → road.

- [x] **B1 – Ontbrekende fietsvelden.** Migratie voor `wheel_size`, `frame_number` (optioneel), `motor_system`, `battery_type` en `notes`. Pas de types aan naar city / trekking / road / MTB / cargo / e-bike (nu staan er gravel en mountain in en ontbreekt cargo). Factory bijwerken.
- [x] **B2 – API voor klanten en fietsen.** Store/update-endpoints met validatie, plus feature-tests.
- [x] **B3 – Klant zoeken.** Zoekveld (naam, telefoon, e-mail) in "Neues Ticket" in plaats van de lange dropdown, met een zoekparameter op `GET /customers`.
- [x] **B4 – Nieuwe klant en fiets vanuit het ticketformulier.** Voor telefoon- en inloopklanten (§3.2). Alleen de basis: naam, contactgegevens, merk, type en kleur.
- [x] **B5 – Fiets aanvullen bij afgifte.** Scherm om de overige fietsvelden in te vullen (wielmaat, framenummer, motor/accu, notities).
- [x] **B6 – Reparatiegeschiedenis per fiets.** Endpoint en scherm met alle tickets van een fiets, inclusief opgehaalde tickets.

## C. Tickets en statussen (§3.2, §3.3) ✅

- [x] **C1 – Interne notities.** Notitielog (`ticket_notes`) op de ticketpagina, met auteur en tijd; nooit zichtbaar voor de klant.
- [x] **C2 – Ticket bewerken.** Ticketpagina (`#/tickets/{nummer}`, via het klikbare ticketnummer) om taak, beschrijving, Fertig-bis en monteur te wijzigen; "Zuletzt bearbeitet von" komt van de ingelogde gebruiker.
- [x] **C3 – Freigabe alleen door het systeem.** Een ticket gaat alleen naar "Wartet auf Freigabe" als de monteur extra werk verstuurt (zie E). Dan `freigabe` uit `TicketStatus::selectable()` en `SELECTABLE_STATUSES` halen; uit Freigabe wegzetten blijft met de hand kan. Samen met E bouwen.
- [x] **C4 – Substatussen (data).** Tabel `custom_statuses` (label, vaste kolom, volgorde, actief) en `tickets.custom_status_id` (nullable). De vaste `status` blijft de kolom; een substatus is een extra label erbinnen, bv. "Teile bestellt" onder Teile. Een gewone statuswijziging wist de substatus.
- [x] **C5 – Substatussen op het board.** Substatussen in de statuskeuze onder hun kolom; label tonen op de kaart en de ticketpagina.
- [x] **C6 – Jonas beheert substatussen.** Beheerscherm, alleen voor de owner: toevoegen, hernoemen, verplaatsen, deactiveren. Niet verwijderen zolang een ticket hem gebruikt.

## D. Werkplaatsboard (§3.4) ✅

- [x] **D1 – Layout voor de tablet.** Kioskmodus, liggend, 2560×1600 bij 249 ppi (1645×1028 CSS-pixels). De 5 kolommen passen zonder horizontaal te scrollen; elke kolom scrollt zelf. Gecontroleerd op de emulator.
- [x] **D2 – Sneller verversen.** *(Idee van de developer.)* Elke 10 seconden en direct bij `visibilitychange`. De ticketpagina ververst mee en overschrijft nooit onopgeslagen invoer.
- [x] **D3 – Betrouwbaar offline.** Na twee mislukte pogingen om op te halen gaat het board offline, ook als de wifi nog werkt; het herstelt vanzelf.
- [x] **D4 – Testen op de echte tablet.** *(Rollenspel, 15 dec.)* Technisch alleen gecontroleerd op de emulator, niet op een echte Lenovo.

## E. Meerwerk-goedkeuring (§3.6) ✅

- [x] **E1 – Datamodel.** `approval_requests` (ticket, reden, status, verstuurd op) en `approval_request_items` (dienst, onderdeel of eigen item; aantal, prijs, veiligheidskritisch). Naam en prijs worden gekopieerd, zodat een latere prijswijziging een verstuurd voorstel niet verandert. Versturen zet het ticket op Freigabe; een beslissing haalt het er weer af. Hangt af van F1.
- [x] **E2 – Monteur stelt meerwerk samen.** Op de ticketpagina: diensten kiezen uit de prijslijst met aantal (pro Rad, pro Speiche), plus een eigen item met prijs.
  - "Festpreis": prijs staat vast. "ab": monteur vult de werkelijke prijs in, minimaal de ab-prijs. "pro Stunde": monteur kiest kwartieren, per begonnen 15 min. (15 €).
  - Onderdelen zijn aparte regels met een door de monteur ingevulde naam en prijs; niet nodig bij "Teile inklusive = Ja".
  - Bij "Kommt drauf an" moet de monteur zelf ja of nee kiezen (geen standaardkeuze), met de Bemerkung als hulp.
  - Diagnose (20 €) en Fehlerdiagnose E-Bike (35 €) worden in mindering gebracht als de klant de reparatie laat doen.
  - Spaken: de eerste 15 € inclusief centreren, elke volgende 5 €. Bij meer dan 6 spaken krijgt de monteur de hint om een ander wiel voor te stellen. Waarschuwen als "Laufrad zentrieren" er ook nog bij gekozen wordt.
  - Op het gedeelde tabletaccount kiest de monteur zijn naam, net als bij een statuswijziging; nodig voor de regel over Lena.
- [x] **E3 – Goedkeuringsregels.** (Besloten 15 dec.) Jonas moet akkoord geven vóórdat de klant het voorstel ziet als minstens één van deze regels geldt:
  - een los onderdeel kost meer dan 50 €;
  - het totale meerwerk op het ticket is hoger dan 150 €;
  - het voorstel is ingevoerd door een leerling (Lena);
  - het betreft een e-bikemotor of accu;
  - er zit een eigen arbeidsitem in dat niet in de prijslijst staat (wishlist §3.6).
  - Anders is geen akkoord nodig: diensten tegen de lijstprijs en onderdelen tot en met 50 €.
- [x] **E3b – Jonas beslist.** Goedkeuren of afwijzen op de ticketpagina, met de reden waarom akkoord nodig is. Knop "Zu prüfen (n)" in de header, alleen voor de owner. Tot het akkoord blijft het ticket in zijn huidige kolom.
- [x] **E3c – Regels instellen.** Instellingenscherm voor de owner: de grenzen van 50 € en 150 € aanpassen, en de regels voor leerling en motor/accu aan- of uitzetten.
- [x] **E4 – Klantpagina: voorstel tonen.** Reden, arbeid en onderdelen als aparte regels, verrekende diagnose als aftrek, en totaal incl. 19% btw, op mobiel. De interne Bemerkung is nooit zichtbaar.
- [x] **E5 – Klantpagina: beslissen.** Akkoord of weigeren met twee tikken (keuze, dan bevestiging). Bij veiligheidskritische items de waarschuwing herhalen in de bevestiging en in het resultaat.
- [x] **E6 – Beslislog.** Onveranderbare log (wie, wanneer, wat, of de waarschuwing getoond is). Geen update/delete via het model, plus tests die dat afdwingen.

## F. Prijslijst (§3.7) ✅

- [x] **F1 – Model.** Tabel `services`: categorie, naam (Leistung), omschrijving, arbeidsprijs incl. 19% btw, prijssoort (Festpreis / ab / pro Stunde), onderdelen inbegrepen (ja/nee), veiligheidskritisch (ja / nee / kommt drauf an), verrekenen bij reparatie (ja/nee), Bemerkung (alleen intern), volgorde, actief. Met model, enums, factory en tests.
- [x] **F2 – Prijslijst 2027 inladen.** De 31 diensten uit "Preisliste Kettenblatt 2027.xlsx" (kop op rij 4), plus "Rohloff Ölwechsel" als aparte dienst, eenmalig via een seeder; geen nieuw pakket nodig. Opnieuw draaien overschrijft geen wijzigingen van Jonas.
- [x] **F3 – Beheerscherm prijslijst.** Alleen voor de owner, per categorie: prijzen en omschrijvingen wijzigen, diensten toevoegen en deactiveren, inclusief prijssoort, onderdelen en veiligheidskritisch.

## G. Statuspagina voor de klant (§3.5) ✅

- [x] **G1 – Persoonlijke link.** Willekeurige token op het ticket en een publieke route zonder login. Geldig tot 30 dagen na Abgeholt, daarna een pagina "Link abgelaufen". Tests.
- [x] **G2 – Pagina en tijdlijn.** Aanspreekvorm "Sie", geen monteursnaam. Elke statuswissel wordt met tijd bewaard (`ticket_status_changes`). De tijdlijn toont de bereikte stappen en het hoofdpad vooruit in grijs; Teile en Freigabe alleen als ze echt gebeurd zijn. Teruggedraaide stappen verdwijnen.
- [x] **G3a – Afgesproken werk.** (Besloten 15 dec.) Werkregels met prijzen op het ticket (`ticket_items`), verplicht zodra de fiets er is: zonder werkregels kan een ticket niet uit Angenommen. Bij een telefonische aanmelding komen ze later. Is het werk onduidelijk, dan kiest men "Diagnose" en toont de kaart dat label.
  - Duurder: altijd een nieuw verzoek aan de klant (Zusatzarbeit). Goedkoper of schrappen: alleen Jonas, zonder goedkeuring. Monteurs kunnen een notitie maken, maar geen prijzen wijzigen.
  - Wat de klant oorspronkelijk goedkeurde blijft bewaard en zichtbaar.
- [x] **G3b – Prijzen op de klantpagina.** Afgesproken werk plus goedgekeurd meerwerk als "Summe (voraussichtlich)" incl. 19% btw. Geen belofte van een factuur per e-mail.
- [x] **G3c – Levertijd.** Bij Teile "Teile erwartet" met de datum van de monteur, daarna "verspätet". Bij Freigabe "2 Werktage nach Freigabe".
- [x] **G4 – Ophaalinformatie.** Adres, openingstijden en "Route öffnen" bij Fertig; contactblok op de verlopen pagina. Winkelgegevens in `config/shop.php`.

## H. Notificaties (§3.8) ✅

- [x] **H1 – E-mail (nep).** Elke klant met een e-mailadres krijgt een mail bij een meerwerkverzoek (reden, prijzen, link) en bij "Fertig" (adres, openingstijden). Elke mail wordt een HTML-bestand in `dev/mail` (niet in git). Echt versturen: een andere `MAIL_MAILER` instellen.
- [x] **H2 – SMS-keuze op de klant.** Standaard uit. Aan te zetten bij een nieuwe klant en via "Bearbeiten" op de ticketpagina; alleen met een handynummer. Het nummer blijft staan zoals ingevoerd en wordt bij het versturen omgezet naar E.164.
- [x] **H3 – SMS-dienst (nep).** Geen Twilio: elk bericht wordt een tekstbestand in `dev/sms` (niet in git, er staan telefoonnummers in). SMS bij een meerwerkverzoek (met link) en bij "Fertig", 15 seconden later zodat "Rückgängig" nog werkt. Elke tekst past in één sms. Voor een echte aanbieder hoeft alleen `SmsFileChannel` vervangen te worden.
- [x] **H4 – Vertragings-SMS.** Dagelijks om 10:00 (`sms:parts-delay`): één SMS per bestelling als de onderdelen meer dan 3 dagen geleden besteld zijn. Jonas zet dit aan of uit onder "Zu prüfen".

## I. Auftragsbeleg (§3.9) ✅

- [x] **I1 – Printweergave.** (Aangepast door Jonas, 15 dec.) Eén A4 liggend, in het midden doorgescheurd; knop "Beleg drucken" op de ticketpagina. Geen juridische of garantietekst.
  - Links, aan het stuur: ticketnummer heel groot, rondje voor de perforator, alleen de achternaam, de kleur van de fiets en de werkzaamheden. Nooit een voornaam, contactgegevens of prijzen.
  - Rechts, voor de klant: winkelgegevens, ticketnummer, naam, fiets, werk met prijzen (als die er zijn), openingstijden en een vakje van 32 × 32 mm voor de QR-code.

## J. Beta en oplevering (§3.10, §5) ✅

- [x] **J1 – Schone productie-seeder.** *(Afgevinkt op verzoek, 15 dec.; niet gebouwd.)* Mockproject: de app blijft lokaal met nepdata.
- [x] **J2 – Echte data laden.** Prijslijst en winkelgegevens staan erin. Testtickets voor de fietsen van Ali en Max: rollenspel.
- [x] **J3 – Hosting.** Blijft lokaal (mockproject). `composer run dev` start de server, de wachtrij, de planner en Vite.
- [x] **J4 – Back-ups en monitoring.** *(Afgevinkt op verzoek, 15 dec.; niet gebouwd.)* Niet nodig zolang de app lokaal draait met nepdata.
- [x] **J5 – Tablet inrichten.** *(Rollenspel, 15 dec.)*
- [x] **J6 – Beta-test begeleiden.** *(Rollenspel, 15 dec.)*
- [x] **J7 – Training.** *(Rollenspel, 15 dec.)*

## Latere fase (eerst een aparte offerte)

- [ ] **QR-code op de bon.** QR met de link naar de statuspagina; vraagt een nieuw pakket. Het vakje op de bon is al gereserveerd.

---

**Niet voor de developer (Jonas):** prijslijst, adres en telefoon sturen · wifi bij de werkbank checken · AVV tekenen vóór echte klanten erin gaan.
