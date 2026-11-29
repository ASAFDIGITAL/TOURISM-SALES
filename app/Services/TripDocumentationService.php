<?php

namespace App\Services;

use App\Models\Trip;
use Barryvdh\DomPDF\Facade\Pdf;

class TripDocumentationService
{
    public function getItineraryPdfContent(Trip $trip, ?string $lang = null): string
    {
        $customer = $trip->customer;
        $tenant = $trip->tenant;
        $overrideLang = in_array($lang, ['he', 'ar', 'en'], true) ? $lang : null;

        return Pdf::loadView('pdf.itinerary', compact('trip', 'customer', 'tenant', 'overrideLang'))
            ->setPaper('a4')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false)
            ->output();
    }

    /**
     * Build a clean, 100% ASCII-safe PDF filename (zero UTF-8 Mojibake gibberish in browsers/Livewire/WhatsApp).
     */
    public function buildItineraryFilename(Trip $trip, string $lang): string
    {
        $langCode = in_array($lang, ['he', 'ar', 'en'], true) ? $lang : 'he';

        $cleanAscii = function (?string $value): string {
            $raw = trim((string) $value);
            if ($raw === '' || preg_match('/[\x{0590}-\x{05FF}\x{0600}-\x{06FF}]/u', $raw)) {
                return '';
            }
            $slug = preg_replace('/[^A-Za-z0-9]+/', '_', $raw) ?? '';

            return trim($slug, '_');
        };

        $titlePart = $cleanAscii($trip->title);

        if ($titlePart === '' && filled($trip->destination)) {
            $enDest = app(AviationDirectoryService::class)->localizeDestination((string) $trip->destination, 'en');
            $enCity = explode(',', $enDest)[0] ?? $enDest;
            $destPart = $cleanAscii($enCity);
            $titlePart = $destPart !== '' ? "Trip-{$trip->id}_{$destPart}" : "Trip-{$trip->id}";
        }

        if ($titlePart === '') {
            $titlePart = "Trip-{$trip->id}";
        }

        $titlePart = substr($titlePart, 0, 50);

        return "{$titlePart}_Itinerary_{$langCode}.pdf";
    }
}
