<x-filament-panels::page>
    <div style="display:grid;gap:1.5rem;">
        {{-- Webhook Quick Reference Banner --}}
        <div style="background:#0F0F0E;color:#FAF9F7;border-radius:12px;padding:1.15rem 1.35rem;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem;">
            <div>
                <div style="font-size:0.7rem;letter-spacing:0.14em;text-transform:uppercase;color:#D8A48F;font-weight:700;margin-bottom:0.25rem;">
                    WEBHOOK META WHATSAPP CLOUD API (CONFIRMATION AUTO)
                </div>
                <div style="font-size:0.86rem;">
                    <strong>URL :</strong> <code style="background:rgba(255,255,255,0.12);padding:2px 6px;border-radius:4px;">{{ $webhookUrl }}</code>
                    &nbsp;·&nbsp;
                    <strong>Verify Token :</strong> <code style="background:rgba(255,255,255,0.12);padding:2px 6px;border-radius:4px;">{{ $verifyToken }}</code>
                </div>
            </div>
            <div style="font-size:0.76rem;color:rgba(250,249,247,0.75);">
                Cron Hostinger : <code>artisan schedule:run</code> (1 min)
            </div>
        </div>

        {{-- Settings Form --}}
        <form wire:submit="save" style="display:grid;gap:1rem;">
            {{ $this->form }}
            <div>
                <x-filament::button type="submit" color="primary">
                    Enregistrer la configuration
                </x-filament::button>
            </div>
        </form>

        {{-- Recent Automation Logs --}}
        <div style="background:#fff;border:1px solid rgba(15,15,14,0.1);border-radius:12px;padding:1.25rem;overflow-x:auto;">
            <h3 style="margin:0 0 0.85rem;font-size:1rem;font-weight:700;color:#0F0F0E;">
                Journal des automatisations (25 dernières exécutions)
            </h3>

            @if($logs->isEmpty())
                <p style="margin:0;font-size:0.85rem;color:#71717a;">
                    Aucune exécution enregistrée pour le moment. Cliquez sur « Tester WhatsApp » ou « Exécuter les règles ».
                </p>
            @else
                <table style="width:100%;border-collapse:collapse;font-size:0.82rem;">
                    <thead>
                        <tr style="border-bottom:1px solid #e5e7eb;text-align:left;color:#6b7280;">
                            <th style="padding:0.5rem 0.6rem;">Date</th>
                            <th style="padding:0.5rem 0.6rem;">Règle</th>
                            <th style="padding:0.5rem 0.6rem;">Canal</th>
                            <th style="padding:0.5rem 0.6rem;">Statut</th>
                            <th style="padding:0.5rem 0.6rem;">Destinataire</th>
                            <th style="padding:0.5rem 0.6rem;">Détail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                            <tr style="border-bottom:1px solid #f3f4f6;">
                                <td style="padding:0.5rem 0.6rem;white-space:nowrap;color:#6b7280;">{{ $log->created_at?->format('d/m H:i') }}</td>
                                <td style="padding:0.5rem 0.6rem;font-weight:600;">{{ $log->rule }}</td>
                                <td style="padding:0.5rem 0.6rem;">{{ $log->channel }}</td>
                                <td style="padding:0.5rem 0.6rem;">
                                    <span style="padding:2px 8px;border-radius:999px;font-size:0.72rem;font-weight:700;background:{{ in_array($log->status, ['sent', 'success']) ? '#dcfce7' : ($log->status === 'skipped' ? '#f3f4f6' : '#fee2e2') }};color:{{ in_array($log->status, ['sent', 'success']) ? '#166534' : ($log->status === 'skipped' ? '#4b5563' : '#991b1b') }};">
                                        {{ $log->status }}
                                    </span>
                                </td>
                                <td style="padding:0.5rem 0.6rem;font-family:monospace;">{{ $log->recipient ?: ($log->order?->reference ?? '—') }}</td>
                                <td style="padding:0.5rem 0.6rem;">{{ $log->message }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</x-filament-panels::page>
