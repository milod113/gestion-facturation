<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Symfony\Component\Mime\Email;

/** E-mail du matin : factures restees trop longtemps a la meme etape. */
class AlertesRetardNotification extends Notification
{
    /**
     * @param  Collection<int, array{statut: string, label: string, seuil: int, nombre: int, montant: float}>  $etapes
     * @param  Collection<int, array{numero: string, fournisseur: ?string, label: string, jours: int, montant: float}>  $factures  les plus anciennes
     */
    public function __construct(
        public Collection $etapes,
        public Collection $factures,
        public int $total,
        public float $montant,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(sprintf('%d facture%s en retard — G-Facturation', $this->total, $this->total > 1 ? 's' : ''))
            ->markdown('mail.alertes-retard', [
                'nom' => $notifiable->name,
                'etapes' => $this->etapes,
                'factures' => $this->factures,
                'total' => $this->total,
                'montant' => $this->montant,
                'url' => route('retards.index'),
            ])
            ->withSymfonyMessage(fn (Email $message) => $message->embedFromPath(resource_path('images/mail-logo.jpg'), ResetPasswordNotification::LOGO_CID, 'image/jpeg'));
    }
}
