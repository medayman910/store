<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Services\AdminWebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminPushController extends Controller
{
    public function __construct(protected AdminWebPushService $push) {}

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'public_key' => $this->push->getPublicKey(),
            'subscriptions_count' => PushSubscription::where('user_id', $user->id)->count(),
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'url', 'max:2048'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'string', 'max:32'],
        ]);

        $sub = $this->push->subscribe(
            $request->user(),
            $validated,
            (string) $request->userAgent()
        );

        return response()->json([
            'ok' => true,
            'id' => $sub->id,
            'message' => 'Notifications push activées sur cet appareil.',
        ]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048'],
        ]);

        $this->push->unsubscribe($request->user(), $validated['endpoint']);

        return response()->json([
            'ok' => true,
            'message' => 'Notifications push désactivées sur cet appareil.',
        ]);
    }

    public function test(Request $request): JsonResponse
    {
        $result = $this->push->sendTestToUser($request->user());

        return response()->json([
            'ok' => $result['sent'] > 0,
            'result' => $result,
            'message' => $result['sent'] > 0
                ? "Notification de test envoyée ({$result['sent']} appareil(s))."
                : 'Aucun appareil abonné ou échec d’envoi. Réactivez les notifications sur cet appareil.',
        ]);
    }
}
