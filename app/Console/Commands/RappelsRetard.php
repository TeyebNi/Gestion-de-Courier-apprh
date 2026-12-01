<?php

namespace App\Console\Commands;

use App\Models\ServiceNotification;
use App\Models\Tabdepot;
use Illuminate\Console\Command;

/**
 * Rappel automatique des courriers en retard : chaque destinataire reçoit,
 * dans sa cloche, un rappel pour chaque courrier qui l'attend depuis plus de
 * Tabdepot::JOURS_EN_RETARD jours — au plus un rappel par courrier et par
 * semaine, pour ne pas noyer les vraies notifications.
 *
 * Planifié chaque matin (routes/console.php). Le Cabinet et l'Accueil voient
 * leurs retards directement dans leur propre cloche (compteur calculé).
 */
class RappelsRetard extends Command
{
    protected $signature = 'courrier:rappels-retard';

    protected $description = 'Envoie un rappel aux destinataires des courriers en retard';

    public const PREFIXE = 'Rappel : ';

    public function handle(): int
    {
        $envoyes = 0;

        Tabdepot::enRetard()
            ->where('statut_circuit', 'service')
            ->whereNotNull('service_assigne')
            ->with('dernierHistorique')
            ->chunkById(200, function ($courriers) use (&$envoyes) {
                foreach ($courriers as $courrier) {
                    $dejaRappele = ServiceNotification::where('iddmd', $courrier->id)
                        ->where('service', $courrier->service_assigne)
                        ->where('message', 'like', self::PREFIXE . '%')
                        ->where('created_at', '>=', now()->subDays(7))
                        ->exists();

                    if ($dejaRappele) {
                        continue;
                    }

                    ServiceNotification::create([
                        'service' => $courrier->service_assigne,
                        'iddmd' => $courrier->id,
                        'message' => self::PREFIXE . "le courrier {$courrier->reference} vous attend depuis {$courrier->joursALEtape()} jours.",
                    ]);
                    $envoyes++;
                }
            });

        $this->info("{$envoyes} rappel(s) envoyé(s).");

        return self::SUCCESS;
    }
}
