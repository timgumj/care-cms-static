<?php
namespace App\Integration;

/** Reviewed connectors only. Installing arbitrary server-side plugins is deliberately unsupported. */
final class ConnectorRegistry
{
    public function all(): array
    {
        return [
            'google-calendar'=>['name'=>'Google Calendar','scope'=>'https://www.googleapis.com/auth/calendar.events.owned',
                'descriptionDe'=>'Einseitiger Export fiktiver Termine in einen eigenen Kalender. Überträgt Beginn/Ende und einen allgemeinen Titel, keine Namen, E-Mails oder medizinischen Angaben. Google-Verfügbarkeit wird nicht importiert.',
                'description'=>'One-way export of demo appointments to an owned calendar. Sends start/end times and a generic appointment label; no names, emails or medical details. Google availability is not imported.'],
            'google-sheets'=>['name'=>'Google Sheets','scope'=>'https://www.googleapis.com/auth/spreadsheets',
                'descriptionDe'=>'Export veröffentlichter Seitentitel, Pfade, Sprachen und Änderungsdaten. Keine Termine, Formularanfragen oder Kontodaten. Benötigt Tabellenzugriff und überschreibt den eigenen Exportbereich CareCMS!A1:D1000.',
                'description'=>'Export a snapshot of published page titles, paths, languages and update dates. Does not export bookings, form submissions or account data. Requires access to spreadsheets and overwrites the dedicated CareCMS!A1:D1000 export range.'],
        ];
    }
    public function get(string $id): array
    {
        return $this->all()[$id]??throw new \InvalidArgumentException('Unsupported connector.');
    }
}
